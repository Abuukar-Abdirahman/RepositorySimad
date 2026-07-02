<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Thesis;
use Filament\Widgets\ChartWidget;

/**
 * Monthly thesis uploads over the last 12 months — the headline growth trend
 * for the rector. University-wide, never role-scoped.
 */
class UploadsTrendChart extends ChartWidget
{
    protected ?string $heading = 'Thesis Uploads — Last 12 Months';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $labels = [];
        $values = [];

        for ($i = 11; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonths($i);
            $end = (clone $start)->endOfMonth();

            $labels[] = $start->format('M Y');
            $values[] = Thesis::query()->whereBetween('created_at', [$start, $end])->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Theses uploaded',
                    'data' => $values,
                    'borderColor' => '#059669',
                    'backgroundColor' => 'rgba(16,185,129,0.12)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => '#047857',
                    'pointRadius' => 3,
                    'pointHoverRadius' => 5,
                    'borderWidth' => 3,
                ],
            ],
            'labels' => $labels,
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
