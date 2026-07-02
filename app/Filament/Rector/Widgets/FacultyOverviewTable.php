<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Faculty;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * One row per faculty with its departments, thesis output, and total downloads —
 * the rector's at-a-glance comparison across all nine faculties.
 */
class FacultyOverviewTable extends TableWidget
{
    protected static ?string $heading = 'Faculty Overview';

    protected static ?int $sort = 8;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Faculty::query()
                    ->withCount(['departments', 'theses'])
                    ->withSum('theses as downloads_total', 'downloads_count')
                    ->withSum('theses as views_total', 'views_count')
                    ->orderByDesc('theses_count')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Faculty')
                    ->weight('bold')
                    ->wrap()
                    ->searchable(),

                TextColumn::make('departments_count')
                    ->label('Departments')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),

                TextColumn::make('theses_count')
                    ->label('Theses')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 100 => 'success',
                        $state >= 30 => 'info',
                        $state >= 1 => 'warning',
                        default => 'gray',
                    })
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('downloads_total')
                    ->label('Downloads')
                    ->numeric()
                    ->alignCenter()
                    ->default(0),

                TextColumn::make('views_total')
                    ->label('Views')
                    ->numeric()
                    ->alignCenter()
                    ->default(0),
            ])
            ->paginated(false);
    }
}
