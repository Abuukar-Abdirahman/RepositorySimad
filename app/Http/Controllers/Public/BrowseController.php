<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Thesis;
use Inertia\Inertia;

class BrowseController extends Controller
{
    public function departments()
    {
        return Inertia::render('BrowseDepartments', [
            'departments' => Department::with('faculty')
                ->withCount([
                    'theses as theses_count' => fn ($query) => $query->where('status', 'active'),
                ])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function department(int $id)
    {
        $department = Department::with('faculty')->findOrFail($id);
        $theses = Thesis::with('department', 'keywords')
            ->where('department_id', $id)
            ->where('status', 'active')
            ->latest()
            ->get();

        return Inertia::render('Search', [
            'results' => $theses,
            'query' => '',
            'filters' => ['department' => $id],
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'years' => Thesis::active()
                ->whereNotNull('academic_year')
                ->distinct()
                ->orderByDesc('academic_year')
                ->pluck('academic_year'),
        ]);
    }
}
