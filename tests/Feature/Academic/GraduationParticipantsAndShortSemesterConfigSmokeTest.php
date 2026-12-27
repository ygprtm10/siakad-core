<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\CreateGraduationParticipant;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\EditGraduationParticipant;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\ListGraduationParticipants;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\ViewGraduationParticipant;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\CreateGraduationGroup;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\EditGraduationGroup;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ManageGraduationGroups;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ViewGraduationGroup;
use App\Filament\Academic\Resources\ShortSemesterConfigs\Pages\EditShortSemesterConfig;
use App\Filament\Academic\Resources\ShortSemesterConfigs\Pages\ListShortSemesterConfigs;
use App\Filament\Academic\Resources\ShortSemesterConfigs\Pages\ViewShortSemesterConfig;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationParticipant;
use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\ShortSemesterConfig;
use App\Models\Academic\ShortSemesterConfigSystem;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\GraduationManagementService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\GraduationParticipantsAndShortSemesterSeeder;
use Database\Seeders\QuestionnaireAndGraduationPeriodSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\YudisiumEligibilityAndValidationSeeder;
use Database\Seeders\YudisiumPeriodSeeder;
use Filament\Actions\DeleteBulkAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY:
 * 1. Perkuliahan > Data Wisuda > Periode Wisuda > Kelompok Wisuda CRUD
 * 2. Perkuliahan > Data Wisuda > Peserta Wisuda (list, create/view/edit, Generate Peserta,
 *    Set Hadir Wisuda, Validasi Peserta lock, rep-pesertawisuda)
 * 3. Perkuliahan > Semester Pendek > Konfigurasi Semester Pendek (list, bulk Set Aturan, detail, edit with tariffs)
 */
class GraduationParticipantsAndShortSemesterConfigSmokeTest extends TestCase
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
            YudisiumEligibilityAndValidationSeeder::class,
            YudisiumPeriodSeeder::class,
            QuestionnaireAndGraduationPeriodSeeder::class,
            GraduationParticipantsAndShortSemesterSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Graduation Admin',
                'username' => 'test_graduation_admin',
                'email' => 'test_graduation_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_kelompok_wisuda_crud_and_live_counters_work_cleanly(): void
    {
        $wisudaVi = GraduationPeriod::query()->where('name', 'WISUDA VI')->firstOrFail();
        $programs = StudyProgram::query()->withoutUnitScope()->orderBy('id')->limit(2)->get();
        $firstProgram = $programs->firstOrFail();

        // 1. Manage & Create pages return HTTP 200
        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}/kelompok-wisuda")
            ->assertOk()
            ->assertSee('Kelompok Wisuda')
            ->assertSee('Tambah');

        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}/kelompok-wisuda/tambah")
            ->assertOk()
            ->assertSee('Tambah Kelompok Wisuda')
            ->assertSee('Program Studi')
            ->assertSee('Jumlah Mahasiswa Dari Prodi yang Dipilih');

        // 2. Create GraduationGroup with selected study programs & invitation rules
        Livewire::test(CreateGraduationGroup::class, ['record' => $wisudaVi->getKey()])
            ->fillForm([
                'name' => 'Kelompok Sesi Pagi',
                'ceremony_date' => '2026-11-21',
                'venue' => 'Auditorium Utama Kampus',
                'start_time' => '08:00',
                'end_time' => '12:00',
                'invitations_per_participant' => 2,
                'seat_capacity' => 500,
                'persons_per_invitation' => 2,
            ])
            ->call('toggleProgram', (int) $firstProgram->getKey())
            ->call('saveGroup')
            ->assertHasNoFormErrors();

        $group = GraduationGroup::query()
            ->where('graduation_period_id', $wisudaVi->getKey())
            ->where('name', 'Kelompok Sesi Pagi')
            ->firstOrFail();

        $this->assertSame(2, (int) $group->invitations_per_participant);
        $this->assertSame(500, (int) $group->seat_capacity);
        $this->assertSame(500, (int) $group->quota);
        $this->assertSame(2, (int) $group->persons_per_invitation);
        $this->assertDatabaseHas('graduation_group_study_programs', [
            'graduation_group_id' => $group->getKey(),
            'study_program_id' => $firstProgram->getKey(),
        ]);

        // 3. View & Edit pages return HTTP 200 and keep Kelompok Wisuda sub-nav intact
        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}/kelompok-wisuda/{$group->getKey()}")
            ->assertOk()
            ->assertSee('Detail Kelompok Wisuda')
            ->assertSee('Kelompok Sesi Pagi')
            ->assertSee('Auditorium Utama Kampus');

        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}/kelompok-wisuda/{$group->getKey()}/edit")
            ->assertOk()
            ->assertSee('Edit Kelompok Wisuda');

        // 4. Update GraduationGroup
        Livewire::test(EditGraduationGroup::class, [
            'record' => $wisudaVi->getKey(),
            'group' => $group->getKey(),
        ])
            ->fillForm([
                'name' => 'Kelompok Sesi Siang',
                'ceremony_date' => '2026-11-21',
                'venue' => 'Gedung Convention Hall',
                'start_time' => '13:00',
                'end_time' => '16:30',
                'invitations_per_participant' => 3,
                'seat_capacity' => 0,
                'persons_per_invitation' => 1,
            ])
            ->call('saveGroup')
            ->assertHasNoFormErrors();

        $group->refresh();
        $this->assertSame('Kelompok Sesi Siang', $group->name);
        $this->assertSame(3, (int) $group->invitations_per_participant);
        $this->assertSame(0, (int) $group->seat_capacity);

        // 5. Manage table shows the group and deletes cleanly from ViewGraduationGroup
        Livewire::test(ManageGraduationGroups::class, ['record' => $wisudaVi->getKey()])
            ->assertCanSeeTableRecords([$group]);

        Livewire::test(ViewGraduationGroup::class, [
            'record' => $wisudaVi->getKey(),
            'group' => $group->getKey(),
        ])
            ->callAction('delete')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('graduation_groups', ['id' => $group->getKey()]);
    }

    public function test_peserta_wisuda_generate_crud_presence_validation_lock_and_print(): void
    {
        $wisudaVi = GraduationPeriod::query()->where('name', 'WISUDA VI')->firstOrFail();
        $wisudaIv = GraduationPeriod::query()->where('name', 'Wisuda IV')->firstOrFail();

        // Create a matching GraduationGroup on WISUDA VI covering all seeded study programs
        $allProgramIds = StudyProgram::query()->withoutUnitScope()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $group = app(GraduationManagementService::class)->saveGraduationGroup(
            graduation: $wisudaVi,
            data: [
                'name' => 'Kelompok 1',
                'ceremony_date' => '2026-12-05',
                'venue' => 'Gedung Serba Guna',
                'start_time' => '08:00',
                'end_time' => '12:00',
                'invitations_per_participant' => 2,
                'seat_capacity' => 0,
                'persons_per_invitation' => 2,
            ],
            studyProgramIds: $allProgramIds,
        );

        // 1. List & Create pages return HTTP 200 with IPK warning callout
        $this->get('/academic/list-pesertawisuda')
            ->assertOk()
            ->assertSee('Peserta Wisuda')
            ->assertSee('Daftar Peserta Wisuda')
            ->assertSee('Jika data IPK tidak tampil, maka silakan periksa periode perwalian terakhir mahasiswa dan periode keluar mahasiswa');

        $this->get('/academic/list-pesertawisuda/tambah')
            ->assertOk()
            ->assertSee('Data Peserta Wisuda');

        // 2. Run Generate Peserta modal action for WISUDA VI
        Livewire::test(ListGraduationParticipants::class)
            ->callAction('generateParticipants', data: [
                'graduation_period_id' => $wisudaVi->getKey(),
            ])
            ->assertHasNoActionErrors();

        $generated = GraduationParticipant::query()
            ->where('graduation_period_id', $wisudaVi->getKey())
            ->orderBy('id')
            ->get();

        $this->assertGreaterThanOrEqual(2, $generated->count());

        /** @var GraduationParticipant $firstParticipant */
        $firstParticipant = $generated->firstOrFail();
        $this->assertSame((int) $group->getKey(), (int) $firstParticipant->graduation_group_id);
        $this->assertSame(2, (int) $firstParticipant->invitations_count);

        // 3. Create a participant manually on Wisuda IV, view & edit cleanly
        $yudisiumApp = YudisiumApplication::query()->where('is_participant', true)->firstOrFail();

        Livewire::test(CreateGraduationParticipant::class)
            ->fillForm([
                'yudisium_application_id' => $yudisiumApp->getKey(),
                'graduation_period_id' => $wisudaIv->getKey(),
                'agrees_to_attend' => true,
                'is_validated' => false,
                'is_present' => false,
                'invitations_count' => 0,
                'extra_invitations_count' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $manualParticipant = GraduationParticipant::query()
            ->where('graduation_period_id', $wisudaIv->getKey())
            ->where('yudisium_application_id', $yudisiumApp->getKey())
            ->firstOrFail();

        $this->get("/academic/list-pesertawisuda/{$manualParticipant->getKey()}")
            ->assertOk()
            ->assertSee('Data Peserta Wisuda')
            ->assertSee('Detail Peserta Wisuda');

        $this->get("/academic/list-pesertawisuda/{$manualParticipant->getKey()}/edit")
            ->assertOk();

        Livewire::test(EditGraduationParticipant::class, ['record' => $manualParticipant->getKey()])
            ->fillForm([
                'graduation_period_id' => $wisudaIv->getKey(),
                'agrees_to_attend' => true,
                'is_validated' => false,
                'is_present' => false,
                'invitations_count' => 0,
                'extra_invitations_count' => 3,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $manualParticipant->refresh();
        $this->assertSame(3, (int) $manualParticipant->extra_invitations_count);

        // 4. Bulk Set Hadir Wisuda -> is_present = true
        Livewire::test(ListGraduationParticipants::class)
            ->filterTable('graduation_period_id', $wisudaVi->getKey())
            ->callTableBulkAction('setPresentBulk', [$firstParticipant])
            ->assertHasNoTableActionErrors();

        $firstParticipant->refresh();
        $this->assertTrue($firstParticipant->is_present);

        // 5. Bulk Validasi Peserta -> is_validated = true and locks Edit & Delete!
        Livewire::test(ListGraduationParticipants::class)
            ->filterTable('graduation_period_id', $wisudaVi->getKey())
            ->callTableBulkAction('validateParticipantsBulk', [$firstParticipant])
            ->assertHasNoTableActionErrors();

        $firstParticipant->refresh();
        $this->assertTrue($firstParticipant->is_validated);
        $this->assertNotNull($firstParticipant->validated_at);

        // Edit & Delete header buttons hidden on View page when validated
        Livewire::test(ViewGraduationParticipant::class, ['record' => $firstParticipant->getKey()])
            ->assertActionHidden('edit')
            ->assertActionHidden('delete');

        // Direct HTTP edit route returns 403 once validated
        $this->get("/academic/list-pesertawisuda/{$firstParticipant->getKey()}/edit")
            ->assertForbidden();

        // Bulk delete skips validated records cleanly
        Livewire::test(ListGraduationParticipants::class)
            ->filterTable('graduation_period_id', $wisudaVi->getKey())
            ->callTableBulkAction(DeleteBulkAction::class, [$firstParticipant])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('graduation_participants', ['id' => $firstParticipant->getKey()]);

        // Direct service delete throws ValidationException when validated
        $lockedDeleteBlocked = false;
        try {
            app(GraduationManagementService::class)->deleteParticipant($firstParticipant);
        } catch (ValidationException) {
            $lockedDeleteBlocked = true;
        }
        $this->assertTrue($lockedDeleteBlocked);

        // 6. Authenticated A4 printable report returns HTTP 200 with zero RouteNotFoundException
        $this->get('/academic/rep-pesertawisuda?graduation_period_id='.$wisudaVi->getKey())
            ->assertOk()
            ->assertSee('DAFTAR PESERTA WISUDA')
            ->assertSee('WISUDA VI');
    }

    public function test_konfigurasi_semester_pendek_list_bulk_set_aturan_detail_and_edit_tariffs(): void
    {
        $programs = StudyProgram::query()->withoutUnitScope()->orderBy('id')->limit(2)->get();
        $firstProgram = $programs->firstOrFail();
        $systems = RefLearningSystem::query()->where('is_active', true)->orderBy('name')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $systems->count());

        $systemA = $systems[0];
        $systemB = $systems[1];

        // 1. List, Detail, and Edit pages all return HTTP 200
        $this->get('/academic/list-settingsemesterpendek')
            ->assertOk()
            ->assertSee('Konfigurasi Semester Pendek Tiap Prodi')
            ->assertSee($firstProgram->formatted_name);

        $this->get("/academic/list-settingsemesterpendek/{$firstProgram->getKey()}")
            ->assertOk()
            ->assertSee('Setting')
            ->assertSee('Detail Setting Program Studi');

        $this->get("/academic/list-settingsemesterpendek/{$firstProgram->getKey()}/edit")
            ->assertOk()
            ->assertSee('Setting')
            ->assertSee('Detail Setting Program Studi');

        // 2. Apply toolbar bulk Set Aturan modal to selected study programs
        Livewire::test(ListShortSemesterConfigs::class)
            ->callTableBulkAction('setRules', $programs, data: [
                'is_open' => true,
                'course_scope' => ShortSemesterConfig::SCOPE_RETAKE_ONLY,
                'lecture_system_ids' => [(int) $systemA->getKey(), (int) $systemB->getKey()],
            ])
            ->assertHasNoTableActionErrors();

        foreach ($programs as $program) {
            $config = ShortSemesterConfig::query()
                ->where('study_program_id', $program->getKey())
                ->firstOrFail();

            $this->assertTrue($config->is_open);
            $this->assertSame(ShortSemesterConfig::SCOPE_RETAKE_ONLY, $config->course_scope);
            $this->assertSame(2, $config->systemRules()->count());
        }

        // 3. Edit per-system tariffs on EditShortSemesterConfig and verify persistence & Detail display
        Livewire::test(EditShortSemesterConfig::class, ['record' => $firstProgram->getKey()])
            ->fillForm([
                'is_open' => true,
                'course_scope' => ShortSemesterConfig::SCOPE_ALL_COURSES,
                'lecture_system_ids' => [(string) $systemA->getKey(), (string) $systemB->getKey()],
            ])
            ->set('tariffs.'.$systemA->getKey(), '150000')
            ->set('tariffs.'.$systemB->getKey(), '200000')
            ->call('saveConfig')
            ->assertHasNoFormErrors();

        $updatedConfig = ShortSemesterConfig::query()
            ->where('study_program_id', $firstProgram->getKey())
            ->firstOrFail();

        $this->assertTrue($updatedConfig->is_open);
        $this->assertSame(ShortSemesterConfig::SCOPE_ALL_COURSES, $updatedConfig->course_scope);

        $ruleA = ShortSemesterConfigSystem::query()
            ->where('short_semester_config_id', $updatedConfig->getKey())
            ->where('lecture_system_id', $systemA->getKey())
            ->firstOrFail();
        $ruleB = ShortSemesterConfigSystem::query()
            ->where('short_semester_config_id', $updatedConfig->getKey())
            ->where('lecture_system_id', $systemB->getKey())
            ->firstOrFail();

        $this->assertSame(150000.0, (float) $ruleA->tariff_amount);
        $this->assertSame(200000.0, (float) $ruleB->tariff_amount);

        // Detail page displays formatted Rupiah tariffs cleanly
        $this->get("/academic/list-settingsemesterpendek/{$firstProgram->getKey()}")
            ->assertOk()
            ->assertSee('Semua MK')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 200.000');

        Livewire::test(ViewShortSemesterConfig::class, ['record' => $firstProgram->getKey()])
            ->assertActionVisible('edit');
    }
}
