<?php

namespace App\Services;

use App\Models\ThesisVector;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Meaning-based ("semantic") search: turns the user's query into a vector and
 * ranks theses by how close their stored embedding is, so results that talk
 * about the SAME topic surface even when they share no words with the query.
 */
class SemanticSearchService
{
    protected string $aiServiceUrl;

    public function __construct()
    {
        $this->aiServiceUrl = config('thesis.ai.service_url', 'http://localhost:8001');
    }

    /**
     * Embed the query text via the Python AI service.
     * Returns the 384-dim vector, or null if the service is unavailable.
     */
    public function embedQuery(string $query): ?array
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return null;
        }

        // The live-search box re-fires as the user types, so cache identical
        // query embeddings briefly to avoid hammering the AI service.
        $cacheKey = 'qembed:' . md5(mb_strtolower($query));

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($query) {
            try {
                $response = Http::timeout(15)->post("{$this->aiServiceUrl}/embed", ['text' => $query]);

                if (! $response->ok()) {
                    Log::warning('Semantic search: /embed returned ' . $response->status());
                    return null;
                }

                $embedding = $response->json('embedding', []);

                return empty($embedding) ? null : $embedding;
            } catch (\Throwable $e) {
                Log::warning('Semantic search: AI service unreachable - ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Rank theses by cosine similarity between the query vector and each stored
     * thesis vector. Only thesis ids in $allowedIds are considered (so filters
     * such as department/year still apply).
     *
     * @param  array      $queryEmbedding  the query's 384-dim vector
     * @param  int[]|null $allowedIds      restrict to these thesis ids (null = all)
     * @return Collection<int, float>      [thesis_id => similarity_score], best first
     */
    public function rankByQuery(array $queryEmbedding, ?array $allowedIds = null, float $threshold = 0.18): Collection
    {
        $queryNorm = $this->norm($queryEmbedding);

        if ($queryNorm == 0.0) {
            return collect();
        }

        $query = ThesisVector::query()->select('thesis_id', 'embedding');

        if ($allowedIds !== null) {
            if (empty($allowedIds)) {
                return collect();
            }
            $query->whereIn('thesis_id', $allowedIds);
        }

        $scores = [];

        $query->chunk(200, function ($vectors) use (&$scores, $queryEmbedding, $queryNorm, $threshold) {
            foreach ($vectors as $vec) {
                $embedding = $vec->embedding; // cast to array on the model
                if (! is_array($embedding) || empty($embedding)) {
                    continue;
                }

                $score = $this->cosine($queryEmbedding, $queryNorm, $embedding);

                if ($score >= $threshold) {
                    $scores[$vec->thesis_id] = round($score, 4);
                }
            }
        });

        return collect($scores)->sortDesc();
    }

    /**
     * Cosine similarity given the query vector + its pre-computed norm.
     */
    protected function cosine(array $query, float $queryNorm, array $doc): float
    {
        $dot = 0.0;
        $docNorm = 0.0;
        $len = min(count($query), count($doc));

        for ($i = 0; $i < $len; $i++) {
            $dot += $query[$i] * $doc[$i];
            $docNorm += $doc[$i] * $doc[$i];
        }

        $docNorm = sqrt($docNorm);

        if ($docNorm == 0.0) {
            return 0.0;
        }

        return $dot / ($queryNorm * $docNorm);
    }

    protected function norm(array $vec): float
    {
        $sum = 0.0;
        foreach ($vec as $v) {
            $sum += $v * $v;
        }
        return sqrt($sum);
    }
}
