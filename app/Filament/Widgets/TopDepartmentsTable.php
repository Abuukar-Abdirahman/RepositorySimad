<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\DepartmentTheses;
use App\Models\Department;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TopDepartmentsTable extends TableWidget
{
    protected static ?string $heading = 'Top 10 Departments by Theses';

    // After the two charts (2, 3), before recent uploads (5).
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        // Visible to everyone signed in. Head now sees their whole faculty, so a
        // ranking of its departments is useful for them too.
        return (bool) auth()->user();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getScopedQuery())
            ->columns([
                TextColumn::make('rank')
                    ->label('#')
                    ->rowIndex(),

                TextColumn::make('name')
                    ->label('Department')
                    ->weight('bold')
                    ->description(fn (Department $record) => $record->faculty?->name)
                    ->searchable(),

                TextColumn::make('code')
                    ->label('Code')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('theses_count')
                    ->label('Theses')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 50 => 'success',
                        $state >= 20 => 'info',
                        $state >= 1 => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
            ])
            ->actions([
                Action::make('viewTheses')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->tooltip('View this department\'s theses')
                    ->url(fn (Department $record) => DepartmentTheses::getUrl([
                        'department' => $record->id,
                    ])),
            ])
            ->paginated(false);
    }

    /**
     * Top 10 departments by thesis count, scoped to the user's role
     * (super_admin = all, faculty dean = their faculty's departments).
     */
    protected function getScopedQuery(): Builder
    {
        $user = auth()->user();

        $query = Department::query()
            ->with('faculty')
            ->withCount('theses')
            ->whereHas('theses')
            ->orderByDesc('theses_count')
            ->limit(10);

        if (($user?->hasRole('faculty') || $user?->hasRole('head')) && $user->faculty_id) {
            $query->where('faculty_id', $user->faculty_id);
        }

        return $query;
    }
}
