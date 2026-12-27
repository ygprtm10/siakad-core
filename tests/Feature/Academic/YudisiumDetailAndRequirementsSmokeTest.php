<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\EditYudisiumParticipant;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\ListYudisiumParticipants;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\ViewYudisiumParticipant;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\ViewYudisiumParticipantHistory;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages\CreateYudisiumPeriodRequirement;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages\EditYudisiumPeriodRequirement;
use App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages\ListYudisiumPeriodRequirements;
use App\Filament\Academic\Resources\YudisiumRequirements\Pages\ListYudisiumRequirements;
use App\Filament\Academic\Resources\YudisiumRequirements\YudisiumRequirementResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationHistory;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Academic\YudisiumPeriodRequirement;
use App\Models\Academic\YudisiumPisnImportLog;
use App\Models\Academic\YudisiumRequirement;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\StudyProgramSettingService;
use App\Services\Academic\YudisiumParticipantService;
use App\Services\Academic\YudisiumRequirementService;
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
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY:
 * 1. Daftar Yudisium Detail, Edit, Histori Perubahan, and Periksa Status Upload PISN modal + audit log
 * 2. Syarat Yudisium (ms-syaratwisuda): CRUD + protected system defaults KTP (Default) & Pas Foto (Default)
 * 3. Syarat Yudisium Per Prodi (list-syaratperiodeyudisium): List, Lihat Semua modal, View, Create & Edit Table Repeater, Delete.
 */
class YudisiumDetailAndRequirementsSmokeTest extends TestCase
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
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Yudisium Detail Admin',
                'username' => 'test_yudisium_detail_admin',
                'email' => 'test_yudisium_detail_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_daftar_yudisium_detail_edit_histori_and_pisn_import_log(): void
    {
        $activePeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();

        /** @var YudisiumApplication $participant */
        $participant = YudisiumApplication::query()
            ->with('student')
            ->where('is_participant', true)
            ->where('yudisium_period_id', (int) $activePeriod->getKey())
            ->firstOrFail();

        // 1. List page exposes solid Detail action & Periksa Status Upload PISN empty state initially
        $listComponent = Livewire::test(ListYudisiumParticipants::class)
            ->assertOk()
            ->assertTableActionExists('view')
            ->assertTableActionVisible('view', $participant)
            ->assertActionVisible('checkPisnUploadStatus')
            ->mountAction('checkPisnUploadStatus')
            ->assertActionMounted('checkPisnUploadStatus');

        $mountedEmpty = $listComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedEmpty);
        $this->assertSame('Daftar Proses Impor PISN', (string) $mountedEmpty->getModalHeading());
        $emptyHtml = $mountedEmpty->getModalContent()?->render() ?? '';
        $this->assertStringContainsString('Tidak ada proses import PISN yang sedang berjalan', $emptyHtml);
        $listComponent->unmountAction();

        // 2. Detail, Edit, and Histori routes all return HTTP 200
        $this->get("/academic/list-yudisium/{$participant->getKey()}")
            ->assertOk()
            ->assertSee('Data Yudisium')
            ->assertSee('Detail Mahasiswa Peserta Yudisium')
            ->assertSee('Histori Perubahan')
            ->assertSee('Ijazah Sudah Diambil?');

        $this->get("/academic/list-yudisium/{$participant->getKey()}/edit")
            ->assertOk()
            ->assertSee('Data Yudisium')
            ->assertSee('Ijazah Sudah Diambil?')
            ->assertSee('Tgl. Pengambilan Ijazah');

        $this->get("/academic/list-yudisium/{$participant->getKey()}/histori")
            ->assertOk()
            ->assertSee('Histori Yudisium')
            ->assertSee('Data Histori Yudisium')
            ->assertSee('Kembali ke Data Yudisium')
            ->assertSee('Tampilkan Semua');

        // Verify ViewYudisiumParticipant header actions are registered & visible
        Livewire::test(ViewYudisiumParticipant::class, ['record' => $participant->getKey()])
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('createNew')
            ->assertActionVisible('edit')
            ->assertActionVisible('delete')
            ->assertActionVisible('history');

        // 3. Edit participant: check Ijazah Sudah Diambil? + set Tgl. Pengambilan Ijazah -> logs history
        Livewire::test(EditYudisiumParticipant::class, ['record' => $participant->getKey()])
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('save')
            ->assertActionVisible('cancelEdit')
            ->assertActionVisible('delete')
            ->assertActionVisible('history')
            ->fillForm([
                'yudisium_period_id' => (int) $activePeriod->getKey(),
                'diploma_number' => 'IJZ-EDIT-2026-001',
                'is_diploma_collected' => true,
                'diploma_collected_at' => '2026-10-25',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $participant->refresh();
        $this->assertTrue((bool) $participant->is_diploma_collected);
        $this->assertSame('2026-10-25', $participant->diploma_collected_at?->toDateString());
        $this->assertSame('IJZ-EDIT-2026-001', $participant->diploma_number);

        $editHistory = YudisiumApplicationHistory::query()
            ->where('yudisium_application_id', (int) $participant->getKey())
            ->where('action_label', YudisiumApplicationHistory::ACTION_UPDATE)
            ->latest('id')
            ->first();

        $this->assertInstanceOf(YudisiumApplicationHistory::class, $editHistory);

        // Verify history row renders on ViewYudisiumParticipantHistory & Tampilkan Semua toggles cleanly
        Livewire::test(ViewYudisiumParticipantHistory::class, ['record' => $participant->getKey()])
            ->assertOk()
            ->assertCanSeeTableRecords([$editHistory])
            ->set('showAll', true)
            ->assertCanSeeTableRecords([$editHistory]);

        // 4. Running importPisnFromExcel records a YudisiumPisnImportLog row visible in Periksa Status Upload PISN
        $tmpFile = tempnam(sys_get_temp_dir(), 'pisn_log_').'.xlsx';
        $sheet = new Spreadsheet();
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Format Isian');
        foreach (YudisiumParticipantService::PISN_TEMPLATE_HEADERS as $idx => $header) {
            $ws->setCellValue([$idx + 1, 1], $header);
        }
        $ws->setCellValue([1, 2], (string) $participant->student->nim);
        $ws->setCellValue([2, 2], (string) $participant->student->full_name);
        $ws->setCellValue([10, 2], 'PISN-AUDIT-20260099');
        (new Xlsx($sheet))->save($tmpFile);
        $sheet->disconnectWorksheets();

        try {
            $result = app(YudisiumParticipantService::class)->importPisnFromExcel(
                $tmpFile,
                (int) $activePeriod->getKey(),
                null,
            );
            $this->assertSame(1, $result['updated']);
        } finally {
            @unlink($tmpFile);
        }

        $log = YudisiumPisnImportLog::query()->latest('id')->first();
        $this->assertInstanceOf(YudisiumPisnImportLog::class, $log);
        $this->assertSame(1, (int) $log->total_rows);
        $this->assertSame(1, (int) $log->success_count);
        $this->assertSame(0, (int) $log->failed_count);
        $this->assertSame(YudisiumPisnImportLog::STATUS_COMPLETED, $log->status);

        $pisnHistory = YudisiumApplicationHistory::query()
            ->where('yudisium_application_id', (int) $participant->getKey())
            ->where('action_label', YudisiumApplicationHistory::ACTION_IMPORT_PISN)
            ->first();
        $this->assertInstanceOf(YudisiumApplicationHistory::class, $pisnHistory);

        // Open Periksa Status Upload PISN modal again -> displays logged import row
        $loggedComponent = Livewire::test(ListYudisiumParticipants::class)
            ->mountAction('checkPisnUploadStatus')
            ->assertActionMounted('checkPisnUploadStatus');

        $mountedLogged = $loggedComponent->instance()->getMountedAction();
        $loggedHtml = $mountedLogged?->getModalContent()?->render() ?? '';
        $this->assertStringContainsString('Import PISN selesai', $loggedHtml);
        $this->assertStringNotContainsString('Tidak ada proses import PISN yang sedang berjalan', $loggedHtml);
    }

    public function test_syarat_yudisium_crud_and_system_default_protection(): void
    {
        $this->get('/academic/ms-syaratwisuda')
            ->assertOk()
            ->assertSee('Syarat Yudisium')
            ->assertSee('KTP (Default)')
            ->assertSee('Pas Foto (Default)');

        $ktpDefault = YudisiumRequirement::query()->where('name', 'KTP (Default)')->firstOrFail();
        $photoDefault = YudisiumRequirement::query()->where('name', 'Pas Foto (Default)')->firstOrFail();

        $this->assertTrue((bool) $ktpDefault->is_system_default);
        $this->assertTrue((bool) $photoDefault->is_system_default);
        $this->assertFalse(YudisiumRequirementResource::canEdit($ktpDefault));
        $this->assertFalse(YudisiumRequirementResource::canDelete($ktpDefault));
        $this->assertFalse(YudisiumRequirementResource::canEdit($photoDefault));
        $this->assertFalse(YudisiumRequirementResource::canDelete($photoDefault));

        // Verify protected rows hide Edit & Delete row actions
        Livewire::test(ListYudisiumRequirements::class)
            ->assertOk()
            ->assertTableActionHidden('edit', $ktpDefault)
            ->assertTableActionHidden('delete', $ktpDefault)
            ->assertTableActionHidden('edit', $photoDefault)
            ->assertTableActionHidden('delete', $photoDefault)
            ->callAction('create', data: [
                'name' => 'Sertifikat TOEFL / Kemampuan Bahasa',
                'description' => 'Skor minimal 450 dari lembaga bahasa resmi.',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $created = YudisiumRequirement::query()
            ->where('name', 'Sertifikat TOEFL / Kemampuan Bahasa')
            ->firstOrFail();
        $this->assertFalse((bool) $created->is_system_default);
        $this->assertTrue((bool) $created->is_active);

        Livewire::test(ListYudisiumRequirements::class)
            ->assertTableActionVisible('edit', $created)
            ->assertTableActionVisible('delete', $created)
            ->callTableAction('edit', $created, data: [
                'name' => 'Sertifikat TOEFL Resmi',
                'description' => 'Skor minimal 475.',
                'is_active' => true,
            ])
            ->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Sertifikat TOEFL Resmi', $created->name);
        $this->assertSame('Skor minimal 475.', $created->description);

        Livewire::test(ListYudisiumRequirements::class)
            ->callTableAction('delete', $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('yudisium_requirements', ['id' => $created->getKey()]);
    }

    public function test_syarat_yudisium_per_prodi_list_modal_view_and_table_repeater_crud(): void
    {
        $seededSetting = YudisiumPeriodRequirement::query()
            ->with(['academicPeriod', 'items.requirement'])
            ->firstOrFail();

        $this->assertGreaterThanOrEqual(11, $seededSetting->items->count());

        // 1. All 4 routes return HTTP 200
        $this->get('/academic/list-syaratperiodeyudisium')
            ->assertOk()
            ->assertSee('Syarat Yudisium Per Prodi')
            ->assertSee('Tambah Pengaturan Syarat')
            ->assertSee($seededSetting->unit_label)
            ->assertSee('Lihat Semua');

        $this->get('/academic/list-syaratperiodeyudisium/tambah')
            ->assertOk()
            ->assertSee('Data Pengaturan Periode Yudisium Per Prodi')
            ->assertSee('Tambah Syarat');

        $this->get("/academic/list-syaratperiodeyudisium/{$seededSetting->getKey()}")
            ->assertOk()
            ->assertSee('Data Pengaturan Periode Yudisium Per Prodi')
            ->assertSee($seededSetting->unit_label)
            ->assertSee('KTP (Default)')
            ->assertSee('File Skripsi Final')
            ->assertSee('/academic/ms-syaratwisuda');

        $this->get("/academic/list-syaratperiodeyudisium/{$seededSetting->getKey()}/edit")
            ->assertOk()
            ->assertSee('Data Pengaturan Periode Yudisium Per Prodi')
            ->assertSee('Tambah Syarat');

        // 2. Lihat Semua modal renders all requirement items and Ubah Syarat button
        $listComponent = Livewire::test(ListYudisiumPeriodRequirements::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$seededSetting])
            ->mountTableAction('viewAllRequirements', $seededSetting);

        $mountedModal = $listComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedModal);
        $this->assertSame('viewAllRequirements', $mountedModal->getName());
        $this->assertSame('Detail Syarat Yudisium '.$seededSetting->unit_label, (string) $mountedModal->getModalHeading());
        $modalHtml = $mountedModal->getModalContent()?->render() ?? '';
        $this->assertStringContainsString('KTP (Default)', $modalHtml);
        $this->assertStringContainsString('Pas Foto (Default)', $modalHtml);
        $this->assertStringContainsString('File Skripsi Final', $modalHtml);
        $listComponent->unmountAction();

        // 3. Create a Study Program specific setting via Table Repeater
        $activePeriod = AcademicPeriod::query()->where('code', '20261')->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->firstOrFail();

        $program = StudyProgram::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $programUnitKey = StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
            (int) $program->getKey(),
        );

        $ktpReq = YudisiumRequirement::query()->where('name', 'KTP (Default)')->firstOrFail();
        $photoReq = YudisiumRequirement::query()->where('name', 'Pas Foto (Default)')->firstOrFail();
        $thesisReq = YudisiumRequirement::query()->where('name', 'File Skripsi Final')->firstOrFail();

        Livewire::test(CreateYudisiumPeriodRequirement::class)
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('save')
            ->assertActionVisible('cancel')
            ->fillForm([
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'unit_key' => $programUnitKey,
                'items' => [
                    [
                        'yudisium_requirement_id' => (int) $ktpReq->getKey(),
                        'requires_upload' => true,
                        'is_required' => true,
                    ],
                    [
                        'yudisium_requirement_id' => (int) $thesisReq->getKey(),
                        'requires_upload' => true,
                        'is_required' => false,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $createdSetting = YudisiumPeriodRequirement::query()
            ->with('items')
            ->where('ref_academic_period_id', (int) $activePeriod->getKey())
            ->where('unit_key', $programUnitKey)
            ->firstOrFail();

        $this->assertCount(2, $createdSetting->items);

        // Verify effective student resolution prefers Prodi-specific setting over University default
        $effective = app(YudisiumRequirementService::class)
            ->resolveEffectiveRequirementsForStudent((int) $activePeriod->getKey(), (int) $program->getKey());
        $this->assertCount(2, $effective);
        $this->assertSame((int) $ktpReq->getKey(), (int) $effective->first()->getKey());

        // 4. Edit the Prodi setting via Table Repeater to add Pas Foto (Default)
        Livewire::test(EditYudisiumPeriodRequirement::class, ['record' => $createdSetting->getKey()])
            ->assertOk()
            ->fillForm([
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'unit_key' => $programUnitKey,
                'items' => [
                    [
                        'yudisium_requirement_id' => (int) $ktpReq->getKey(),
                        'requires_upload' => true,
                        'is_required' => true,
                    ],
                    [
                        'yudisium_requirement_id' => (int) $photoReq->getKey(),
                        'requires_upload' => true,
                        'is_required' => true,
                    ],
                    [
                        'yudisium_requirement_id' => (int) $thesisReq->getKey(),
                        'requires_upload' => false,
                        'is_required' => false,
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $createdSetting->refresh();
        $this->assertCount(3, $createdSetting->items()->get());

        // 5. Delete the Prodi setting cleanly via List page row action
        Livewire::test(ListYudisiumPeriodRequirements::class)
            ->callTableAction('delete', $createdSetting)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('yudisium_period_requirements', ['id' => $createdSetting->getKey()]);
    }
}
