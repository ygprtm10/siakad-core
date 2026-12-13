<?php

namespace Tests\Feature\Admission;

use App\Enums\ReportCardAssessmentCategory;
use App\Enums\SelectionPassingBasis;
use App\Enums\SelectionRequirementInputType;
use App\Enums\UserRole;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\ReportCardAssessments\Pages\ManageReportCardAssessments;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\ReportCardAssessments\ReportCardAssessmentResource;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\RequirementTypes\Pages\ManageRequirementTypes;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\RequirementTypes\RequirementTypeResource;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SchoolSubjects\Pages\ManageSchoolSubjects;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SchoolSubjects\SchoolSubjectResource;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionCompositions\Pages\ManageSelectionCompositions;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionCompositions\SelectionCompositionResource;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements\Pages\ManageSelectionRequirements;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements\SelectionRequirementResource;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionTypes\Pages\ManageSelectionTypes;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionTypes\SelectionTypeResource;
use App\Filament\Spmb\Clusters\SelectionReferenceCluster;
use App\Models\Reference\RefReportCardAssessment;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSchoolSubject;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for the SPMB Selection Reference Cluster (Referensi > Seleksi):
 * - SelectionTypeResource (Jenis Seleksi)
 * - SelectionCompositionResource (Komposisi Seleksi)
 * - RequirementTypeResource (Jenis Syarat — system-locked constants)
 * - SelectionRequirementResource (Syarat Seleksi — filters, dynamic groups, multi-stage mappings)
 * - SchoolSubjectResource (Mata Pelajaran)
 * - ReportCardAssessmentResource (Penilaian Rapor)
 */
class SpmbSelectionReferenceTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Selection Admin',
            'email' => 'spmb.selection@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_seeded_selection_references_and_cluster_navigation_metadata(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->assertSame('Referensi', SelectionReferenceCluster::getNavigationGroup());
        $this->assertSame('Seleksi', SelectionReferenceCluster::getNavigationLabel());
        $this->assertSame('Seleksi', SelectionReferenceCluster::getClusterBreadcrumb());
        $this->assertNull(SelectionReferenceCluster::getNavigationIcon());

        // Cluster left-sidebar resources retain icons.
        $this->assertNotNull(SelectionTypeResource::getNavigationIcon());
        $this->assertNotNull(SelectionCompositionResource::getNavigationIcon());
        $this->assertNotNull(RequirementTypeResource::getNavigationIcon());
        $this->assertNotNull(SelectionRequirementResource::getNavigationIcon());
        $this->assertNotNull(SchoolSubjectResource::getNavigationIcon());
        $this->assertNotNull(ReportCardAssessmentResource::getNavigationIcon());

        // Referensi topbar dropdown contains Seleksi without a top-level icon.
        $navigationGroups = collect(Filament::getNavigation());
        $referenceGroup = $navigationGroups->first(
            static fn ($group): bool => (string) $group->getLabel() === 'Referensi',
        );
        $this->assertNotNull($referenceGroup);

        $selectionClusterItem = collect($referenceGroup->getItems())->first(
            static fn ($item): bool => (string) $item->getLabel() === 'Seleksi',
        );
        $this->assertNotNull($selectionClusterItem);
        $this->assertNull($selectionClusterItem->getIcon());
        $this->assertSame(SelectionReferenceCluster::getUrl(), $selectionClusterItem->getUrl());

        // Cluster root redirects cleanly to first sub-resource (Jenis Seleksi).
        $this->get(SelectionReferenceCluster::getUrl())
            ->assertRedirect(SelectionTypeResource::getUrl('index'));

        // Verify SEVIMA seeded reference defaults across all 6 tables.
        $this->assertDatabaseHas('ref_requirement_types', ['code' => 'ADM', 'name' => 'Administrasi']);
        $this->assertDatabaseHas('ref_requirement_types', ['code' => 'BM', 'name' => 'Bidikmisi/KIP']);
        $this->assertDatabaseHas('ref_requirement_types', ['code' => 'DFU', 'name' => 'Daftar Ulang']);
        $this->assertDatabaseHas('ref_requirement_types', ['code' => 'PRT', 'name' => 'Portofolio RPL']);
        $this->assertDatabaseHas('ref_requirement_types', ['code' => 'UKT', 'name' => 'Uang Kuliah Tunggal']);

        $prt = RefRequirementType::query()->where('code', 'PRT')->firstOrFail();
        $this->assertSame(['Pendidikan', 'Pengalaman Kerja', 'Sertifikat'], $prt->requirement_groups);

        $this->assertDatabaseHas('ref_selection_types', [
            'code' => 'ADM',
            'name' => 'SELEKSI ADMINISTRASI',
            'passing_basis' => SelectionPassingBasis::Completeness->value,
            'is_mandatory' => true,
            'is_test_free' => true,
            'requires_scheduled_upload' => true,
        ]);
        $this->assertDatabaseHas('ref_selection_types', ['code' => 'KB', 'name' => 'Kemampuan Bahasa']);
        $this->assertDatabaseHas('ref_selection_types', ['code' => 'RAPOR', 'name' => 'Nilai Rapor Semester 1-5']);
        $this->assertDatabaseHas('ref_selection_types', ['code' => 'PT', 'name' => 'Proposal Tesis']);
        $this->assertDatabaseHas('ref_selection_types', ['code' => 'TBS', 'name' => 'Tes Bidang Studi Prediktif']);
        $this->assertDatabaseHas('ref_selection_types', ['code' => 'TO', 'name' => 'Tes ONLINE']);
        $this->assertDatabaseHas('ref_selection_types', ['code' => 'TPA', 'name' => 'Tes Potensi Akademik']);
        $this->assertDatabaseHas('ref_selection_types', ['code' => 'WK', 'name' => 'Wawancara Keagamaan']);

        $this->assertDatabaseHas('ref_selection_compositions', ['code' => '01', 'name' => 'Tes Keagamaan']);
        $this->assertDatabaseHas('ref_selection_compositions', ['code' => '02', 'name' => 'Tes Kemampuan Dasar']);
        $this->assertDatabaseHas('ref_selection_compositions', ['code' => '03', 'name' => 'Tes Potensi Akademik']);
        $this->assertDatabaseHas('ref_selection_compositions', ['code' => '04', 'name' => 'Tes Bidang Studi Prediktif']);

        $this->assertDatabaseHas('ref_school_subjects', ['code' => 'BIND', 'name' => 'Bahasa Indonesia']);
        $this->assertDatabaseHas('ref_school_subjects', ['code' => 'BING', 'name' => 'Bahasa Inggris']);
        $this->assertDatabaseHas('ref_school_subjects', ['code' => 'MTK', 'name' => 'Matematika']);
        $this->assertDatabaseHas('ref_school_subjects', ['code' => 'FIS', 'name' => 'Fisika']);
        $this->assertDatabaseHas('ref_school_subjects', ['code' => 'KIM', 'name' => 'Kimia']);
        $this->assertDatabaseHas('ref_school_subjects', ['code' => 'BIO', 'name' => 'Biologi']);
        $this->assertDatabaseHas('ref_school_subjects', ['code' => 'EKO', 'name' => 'Ekonomi']);

        $this->assertDatabaseHas('ref_report_card_assessments', ['code' => 'AKR', 'name' => 'Akreditasi Sekolah']);
        $this->assertDatabaseHas('ref_report_card_assessments', ['code' => 'KD', 'name' => 'Kriteria Daerah Asal Sekolah']);
        $this->assertDatabaseHas('ref_report_card_assessments', ['code' => 'PRT', 'name' => 'Prestasi Non Akademik']);
        $this->assertDatabaseHas('ref_report_card_assessments', ['code' => 'RBIND', 'name' => 'Rerata Nilai Bahasa Indonesia']);
        $this->assertDatabaseHas('ref_report_card_assessments', ['code' => 'RBING', 'name' => 'Rerata Nilai Bahasa Inggris']);
        $this->assertDatabaseHas('ref_report_card_assessments', ['code' => 'RMTK', 'name' => 'Rerata Nilai Matematika']);
        $this->assertDatabaseHas('ref_report_card_assessments', ['code' => 'RM', 'name' => 'Rerata Nilai Raport Semester 1 - 5']);

        $this->assertDatabaseHas('ref_selection_requirements', ['name' => 'Akta Kelahiran']);
        $this->assertDatabaseHas('ref_selection_requirements', ['name' => 'Kartu Keluarga']);
        $this->assertDatabaseHas('ref_selection_requirements', ['name' => 'KTP/SIM']);
        $this->assertDatabaseHas('ref_selection_requirements', ['name' => 'Pasfoto Warna Terbaru']);
        $this->assertDatabaseHas('ref_selection_requirements', ['name' => 'Formulir KIP Kuliah']);
        $this->assertDatabaseHas('ref_selection_requirements', ['name' => 'Ijazah Pendidikan Terakhir']);
    }

    public function test_selection_type_resource_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(SelectionTypeResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jenis Seleksi')
            ->assertSee('Kelulusan?')
            ->assertSee('Wajib Mengikuti?')
            ->assertSee('Menggunakan Ruangan?')
            ->assertSee('Bebas Tes?')
            ->assertSee('CBT?')
            ->assertSee('Upload Berkas Sesuai Jadwal?')
            ->assertSee('SELEKSI ADMINISTRASI');

        $livewire = Livewire::test(ManageSelectionTypes::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'KESEHATAN',
                'name' => 'Tes Kesehatan & Bebas Narkoba',
                'passing_basis' => SelectionPassingBasis::Completeness->value,
                'is_mandatory' => true,
                'uses_room' => false,
                'is_test_free' => true,
                'is_cbt' => false,
                'requires_scheduled_upload' => true,
                'description' => 'Unggah surat keterangan sehat dari rumah sakit.',
            ])
            ->assertHasNoActionErrors();

        $created = RefSelectionType::query()->where('code', 'KESEHATAN')->firstOrFail();
        $this->assertSame(SelectionPassingBasis::Completeness, $created->passing_basis);
        $this->assertTrue($created->is_mandatory);
        $this->assertTrue($created->requires_scheduled_upload);

        $livewire->callTableAction(ViewAction::class, $created)
            ->assertHasNoTableActionErrors();

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'KESEHATAN',
            'name' => 'Tes Kesehatan Lengkap',
            'passing_basis' => SelectionPassingBasis::Score->value,
            'is_mandatory' => false,
            'uses_room' => true,
            'is_test_free' => false,
            'is_cbt' => false,
            'requires_scheduled_upload' => false,
            'description' => 'Pemeriksaan medis langsung di klinik kampus.',
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Tes Kesehatan Lengkap', $created->name);
        $this->assertSame(SelectionPassingBasis::Score, $created->passing_basis);
        $this->assertTrue($created->uses_room);
        $this->assertFalse($created->is_mandatory);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_selection_types', ['id' => $created->getKey()]);
    }

    public function test_selection_composition_resource_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(SelectionCompositionResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Komposisi Seleksi')
            ->assertSee('Tes Keagamaan');

        $livewire = Livewire::test(ManageSelectionCompositions::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '05',
                'name' => 'Tes Wawancara Minat Bakat',
            ])
            ->assertHasNoActionErrors();

        $created = RefSelectionComposition::query()->where('code', '05')->firstOrFail();
        $this->assertSame('Tes Wawancara Minat Bakat', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '05',
            'name' => 'Tes Wawancara & Portofolio',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Tes Wawancara & Portofolio', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_selection_compositions', ['id' => $created->getKey()]);
    }

    public function test_requirement_type_resource_is_system_locked_and_allows_editing_groups(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $prt = RefRequirementType::query()->where('code', 'PRT')->firstOrFail();

        $this->assertFalse(RequirementTypeResource::canCreate());
        $this->assertFalse(RequirementTypeResource::canDelete($prt));
        $this->assertFalse(RequirementTypeResource::canDeleteAny());

        $this->get(RequirementTypeResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jenis Syarat')
            ->assertSee('Kelompok Syarat Seleksi')
            ->assertSee('Portofolio RPL')
            ->assertSee('Pendidikan')
            ->assertSee('Pengalaman Kerja')
            ->assertSee('Sertifikat');

        $livewire = Livewire::test(ManageRequirementTypes::class)
            ->assertOk()
            ->assertActionDoesNotExist(CreateAction::class)
            ->assertTableActionExists(EditAction::class)
            ->assertTableActionDoesNotExist(DeleteAction::class);

        $livewire->callTableAction(EditAction::class, $prt, data: [
            'name' => 'Portofolio RPL Terpadu',
            'requirement_groups' => ['Pendidikan', 'Pengalaman Kerja', 'Sertifikat', 'Publikasi Ilmiah'],
        ])->assertHasNoTableActionErrors();

        $prt->refresh();
        $this->assertSame('PRT', $prt->code);
        $this->assertSame('Portofolio RPL Terpadu', $prt->name);
        $this->assertSame(
            ['Pendidikan', 'Pengalaman Kerja', 'Sertifikat', 'Publikasi Ilmiah'],
            $prt->requirement_groups,
        );
    }

    public function test_selection_requirement_resource_filters_dynamic_groups_and_stage_mappings(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $admType = RefRequirementType::query()->where('code', 'ADM')->firstOrFail();
        $prtType = RefRequirementType::query()->where('code', 'PRT')->firstOrFail();
        $dfuType = RefRequirementType::query()->where('code', 'DFU')->firstOrFail();

        $this->get(SelectionRequirementResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Syarat Seleksi')
            ->assertSee('Kode Syarat')
            ->assertSee('Nama Syarat')
            ->assertSee('Tipe Syarat')
            ->assertSee('Kelompok Syarat')
            ->assertSee('Poin')
            ->assertSee('Daftar Pilihan Syarat')
            ->assertSee('Akta Kelahiran')
            ->assertSee('0,00');

        $livewire = Livewire::test(ManageSelectionRequirements::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'RPL_EXP',
                'name' => 'Lama Pengalaman Kerja Relevan',
                'requirement_input_type' => SelectionRequirementInputType::OptionChoice->value,
                'ref_requirement_type_id' => $prtType->getKey(),
                'requirement_group' => 'Pengalaman Kerja',
                'points' => 25.50,
                'choice_options' => ['1-2 Tahun', '3-5 Tahun', '> 5 Tahun'],
                'stage_mappings' => [
                    (string) $prtType->getKey() => ['enabled' => true, 'is_required' => true],
                    (string) $dfuType->getKey() => ['enabled' => true, 'is_required' => false],
                ],
            ])
            ->assertHasNoActionErrors();

        $created = RefSelectionRequirement::query()->where('code', 'RPL_EXP')->firstOrFail();
        $this->assertSame(SelectionRequirementInputType::OptionChoice, $created->requirement_input_type);
        $this->assertSame('Pengalaman Kerja', $created->requirement_group);
        $this->assertSame('25.50', (string) $created->points);
        $this->assertSame(['1-2 Tahun', '3-5 Tahun', '> 5 Tahun'], $created->choice_options);

        $this->assertDatabaseHas('ref_requirement_type_mappings', [
            'ref_selection_requirement_id' => $created->getKey(),
            'ref_requirement_type_id' => $prtType->getKey(),
            'is_required' => true,
        ]);
        $this->assertDatabaseHas('ref_requirement_type_mappings', [
            'ref_selection_requirement_id' => $created->getKey(),
            'ref_requirement_type_id' => $dfuType->getKey(),
            'is_required' => false,
        ]);

        // Filter by requirement type and input type natively.
        $livewire->filterTable('requirement_input_type', SelectionRequirementInputType::OptionChoice->value)
            ->assertCanSeeTableRecords([$created])
            ->filterTable('requirement_input_type', null)
            ->filterTable('ref_requirement_type_id', (string) $dfuType->getKey())
            ->assertCanSeeTableRecords([$created])
            ->filterTable('ref_requirement_type_id', null);

        $livewire->callTableAction(ViewAction::class, $created)
            ->assertHasNoTableActionErrors();

        // Update input type to TextInput and swap stage mapping to ADM only.
        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'RPL_EXP',
            'name' => 'Ringkasan Pengalaman Kerja',
            'requirement_input_type' => SelectionRequirementInputType::TextInput->value,
            'ref_requirement_type_id' => $prtType->getKey(),
            'requirement_group' => 'Pengalaman Kerja',
            'points' => 30.00,
            'stage_mappings' => [
                (string) $admType->getKey() => ['enabled' => true, 'is_required' => true],
                (string) $prtType->getKey() => ['enabled' => false, 'is_required' => true],
                (string) $dfuType->getKey() => ['enabled' => false, 'is_required' => true],
            ],
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Ringkasan Pengalaman Kerja', $created->name);
        $this->assertSame(SelectionRequirementInputType::TextInput, $created->requirement_input_type);
        $this->assertNull($created->choice_options);
        $this->assertDatabaseHas('ref_requirement_type_mappings', [
            'ref_selection_requirement_id' => $created->getKey(),
            'ref_requirement_type_id' => $admType->getKey(),
            'is_required' => true,
        ]);
        $this->assertDatabaseMissing('ref_requirement_type_mappings', [
            'ref_selection_requirement_id' => $created->getKey(),
            'ref_requirement_type_id' => $prtType->getKey(),
        ]);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_selection_requirements', ['id' => $created->getKey()]);
        $this->assertDatabaseMissing('ref_requirement_type_mappings', ['ref_selection_requirement_id' => $created->getKey()]);
    }

    public function test_school_subject_resource_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(SchoolSubjectResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Mata Pelajaran')
            ->assertSee('Nama Mata Pelajaran')
            ->assertSee('Matematika');

        $livewire = Livewire::test(ManageSchoolSubjects::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'SOS',
                'name' => 'Sosiologi',
            ])
            ->assertHasNoActionErrors();

        $created = RefSchoolSubject::query()->where('code', 'SOS')->firstOrFail();
        $this->assertSame('Sosiologi', $created->name);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'SOS',
            'name' => 'Sosiologi & Antropologi',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Sosiologi & Antropologi', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_school_subjects', ['id' => $created->getKey()]);
    }

    public function test_report_card_assessment_resource_modal_crud(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $physics = RefSchoolSubject::query()->where('code', 'FIS')->firstOrFail();

        $this->get(ReportCardAssessmentResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Penilaian Rapor')
            ->assertSee('Nama Penilaian')
            ->assertSee('Penilaian')
            ->assertSee('Mata Pelajaran')
            ->assertSee('Keterangan')
            ->assertSee('Akreditasi Sekolah')
            ->assertSee('Rerata Nilai Matematika');

        $livewire = Livewire::test(ManageReportCardAssessments::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'RFIS',
                'name' => 'Rerata Nilai Fisika',
                'assessment_category' => ReportCardAssessmentCategory::AverageScore->value,
                'ref_school_subject_id' => $physics->getKey(),
                'scoring_notes' => 'Range Nilai 0 - 100',
            ])
            ->assertHasNoActionErrors();

        $created = RefReportCardAssessment::query()->where('code', 'RFIS')->firstOrFail();
        $this->assertSame(ReportCardAssessmentCategory::AverageScore, $created->assessment_category);
        $this->assertSame($physics->getKey(), $created->ref_school_subject_id);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'RFIS',
            'name' => 'Rerata Nilai Fisika Semester 1-5',
            'assessment_category' => ReportCardAssessmentCategory::AverageScore->value,
            'ref_school_subject_id' => $physics->getKey(),
            'scoring_notes' => "Range Nilai 0 - 100\nMinimal KKM 75",
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Rerata Nilai Fisika Semester 1-5', $created->name);
        $this->assertStringContainsString('Minimal KKM 75', (string) $created->scoring_notes);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_report_card_assessments', ['id' => $created->getKey()]);
    }

    public function test_uat_demo_seeder_is_idempotent_for_selection_references(): void
    {
        $this->seed(UatDemoSeeder::class);
        $this->seed(UatDemoSeeder::class);

        $this->assertSame(5, RefRequirementType::query()->count());
        $this->assertSame(8, RefSelectionType::query()->count());
        $this->assertSame(4, RefSelectionComposition::query()->count());
        $this->assertSame(7, RefSchoolSubject::query()->count());
        $this->assertSame(7, RefReportCardAssessment::query()->count());
        $this->assertSame(7, RefSelectionRequirement::query()->count());
        $this->assertDatabaseHas('ref_selection_requirements', ['code' => 'UKT_INC']);
    }
}

