<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Thesis;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

/**
 * Downloads report: pick a department + academic year (searchable), see the
 * thesis PDFs uploaded for that combination, and download any of them.
 */
class Downloads extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static string | \UnitEnum | null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Downloads';

    protected static ?string $navigationLabel = 'Downloads';

    protected string $view = 'filament.pages.downloads';

    /** Form state (department_id, academic_year). */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        return method_exists($user, 'hasRole') ? ! $user->hasRole('student') : true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('department_id')
                    ->label('Department')
                    ->options(fn () => $this->departmentOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->placeholder('Search department…'),
                Select::make('academic_year')
                    ->label('Academic year')
                    ->options(AcademicYear::options())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->placeholder('Search year…'),
            ])
            ->columns(2)
            ->statePath('data');
    }

    /** Departments for the picker (scoped to the user's faculty/department by role). */
    protected function departmentOptions(): array
    {
        $user = auth()->user();
        $query = Department::query()->orderBy('name');

        // Faculty deans AND department heads both browse every department in
        // their own faculty (a head reads across the whole faculty).
        if ($user?->hasRole('faculty') || $user?->hasRole('head')) {
            $facultyId = $user->faculty_id
                ?? Department::whereKey($user->department_id)->value('faculty_id');

            if ($facultyId) {
                $query->where('faculty_id', $facultyId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query->pluck('name', 'id')->all();
    }

    /** Matching theses that actually have a stored PDF. */
    public function getThesesProperty(): Collection
    {
        $deptId = $this->data['department_id'] ?? null;
        $year = $this->data['academic_year'] ?? null;

        if (! $deptId || ! $year) {
            return collect();
        }

        return Thesis::query()
            ->where('department_id', $deptId)
            ->where('academic_year', $year)
            ->whereNotNull('file_path')
            ->orderBy('title')
            ->get(['id', 'title', 'author_name', 'academic_year', 'status', 'file_path', 'file_size', 'downloads_count']);
    }

    public function getSelectedDepartmentNameProperty(): ?string
    {
        $deptId = $this->data['department_id'] ?? null;

        return $deptId ? Department::whereKey($deptId)->value('name') : null;
    }
}
