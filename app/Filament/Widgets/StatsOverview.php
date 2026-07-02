<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ThesisResource;
use App\Models\Department;
use App\Models\DownloadLog;
use Filament\Widgets\Widget;

/**
 * Dashboard KPI cards — each rendered as its own coloured gradient tile with
 * a live 6-month sparkline. Custom view (instead of StatsOverviewWidget) so we
 * fully control the look.
 */
class StatsOverview extends Widget
{
    protected static ?int $sort = 1;

    // Render inline (not lazily) so the grid keeps our full-width column span.
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.stats-modern';

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $user = auth()->user();
        $isSuperAdmin = $user?->hasRole('super_admin');

        // Same role-scoped base query used across the admin.
        $thesisQuery = ThesisResource::getEloquentQuery();

        $totalTheses = (clone $thesisQuery)->count();
        $activeTheses = (clone $thesisQuery)->where('status', 'active')->count();
        $totalDownloads = (int) (clone $thesisQuery)->sum('downloads_count');
        $totalViews = (int) (clone $thesisQuery)->sum('views_count');
        $pending = (clone $thesisQuery)->whereIn('extraction_status', ['pending', 'processing'])->count();
        $flagged = (clone $thesisQuery)->where('extraction_status', 'flagged')->count();

        if ($isSuperAdmin) {
            $totalDepartments = Department::count();
        } elseif (($user?->hasRole('faculty') || $user?->hasRole('head')) && $user->faculty_id) {
            $totalDepartments = Department::where('faculty_id', $user->faculty_id)->count();
        } else {
            $totalDepartments = 0;
        }

        // Real 6-month trends for the sparklines.
        $thesesCumulative = $this->trend(fn ($s, $e) => (clone $thesisQuery)->where('created_at', '<=', $e)->count());
        $thesesNew = $this->trend(fn ($s, $e) => (clone $thesisQuery)->whereBetween('created_at', [$s, $e])->count());
        $downloadsTrend = $this->trend(fn ($s, $e) => DownloadLog::whereBetween('downloaded_at', [$s, $e])->count());
        $pendingTrend = $this->trend(fn ($s, $e) => (clone $thesisQuery)->whereIn('extraction_status', ['pending', 'processing'])->whereBetween('created_at', [$s, $e])->count());
        $flaggedTrend = $this->trend(fn ($s, $e) => (clone $thesisQuery)->where('extraction_status', 'flagged')->whereBetween('created_at', [$s, $e])->count());

        // Brand-only palette: every card is a distinct shade of the SIMAD
        // emerald/green family so the dashboard stays on-brand with the logo.
        $cards = [
            ['label' => 'Total Theses', 'value' => number_format($totalTheses), 'desc' => "{$activeTheses} active", 'icon' => 'heroicon-m-document-text', 'from' => '#10b981', 'to' => '#047857', 'trend' => $thesesCumulative],
            ['label' => 'Departments', 'value' => number_format($totalDepartments), 'desc' => 'Academic departments', 'icon' => 'heroicon-m-academic-cap', 'from' => '#34d399', 'to' => '#059669', 'trend' => $thesesNew],
            ['label' => 'Downloads', 'value' => number_format($totalDownloads), 'desc' => number_format($totalViews) . ' views', 'icon' => 'heroicon-m-arrow-down-tray', 'from' => '#2dd4bf', 'to' => '#0f766e', 'trend' => $downloadsTrend],
            ['label' => 'Pending', 'value' => number_format($pending), 'desc' => 'Awaiting AI', 'icon' => 'heroicon-m-clock', 'from' => '#22c55e', 'to' => '#15803d', 'trend' => $pendingTrend],
            ['label' => 'Flagged', 'value' => number_format($flagged), 'desc' => 'Duplicates', 'icon' => 'heroicon-m-exclamation-triangle', 'from' => '#0e8a4a', 'to' => '#07522c', 'trend' => $flaggedTrend],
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
