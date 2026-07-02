<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AcademicYearResource\Pages;
use App\Models\AcademicYear;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Super-admin CRUD for the central academic-year list. Every academic-year
 * dropdown and validation list in the app reads from this model, and the
 * highest year is automatically treated as the current one.
 */
class AcademicYearResource extends Resource
{
    protected static ?string $model = AcademicYear::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string | \UnitEnum | null $navigationGroup = 'University';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Academic Year';

    /** Only super admins manage the academic-year list. */
    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Academic Year')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->placeholder('e.g., 2026-2027')
                    ->helperText('Format: YYYY-YYYY. The newest (highest) year is automatically the current one.')
                    ->rule('regex:/^\d{4}-\d{4}$/')
                    ->validationMessages([
                        'regex' => 'Use the format YYYY-YYYY, e.g. 2026-2027.',
                    ])
                    ->maxLength(9),
            ]);
    }

    public static function table(Table $table): Table
    {
        $current = AcademicYear::current();

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Academic Year')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('current')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(fn (AcademicYear $record) => $record->name === $current ? 'Current' : 'Past')
                    ->color(fn (string $state) => $state === 'Current' ? 'success' : 'gray'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name', 'desc')
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcademicYears::route('/'),
            'create' => Pages\CreateAcademicYear::route('/create'),
            'edit' => Pages\EditAcademicYear::route('/{record}/edit'),
        ];
    }
}
