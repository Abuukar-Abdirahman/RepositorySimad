<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Thesis;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The 10 most accessed theses (by downloads, then views) across the university.
 * The "Open" action links to the public thesis page, since the rector has no
 * access to the operational /admin panel.
 */
class MostAccessedTable extends TableWidget
{
    protected static ?string $heading = 'Most Accessed Theses';

    protected static ?int $sort = 9;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Thesis::query()
                    ->with('department.faculty')
                    ->orderByDesc('downloads_count')
                    ->orderByDesc('views_count')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->weight('bold')
                    ->limit(50)
                    ->tooltip(fn (Thesis $record) => $record->title)
                    ->description(fn (Thesis $record) => $record->author_name),

                TextColumn::make('department.name')
                    ->label('Department')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('downloads_count')
                    ->label('Downloads')
                    ->badge()
                    ->color('success')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('views_count')
                    ->label('Views')
                    ->alignCenter()
                    ->sortable(),
            ])
            ->actions([
                Action::make('open')
                    ->label('Open')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->url(fn (Thesis $record) => url('/thesis/' . $record->slug))
                    ->openUrlInNewTab(),
            ])
            ->paginated(false);
    }
}
