<?php

namespace Tests\Feature\Academic;

use App\Enums\StudentEvaluationStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\CoursePackagePage;
use App\Filament\Academic\Pages\StudentEvaluationPage;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentGradeConversions;
use App\Filament\Academic\Resources\TransferStudents\Pages\ListTransferStudents;
use App\Models\Academic\Course;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentEvaluationSnapshot;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\CoursePackageService;
use App\Services\Academic\SemesterStatusService;
use App\Services\Academic\StudentEvaluationService;
use App\Services\Academic\TransferStudentService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\LectureClassEnrollmentSeeder;
use Database\Seeders\LectureClassSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentFinalClustersSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\StudyProgramCurriculumSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik:
 * 1. Perkuliahan > Administrasi > Paket Kuliah (/academic/set-paket)
 * 2. Perkuliahan > Administrasi > Evaluasi Mahasiswa (/academic/list-evaluasimhs) + printable reports
 * 3. Perkuliahan > Administrasi > Transfer Mahasiswa (/academic/set-transfermhs) + Nilai Konversi CRUD
 * 4. Laporan > Mahasiswa > Mahasiswa Transfer (/academic/repp-daftarmhstransfer & /academic/rep-daftarmhstransfer)
 */
class AdminPackageEvalTransferSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            StudyProgramCurriculumSeeder::class,
            LectureClassSeeder::class,
            StudentSeeder::class,
            LectureClassEnrollmentSeeder::class,
            StudentSemesterStatusSeeder::class,
            StudentFinalClustersSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_academic_admin',
                'email' => 'test_academic_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_course_package_page_empty_and_populated_apply_clear_flow(): void
    {
        $response = $this->get('/academic/set-paket');
        $response->assertOk();
        $response->assertSee('Paket Kuliah');

        // 1. Empty state when curriculum year has no courses
        Livewire::test(CoursePackagePage::class)
            ->set('filters.curriculum_year', '1999')
            ->assertSee('Tidak ada mata kuliah yang terdaftar sesuai pilihan.');

        // 2. Populated state + applySemesterPackage & clearSemesterPackage
        $periodId = app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId();
        $this->assertNotNull($periodId);

        /** @var Student $student */
        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $studyProgramId = (int) $student->study_program_id;
        $curriculumYear = filled($student->curriculum_year) ? (string) $student->curriculum_year : '2026';

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->firstOrCreate([
                'study_program_id' => $studyProgramId,
                'curriculum_year' => $curriculumYear,
            ]);

        $packageService = app(CoursePackageService::class);
        $targetSemester = 1;

        // Align the test student to Semester 1 in this odd academic period (20261)
        StudentSemesterStatus::query()
            ->where('student_id', $student->getKey())
            ->where('ref_academic_period_id', $periodId)
            ->update(['semester_number' => $targetSemester]);

        $student->forceFill([
            'current_semester' => $targetSemester,
            'entry_period_code' => AcademicPeriod::query()->whereKey($periodId)->value('code') ?: '20261',
        ])->save();

        /** @var StudyProgramCurriculumCourse $currCourse */
        $currCourse = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('semester', $targetSemester)
            ->orderByDesc('id')
            ->firstOrFail();

        $lectureSystemId = $student->lecture_system_id
            ?: $packageService->resolveDefaultLectureSystemId()
            ?: (int) RefLearningSystem::query()->firstOrCreate(
                ['code' => 'REG'],
                ['name' => 'Reguler'],
            )->getKey();

        $openClass = LectureClass::query()->withoutUnitScope()->firstOrCreate(
            [
                'ref_academic_period_id' => $periodId,
                'study_program_id' => $studyProgramId,
                'course_id' => (int) $currCourse->course_id,
                'name' => 'PKG-A',
            ],
            [
                'curriculum_year' => $curriculumYear,
                'lecture_system_id' => $lectureSystemId,
                'capacity' => 40,
                'enrolled_count' => 0,
            ],
        );

        // Clear any existing enrollment of this student across classes of this course in this period
        $sameCourseClassIds = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $periodId)
            ->where('course_id', (int) $currCourse->course_id)
            ->pluck('id')
            ->all();

        LectureClassEnrollment::query()
            ->whereIn('lecture_class_id', $sameCourseClassIds)
            ->where(static function ($q) use ($student): void {
                $q->where('student_id', $student->getKey())
                    ->orWhere('student_nim', $student->nim);
            })
            ->delete();

        Livewire::test(CoursePackagePage::class)
            ->set('filters.academic_period_id', $periodId)
            ->set('filters.study_program_id', $studyProgramId)
            ->set('filters.lecture_system_id', $lectureSystemId)
            ->set('filters.curriculum_year', $curriculumYear)
            ->assertSee('Semester '.$targetSemester)
            ->assertSee('Set Paket');

        $result = $packageService->applySemesterPackage(
            periodId: $periodId,
            studyProgramId: $studyProgramId,
            lectureSystemId: $lectureSystemId,
            curriculumYear: $curriculumYear,
            semester: $targetSemester,
            autoApproveKrs: true,
        );

        $this->assertGreaterThanOrEqual(1, $result['enrolled_records']);
        $openClass->refresh();
        $this->assertGreaterThanOrEqual(1, (int) $openClass->enrolled_count);

        $cleared = $packageService->clearSemesterPackage(
            periodId: $periodId,
            studyProgramId: $studyProgramId,
            lectureSystemId: $lectureSystemId,
            curriculumYear: $curriculumYear,
            semester: $targetSemester,
        );

        $this->assertGreaterThanOrEqual(1, $cleared);
    }

    public function test_student_evaluation_page_recompute_summary_and_printable_reports(): void
    {
        // Starts empty until Perbarui Data is clicked
        $this->assertSame(0, StudentEvaluationSnapshot::query()->count());

        $response = $this->get('/academic/list-evaluasimhs');
        $response->assertOk();
        $response->assertSee('Evaluasi Mahasiswa');
        $response->assertSee('Tidak ada data, klik Perbarui Data');

        // Verify all 6 StudentEvaluationStatus classification rules directly on service
        $evalService = app(StudentEvaluationService::class);
        $provisions = [
            'max_semesters' => 14,
            'ideal_semesters' => 8,
            'min_grad_credits' => 145,
            'eval_min_ipk' => 2.00,
            'eval_min_credits' => 48,
        ];

        $this->assertSame(
            StudentEvaluationStatus::EXCEEDED_STUDY_LIMIT,
            $evalService->classifyStudent(15, 100, 3.00, 70.0, 0, false, 45, 0, $provisions)[0],
        );
        $this->assertSame(
            StudentEvaluationStatus::DROPOUT_RISK,
            $evalService->classifyStudent(4, 40, 2.80, 50.0, 2, false, 105, 120, $provisions)[0],
        );
        $this->assertSame(
            StudentEvaluationStatus::CANNOT_GRADUATE_ON_TIME,
            $evalService->classifyStudent(9, 120, 3.10, 75.0, 0, false, 25, 0, $provisions)[0],
        );
        $this->assertSame(
            StudentEvaluationStatus::BELOW_EVALUATION_THRESHOLD,
            $evalService->classifyStudent(4, 30, 1.75, 45.0, 0, false, 115, 120, $provisions)[0],
        );
        $this->assertSame(
            StudentEvaluationStatus::DELAY_RISK,
            $evalService->classifyStudent(5, 60, 2.20, 35.0, 0, false, 85, 96, $provisions)[0],
        );
        $this->assertSame(
            StudentEvaluationStatus::ON_TRACK,
            $evalService->classifyStudent(3, 54, 3.50, 88.0, 0, false, 91, 144, $provisions)[0],
        );

        // Trigger Perbarui Data via Livewire modal action and open Ringkasan modal
        Livewire::test(StudentEvaluationPage::class)
            ->callAction('recomputeEvaluation')
            ->assertHasNoActionErrors()
            ->assertNotified()
            ->mountAction('openSummary')
            ->assertActionMounted('openSummary');

        $this->assertGreaterThan(0, StudentEvaluationSnapshot::query()->count());

        $periodId = $evalService->resolveDefaultAcademicPeriodId();
        $unitKey = $evalService->resolveDefaultUnitKey();

        // Printable executive report (/academic/list-evaluasimhscetak)
        $reportResponse = $this->get(route('academic.evaluations.report.print', [
            'period_id' => $periodId,
            'unit' => $unitKey,
            'include_appendix' => '1',
        ]));
        $reportResponse->assertOk();
        $reportResponse->assertSee('EVALUASI MAHASISWA');
        $reportResponse->assertSee('1. Ringkasan Eksekutif');
        $reportResponse->assertSee('Lampiran B. Cara Membaca Laporan');

        // Printable summary sheet (/academic/list-evaluasimhs-ringkasan-cetak)
        $summaryResponse = $this->get(route('academic.evaluations.summary.print', [
            'period_id' => $periodId,
            'unit' => $unitKey,
        ]));
        $summaryResponse->assertOk();
        $summaryResponse->assertSee('Ringkasan Evaluasi Mahasiswa');
    }

    public function test_transfer_student_resource_actions_and_grade_conversions_crud(): void
    {
        $response = $this->get('/academic/set-transfermhs');
        $response->assertOk();
        $response->assertSee('Mahasiswa Pindahan');
        $response->assertSee('Universitas Nusantara Contoh');

        /** @var Student $transferStudent */
        $transferStudent = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('transfer_type')
            ->firstOrFail();

        // 1. Hitung Ulang header action
        Livewire::test(ListTransferStudents::class)
            ->callAction('recalculateTransferCredits')
            ->assertHasNoActionErrors()
            ->assertNotified();

        $transferStudent->refresh();
        $this->assertGreaterThan(0, (int) $transferStudent->recognized_transfer_credits);

        // 2. Pindah Program Studi (Pindah / Mutasi Mahasiswa) header action
        /** @var Student $regularStudent */
        $regularStudent = Student::query()
            ->withoutUnitScope()
            ->whereNull('transfer_type')
            ->firstOrFail();

        /** @var StudyProgram $targetProgram */
        $targetProgram = StudyProgram::query()
            ->withoutUnitScope()
            ->whereKeyNot((int) $regularStudent->study_program_id)
            ->first();

        if (! $targetProgram instanceof StudyProgram) {
            $facultyId = (int) $regularStudent->studyProgram->faculty_id;
            $targetProgram = StudyProgram::query()->create([
                'faculty_id' => $facultyId,
                'code' => 'PRODI-MUTASI',
                'name' => 'Teknik Industri Contoh',
                'degree_level' => 'S1',
                'is_active' => true,
            ]);
        }

        $oldNim = (string) $regularStudent->nim;
        $newNim = '2026998877';

        Livewire::test(ListTransferStudents::class)
            ->callAction('transferStudyProgram', data: [
                'student_id' => $regularStudent->getKey(),
                'new_study_program_id' => $targetProgram->getKey(),
                'new_nim' => $newNim,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $regularStudent->refresh();
        $this->assertSame($newNim, (string) $regularStudent->nim);
        $this->assertSame($oldNim, (string) $regularStudent->origin_nim);
        $this->assertSame((int) $targetProgram->getKey(), (int) $regularStudent->study_program_id);
        $this->assertSame(TransferStudentService::TYPE_INTERNAL_TRANSFER, (string) $regularStudent->transfer_type);

        // 3. ViewStudentGradeConversions CRUD (+ Tambah & Hapus) syncs recognized_transfer_credits
        $beforeCredits = (int) $transferStudent->recognized_transfer_credits;

        Livewire::test(ViewStudentGradeConversions::class, ['record' => $transferStudent->getKey()])
            ->callAction('createConversion', data: [
                'origin_course_code' => 'ASAL-999',
                'origin_course_name' => 'Etika Rekayasa',
                'origin_credits' => 2,
                'origin_grade' => 'A',
                'target_course_code' => 'MK999',
                'target_course_name' => 'Etika Profesi',
                'target_credits' => 2,
                'grade_letter' => 'A',
                'is_passed' => true,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $transferStudent->refresh();
        $this->assertSame($beforeCredits + 2, (int) $transferStudent->recognized_transfer_credits);

        $createdConv = StudentGradeConversion::query()
            ->where('student_id', $transferStudent->getKey())
            ->where('origin_course_code', 'ASAL-999')
            ->firstOrFail();

        Livewire::test(ViewStudentGradeConversions::class, ['record' => $transferStudent->getKey()])
            ->callAction('deleteConversion', arguments: ['id' => $createdConv->getKey()])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $transferStudent->refresh();
        $this->assertSame($beforeCredits, (int) $transferStudent->recognized_transfer_credits);
    }

    public function test_transfer_students_report_page_and_outputs(): void
    {
        $pageResponse = $this->get('/academic/repp-daftarmhstransfer');
        $pageResponse->assertOk();
        $pageResponse->assertSee('Laporan Daftar Mahasiswa Pindahan');

        $htmlResponse = $this->get(route('academic.reports.transfer-students', [
            'registration_type' => TransferStudentService::TYPE_EXTERNAL_TRANSFER,
            'format' => 'html',
            'use_kop' => '1',
        ]));
        $htmlResponse->assertOk();
        $htmlResponse->assertSee('Laporan Daftar Mahasiswa Pindahan');
        $htmlResponse->assertSee('Universitas Nusantara Contoh');

        $xlsxResponse = $this->get(route('academic.reports.transfer-students', [
            'registration_type' => TransferStudentService::TYPE_EXTERNAL_TRANSFER,
            'format' => 'xlsx',
            'use_kop' => '1',
        ]));
        $xlsxResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxResponse->headers->get('content-type'),
        );
    }
}
