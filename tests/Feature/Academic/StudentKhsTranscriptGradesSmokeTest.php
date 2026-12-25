<?php

namespace Tests\Feature\Academic;

use App\Enums\SemesterType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentCourseFinalization;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentKhs;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentLectureGrades;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentTranscript;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefGradeComponent;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for the 4 new StudentResource sub-navigation pages
 * (Kartu Hasil Studi, Transkrip, Finalisasi MK, Nilai Kuliah) and their 3 printable A4 reports.
 */
class StudentKhsTranscriptGradesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private Faculty $faculty;

    private StudyProgram $studyProgram;

    private AcademicPeriod $previousPeriod;

    private AcademicPeriod $activePeriod;

    private Student $student;

    private LectureClassEnrollment $lockedEnrollment;

    private LectureClassEnrollment $unlockedEnrollment;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        Role::firstOrCreate(['name' => UserRole::SuperAdmin->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => UserRole::Student->value, 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin KHS',
            'username' => 'superadmin_khs_smoke',
            'email' => 'superadmin.khs@demo.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole(UserRole::SuperAdmin->value);

        $this->faculty = Faculty::query()->create([
            'code' => 'FTI',
            'name' => 'Fakultas Teknologi Informasi',
            'short_name' => 'FTI',
            'dean_name' => 'Prof. Dr. Rahmat Hidayat',
            'is_active' => true,
        ]);

        $this->studyProgram = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $this->faculty->getKey(),
            'code' => '55201',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
            'head_of_program_name' => 'Dr. Hendra Kusuma, M.Kom.',
            'is_active' => true,
        ]);

        $this->previousPeriod = AcademicPeriod::query()->create([
            'code' => '20252',
            'name' => '2025 Genap',
            'short_name' => '20252',
            'academic_year' => '2025/2026',
            'semester_type' => SemesterType::Even,
            'is_active' => false,
        ]);

        $this->activePeriod = AcademicPeriod::query()->create([
            'code' => '20261',
            'name' => '2026 Ganjil',
            'short_name' => '20261',
            'academic_year' => '2026/2027',
            'semester_type' => SemesterType::Odd,
            'is_active' => true,
        ]);

        $curriculum = Curriculum::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'academic_period_id' => $this->activePeriod->getKey(),
            'code' => 'CUR-TI-2026',
            'name' => 'Kurikulum 2026 Teknik Informatika',
            'total_credits_required' => 145,
            'mandatory_credits' => 121,
            'elective_credits' => 24,
            'is_active' => true,
        ]);

        $advisor = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198801012015041001',
            'nidn' => '0701018801',
            'full_name' => 'Hendra Kusuma',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $studentUser = User::factory()->create([
            'name' => 'Nadia Permata',
            'username' => '202601955',
            'email' => '202601955@student.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $studentUser->assignRole(UserRole::Student->value);

        $this->student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'ref_study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $this->previousPeriod->getKey(),
            'entry_period_code' => '20252',
            'cohort_year' => 2025,
            'curriculum_year' => '2026',
            'advisor_lecturer_id' => $advisor->getKey(),
            'academic_advisor_id' => $advisor->getKey(),
            'nim' => '202601955',
            'full_name' => 'Nadia Permata',
            'birth_place' => 'Bandung',
            'birth_date' => '2006-04-12',
            'email' => '202601955@student.siakad.test',
            'current_semester' => 2,
            'semester_credits' => 6,
            'total_credits' => 0,
            'gpa' => 0.00,
            'status' => StudentStatus::Active,
            'status_code' => StudentStatusCode::Active,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->student->getKey(),
            'ref_academic_period_id' => $this->previousPeriod->getKey(),
            'semester_number' => 1,
            'semester_package' => 1,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'advisor_employee_id' => $advisor->getKey(),
            'semester_credits' => 3,
            'ips' => 3.00,
            'ipk' => 3.00,
            'max_credit_limit' => 24,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->student->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 2,
            'semester_package' => 2,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'advisor_employee_id' => $advisor->getKey(),
            'semester_credits' => 6,
            'ips' => 0.00,
            'ipk' => 0.00,
            'max_credit_limit' => 24,
        ]);

        $learningSystem = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
        ]);

        $courseOne = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'IF301',
            'name' => 'Pemrograman Web Lanjut',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'mandatory',
            'default_semester' => 2,
            'is_active' => true,
        ]);

        $courseTwo = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'IF302',
            'name' => 'Kecerdasan Buatan Terapan',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => 'elective',
            'default_semester' => 2,
            'is_active' => true,
        ]);

        $spCurriculum = StudyProgramCurriculum::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
        ]);

        StudyProgramCurriculumCourse::query()->create([
            'study_program_curriculum_id' => $spCurriculum->getKey(),
            'course_id' => $courseOne->getKey(),
            'semester' => 2,
            'is_mandatory' => true,
        ]);

        StudyProgramCurriculumCourse::query()->create([
            'study_program_curriculum_id' => $spCurriculum->getKey(),
            'course_id' => $courseTwo->getKey(),
            'semester' => 2,
            'is_mandatory' => false,
        ]);

        $lockedClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseOne->getKey(),
            'lecture_system_id' => $learningSystem->getKey(),
            'name' => 'TI-2A',
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => true,
            'is_grade_published' => true,
        ]);

        $unlockedClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseTwo->getKey(),
            'lecture_system_id' => $learningSystem->getKey(),
            'name' => 'TI-2B',
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => false,
            'is_grade_published' => false,
        ]);

        $utsEl = RefGradeComponent::query()->create(['code' => 'UTS', 'name' => 'UTS']);
        $uasEl = RefGradeComponent::query()->create(['code' => 'UAS', 'name' => 'UAS']);

        $compUts = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $lockedClass->getKey(),
            'grade_element_id' => $utsEl->getKey(),
            'evaluation_type_code' => 'uts',
            'weight' => 40.00,
            'sort_order' => 1,
        ]);

        $compUas = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $lockedClass->getKey(),
            'grade_element_id' => $uasEl->getKey(),
            'evaluation_type_code' => 'uas',
            'weight' => 60.00,
            'sort_order' => 2,
        ]);

        $this->lockedEnrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $lockedClass->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2025',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 86.00,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
            'is_used_in_transcript' => true,
            'is_in_transcript' => false,
        ]);

        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $this->lockedEnrollment->getKey(),
            'lecture_class_evaluation_component_id' => $compUts->getKey(),
            'score' => 83.00,
        ]);

        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $this->lockedEnrollment->getKey(),
            'lecture_class_evaluation_component_id' => $compUas->getKey(),
            'score' => 88.00,
        ]);

        $this->unlockedEnrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $unlockedClass->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2025',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => null,
            'grade_letter' => null,
            'grade_point' => null,
            'is_passed' => null,
            'is_used_in_transcript' => true,
            'is_in_transcript' => false,
        ]);

        $this->actingAs($this->superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_khs_page_period_switch_and_both_khs_printable_reports_succeed(): void
    {
        $khsUrl = StudentResource::getUrl('khs', [
            'record' => $this->student,
            'period_id' => $this->activePeriod->getKey(),
        ], panel: 'academic');

        $this->get($khsUrl)
            ->assertOk()
            ->assertSee('Kartu Hasil Studi')
            ->assertSee('KHS Mahasiswa')
            ->assertSee('Permendikbudristek')
            ->assertSee('IF301')
            ->assertSee('Pemrograman Web Lanjut')
            ->assertSee('IF302')
            ->assertSee('LULUS')
            ->assertSee('Total SKS')
            ->assertSee('Indeks Prestasi Semester');

        // Livewire period switch to previousPeriod (unpublished & empty)
        Livewire::test(ViewStudentKhs::class, [
            'record' => $this->student->getRouteKey(),
        ])
            ->assertOk()
            ->assertSet('khsViewData.total_sks', 6)
            ->set('selectedPeriodId', $this->previousPeriod->getKey())
            ->assertSet('khsViewData.total_sks', 0)
            ->assertSee('Pengumuman nilai periode ini ditutup');

        // Printable single-period KHS
        $khsPrintUrl = route('academic.student-khs.print', [
            'student' => $this->student,
            'period_id' => $this->activePeriod->getKey(),
        ]);

        $this->get($khsPrintUrl)
            ->assertOk()
            ->assertSee('KARTU HASIL STUDI (KHS)')
            ->assertSee('Nadia Permata')
            ->assertSee('Pemrograman Web Lanjut')
            ->assertSee('Beban SKS Maks Sem. yang akan Datang')
            ->assertSee('Dr. Hendra Kusuma, M.Kom.');

        // Printable Collective KHS
        $collectivePrintUrl = route('academic.student-khs.collective-print', [
            'student' => $this->student,
        ]);

        $this->get($collectivePrintUrl)
            ->assertOk()
            ->assertSee('KARTU HASIL STUDI (KHS) Kolektif')
            ->assertSee('Semester 2 - 2026 Ganjil')
            ->assertSee('Pemrograman Web Lanjut')
            ->assertSee('Dr. Hendra Kusuma, M.Kom.');
    }

    public function test_transcript_page_recalculates_transcript_and_temp_print_report_succeeds(): void
    {
        $transcriptUrl = StudentResource::getUrl('transcript', [
            'record' => $this->student,
        ], panel: 'academic');

        // Initially empty before recalculation
        $this->get($transcriptUrl)
            ->assertOk()
            ->assertSee('Transkrip')
            ->assertSee('Transkrip Mahasiswa')
            ->assertSee('Data kosong');

        // Run Hitung Ulang Transkrip confirmation action
        Livewire::test(ViewStudentTranscript::class, [
            'record' => $this->student->getRouteKey(),
        ])
            ->assertOk()
            ->callAction('recalculateTranscript')
            ->assertNotified()
            ->assertSet('transcriptViewData.total_sks', 3)
            ->assertSet('transcriptViewData.ipk_formatted', '4,00')
            ->assertSee('IF301')
            ->assertSee('Pemrograman Web Lanjut');

        $this->lockedEnrollment->refresh();
        $this->unlockedEnrollment->refresh();
        $this->student->refresh();

        $this->assertTrue((bool) $this->lockedEnrollment->is_in_transcript);
        $this->assertFalse((bool) $this->unlockedEnrollment->is_in_transcript);
        $this->assertSame(3, (int) $this->student->total_credits);
        $this->assertSame('4.00', number_format((float) $this->student->gpa, 2, '.', ''));

        // Printable Transkrip Sementara
        $tempPrintUrl = route('academic.student-transcript.temp-print', [
            'student' => $this->student,
        ]);

        $this->get($tempPrintUrl)
            ->assertOk()
            ->assertSee('TRANSKRIP SEMENTARA')
            ->assertSee('Nadia Permata')
            ->assertSee('Bandung')
            ->assertSee('Pemrograman Web Lanjut')
            ->assertSee('Judul Skripsi :')
            ->assertSee('Prof. Dr. Rahmat Hidayat')
            ->assertSee('Dr. Hendra Kusuma, M.Kom.');
    }

    public function test_finalization_page_filters_toggles_dipakai_saves_and_recalculates(): void
    {
        $finalizationUrl = StudentResource::getUrl('finalization', [
            'record' => $this->student,
        ], panel: 'academic');

        $this->get($finalizationUrl)
            ->assertOk()
            ->assertSee('Finalisasi Mata Kuliah')
            ->assertSee('Finalisasi MK Mahasiswa')
            ->assertSee('KRS')
            ->assertSee('IF301')
            ->assertSee('IF302')
            ->assertSee('Dikunci')
            ->assertSee('Belum Dikunci')
            ->assertSee('Indeks Prestasi Kumulatif');

        $component = Livewire::test(ManageStudentCourseFinalization::class, [
            'record' => $this->student->getRouteKey(),
        ])
            ->assertOk()
            // Recalculate first so lockedEnrollment enters transcript
            ->callAction('recalculateTranscript')
            ->assertNotified()
            ->assertSet('finalizationViewData.summary.passed_sks', 3)
            // Enter edit mode, untick Dipakai on lockedEnrollment, and save
            ->call('startEditing')
            ->assertSet('isEditing', true)
            ->set('usedFlags.'.$this->lockedEnrollment->getKey(), false)
            ->call('saveFinalization')
            ->assertNotified()
            ->assertSet('isEditing', false)
            ->assertSet('finalizationViewData.summary.passed_sks', 0)
            ->assertSet('finalizationViewData.summary.passed_ipk_formatted', '0,00');

        $this->lockedEnrollment->refresh();
        $this->assertFalse((bool) $this->lockedEnrollment->is_used_in_transcript);
        $this->assertFalse((bool) $this->lockedEnrollment->is_in_transcript);

        // Filter to Tidak Dipakai and search IF301
        $component
            ->set('statusFilter', 'unused')
            ->set('searchQuery', 'IF301')
            ->assertSee('IF301')
            ->assertDontSee('IF302');
    }

    public function test_lecture_grades_page_renders_grouped_components_and_final_grade(): void
    {
        $gradesUrl = StudentResource::getUrl('lecture-grades', [
            'record' => $this->student,
            'period_id' => $this->activePeriod->getKey(),
        ], panel: 'academic');

        $this->get($gradesUrl)
            ->assertOk()
            ->assertSee('Nilai Mahasiswa')
            ->assertSee('2026 Ganjil')
            ->assertSee('Nilai Komponen')
            ->assertSee('Komponen')
            ->assertSee('Nilai Akhir')
            ->assertSee('IF301')
            ->assertSee('Pemrograman Web Lanjut')
            ->assertSee('TI-2A')
            ->assertSee('UTS')
            ->assertSee('40.00%')
            ->assertSee('83.00')
            ->assertSee('UAS')
            ->assertSee('60.00%')
            ->assertSee('88.00')
            ->assertSee('86.00 (A)');

        Livewire::test(ViewStudentLectureGrades::class, [
            'record' => $this->student->getRouteKey(),
        ])
            ->assertOk()
            ->set('selectedPeriodId', $this->previousPeriod->getKey())
            ->assertSee('Pengumuman nilai periode ini ditutup')
            ->assertSee('Belum ada data nilai kuliah pada periode ini.');
    }
}
