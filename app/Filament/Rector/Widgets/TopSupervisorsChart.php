<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Thesis;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

/**
 * The 10 most active supervisors by number of theses supervised. University-wide.
 */
class TopSupervisorsChart extends ChartWidget
{
    protected ?string $heading = 'Most Active Supervisors';

    protected static ?int $sort = 7;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = Thesis::query()
            ->select('supervisor_name', DB::raw('count(*) as total'))
            ->whereNotNull('supervisor_name')
            ->where('supervisor_name', '!=', '')
            ->groupBy('supervisor_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        if ($rows->isEmpty()) {
            return [
                'datasets' => [['label' => 'Theses', 'data' => [0]]],
                'labels' => ['No data yet'],
            ];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Theses supervised',
                    'data' => $rows->pluck('total')->toArray(),
                    'backgroundColor' => '#047857',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 26,
                ],
            ],
            'labels' => $rows->pluck('supervisor_name')->toArray(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => ['display' => false],
                'tooltip' => ['backgroundColor' => '#065F46', 'padding' => 10, 'cornerRadius' => 8, 'displayColors' => false],
            ],
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => 'rgba(0,0,0,0.05)', 'drawBorder' => false]],
                'y' => ['grid' => ['display' => false, 'drawBorder' => false]],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}
