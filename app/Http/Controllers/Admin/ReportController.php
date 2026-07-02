<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use App\Support\ReportSpreadsheet;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /**
     * Render a clean, print-optimised HTML report. The view auto-opens the
     * browser print dialog so the user can "Save as PDF".
     */
    public function print(Request $request, ReportService $service)
    {
        $report = $service->build(
            (string) $request->query('type', 'theses'),
            $this->filters($request),
        );

        return view('reports.print', ['report' => $report]);
    }

    /**
     * Stream the same report as a styled .xlsx download.
     */
    public function export(Request $request, ReportService $service): BinaryFileResponse
    {
        $report = $service->build(
            (string) $request->query('type', 'theses'),
            $this->filters($request),
        );

        $report = $this->selectColumns($report, (string) $request->query('columns', ''));

        $path = ReportSpreadsheet::write($report);

        return response()
            ->download($path, ReportSpreadsheet::filename($report))
            ->deleteFileAfterSend();
    }

    /**
     * Keep only the columns the user left visible in the print preview.
     * $columns is a comma-separated list of zero-based column indices
     * (e.g. "0,1,3,5"). Empty/invalid input keeps every column.
     */
    protected function selectColumns(array $report, string $columns): array
    {
        if ($columns === '') {
            return $report;
        }

        $indices = array_values(array_filter(
            array_map('intval', explode(',', $columns)),
            fn ($i) => $i >= 0 && $i < count($report['columns']),
        ));

        if (empty($indices) || count($indices) === count($report['columns'])) {
            return $report;
        }

        $report['columns'] = array_map(fn ($i) => $report['columns'][$i], $indices);

        $report['rows'] = array_map(function ($row) use ($indices) {
            $row = array_values($row);
            return array_map(fn ($i) => $row[$i] ?? '', $indices);
        }, $report['rows']);

        return $report;
    }

    /** Pull the shared filter set from the request query string. */
    protected function filters(Request $request): array
    {
        $filters = [
            'department_id' => $request->integer('department_id') ?: null,
            'faculty_id' => $request->integer('faculty_id') ?: null,
            'academic_year' => $request->filled('academic_year') ? (string) $request->query('academic_year') : null,
            'status' => $request->filled('status') ? (string) $request->query('status') : null,
            'limit' => $request->integer('limit') ?: null,
        ];

        return $this->enforceRoleScope($filters);
    }

    /**
     * Clamp the filters to the user's faculty so a dean or head cannot read
     * another faculty's data by passing IDs directly in the URL. (The dropdowns
     * already limit choices; this enforces it server-side.)
     */
    protected function enforceRoleScope(array $filters): array
    {
        $user = auth()->user();

        if (! $user || $user->hasRole('super_admin')) {
            return $filters;
        }

        if (($user->hasRole('faculty') || $user->hasRole('head')) && $user->faculty_id) {
            // Force the faculty to the user's own.
            $filters['faculty_id'] = $user->faculty_id;

            // Drop a department filter that doesn't belong to that faculty.
            if ($filters['department_id']) {
                $belongs = \App\Models\Department::where('id', $filters['department_id'])
                    ->where('faculty_id', $user->faculty_id)
                    ->exists();
                if (! $belongs) {
                    $filters['department_id'] = null;
                }
            }
        }

        return $filters;
    }
}
