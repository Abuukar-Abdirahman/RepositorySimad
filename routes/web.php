<?php

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SimilarityCheckController;
use App\Http\Controllers\Admin\ThesisDownloadController;
use App\Http\Controllers\Public\BrowseController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\ThesisController;
use Illuminate\Support\Facades\Route;

// ── Public Routes ──
Route::get('/', [HomeController::class, 'index']);
Route::get('/search', [SearchController::class, 'index']);
Route::get('/thesis/{slug}', [ThesisController::class, 'show']);
Route::get('/thesis/{slug}/download', [ThesisController::class, 'download']);
Route::get('/browse/departments', [BrowseController::class, 'departments']);
Route::get('/browse/departments/{id}', [BrowseController::class, 'department']);

// ── Admin API ──
Route::middleware('auth')->group(function () {
    Route::post('/admin/api/check-similarity', [SimilarityCheckController::class, 'check'])
        ->name('admin.check-similarity');

    // Lightweight info page for a similar thesis (abstract, keywords, details),
    // opened in a new tab from the duplicate-check modal.
    Route::get('/admin/thesis-info/{thesis}', [SimilarityCheckController::class, 'info'])
        ->name('admin.thesis-info');

    // Download a similar thesis's PDF from the info page (admin review — ignores
    // the public is_downloadable flag and does not count toward download stats).
    Route::get('/admin/thesis-info/{thesis}/download', [SimilarityCheckController::class, 'download'])
        ->name('admin.thesis-download');

    // System reports — print-friendly PDF view + Excel export.
    Route::get('/admin/reports/print', [ReportController::class, 'print'])
        ->name('admin.reports.print');
    Route::get('/admin/reports/export', [ReportController::class, 'export'])
        ->name('admin.reports.export');

    // Downloads report — stream a thesis PDF.
    Route::get('/admin/thesis/{thesis}/download', [ThesisDownloadController::class, 'download'])
        ->name('admin.thesis.download');
});
