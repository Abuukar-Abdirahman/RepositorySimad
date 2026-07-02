<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Department;
use App\Models\DownloadLog;
use App\Models\Faculty;
use App\Models\SearchLog;
use App\Models\Thesis;
use Filament\Widgets\Widget;

/**
 * Rector KPI cards — university-wide (never role-scoped), each a branded
 * emerald gradient tile with a live 6-month sparkline. Reuses the shared
 * `filament.widgets.stats-modern` view so it matches the admin dashboard.
 */
class RectorStatsOverview extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.stats-modern';

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $totalTheses = Thesis::query()->count();
        $activeTheses = Thesis::query()->where('status', 'active')->count();
        $faculties = Faculty::query()->count();
        $departments = Department::query()->count();
        $totalDownloads = (int) Thesis::query()->sum('downloads_count');
        $totalViews = (int) Thesis::query()->sum('views_count');

        // Theses added in the current calendar year — a simple "this year" pulse.
        $thisYear = Thesis::query()->whereYear('created_at', now()->year)->count();

        // Distinct thesis supervisors and total public searches run.
        $supervisors = (int) Thesis::query()->whereNotNull('supervisor_name')->distinct()->count('supervisor_name');
        $searches = SearchLog::query()->count();

        $thesesCumulative = $this->trend(fn ($s, $e) => Thesis::query()->where('created_at', '<=', $e)->count());
        $thesesNew = $this->trend(fn ($s, $e) => Thesis::query()->whereBetween('created_at', [$s, $e])->count());
        $downloadsTrend = $this->trend(fn ($s, $e) => DownloadLog::query()->whereBetween('downloaded_at', [$s, $e])->count());
        $thisYearTrend = $this->trend(fn ($s, $e) => Thesis::query()->whereBetween('created_at', [$s, $e])->count());
        $searchTrend = $this->trend(fn ($s, $e) => SearchLog::query()->whereBetween('searched_at', [$s, $e])->count());

        $cards = [
            ['label' => 'Total Theses', 'value' => number_format($totalTheses), 'desc' => number_format($activeTheses) . ' active', 'icon' => 'heroicon-m-document-text', 'from' => '#10b981', 'to' => '#047857', 'trend' => $thesesCumulative],
            ['label' => 'Faculties', 'value' => number_format($faculties), 'desc' => number_format($departments) . ' departments', 'icon' => 'heroicon-m-building-library', 'from' => '#34d399', 'to' => '#059669', 'trend' => $thesesNew],
            ['label' => 'Downloads', 'value' => number_format($totalDownloads), 'desc' => number_format($totalViews) . ' views', 'icon' => 'heroicon-m-arrow-down-tray', 'from' => '#2dd4bf', 'to' => '#0f766e', 'trend' => $downloadsTrend],
            ['label' => 'Added This Year', 'value' => number_format($thisYear), 'desc' => 'Uploaded in ' . now()->year, 'icon' => 'heroicon-m-arrow-trending-up', 'from' => '#22c55e', 'to' => '#15803d', 'trend' => $thisYearTrend],
            ['label' => 'Supervisors', 'value' => number_format($supervisors), 'desc' => 'Distinct supervisors', 'icon' => 'heroicon-m-user-group', 'from' => '#0ea5e9', 'to' => '#0369a1', 'trend' => $thesesNew],
            ['label' => 'Searches', 'value' => number_format($searches), 'desc' => 'Public search queries', 'icon' => 'heroicon-m-magnifying-glass', 'from' => '#14b8a6', 'to' => '#0f766e', 'trend' => $searchTrend],
        ];

        foreach ($cards as &$card) {
            $card['spark'] = $this->sparkPoints($card['trend']);
        }

        return ['cards' => $cards];
    }

    /**
     * @param  callable(\Carbon\Carbon, \Carbon\Carbon): int  $counter
     * @return array<int, int>
     */
    protected function trend(callable $counter): array
    {
        $points = [];

        for ($i = 5; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonths($i);
            $end = (clone $start)->endOfMonth();
            $points[] = (int) $counter($start, $end);
        }

        return $points;
    }

    /** Turn a trend array into an SVG polyline points string (viewBox 100×28). */
    protected function sparkPoints(array $data): string
    {
        $n = count($data);

        if ($n === 0) {
            return '';
        }

        $w = 100;
        $h = 28;
        $pad = 4;
        $min = min($data);
        $range = max(1, max($data) - $min);

        $points = [];
        foreach ($data as $i => $v) {
            $x = $n > 1 ? ($i / ($n - 1)) * $w : 0;
            $y = ($h - $pad) - (($v - $min) / $range) * ($h - 2 * $pad);
            $points[] = round($x, 1) . ',' . round($y, 1);
        }

        return implode(' ', $points);
    }
}
