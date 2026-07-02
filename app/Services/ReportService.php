<?php

namespace App\Services;

use App\Filament\Resources\ThesisResource;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\SearchLog;
use App\Models\Thesis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Builds the data for every system report. Each report returns a uniform
 * structure ('title', 'columns', 'rows', 'summary', 'meta') so the same
 * Excel writer and print view can render any of them.
 *
 * All thesis-based reports start from ThesisResource::getEloquentQuery(),
 * so they automatically respect the signed-in user's role scoping
 * (super_admin = all, faculty dean = their faculty, head = their department).
 */
class ReportService
{
    /** Report key => human label, grouped for the picker. */
    public const REPORTS = [
        'Theses' => [
            'theses' => 'Theses Master List',
        ],
        'Summary counts' => [
            'by_department' => 'Theses by Department',
            'by_faculty' => 'Theses by Faculty',
            'by_year' => 'Theses by Academic Year',
        ],
        'Engagement' => [
            'most_downloaded' => 'Most Downloaded Theses',
            'most_viewed' => 'Most Viewed Theses',
            'popular_searches' => 'Popular Searches',
        ],
        'AI & Duplicates' => [
            'ai_status' => 'AI Extraction Status',
            'duplicates' => 'Flagged Duplicate Theses',
        ],
    ];

    /** Flat key => label map. */
    public static function flatList(): array
    {
        $flat = [];
        foreach (self::REPORTS as $items) {
            $flat += $items;
        }

        return $flat;
    }

    public static function label(string $key): string
    {
        return self::flatList()[$key] ?? 'Report';
    }

    public static function isValid(string $key): bool
    {
        return array_key_exists($key, self::flatList());
    }

    /**
     * Build a report.
     *
     * @param  array{department_id?:int|null, faculty_id?:int|null, academic_year?:string|null, status?:string|null, limit?:int|null}  $filters
     * @return array{key:string, title:string, columns:array<int,string>, rows:array<int,array<int,mixed>>, summary:array<string,mixed>, meta:array<int,string>, generated_at:string}
     */
    public function build(string $key, array $filters = []): array
    {
        $key = self::isValid($key) ? $key : 'theses';

        $data = match ($key) {
            'theses' => $this->thesesMasterList($filters),
            'by_department' => $this->byDepartment($filters),
            'by_faculty' => $this->byFaculty($filters),
            'by_year' => $this->byYear($filters),
            'most_downloaded' => $this->mostEngaged($filters, 'downloads_count', 'Downloads'),
            'most_viewed' => $this->mostEngaged($filters, 'views_count', 'Views'),
            'popular_searches' => $this->popularSearches($filters),
            'ai_status' => $this->aiStatus($filters),
            'duplicates' => $this->duplicates($filters),
        };

        return array_merge([
            'key' => $key,
            'title' => self::label($key),
            'columns' => [],
            'rows' => [],
            'summary' => [],
            'meta' => $this->describeFilters($filters),
            'generated_at' => Carbon::now()->format('Y-m-d H:i'),
        ], $data);
    }

    /** Apply the shared filters to a scoped thesis query. */
    protected function scopedTheses(array $filters): Builder
    {
        $query = ThesisResource::getEloquentQuery();

        if (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['faculty_id'])) {
            $query->whereHas('department', fn ($d) => $d->where('faculty_id', $filters['faculty_id']));
        }

        if (! empty($filters['academic_year'])) {
            $query->where('academic_year', $filters['academic_year']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    // ── Reports ───────────────────────────────────────────────────────

    protected function thesesMasterList(array $filters): array
    {
        $theses = $this->scopedTheses($filters)
            ->with('department.faculty')
            ->orderByDesc('created_at')
            ->get();

        $rows = $theses->map(fn (Thesis $t, int $i) => [
            $i + 1,
            $t->title,
            $t->getAuthorsString(),
            $t->supervisor_name ?: '—',
            $t->department?->name ?? '—',
            $t->department?->faculty?->name ?? '—',
            $t->academic_year ?: '—',
            ucfirst($t->status),
            ucfirst($t->extraction_status ?? '—'),
            (int) $t->downloads_count,
        ])->all();

        return [
            'columns' => ['#', 'Title', 'Authors', 'Supervisor', 'Department', 'Faculty', 'Year', 'Status', 'AI Status', 'Downloads'],
            'rows' => $rows,
            'summary' => [
                'Total theses' => $theses->count(),
                'Total downloads' => (int) $theses->sum('downloads_count'),
                'Total views' => (int) $theses->sum('views_count'),
            ],
        ];
    }

    protected function byDepartment(array $filters): array
    {
        $base = $this->scopedTheses($filters);
        $total = (clone $base)->count();

        $results = (clone $base)
            ->join('departments', 'theses.department_id', '=', 'departments.id')
            ->leftJoin('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->groupBy('departments.id', 'departments.name', 'departments.code', 'faculties.name')
            ->select('departments.name as dept', 'departments.code as code', 'faculties.name as faculty')
            ->selectRaw('count(*) as total')
            ->orderByDesc('total')
            ->get();

        $rows = $results->map(fn ($r, int $i) => [
            $i + 1,
            $r->dept,
            $r->code ?? '—',
            $r->faculty ?? '—',
            (int) $r->total,
            $total > 0 ? round($r->total / $total * 100, 1) . '%' : '0%',
        ])->all();

        return [
            'columns' => ['#', 'Department', 'Code', 'Faculty', 'Theses', '% of total'],
            'rows' => $rows,
            'summary' => [
                'Departments with theses' => $results->count(),
                'Total theses' => $total,
            ],
        ];
    }

    protected function byFaculty(array $filters): array
    {
        $base = $this->scopedTheses($filters);
        $total = (clone $base)->count();

        $results = (clone $base)
            ->join('departments', 'theses.department_id', '=', 'departments.id')
            ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->groupBy('faculties.id', 'faculties.name')
            ->select('faculties.name as faculty')
            ->selectRaw('count(*) as total')
            ->orderByDesc('total')
            ->get();

        $rows = $results->map(fn ($r, int $i) => [
            $i + 1,
            $r->faculty,
            (int) $r->total,
            $total > 0 ? round($r->total / $total * 100, 1) . '%' : '0%',
        ])->all();

        return [
            'columns' => ['#', 'Faculty', 'Theses', '% of total'],
            'rows' => $rows,
            'summary' => [
                'Faculties with theses' => $results->count(),
                'Total theses' => $total,
            ],
        ];
    }

    protected function byYear(array $filters): array
    {
        $base = $this->scopedTheses($filters);
        $total = (clone $base)->count();

        $results = (clone $base)
            ->whereNotNull('academic_year')
            ->groupBy('academic_year')
            ->select('academic_year')
            ->selectRaw('count(*) as total')
            ->orderBy('academic_year')
            ->get();

        $rows = $results->map(fn ($r, int $i) => [
            $i + 1,
            $r->academic_year,
            (int) $r->total,
            $total > 0 ? round($r->total / $total * 100, 1) . '%' : '0%',
        ])->all();

        return [
            'columns' => ['#', 'Academic Year', 'Theses', '% of total'],
            'rows' => $rows,
            'summary' => [
                'Years covered' => $results->count(),
                'Total theses' => $total,
            ],
        ];
    }

    protected function mostEngaged(array $filters, string $column, string $label): array
    {
        $limit = (int) ($filters['limit'] ?? 20);
        $limit = $limit > 0 ? min($limit, 200) : 20;

        $theses = $this->scopedTheses($filters)
            ->with('department')
            ->where($column, '>', 0)
            ->orderByDesc($column)
            ->limit($limit)
            ->get();

        $rows = $theses->map(fn (Thesis $t, int $i) => [
            $i + 1,
            $t->title,
            $t->getAuthorsString(),
            $t->department?->name ?? '—',
            $t->academic_year ?: '—',
            (int) $t->{$column},
        ])->all();

        return [
            'columns' => ['#', 'Title', 'Authors', 'Department', 'Year', $label],
            'rows' => $rows,
            'summary' => [
                "Theses shown (top {$limit})" => $theses->count(),
                "Total {$label}" => (int) $theses->sum($column),
            ],
        ];
    }

    protected function popularSearches(array $filters): array
    {
        $limit = (int) ($filters['limit'] ?? 20);
        $limit = $limit > 0 ? min($limit, 200) : 20;

        $results = SearchLog::query()
            ->whereNotNull('query')
            ->where('query', '!=', '')
            ->groupBy('query')
            ->select('query')
            ->selectRaw('count(*) as searches')
            ->selectRaw('avg(results_count) as avg_results')
            ->orderByDesc('searches')
            ->limit($limit)
            ->get();

        $rows = $results->map(fn ($r, int $i) => [
            $i + 1,
            $r->query,
            (int) $r->searches,
            round((float) $r->avg_results, 1),
        ])->all();

        return [
            'columns' => ['#', 'Search query', 'Times searched', 'Avg results'],
            'rows' => $rows,
            'summary' => [
                'Distinct queries shown' => $results->count(),
                'Total searches logged' => SearchLog::count(),
            ],
        ];
    }

    protected function aiStatus(array $filters): array
    {
        $base = $this->scopedTheses($filters);
        $total = (clone $base)->count();

        $results = (clone $base)
            ->groupBy('extraction_status')
            ->select('extraction_status')
            ->selectRaw('count(*) as total')
            ->orderByDesc('total')
            ->get();

        $rows = $results->map(fn ($r, int $i) => [
            $i + 1,
            ucfirst($r->extraction_status ?? 'unknown'),
            (int) $r->total,
            $total > 0 ? round($r->total / $total * 100, 1) . '%' : '0%',
        ])->all();

        return [
            'columns' => ['#', 'AI Status', 'Theses', '% of total'],
            'rows' => $rows,
            'summary' => [
                'Total theses' => $total,
                'Flagged duplicates' => (clone $base)->where('extraction_status', 'flagged')->count(),
            ],
        ];
    }

    protected function duplicates(array $filters): array
    {
        $theses = $this->scopedTheses($filters)
            ->with(['department', 'similarities' => fn ($q) => $q->orderByDesc('similarity_score')])
            ->where(function ($q) {
                $q->where('extraction_status', 'flagged')
                    ->orWhereHas('similarities', fn ($s) => $s->whereIn('level', ['blocked', 'warning']));
            })
            ->get();

        $rows = $theses->map(function (Thesis $t, int $i) {
            $top = $t->similarities->first();

            return [
                $i + 1,
                $t->title,
                $t->department?->name ?? '—',
                ucfirst($t->extraction_status ?? '—'),
                $top ? round($top->similarity_score * 100, 1) . '%' : '—',
                $top?->level ? ucfirst($top->level) : '—',
            ];
        })->all();

        return [
            'columns' => ['#', 'Title', 'Department', 'AI Status', 'Top similarity', 'Level'],
            'rows' => $rows,
            'summary' => [
                'Flagged / similar theses' => $theses->count(),
            ],
        ];
    }

    // ── Helpers ───────────────────────────────────────────────────────

    /** A human description of the active filters, for the report header. */
    protected function describeFilters(array $filters): array
    {
        $meta = [];

        // Lead with the department scope so it reads as the report title:
        // the selected department's name, or "All Departments" when none is chosen.
        if (! empty($filters['department_id']) && $dept = Department::find($filters['department_id'])) {
            $meta[] = $dept->name;
        } else {
            $meta[] = 'All Departments';
        }

        if (! empty($filters['faculty_id']) && $faculty = Faculty::find($filters['faculty_id'])) {
            $meta[] = "Faculty: {$faculty->name}";
        }

        if (! empty($filters['academic_year'])) {
            $meta[] = "Academic year: {$filters['academic_year']}";
        }

        if (! empty($filters['status'])) {
            $meta[] = 'Status: ' . ucfirst($filters['status']);
        }

        return $meta;
    }
}
