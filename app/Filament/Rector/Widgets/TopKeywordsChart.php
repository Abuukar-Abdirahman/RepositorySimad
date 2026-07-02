<?php

namespace App\Filament\Rector\Widgets;

use App\Models\ThesisKeyword;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

/**
 * The 12 most common AI-extracted keywords across the whole repository — shows
 * the dominant research themes at SIMAD. University-wide.
 */
class TopKeywordsChart extends ChartWidget
{
    protected ?string $heading = 'Top Research Keywords';

    protected static ?int $sort = 6;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = ThesisKeyword::query()
            ->select('keyword', DB::raw('count(*) as total'))
            ->groupBy('keyword')
            ->orderByDesc('total')
            ->limit(12)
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
                    'label' => 'Theses using this keyword',
                    'data' => $rows->pluck('total')->toArray(),
                    'backgroundColor' => '#0E8A4A',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 26,
                ],
            ],
            'labels' => $rows->pluck('keyword')->toArray(),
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
