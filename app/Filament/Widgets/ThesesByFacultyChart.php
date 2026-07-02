<?php

namespace App\Filament\Widgets;

use App\Models\Faculty;
use Filament\Widgets\ChartWidget;

class ThesesByFacultyChart extends ChartWidget
{
    protected ?string $heading = 'Theses by Faculty';

    // Sits between the stats (1) and the department pie chart (3).
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        // Hide for head — a single department has no faculty breakdown.
        $user = auth()->user();

        return $user && ! $user->hasRole('head');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $query = Faculty::withCount('theses');

        // A faculty dean only sees their own faculty.
        if ($user?->hasRole('faculty') && $user->faculty_id) {
            $query->where('id', $user->faculty_id);
        }

        $faculties = $query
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

        // Cohesive emerald-family palette that matches the brand theme.
        $palette = [
            '#059669', '#10B981', '#34D399', '#0E8A4A', '#047857',
            '#6EE7B7', '#065F46', '#22C55E', '#16A34A', '#15803D',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Theses',
                    'data' => $faculties->pluck('theses_count')->toArray(),
                    'backgroundColor' => $faculties
                        ->map(fn ($f, $i) => $palette[$i % count($palette)])
                        ->toArray(),
                    'borderRadius' => 8,
                    'borderSkipped' => false,
                    'maxBarThickness' => 64,
                ],
            ],
            'labels' => $faculties->pluck('name')->toArray(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
                'tooltip' => [
                    'backgroundColor' => '#065F46',
                    'padding' => 10,
                    'cornerRadius' => 8,
                    'displayColors' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                    'grid' => ['color' => 'rgba(0,0,0,0.05)', 'drawBorder' => false],
                ],
                'x' => [
                    'grid' => ['display' => false, 'drawBorder' => false],
                ],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}
