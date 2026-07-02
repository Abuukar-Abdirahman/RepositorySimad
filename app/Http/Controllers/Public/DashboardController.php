<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return Inertia::render('Dashboard', [
            'downloads' => $user->downloadLogs()
                ->with('thesis:id,title,slug,author_name')
                ->latest('downloaded_at')
                ->limit(10)
                ->get(),
            'bookmarks' => $user->bookmarks()
                ->with('thesis:id,title,slug,author_name')
                ->latest('created_at')
                ->limit(10)
                ->get(),
        ]);
    }
}
