<?php

namespace App\Filament\Pages;

use App\Models\Thesis;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

/**
 * Standalone similarity-checker tool.
 *
 * Upload any PDF and compare it against every thesis in the repository. Each
 * result is colour-banded by overall similarity (green 0-20% · orange 20-40% ·
 * red 40-100%). "View Similarity" runs a passage-level deep compare so the user
 * can see *where* the uploaded document overlaps an existing thesis.
 */
class SimilarityCheck extends Page
{
    use WithFileUploads;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static string | \UnitEnum | null $navigationGroup = 'Thesis Management';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Similarity Check';

    protected static ?string $navigationLabel = 'Similarity Check';

    protected string $view = 'filament.pages.similarity-check';

    /** Any signed-in panel user except students may use the checker. */
    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        return method_exists($user, 'hasRole') ? !$user->hasRole('student') : true;
    }

    /** The uploaded PDF (Livewire temporary file). */
    public $document = null;

    /** Per-thesis overall results: [{thesis_id, title, author, year, department, score, band}]. */
    public array $results = [];

    public bool $checked = false;

    public bool $running = false;

    /** Passage-level comparison for the currently opened thesis (the modal). */
    public ?array $passages = null;

    public ?string $selectedTitle = null;

    public ?int $selectedThesisId = null;

    /**
     * Colour band for a 0-100 similarity score, per the configured rule:
     *   0-20   → green  (normal)
     *   20-40  → orange (related)
     *   40-100 → red    (danger / too similar)
     */
    public static function band(float $score): string
    {
        if ($score < 20) {
            return 'green';
        }
        if ($score < 40) {
            return 'orange';
        }
        return 'red';
    }

    /** Resolve a thesis's stored PDF to an absolute path on disk (or null). */
    protected function resolveThesisPdf(Thesis $thesis): ?string
    {
        if (!$thesis->file_path) {
            return null;
        }
        $candidate = Storage::disk(config('thesis.upload.storage_disk', 'local'))->path($thesis->file_path);
        if (file_exists($candidate)) {
            return $candidate;
        }
        foreach (['app/private/', 'app/public/'] as $prefix) {
            $alt = storage_path($prefix . $thesis->file_path);
            if (file_exists($alt)) {
                return $alt;
            }
        }
        return null;
    }

    /**
     * Run the similarity check of the uploaded PDF against the repository.
     *
     * Only theses that have a stored PDF on disk are compared, because real
     * similarity needs the actual document text. Each candidate is deep-compared
     * at the text level (abstract + chapters, Chapter One onward) and scored by
     * the genuine shared-passage overlap — no embedding "topic match" guesses.
     */
    public function runCheck(): void
    {
        $this->validate([
            'document' => ['required', 'file', 'mimes:pdf', 'max:51200'],
        ], [], ['document' => 'PDF document']);

        // Several deep comparisons run in one request — lift PHP's 30s cap.
        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        $this->reset(['results', 'passages', 'selectedTitle', 'selectedThesisId']);
        $this->checked = false;

        $aiServiceUrl = config('thesis.ai.service_url', 'http://localhost:8001');

        // 1. AI service reachable?
        try {
            Http::timeout(5)->get("{$aiServiceUrl}/health");
        } catch (\Throwable $e) {
            Notification::make()->title('AI service unavailable')->danger()
                ->body('Start the Python AI service on port 8001 and try again.')->send();
            return;
        }

        // 2. Read the uploaded PDF once.
        $queryBytes = @file_get_contents($this->document->getRealPath());
        $queryName = $this->document->getClientOriginalName() ?: 'upload.pdf';
        if ($queryBytes === false) {
            Notification::make()->title('Could not read the uploaded PDF')->danger()->send();
            return;
        }

        // 3. Candidates = theses whose PDF is actually on disk. Only a stored PDF
        //    can be compared at the text level, so these are the only theses that
        //    can produce a real similarity score.
        $candidates = [];
        foreach (Thesis::whereNotNull('file_path')->with('department:id,name')->get() as $thesis) {
            $pdf = $this->resolveThesisPdf($thesis);
            if ($pdf) {
                $candidates[] = ['thesis' => $thesis, 'pdf' => $pdf];
            }
        }

        if (empty($candidates)) {
            $this->results = [];
            $this->checked = true;
            Notification::make()->title('Nothing to compare against')->warning()
                ->body('No thesis in the repository has a stored PDF file, so a text-level similarity check cannot run.')->send();
            return;
        }

        // 4. Deep-compare the uploaded PDF against each candidate's text. Cap the
        //    number compared so a very large set of stored PDFs cannot hang the
        //    request; with the current corpus every on-disk PDF is compared.
        $cap = 80;
        $limited = array_slice($candidates, 0, $cap);

        $rows = [];
        $failed = 0;
        foreach ($limited as $cand) {
            $thesis = $cand['thesis'];
            try {
                $resp = Http::timeout(240)
                    ->attach('query_file', $queryBytes, $queryName)
                    ->attach('target_file', file_get_contents($cand['pdf']), basename($cand['pdf']))
                    ->post("{$aiServiceUrl}/deep-compare");
                if (!$resp->successful()) {
                    $failed++;
                    continue;
                }
                $score = round(((float) $resp->json('overall_score', 0)) * 100, 1);
            } catch (\Throwable $e) {
                $failed++;
                continue;
            }
            $rows[] = [
                'thesis_id' => $thesis->id,
                'title' => $thesis->title,
                'author' => $thesis->author_name,
                'year' => $thesis->academic_year,
                'department' => $thesis->department?->name ?? '—',
                'score' => $score,
                'band' => static::band($score),
                'kind' => 'text',
            ];
        }

        usort($rows, fn ($a, $b) => $b['score'] <=> $a['score']);
        $this->results = $rows;
        $this->checked = true;

        // Every comparison failed → the AI service died mid-run. Say so rather
        // than presenting an empty (falsely "clean") result.
        if (empty($rows) && $failed > 0) {
            Notification::make()->title('Similarity check failed')->danger()
                ->body('The AI service stopped responding during the comparison. Make sure it is running and try again.')->send();
        }
    }

    /** Passage-level deep compare between the uploaded PDF and one thesis. */
    public function viewSimilarity(int $thesisId): void
    {
        $this->passages = null;
        $this->selectedThesisId = $thesisId;

        $thesis = Thesis::find($thesisId);
        if (!$thesis) {
            Notification::make()->title('Thesis not found')->danger()->send();
            return;
        }
        $this->selectedTitle = $thesis->title;

        if (!$this->document) {
            Notification::make()->title('Please upload and check a document first')->warning()->send();
            return;
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        // Resolve the stored thesis PDF on disk.
        $targetPath = $this->resolveThesisPdf($thesis);

        if (!$targetPath) {
            Notification::make()->title('Original PDF not available')->warning()
                ->body('This thesis has no stored PDF file, so passages cannot be compared.')->send();
            return;
        }

        $aiServiceUrl = config('thesis.ai.service_url', 'http://localhost:8001');
        try {
            $queryPath = $this->document->getRealPath();
            $queryName = $this->document->getClientOriginalName() ?: 'upload.pdf';

            $resp = Http::timeout(300)
                ->attach('query_file', file_get_contents($queryPath), $queryName)
                ->attach('target_file', file_get_contents($targetPath), basename($targetPath))
                ->post("{$aiServiceUrl}/deep-compare");

            if (!$resp->successful()) {
                throw new \RuntimeException('Deep comparison failed.');
            }
            $data = $resp->json();
        } catch (\Throwable $e) {
            Notification::make()->title('Could not compare passages')->danger()->body($e->getMessage())->send();
            return;
        }

        $matches = array_map(function ($m) {
            $score = round(((float) $m['score']) * 100, 1);
            return $m + ['score_pct' => $score, 'band' => static::band($score)];
        }, $data['matches'] ?? []);

        $overall = round(((float) ($data['overall_score'] ?? 0)) * 100, 1);

        $this->passages = [
            'overall' => $overall,
            'overall_band' => static::band($overall),
            'query_passages' => $data['query_passages'] ?? 0,
            'matched_passages' => $data['matched_passages'] ?? count($matches),
            'matches' => $matches,
        ];
    }

    public function closePassages(): void
    {
        $this->passages = null;
        $this->selectedTitle = null;
        $this->selectedThesisId = null;
    }
}
