<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DownloadLog;
use App\Models\Thesis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ThesisDownloadController extends Controller
{
    /** Stream a thesis PDF as a download (admin/faculty — any status). */
    public function download(Thesis $thesis): BinaryFileResponse
    {
        abort_unless((bool) $thesis->file_path, 404, 'This thesis has no PDF.');

        // Resolve the file on disk (default disk, with private/public fallback).
        $full = Storage::disk(config('thesis.upload.storage_disk', 'local'))->path($thesis->file_path);
        if (! is_file($full)) {
            foreach (['app/private/', 'app/public/'] as $prefix) {
                $alt = storage_path($prefix . $thesis->file_path);
                if (is_file($alt)) {
                    $full = $alt;
                    break;
                }
            }
        }
        abort_unless(is_file($full), 404, 'PDF file not found on disk.');

        $thesis->incrementDownloads();

        if (auth()->id()) {
            DownloadLog::create([
                'user_id' => auth()->id(),
                'thesis_id' => $thesis->id,
                'ip_address' => request()->ip(),
            ]);
        }

        $name = Str::slug($thesis->title ?: 'thesis') . '.pdf';

        return response()->download($full, $name, ['Content-Type' => 'application/pdf']);
    }
}
