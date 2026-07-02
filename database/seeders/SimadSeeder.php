<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds SIMAD University's 9 faculties, their departments, dean info,
 * and a single admin user.
 *
 * NOTE: Dean names/emails are PLACEHOLDERS (draft). Replace them with the
 * real values when available. Emails follow the pattern dean.<code>@simad.edu.so.
 *
 * Run with:  php artisan db:seed --class=SimadSeeder
 */
class SimadSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // ── 9 Faculties, each with its departments ──
        // [name, code, dean_name (placeholder), departments => [[name, code], ...]]
        $faculties = [
            [
                'name' => 'Faculty of Computing & ICT',
                'code' => 'FOC',
                'dean_name' => 'Dean of Computing & ICT (placeholder)',
                'departments' => [
                    ['Computer Science', 'CS'],
                    ['Information Technology', 'IT'],
                    ['Software Engineering', 'SE'],
                    ['Networking & Cyber Security', 'NCS'],
                ],
            ],
            [
                'name' => 'Faculty of Management Science',
                'code' => 'FMS',
                'dean_name' => 'Dean of Management Science (placeholder)',
                'departments' => [
                    ['Business Administration', 'BA'],
                    ['Marketing', 'MKT'],
                    ['Human Resource Management', 'HRM'],
                    ['Procurement & Logistics Management', 'PLM'],
                ],
            ],
            [
                'name' => 'Faculty of Accountancy',
                'code' => 'FOA',
                'dean_name' => 'Dean of Accountancy (placeholder)',
                'departments' => [
                    ['Accounting', 'ACC'],
                    ['Auditing', 'AUD'],
                    ['Banking & Finance', 'BF'],
                ],
            ],
            [
                'name' => 'Faculty of Economics',
                'code' => 'FOE',
                'dean_name' => 'Dean of Economics (placeholder)',
                'departments' => [
                    ['Economics', 'ECON'],
                    ['Development Economics', 'DEV'],
                    ['Statistics & Planning', 'STAT'],
                ],
            ],
            [
                'name' => 'Faculty of Education',
                'code' => 'FED',
                'dean_name' => 'Dean of Education (placeholder)',
                'departments' => [
                    ['Educational Management & Administration', 'EMA'],
                    ['Curriculum & Instruction', 'CI'],
                    ['English Language Teaching', 'ELT'],
                ],
            ],
            [
                'name' => 'Faculty of Law',
                'code' => 'FOL',
                'dean_name' => 'Dean of Law (placeholder)',
                'departments' => [
                    ['Public Law', 'PUL'],
                    ['Private Law', 'PRL'],
                    ['International Law', 'INL'],
                ],
            ],
            [
                'name' => 'Faculty of Engineering',
                'code' => 'FEN',
                'dean_name' => 'Dean of Engineering (placeholder)',
                'departments' => [
                    ['Civil Engineering', 'CE'],
                    ['Electrical & Electronics Engineering', 'EEE'],
                    ['Architecture', 'ARC'],
                ],
            ],
            [
                'name' => 'Faculty of Health Sciences',
                'code' => 'FHS',
                'dean_name' => 'Dean of Health Sciences (placeholder)',
                'departments' => [
                    ['Public Health', 'PH'],
                    ['Nursing', 'NUR'],
                    ['Medical Laboratory Sciences', 'MLS'],
                ],
            ],
            [
                'name' => 'Faculty of Shariah & Islamic Studies',
                'code' => 'FSI',
                'dean_name' => 'Dean of Shariah & Islamic Studies (placeholder)',
                'departments' => [
                    ['Shariah', 'SHR'],
                    ['Islamic Banking & Finance', 'IBF'],
                    ['Quranic Studies', 'QRS'],
                ],
            ],
        ];

        foreach ($faculties as $f) {
            $code = strtolower($f['code']);

            $faculty = Faculty::updateOrCreate(
                ['code' => $f['code']],
                [
                    'name' => $f['name'],
                    'dean_name' => $f['dean_name'],
                    'dean_email' => "dean.{$code}@simad.edu.so",
                    'description' => $f['name'].' at SIMAD University.',
                ]
            );

            foreach ($f['departments'] as [$deptName, $deptCode]) {
                Department::updateOrCreate(
                    ['code' => $deptCode],
                    [
                        'faculty_id' => $faculty->id,
                        'name' => $deptName,
                        'head_name' => "Head of {$deptName} (placeholder)",
                        'head_email' => strtolower($deptCode).'.head@simad.edu.so',
                        'description' => "Department of {$deptName}.",
                    ]
                );
            }
        }

        // ── One admin user ──
        User::updateOrCreate(
            ['email' => 'admin@simad.edu.so'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('Admin@1234'),
                'role' => UserRole::ADMIN,
                'is_active' => true,
            ]
        );

        // ── One rector user (executive /rector panel) ──
        User::updateOrCreate(
            ['email' => 'rector@simad.edu.so'],
            [
                'name' => 'University Rector',
                'password' => Hash::make('Rector@1234'),
                'role' => UserRole::RECTOR,
                'is_active' => true,
            ]
        );

        $this->command?->info('Seeded 9 faculties, their departments, dean placeholders, an admin user, and a rector user.');
        $this->command?->info('Admin login  → admin@simad.edu.so / Admin@1234');
        $this->command?->info('Rector login → rector@simad.edu.so / Rector@1234 (/rector)');
    }
}
