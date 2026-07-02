<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Thesis;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

/**
 * Theses per academic year (e.g. 2024-2025) — shows output volume over the
 * collection's lifespan. University-wide.
 */
class ThesesByYearChart extends ChartWidget
{
    protected ?string $heading = 'Theses by Academic Year';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = Thesis::query()
            ->select('academic_year', DB::raw('count(*) as total'))
            ->whereNotNull('academic_year')
            ->groupBy('academic_year')
            ->orderBy('academic_year')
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
                    'label' => 'Theses',
                    'data' => $rows->pluck('total')->toArray(),
                    'backgroundColor' => '#10B981',
                    'borderRadius' => 8,
                    'borderSkipped' => false,
                    'maxBarThickness' => 64,
                ],
            ],
            'labels' => $rows->pluck('academic_year')->toArray(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
                'tooltip' => ['backgroundColor' => '#065F46', 'padding' => 10, 'cornerRadius' => 8, 'displayColors' => false],
            ],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => 'rgba(0,0,0,0.05)', 'drawBorder' => false]],
                'x' => ['grid' => ['display' => false, 'drawBorder' => false]],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}
