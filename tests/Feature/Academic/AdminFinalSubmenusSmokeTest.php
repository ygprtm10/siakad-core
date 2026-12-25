<?php

namespace Tests\Feature\Academic;

use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\GradeConversions\Pages\ListGradeConversions;
use App\Filament\Academic\Resources\StudentExits\Pages\CreateCollectiveStudentExit;
use App\Filament\Academic\Resources\StudentExits\Pages\CreateStudentExit;
use App\Filament\Academic\Resources\StudentExits\Pages\EditStudentExit;
use App\Filament\Academic\Resources\StudentExits\Pages\ListStudentExits;
use App\Filament\Academic\Resources\StudentExits\Pages\ViewStudentExit;
use App\Filament\Academic\Resources\StudentHolds\Pages\ListStudentHolds;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudyLeaveApprovals\Pages\ListStudyLeaveApprovals;
use App\Models\Academic\Student;
use App\Models\Academic\StudentExit;
use App\Models\Academic\StudentExitBatch;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudentStudyLeave;
use App\Models\User;
use App\Services\Academic\SemesterStatusService;
use App\Services\Academic\StudentExitService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\AdminFinalSubmenusSeeder;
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
 * Targeted single-file smoke test for the final 4 submenus under
 * SIM Akademik Perkuliahan > Administrasi:
 * 1. Cekal (/academic/set-cekal)
 * 2. Berhenti Studi (/academic/set-berhentistudi)
 * 3. Konversi Nilai (/academic/list-ekivnilai)
 * 4. Mahasiswa Keluar (/academic/list-mhskeluar, /tambah, /tambah-kolektif, /{record}, /{record}/edit)
 */
class AdminFinalSubmenusSmokeTest extends TestCase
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
            AdminFinalSubmenusSeeder::class,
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

    public function test_student_holds_page_renders_and_live_toggles_persist(): void
    {
        $response = $this->get('/academic/set-cekal');
        $response->assertOk();
        $response->assertSee('Cekal');
        $response->assertSee('Pemberian Cekal Mahasiswa');

        $defaultPeriodId = app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId();

        /** @var StudentSemesterStatus $akm */
        $akm = StudentSemesterStatus::query()
            ->where('ref_academic_period_id', $defaultPeriodId)
            ->whereHas('student', static fn ($q) => $q->withoutUnitScope()->where('nim', '202601001'))
            ->firstOrFail();

        $this->assertFalse((bool) $akm->is_held_academic);
        $this->assertFalse((bool) $akm->is_held_finance);

        Livewire::test(ListStudentHolds::class)
            ->call('updateTableColumnState', 'is_held_academic', (string) $akm->getKey(), true)
            ->call('updateTableColumnState', 'is_held_finance', (string) $akm->getKey(), true);

        $akm->refresh();
        $this->assertTrue((bool) $akm->is_held_academic);
        $this->assertTrue((bool) $akm->is_held_finance);
        $this->assertFalse((bool) $akm->is_held_library);
        $this->assertFalse((bool) $akm->is_held_student_affairs);
    }

    public function test_study_leave_approvals_page_renders_and_approving_syncs_semester_status(): void
    {
        $response = $this->get('/academic/set-berhentistudi');
        $response->assertOk();
        $response->assertSee('Berhenti Studi');

        /** @var StudentStudyLeave $leave */
        $leave = StudentStudyLeave::query()
            ->where('approval_status', StudentStudyLeave::APPROVAL_PENDING)
            ->firstOrFail();

        Livewire::test(ListStudyLeaveApprovals::class)
            ->callTableAction('approve', $leave)
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $leave->refresh();
        $this->assertSame(StudentStudyLeave::APPROVAL_APPROVED, (string) $leave->approval_status);

        $akm = StudentSemesterStatus::query()
            ->where('student_id', $leave->student_id)
            ->where('ref_academic_period_id', $leave->ref_academic_period_id)
            ->firstOrFail();

        $this->assertSame(StudentSemesterStatus::STATUS_LEAVE, (string) $akm->status);
    }

    public function test_grade_conversion_list_renders_credits_and_links_to_academic_panel(): void
    {
        $response = $this->get('/academic/list-ekivnilai');
        $response->assertOk();
        $response->assertSee('Konversi Nilai');
        $response->assertSee('Daftar Mahasiswa dengan Konversi Nilai');

        /** @var Student $convertedStudent */
        $convertedStudent = Student::query()
            ->withoutUnitScope()
            ->whereHas('gradeConversions')
            ->firstOrFail();

        $expectedUrl = StudentResource::getUrl(
            'grade-conversions',
            ['record' => $convertedStudent],
            panel: 'academic',
        );

        $this->assertStringContainsString('/academic/', $expectedUrl);
        $this->assertStringContainsString('/nilai-konversi', $expectedUrl);

        Livewire::test(ListGradeConversions::class)
            ->assertCanSeeTableRecords([$convertedStudent])
            ->assertTableActionHasUrl('manageConversions', $expectedUrl, $convertedStudent)
            ->callTableAction('recalculate', $convertedStudent)
            ->assertHasNoTableActionErrors()
            ->assertNotified();
    }

    public function test_student_exits_pages_single_collective_edit_and_cancel_restore_active(): void
    {
        /** @var StudentExit $seededExit */
        $seededExit = StudentExit::query()->with('student')->firstOrFail();

        // 1. Verify all 5 Mahasiswa Keluar routes return 200
        $this->get('/academic/list-mhskeluar')
            ->assertOk()
            ->assertSee('Mahasiswa Keluar')
            ->assertSee('Daftar Mahasiswa Keluar');

        $this->get('/academic/list-mhskeluar/tambah')
            ->assertOk()
            ->assertSee('Data Mahasiswa Keluar');

        $this->get('/academic/list-mhskeluar/tambah-kolektif')
            ->assertOk()
            ->assertSee('Tambah Kolektif');

        $this->get('/academic/list-mhskeluar/'.$seededExit->getKey())
            ->assertOk()
            ->assertSee('Data Mahasiswa Keluar')
            ->assertSee((string) $seededExit->student->nim);

        $this->get('/academic/list-mhskeluar/'.$seededExit->getKey().'/edit')
            ->assertOk()
            ->assertSee('Data Mahasiswa Keluar');

        // 2. Single exit creation via CreateStudentExit
        /** @var Student $singleStudent */
        $singleStudent = Student::query()
            ->withoutUnitScope()
            ->where('nim', '202601010')
            ->firstOrFail();

        Livewire::test(CreateStudentExit::class)
            ->fillForm([
                'student_id' => $singleStudent->getKey(),
                'exit_status' => StudentExit::STATUS_DROPOUT,
                'sk_number' => '010/SIAKAD/SK/X/2026',
                'sk_date' => '2026-10-01',
                'exit_date' => '2026-10-05',
                'notes' => 'Putus studi uji coba.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        /** @var StudentExit $createdSingle */
        $createdSingle = StudentExit::query()->where('student_id', $singleStudent->getKey())->firstOrFail();
        $singleStudent->refresh();
        $this->assertSame(StudentStatus::DroppedOut, $singleStudent->status);

        // 3. Edit exit via EditStudentExit
        Livewire::test(EditStudentExit::class, ['record' => $createdSingle->getKey()])
            ->fillForm([
                'exit_status' => StudentExit::STATUS_WITHDRAWN,
                'sk_number' => '010-REV/SIAKAD/SK/X/2026',
                'sk_date' => '2026-10-02',
                'exit_date' => '2026-10-06',
                'notes' => 'Diubah menjadi mengundurkan diri.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $createdSingle->refresh();
        $singleStudent->refresh();
        $this->assertSame(StudentExit::STATUS_WITHDRAWN, (string) $createdSingle->exit_status);
        $this->assertSame(StudentStatus::Withdrawn, $singleStudent->status);

        // 4. Cancel exit via ViewStudentExit restores student_status = active & deletes StudentExit
        Livewire::test(ViewStudentExit::class, ['record' => $createdSingle->getKey()])
            ->callAction('cancelExit')
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertDatabaseMissing('student_exits', ['id' => $createdSingle->getKey()]);
        $singleStudent->refresh();
        $this->assertSame(StudentStatus::Active, $singleStudent->status);

        // 5. Collective parsing + saving creates StudentExitBatch & exits for multiple students
        $collectiveNims = ['202601011', '202601012'];
        $rawPasted = implode("\n", array_merge($collectiveNims, ['999999999', (string) $seededExit->student->nim]));

        $parsed = app(StudentExitService::class)->parseCollectiveTokens($rawPasted);
        $this->assertCount(2, $parsed['matched']);
        $this->assertCount(2, $parsed['invalid']);

        Livewire::test(CreateCollectiveStudentExit::class)
            ->set('data.raw_input', $rawPasted)
            ->call('parseStudents')
            ->set('data.default_exit_status', StudentExit::STATUS_TRANSFER)
            ->set('data.default_sk_number', '020/SIAKAD/SK/X/2026')
            ->set('data.default_sk_date', '2026-10-10')
            ->set('data.default_exit_date', '2026-10-15')
            ->set('data.default_notes', 'Mutasi kolektif uji coba.')
            ->call('applyDefaultsToAll')
            ->callAction('saveCollective')
            ->assertHasNoActionErrors()
            ->assertNotified();

        /** @var StudentExitBatch $batch */
        $batch = StudentExitBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(2, (int) $batch->total_students);
        $this->assertSame(StudentExit::STATUS_TRANSFER, (string) $batch->exit_status);
        $this->assertCount(2, $batch->exits);

        foreach ($collectiveNims as $nim) {
            /** @var Student $exited */
            $exited = Student::query()->withoutUnitScope()->where('nim', $nim)->firstOrFail();
            $this->assertSame(StudentStatus::Withdrawn, $exited->status);
            $this->assertDatabaseHas('student_exits', [
                'student_id' => $exited->getKey(),
                'student_exit_batch_id' => $batch->getKey(),
                'exit_status' => StudentExit::STATUS_TRANSFER,
            ]);
        }

        // 6. Riwayat Kolektif modal action mounts cleanly on ListStudentExits
        Livewire::test(ListStudentExits::class)
            ->mountAction('collectiveHistory')
            ->assertActionMounted('collectiveHistory');
    }
}
