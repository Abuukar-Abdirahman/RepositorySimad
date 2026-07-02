<?php

namespace App\Filament\Widgets;

use App\Models\Department;
use Filament\Widgets\ChartWidget;

class ThesesByDepartmentChart extends ChartWidget
{
    protected ?string $heading = 'Theses by Department';
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        // Visible to everyone signed in. Head now sees their whole faculty's
        // departments, so the per-department breakdown is meaningful for them too.
        return (bool) auth()->user();
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $query = Department::withCount('theses');

        if (($user?->hasRole('faculty') || $user?->hasRole('head')) && $user->faculty_id) {
            $query->where('faculty_id', $user->faculty_id);
        }

        $departments = $query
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
                'legend' => [
                    'position' => 'right',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 14],
                ],
                'tooltip' => [
                    'backgroundColor' => '#065F46',
                    'padding' => 10,
                    'cornerRadius' => 8,
                ],
            ],
            'cutout' => '62%',
            'maintainAspectRatio' => false,
        ];
    }
}
