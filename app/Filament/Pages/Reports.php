<?php

namespace App\Filament\Pages;

use App\Models\Department;
use App\Models\Faculty;
use App\Services\ReportService;
use Filament\Pages\Page;

/**
 * Reports hub: pick a report + filters, then open a print-friendly PDF view
 * or download an Excel file. The actual data lives in ReportService; this
 * page only renders the picker (a plain GET form posting to the report
 * routes), with every option scoped to the signed-in user's role.
 */
class Reports extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chart-pie';

    protected static string | \UnitEnum | null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Reports';

    protected static ?string $navigationLabel = 'Reports';

    protected string $view = 'filament.pages.reports';

    /** Grouped report list for the picker. */
    public function getReportGroups(): array
    {
        return ReportService::REPORTS;
    }

    /** Departments the user may report on. */
    public function getDepartments(): \Illuminate\Support\Collection
    {
        $user = auth()->user();
        $query = Department::query()->orderBy('name');

        // Both dean and head may report on every department in their faculty.
        if (($user?->hasRole('faculty') || $user?->hasRole('head')) && $user->faculty_id) {
            $query->where('faculty_id', $user->faculty_id);
        }

        return $query->get(['id', 'name']);
    }

    /** Faculties the user may report on (super_admin & faculty dean only). */
    public function getFaculties(): \Illuminate\Support\Collection
    {
        $user = auth()->user();

        if ($user?->hasRole('head')) {
            return collect();
        }

        $query = Faculty::query()->orderBy('name');

        if ($user?->hasRole('faculty') && $user->faculty_id) {
            $query->where('id', $user->faculty_id);
        }

        return $query->get(['id', 'name']);
    }

    public function getAcademicYears(): array
    {
        return \App\Models\AcademicYear::names();
    }

    /**
     * Only offer statuses that actually have theses (within the user's scope),
     * with a live count in the label — so the user can't pick an empty filter.
     */
    public function getStatuses(): array
    {
        $labels = ['active' => 'Active', 'archived' => 'Archived', 'hidden' => 'Hidden'];

        $user = auth()->user();
        $query = \App\Models\Thesis::query();

        // Dean / head only see their own faculty's data (matches the report scope).
        if (($user?->hasRole('faculty') || $user?->hasRole('head')) && $user->faculty_id) {
            $query->whereHas('department', fn ($d) => $d->where('faculty_id', $user->faculty_id));
        }

        $counts = $query->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $statuses = [];
        foreach ($labels as $value => $label) {
            if (($counts[$value] ?? 0) > 0) {
                $statuses[$value] = "{$label} ({$counts[$value]})";
            }
        }

        return $statuses;
    }
}
