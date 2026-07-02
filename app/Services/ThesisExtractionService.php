<?php

namespace App\Services;

use App\Models\Thesis;
use App\Models\ThesisChapter;
use App\Models\ThesisKeyword;
use App\Models\ThesisReference;
use App\Models\ThesisSimilarity;
use App\Models\ThesisTableOfContent;
use App\Models\ThesisVector;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ThesisExtractionService
{
    protected string $aiServiceUrl;
    protected string $grobidUrl;

    public function __construct()
    {
        $this->aiServiceUrl = config('thesis.ai.service_url', 'http://localhost:8001');
    }

    /**
     * Process a thesis PDF through the full extraction pipeline.
     */
    public function process(Thesis $thesis): void
    {
        $thesis->update(['extraction_status' => 'processing']);

        try {
            $filePath = Storage::disk('local')->path($thesis->file_path);

            if (!file_exists($filePath)) {
                throw new \RuntimeException("PDF file not found: {$thesis->file_path}");
            }

            // Step 1: Extract structured data via GROBID (full document — for references, chapters)
            $extractedData = $this->extractFromPdf($filePath, $thesis->file_path);

            // Step 2: Get abstract using quick-check (GROBID header-only)
            // This is the SAME method used by pre-upload check, so embeddings will match
            $quickCheckData = $this->quickCheckPdf($filePath, $thesis->file_path);
            $abstract = $quickCheckData['abstract'] ?? '';
            $precomputedEmbedding = $quickCheckData['embedding'] ?? [];

            if ($abstract) {
                $thesis->update(['ai_abstract' => $abstract]);
            }

            // Use the best available abstract for keywords
            $textForAi = $abstract ?: $thesis->abstract ?: $thesis->title;

            // Step 3: Extract and store references
            $this->storeReferences($thesis, $extractedData['references'] ?? []);

            // Step 4: Extract and store chapters
            $this->storeChapters($thesis, $extractedData['chapters'] ?? []);

            // Step 5: Extract table of contents
            $tocData = $this->extractToc($filePath, $thesis->file_path);
            $this->storeToc($thesis, $tocData['toc'] ?? []);

            // Step 6: Update page count
            if (isset($tocData['page_count'])) {
                $thesis->update(['page_count' => $tocData['page_count']]);
            }

            // Step 7: Extract keywords
            $keywords = $this->extractKeywords($textForAi);
            $this->storeKeywords($thesis, $keywords);

            // Step 8: Use embedding from quick-check (same as pre-upload check)
            if (!empty($precomputedEmbedding)) {
                $embeddingData = [
                    'embedding' => $precomputedEmbedding,
                    'model_version' => 'all-MiniLM-L6-v2',
                ];
            } else {
                $embeddingData = $this->generateEmbedding($textForAi);
            }
            $this->storeEmbedding($thesis, $embeddingData);

            // Step 9: Check similarity against existing theses (chapter/text level)
            $this->checkSimilarity($thesis, $filePath);

            // Check if this thesis was flagged as a duplicate
            $blockedSimilarity = $thesis->similarities()->where('level', 'blocked')->first();
            if ($blockedSimilarity) {
                $similarThesis = Thesis::find($blockedSimilarity->similar_thesis_id);
                $score = round($blockedSimilarity->similarity_score * 100, 1);

                $thesis->update([
                    'metadata_extracted' => true,
                    'extraction_status' => 'flagged',
                    'extraction_error' => "DUPLICATE DETECTED: {$score}% similar to \"{$similarThesis->title}\" (ID: {$similarThesis->id})",
                    'ai_processed_at' => now(),
                    'status' => 'hidden',
                ]);

                Log::warning("Thesis {$thesis->id} flagged as duplicate: {$score}% similar to thesis {$similarThesis->id}");
            } else {
                $thesis->update([
                    'metadata_extracted' => true,
                    'extraction_status' => 'completed',
                    'extraction_error' => null,
                    'ai_processed_at' => now(),
                ]);

                Log::info("Thesis processed successfully: {$thesis->id} - {$thesis->title}");
            }

        } catch (\Exception $e) {
            $thesis->update([
                'extraction_status' => 'failed',
                'extraction_error' => $e->getMessage(),
            ]);

            Log::error("Thesis processing failed: {$thesis->id} - {$e->getMessage()}");

            throw $e;
        }
    }

    /**
     * Extract structured data from PDF via the Python service (GROBID).
     */
    protected function extractFromPdf(string $filePath, string $fileName): array
    {
        $response = Http::timeout(300)
            ->attach('file', file_get_contents($filePath), basename($fileName))
            ->post("{$this->aiServiceUrl}/extract");

        if (!$response->successful()) {
            throw new \RuntimeException("PDF extraction failed: " . $response->body());
        }

        return $response->json();
    }

    /**
     * Quick check: GROBID header-only extraction + embedding.
     * Returns both abstract and embedding — same method used by pre-upload check.
     */
    protected function quickCheckPdf(string $filePath, string $fileName): array
    {
        try {
            $response = Http::timeout(60)
                ->attach('file', file_get_contents($filePath), basename($fileName))
                ->post("{$this->aiServiceUrl}/quick-check");

            if ($response->successful()) {
                return [
                    'abstract' => $response->json('abstract', ''),
                    'embedding' => $response->json('embedding', []),
                ];
            }
        } catch (\Exception $e) {
            Log::warning("Quick check failed: " . $e->getMessage());
        }

        return ['abstract' => '', 'embedding' => []];
    }

    /**
     * Extract table of contents from PDF via the Python service.
     */
    protected function extractToc(string $filePath, string $fileName): array
    {
        $response = Http::timeout(120)
            ->attach('file', file_get_contents($filePath), basename($fileName))
            ->post("{$this->aiServiceUrl}/toc");

        if (!$response->successful()) {
            Log::warning("TOC extraction failed: " . $response->body());
            return ['toc' => [], 'page_count' => null];
        }

        return $response->json();
    }

    /**
     * Extract keywords from text via the Python service.
     */
    protected function extractKeywords(string $text): array
    {
        $response = Http::timeout(60)
            ->post("{$this->aiServiceUrl}/keywords", ['text' => $text]);

        if (!$response->successful()) {
            Log::warning("Keyword extraction failed: " . $response->body());
            return [];
        }

        return $response->json('keywords', []);
    }

    /**
     * Generate vector embedding via the Python service.
     */
    protected function generateEmbedding(string $text): array
    {
        $response = Http::timeout(60)
            ->post("{$this->aiServiceUrl}/embed", ['text' => $text]);

        if (!$response->successful()) {
            Log::warning("Embedding generation failed: " . $response->body());
            return [];
        }

        return $response->json();
    }

    /**
     * Store extracted references in the database.
     */
    protected function storeReferences(Thesis $thesis, array $references): void
    {
        // Clear existing references
        $thesis->references()->delete();

        foreach ($references as $ref) {
            ThesisReference::create([
                'thesis_id' => $thesis->id,
                'raw_text' => $ref['raw_text'] ?? '',
                'authors' => $ref['authors'] ?? null,
                'title' => $ref['title'] ?? null,
                'year' => $ref['year'] ?? null,
                'source' => $ref['source'] ?? null,
                'volume' => $ref['volume'] ?? null,
                'pages' => $ref['pages'] ?? null,
                'doi' => $ref['doi'] ?? null,
                'url' => $ref['url'] ?? null,
                'order' => $ref['order'] ?? 0,
            ]);
        }
    }

    /**
     * Store extracted chapters in the database.
     */
    protected function storeChapters(Thesis $thesis, array $chapters): void
    {
        $thesis->chapters()->delete();

        foreach ($chapters as $chapter) {
            ThesisChapter::create([
                'thesis_id' => $thesis->id,
                'chapter_number' => $chapter['chapter_number'] ?? 0,
                'title' => $chapter['title'] ?? '',
                'page_start' => $chapter['page_start'] ?? null,
                'page_end' => $chapter['page_end'] ?? null,
                'order' => $chapter['order'] ?? 0,
            ]);
        }
    }

    /**
     * Store extracted table of contents in the database.
     */
    protected function storeToc(Thesis $thesis, array $tocEntries): void
    {
        $thesis->tableOfContents()->delete();

        foreach ($tocEntries as $entry) {
            ThesisTableOfContent::create([
                'thesis_id' => $thesis->id,
                'title' => $entry['title'] ?? '',
                'depth' => $entry['depth'] ?? 0,
                'page_number' => $entry['page_number'] ?? null,
                'order' => $entry['order'] ?? 0,
            ]);
        }
    }

    /**
     * Store extracted keywords in the database.
     */
    protected function storeKeywords(Thesis $thesis, array $keywords): void
    {
        $thesis->keywords()->delete();

        foreach ($keywords as $kw) {
            ThesisKeyword::create([
                'thesis_id' => $thesis->id,
                'keyword' => $kw['keyword'] ?? '',
                'relevance_score' => $kw['relevance_score'] ?? 0,
            ]);
        }
    }

    /**
     * Store the embedding vector in the database.
     */
    protected function storeEmbedding(Thesis $thesis, array $embeddingData): void
    {
        if (empty($embeddingData['embedding'])) {
            return;
        }

        ThesisVector::updateOrCreate(
            ['thesis_id' => $thesis->id],
            [
                'embedding' => $embeddingData['embedding'],
                'model_version' => $embeddingData['model_version'] ?? 'unknown',
            ]
        );
    }

    /**
     * Check similarity of this thesis against existing theses at the CHAPTER /
     * TEXT level (shared 3-word phrases via /deep-compare) — the same engine as
     * the upload gate and the Similarity Check page. Stores only meaningful
     * textual overlaps (≥ 20%) with bands: 20–40% = related, ≥ 40% = high.
     */
    protected function checkSimilarity(Thesis $thesis, string $filePath): void
    {
        if (!file_exists($filePath)) {
            return;
        }

        $others = Thesis::where('id', '!=', $thesis->id)
            ->whereNotNull('file_path')
            ->limit(80)
            ->get(['id', 'file_path']);

        if ($others->isEmpty()) {
            return;
        }

        $bytes = file_get_contents($filePath);

        // Clear old similarity records for this thesis
        $thesis->similarities()->delete();

        foreach ($others as $other) {
            $otherPath = $this->resolvePdf($other->file_path);
            if (!$otherPath) {
                continue;
            }

            try {
                $response = Http::timeout(240)
                    ->attach('query_file', $bytes, 'thesis.pdf')
                    ->attach('target_file', file_get_contents($otherPath), basename($otherPath))
                    ->post("{$this->aiServiceUrl}/deep-compare");

                if (!$response->successful()) {
                    continue;
                }
                $score = (float) $response->json('overall_score', 0); // 0–1
            } catch (\Throwable $e) {
                Log::warning("Deep-compare failed for thesis {$thesis->id} vs {$other->id}: " . $e->getMessage());
                continue;
            }

            $pct = $score * 100;
            if ($pct < 20) {
                continue; // not textually similar — don't clutter
            }

            ThesisSimilarity::create([
                'thesis_id' => $thesis->id,
                'similar_thesis_id' => $other->id,
                'similarity_score' => round($score, 4),
                'level' => $pct >= 40 ? 'high' : 'related',
            ]);
        }

        $count = $thesis->similarities()->count();
        if ($count > 0) {
            Log::info("Thesis {$thesis->id} has {$count} textually-similar theses");
        }
    }

    /** Resolve a disk-relative PDF path to an absolute path that exists, or null. */
    protected function resolvePdf(?string $relative): ?string
    {
        if (!$relative) {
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
}
