<?php

namespace Tests\Feature\Academic;

use App\Enums\CourseType;
use App\Enums\SemesterType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudentKrsEdit;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudentKrsEdit;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentKrsEdits;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentAdmissionHistory;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentGraduation;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentAdmissionProfile;
use App\Models\Academic\StudentGraduation;
use App\Models\Academic\StudentSemesterStatus;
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
 * 1. Kurikulum Mahasiswa continuous Semester 1..8 rendering + Wajib/Pilihan & Total SKS
 * 2. Sunting KRS CRUD routes (200 OK), active-period grade lock vs parallel class switch,
 *    past-period grade edit auto-flagging is_krs_edited = true, and enrollment create/delete
 * 3. Riwayat Pendaftaran HTTP 200 + Livewire switching across all 4 tabs (Pelengkap, Domisili, Pesantren, Pekerjaan)
 * 4. Wisuda unscheduled red alert vs scheduled detail card + Edit modal
 */
class StudentFinalClustersSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private StudyProgram $studyProgram;

    private AcademicPeriod $pastPeriod;

    private AcademicPeriod $activePeriod;

    private Curriculum $curriculum;

    private RefLearningSystem $learningSystem;

    private Student $unscheduledStudent;

    private Student $graduatedStudent;

    private Course $courseOne;

    private Course $courseTwo;

    private LectureClass $activeClassA;

    private LectureClass $activeClassB;

    private LectureClass $activeClassCourseTwo;

    private LectureClass $pastClassA;

    private LectureClassEnrollment $activeEnrollment;

    private LectureClassEnrollment $pastEnrollment;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        Role::firstOrCreate(['name' => UserRole::SuperAdmin->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => UserRole::Student->value, 'guard_name' => 'web']);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin Final Clusters',
            'username' => 'superadmin_final_clusters',
            'email' => 'superadmin.final@demo.siakad.test',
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

        $this->pastPeriod = AcademicPeriod::query()->create([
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
            'total_credits_required' => 144,
            'mandatory_credits' => 120,
            'elective_credits' => 24,
            'is_active' => true,
        ]);

        $lecturer = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198803032015041001',
            'nidn' => '0703038801',
            'full_name' => 'Hendro Susanto',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $this->learningSystem = RefLearningSystem::query()->create([
            'code' => 'REG',
            'name' => 'Reguler',
        ]);

        // Unscheduled student (active, with admission profile, no StudentGraduation record)
        $userOne = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'username' => '202601901',
            'email' => '202601901@student.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $userOne->assignRole(UserRole::Student->value);

        $this->unscheduledStudent = Student::query()->withoutUnitScope()->create([
            'user_id' => $userOne->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'ref_study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $this->curriculum->getKey(),
            'entry_period_id' => $this->pastPeriod->getKey(),
            'entry_period_code' => '20252',
            'cohort_year' => 2025,
            'curriculum_year' => '2026',
            'advisor_lecturer_id' => $lecturer->getKey(),
            'academic_advisor_id' => $lecturer->getKey(),
            'nim' => '202601901',
            'full_name' => 'Ahmad Fauzi',
            'birth_place' => 'Bandung',
            'birth_date' => '2005-04-12',
            'email' => '202601901@student.siakad.test',
            'current_semester' => 2,
            'status' => StudentStatus::Active,
            'status_code' => StudentStatusCode::Active,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->unscheduledStudent->getKey(),
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'semester_number' => 2,
            'semester_package' => 2,
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'status_code' => StudentStatusCode::Active,
            'krs_status' => StudentSemesterStatus::KRS_APPROVED,
            'advisor_employee_id' => $lecturer->getKey(),
        ]);

        StudentAdmissionProfile::query()->create([
            'student_id' => $this->unscheduledStudent->getKey(),
            'applicant_code' => '202601901',
            'program_type' => 'IPA',
            'admission_period_label' => '2026 Ganjil',
            'registered_at' => '2026-06-15 09:30:00',
            'account_activated_at' => '2026-06-15 09:45:00',
            'is_account_active' => true,
            'is_finalized' => true,
            'is_online_registration' => true,
            'is_kip_recipient' => false,
            'recommender_name' => 'Tim Sosialisasi Kampus',
            'nik' => '3201010101050099',
            'kk_number' => '3201010101090099',
            'email' => '202601901@applicant.siakad.test',
            'telephone' => '022-7000099',
            'mobile_phone' => '081200000099',
            'nisn' => '0051000099',
            'npsn' => '20200099',
            'address' => 'Jl. Pendidikan Raya No. 99',
            'rt' => '001',
            'rw' => '002',
            'hamlet' => 'Dusun Krajan',
            'regency_city' => 'Kabupaten Bandung',
            'country' => 'IDN - Indonesia',
            'postal_code' => '40123',
            'has_pesantren_history' => true,
            'pesantren_name' => 'Pondok Pesantren Al-Hikmah',
            'pesantren_duration_years' => 3,
            'pesantren_address' => 'Jl. Pesantren No. 5',
            'occupation' => 'Tidak Bekerja',
            'workplace' => 'Belum Ada',
        ]);

        // Graduated student with scheduled StudentGraduation record
        $userTwo = User::factory()->create([
            'name' => 'Maya Puspita',
            'username' => '202201902',
            'email' => '202201902@student.siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $userTwo->assignRole(UserRole::Student->value);

        $this->graduatedStudent = Student::query()->withoutUnitScope()->create([
            'user_id' => $userTwo->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'ref_study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $this->curriculum->getKey(),
            'entry_period_id' => $this->pastPeriod->getKey(),
            'entry_period_code' => '20252',
            'cohort_year' => 2022,
            'curriculum_year' => '2026',
            'advisor_lecturer_id' => $lecturer->getKey(),
            'academic_advisor_id' => $lecturer->getKey(),
            'nim' => '202201902',
            'full_name' => 'Maya Puspita',
            'email' => '202201902@student.siakad.test',
            'current_semester' => 8,
            'status' => StudentStatus::Graduated,
            'status_code' => StudentStatusCode::Graduated,
        ]);

        StudentGraduation::query()->create([
            'student_id' => $this->graduatedStudent->getKey(),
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
            'gown_size' => 'M',
            'invitation_count' => 2,
            'attendance_status' => StudentGraduation::ATTENDANCE_CONFIRMED,
            'validation_status' => StudentGraduation::VALIDATION_VALID,
            'notes' => 'Berkas lengkap.',
        ]);

        // Seed StudyProgramCurriculum covering Semester 1 through Semester 8
        $spCurriculum = StudyProgramCurriculum::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
        ]);

        for ($sem = 1; $sem <= 8; $sem++) {
            $isMandatory = $sem <= 6;
            $course = Course::query()->withoutUnitScope()->create([
                'study_program_id' => $this->studyProgram->getKey(),
                'curriculum_year' => '2026',
                'code' => sprintf('TI%d01', $sem),
                'name' => sprintf('Mata Kuliah Semester %d', $sem),
                'theory_credits' => 3,
                'practice_credits' => 0,
                'total_credits' => 3,
                'credits' => 3.00,
                'course_type' => $isMandatory ? CourseType::Mandatory : CourseType::Elective,
                'default_semester' => $sem,
                'is_active' => true,
            ]);

            StudyProgramCurriculumCourse::query()->create([
                'study_program_curriculum_id' => $spCurriculum->getKey(),
                'course_id' => $course->getKey(),
                'semester' => $sem,
                'min_grade' => 'C',
                'is_mandatory' => $isMandatory,
                'is_active' => true,
            ]);

            if ($sem === 1) {
                $this->courseOne = $course;
            }
            if ($sem === 2) {
                $this->courseTwo = $course;
            }
        }

        // Parallel classes on active period (2026 Ganjil) + 1 class on past period (2025 Genap)
        $this->activeClassA = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->courseOne->getKey(),
            'lecture_system_id' => $this->learningSystem->getKey(),
            'name' => 'TI-1A',
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => false,
        ]);

        $this->activeClassB = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->courseOne->getKey(),
            'lecture_system_id' => $this->learningSystem->getKey(),
            'name' => 'TI-1B',
            'capacity' => 40,
            'enrolled_count' => 0,
            'is_grade_locked' => false,
        ]);

        $this->activeClassCourseTwo = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->activePeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->courseTwo->getKey(),
            'lecture_system_id' => $this->learningSystem->getKey(),
            'name' => 'TI-2A',
            'capacity' => 40,
            'enrolled_count' => 0,
            'is_grade_locked' => false,
        ]);

        $this->pastClassA = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->pastPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->courseOne->getKey(),
            'lecture_system_id' => $this->learningSystem->getKey(),
            'name' => 'TI-1A',
            'capacity' => 40,
            'enrolled_count' => 1,
            'is_grade_locked' => false,
        ]);

        $this->activeEnrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->activeClassA->getKey(),
            'student_id' => $this->unscheduledStudent->getKey(),
            'student_nim' => $this->unscheduledStudent->nim,
            'student_name' => $this->unscheduledStudent->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2025',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 70.00,
            'grade_letter' => 'B',
            'grade_point' => 3.00,
            'is_passed' => true,
            'is_krs_edited' => false,
        ]);

        $this->pastEnrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->pastClassA->getKey(),
            'student_id' => $this->unscheduledStudent->getKey(),
            'student_nim' => $this->unscheduledStudent->nim,
            'student_name' => $this->unscheduledStudent->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2025',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 65.00,
            'grade_letter' => 'C',
            'grade_point' => 2.00,
            'is_passed' => true,
            'is_krs_edited' => false,
        ]);

        $this->actingAs($this->superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_kurikulum_mahasiswa_renders_semesters_1_through_8_cleanly(): void
    {
        $url = StudentResource::getUrl('curriculum', [
            'record' => $this->unscheduledStudent,
        ], panel: 'academic');

        $response = $this->get($url)->assertOk();

        for ($sem = 1; $sem <= 8; $sem++) {
            $response->assertSee('Semester '.$sem);
            $response->assertSee(sprintf('TI%d01', $sem));
        }

        $response
            ->assertSee('Wajib')
            ->assertSee('Pilihan')
            ->assertSee('Total SKS');
    }

    public function test_sunting_krs_routes_return_200_and_enforce_active_vs_past_period_rules(): void
    {
        // All 4 Sunting KRS pages return HTTP 200
        $this->get(StudentResource::getUrl('krs-edits', ['record' => $this->unscheduledStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar KRS Mahasiswa')
            ->assertSee('TI101');

        $this->get(StudentResource::getUrl('create-krs-edit', ['record' => $this->unscheduledStudent], panel: 'academic'))
            ->assertOk()
            ->assertSee('Detail KRS Mahasiswa')
            ->assertSee('Nilai tidak bisa dimasukkan pada periode aktif atau setelah periode aktif.');

        $this->get(StudentResource::getUrl('view-krs-edit', [
            'record' => $this->unscheduledStudent,
            'enrollment' => $this->activeEnrollment->getKey(),
        ], panel: 'academic'))
            ->assertOk()
            ->assertSee('Detail KRS Mahasiswa')
            ->assertSee('TI-1A');

        $this->get(StudentResource::getUrl('edit-krs-edit', [
            'record' => $this->unscheduledStudent,
            'enrollment' => $this->activeEnrollment->getKey(),
        ], panel: 'academic'))
            ->assertOk()
            ->assertSee('Nilai tidak bisa diubah pada periode aktif atau setelah periode aktif.');

        // 1. Active period (2026 Ganjil): allows switching Nama Kelas to TI-1B while locking grade mutation
        Livewire::test(EditStudentKrsEdit::class, [
            'record' => $this->unscheduledStudent->getRouteKey(),
            'enrollment' => $this->activeEnrollment->getKey(),
        ])
            ->assertOk()
            ->assertSee('Nilai tidak bisa diubah pada periode aktif atau setelah periode aktif.')
            ->set('data.lecture_class_id', $this->activeClassB->getKey())
            ->set('data.final_score', '99.00')
            ->call('save')
            ->assertNotified();

        $this->activeEnrollment->refresh();
        $this->activeClassA->refresh();
        $this->activeClassB->refresh();

        $this->assertSame($this->activeClassB->getKey(), (int) $this->activeEnrollment->lecture_class_id);
        $this->assertSame('70.00', number_format((float) $this->activeEnrollment->final_score, 2, '.', ''));
        $this->assertFalse((bool) $this->activeEnrollment->is_krs_edited);
        $this->assertSame(0, (int) $this->activeClassA->enrolled_count);
        $this->assertSame(1, (int) $this->activeClassB->enrolled_count);

        // 2. Past period (2025 Genap < 2026 Ganjil): unlocks direct grade & lock override editing + sets is_krs_edited = true
        Livewire::test(EditStudentKrsEdit::class, [
            'record' => $this->unscheduledStudent->getRouteKey(),
            'enrollment' => $this->pastEnrollment->getKey(),
        ])
            ->assertOk()
            ->assertDontSee('Nilai tidak bisa diubah pada periode aktif atau setelah periode aktif.')
            ->set('data.final_score', '92.00')
            ->set('data.grade_letter', 'A')
            ->set('data.is_passed', true)
            ->set('data.is_valid_locked', true)
            ->call('save')
            ->assertNotified();

        $this->pastEnrollment->refresh();

        $this->assertSame('92.00', number_format((float) $this->pastEnrollment->final_score, 2, '.', ''));
        $this->assertSame('A', (string) $this->pastEnrollment->grade_letter);
        $this->assertTrue((bool) $this->pastEnrollment->is_krs_edited);
        $this->assertTrue((bool) $this->pastEnrollment->is_grade_locked_override);
        $this->assertTrue($this->pastEnrollment->effective_grade_locked);

        // 3. Create enrollment via CreateStudentKrsEdit & delete cleanly via ManageStudentKrsEdits
        Livewire::test(CreateStudentKrsEdit::class, [
            'record' => $this->unscheduledStudent->getRouteKey(),
        ])
            ->assertOk()
            ->set('data.ref_academic_period_id', $this->activePeriod->getKey())
            ->set('data.curriculum_year', '2026')
            ->set('data.course_id', $this->courseTwo->getKey())
            ->set('data.lecture_class_id', $this->activeClassCourseTwo->getKey())
            ->call('save')
            ->assertNotified();

        $createdEnrollment = LectureClassEnrollment::query()
            ->where('lecture_class_id', $this->activeClassCourseTwo->getKey())
            ->where('student_id', $this->unscheduledStudent->getKey())
            ->first();

        $this->assertInstanceOf(LectureClassEnrollment::class, $createdEnrollment);
        $this->assertSame(1, (int) $this->activeClassCourseTwo->fresh()->enrolled_count);

        Livewire::test(ManageStudentKrsEdits::class, [
            'record' => $this->unscheduledStudent->getRouteKey(),
        ])
            ->assertOk()
            ->callAction('deleteEnrollment', arguments: ['enrollmentId' => $createdEnrollment->getKey()])
            ->assertNotified();

        $this->assertDatabaseMissing('lecture_class_enrollments', ['id' => $createdEnrollment->getKey()]);
        $this->assertSame(0, (int) $this->activeClassCourseTwo->fresh()->enrolled_count);
    }

    public function test_riwayat_pendaftaran_renders_and_switches_across_all_4_tabs(): void
    {
        $url = StudentResource::getUrl('admission-history', [
            'record' => $this->unscheduledStudent,
        ], panel: 'academic');

        $this->get($url)
            ->assertOk()
            ->assertSee('Data Pendaftar')
            ->assertSee('Detail Pendaftar')
            ->assertSee('Tim Sosialisasi Kampus')
            ->assertSee('3201010101050099');

        Livewire::test(ViewStudentAdmissionHistory::class, [
            'record' => $this->unscheduledStudent->getRouteKey(),
        ])
            ->assertOk()
            ->assertSee('3201010101050099')
            ->assertSee('20200099')
            ->call('setActiveTab', 'domisili')
            ->assertSee('Jl. Pendidikan Raya No. 99')
            ->assertSee('Kabupaten Bandung')
            ->call('setActiveTab', 'pesantren')
            ->assertSee('Pondok Pesantren Al-Hikmah')
            ->call('setActiveTab', 'pekerjaan')
            ->assertSee('Tidak Bekerja')
            ->assertSee('Belum Ada');
    }

    public function test_wisuda_renders_unscheduled_alert_and_scheduled_detail_with_edit_modal(): void
    {
        // Unscheduled student displays red alert and hides Edit button
        $unscheduledUrl = StudentResource::getUrl('graduation', [
            'record' => $this->unscheduledStudent,
        ], panel: 'academic');

        $this->get($unscheduledUrl)
            ->assertOk()
            ->assertSee('Data Peserta Wisuda')
            ->assertSee('Wisuda 202601901 - Ahmad Fauzi Belum Terjadwalkan');

        Livewire::test(ViewStudentGraduation::class, [
            'record' => $this->unscheduledStudent->getRouteKey(),
        ])
            ->assertOk()
            ->assertSee('Wisuda 202601901 - Ahmad Fauzi Belum Terjadwalkan')
            ->assertActionHidden('editGraduation');

        // Scheduled student displays full 2-column detail card and working Edit modal
        $scheduledUrl = StudentResource::getUrl('graduation', [
            'record' => $this->graduatedStudent,
        ], panel: 'academic');

        $this->get($scheduledUrl)
            ->assertOk()
            ->assertSee('Detail Peserta Wisuda')
            ->assertSee('Wisuda Periode I Tahun 2026')
            ->assertSee('Auditorium Utama Kampus')
            ->assertSee('SK/YUD/2026/001')
            ->assertSee('Dengan Pujian');

        Livewire::test(ViewStudentGraduation::class, [
            'record' => $this->graduatedStudent->getRouteKey(),
        ])
            ->assertOk()
            ->assertActionVisible('editGraduation')
            ->callAction('editGraduation', data: [
                'gown_size' => 'XL',
                'invitation_count' => 3,
                'attendance_status' => StudentGraduation::ATTENDANCE_PENDING,
                'validation_status' => StudentGraduation::VALIDATION_VALID,
                'notes' => 'Tambahan 1 undangan keluarga.',
            ])
            ->assertNotified()
            ->assertSee('XL')
            ->assertSee('Belum Konfirmasi')
            ->assertSee('Tambahan 1 undangan keluarga.');

        $graduation = StudentGraduation::query()
            ->where('student_id', $this->graduatedStudent->getKey())
            ->firstOrFail();

        $this->assertSame('XL', $graduation->gown_size);
        $this->assertSame(3, (int) $graduation->invitation_count);
        $this->assertSame(StudentGraduation::ATTENDANCE_PENDING, $graduation->attendance_status);
    }
}
