<?php

namespace Database\Seeders;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds per-period hierarchical Setting Prodi rows (academic_unit_settings)
 * for the active academic period (20261 / 2026 Ganjil) across university, faculty, and
 * study program nodes with baseline SEVIMA defaults and visible program overrides.
 */
class StudyProgramSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->first()
            ?? AcademicPeriod::query()->where('name', '2026 Ganjil')->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $periodId = (int) $period->getKey();
        $baseline = AcademicUnitSetting::baselineDefaults(meetingCount: 16);
        $baseline['midterm_min_attendance_percent'] = 50;
        $baseline['final_exam_min_attendance_percent'] = 15;
        $sortOrder = 1;

        // 1. Seed university root setting if UniversityProfile exists
        $university = UniversityProfile::query()->first();

        if ($university instanceof UniversityProfile) {
            AcademicUnitSetting::query()->updateOrCreate(
                [
                    'ref_academic_period_id' => $periodId,
                    'unit_type' => AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
                    'unit_id' => (int) $university->getKey(),
                ],
                array_merge($baseline, [
                    'sort_order' => $sortOrder++,
                    'new_student_curriculum_year' => null,
                ]),
            );
        }

        // 2. Seed each faculty followed immediately by its child study programs in tree order
        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($faculties as $faculty) {
            $facultyAttributes = array_merge($baseline, [
                'sort_order' => $sortOrder++,
                'new_student_curriculum_year' => null,
            ]);

            if ($this->isEconomicsFaculty($faculty)) {
                $facultyAttributes['is_krs_open'] = true;
                $facultyAttributes['is_krs_validation_open'] = true;
            }

            AcademicUnitSetting::query()->updateOrCreate(
                [
                    'ref_academic_period_id' => $periodId,
                    'unit_type' => AcademicUnitSetting::UNIT_TYPE_FACULTY,
                    'unit_id' => (int) $faculty->getKey(),
                ],
                $facultyAttributes,
            );

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $programAttributes = array_merge($baseline, [
                    'sort_order' => $sortOrder++,
                    'new_student_curriculum_year' => $this->resolveSeededCurriculumYear($program),
                ]);

                if ($this->shouldEnableKrsForProgram($program)) {
                    $programAttributes['is_krs_open'] = true;
                    $programAttributes['is_krs_validation_open'] = true;
                }

                AcademicUnitSetting::query()->updateOrCreate(
                    [
                        'ref_academic_period_id' => $periodId,
                        'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                        'unit_id' => (int) $program->getKey(),
                    ],
                    $programAttributes,
                );
            }
        }
    }

    /**
     * Match Fakultas Ekonomi (by SEVIMA Indonesian name or canonical DB faculty code/name).
     */
    private function isEconomicsFaculty(Faculty $faculty): bool
    {
        $normalizedName = mb_strtolower(trim((string) $faculty->name));
        $normalizedCode = strtoupper(trim((string) $faculty->code));

        return in_array($normalizedName, [
            'fakultas ekonomi',
            'fakultas ekonomi dan bisnis',
            'faculty of economics and business',
        ], true) || in_array($normalizedCode, ['FE', 'FEB'], true);
    }

    /**
     * Determine whether a study program receives the visible SEVIMA KRS & Validasi KRS override.
     */
    private function shouldEnableKrsForProgram(StudyProgram $program): bool
    {
        $normalizedName = mb_strtolower(trim((string) $program->name));
        $normalizedFormatted = mb_strtolower(trim($program->formatted_name));
        $normalizedCode = strtoupper(trim((string) $program->code));
        $degreeLevel = strtoupper(trim((string) $program->degree_level));

        if ($degreeLevel === 'S1' && (in_array($normalizedName, ['manajemen', 'management'], true) || $normalizedCode === 'MN')) {
            return true;
        }

        return in_array($normalizedFormatted, [
            's1 - manajemen',
            's1 - management',
            's1 - teknik lingkungan',
        ], true) || in_array($normalizedName, [
            'teknik lingkungan',
        ], true);
    }

    /**
     * Resolve the visible SEVIMA Kurikulum Mahasiswa Baru year for known study programs.
     */
    private function resolveSeededCurriculumYear(StudyProgram $program): ?int
    {
        $normalizedName = mb_strtolower(trim((string) $program->name));
        $normalizedCode = strtoupper(trim((string) $program->code));
        $degreeLevel = strtoupper(trim((string) $program->degree_level));

        $curriculumByName = [
            'pendidikan matematika' => 2021,
            'pendidikan guru sekolah dasar' => 2021,
            'pendidikan bahasa inggris' => 2021,
            'manajemen' => 2026,
            'management' => 2026,
            'agribisnis' => 2026,
            'agroteknologi' => 2026,
            'manajemen sumber daya perairan' => 2026,
            'teknik lingkungan' => 2026,
            'sistem informasi' => 2026,
            'information systems' => 2026,
            'teknologi hasil perikanan' => 2015,
        ];

        if (isset($curriculumByName[$normalizedName])) {
            return $curriculumByName[$normalizedName];
        }

        if ($degreeLevel === 'S1') {
            $curriculumByCode = [
                'MN' => 2026,
                'SI' => 2026,
            ];

            if (isset($curriculumByCode[$normalizedCode])) {
                return $curriculumByCode[$normalizedCode];
            }
        }

        return null;
    }
}
