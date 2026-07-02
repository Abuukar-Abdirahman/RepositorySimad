<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ThesisResource;
use App\Models\Thesis;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentThesesTable extends TableWidget
{
    protected static ?string $heading = 'Recent Uploads';
    protected static ?int $sort = 5;
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(ThesisResource::getEloquentQuery()->latest()->limit(5))
            ->columns([
                TextColumn::make('title')
                    ->limit(40)
                    ->tooltip(fn (Thesis $record) => $record->title),

                TextColumn::make('author_name')
                    ->label('Author'),

                TextColumn::make('department.name')
                    ->label('Department')
                    ->badge(),

                TextColumn::make('extraction_status')
                    ->label('AI Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'processing' => 'info',
                        'failed' => 'danger',
                        'flagged' => 'danger',
                        default => 'warning',
                    }),

                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->since(),
            ])
            ->actions([
                ViewAction::make()
                    ->url(fn (Thesis $record) => ThesisResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated(false);
    }
}
