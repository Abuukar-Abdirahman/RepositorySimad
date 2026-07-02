<?php

namespace App\Filament\Rector\Widgets;

use App\Models\Thesis;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The 8 most recent thesis uploads across the university — the rector's feed of
 * what is newly entering the repository. Opens the public thesis page.
 */
class RecentUploadsTable extends TableWidget
{
    protected static ?string $heading = 'Recent Uploads';

    protected static ?int $sort = 10;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Thesis::query()
                    ->with('department.faculty')
                    ->latest()
                    ->limit(8)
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

                TextColumn::make('academic_year')
                    ->label('Year')
                    ->badge()
                    ->color('success')
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->since(),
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
