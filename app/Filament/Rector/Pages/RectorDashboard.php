<?php

namespace App\Filament\Rector\Pages;

use App\Filament\Rector\Widgets\FacultyOverviewTable;
use App\Filament\Rector\Widgets\MostAccessedTable;
use App\Filament\Rector\Widgets\RecentUploadsTable;
use App\Filament\Rector\Widgets\RectorStatsOverview;
use App\Filament\Rector\Widgets\SearchActivityChart;
use App\Filament\Rector\Widgets\ThesesByFacultyChart;
use App\Filament\Rector\Widgets\ThesesByYearChart;
use App\Filament\Rector\Widgets\TopDepartmentsChart;
use App\Filament\Rector\Widgets\TopKeywordsChart;
use App\Filament\Rector\Widgets\TopSupervisorsChart;
use App\Filament\Rector\Widgets\UploadsTrendChart;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * The rector's executive home page. Single-column so each widget spans the full
 * width; the stat-cards widget then lays out its own tiles in a responsive row.
 */
class RectorDashboard extends BaseDashboard
{
    protected static ?string $title = 'Executive Overview';

    protected static ?string $navigationLabel = 'Overview';

    public function getColumns(): int | array
    {
        return 1;
    }

    public function getWidgets(): array
    {
        return [
            RectorStatsOverview::class,
            UploadsTrendChart::class,
            SearchActivityChart::class,
            ThesesByFacultyChart::class,
            ThesesByYearChart::class,
            TopKeywordsChart::class,
            TopDepartmentsChart::class,
            TopSupervisorsChart::class,
            FacultyOverviewTable::class,
            MostAccessedTable::class,
            RecentUploadsTable::class,
        ];
    }

    public function getColumnSpan(): int | string | array
    {
        return 'full';
    }
}
