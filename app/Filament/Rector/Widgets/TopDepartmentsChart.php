<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Department;
use Filament\Widgets\ChartWidget;

/**
 * Top 10 departments by thesis count, as a doughnut — shows where research
 * output concentrates across the university. University-wide.
 */
class TopDepartmentsChart extends ChartWidget
{
    protected ?string $heading = 'Top 10 Departments by Output';

    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $departments = Department::query()
            ->withCount('theses')
            ->orderByDesc('theses_count')
            ->limit(10)
            ->get()
            ->filter(fn ($d) => $d->theses_count > 0);

        if ($departments->isEmpty()) {
            return [
                'datasets' => [['label' => 'Theses', 'data' => [0]]],
                'labels' => ['No data yet'],
            ];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Theses',
                    'data' => $departments->pluck('theses_count')->toArray(),
                    'backgroundColor' => [
                        '#059669', '#10B981', '#34D399', '#0E8A4A', '#047857',
                        '#6EE7B7', '#065F46', '#22C55E', '#16A34A', '#A7F3D0',
                    ],
                    'borderColor' => '#ffffff',
                    'borderWidth' => 2,
                    'hoverOffset' => 8,
                ],
            ],
            'labels' => $departments->pluck('name')->toArray(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['position' => 'right', 'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14]],
                'tooltip' => ['backgroundColor' => '#065F46', 'padding' => 10, 'cornerRadius' => 8],
            ],
            'cutout' => '62%',
            'maintainAspectRatio' => false,
        ];
    }
}
