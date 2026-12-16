<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionTrackType;
use App\Enums\UserRole;
use App\Filament\Resources\Admission\Applicants\ApplicantResource;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\LearningSystemReferences\LearningSystemReferenceResource;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\LearningSystemReferences\Pages\ManageLearningSystemReferences;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\ProgramTypeReferences\Pages\ManageProgramTypeReferences;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\ProgramTypeReferences\ProgramTypeReferenceResource;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\TrackReferences\Pages\ManageTrackReferences;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\TrackReferences\TrackReferenceResource;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\WaveReferences\Pages\ManageWaveReferences;
use App\Filament\Spmb\Clusters\RegistrationReference\Resources\WaveReferences\WaveReferenceResource;
use App\Filament\Spmb\Clusters\RegistrationReferenceCluster;
use App\Filament\Spmb\Pages\LoginAsPage;
use App\Filament\Spmb\Pages\OneDayServicePage;
use App\Filament\Spmb\Pages\SpmbDashboard;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\CreateRegistrationPeriod;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\EditRegistrationPeriod;
use App\Models\Admission\AdmissionTrack;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RegistrationType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for the SPMB Registration Reference Cluster (Referensi > Pendaftaran):
 * - WaveReferenceResource (Gelombang)
 * - TrackReferenceResource (Jalur Pendaftaran) with native table grouping & search
 * - LearningSystemReferenceResource (Sistem Kuliah)
 * - ProgramTypeReferenceResource (Jenis Program) with IPC boolean icon column
 * - Relational selection and string auto-sync in RegistrationPeriodResource
 */
class SpmbRegistrationReferenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Reference Admin',
            'email' => 'spmb.ref@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_seeded_indonesian_spmb_master_references_and_cluster_metadata(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->assertSame('Referensi', RegistrationReferenceCluster::getNavigationGroup());
        $this->assertSame('Pendaftaran', RegistrationReferenceCluster::getNavigationLabel());
        $this->assertSame('Pendaftaran', RegistrationReferenceCluster::getClusterBreadcrumb());

        $this->assertDatabaseHas('ref_admission_waves', ['code' => '1', 'name' => 'Gelombang 1']);
        $this->assertDatabaseHas('ref_admission_waves', ['code' => '2', 'name' => 'Gelombang 2']);
        $this->assertDatabaseHas('ref_admission_waves', ['code' => '3', 'name' => 'Gelombang 3']);
        $this->assertDatabaseHas('ref_admission_waves', ['code' => 'KIP', 'name' => 'KIP Kuliah']);
        $this->assertDatabaseHas('ref_admission_waves', ['code' => 'RPL', 'name' => 'Rekognisi Pembelajaran Lampau']);

        $this->assertDatabaseHas('ref_admission_tracks', ['code' => '1', 'name' => 'PMB Kelas Reguler']);
        $this->assertDatabaseHas('ref_admission_tracks', ['code' => '2', 'name' => 'Jalur Prestasi']);
        $this->assertDatabaseHas('ref_admission_tracks', ['code' => '3', 'name' => 'Beasiswa Tahfidz']);
        $this->assertDatabaseHas('ref_admission_tracks', ['code' => '4', 'name' => 'Kelas Karyawan']);
        $this->assertDatabaseHas('ref_admission_tracks', ['code' => '5', 'name' => 'Beasiswa KIP Kuliah']);

        $this->assertDatabaseHas('ref_learning_systems', ['code' => '1', 'name' => 'Reguler']);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '2', 'name' => 'Pondok Pesantren']);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '3', 'name' => 'Kelas Kerjasama']);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '4', 'name' => 'Kelas Paralel']);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '5', 'name' => 'RPL']);

        $this->assertDatabaseHas('ref_program_types', ['code' => 'IPA', 'name' => 'IPA', 'is_ipc' => false]);
        $this->assertDatabaseHas('ref_program_types', ['code' => 'IPC', 'name' => 'IPC', 'is_ipc' => true]);
        $this->assertDatabaseHas('ref_program_types', ['code' => 'IPS', 'name' => 'IPS', 'is_ipc' => false]);
        $this->assertDatabaseHas('ref_program_types', ['code' => 'RPL', 'name' => 'RPL', 'is_ipc' => false]);
    }

    public function test_wave_reference_resource_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(WaveReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Gelombang')
            ->assertSee('Kode')
            ->assertSee('Nama Gelombang')
            ->assertSee('Gelombang 1');

        $livewire = Livewire::test(ManageWaveReferences::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '4',
                'name' => 'Gelombang 4 Khusus',
            ])
            ->assertHasNoActionErrors();

        $created = RefAdmissionWave::query()->where('code', '4')->firstOrFail();
        $this->assertSame('Gelombang 4 Khusus', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '4',
            'name' => 'Gelombang 4 Ekstensi',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Gelombang 4 Ekstensi', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_admission_waves', ['id' => $created->getKey()]);
    }

    public function test_track_reference_resource_modal_crud_grouping_and_search(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $transferType = RegistrationType::query()->where('feeder_code', '2')->firstOrFail();

        $this->get(TrackReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jalur Pendaftaran')
            ->assertSee('Tambah Jalur')
            ->assertSee('Jenis Pendaftaran')
            ->assertSee('Kelompokkan')
            ->assertSee('Cari jalur atau kelompok')
            ->assertSee('PMB Kelas Reguler');

        $livewire = Livewire::test(ManageTrackReferences::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'TRF',
                'name' => 'Jalur Pindahan Antar Kampus',
                'ref_registration_type_id' => $transferType->getKey(),
                'description' => 'Transfer mahasiswa aktif dari perguruan tinggi lain',
                'track_group' => 'Transfer Eksternal',
            ])
            ->assertHasNoActionErrors();

        $created = RefAdmissionTrack::query()->where('code', 'TRF')->firstOrFail();
        $this->assertSame($transferType->getKey(), $created->ref_registration_type_id);
        $this->assertSame('Transfer Eksternal', $created->track_group);

        // Search matches track_group ("Transfer Eksternal").
        $livewire->searchTable('Transfer Eksternal')
            ->assertCanSeeTableRecords([$created])
            ->searchTable('');

        // Toggle grouping off and back on natively.
        $livewire->set('tableGrouping', null)
            ->assertCanSeeTableRecords([$created])
            ->set('tableGrouping', 'registrationType.name')
            ->assertCanSeeTableRecords([$created]);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'TRF',
            'name' => 'Jalur Pindahan Resmi',
            'ref_registration_type_id' => $transferType->getKey(),
            'description' => 'Keterangan diperbarui',
            'track_group' => null,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Jalur Pindahan Resmi', $created->name);
        $this->assertNull($created->track_group);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_admission_tracks', ['id' => $created->getKey()]);
    }

    public function test_learning_system_reference_resource_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(LearningSystemReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Sistem Kuliah')
            ->assertSee('Nama Sistem Kuliah')
            ->assertSee('Pondok Pesantren');

        $livewire = Livewire::test(ManageLearningSystemReferences::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '6',
                'name' => 'Blended Learning',
                'description' => 'Kombinasi kuliah daring dan tatap muka terjadwal',
            ])
            ->assertHasNoActionErrors();

        $created = RefLearningSystem::query()->where('code', '6')->firstOrFail();
        $this->assertSame('Blended Learning', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '6',
            'name' => 'Hybrid Learning',
            'description' => 'Perkuliahan hybrid terintegrasi',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Hybrid Learning', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_learning_systems', ['id' => $created->getKey()]);
    }

    public function test_program_type_reference_resource_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(ProgramTypeReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jenis Program')
            ->assertSee('Nama Jenis Program')
            ->assertSee('IPC?');

        $livewire = Livewire::test(ManageProgramTypeReferences::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'SMK',
                'name' => 'SMK Vokasi',
                'is_ipc' => true,
            ])
            ->assertHasNoActionErrors();

        $created = RefProgramType::query()->where('code', 'SMK')->firstOrFail();
        $this->assertTrue($created->is_ipc);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'SMK',
            'name' => 'SMK Teknik',
            'is_ipc' => false,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('SMK Teknik', $created->name);
        $this->assertFalse($created->is_ipc);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_program_types', ['id' => $created->getKey()]);
    }

    public function test_registration_period_relational_selection_syncs_legacy_columns_for_public_pmb(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $period = AcademicPeriod::query()->active()->firstOrFail();
        $waveThree = RefAdmissionWave::query()->where('code', '3')->firstOrFail();
        $tahfidzTrack = RefAdmissionTrack::query()->where('code', '3')->firstOrFail();
        $parallelSystem = RefLearningSystem::query()->where('code', '4')->firstOrFail();
        $newStudentRegType = RegistrationType::query()->where('feeder_code', '1')->firstOrFail();
        $transferRegType = RegistrationType::query()->where('feeder_code', '2')->firstOrFail();

        Livewire::test(CreateRegistrationPeriod::class)
            ->assertOk()
            ->fillForm([
                'name' => 'Periode Beasiswa Tahfidz Gelombang 3',
                'academic_period_id' => $period->getKey(),
                'ref_admission_wave_id' => $waveThree->getKey(),
                'ref_admission_track_id' => $tahfidzTrack->getKey(),
                'ref_learning_system_id' => $parallelSystem->getKey(),
                'ref_registration_type_id' => $newStudentRegType->getKey(),
                'education_level_label' => 'Sarjana (S1)',
                'selection_process_type' => 'Seleksi Bersama',
                'is_active' => '1',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
                'finalization_end_date' => now()->addDays(35)->toDateString(),
                'reregistration_start_date' => now()->toDateString(),
                'reregistration_end_date' => now()->addDays(45)->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = AdmissionTrack::query()
            ->where('name', 'Periode Beasiswa Tahfidz Gelombang 3')
            ->firstOrFail();

        $this->assertSame($waveThree->getKey(), $created->ref_admission_wave_id);
        $this->assertSame($tahfidzTrack->getKey(), $created->ref_admission_track_id);
        $this->assertSame($parallelSystem->getKey(), $created->ref_learning_system_id);
        $this->assertSame($newStudentRegType->getKey(), $created->ref_registration_type_id);
        $this->assertSame($newStudentRegType->getKey(), $created->registration_type_id);
        $this->assertSame('Kelas Paralel', $created->learning_system);
        $this->assertSame($newStudentRegType->name, $created->registration_type_label);
        $this->assertSame(AdmissionTrackType::Scholarship, $created->type);
        $this->assertNotNull($created->admission_wave_id);

        // Edit relational selects and verify auto-sync updates string columns cleanly.
        $rplSystem = RefLearningSystem::query()->where('code', '5')->firstOrFail();
        $kipTrack = RefAdmissionTrack::query()->where('code', '5')->firstOrFail();

        Livewire::test(EditRegistrationPeriod::class, ['record' => $created->getKey()])
            ->assertOk()
            ->fillForm([
                'ref_admission_track_id' => $kipTrack->getKey(),
                'ref_learning_system_id' => $rplSystem->getKey(),
                'ref_registration_type_id' => $transferRegType->getKey(),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame($kipTrack->getKey(), $created->ref_admission_track_id);
        $this->assertSame($rplSystem->getKey(), $created->ref_learning_system_id);
        $this->assertSame($transferRegType->getKey(), $created->ref_registration_type_id);
        $this->assertSame('RPL', $created->learning_system);
        $this->assertSame($transferRegType->name, $created->registration_type_label);
        $this->assertSame(AdmissionTrackType::KipK, $created->type);

        // Verify public /pmb route continues to render without error after relational updates.
        $this->get('/pmb')->assertOk();
    }

    public function test_spmb_topbar_has_no_top_level_icons_and_excludes_peminat_pmb_from_reference(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // All top-level /spmb navigation entries omit topbar icons for a clean single-row topbar.
        $this->assertNull(SpmbDashboard::getNavigationIcon());
        $this->assertNull(ApplicantResource::getNavigationIcon());
        $this->assertNull(OneDayServicePage::getNavigationIcon());
        $this->assertNull(LoginAsPage::getNavigationIcon());
        $this->assertNull(RegistrationReferenceCluster::getNavigationIcon());

        // Clustered left sub-navigation resources retain their sidebar icons.
        $this->assertNotNull(WaveReferenceResource::getNavigationIcon());
        $this->assertNotNull(TrackReferenceResource::getNavigationIcon());
        $this->assertNotNull(LearningSystemReferenceResource::getNavigationIcon());
        $this->assertNotNull(ProgramTypeReferenceResource::getNavigationIcon());

        // Verify /spmb renders Referensi dropdown containing Pendaftaran and Broadcast without Peminat PMB.
        $this->get('/spmb')
            ->assertOk()
            ->assertSee('Referensi')
            ->assertDontSee('Peminat PMB');

        $navigationGroups = collect(Filament::getNavigation());

        $referenceGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Referensi',
        );
        $this->assertNotNull($referenceGroup);

        $referenceItemLabels = collect($referenceGroup->getItems())
            ->map(static fn ($item): string => (string) $item->getLabel())
            ->values()
            ->all();
        $this->assertContains('Pendaftaran', $referenceItemLabels);
        $this->assertContains('Broadcast', $referenceItemLabels);
        $this->assertNotContains('Peminat PMB', $referenceItemLabels);

        $registrationRefItem = collect($referenceGroup->getItems())->first(
            static fn ($item): bool => (string) $item->getLabel() === 'Pendaftaran',
        );
        $this->assertNotNull($registrationRefItem);
        $this->assertNull($registrationRefItem->getIcon());
        $this->assertSame(RegistrationReferenceCluster::getUrl(), $registrationRefItem->getUrl());

        $allItemLabels = $navigationGroups
            ->flatMap(static fn ($group) => $group->getItems())
            ->map(static fn ($item): string => (string) $item->getLabel())
            ->all();
        $this->assertNotContains('Peminat PMB', $allItemLabels);

        // Navigating to RegistrationReferenceCluster::getUrl() redirects directly to WaveReferenceResource (Gelombang).
        $this->get(RegistrationReferenceCluster::getUrl())
            ->assertRedirect(WaveReferenceResource::getUrl('index'));

        $this->assertStringEndsWith('/spmb/registration-references/waves', WaveReferenceResource::getUrl('index'));
    }

    public function test_track_reference_bulk_actions_assign_new_group_existing_group_and_clear_group(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $trackA = RefAdmissionTrack::query()->where('code', '1')->firstOrFail();
        $trackB = RefAdmissionTrack::query()->where('code', '2')->firstOrFail();
        $trackC = RefAdmissionTrack::query()->where('code', '4')->firstOrFail();

        // Start trackC ungrouped so Tanpa Kelompok renders in the table grouping.
        $trackC->update(['track_group' => null]);

        $this->get(TrackReferenceResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Tanpa Kelompok')
            ->assertSee('Kelompokkan');

        $livewire = Livewire::test(ManageTrackReferences::class)
            ->assertOk()
            ->assertTableBulkActionExists('assign_new_group')
            ->assertTableBulkActionExists('assign_existing_group');

        // 1. Bulk action: Kelompok baru assigns a brand-new group to selected tracks.
        $livewire->callTableBulkAction('assign_new_group', [$trackA, $trackB], data: [
            'track_group' => 'Jalur Unggulan 2026',
        ])->assertHasNoTableBulkActionErrors();

        $this->assertSame('Jalur Unggulan 2026', $trackA->fresh()->track_group);
        $this->assertSame('Jalur Unggulan 2026', $trackB->fresh()->track_group);

        // 2. Bulk action: Kelompok yang ada assigns trackC to the existing group.
        $livewire->callTableBulkAction('assign_existing_group', [$trackC], data: [
            'track_group' => 'Jalur Unggulan 2026',
        ])->assertHasNoTableBulkActionErrors();

        $this->assertSame('Jalur Unggulan 2026', $trackC->fresh()->track_group);

        // 3. Bulk action: Kelompok yang ada with __none__ clears track_group back to null.
        $livewire->callTableBulkAction('assign_existing_group', [$trackA, $trackC], data: [
            'track_group' => '__none__',
        ])->assertHasNoTableBulkActionErrors();

        $this->assertNull($trackA->fresh()->track_group);
        $this->assertNull($trackC->fresh()->track_group);
    }

    public function test_uat_demo_seeder_binds_master_references_idempotently(): void
    {
        $this->seed(UatDemoSeeder::class);

        $scholarshipTrack = AdmissionTrack::query()->where('code', 'SCHOLARSHIP')->firstOrFail();
        $this->assertNotNull($scholarshipTrack->ref_admission_wave_id);
        $this->assertNotNull($scholarshipTrack->ref_admission_track_id);
        $this->assertNotNull($scholarshipTrack->ref_learning_system_id);
        $this->assertNotNull($scholarshipTrack->ref_registration_type_id);
        $this->assertSame(5, RefAdmissionWave::query()->count());
        $this->assertSame(5, RefAdmissionTrack::query()->count());
        $this->assertSame(5, RefLearningSystem::query()->count());
        $this->assertSame(4, RefProgramType::query()->count());
    }
}
