<?php

namespace Database\Seeders;

use App\Enums\SemesterType;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds master reference tables aligned with Neo Feeder PDDikti standards.
 */
class ReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedReligions();
        $this->seedRegistrationTypes();
        $this->seedFacultiesAndStudyPrograms();
        $this->seedAcademicPeriods();
    }

    /**
     * Seed religions aligned with Neo Feeder GetAgama.
     */
    private function seedReligions(): void
    {
        $religions = [
            ['feeder_code' => '1', 'name' => 'Islam'],
            ['feeder_code' => '2', 'name' => 'Kristen'],
            ['feeder_code' => '3', 'name' => 'Katholik'],
            ['feeder_code' => '4', 'name' => 'Hindu'],
            ['feeder_code' => '5', 'name' => 'Budha'],
            ['feeder_code' => '6', 'name' => 'Konghucu'],
            ['feeder_code' => '99', 'name' => 'Lainnya'],
        ];

        foreach ($religions as $religion) {
            Religion::query()->updateOrCreate(
                ['feeder_code' => $religion['feeder_code']],
                ['name' => $religion['name'], 'is_active' => true],
            );
        }
    }

    /**
     * Seed registration types aligned with Neo Feeder GetJenisPendaftaran.
     */
    private function seedRegistrationTypes(): void
    {
        $types = [
            ['feeder_code' => '1', 'name' => 'Peserta didik baru'],
            ['feeder_code' => '2', 'name' => 'Pindahan'],
            ['feeder_code' => '6', 'name' => 'Lanjutan'],
            ['feeder_code' => '8', 'name' => 'Alih Jenjang'],
            ['feeder_code' => '11', 'name' => 'RPL Perolehan SKS'],
            ['feeder_code' => '12', 'name' => 'RPL Transfer SKS'],
        ];

        foreach ($types as $type) {
            RegistrationType::query()->updateOrCreate(
                ['feeder_code' => $type['feeder_code']],
                ['name' => $type['name'], 'is_active' => true],
            );
        }
    }

    /**
     * Seed sample faculties and study programs.
     */
    private function seedFacultiesAndStudyPrograms(): void
    {
        $engineering = Faculty::query()->updateOrCreate(
            ['code' => 'FTI'],
            [
                'name' => 'Faculty of Engineering and Informatics',
                'short_name' => 'FTI',
                'is_active' => true,
            ],
        );

        $economics = Faculty::query()->updateOrCreate(
            ['code' => 'FEB'],
            [
                'name' => 'Faculty of Economics and Business',
                'short_name' => 'FEB',
                'is_active' => true,
            ],
        );

        $programs = [
            [
                'faculty_id' => $engineering->id,
                'code' => 'IF',
                'name' => 'Informatics',
                'degree_level' => 'S1',
                'accreditation' => 'Unggul',
            ],
            [
                'faculty_id' => $engineering->id,
                'code' => 'SI',
                'name' => 'Information Systems',
                'degree_level' => 'S1',
                'accreditation' => 'Baik Sekali',
            ],
            [
                'faculty_id' => $economics->id,
                'code' => 'MN',
                'name' => 'Management',
                'degree_level' => 'S1',
                'accreditation' => 'Unggul',
            ],
            [
                'faculty_id' => $economics->id,
                'code' => 'AK',
                'name' => 'Accounting',
                'degree_level' => 'S1',
                'accreditation' => 'Baik Sekali',
            ],
        ];

        foreach ($programs as $program) {
            StudyProgram::query()->withoutUnitScope()->updateOrCreate(
                ['code' => $program['code']],
                [
                    'faculty_id' => $program['faculty_id'],
                    'name' => $program['name'],
                    'degree_level' => $program['degree_level'],
                    'accreditation' => $program['accreditation'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed sample academic periods, keeping a single active period.
     */
    private function seedAcademicPeriods(): void
    {
        $hasActivePeriod = AcademicPeriod::query()->active()->exists();

        $periods = [
            [
                'code' => '20251',
                'name' => '2025/2026 Odd Semester',
                'academic_year' => '2025/2026',
                'semester_type' => SemesterType::Odd,
                'start_date' => '2025-09-01',
                'end_date' => '2026-01-31',
                'feeder_id' => '20251',
                'default_active' => false,
            ],
            [
                'code' => '20252',
                'name' => '2025/2026 Even Semester',
                'academic_year' => '2025/2026',
                'semester_type' => SemesterType::Even,
                'start_date' => '2026-02-01',
                'end_date' => '2026-06-30',
                'feeder_id' => '20252',
                'default_active' => false,
            ],
            [
                'code' => '20261',
                'name' => '2026/2027 Odd Semester',
                'academic_year' => '2026/2027',
                'semester_type' => SemesterType::Odd,
                'start_date' => '2026-09-01',
                'end_date' => '2027-01-31',
                'feeder_id' => '20261',
                'default_active' => true,
            ],
        ];

        foreach ($periods as $period) {
            $attributes = [
                'name' => $period['name'],
                'academic_year' => $period['academic_year'],
                'semester_type' => $period['semester_type'],
                'start_date' => $period['start_date'],
                'end_date' => $period['end_date'],
                'feeder_id' => $period['feeder_id'],
            ];

            if (! $hasActivePeriod) {
                $attributes['is_active'] = $period['default_active'];
            }

            AcademicPeriod::query()->updateOrCreate(
                ['code' => $period['code']],
                $attributes,
            );
        }
    }
}
