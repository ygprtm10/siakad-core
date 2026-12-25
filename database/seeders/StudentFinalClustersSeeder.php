<?php

namespace Database\Seeders;

use App\Enums\CourseType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Models\Academic\Course;
use App\Models\Academic\Student;
use App\Models\Academic\StudentAdmissionProfile;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentGraduation;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCourseType;
use App\Services\Academic\TransferStudentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for the final 3 StudentResource sub-navigation clusters
 * (Sunting KRS, Riwayat Pendaftaran, Wisuda) plus Semester 1..8 curriculum course
 * distribution on the primary dummy student's study program curriculum.
 *
 * Uses 100% synthetic dummy values (never copied from real screenshots).
 */
class StudentFinalClustersSeeder extends Seeder
{
    /**
     * Run the seeder safely and idempotently.
     */
    public function run(): void
    {
        if (! Schema::hasTable('academic_students')) {
            return;
        }

        $primaryStudent = Student::query()
            ->withoutUnitScope()
            ->where('nim', '202601001')
            ->first()
            ?? Student::query()->withoutUnitScope()->orderBy('id')->first();

        if (! $primaryStudent instanceof Student) {
            return;
        }

        $this->seedPrimaryCurriculumSemestersOneToEight($primaryStudent);
        $this->seedAdmissionProfiles($primaryStudent);
        $this->seedGraduations($primaryStudent);
        $this->seedTransferStudentSample($primaryStudent);
    }

    /**
     * Ensure the primary seeded student's StudyProgramCurriculum spans Semester 1 through Semester 8
     * (at least 2 courses per semester, mixing Wajib & Pilihan) so Kurikulum Mahasiswa renders
     * all 8 semester tables cleanly immediately after migrate:fresh --seed.
     */
    private function seedPrimaryCurriculumSemestersOneToEight(Student $primaryStudent): void
    {
        if (
            $primaryStudent->study_program_id === null
            || ! Schema::hasTable('study_program_curricula')
            || ! Schema::hasTable('study_program_curriculum_courses')
            || ! Schema::hasTable('academic_courses')
        ) {
            return;
        }

        $curriculumYear = filled($primaryStudent->curriculum_year)
            ? (string) $primaryStudent->curriculum_year
            : '2026';

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->firstOrCreate([
                'study_program_id' => (int) $primaryStudent->study_program_id,
                'curriculum_year' => $curriculumYear,
            ]);

        $kuliahTypeId = Schema::hasTable('ref_course_types')
            ? (RefCourseType::query()->whereRaw('LOWER(TRIM(name)) = ?', ['kuliah'])->value('id')
                ?? RefCourseType::query()->orderBy('id')->value('id'))
            : null;

        // Attach existing 2026 courses of this program into Semester 1 first so KRS history matches cleanly
        $existingSem1Courses = Course::query()
            ->withoutUnitScope()
            ->where('study_program_id', (int) $primaryStudent->study_program_id)
            ->where('curriculum_year', $curriculumYear)
            ->orderBy('code')
            ->take(5)
            ->get();

        foreach ($existingSem1Courses as $existingCourse) {
            StudyProgramCurriculumCourse::query()->firstOrCreate(
                [
                    'study_program_curriculum_id' => $curriculum->getKey(),
                    'course_id' => $existingCourse->getKey(),
                ],
                [
                    'semester' => 1,
                    'min_grade' => 'C',
                    'is_mandatory' => true,
                    'is_package' => false,
                    'is_active' => true,
                ],
            );
        }

        // Synthetic Semester 1..8 courses (mixing Wajib and Pilihan in upper semesters)
        $semesterBlueprints = [
            1 => [
                ['code' => 'MK1101', 'name' => 'Pengantar Ilmu Akademik', 'credits' => 2, 'mandatory' => true],
                ['code' => 'MK1102', 'name' => 'Dasar Statistika', 'credits' => 3, 'mandatory' => true],
            ],
            2 => [
                ['code' => 'MK1201', 'name' => 'Manajemen Operasional Dasar', 'credits' => 3, 'mandatory' => true],
                ['code' => 'MK1202', 'name' => 'Ekonomi Mikro Terapan', 'credits' => 3, 'mandatory' => true],
            ],
            3 => [
                ['code' => 'MK2301', 'name' => 'Analisis Data Kuantitatif', 'credits' => 3, 'mandatory' => true],
                ['code' => 'MK2302', 'name' => 'Kewirausahaan Berkelanjutan', 'credits' => 2, 'mandatory' => true],
            ],
            4 => [
                ['code' => 'MK2401', 'name' => 'Manajemen Rantai Pasok', 'credits' => 3, 'mandatory' => true],
                ['code' => 'MK2402', 'name' => 'Sistem Informasi Manajemen', 'credits' => 3, 'mandatory' => true],
            ],
            5 => [
                ['code' => 'MK3501', 'name' => 'Metodologi Penelitian Ilmiah', 'credits' => 3, 'mandatory' => true],
                ['code' => 'MK3502', 'name' => 'Manajemen Pemasaran Digital', 'credits' => 2, 'mandatory' => false],
            ],
            6 => [
                ['code' => 'MK3601', 'name' => 'Evaluasi Proyek dan Kelayakan', 'credits' => 3, 'mandatory' => true],
                ['code' => 'MK3602', 'name' => 'Kapita Selekta Industri', 'credits' => 2, 'mandatory' => false],
            ],
            7 => [
                ['code' => 'MK4701', 'name' => 'Kuliah Kerja Nyata / Magang', 'credits' => 4, 'mandatory' => true],
                ['code' => 'MK4702', 'name' => 'Seminar Proposal Penelitian', 'credits' => 2, 'mandatory' => true],
            ],
            8 => [
                ['code' => 'MK4801', 'name' => 'Skripsi / Tugas Akhir', 'credits' => 6, 'mandatory' => true],
                ['code' => 'MK4802', 'name' => 'Etika Profesi dan Kepemimpinan', 'credits' => 2, 'mandatory' => false],
            ],
        ];

        foreach ($semesterBlueprints as $semester => $items) {
            foreach ($items as $item) {
                $credits = (int) $item['credits'];
                $isMandatory = (bool) $item['mandatory'];

                $course = Course::query()->withoutUnitScope()->firstOrCreate(
                    [
                        'curriculum_year' => $curriculumYear,
                        'code' => $item['code'],
                        'study_program_id' => (int) $primaryStudent->study_program_id,
                    ],
                    [
                        'name' => $item['name'],
                        'theory_credits' => $credits,
                        'practice_credits' => 0,
                        'total_credits' => $credits,
                        'credits' => (float) $credits,
                        'sks_face_to_face' => (float) $credits,
                        'sks_practicum' => 0.00,
                        'sks_field_practice' => 0.00,
                        'sks_simulation' => 0.00,
                        'course_type' => $isMandatory ? CourseType::Mandatory : CourseType::Elective,
                        'course_type_id' => $kuliahTypeId !== null ? (int) $kuliahTypeId : null,
                        'is_active' => true,
                        'default_semester' => $semester,
                    ],
                );

                StudyProgramCurriculumCourse::query()->updateOrCreate(
                    [
                        'study_program_curriculum_id' => $curriculum->getKey(),
                        'course_id' => $course->getKey(),
                    ],
                    [
                        'semester' => $semester,
                        'min_grade' => 'C',
                        'is_mandatory' => $isMandatory,
                        'is_package' => false,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * Seed 100% synthetic StudentAdmissionProfile rows for the first 5 seeded dummy students.
     */
    private function seedAdmissionProfiles(Student $primaryStudent): void
    {
        if (! Schema::hasTable('student_admission_profiles')) {
            return;
        }

        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->take(5)
            ->get();

        foreach ($students as $index => $student) {
            $seq = str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
            $hasPesantren = $index === 1;

            StudentAdmissionProfile::query()->updateOrCreate(
                ['student_id' => $student->getKey()],
                [
                    'applicant_code' => (string) $student->nim,
                    'program_type' => $index % 2 === 0 ? 'IPA' : 'IPS',
                    'admission_period_label' => '2026 Ganjil',
                    'registered_at' => '2026-06-15 09:30:00',
                    'account_activated_at' => '2026-06-15 09:45:00',
                    'is_account_active' => true,
                    'is_finalized' => true,
                    'is_online_registration' => true,
                    'is_kip_recipient' => $index === 2,
                    'recommender_name' => $index === 0 ? 'Tim Sosialisasi Kampus' : null,
                    'nik' => '320101010105'.$seq,
                    'kk_number' => '320101010109'.$seq,
                    'email' => strtolower((string) $student->nim).'@applicant.siakad.test',
                    'telephone' => '022-700'.$seq,
                    'mobile_phone' => '08120000'.$seq,
                    'nisn' => '005100'.$seq,
                    'npsn' => '2020'.$seq,
                    'address' => sprintf('Jl. Pendidikan Raya No. %d, Kelurahan Harapan', 10 + $index),
                    'rt' => '001',
                    'rw' => '001',
                    'hamlet' => 'Dusun Krajan',
                    'regency_city' => 'Kabupaten Bandung',
                    'country' => 'IDN - Indonesia',
                    'postal_code' => '40123',
                    'has_pesantren_history' => $hasPesantren,
                    'pesantren_name' => $hasPesantren ? 'Pondok Pesantren Al-Hikmah Nusantara' : null,
                    'pesantren_duration_years' => $hasPesantren ? 3 : null,
                    'pesantren_address' => $hasPesantren ? 'Jl. Pesantren No. 5, Kabupaten Garut' : null,
                    'occupation' => 'Tidak Bekerja',
                    'workplace' => null,
                ],
            );
        }
    }

    /**
     * Keep primaryStudent (202601001) WITHOUT a StudentGraduation record so the red
     * "Wisuda {NIM} - {Nama} Belum Terjadwalkan" alert displays immediately, and seed
     * 1 scheduled StudentGraduation on the last seeded dummy student for verification.
     */
    private function seedGraduations(Student $primaryStudent): void
    {
        if (! Schema::hasTable('student_graduations')) {
            return;
        }

        // Ensure primary student stays unscheduled
        StudentGraduation::query()
            ->where('student_id', $primaryStudent->getKey())
            ->delete();

        $graduatedStudent = Student::query()
            ->withoutUnitScope()
            ->where('id', '!=', $primaryStudent->getKey())
            ->orderByDesc('id')
            ->first();

        if (! $graduatedStudent instanceof Student) {
            return;
        }

        $graduatedStudent->forceFill([
            'status' => StudentStatus::Graduated,
            'status_code' => StudentStatusCode::Graduated,
        ])->save();

        StudentGraduation::query()->updateOrCreate(
            ['student_id' => $graduatedStudent->getKey()],
            [
                'graduation_period_name' => 'Wisuda Periode I Tahun 2026',
                'session_group' => 'Sesi Pagi - Kelompok A',
                'graduation_date' => '2026-11-21',
                'venue' => 'Auditorium Utama Kampus',
                'seat_number' => 'A-012',
                'registered_at' => '2026-10-15',
                'yudisium_period_name' => 'Yudisium 2026 Ganjil',
                'yudisium_sk_number' => 'SK/YUD/2026/001',
                'graduated_at' => '2026-09-28',
                'graduation_predicate' => 'Dengan Pujian',
                'gown_size' => 'L',
                'invitation_count' => 2,
                'attendance_status' => StudentGraduation::ATTENDANCE_CONFIRMED,
                'validation_status' => StudentGraduation::VALIDATION_VALID,
                'notes' => 'Berkas yudisium lengkap dan terverifikasi.',
            ],
        );
    }

    /**
     * Seed 1 synthetic transfer student with 2 sample StudentGradeConversion rows
     * while keeping student_evaluation_snapshots empty initially.
     */
    private function seedTransferStudentSample(Student $primaryStudent): void
    {
        if (! Schema::hasColumn('academic_students', 'transfer_type')) {
            return;
        }

        $transferStudent = Student::query()
            ->withoutUnitScope()
            ->where('id', '!=', $primaryStudent->getKey())
            ->orderBy('id')
            ->first();

        if (! $transferStudent instanceof Student) {
            return;
        }

        $transferStudent->forceFill([
            'transfer_type' => TransferStudentService::TYPE_EXTERNAL_TRANSFER,
            'transfer_status' => 'Pindahan',
            'origin_nim' => '202499001',
            'origin_university' => 'Universitas Nusantara Contoh',
            'origin_study_program' => 'Sistem Informasi',
            'origin_ipk' => 3.45,
            'transferred_at' => $transferStudent->transferred_at ?? now(),
        ])->save();

        if (! Schema::hasTable('student_grade_conversions')) {
            return;
        }

        $periodId = AcademicPeriod::query()->where('code', '20261')->value('id')
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');

        $targetCourses = Course::query()
            ->withoutUnitScope()
            ->where('study_program_id', (int) $transferStudent->study_program_id)
            ->orderBy('code')
            ->take(2)
            ->get();

        $samples = [
            [
                'origin_course_code' => 'ASAL-101',
                'origin_course_name' => 'Pengantar Teknologi Informasi',
                'origin_credits' => 3,
                'origin_grade' => 'A',
                'fallback_target_code' => 'MK1101',
                'fallback_target_name' => 'Pengantar Ilmu Akademik',
                'target_credits' => 3,
                'grade_letter' => 'A',
                'grade_point' => 4.00,
            ],
            [
                'origin_course_code' => 'ASAL-102',
                'origin_course_name' => 'Statistika Terapan Dasar',
                'origin_credits' => 3,
                'origin_grade' => 'B+',
                'fallback_target_code' => 'MK1102',
                'fallback_target_name' => 'Dasar Statistika',
                'target_credits' => 3,
                'grade_letter' => 'B+',
                'grade_point' => 3.50,
            ],
        ];

        foreach ($samples as $idx => $sample) {
            $course = $targetCourses->get($idx);
            $targetCredits = $course instanceof Course
                ? max(1, (int) round((float) ($course->credits > 0 ? $course->credits : $course->total_credits)))
                : $sample['target_credits'];

            StudentGradeConversion::query()->updateOrCreate(
                [
                    'student_id' => $transferStudent->getKey(),
                    'origin_course_code' => $sample['origin_course_code'],
                ],
                [
                    'ref_academic_period_id' => $periodId !== null ? (int) $periodId : null,
                    'origin_course_name' => $sample['origin_course_name'],
                    'origin_credits' => $sample['origin_credits'],
                    'origin_grade' => $sample['origin_grade'],
                    'course_id' => $course?->getKey(),
                    'target_course_code' => $course?->code ?? $sample['fallback_target_code'],
                    'target_course_name' => $course?->name ?? $sample['fallback_target_name'],
                    'target_credits' => $targetCredits,
                    'grade_letter' => $sample['grade_letter'],
                    'grade_point' => $sample['grade_point'],
                    'is_passed' => true,
                ],
            );
        }

        $recognized = (int) StudentGradeConversion::query()
            ->where('student_id', $transferStudent->getKey())
            ->where('is_passed', true)
            ->sum('target_credits');

        $transferStudent->forceFill([
            'recognized_transfer_credits' => $recognized,
        ])->save();
    }
}
