<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Thesis;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        return Inertia::render('Home', [
            'stats' => [
                'theses' => Thesis::where('status', 'active')->count(),
                'departments' => Department::count(),
                'downloads' => (int) Thesis::sum('downloads_count'),
            ],
            'recentTheses' => Thesis::with('department')
                ->where('status', 'active')
                ->latest()
                ->limit(6)
                ->get(),
            'departments' => Department::withCount([
                'theses as theses_count' => fn ($query) => $query->where('status', 'active'),
            ])
                ->orderByDesc('theses_count')
                ->get(),
        ]);
    }
}
