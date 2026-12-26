<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\SemesterType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentFinanceHistory;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentStudyLeaves;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentRepeatedCourses;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentPayment;
use App\Models\Academic\StudentPaymentItem;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudentStudyLeave;
use App\Models\Academic\StudentVirtualAccount;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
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
 * Targeted single-file smoke test covering:
 * 1. CourseType enum conversion regression fix on Finalisasi MK
 * 2. HTTP 200 on all 6 new StudentResource sub-navigation pages
 * 3. Generate Virtual Account (QRIS channel locking) + printable Kwitansi Pembayaran
 * 4. Berhenti Studi ineligible banner (sem 1) & eligible create/approve workflow (sem 2+)
 * 5. Hitung Ulang MK Mengulang recalculation
 */
class StudentRemainingClustersSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private StudyProgram $studyProgram;

    private AcademicPeriod $previousPeriod;

    private AcademicPeriod $activePeriod;

    private Curriculum $curriculum;

    private Employee $lecturer;

    private RefLearningSystem $learningSystem;

    private Student $semesterOneStudent;

    private Student $semesterTwoStudent;

    private Course $mandatoryCourse;

    private Course $electiveUnmappedCourse;

    private StudentBill $unpaidBill;

    private StudentPayment $samplePayment;

    private LectureClassEnrollment $firstAttemptEnrollment;

    private LectureClassEnrollment $secondAttemptEnrollment;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        Role::firstOrCreate(['name' => UserRole::SuperAdmin->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => UserRole::Student->value, 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin Student Clusters',
            'username' => 'superadmin_student_clusters',
            'email' => 'superadmin.clusters@demo.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole(UserRole::SuperAdmin->value);

        $faculty = Faculty::query()->create([
            'code' => 'FTI',
            'name' => 'Fakultas Teknologi Informasi',
            'short_name' => 'FTI',
            'is_active' => true,
        ]);

        $this->studyProgram = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => '55201',
            'name' => 'Teknik Informatika',
            'degree_level' => 'S1',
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

        $this->curriculum = Curriculum::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'academic_period_id' => $this->activePeriod->getKey(),
            'code' => 'CUR-TI-2026',
            'name' => 'Kurikulum 2026 Teknik Informatika',
            'total_credits_required' => 145,
            'mandatory_credits' => 121,
            'elective_credits' => 24,
            'is_active' => true,
        ]);

        $this->lecturer = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198702022014041001',
            'nidn' => '0702028701',
            'full_name' => 'Bambang Wijaya',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $this->learningSystem = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
        ]);

        // Semester 1 student (ineligible for Berhenti Studi)
        $userOne = User::factory()->create([
            'name' => 'Raka Pratama',
            'username' => '202601801',
            'email' => '202601801@student.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $userOne->assignRole(UserRole::Student->value);

        $this->semesterOneStudent = Student::query()->withoutUnitScope()->create([
            'user_id' => $userOne->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'ref_study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $this->curriculum->getKey(),
            'entry_period_id' => $this->activePeriod->getKey(),
            'entry_period_code' => '20261',
            'cohort_year' => 2026,
            'curriculum_year' => '2026',
            'advisor_lecturer_id' => $this->lecturer->getKey(),
            'academic_advisor_id' => $this->lecturer->getKey(),
            'nim' => '202601801',
            'full_name' => 'Raka Pratama',
            'email' => '202601801@student.siakad.test',
            'current_semester' => 1,
            'status' => StudentStatus::Active,
            'status_code' => StudentStatusCode::Active,
            'transfer_status' => 'Peserta Didik Baru',
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->semesterOneStudent->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 1,
            'semester_package' => 1,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'advisor_employee_id' => $this->lecturer->getKey(),
        ]);

        // Semester 2 student (eligible for Berhenti Studi)
        $userTwo = User::factory()->create([
            'name' => 'Citra Lestari',
            'username' => '202501802',
            'email' => '202501802@student.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $userTwo->assignRole(UserRole::Student->value);

        $this->semesterTwoStudent = Student::query()->withoutUnitScope()->create([
            'user_id' => $userTwo->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'ref_study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $this->curriculum->getKey(),
            'entry_period_id' => $this->previousPeriod->getKey(),
            'entry_period_code' => '20252',
            'cohort_year' => 2025,
            'curriculum_year' => '2026',
            'advisor_lecturer_id' => $this->lecturer->getKey(),
            'academic_advisor_id' => $this->lecturer->getKey(),
            'nim' => '202501802',
            'full_name' => 'Citra Lestari',
            'email' => '202501802@student.siakad.test',
            'current_semester' => 2,
            'status' => StudentStatus::Active,
            'status_code' => StudentStatusCode::Active,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->semesterTwoStudent->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 2,
            'semester_package' => 2,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'advisor_employee_id' => $this->lecturer->getKey(),
        ]);

        // Courses with explicit CourseType BackedEnum values (electiveUnmappedCourse intentionally
        // excluded from study_program_curriculum_courses to exercise line 700 CourseType fallback!)
        $this->mandatoryCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'IF101',
            'name' => 'Algoritma dan Pemrograman',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'course_type' => CourseType::Mandatory,
            'default_semester' => 1,
            'is_active' => true,
        ]);

        $this->electiveUnmappedCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'IF901',
            'name' => 'Topik Khusus Sistem Cerdas',
            'theory_credits' => 2,
            'practice_credits' => 0,
            'total_credits' => 2,
            'credits' => 2.00,
            'course_type' => CourseType::Elective,
            'default_semester' => 2,
            'is_active' => true,
        ]);

        $spCurriculum = StudyProgramCurriculum::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
        ]);

        StudyProgramCurriculumCourse::query()->create([
            'study_program_curriculum_id' => $spCurriculum->getKey(),
            'course_id' => $this->mandatoryCourse->getKey(),
            'semester' => 1,
            'min_grade' => 'C',
            'is_mandatory' => true,
            'is_active' => true,
        ]);

        // Two classes for mandatoryCourse across 2 periods (testing repeated course + questionnaires)
        $prevClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->previousPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->mandatoryCourse->getKey(),
            'lecture_system_id' => $this->learningSystem->getKey(),
            'name' => 'TI-1A',
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => true,
        ]);

        $activeClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->mandatoryCourse->getKey(),
            'lecture_system_id' => $this->learningSystem->getKey(),
            'name' => 'TI-1A',
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => true,
        ]);

        $electiveClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->electiveUnmappedCourse->getKey(),
            'lecture_system_id' => $this->learningSystem->getKey(),
            'name' => 'TI-EL1',
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => false,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $activeClass->getKey(),
            'employee_id' => $this->lecturer->getKey(),
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        // Enroll semesterOneStudent in both attempts of mandatoryCourse + unmapped electiveCourse
        $this->firstAttemptEnrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $prevClass->getKey(),
            'student_id' => $this->semesterOneStudent->getKey(),
            'student_nim' => $this->semesterOneStudent->nim,
            'student_name' => $this->semesterOneStudent->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 52.00,
            'grade_letter' => 'D',
            'grade_point' => 1.00,
            'is_passed' => false,
            'is_used_in_transcript' => true,
            'is_in_transcript' => false,
            'is_retake' => false,
        ]);

        $this->secondAttemptEnrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $activeClass->getKey(),
            'student_id' => $this->semesterOneStudent->getKey(),
            'student_nim' => $this->semesterOneStudent->nim,
            'student_name' => $this->semesterOneStudent->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 86.00,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
            'is_used_in_transcript' => true,
            'is_in_transcript' => true,
            'is_retake' => false,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $electiveClass->getKey(),
            'student_id' => $this->semesterOneStudent->getKey(),
            'student_nim' => $this->semesterOneStudent->nim,
            'student_name' => $this->semesterOneStudent->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'is_used_in_transcript' => true,
            'is_in_transcript' => false,
        ]);

        // Seed 1 unpaid bill + 1 paid bill & payment with receipt item for semesterOneStudent
        $this->unpaidBill = StudentBill::query()->create([
            'student_id' => $this->semesterOneStudent->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'bill_code' => 'INV/20261/0000092',
            'bill_month' => '2026-09',
            'bill_type_code' => 'UK',
            'bill_type_name' => 'Uang Kuliah',
            'bill_group' => 'Kuliah',
            'installment_number' => 1,
            'due_date' => '2026-10-31',
            'amount' => 2000000.00,
            'is_paid' => false,
        ]);

        $paidBill = StudentBill::query()->create([
            'student_id' => $this->semesterOneStudent->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'bill_code' => 'INV/20261/0000041',
            'bill_month' => '2026-08',
            'bill_type_code' => 'AM',
            'bill_type_name' => 'Almamater',
            'bill_group' => 'Registrasi',
            'installment_number' => 1,
            'amount' => 250000.00,
            'paid_amount' => 250000.00,
            'is_paid' => true,
        ]);

        $this->samplePayment = StudentPayment::query()->create([
            'student_id' => $this->semesterOneStudent->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'payment_code' => 'PAY/20261/0000146',
            'paid_at' => now(),
            'payment_method' => 'Midtrans',
            'payment_channel' => 'QRIS',
            'is_online' => true,
            'admin_fee' => 1500.00,
            'amount' => 250000.00,
            'operator_name' => 'Sistem Pembayaran Online',
        ]);

        StudentPaymentItem::query()->create([
            'student_payment_id' => $this->samplePayment->getKey(),
            'student_bill_id' => $paidBill->getKey(),
            'bill_code' => $paidBill->bill_code,
            'bill_type_label' => 'AM - Almamater',
            'installment_number' => 1,
            'bill_month' => '2026-08',
            'amount' => 250000.00,
            'fine_amount' => 0.00,
            'discount_amount' => 0.00,
            'paid_amount' => 250000.00,
        ]);

        $this->actingAs($this->superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_finalisasi_mk_handles_course_type_enum_without_string_conversion_error(): void
    {
        $url = StudentResource::getUrl('finalization', [
            'record' => $this->semesterOneStudent,
        ], panel: 'academic');

        $this->get($url)
            ->assertOk()
            ->assertSee('Finalisasi Mata Kuliah')
            ->assertSee('IF101')
            ->assertSee('IF901')
            ->assertSee('Topik Khusus Sistem Cerdas');
    }

    public function test_all_six_new_student_sub_navigation_pages_return_200(): void
    {
        $this->get(StudentResource::getUrl('questionnaires', ['record' => $this->semesterOneStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Kuesioner Perkuliahan')
            ->assertSee('Pengisian kuesioner periode ini ditutup, silakan hubungi Administrator')
            ->assertSee('Kuesioner Dosen')
            ->assertSee('IF101');

        $this->get(StudentResource::getUrl('finance-history', ['record' => $this->semesterOneStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Riwayat Keuangan Mahasiswa')
            ->assertSee('Tagihan Belum Lunas')
            ->assertSee('INV/20261/0000092');

        $this->get(StudentResource::getUrl('study-leaves', ['record' => $this->semesterOneStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Riwayat Berhenti Studi Mahasiswa')
            ->assertSee('Status Semester');

        $this->get(StudentResource::getUrl('repeated-courses', ['record' => $this->semesterOneStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Mata Kuliah Mengulang Mahasiswa')
            ->assertSee('IF101');

        $this->get(StudentResource::getUrl('grade-conversions', ['record' => $this->semesterOneStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Konversi Nilai')
            ->assertSee('Mahasiswa Pindahan')
            ->assertSee('Mahasiswa ini tidak memiliki nilai konversi');

        $this->get(StudentResource::getUrl('curriculum', ['record' => $this->semesterOneStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Kurikulum Mahasiswa')
            ->assertSee('Ringkasan SKS Kuliah Sesuai Kurikulum Prodi Mahasiswa 2026')
            ->assertSee('Riwayat Nilai Mahasiswa')
            ->assertSee('IF101');
    }

    public function test_finance_history_generates_qris_virtual_account_and_renders_receipt(): void
    {
        Livewire::test(ManageStudentFinanceHistory::class, [
            'record' => $this->semesterOneStudent->getRouteKey(),
        ])
            ->assertOk()
            ->callAction('generateVirtualAccount', data: [
                'bill_ids' => [(string) $this->unpaidBill->getKey()],
                'channel_code' => 'qris',
            ])
            ->assertNotified();

        /** @var StudentVirtualAccount|null $va */
        $va = StudentVirtualAccount::query()
            ->where('student_id', $this->semesterOneStudent->getKey())
            ->where('payment_channel_code', 'qris')
            ->first();

        $this->assertInstanceOf(StudentVirtualAccount::class, $va);
        $this->assertSame(['qris'], $va->midtrans_enabled_payments);
        $this->assertSame('QRIS', $va->payment_channel_label);
        $this->assertSame('2001500.00', number_format((float) $va->total_amount, 2, '.', ''));

        // Printable Kwitansi Pembayaran returns 200 with zero RouteNotFoundException
        $receiptUrl = route('academic.student-payments.receipt', [
            'payment' => $this->samplePayment->getKey(),
        ]);

        $this->get($receiptUrl)
            ->assertOk()
            ->assertSee('KWITANSI PEMBAYARAN')
            ->assertSee('PAY/20261/0000146')
            ->assertSee('AM - Almamater')
            ->assertSee('Raka Pratama')
            ->assertSee($receiptUrl.'?format=pdf');

        $pdf = $this->get($receiptUrl.'?format=pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('no-store', $pdf->headers->get('Cache-Control'));
        $this->assertStringContainsString('kwitansi-PAY202610000146.pdf', $pdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringEndsWith('%%EOF', trim($pdf->getContent()));

        if ($binary = (new \Symfony\Component\Process\ExecutableFinder)->find('pdftotext')) {
            $extract = new \Symfony\Component\Process\Process([$binary, '-', '-']);
            $extract->setInput($pdf->getContent())->mustRun();
            $this->assertStringContainsString('PAY/20261/0000146', $extract->getOutput());
            $this->assertStringContainsString('Raka Pratama', $extract->getOutput());
        }

        $this->actingAs($this->semesterTwoStudent->user)
            ->get($receiptUrl.'?format=pdf')->assertForbidden();
    }

    public function test_study_leaves_shows_ineligible_banner_for_sem1_and_allows_create_approve_for_sem2(): void
    {
        // Semester 1 student sees red ineligible banner and cannot access createStudyLeave
        Livewire::test(ManageStudentStudyLeaves::class, [
            'record' => $this->semesterOneStudent->getRouteKey(),
        ])
            ->assertOk()
            ->assertSee('Tidak dapat mengajukan berhenti studi karena tidak ada status studi yang dapat diajukan')
            ->assertActionHidden('createStudyLeave');

        // Semester 2+ student can submit and approve Cuti, syncing student_semester_statuses
        $component = Livewire::test(ManageStudentStudyLeaves::class, [
            'record' => $this->semesterTwoStudent->getRouteKey(),
        ])
            ->assertOk()
            ->assertDontSee('Tidak dapat mengajukan berhenti studi karena tidak ada status studi yang dapat diajukan')
            ->assertActionVisible('createStudyLeave')
            ->callAction('createStudyLeave', data: [
                'ref_academic_period_id' => $this->activePeriod->getKey(),
                'requested_status' => StudentStudyLeave::REQUESTED_LEAVE,
                'reason' => 'Keperluan keluarga selama satu semester.',
            ])
            ->assertNotified();

        /** @var StudentStudyLeave|null $leave */
        $leave = StudentStudyLeave::query()
            ->where('student_id', $this->semesterTwoStudent->getKey())
            ->first();

        $this->assertInstanceOf(StudentStudyLeave::class, $leave);
        $this->assertSame(StudentStudyLeave::APPROVAL_PENDING, $leave->approval_status);

        $component
            ->call('approveLeave', $leave->getKey())
            ->assertNotified();

        $leave->refresh();
        $this->assertSame(StudentStudyLeave::APPROVAL_APPROVED, $leave->approval_status);

        $akm = StudentSemesterStatus::query()
            ->where('student_id', $this->semesterTwoStudent->getKey())
            ->where('ref_academic_period_id', $this->activePeriod->getKey())
            ->first();

        $this->assertInstanceOf(StudentSemesterStatus::class, $akm);
        $this->assertSame(StudentSemesterStatus::STATUS_LEAVE, $akm->status);
    }

    public function test_repeated_courses_recalculation_marks_retake_enrollment(): void
    {
        Livewire::test(ViewStudentRepeatedCourses::class, [
            'record' => $this->semesterOneStudent->getRouteKey(),
        ])
            ->assertOk()
            ->callAction('recalculateRepeatedCourses')
            ->assertNotified()
            ->assertSee('IF101')
            ->assertSee('Algoritma dan Pemrograman');

        $this->firstAttemptEnrollment->refresh();
        $this->secondAttemptEnrollment->refresh();

        $this->assertFalse((bool) $this->firstAttemptEnrollment->is_retake);
        $this->assertTrue((bool) $this->secondAttemptEnrollment->is_retake);
    }
}
