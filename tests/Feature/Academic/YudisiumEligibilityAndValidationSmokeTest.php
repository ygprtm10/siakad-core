<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\YudisiumEligibilities\Pages\ListYudisiumEligibilities;
use App\Filament\Academic\Resources\YudisiumValidations\Pages\ListYudisiumValidations;
use App\Filament\Academic\Resources\YudisiumValidations\Pages\ViewYudisiumApplication;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationDocument;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Academic\YudisiumRequirement;
use App\Models\User;
use App\Services\Academic\YudisiumService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\YudisiumEligibilityAndValidationSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik Perkuliahan > Data Yudisium:
 * 1. Eligible / Pengajuan Yudisium (list-eligibleyudisium, recap modal, bulk add, single + modal, rep-eligibleyudisium)
 * 2. Validasi Pengajuan Yudisium (list-validasiyudisium, bulk Setujui & Batalkan Setujui with dynamic student list)
 * 3. Detail Berkas Pengajuan Yudisium (list-validasiyudisium/{record}, 4 verification statuses, revision notes, file updates).
 */
class YudisiumEligibilityAndValidationSmokeTest extends TestCase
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
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Yudisium Admin',
                'username' => 'test_yudisium_admin',
                'email' => 'test_yudisium_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_eligible_yudisium_page_print_report_recap_bulk_add_and_single_modal(): void
    {
        $activePeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();
        $pastPeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20252')->firstOrFail();
        $requirementCount = YudisiumRequirement::query()->where('is_active', true)->count();
        $this->assertSame(9, $requirementCount);

        // 1. HTTP 200 on Eligible / Pengajuan Yudisium list page
        $this->get('/academic/list-eligibleyudisium')
            ->assertOk()
            ->assertSee('Eligible Yudisium')
            ->assertSee('Daftar Mahasiswa Eligible Yudisium')
            ->assertSee('Tampilkan Rekapitulasi')
            ->assertSee('Cetak');

        // 2. HTTP 200 on printable A4 report (/academic/rep-eligibleyudisium) with panel: 'academic' back URL
        $this->get('/academic/rep-eligibleyudisium?eligibility_status=eligible')
            ->assertOk()
            ->assertSee('MAHASISWA ELIGIBLE YUDISIUM')
            ->assertSee('/academic/list-eligibleyudisium');

        // 3. Recap data computes cleanly and recap modal opens cleanly
        $recap = app(YudisiumService::class)->buildEligibilityRecapitulation([]);
        $this->assertGreaterThanOrEqual(2, $recap['total_eligible']);
        $this->assertNotEmpty($recap['rows']);

        $recapComponent = Livewire::test(ListYudisiumEligibilities::class)
            ->assertOk()
            ->mountAction('showRecap')
            ->assertActionMounted('showRecap');

        $mountedRecap = $recapComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedRecap);
        $this->assertSame('Rekapitulasi Mahasiswa Eligible Yudisium', (string) $mountedRecap->getModalHeading());
        $recapModalHtml = $mountedRecap->getModalContent()?->render() ?? '';
        $this->assertStringContainsString('Program Studi', $recapModalHtml);
        $this->assertStringContainsString('Jumlah Eligible', $recapModalHtml);
        $recapComponent->unmountAction();

        // 4. Bulk add creates YudisiumApplication + 9 requirement document rows cleanly
        $unregisteredStudents = Student::query()
            ->withoutUnitScope()
            ->whereDoesntHave('yudisiumApplications', static fn ($q) => $q->where('yudisium_period_id', $activePeriod->getKey()))
            ->orderBy('id')
            ->limit(2)
            ->get();

        $this->assertCount(2, $unregisteredStudents);

        Livewire::test(ListYudisiumEligibilities::class)
            ->callTableBulkAction('bulk_add_yudisium', $unregisteredStudents, data: [
                'yudisium_period_id' => $activePeriod->getKey(),
            ])
            ->assertHasNoTableBulkActionErrors();

        foreach ($unregisteredStudents as $student) {
            $app = YudisiumApplication::query()
                ->where('student_id', $student->getKey())
                ->where('yudisium_period_id', $activePeriod->getKey())
                ->first();

            $this->assertInstanceOf(YudisiumApplication::class, $app);
            $this->assertSame(9, $app->documents()->count());
        }

        // 5. Row "+" modal registers a student cleanly into a period
        $targetStudent = Student::query()
            ->withoutUnitScope()
            ->whereDoesntHave('yudisiumApplications', static fn ($q) => $q->where('yudisium_period_id', $pastPeriod->getKey()))
            ->orderBy('id')
            ->firstOrFail();

        Livewire::test(ListYudisiumEligibilities::class)
            ->callTableAction('add_to_yudisium', $targetStudent, data: [
                'yudisium_period_id' => $pastPeriod->getKey(),
            ])
            ->assertHasNoTableActionErrors();

        $singleApp = YudisiumApplication::query()
            ->where('student_id', $targetStudent->getKey())
            ->where('yudisium_period_id', $pastPeriod->getKey())
            ->first();

        $this->assertInstanceOf(YudisiumApplication::class, $singleApp);
        $this->assertSame(9, $singleApp->documents()->count());
    }

    public function test_validasi_pengajuan_yudisium_list_and_bulk_approve_and_cancel_actions(): void
    {
        // 1. HTTP 200 on Validasi Pengajuan Yudisium list page
        $this->get('/academic/list-validasiyudisium')
            ->assertOk()
            ->assertSee('Validasi Pengajuan Yudisium')
            ->assertSee('Mahasiswa yang mendaftar pengajuan yudisium')
            ->assertSee('Tambah Pengajuan Yudisium');

        $applications = YudisiumApplication::query()
            ->with('student')
            ->where('is_participant', false)
            ->orderBy('id')
            ->limit(2)
            ->get();

        $this->assertNotEmpty($applications);
        $firstStudentName = (string) $applications->first()->student->full_name;

        // 2. Mount & execute toolbar bulk Setujui (verify exact confirmation copy + student name)
        $approveComponent = Livewire::test(ListYudisiumValidations::class)
            ->selectTableRecords($applications->pluck('id')->all())
            ->mountTableBulkAction('approve_selected', $applications)
            ->assertTableBulkActionMounted('approve_selected');

        $mountedApprove = $approveComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedApprove);
        $this->assertSame(
            'Apakah Anda yakin ingin memvalidasi pengajuan yudisium dari mahasiswa berikut?',
            (string) $mountedApprove->getModalDescription(),
        );
        $approveModalHtml = $mountedApprove->getModalContent()?->render() ?? '';
        $this->assertStringContainsString($firstStudentName, $approveModalHtml);

        $approveComponent
            ->callMountedTableBulkAction()
            ->assertHasNoTableBulkActionErrors();

        foreach ($applications as $app) {
            $app->refresh();
            $this->assertSame(YudisiumApplication::STATUS_APPROVED, $app->verification_status);
            $this->assertTrue($app->is_participant);
            $this->assertNotNull($app->approved_at);
        }

        // 3. Mount & execute toolbar bulk Batalkan Setujui (verify exact confirmation copy + student name)
        $cancelComponent = Livewire::test(ListYudisiumValidations::class)
            ->selectTableRecords($applications->pluck('id')->all())
            ->mountTableBulkAction('cancel_approval_selected', $applications)
            ->assertTableBulkActionMounted('cancel_approval_selected');

        $mountedCancel = $cancelComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedCancel);
        $this->assertSame(
            'Apakah Anda yakin ingin membatalkan validasi pengajuan yudisium dari mahasiswa berikut?',
            (string) $mountedCancel->getModalDescription(),
        );
        $cancelModalHtml = $mountedCancel->getModalContent()?->render() ?? '';
        $this->assertStringContainsString($firstStudentName, $cancelModalHtml);

        $cancelComponent
            ->callMountedTableBulkAction()
            ->assertHasNoTableBulkActionErrors();

        foreach ($applications as $app) {
            $app->refresh();
            $this->assertSame(YudisiumApplication::STATUS_PENDING_VERIFICATION, $app->verification_status);
            $this->assertFalse($app->is_participant);
            $this->assertNull($app->approved_at);
        }
    }

    public function test_detail_berkas_pengajuan_yudisium_updates_document_and_identity_verification_and_files(): void
    {
        Storage::fake('public');

        $approvedParticipantApp = YudisiumApplication::query()
            ->where('is_participant', true)
            ->firstOrFail();

        // 1. HTTP 200 on Detail Berkas Pengajuan Yudisium with participant warning callout visible
        $this->get("/academic/list-validasiyudisium/{$approvedParticipantApp->getKey()}")
            ->assertOk()
            ->assertSee('Detail Berkas Pengajuan Yudisium')
            ->assertSee('Mahasiswa sudah menjadi peserta yudisium. Pengubahan periode yudisium hanya dapat dilakukan di Daftar Yudisium.')
            ->assertSee('Berkas Persyaratan Yudisium')
            ->assertSee('Upload KTP dan Pas Foto');

        /** @var YudisiumApplication $application */
        $application = YudisiumApplication::query()
            ->where('is_participant', false)
            ->with('documents')
            ->firstOrFail();

        $docs = $application->documents()->orderBy('id')->get()->values();
        $this->assertCount(9, $docs);

        // 2. Test updating across all 4 verification statuses (draft, pending_verification, needs_revision, approved) + revision notes
        $component = Livewire::test(ViewYudisiumApplication::class, ['record' => $application->getKey()])
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('save')
            ->set("documentForms.{$docs[0]->getKey()}.verification_status", YudisiumApplication::STATUS_DRAFT)
            ->set("documentForms.{$docs[1]->getKey()}.verification_status", YudisiumApplication::STATUS_PENDING_VERIFICATION)
            ->set("documentForms.{$docs[2]->getKey()}.verification_status", YudisiumApplication::STATUS_NEEDS_REVISION)
            ->set("documentForms.{$docs[2]->getKey()}.revision_notes", 'Mohon unggah ulang scan dengan resolusi lebih jelas.')
            ->set("documentForms.{$docs[3]->getKey()}.verification_status", YudisiumApplication::STATUS_APPROVED)
            ->set('identityForms.ktp_verification_status', YudisiumApplication::STATUS_PENDING_VERIFICATION)
            ->set('identityForms.photo_verification_status', YudisiumApplication::STATUS_APPROVED)
            ->call('saveVerification');

        $component->assertHasNoErrors();

        $this->assertSame(YudisiumApplication::STATUS_DRAFT, $docs[0]->fresh()->verification_status);
        $this->assertSame(YudisiumApplication::STATUS_PENDING_VERIFICATION, $docs[1]->fresh()->verification_status);
        $this->assertSame(YudisiumApplication::STATUS_NEEDS_REVISION, $docs[2]->fresh()->verification_status);
        $this->assertSame('Mohon unggah ulang scan dengan resolusi lebih jelas.', $docs[2]->fresh()->revision_notes);
        $this->assertSame(YudisiumApplication::STATUS_APPROVED, $docs[3]->fresh()->verification_status);

        $application->refresh();
        $this->assertSame(YudisiumApplication::STATUS_NEEDS_REVISION, $application->verification_status);
        $this->assertSame(YudisiumApplication::STATUS_PENDING_VERIFICATION, $application->ktp_verification_status);
        $this->assertSame(YudisiumApplication::STATUS_APPROVED, $application->photo_verification_status);

        // 3. Approving all required documents + KTP + Photo promotes application to approved participant
        $allApprovedComponent = Livewire::test(ViewYudisiumApplication::class, ['record' => $application->getKey()]);
        foreach ($docs as $doc) {
            $allApprovedComponent->set("documentForms.{$doc->getKey()}.verification_status", YudisiumApplication::STATUS_APPROVED);
        }
        $allApprovedComponent
            ->set('identityForms.ktp_verification_status', YudisiumApplication::STATUS_APPROVED)
            ->set('identityForms.photo_verification_status', YudisiumApplication::STATUS_APPROVED)
            ->call('saveVerification')
            ->assertHasNoErrors();

        $application->refresh();
        $this->assertSame(YudisiumApplication::STATUS_APPROVED, $application->verification_status);
        $this->assertTrue($application->is_participant);
        $this->assertNotNull($application->approved_at);

        // 4. Test document & identity file update + deletion timestamp/storage cleanup via service & modal actions
        Storage::disk('public')->put('yudisium-documents/sample-doc.pdf', 'dummy pdf');
        Storage::disk('public')->put('yudisium-identity/sample-ktp.jpg', 'dummy jpg');
        Storage::disk('public')->put('yudisium-identity/sample-photo.jpg', 'dummy jpg');

        $service = app(YudisiumService::class);
        /** @var YudisiumApplicationDocument $firstDoc */
        $firstDoc = $docs[0]->fresh();
        $service->updateDocumentFile($firstDoc, 'yudisium-documents/sample-doc.pdf', 'bukti-jurnal.pdf');
        $service->updateIdentityFile($application, 'ktp', 'yudisium-identity/sample-ktp.jpg');
        $service->updateIdentityFile($application, 'photo', 'yudisium-identity/sample-photo.jpg');

        $firstDoc->refresh();
        $application->refresh();
        $this->assertSame('yudisium-documents/sample-doc.pdf', $firstDoc->file_path);
        $this->assertSame('bukti-jurnal.pdf', $firstDoc->original_filename);
        $this->assertNotNull($firstDoc->file_updated_at);
        $this->assertSame('yudisium-identity/sample-ktp.jpg', $application->ktp_file_path);
        $this->assertNotNull($application->ktp_updated_at);
        $this->assertSame('yudisium-identity/sample-photo.jpg', $application->photo_file_path);
        $this->assertNotNull($application->photo_updated_at);

        // Delete document & KTP file via native Filament confirmation actions
        Livewire::test(ViewYudisiumApplication::class, ['record' => $application->getKey()])
            ->callAction('deleteDocumentFile', arguments: ['documentId' => $firstDoc->getKey()])
            ->callAction('deleteIdentityFile', arguments: ['type' => 'ktp'])
            ->assertHasNoActionErrors();

        $this->assertNull($firstDoc->fresh()->file_path);
        $this->assertNull($application->fresh()->ktp_file_path);
        Storage::disk('public')->assertMissing('yudisium-documents/sample-doc.pdf');
        Storage::disk('public')->assertMissing('yudisium-identity/sample-ktp.jpg');
    }
}
