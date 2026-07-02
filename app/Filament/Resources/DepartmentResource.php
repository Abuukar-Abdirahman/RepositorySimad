<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DepartmentResource\Pages;
use App\Models\Department;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DepartmentResource extends Resource
{
    protected static ?string $model = Department::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string | \UnitEnum | null $navigationGroup = 'University';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        // faculty (dean) AND head both see every department in their faculty.
        // (A head may only EDIT their own department — enforced by DepartmentPolicy.)
        if (($user->hasRole('faculty') || $user->hasRole('head')) && $user->faculty_id) {
            return $query->where('faculty_id', $user->faculty_id);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('faculty_id')
                    ->relationship('faculty', 'name', function ($query) {
                        $user = auth()->user();
                        if (!$user || $user->hasRole('super_admin')) {
                            return $query;
                        }
                        if ($user->hasRole('faculty') && $user->faculty_id) {
                            return $query->where('id', $user->faculty_id);
                        }
                        return $query->whereRaw('1 = 0');
                    })
                    ->default(fn () => auth()->user()?->hasRole('faculty') ? auth()->user()->faculty_id : null)
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                TextInput::make('code')
                    ->required()
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),

                Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull(),

                TextInput::make('head_name')
                    ->label('Department Head Name')
                    ->maxLength(255),

                TextInput::make('head_email')
                    ->label('Department Head Email')
                    ->email()
                    ->maxLength(255)
                    ->unique(table: 'users', column: 'email', ignoreRecord: true, modifyRuleUsing: function ($rule, $record) {
                        return $rule->ignore($record?->head_user_id);
                    })
                    ->helperText('A user account will be auto-created with default password: 12345678')
                    ->placeholder('e.g., head@simad.edu.so'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('faculty.name')
                    ->label('Faculty')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('code')
                    ->badge(),

                TextColumn::make('head_name')
                    ->label('Department Head')
                    ->placeholder('Not assigned'),

                TextColumn::make('theses_count')
                    ->counts('theses')
                    ->badge()
                    ->color('success')
                    ->label('Theses'),

                TextColumn::make('users_count')
                    ->counts('users')
                    ->badge()
                    ->color('info')
                    ->label('Users'),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDepartments::route('/'),
            'create' => Pages\CreateDepartment::route('/create'),
            'edit' => Pages\EditDepartment::route('/{record}/edit'),
        ];
    }
}
