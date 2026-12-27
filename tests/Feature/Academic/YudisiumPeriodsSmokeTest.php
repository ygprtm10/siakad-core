<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\CreateYudisiumPeriod;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\EditYudisiumPeriod;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\ListYudisiumPeriods;
use App\Filament\Academic\Resources\YudisiumPeriods\Pages\ViewYudisiumPeriod;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use App\Services\Academic\YudisiumParticipantService;
use App\Services\Academic\YudisiumPeriodService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\YudisiumDetailAndRequirementsSeeder;
use Database\Seeders\YudisiumEligibilityAndValidationSeeder;
use Database\Seeders\YudisiumPeriodSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY SIM Akademik
 * Perkuliahan > Data Yudisium > Periode Yudisium (ms-periodewisuda):
 * 1. HTTP 200 on list, create, view, edit + list filters + Lihat Semua modal
 * 2. Create with hierarchical study program selection, full edit, and delete when 0 participants
 * 3. Smart participant lock enforcement (locked fields, locked study programs, auto_graduation_predicate, delete guard).
 */
class YudisiumPeriodsSmokeTest extends TestCase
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
            StudentSeeder::class,
            StudentSemesterStatusSeeder::class,
            FinalThesisSeeder::class,
            YudisiumEligibilityAndValidationSeeder::class,
            YudisiumDetailAndRequirementsSeeder::class,
            YudisiumPeriodSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Yudisium Period Admin',
                'username' => 'test_yudisium_period_admin',
                'email' => 'test_yudisium_period_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_periode_yudisium_routes_filters_and_lihat_semua_modal(): void
    {
        $seededPeriod = YudisiumPeriod::query()
            ->with(['academicPeriod', 'studyPrograms.faculty'])
            ->where('code', 'YUDISIUM 20261')
            ->firstOrFail();

        $this->assertGreaterThan(0, $seededPeriod->studyPrograms->count());
        $this->assertSame(YudisiumPeriod::STATUS_PUBLISHED, $seededPeriod->status);
        $this->assertTrue((bool) $seededPeriod->auto_graduation_predicate);

        // 1. All 4 routes return HTTP 200
        $this->get('/academic/ms-periodewisuda')
            ->assertOk()
            ->assertSee('Periode Yudisium')
            ->assertSee('Tambah Periode Yudisium')
            ->assertSee('YUDISIUM 20261')
            ->assertSee('Lihat Semua');

        $this->get('/academic/ms-periodewisuda/tambah')
            ->assertOk()
            ->assertSee('Pengaturan Periode Yudisium')
            ->assertSee('Pilih Program Studi*')
            ->assertSee('Contoh: 2023/2024 Ganjil - Gelombang I');

        $this->get("/academic/ms-periodewisuda/{$seededPeriod->getKey()}")
            ->assertOk()
            ->assertSee('Pengaturan Periode Yudisium')
            ->assertSee('Sebaran Program Studi')
            ->assertSee('Periode yudisium sudah memiliki peserta yudisium atau wisudawan.');

        $this->get("/academic/ms-periodewisuda/{$seededPeriod->getKey()}/edit")
            ->assertOk()
            ->assertSee('Pengaturan Periode Yudisium')
            ->assertSee('Pilih Program Studi*')
            ->assertSee('Periode yudisium sudah memiliki peserta yudisium atau wisudawan.');

        // 2. List filters & Lihat Semua modal render grouped faculties and Ubah Program Studi footer link
        $firstProgram = $seededPeriod->studyPrograms->first();
        $this->assertInstanceOf(StudyProgram::class, $firstProgram);

        $programUnitKey = StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
            (int) $firstProgram->getKey(),
        );

        $listComponent = Livewire::test(ListYudisiumPeriods::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$seededPeriod])
            ->filterTable('unit', $programUnitKey)
            ->assertCanSeeTableRecords([$seededPeriod])
            ->mountTableAction('viewAllStudyPrograms', $seededPeriod);

        $mountedModal = $listComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedModal);
        $this->assertSame('Sebaran Program Studi - '.$seededPeriod->name, (string) $mountedModal->getModalHeading());

        $modalHtml = $mountedModal->getModalContent()?->render() ?? '';
        $this->assertStringContainsString((string) $firstProgram->formatted_name, $modalHtml);
        if ($firstProgram->faculty !== null) {
            $this->assertStringContainsString((string) $firstProgram->faculty->name, $modalHtml);
        }

        $listComponent->unmountAction();
    }

    public function test_create_full_edit_and_delete_period_without_participants(): void
    {
        $activePeriod = AcademicPeriod::query()->where('code', '20261')->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->firstOrFail();

        $allPrograms = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->get();

        $this->assertGreaterThanOrEqual(2, $allPrograms->count());

        /** @var StudyProgram $firstProgram */
        $firstProgram = $allPrograms->get(0);
        /** @var StudyProgram $secondProgram */
        $secondProgram = $allPrograms->get(1);

        // 1. Creating without any selected study program triggers validation error cleanly
        Livewire::test(CreateYudisiumPeriod::class)
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('save')
            ->fillForm([
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'name' => '2026/2027 Ganjil - Gelombang II',
                'status' => YudisiumPeriod::STATUS_DRAFT,
                'registration_start_date' => '2026-10-19',
                'registration_end_date' => '2027-01-15',
                'auto_graduation_predicate' => false,
            ])
            ->call('savePeriod')
            ->assertHasErrors(['selectedStudyProgramIds']);

        // 2. Selecting study program via tree method and saving creates the period & pivot rows
        Livewire::test(CreateYudisiumPeriod::class)
            ->fillForm([
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'name' => '2026/2027 Ganjil - Gelombang II',
                'status' => YudisiumPeriod::STATUS_DRAFT,
                'registration_start_date' => '2026-10-19',
                'registration_end_date' => '2027-01-15',
                'auto_graduation_predicate' => false,
            ])
            ->call('toggleProgram', (int) $firstProgram->getKey())
            ->call('savePeriod')
            ->assertHasNoErrors();

        $created = YudisiumPeriod::query()
            ->with('studyPrograms')
            ->where('name', '2026/2027 Ganjil - Gelombang II')
            ->firstOrFail();

        $this->assertSame(YudisiumPeriod::STATUS_DRAFT, $created->status);
        $this->assertFalse((bool) $created->is_active);
        $this->assertFalse((bool) $created->auto_graduation_predicate);
        $this->assertSame([(int) $firstProgram->getKey()], $created->studyPrograms->pluck('id')->map(fn ($id) => (int) $id)->all());

        // 3. Full edit succeeds when 0 participants exist (can rename, publish, toggle auto predicate, change programs)
        Livewire::test(EditYudisiumPeriod::class, ['record' => $created->getKey()])
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('save')
            ->assertActionVisible('cancelEdit')
            ->assertActionVisible('delete')
            ->assertSet('hasParticipants', false)
            ->fillForm([
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'name' => '2026/2027 Ganjil - Gelombang II Revisi',
                'status' => YudisiumPeriod::STATUS_PUBLISHED,
                'registration_start_date' => '2026-10-20',
                'registration_end_date' => '2027-01-20',
                'auto_graduation_predicate' => true,
            ])
            ->call('toggleProgram', (int) $secondProgram->getKey())
            ->call('savePeriod')
            ->assertHasNoErrors();

        $created->refresh()->load('studyPrograms');
        $this->assertSame('2026/2027 Ganjil - Gelombang II Revisi', $created->name);
        $this->assertSame(YudisiumPeriod::STATUS_PUBLISHED, $created->status);
        $this->assertTrue((bool) $created->is_active);
        $this->assertTrue((bool) $created->auto_graduation_predicate);
        $this->assertEqualsCanonicalizing(
            [(int) $firstProgram->getKey(), (int) $secondProgram->getKey()],
            $created->studyPrograms->pluck('id')->map(fn ($id) => (int) $id)->all(),
        );

        // 4. Delete succeeds cleanly when 0 participants exist
        Livewire::test(ListYudisiumPeriods::class)
            ->callTableAction('delete', $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('yudisium_periods', ['id' => $created->getKey()]);
        $this->assertDatabaseMissing('yudisium_period_study_programs', ['yudisium_period_id' => $created->getKey()]);
    }

    public function test_participant_lock_enforcement_on_edit_auto_predicate_and_delete_guard(): void
    {
        $period = YudisiumPeriod::query()
            ->with(['studyPrograms', 'applications'])
            ->where('code', 'YUDISIUM 20261')
            ->firstOrFail();

        $service = app(YudisiumPeriodService::class);
        $this->assertTrue($service->hasParticipants($period));

        $lockedProgramIds = $service->getLockedStudyProgramIds($period);
        $this->assertNotEmpty($lockedProgramIds);

        $allProgramIds = StudyProgram::query()
            ->withoutUnitScope()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $unlockedProgramIds = array_values(array_diff($allProgramIds, $lockedProgramIds));
        $firstLockedId = $lockedProgramIds[0];

        $originalName = (string) $period->name;
        $originalAcademicPeriodId = (int) $period->ref_academic_period_id;
        $originalStatus = (string) $period->status;

        $otherAcademicPeriod = AcademicPeriod::query()
            ->whereKeyNot($originalAcademicPeriodId)
            ->first();

        // 1. UI Edit page enforces locked study programs (toggling locked ID cannot uncheck it)
        $editComponent = Livewire::test(EditYudisiumPeriod::class, ['record' => $period->getKey()])
            ->assertOk()
            ->assertSet('hasParticipants', true)
            ->call('toggleProgram', $firstLockedId);

        $selectedAfterLockedToggle = $editComponent->get('selectedStudyProgramIds');
        $this->assertContains($firstLockedId, $selectedAfterLockedToggle);

        if ($unlockedProgramIds !== []) {
            $editComponent->call('toggleProgram', $unlockedProgramIds[0]);
        }

        $editComponent
            ->fillForm([
                'registration_start_date' => '2026-10-19',
                'registration_end_date' => '2027-01-15',
                'auto_graduation_predicate' => false,
            ])
            ->call('savePeriod')
            ->assertHasNoErrors();

        $period->refresh()->load('studyPrograms');
        $this->assertSame('2026-10-19', $period->registration_start_date?->toDateString());
        $this->assertSame('2027-01-15', $period->registration_end_date?->toDateString());
        $this->assertFalse((bool) $period->auto_graduation_predicate);
        $this->assertContains($firstLockedId, $period->studyPrograms->pluck('id')->map(fn ($id) => (int) $id)->all());
        if ($unlockedProgramIds !== []) {
            $this->assertNotContains($unlockedProgramIds[0], $period->studyPrograms->pluck('id')->map(fn ($id) => (int) $id)->all());
        }

        // 2. Server-side tampered update cannot mutate locked fields or detach locked study programs
        $service->updatePeriod(
            period: $period,
            data: [
                'ref_academic_period_id' => $otherAcademicPeriod instanceof AcademicPeriod
                    ? (int) $otherAcademicPeriod->getKey()
                    : $originalAcademicPeriodId + 999,
                'name' => 'TAMPERED PERIOD NAME',
                'status' => YudisiumPeriod::STATUS_DRAFT,
                'registration_start_date' => '2026-10-21',
                'registration_end_date' => '2027-01-25',
                'auto_graduation_predicate' => false,
            ],
            studyProgramIds: $unlockedProgramIds !== [] ? [$unlockedProgramIds[0]] : [],
        );

        $period->refresh()->load('studyPrograms');
        $this->assertSame($originalName, $period->name);
        $this->assertSame($originalAcademicPeriodId, (int) $period->ref_academic_period_id);
        $this->assertSame($originalStatus, $period->status);
        $this->assertSame('2026-10-21', $period->registration_start_date?->toDateString());
        $this->assertSame('2027-01-25', $period->registration_end_date?->toDateString());

        $attachedAfterTamper = $period->studyPrograms->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($lockedProgramIds as $lockedId) {
            $this->assertContains($lockedId, $attachedAfterTamper);
        }
        if ($unlockedProgramIds !== []) {
            $this->assertContains($unlockedProgramIds[0], $attachedAfterTamper);
        }

        // 3. When auto_graduation_predicate === false, new participant does NOT auto-compute predicate
        $unregisteredStudent = Student::query()
            ->withoutUnitScope()
            ->whereDoesntHave('yudisiumApplications', static fn ($q) => $q->where('yudisium_period_id', (int) $period->getKey()))
            ->first();

        if ($unregisteredStudent instanceof Student) {
            $createdApp = app(YudisiumParticipantService::class)->createOrUpdateParticipant([
                'student_id' => (int) $unregisteredStudent->getKey(),
                'yudisium_period_id' => (int) $period->getKey(),
                'sk_number' => 'SK-NO-AUTO-PRED/2026',
                'sk_date' => '2026-11-10',
                'graduation_date' => '2026-11-10',
            ]);

            $this->assertNull($createdApp->graduation_predicate);
        }

        // 4. Delete guard blocks cleanly via Service, List table action, and View header action
        $this->expectException(ValidationException::class);
        try {
            $service->deletePeriod($period);
        } finally {
            $this->assertDatabaseHas('yudisium_periods', ['id' => $period->getKey()]);

            Livewire::test(ListYudisiumPeriods::class)
                ->callTableAction('delete', $period);
            $this->assertDatabaseHas('yudisium_periods', ['id' => $period->getKey()]);

            Livewire::test(ViewYudisiumPeriod::class, ['record' => $period->getKey()])
                ->callAction('delete');
            $this->assertDatabaseHas('yudisium_periods', ['id' => $period->getKey()]);
        }
    }
}
