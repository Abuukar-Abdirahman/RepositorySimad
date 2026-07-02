<?php

namespace App\Support;

use App\Models\Department;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Builds .xlsx files for the thesis repository using openspout
 * (already bundled with filament/actions — no extra package needed).
 *
 * The column layout matches the sample template exactly, so a file
 * produced by export() can be re-uploaded through the same format.
 */
class ThesisSpreadsheet
{
    /** Column headers — keep in sync with the sample template. */
    public const HEADERS = ['NO', 'title', 'author 1', 'author 2', 'author 3', 'supervisor', 'department Code', 'academic year'];

    /**
     * Build an .xlsx of the given theses and return the temp file path.
     *
     * @param  Collection<int, Thesis>  $theses
     */
    public static function export(Collection $theses): string
    {
        // Map department id → code so the export shows the same human-readable
        // code (e.g. "PUL") that import expects, not the internal numeric id.
        $codesById = Department::query()->pluck('code', 'id');

        $rows = $theses->values()->map(fn (Thesis $thesis, int $i) => [
            $i + 1,
            $thesis->title,
            $thesis->author_name,
            $thesis->author_name_2,
            $thesis->author_name_3,
            $thesis->supervisor_name,
            $codesById[$thesis->department_id] ?? '',
            $thesis->academic_year,
        ])->all();

        return self::write($rows);
    }

    /**
     * Build a blank sample template (just the styled header row, no example
     * data) so users can see the exact columns expected and fill in their own.
     */
    public static function sample(): string
    {
        return self::write([]);
    }

    /** Academic years accepted on import — read from the central list. */
    public static function allowedYears(): array
    {
        return \App\Models\AcademicYear::names();
    }

    /**
     * Import theses from an .xlsx laid out like the sample template.
     * Each valid row becomes a no-PDF thesis owned by $user. Invalid or
     * duplicate rows are skipped and reported — partial success is allowed.
     *
     * @return array{imported:int, duplicates:int, errors:array<int,string>}
     */
    public static function import(string $path, User $user): array
    {
        // Map of UPPERCASE department code → id, scoped to what this user may import into.
        $allowedDeptsByCode = self::allowedDepartmentsByCode($user);

        $imported = 0;
        $duplicates = 0;
        $errors = [];
        $seenSlugs = [];           // dedupe within this same file (by slug, matching the DB constraint)
        $rowsToInsert = [];

        $reader = new Reader();
        $reader->open($path);

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $index => $row) {
                if ($index === 1) {
                    continue; // header row
                }

                $cells = $row->toArray();

                $title = trim((string) ($cells[1] ?? ''));
                $author1 = trim((string) ($cells[2] ?? ''));
                $author2 = trim((string) ($cells[3] ?? ''));
                $author3 = trim((string) ($cells[4] ?? ''));
                $supervisor = trim((string) ($cells[5] ?? ''));
                $codeRaw = trim((string) ($cells[6] ?? ''));
                $year = trim((string) ($cells[7] ?? ''));

                // Skip fully blank rows silently.
                if ($title === '' && $author1 === '' && $codeRaw === '') {
                    continue;
                }

                if ($title === '') {
                    $errors[] = "Row {$index}: title is empty.";
                    continue;
                }

                if ($author1 === '') {
                    $errors[] = "Row {$index}: author 1 is required.";
                    continue;
                }

                $deptId = $allowedDeptsByCode[strtoupper($codeRaw)] ?? null;
                if ($deptId === null) {
                    $errors[] = "Row {$index}: department code '{$codeRaw}' is invalid or not allowed for you.";
                    continue;
                }

                $allowedYears = self::allowedYears();
                if (! in_array($year, $allowedYears, true)) {
                    $errors[] = "Row {$index}: academic year '{$year}' must be one of ".implode(', ', $allowedYears).'.';
                    continue;
                }

                // Dedupe on the slug — that is the column the DB unique
                // constraint enforces. Two titles differing only in case or
                // spacing (e.g. "Hospitals" vs "hospitals ") collapse to the
                // same slug, so checking the raw title is not enough.
                $slug = Str::slug($title);
                if ($slug === '') {
                    $errors[] = "Row {$index}: title \"{$title}\" cannot be turned into a valid slug.";
                    continue;
                }

                // Same thesis repeated inside this file → keep only the first.
                if (isset($seenSlugs[$slug])) {
                    $duplicates++;
                    continue;
                }

                // Already stored in the repository → skip.
                if (Thesis::where('slug', $slug)->orWhereRaw('LOWER(title) = ?', [strtolower($title)])->exists()) {
                    $duplicates++;
                    continue;
                }

                $seenSlugs[$slug] = true;

                $now = now();
                $rowsToInsert[] = [
                    'index' => $index,
                    'title' => $title,
                    'data' => [
                        'title' => $title,
                        'slug' => $slug,
                        'author_name' => $author1,
                        'author_name_2' => $author2 !== '' ? $author2 : null,
                        'author_name_3' => $author3 !== '' ? $author3 : null,
                        'supervisor_name' => $supervisor !== '' ? $supervisor : null,
                        'academic_year' => $year,
                        'department_id' => $deptId,
                        'language' => 'en',
                        'status' => 'active',
                        'is_downloadable' => false,
                        'metadata_extracted' => false,
                        'extraction_status' => 'manual',
                        'uploaded_by' => $user->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ];
            }
        }

        $reader->close();

        // Insert row-by-row so one unexpected collision skips just that row
        // instead of aborting the whole import (partial success is allowed).
        foreach ($rowsToInsert as $row) {
            try {
                Thesis::insert($row['data']);
                $imported++;
            } catch (UniqueConstraintViolationException $e) {
                $duplicates++;
            } catch (\Throwable $e) {
                $errors[] = "Row {$row['index']}: could not be saved (".$e->getMessage().').';
            }
        }

        return ['imported' => $imported, 'duplicates' => $duplicates, 'errors' => $errors];
    }

    /**
     * Map of UPPERCASE department code → id the given user may import into,
     * mirroring the resource's role scoping (super_admin = all, faculty =
     * their faculty, head = their own department). Codes are upper-cased so
     * matching against the spreadsheet is case-insensitive; departments
     * without a code are excluded.
     *
     * @return array<string, int>
     */
    private static function allowedDepartmentsByCode(User $user): array
    {
        $query = Department::query()->whereNotNull('code')->where('code', '!=', '');

        if ($user->hasRole('super_admin')) {
            // No additional scoping — all departments.
        } elseif ($user->hasRole('faculty') || $user->hasRole('head')) {
            // Faculty deans AND department heads both work across every
            // department in their own faculty.
            $facultyId = $user->faculty_id
                ?? Department::whereKey($user->department_id)->value('faculty_id');

            if (! $facultyId) {
                return [];
            }

            $query->where('faculty_id', $facultyId);
        } else {
            return [];
        }

        return $query->get(['id', 'code'])
            ->mapWithKeys(fn (Department $d) => [strtoupper((string) $d->code) => $d->id])
            ->all();
    }

    /**
     * Write the header + data rows to a temp .xlsx file and return its path.
     *
     * @param  array<int, array<int, mixed>>  $dataRows
     */
    private static function write(array $dataRows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'thesis_');

        $writer = new Writer();
        $writer->openToFile($path);

        // Dark-blue header band with bold white text (matches the sample look).
        $headerStyle = (new Style())
            ->setFontBold()
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('1F4E78');

        $writer->addRow(Row::fromValues(self::HEADERS, $headerStyle));

        foreach ($dataRows as $row) {
            // openspout rejects null cell values — coerce to empty string.
            $writer->addRow(Row::fromValues(array_map(fn ($v) => $v ?? '', $row)));
        }

        $writer->close();

        return $path;
    }
}
