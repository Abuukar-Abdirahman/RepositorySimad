<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SearchLogResource\Pages;
use App\Models\SearchLog;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SearchLogResource extends Resource
{
    protected static ?string $model = SearchLog::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static string | \UnitEnum | null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Search Logs';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        return $user && ($user->hasRole('super_admin') || $user->hasRole('faculty'));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('query')
                    ->searchable()
                    ->limit(60),

                TextColumn::make('user.name')
                    ->label('User')
                    ->placeholder('Anonymous'),

                TextColumn::make('results_count')
                    ->label('Results')
                    ->badge()
                    ->color(fn (int $state): string => $state === 0 ? 'danger' : 'success'),

                TextColumn::make('top_similarity_score')
                    ->label('Top Similarity')
                    ->formatStateUsing(fn (?float $state) => $state ? number_format($state * 100, 1) . '%' : 'N/A')
                    ->color(fn (?float $state): string => match (true) {
                        $state === null => 'gray',
                        $state >= 0.70 => 'danger',
                        $state >= 0.40 => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('department_filter')
                    ->label('Dept Filter')
                    ->placeholder('All'),

                TextColumn::make('year_filter')
                    ->label('Year Filter')
                    ->placeholder('All'),

                TextColumn::make('searched_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('searched_at', 'desc')
            ->actions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSearchLogs::route('/'),
        ];
    }
}
