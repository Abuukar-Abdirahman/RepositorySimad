<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ThesisResource;
use App\Models\Department;
use App\Models\Thesis;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * A dedicated page that lists ONLY the theses of a single department.
 * Reached from the dashboard "Top 10 Departments" table via its view icon
 * (?department=ID). Not shown in the sidebar.
 */
class DepartmentTheses extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-library';

    protected string $view = 'filament.pages.department-theses';

    /** Department id, kept in the URL so table sorting/paging preserves it. */
    #[Url]
    public ?int $department = null;

    protected ?Department $departmentModel = null;

    /** Hide from the sidebar — this page is only reached from the dashboard. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        // 404 if the department is missing or outside the user's allowed scope.
        abort_unless((bool) $this->getDepartment(), 404);
    }

    /**
     * Resolve the department, respecting the same role scoping as the
     * resources (super_admin = any, faculty = own faculty, head = own dept).
     */
    public function getDepartment(): ?Department
    {
        if ($this->departmentModel) {
            return $this->departmentModel;
        }

        if (! $this->department) {
            return null;
        }

        $user = auth()->user();
        $query = Department::query()->with('faculty')->whereKey($this->department);

        if ($user?->hasRole('super_admin')) {
            // no extra scoping
        } elseif (($user?->hasRole('faculty') || $user?->hasRole('head')) && $user->faculty_id) {
            // Dean and head may both open any department in their faculty.
            $query->where('faculty_id', $user->faculty_id);
        } else {
            return null;
        }

        return $this->departmentModel = $query->first();
    }

    public function getTitle(): string
    {
        $dept = $this->getDepartment();

        return $dept ? "Theses — {$dept->name}" : 'Department Theses';
    }

    public function getHeading(): string
    {
        return $this->getTitle();
    }

    public function getSubheading(): ?string
    {
        $dept = $this->getDepartment();

        return $dept?->faculty?->name;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Thesis::query()->where('department_id', $this->department ?? 0))
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->wrap()
                    ->weight('bold')
                    ->limit(80)
                    ->tooltip(fn (Thesis $record) => $record->title),

                TextColumn::make('author_name')
                    ->label('Authors')
                    ->getStateUsing(fn (Thesis $record) => $record->getAuthorsString())
                    ->searchable(query: function ($query, string $search) {
                        return $query->where(function ($q) use ($search) {
                            $q->where('author_name', 'ilike', "%{$search}%")
                                ->orWhere('author_name_2', 'ilike', "%{$search}%")
                                ->orWhere('author_name_3', 'ilike', "%{$search}%");
                        });
                    }),

                TextColumn::make('supervisor_name')
                    ->label('Supervisor')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('academic_year')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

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
                    ->label('Added')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn (Thesis $record) => ThesisResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('No theses in this department yet');
    }
}
