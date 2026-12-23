<?php

namespace Database\Seeders;

use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Models\Academic\Curriculum;
use App\Models\Academic\LectureClass;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder populating 20 dummy students (202601001..202601020)
 * in the canonical academic_students table across seeded study programs so
 * Kelas Kuliah > Peserta Kelas (Satu Peserta & Banyak Peserta) and grading workflows
 * have immediately selectable student rosters.
 */
class StudentSeeder extends Seeder
{
    /**
     * Run the student seeder.
     */
    public function run(): void
    {
        if (! Schema::hasTable('academic_students') || ! Schema::hasTable('ref_study_programs')) {
            return;
        }

        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $regularSystem = RefLearningSystem::query()
            ->where('name', 'Reguler')
            ->first()
            ?? RefLearningSystem::query()->orderBy('id')->first();

        $classSections = Schema::hasTable('ref_class_sections')
            ? RefClassSection::query()->orderBy('code')->get()->values()
            : collect();

        // Prioritize the study program of the first seeded LectureClass so default Unit filter
        // on Tambah Peserta Kelas immediately shows plenty of selectable students.
        $primaryProgramId = Schema::hasTable('lecture_classes')
            ? LectureClass::query()->withoutUnitScope()->orderBy('id')->value('study_program_id')
            : null;

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('code')
            ->get()
            ->values();

        if ($programs->isEmpty()) {
            return;
        }

        $primaryProgram = $primaryProgramId !== null
            ? ($programs->firstWhere('id', (int) $primaryProgramId) ?? $programs->first())
            : $programs->first();

        $secondaryPrograms = $programs
            ->filter(static fn (StudyProgram $p): bool => (int) $p->getKey() !== (int) $primaryProgram->getKey())
            ->values();

        // 20 sanitized generic Indonesian dummy students (never copied from real screenshots)
        $dummyRoster = [
            ['nim' => '202601001', 'name' => 'Ahmad Fauzi', 'gender' => 'L'],
            ['nim' => '202601002', 'name' => 'Siti Rahmawati', 'gender' => 'P'],
            ['nim' => '202601003', 'name' => 'Budi Santoso', 'gender' => 'L'],
            ['nim' => '202601004', 'name' => 'Dewi Kartika', 'gender' => 'P'],
            ['nim' => '202601005', 'name' => 'Rizky Pratama', 'gender' => 'L'],
            ['nim' => '202601006', 'name' => 'Putri Wulandari', 'gender' => 'P'],
            ['nim' => '202601007', 'name' => 'Hendra Wijaya', 'gender' => 'L'],
            ['nim' => '202601008', 'name' => 'Nadia Kusuma', 'gender' => 'P'],
            ['nim' => '202601009', 'name' => 'Fajar Nugroho', 'gender' => 'L'],
            ['nim' => '202601010', 'name' => 'Rina Oktaviani', 'gender' => 'P'],
            ['nim' => '202601011', 'name' => 'Dimas Saputra', 'gender' => 'L'],
            ['nim' => '202601012', 'name' => 'Aulia Rahma', 'gender' => 'P'],
            ['nim' => '202601013', 'name' => 'Bagas Mahendra', 'gender' => 'L'],
            ['nim' => '202601014', 'name' => 'Intan Permatasari', 'gender' => 'P'],
            ['nim' => '202601015', 'name' => 'Galih Prakoso', 'gender' => 'L'],
            ['nim' => '202601016', 'name' => 'Lestari Handayani', 'gender' => 'P'],
            ['nim' => '202601017', 'name' => 'Yusuf Maulana', 'gender' => 'L'],
            ['nim' => '202601018', 'name' => 'Fitria Nurhaliza', 'gender' => 'P'],
            ['nim' => '202601019', 'name' => 'Arif Hidayat', 'gender' => 'L'],
            ['nim' => '202601020', 'name' => 'Maya Puspita', 'gender' => 'P'],
        ];

        $curriculumByProgram = [];

        foreach ($dummyRoster as $index => $entry) {
            // Assign first 14 students to the primary study program (6 enrolled + 8 selectable)
            // and remaining 6 across other seeded study programs.
            if ($index < 14 || $secondaryPrograms->isEmpty()) {
                /** @var StudyProgram $program */
                $program = $primaryProgram;
            } else {
                /** @var StudyProgram $program */
                $program = $secondaryPrograms->get(($index - 14) % $secondaryPrograms->count());
            }

            $programId = (int) $program->getKey();

            if (! array_key_exists($programId, $curriculumByProgram)) {
                $curriculumByProgram[$programId] = $this->resolveCurriculumForProgram($program, $period);
            }

            /** @var Curriculum $curriculum */
            $curriculum = $curriculumByProgram[$programId];

            $studentClass = $classSections->isNotEmpty()
                ? $classSections->get($index % min(2, $classSections->count()))
                : null;

            $email = strtolower($entry['nim']).'@student.siakad.test';

            $user = User::query()->firstOrCreate(
                ['username' => $entry['nim']],
                [
                    'name' => $entry['name'],
                    'email' => $email,
                    'password' => Hash::make('password'),
                    'locale' => 'id',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            if (! $user->hasRole(UserRole::Student->value)) {
                $user->assignRole(UserRole::Student->value);
            }

            Student::query()->withoutUnitScope()->updateOrCreate(
                ['nim' => $entry['nim']],
                [
                    'user_id' => $user->getKey(),
                    'study_program_id' => $programId,
                    'ref_study_program_id' => $programId,
                    'curriculum_id' => $curriculum->getKey(),
                    'entry_period_id' => $period->getKey(),
                    'entry_period_code' => (string) $period->code,
                    'cohort_year' => 2026,
                    'curriculum_year' => '2026',
                    'lecture_system_id' => $regularSystem?->getKey(),
                    'learning_system' => $regularSystem?->name ?? 'Reguler',
                    'student_class_id' => $studentClass?->getKey(),
                    'class_group' => $studentClass?->name,
                    'full_name' => $entry['name'],
                    'gender' => $entry['gender'],
                    'email' => $email,
                    'campus_email' => $email,
                    'current_semester' => 1,
                    'semester_credits' => 20,
                    'total_credits' => 0,
                    'status' => StudentStatus::Active,
                    'status_code' => StudentStatusCode::Active,
                ],
            );
        }
    }

    /**
     * Ensure the given study program has a canonical Curriculum record for Student FK integrity.
     */
    private function resolveCurriculumForProgram(StudyProgram $program, AcademicPeriod $period): Curriculum
    {
        $existing = Curriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $program->getKey())
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->first();

        if ($existing instanceof Curriculum) {
            return $existing;
        }

        $code = sprintf('CUR-%s-2026', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $program->code) ?: (string) $program->getKey()));

        return Curriculum::query()->withoutUnitScope()->firstOrCreate(
            ['code' => $code],
            [
                'study_program_id' => $program->getKey(),
                'academic_period_id' => $period->getKey(),
                'name' => sprintf('Kurikulum 2026 %s', (string) $program->name),
                'total_credits_required' => 144,
                'mandatory_credits' => 120,
                'elective_credits' => 24,
                'is_active' => true,
            ],
        );
    }
}
