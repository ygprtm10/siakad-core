<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\ListShortSemesterCourses;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\ViewShortSemesterCourse;
use App\Filament\Academic\Resources\ShortSemesterParticipants\Pages\ListShortSemesterParticipants;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\ShortSemesterCourse;
use App\Models\Academic\ShortSemesterParticipant;
use App\Models\Academic\ShortSemesterPeriod;
use App\Models\Academic\ShortSemesterRegistration;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\User;
use App\Services\Academic\ShortSemesterCourseService;
use App\Services\Academic\ShortSemesterParticipantService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\GraduationParticipantsAndShortSemesterSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\ShortSemesterPeriodsSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudyProgramCurriculumSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY the Perkuliahan > Semester Pendek closure deliverables:
 * 1. Toolbar BulkActions on Buka Mata Kuliah dan Kelas (list-mkpendek):
 *    Selenggarakan MK, Buat Kelas, and Batalkan Penyelenggaraan (blocking courses with active classes).
 * 2. Generate Peserta Kelas Semester Pendek (list-pesertapendek):
 *    HTTP 200 + 5 KPI cards, active-period guard, top filters, Setujui KRS,
 *    Generate Peserta Kelas dan Status Semester, and read-only Detail modal.
 */
class ShortSemesterClosureSmokeTest extends TestCase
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
            CourseCatalogSeeder::class,
            StudyProgramCurriculumSeeder::class,
            StudentSeeder::class,
            GraduationParticipantsAndShortSemesterSeeder::class,
            ShortSemesterPeriodsSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test SP Closure Admin',
                'username' => 'test_sp_closure_admin',
                'email' => 'test_sp_closure_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_list_mkpendek_toolbar_bulk_actions_hold_create_class_and_cancel(): void
    {
        $period = ShortSemesterPeriod::query()->where('code', '20223')->firstOrFail();
        $period->update(['is_active' => true, 'min_applicants' => 5]);

        $courses = Course::query()->withoutUnitScope()->orderBy('id')->limit(2)->get();
        $this->assertCount(2, $courses);

        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $lecturer = Employee::query()->withoutUnitScope()->where('is_active', true)->orderBy('id')->first();
        $lectureSystem = RefLearningSystem::query()->orderBy('id')->first();

        $courseService = app(ShortSemesterCourseService::class);
        $resultA = $courseService->addRegistrants(
            (int) $period->getKey(),
            (string) $courses[0]->curriculum_year,
            (int) $courses[0]->getKey(),
            [(int) $student->getKey()],
            (int) $this->admin->getKey(),
        );
        $resultB = $courseService->addRegistrants(
            (int) $period->getKey(),
            (string) $courses[1]->curriculum_year,
            (int) $courses[1]->getKey(),
            [(int) $student->getKey()],
            (int) $this->admin->getKey(),
        );

        $offeringA = $resultA['offering'];
        $offeringB = $resultB['offering'];

        // Confirm participant summary was auto-synced when adding registrants
        $this->assertDatabaseHas('short_semester_participants', [
            'short_semester_period_id' => $period->getKey(),
            'student_id' => $student->getKey(),
        ]);

        // 1. Selenggarakan MK on offeringA via toolbar BulkAction
        Livewire::test(ListShortSemesterCourses::class)
            ->callTableBulkAction('holdCourses', [$offeringA])
            ->assertHasNoTableBulkActionErrors();

        $offeringA->refresh();
        $this->assertSame(ShortSemesterCourse::STATUS_HELD, $offeringA->status);

        // 2. Buat Kelas on offeringA via toolbar BulkAction
        Livewire::test(ListShortSemesterCourses::class)
            ->callTableBulkAction('createClasses', [$offeringA], [
                'class_name_prefix' => 'SP-A',
                'capacity' => 30,
                'lecture_system_id' => $lectureSystem?->getKey(),
                'lecturer_id' => $lecturer?->getKey(),
            ])
            ->assertHasNoTableBulkActionErrors();

        $offeringA->refresh();
        $this->assertSame(1, (int) $offeringA->classes_count);
        $this->assertSame(ShortSemesterCourse::STATUS_CLASS_OPENED, $offeringA->status);

        $academicPeriod = AcademicPeriod::query()->where('code', $period->code)->first();
        $this->assertInstanceOf(AcademicPeriod::class, $academicPeriod);

        $createdClass = $offeringA->lectureClasses()->first();
        $this->assertInstanceOf(LectureClass::class, $createdClass);
        $this->assertSame((int) $academicPeriod->getKey(), (int) $createdClass->ref_academic_period_id);
        $this->assertSame('SP-A', $createdClass->name);
        $this->assertSame(30, (int) $createdClass->capacity);

        if ($lecturer instanceof Employee) {
            $this->assertTrue(
                LectureClassLecturer::query()
                    ->where('lecture_class_id', $createdClass->getKey())
                    ->where('employee_id', $lecturer->getKey())
                    ->exists(),
            );
        }

        // Verify ViewShortSemesterCourse Daftar Kelas Semester Pendek tab displays the created SP class
        Livewire::test(ViewShortSemesterCourse::class, ['record' => $offeringA->getKey()])
            ->call('setActiveTab', 'classes')
            ->assertSee('SP-A');

        // 3. Batalkan Penyelenggaraan: offeringA (has opened class) must be blocked; offeringB (0 classes) cancelled
        Livewire::test(ListShortSemesterCourses::class)
            ->callTableBulkAction('cancelCourses', [$offeringA, $offeringB])
            ->assertHasNoTableBulkActionErrors();

        $offeringA->refresh();
        $offeringB->refresh();
        $this->assertSame(ShortSemesterCourse::STATUS_CLASS_OPENED, $offeringA->status);
        $this->assertSame(ShortSemesterCourse::STATUS_CANCELLED, $offeringB->status);
    }

    public function test_generate_peserta_kelas_kpi_cards_active_guard_approve_krs_generate_and_detail_modal(): void
    {
        $period = ShortSemesterPeriod::query()->where('code', '20223')->firstOrFail();
        $this->assertFalse($period->is_active);

        // 1. Initial GET /academic/list-pesertapendek returns HTTP 200 with 5 KPI cards & empty state
        $this->get('/academic/list-pesertapendek')
            ->assertOk()
            ->assertSee('Generate Peserta Kelas dan Status Semester Pendek')
            ->assertSee('Total Peserta Terdaftar')
            ->assertSee('Belum Mengisi KRS')
            ->assertSee('KRS Sudah Diajukan')
            ->assertSee('Memerlukan Tindak Lanjut')
            ->assertSee('Perlu Validasi KRS')
            ->assertSee('Mahasiswa Aktif')
            ->assertSee('Data kosong');

        $inactiveComponent = Livewire::test(ListShortSemesterParticipants::class);
        $this->assertFalse($inactiveComponent->instance()->isSelectedPeriodActive());

        // 2. Server-side active-period guard blocks generation while period is inactive
        $course = Course::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $students = Student::query()->withoutUnitScope()->orderBy('id')->limit(2)->get();
        $this->assertCount(2, $students);

        $courseService = app(ShortSemesterCourseService::class);
        $participantService = app(ShortSemesterParticipantService::class);

        $offeringData = $courseService->addRegistrants(
            (int) $period->getKey(),
            (string) $course->curriculum_year,
            (int) $course->getKey(),
            [(int) $students[0]->getKey(), (int) $students[1]->getKey()],
            (int) $this->admin->getKey(),
        );
        $offering = $offeringData['offering'];

        $participantA = ShortSemesterParticipant::query()
            ->where('short_semester_period_id', $period->getKey())
            ->where('student_id', $students[0]->getKey())
            ->firstOrFail();
        $participantB = ShortSemesterParticipant::query()
            ->where('short_semester_period_id', $period->getKey())
            ->where('student_id', $students[1]->getKey())
            ->firstOrFail();

        $guardBlocked = false;
        try {
            $participantService->generateClassParticipantsAndSemesterStatus($period, collect([$participantA]));
        } catch (ValidationException) {
            $guardBlocked = true;
        }
        $this->assertTrue($guardBlocked, 'Inactive short semester period must block class participant generation.');

        // 3. Activate period, hold offering, create SP LectureClass
        $period->update(['is_active' => true]);
        $courseService->holdCourses(collect([$offering]));
        $courseService->createClassesForCourses(collect([$offering]), [
            'class_name_prefix' => 'SP-A',
            'capacity' => 30,
        ]);

        // Set student A eligible for KRS approval (paid + needs_validation), student B ineligible (unpaid + submitted)
        $participantA->update([
            'payment_status' => ShortSemesterParticipant::PAYMENT_PAID,
            'krs_status' => ShortSemesterParticipant::KRS_NEEDS_VALIDATION,
            'submitted_krs_credits' => (int) $participantA->offered_credits,
        ]);
        $participantB->update([
            'payment_status' => ShortSemesterParticipant::PAYMENT_UNPAID,
            'krs_status' => ShortSemesterParticipant::KRS_SUBMITTED,
            'submitted_krs_credits' => (int) $participantB->offered_credits,
        ]);

        // Verify KPI cards reflect current states & filter works
        $kpiBefore = $participantService->buildKpiStats(['short_semester_period_id' => $period->getKey()]);
        $this->assertSame(2, $kpiBefore['total_registered']);
        $this->assertSame(1, $kpiBefore['krs_submitted_followup']);
        $this->assertSame(1, $kpiBefore['needs_krs_validation']);
        $this->assertSame(0, $kpiBefore['active_students']);

        Livewire::test(ListShortSemesterParticipants::class)
            ->filterTable('payment_status', ShortSemesterParticipant::PAYMENT_PAID)
            ->assertCanSeeTableRecords([$participantA])
            ->assertCanNotSeeTableRecords([$participantB]);

        // 4. Approve KRS via toolbar BulkAction -> student A approved, unpaid student B skipped
        Livewire::test(ListShortSemesterParticipants::class)
            ->callTableBulkAction('approveKrs', [$participantA, $participantB])
            ->assertHasNoTableBulkActionErrors();

        $participantA->refresh();
        $participantB->refresh();
        $this->assertSame(ShortSemesterParticipant::KRS_APPROVED, $participantA->krs_status);
        $this->assertNotNull($participantA->krs_approved_at);
        $this->assertSame((int) $this->admin->getKey(), (int) $participantA->krs_approved_by);
        $this->assertSame(ShortSemesterParticipant::KRS_SUBMITTED, $participantB->krs_status);

        // 5. Generate Peserta Kelas dan Status Semester via toolbar BulkAction on active period
        $activeComponent = Livewire::test(ListShortSemesterParticipants::class);
        $this->assertTrue($activeComponent->instance()->isSelectedPeriodActive());

        $activeComponent
            ->callTableBulkAction('generateParticipantsAndStatus', [$participantA])
            ->assertHasNoTableBulkActionErrors();

        $participantA->refresh();
        $offering->refresh();

        $this->assertSame(ShortSemesterParticipant::SEMESTER_ACTIVE, $participantA->semester_status);
        $this->assertNotNull($participantA->generated_at);
        $this->assertSame(1, (int) $offering->participant_count);

        $academicPeriod = AcademicPeriod::query()->where('code', $period->code)->firstOrFail();

        $this->assertDatabaseHas('student_semester_statuses', [
            'student_id' => $students[0]->getKey(),
            'ref_academic_period_id' => $academicPeriod->getKey(),
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'is_krs_approved' => true,
        ]);

        $spClass = $offering->lectureClasses()->firstOrFail();

        $this->assertDatabaseHas('lecture_class_enrollments', [
            'lecture_class_id' => $spClass->getKey(),
            'student_id' => $students[0]->getKey(),
            'student_nim' => (string) $students[0]->nim,
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
        ]);

        $this->assertDatabaseHas('short_semester_registrations', [
            'short_semester_course_id' => $offering->getKey(),
            'student_id' => $students[0]->getKey(),
            'lecture_class_id' => $spClass->getKey(),
            'status' => ShortSemesterRegistration::STATUS_PARTICIPANT,
        ]);

        // Verify KPI Mahasiswa Aktif incremented to 1
        $kpiAfter = $participantService->buildKpiStats(['short_semester_period_id' => $period->getKey()]);
        $this->assertSame(1, $kpiAfter['active_students']);

        // 6. Verify read-only Detail modal opens cleanly and displays course, class, and AKM summary
        $detailComponent = Livewire::test(ListShortSemesterParticipants::class)
            ->mountAction(TestAction::make('detail')->table($participantA))
            ->assertActionMounted(TestAction::make('detail')->table($participantA));

        $mountedAction = $detailComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedAction);
        $modalHtml = $mountedAction->getModalContent()?->render() ?? '';
        $this->assertStringContainsString((string) $students[0]->nim, $modalHtml);
        $this->assertStringContainsString((string) $course->code, $modalHtml);
        $this->assertStringContainsString('SP-A', $modalHtml);
        $this->assertStringContainsString('Status Semester (AKM) Terbentuk', $modalHtml);
        $detailComponent->unmountTableAction();
    }
}
