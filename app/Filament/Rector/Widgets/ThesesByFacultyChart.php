<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Faculty;
use Filament\Widgets\ChartWidget;

/**
 * Theses per faculty — a horizontal performance ranking across all nine
 * faculties. University-wide (the rector always sees every faculty).
 */
class ThesesByFacultyChart extends ChartWidget
{
    protected ?string $heading = 'Theses by Faculty';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $faculties = Faculty::query()
            ->withCount('theses')
            ->orderByDesc('theses_count')
            ->get()
            ->filter(fn ($f) => $f->theses_count > 0)
            ->values();

        if ($faculties->isEmpty()) {
            return [
                'datasets' => [['label' => 'Theses', 'data' => [0]]],
                'labels' => ['No data yet'],
            ];
        }

        $palette = [
            '#059669', '#10B981', '#34D399', '#0E8A4A', '#047857',
            '#6EE7B7', '#065F46', '#22C55E', '#16A34A', '#15803D',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Theses',
                    'data' => $faculties->pluck('theses_count')->toArray(),
                    'backgroundColor' => $faculties->map(fn ($f, $i) => $palette[$i % count($palette)])->toArray(),
                    'borderRadius' => 8,
                    'borderSkipped' => false,
                    'maxBarThickness' => 48,
                ],
            ],
            'labels' => $faculties->pluck('name')->toArray(),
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
