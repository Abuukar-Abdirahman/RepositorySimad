<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DownloadLog;
use App\Models\Thesis;
use App\Models\ThesisSimilarity;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ThesisController extends Controller
{
    public function show(string $slug)
    {
        $thesis = Thesis::where('slug', $slug)
            ->where('status', 'active')
            ->with(['department.faculty', 'keywords', 'chapters', 'tableOfContents', 'references'])
            ->firstOrFail();

        $thesis->incrementViews();

        // Get related theses via similarity
        $relatedTheses = [];
        $similarities = ThesisSimilarity::where('thesis_id', $thesis->id)
            ->orderByDesc('similarity_score')
            ->limit(6)
            ->get();

        if ($similarities->isNotEmpty()) {
            $relatedIds = $similarities->pluck('similar_thesis_id');
            $related = Thesis::whereIn('id', $relatedIds)
                ->where('status', 'active')
                ->get();

            $relatedTheses = $related->map(function ($t) use ($similarities) {
                $sim = $similarities->firstWhere('similar_thesis_id', $t->id);
                $t->similarity_score = $sim ? $sim->similarity_score : 0;
                return $t;
            })->sortByDesc('similarity_score')->values();
        }

        return Inertia::render('ThesisDetail', [
            'thesis' => $thesis,
            'relatedTheses' => $relatedTheses,
        ]);
    }

    public function download(string $slug)
    {
        $thesis = Thesis::where('slug', $slug)
            ->where('status', 'active')
            ->where('is_downloadable', true)
            ->firstOrFail();

        $filePath = $thesis->file_path;

        if (!Storage::disk('local')->exists($filePath)) {
            abort(404, 'PDF file not found');
        }

        $thesis->incrementDownloads();

        // Log the download if user is logged in
        if (auth()->id()) {
            DownloadLog::create([
                'user_id' => auth()->id(),
                'thesis_id' => $thesis->id,
                'ip_address' => request()->ip(),
            ]);
        }

        $fullPath = Storage::disk('local')->path($filePath);
        $fileName = $thesis->slug . '.pdf';

        return response()->download($fullPath, $fileName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
