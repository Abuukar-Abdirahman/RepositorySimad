<?php

namespace App\Filament\Rector\Widgets;

use App\Models\SearchLog;
use Filament\Widgets\ChartWidget;

/**
 * Public search queries per month over the last 12 months — a proxy for how
 * actively the repository is being used to find prior work. University-wide.
 */
class SearchActivityChart extends ChartWidget
{
    protected ?string $heading = 'Search Activity — Last 12 Months';

    protected static ?int $sort = 3;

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
            $values[] = SearchLog::query()->whereBetween('searched_at', [$start, $end])->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Searches',
                    'data' => $values,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14,165,233,0.12)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => '#0369a1',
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
                'tooltip' => ['backgroundColor' => '#075985', 'padding' => 10, 'cornerRadius' => 8, 'displayColors' => false],
            ],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => 'rgba(0,0,0,0.05)', 'drawBorder' => false]],
                'x' => ['grid' => ['display' => false, 'drawBorder' => false]],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}
