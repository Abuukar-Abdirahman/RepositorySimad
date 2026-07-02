<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\SearchLog;
use App\Models\Thesis;
use App\Services\SemanticSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class SearchController extends Controller
{
    public function __construct(protected SemanticSearchService $semanticSearch)
    {
    }

    public function index(Request $request)
    {
        $query = $request->get('q', '');
        $departmentId = $request->get('department');
        $year = $request->get('year');

        if ($query) {
            $results = $this->search(trim($query), $departmentId, $year);

            $this->logSearch($request, $query, $results->count(), $departmentId, $year);
        } else {
            $theses = Thesis::with('department', 'keywords')
                ->active()
                ->latest();

            if ($departmentId) {
                $theses->where('department_id', (int) $departmentId);
            }

            if ($year) {
                $theses->where('academic_year', $year);
            }

            $results = $theses->get();
        }

        return Inertia::render('Search', [
            'results' => $results,
            'query' => $query,
            'filters' => [
                'department' => $departmentId,
                'year' => $year,
            ],
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'years' => Thesis::active()
                ->whereNotNull('academic_year')
                ->distinct()
                ->orderByDesc('academic_year')
                ->pluck('academic_year'),
        ]);
    }

    /**
     * Meaning-based search: rank theses by how close they are in MEANING to the
     * query (via embeddings), then merge in exact keyword/author/title matches
     * so literal lookups (e.g. an author's name) still work. Falls back to plain
     * keyword search if the AI service is unavailable.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\Thesis>
     */
    protected function search(string $query, $departmentId, $year)
    {
        // Ids of theses that pass the department/year filters — semantic ranking
        // is restricted to this set so filters always apply.
        $allowedIds = $this->filteredThesisIds($departmentId, $year);

        $semanticOrder = [];
        $scores = [];

        // Semantic pass (needs >= 3 chars to be meaningful; "de" stays literal).
        if (mb_strlen($query) >= 3) {
            $queryEmbedding = $this->semanticSearch->embedQuery($query);

            if ($queryEmbedding !== null) {
                $ranked = $this->semanticSearch->rankByQuery($queryEmbedding, $allowedIds);
                $semanticOrder = $ranked->keys()->all();
                $scores = $ranked->all();
            }
        }

        // Keyword pass — exact substring matches the embedding might miss
        // (author names, exact years, supervisor, etc.).
        $keywordIds = $this->keywordMatchIds($query, $allowedIds);

        // Merge: semantic matches first (best meaning first), then any keyword
        // matches not already covered, preserving order.
        $orderedIds = collect($semanticOrder)
            ->merge($keywordIds)
            ->unique()
            ->values();

        if ($orderedIds->isEmpty()) {
            return collect();
        }

        $theses = Thesis::with('department', 'keywords')
            ->whereIn('id', $orderedIds)
            ->get()
            ->keyBy('id');

        // Re-order to match the merged relevance order and attach the score.
        return $orderedIds
            ->map(function ($id) use ($theses, $scores) {
                $thesis = $theses->get($id);
                if ($thesis) {
                    $thesis->relevance = $scores[$id] ?? null;
                }
                return $thesis;
            })
            ->filter()
            ->values();
    }

    /**
     * Thesis ids (active) that satisfy the department/year filters, or null when
     * no filter is set (meaning "all theses").
     *
     * @return int[]|null
     */
    protected function filteredThesisIds($departmentId, $year): ?array
    {
        if (! $departmentId && ! $year) {
            return null;
        }

        $q = Thesis::active();

        if ($departmentId) {
            $q->where('department_id', (int) $departmentId);
        }

        if ($year) {
            $q->where('academic_year', $year);
        }

        return $q->pluck('id')->all();
    }

    /**
     * Plain keyword (substring) match — the original search behaviour, used to
     * complement the semantic results.
     *
     * @return int[]
     */
    protected function keywordMatchIds(string $query, ?array $allowedIds): array
    {
        $like = '%' . $query . '%';

        $builder = Thesis::active()
            ->where(function ($q) use ($like) {
                $q->where('title', 'ilike', $like)
                    ->orWhere('author_name', 'ilike', $like)
                    ->orWhere('author_name_2', 'ilike', $like)
                    ->orWhere('author_name_3', 'ilike', $like)
                    ->orWhere('supervisor_name', 'ilike', $like)
                    ->orWhere('abstract', 'ilike', $like)
                    ->orWhere('ai_abstract', 'ilike', $like)
                    ->orWhere('academic_year', 'ilike', $like)
                    ->orWhere('language', 'ilike', $like)
                    ->orWhereHas('department', function ($d) use ($like) {
                        $d->where('name', 'ilike', $like)
                            ->orWhereHas('faculty', fn ($f) => $f->where('name', 'ilike', $like));
                    })
                    ->orWhereHas('keywords', fn ($k) => $k->where('keyword', 'ilike', $like));
            });

        if ($allowedIds !== null) {
            $builder->whereIn('id', $allowedIds);
        }

        return $builder->latest()->pluck('id')->all();
    }

    /**
     * Record a public search so the "Popular Searches" report has data.
     * Skips very short queries and de-dupes rapid repeats (the live-search
     * box fires as the user types, so we keep one entry per query/visitor
     * within a short window).
     */
    protected function logSearch(Request $request, string $query, int $count, $departmentId, $year): void
    {
        $query = trim($query);

        if (mb_strlen($query) < 3) {
            return;
        }

        $dedupeKey = 'searchlog:' . md5(($request->ip() ?? '') . '|' . mb_strtolower($query));

        if (Cache::has($dedupeKey)) {
            return;
        }

        Cache::put($dedupeKey, true, now()->addSeconds(30));

        SearchLog::create([
            'user_id' => auth()->id(),
            'query' => mb_substr($query, 0, 500),
            'results_count' => $count,
            'top_similarity_score' => null,
            'department_filter' => $departmentId ? (string) $departmentId : null,
            'year_filter' => $year ? (string) $year : null,
            'searched_at' => now(),
        ]);
    }
}
