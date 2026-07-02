<?php

namespace App\Filament\Concerns;

use App\Models\Thesis;
use App\Models\ThesisVector;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Shared similarity gate for the thesis create / edit flows.
 *
 * The uploaded PDF is checked against the WHOLE library by CONTENT only — the
 * title is deliberately ignored (two theses may legitimately share a title; only
 * the book's text must not be the same). Two signals are used so a duplicate is
 * caught even when the matching thesis has no PDF stored on this machine:
 *
 *   1. TEXT OVERLAP — chapter/text deep-compare of two stored PDFs (precise).
 *   2. SEMANTIC     — cosine similarity of embeddings vs thesis_vectors.
 *
 * Each signal has its own thresholds (config/thesis.php → similarity). Every
 * match is banded green / orange / red, and the strongest band drives the gate:
 *
 *   red    → blocked: show related theses, NO "Upload Anyway".
 *   orange → warning: show related theses, allow "Upload Anyway".
 *   (none) → clear:   save immediately.
 *
 * Pages using this trait must implement similarityUploadedPdfPath() (where the
 * PDF being checked lives) and forceSimilaritySubmit() (perform the real
 * create/save), and may override similarityExcludedThesisId().
 */
trait InteractsWithThesisSimilarity
{
    /** Related theses (score > 20%) from the last check, for re-rendering. */
    public array $simRows = [];

    /** clear | warning | blocked — from the last check. */
    public string $simStatus = 'clear';

    // ── Hooks the page provides ─────────────────────────────────────────

    /** Absolute path of the PDF being checked, or null if there is none. */
    abstract protected function similarityUploadedPdfPath(): ?string;

    /** Perform the actual create/save (called for "clear" and "Upload Anyway"). */
    abstract public function forceSimilaritySubmit(): void;

    /** Thesis id to exclude from the comparison (the record being edited). */
    protected function similarityExcludedThesisId(): ?int
    {
        return null;
    }

    // ── Entry point: validate, check, then gate ─────────────────────────

    public function checkAndSubmit(): void
    {
        $this->form->validate();

        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        $path = $this->similarityUploadedPdfPath();

        // No PDF to compare (e.g. a metadata-only record) → nothing to check.
        if (! $path) {
            $this->forceSimilaritySubmit();
            return;
        }

        // The duplicate check MUST run. If the AI service is unreachable we
        // refuse to save (rather than letting a possible duplicate slip
        // through), so the check is never silently skipped.
        $aiUrl = config('thesis.ai.service_url', 'http://localhost:8001');
        try {
            $health = Http::timeout(5)->get("{$aiUrl}/health");
            if (! $health->successful()) {
                throw new \RuntimeException('health check failed');
            }
        } catch (\Throwable $e) {
            Notification::make()->title('Similarity check could not run')
                ->body('The AI service (port 8001) is not responding, so the duplicate check was skipped and the thesis was NOT saved. Start the AI service and try again.')
                ->danger()->persistent()->send();
            return;
        }

        try {
            $rows = $this->compareAgainstLibrary(file_get_contents($path), basename($path), $this->similarityExcludedThesisId());
        } catch (\Throwable $e) {
            Notification::make()->title('Similarity check failed')
                ->body('The AI service stopped responding during the check, so the thesis was NOT saved. Make sure the AI service is running and try again.')
                ->danger()->persistent()->send();
            return;
        }

        // The strongest band across all signals (text / semantic / title)
        // decides the gate; only orange+red matches are shown to the user.
        $bands = array_column($rows, 'band');
        $this->simStatus = in_array('red', $bands, true)
            ? 'blocked'
            : (in_array('orange', $bands, true) ? 'warning' : 'clear');
        $this->simRows = array_values(array_filter($rows, fn ($r) => $r['band'] !== 'green'));

        if ($this->simStatus === 'clear' || empty($this->simRows)) {
            $this->forceSimilaritySubmit();
            return;
        }

        $this->pushModal($this->buildListModalHtml($this->simRows, $this->simStatus));
    }

    /** Re-open the related-theses list (the "Back" button in the passages view). */
    public function reopenSimilarityModal(): void
    {
        $this->pushModal($this->buildListModalHtml($this->simRows, $this->simStatus));
    }

    /** Deep-compare the upload against one thesis and show the matching passages. */
    public function viewUploadPassages(int $thesisId): void
    {
        $thesis = Thesis::with(['keywords', 'department:id,name'])->find($thesisId);
        $path = $this->similarityUploadedPdfPath();
        if (! $thesis || ! $path) {
            Notification::make()->title('Cannot open similarity view')->danger()->send();
            $this->reopenSimilarityModal();
            return;
        }

        $row = collect($this->simRows)->firstWhere('thesis_id', $thesisId);

        $target = $this->resolvePdfPath($thesis->file_path);

        // No PDF on disk for this match (the usual case for a semantic/topic
        // match) → there are no passages to align, so show the similarity
        // details instead: the matched thesis's abstract, keywords and score.
        if (! $target) {
            $this->pushModal($this->buildTopicModalHtml(
                $thesis,
                $row['score'] ?? null,
                $row['band'] ?? 'orange',
                $row['kind'] ?? 'topic',
                $this->simStatus === 'warning',
            ));
            return;
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        $aiUrl = config('thesis.ai.service_url', 'http://localhost:8001');
        try {
            $queryName = str_ends_with(strtolower(basename($path)), '.pdf') ? basename($path) : 'document.pdf';
            $resp = Http::timeout(300)
                ->attach('query_file', file_get_contents($path), $queryName)
                ->attach('target_file', file_get_contents($target), basename($target))
                ->post("{$aiUrl}/deep-compare");
            $data = $resp->successful() ? $resp->json() : ['matches' => [], 'overall_score' => 0];
        } catch (\Throwable $e) {
            Notification::make()->title('Could not compare passages')->danger()->body($e->getMessage())->send();
            $this->reopenSimilarityModal();
            return;
        }

        // "Upload Anyway" is only offered while the overall result is a warning.
        $this->pushModal($this->buildPassagesModalHtml($data, $thesis->title, $this->simStatus === 'warning'));
    }

    // ── Comparison ──────────────────────────────────────────────────────

    /**
     * Compare the uploaded PDF against the whole library by CONTENT using two
     * signals (text overlap + semantic embedding) and return banded rows. The
     * title is intentionally not compared.
     */
    protected function compareAgainstLibrary(string $bytes, string $name, ?int $excludeId): array
    {
        $aiUrl = config('thesis.ai.service_url', 'http://localhost:8001');

        // The AI only accepts *.pdf filenames; a Livewire temp file has none.
        if (! str_ends_with(strtolower($name), '.pdf')) {
            $name = 'document.pdf';
        }

        $sim = config('thesis.similarity');
        $embedBlock = (float) data_get($sim, 'embedding.block', 0.86);
        $embedWarn = (float) data_get($sim, 'embedding.warning', 0.72);

        // One row per thesis; keep the strongest signal (band, then score).
        $severity = ['green' => 0, 'orange' => 1, 'red' => 2];
        $cand = [];
        $consider = function (Thesis $t, float $score, string $band, string $kind) use (&$cand, $severity) {
            $prev = $cand[$t->id] ?? null;
            if ($prev !== null) {
                $better = $severity[$band] > $severity[$prev['band']]
                    || ($severity[$band] === $severity[$prev['band']] && $score > $prev['score']);
                if (! $better) {
                    return;
                }
            }
            $cand[$t->id] = [
                'thesis_id' => $t->id,
                'title' => $t->title,
                'author' => $t->author_name,
                'year' => $t->academic_year,
                'department' => $t->department?->name ?? '—',
                'score' => $score,
                'band' => $band,
                'kind' => $kind,
            ];
        };

        // ── Signal 1: SEMANTIC — embed the upload, compare to every vector ──
        $queryEmbedding = null;
        try {
            $qc = Http::timeout(120)->attach('file', $bytes, $name)->post("{$aiUrl}/quick-check");
            if ($qc->successful()) {
                $queryEmbedding = $qc->json('embedding');
            }
        } catch (\Throwable $e) {
            // semantic signal is optional; other signals still run.
        }

        if (is_array($queryEmbedding) && $queryEmbedding) {
            $embeddings = [];
            $vectorThesis = [];
            $vectors = ThesisVector::query()
                ->when($excludeId, fn ($q) => $q->where('thesis_id', '!=', $excludeId))
                ->with('thesis.department:id,name')
                ->get();
            foreach ($vectors as $v) {
                if (! $v->thesis || ! is_array($v->embedding) || ! $v->embedding) {
                    continue;
                }
                $embeddings[(string) $v->thesis_id] = $v->embedding;
                $vectorThesis[$v->thesis_id] = $v->thesis;
            }

            if ($embeddings) {
                try {
                    $resp = Http::timeout(60)->post("{$aiUrl}/similarity", [
                        'query_embedding' => $queryEmbedding,
                        'embeddings' => $embeddings,
                    ]);
                    foreach ($resp->json('results', []) as $r) {
                        $id = (int) ($r['thesis_id'] ?? 0);
                        $cos = (float) ($r['similarity_score'] ?? 0);
                        if (! isset($vectorThesis[$id]) || $cos < $embedWarn) {
                            continue;
                        }
                        $consider($vectorThesis[$id], round($cos * 100, 1), $cos >= $embedBlock ? 'red' : 'orange', 'topic');
                    }
                } catch (\Throwable $e) {
                    // optional
                }
            }
        }

        // ── Signal 2: TEXT OVERLAP — deep-compare theses with a PDF on disk ──
        $query = Thesis::whereNotNull('file_path')->with('department:id,name');
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $diskCandidates = 0;
        $diskCompared = 0;
        foreach ($query->limit(80)->get() as $thesis) {
            $pdf = $this->resolvePdfPath($thesis->file_path);
            if (! $pdf) {
                continue;
            }
            $diskCandidates++;
            try {
                $resp = Http::timeout(240)
                    ->attach('query_file', $bytes, $name)
                    ->attach('target_file', file_get_contents($pdf), basename($pdf))
                    ->post("{$aiUrl}/deep-compare");
                if (! $resp->successful()) {
                    continue;
                }
                $score = round(((float) $resp->json('overall_score', 0)) * 100, 1);
            } catch (\Throwable $e) {
                continue;
            }
            $diskCompared++;
            $consider($thesis, $score, $this->simBand($score), 'text');
        }

        // On-disk PDFs existed but every comparison failed → AI died mid-check.
        // Signal failure so the caller blocks the save rather than passing blind.
        if ($diskCandidates > 0 && $diskCompared === 0) {
            throw new \RuntimeException('No comparison succeeded — AI service error.');
        }

        $rows = array_values($cand);
        usort($rows, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($rows, 0, 30);
    }

    protected function resolveThesisPdf(Thesis $thesis): ?string
    {
        return $this->resolvePdfPath($thesis->file_path);
    }

    /** Resolve a disk-relative PDF path to an absolute path that exists, or null. */
    protected function resolvePdfPath($relative): ?string
    {
        // Filament FileUpload state is an array (keyed by UUID) even for a
        // single file — take the first entry.
        if (is_array($relative)) {
            $relative = $relative === [] ? null : reset($relative);
        }

        // During create/edit the file is still a Livewire TemporaryUploadedFile
        // (an object) that has NOT been moved to its final path yet — compare
        // it straight from its temp location.
        if (is_object($relative) && method_exists($relative, 'getRealPath')) {
            $real = $relative->getRealPath();
            return ($real && file_exists($real)) ? $real : null;
        }

        if (! is_string($relative) || $relative === '') {
            return null;
        }
        $candidate = Storage::disk(config('thesis.upload.storage_disk', 'local'))->path($relative);
        if (file_exists($candidate)) {
            return $candidate;
        }
        foreach (['app/private/', 'app/public/'] as $prefix) {
            $alt = storage_path($prefix . $relative);
            if (file_exists($alt)) {
                return $alt;
            }
        }
        return null;
    }

    protected function simBand(float $score): string
    {
        if ($score < 20) {
            return 'green';
        }
        if ($score < 40) {
            return 'orange';
        }
        return 'red';
    }

    /** Human label for how a match was found. */
    protected function kindLabel(string $kind): string
    {
        return match ($kind) {
            'topic' => 'topic match',
            default => 'text overlap',
        };
    }

    // ── Modal rendering (raw HTML injected via $this->js) ───────────────

    /** Inject an overlay with the given inner HTML and wire its buttons. */
    protected function pushModal(string $innerHtml): void
    {
        $escaped = str_replace(['\\', '`', '${'], ['\\\\', '\\`', '\\${'], $innerHtml);

        $this->js(<<<JS
            document.getElementById('sim-modal-overlay')?.remove();
            const div = document.createElement('div');
            div.id = 'sim-modal-overlay';
            div.innerHTML = `{$escaped}`;
            document.body.appendChild(div);
            window.closeSimModal = function () { document.getElementById('sim-modal-overlay')?.remove(); };
            // Branded loading state — a spinning ring around the app logo while
            // the (sometimes slow) comparison runs. Replaced by the result modal.
            window.showSimLoading = function () {
                document.getElementById('sim-modal-overlay')?.remove();
                const l = document.createElement('div');
                l.id = 'sim-modal-overlay';
                l.innerHTML = `
                    <div style="position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.55);padding:16px;">
                        <style>
                            @keyframes simspin{to{transform:rotate(360deg)}}
                            @keyframes simpulse{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(.88);opacity:.7}}
                            .simload-panel{background:#fff;color:#111827}
                            .dark .simload-panel{background:#1f2937;color:#f3f4f6}
                            .simload-muted{color:#6B7280}
                            .dark .simload-muted{color:#9CA3AF}
                        </style>
                        <div class="simload-panel" style="border-radius:12px;box-shadow:0 25px 50px rgba(0,0,0,.45);width:100%;max-width:360px;padding:36px 28px;display:flex;flex-direction:column;align-items:center;text-align:center;">
                            <div style="position:relative;width:86px;height:86px;display:flex;align-items:center;justify-content:center;">
                                <div style="position:absolute;inset:0;border-radius:50%;border:3px solid rgba(14,138,74,.18);border-top-color:#0E8A4A;animation:simspin .9s linear infinite;"></div>
                                <img src="/logo-mark.svg" alt="" style="width:54px;height:54px;border-radius:12px;animation:simpulse 1.4s ease-in-out infinite;">
                            </div>
                            <div style="margin-top:20px;font-weight:700;font-size:16px;">Comparing documents…</div>
                            <div class="simload-muted" style="margin-top:6px;font-size:13px;line-height:1.5;">Analyzing matching passages and similarity. This can take a moment.</div>
                        </div>
                    </div>`;
                document.body.appendChild(l);
            };
            window.simView = function (id) { window.showSimLoading(); \$wire.viewUploadPassages(id); };
            window.simBack = function () { \$wire.reopenSimilarityModal(); };
            window.simForce = function () { document.getElementById('sim-modal-overlay')?.remove(); \$wire.forceSimilaritySubmit(); };
        JS);
    }

    protected function bandColors(string $band): array
    {
        return match ($band) {
            'red' => ['badge' => 'background:#DC2626;color:#fff;', 'edge' => '#DC2626'],
            'orange' => ['badge' => 'background:#EA580C;color:#fff;', 'edge' => '#EA580C'],
            default => ['badge' => 'background:#16A34A;color:#fff;', 'edge' => '#16A34A'],
        };
    }

    protected function buildListModalHtml(array $rows, string $status): string
    {
        if ($status === 'blocked') {
            $iconBg = 'background:#FEE2E2;';
            $color = '#DC2626';
            $heading = 'Upload Blocked — Too Similar';
            $subtext = 'A thesis already in the library is a very close match to this document. You can review the matches below, but uploading is blocked.';
        } else {
            $iconBg = 'background:#FEF3C7;';
            $color = '#D97706';
            $heading = 'Similar Theses Found';
            $subtext = 'This document is similar to the theses below. Review the matches, then upload anyway if it is genuinely different.';
        }

        $cards = '';
        foreach ($rows as $r) {
            $c = $this->bandColors($r['band']);
            $t = htmlspecialchars((string) $r['title']);
            $a = htmlspecialchars((string) ($r['author'] ?: '—'));
            $y = htmlspecialchars((string) ($r['year'] ?: '—'));
            $d = htmlspecialchars((string) $r['department']);
            $s = $r['score'];
            $id = (int) $r['thesis_id'];
            $kind = $r['kind'] ?? 'text';
            $kindLabel = $this->kindLabel($kind);
            // Every match can be inspected: a text-overlap match opens the
            // passage-by-passage comparison, a topic match opens the similarity
            // details (abstract + keywords + score). Shown as an eye icon.
            $eyeIcon = "<svg style='width:18px;height:18px;' fill='none' viewBox='0 0 24 24' stroke-width='1.7' stroke='currentColor'>"
                . "<path stroke-linecap='round' stroke-linejoin='round' d='M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z'/>"
                . "<path stroke-linecap='round' stroke-linejoin='round' d='M15 12a3 3 0 11-6 0 3 3 0 016 0z'/></svg>";
            $viewBtn = "<button onclick='simView({$id})' class='simx-viewbtn' title='View similarity details' aria-label='View similarity details' style='display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:6px;cursor:pointer;'>{$eyeIcon}</button>";
            $cards .= "<div class='simx-card' style='border-radius:8px;padding:14px 16px;margin-bottom:10px;border-left:4px solid {$c['edge']};'>"
                . "<div style='display:flex;justify-content:space-between;align-items:flex-start;gap:14px;'>"
                . "<div style='flex:1;min-width:0;'><div style='font-weight:600;font-size:14px;'>{$t}</div>"
                . "<div class='simx-muted' style='font-size:13px;margin-top:3px;'>by {$a} &middot; {$y} &middot; {$d} &middot; {$kindLabel}</div></div>"
                . "<div style='display:flex;align-items:center;gap:10px;white-space:nowrap;'>"
                . "<span style='border-radius:20px;padding:4px 14px;font-size:14px;font-weight:700;{$c['badge']}'>{$s}%</span>"
                . $viewBtn
                . "</div></div></div>";
        }

        $footer = "<button onclick='closeSimModal()' class='simx-btn' style='padding:10px 22px;border-radius:8px;font-weight:600;font-size:14px;border:none;cursor:pointer;'>Cancel</button>";
        if ($status === 'warning') {
            $footer .= "<button onclick='simForce()' style='padding:10px 22px;border-radius:8px;font-weight:600;font-size:14px;background:#D97706;color:#fff;border:none;cursor:pointer;margin-left:10px;'>Upload Anyway</button>";
        }

        return $this->modalShell($color, $iconBg, $heading, $subtext, $cards, $footer);
    }

    protected function buildPassagesModalHtml(array $data, string $title, bool $allowUpload): string
    {
        $matches = $data['matches'] ?? [];
        $overall = round(((float) ($data['overall_score'] ?? 0)) * 100, 1);
        $oc = $this->bandColors($this->simBand($overall));
        $safeTitle = htmlspecialchars((string) $title);

        $body = '';
        if (empty($matches)) {
            $body = "<p style='color:#16A34A;font-weight:600;'>No overlapping passages were found above the matching threshold.</p>";
        } else {
            foreach ($matches as $m) {
                $score = round(((float) $m['score']) * 100, 1);
                $c = $this->bandColors($this->simBand($score));
                $q = htmlspecialchars(mb_substr((string) ($m['query_text'] ?? ''), 0, 600));
                $mt = htmlspecialchars(mb_substr((string) ($m['match_text'] ?? ''), 0, 600));
                $qp = (int) ($m['query_page'] ?? 0);
                $mp = (int) ($m['match_page'] ?? 0);
                $body .= "<div class='simx-card' style='border-radius:8px;padding:12px 14px;margin-bottom:12px;border-left:4px solid {$c['edge']};'>"
                    . "<div style='display:flex;justify-content:flex-end;margin-bottom:6px;'><span style='border-radius:16px;padding:2px 12px;font-size:13px;font-weight:700;{$c['badge']}'>{$score}%</span></div>"
                    . "<div style='display:grid;grid-template-columns:1fr 1fr;gap:12px;'>"
                    . "<div><div class='simx-muted' style='font-size:11px;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;'>Your document &middot; p.{$qp}</div><div style='font-size:13px;line-height:1.5;'>{$q}</div></div>"
                    . "<div><div class='simx-muted' style='font-size:11px;text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px;'>Existing thesis &middot; p.{$mp}</div><div style='font-size:13px;line-height:1.5;'>{$mt}</div></div>"
                    . "</div></div>";
            }
        }

        $heading = "Matching Passages";
        $subtext = "vs. \"{$safeTitle}\" &mdash; <strong style='color:" . $oc['edge'] . ";'>{$overall}% overall</strong>";

        $footer = "<button onclick='simBack()' class='simx-btn' style='padding:10px 22px;border-radius:8px;font-weight:600;font-size:14px;border:none;cursor:pointer;'>Back</button>";
        if ($allowUpload) {
            $footer .= "<button onclick='simForce()' style='padding:10px 22px;border-radius:8px;font-weight:600;font-size:14px;background:#D97706;color:#fff;border:none;cursor:pointer;margin-left:10px;'>Upload Anyway</button>";
        }

        return $this->modalShell($oc['edge'], 'background:#EFF6FF;', $heading, $subtext, $body, $footer, '760px');
    }

    /**
     * Similarity details for a match that has no PDF on disk to align passage by
     * passage (typically a semantic / topic match). Shows the matched thesis's
     * abstract, keywords and details next to the similarity score so the
     * reviewer can still judge whether it is a genuine duplicate.
     */
    protected function buildTopicModalHtml(Thesis $thesis, ?float $score, string $band, string $kind, bool $allowUpload): string
    {
        $c = $this->bandColors($band);
        $accent = $c['edge'];
        $scoreText = $score !== null ? rtrim(rtrim(number_format((float) $score, 1), '0'), '.') . '%' : '—';

        $author = htmlspecialchars((string) ($thesis->author_name ?: '—'));
        $year = htmlspecialchars((string) ($thesis->academic_year ?: '—'));
        $dept = htmlspecialchars((string) ($thesis->department?->name ?? '—'));

        $abstractRaw = $thesis->ai_abstract ?: $thesis->abstract ?: '';
        $abstract = $abstractRaw !== ''
            ? htmlspecialchars(mb_substr($abstractRaw, 0, 1400))
            : 'No abstract is stored for this thesis.';

        $chips = '';
        foreach ($thesis->keywords->take(14) as $k) {
            $kw = htmlspecialchars((string) $k->keyword);
            if ($kw === '') {
                continue;
            }
            $chips .= "<span class='simx-card' style='border-radius:16px;padding:3px 12px;font-size:12px;font-weight:500;'>{$kw}</span>";
        }
        $keywordsBlock = $chips !== ''
            ? "<div class='simx-muted' style='font-size:11px;text-transform:uppercase;letter-spacing:.04em;margin:14px 0 6px;'>Keywords</div>"
                . "<div style='display:flex;flex-wrap:wrap;gap:6px;'>{$chips}</div>"
            : '';

        $scoreBadge = "<span style='border-radius:20px;padding:4px 16px;font-size:15px;font-weight:700;{$c['badge']}'>{$scoreText}</span>";

        $body = "<div style='display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:14px;'>"
            . "<div class='simx-muted' style='font-size:13px;'>by {$author} &middot; {$year} &middot; {$dept} &middot; {$this->kindLabel($kind)}</div>"
            . $scoreBadge
            . "</div>"
            . "<div class='simx-muted' style='font-size:11px;text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px;'>Abstract</div>"
            . "<div style='font-size:13px;line-height:1.6;'>{$abstract}</div>"
            . $keywordsBlock;

        $iconBg = 'background:' . match ($band) {
            'red' => '#FEE2E2',
            'orange' => '#FEF3C7',
            default => '#DCFCE7',
        } . ';';

        $title = htmlspecialchars((string) $thesis->title);
        $heading = 'Similarity Details';
        $subtext = "This existing thesis matches your upload by meaning at "
            . "<strong style='color:{$accent};'>{$scoreText}</strong>. "
            . "It has no stored PDF to align passage&#8209;by&#8209;passage, so its abstract and keywords are shown for review.";

        $footer = "<button onclick='simBack()' class='simx-btn' style='padding:10px 22px;border-radius:8px;font-weight:600;font-size:14px;border:none;cursor:pointer;'>Back</button>";
        if ($allowUpload) {
            $footer .= "<button onclick='simForce()' style='padding:10px 22px;border-radius:8px;font-weight:600;font-size:14px;background:#D97706;color:#fff;border:none;cursor:pointer;margin-left:10px;'>Upload Anyway</button>";
        }

        return $this->modalShell($accent, $iconBg, "{$heading} &mdash; {$title}", $subtext, $body, $footer, '720px');
    }

    /** Shared modal shell — opaque and theme-aware (Filament toggles `.dark`). */
    protected function modalShell(string $accent, string $iconBg, string $heading, string $subtext, string $body, string $footer, string $maxWidth = '640px'): string
    {
        $icon = "<svg style='width:26px;height:26px;color:{$accent};' fill='none' viewBox='0 0 24 24' stroke-width='1.6' stroke='currentColor'><path stroke-linecap='round' stroke-linejoin='round' d='M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0Zm-9-3.75h.008v.008H12V8.25Z'/></svg>";

        $style = '<style>'
            . '.simx-panel{background:#fff;color:#111827;}'
            . '.dark .simx-panel{background:#1f2937;color:#f3f4f6;}'
            . '.simx-card{background:#F9FAFB;}'
            . '.dark .simx-card{background:#111827;}'
            . '.simx-muted{color:#6B7280;}'
            . '.dark .simx-muted{color:#9CA3AF;}'
            . '.simx-divider{border-color:#E5E7EB !important;}'
            . '.dark .simx-divider{border-color:#374151 !important;}'
            . '.simx-btn{background:#E5E7EB;color:#374151;}'
            . '.dark .simx-btn{background:#374151;color:#F3F4F6;}'
            . '.simx-viewbtn{background:#fff;border:1px solid #D1D5DB;color:#374151;}'
            . '.dark .simx-viewbtn{background:#374151;border:1px solid #4B5563;color:#F3F4F6;}'
            . '</style>';

        return "<div onclick='closeSimModal()' style='position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.55);padding:16px;'>"
            . $style
            . "<div onclick='event.stopPropagation()' class='simx-panel' style='border-radius:12px;box-shadow:0 25px 50px rgba(0,0,0,.45);width:100%;max-width:{$maxWidth};display:flex;flex-direction:column;max-height:88vh;'>"
            . "<div class='simx-divider' style='display:flex;align-items:flex-start;gap:14px;padding:18px 22px;border-bottom:1px solid;'>"
            . "<div style='width:46px;height:46px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;{$iconBg}'>{$icon}</div>"
            . "<div><div style='color:{$accent};font-size:17px;font-weight:700;'>{$heading}</div><div class='simx-muted' style='font-size:13px;margin-top:3px;'>{$subtext}</div></div></div>"
            . "<div style='padding:16px 22px;overflow-y:auto;'>{$body}</div>"
            . "<div class='simx-divider' style='display:flex;justify-content:flex-end;padding:14px 22px;border-top:1px solid;'>{$footer}</div>"
            . "</div></div>";
    }
}
