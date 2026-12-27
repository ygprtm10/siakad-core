<?php

namespace Tests\Feature\Academic;

use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\StudentDiplomaReportPage;
use App\Filament\Academic\Pages\Reports\StudentTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\YudisiumListReportPage;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\CreateYudisiumParticipant;
use App\Filament\Academic\Resources\YudisiumParticipants\Pages\ListYudisiumParticipants;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\User;
use App\Services\Academic\YudisiumParticipantService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\YudisiumEligibilityAndValidationSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

/**
 * Targeted single-file smoke test for SIM Akademik:
 * 1. Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta (list-yudisium & tambah)
 *    - Auto-graduation rule when No. SK Yudisium + Tgl. SK Yudisium + Tgl. Keluar are all filled
 *    - ONLY solid red Hapus row action exists (no Detail/View/Edit yet)
 *    - PISN Excel template (1-sheet 12 cols) + PISN-only import
 *    - Yudisium Excel template (2-sheet 15 cols + Daftar Periode Yudisium) + Yudisium upsert import
 *    - Graduate photo ZIP generation & authenticated download
 * 2. 3 new report filter pages & authenticated print/export endpoints:
 *    - Laporan > Tingkat Akhir > Daftar Yudisium (repp-yudisium -> rep-yudisium HTML + Excel)
 *    - Laporan > Mahasiswa > Transkrip Mahasiswa (repp-transkrip -> rep-transkrip)
 *    - Laporan > Mahasiswa > Ijazah Mahasiswa (repp-ijazah -> rep-ijazah)
 */
class YudisiumParticipantsAndReportsSmokeTest extends TestCase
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
                'name' => 'Test Yudisium Participant Admin',
                'username' => 'test_yudisium_part_admin',
                'email' => 'test_yudisium_part_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_daftar_yudisium_list_create_auto_graduate_and_only_delete_row_action(): void
    {
        $activePeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();

        $existingParticipants = YudisiumApplication::query()
            ->where('is_participant', true)
            ->get();
        $this->assertGreaterThanOrEqual(3, $existingParticipants->count());

        $nonParticipant = YudisiumApplication::query()
            ->where('is_participant', false)
            ->firstOrFail();

        // 1. GET List & Create pages return 200 with expected Indonesian headings & callouts
        $this->get('/academic/list-yudisium')
            ->assertOk()
            ->assertSee('Daftar Yudisium')
            ->assertSee('Daftar Mahasiswa Terdaftar Yudisium')
            ->assertSee('Import PISN')
            ->assertSee('Import Yudisium')
            ->assertSee('Download Foto Mahasiswa Lulus');

        $this->get('/academic/list-yudisium/tambah')
            ->assertOk()
            ->assertSee('Data Yudisium')
            ->assertSee('Detail Mahasiswa Peserta Yudisium')
            ->assertSee('No. SK Yudisium')
            ->assertSee('No. Ijazah Nasional (PISN/Sertifikat Profesi)');

        // 2. Verify list table shows only participants and ONLY Delete row action (no view/edit)
        $firstParticipant = $existingParticipants->first();
        Livewire::test(ListYudisiumParticipants::class)
            ->assertOk()
            ->assertCanSeeTableRecords($existingParticipants)
            ->assertCanNotSeeTableRecords([$nonParticipant])
            ->assertTableActionExists('delete')
            ->assertTableActionDoesNotExist('view')
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionVisible('delete', $firstParticipant);

        // 3. Create participant with all 3 graduation fields filled -> student auto-graduates!
        /** @var Student $targetStudent */
        $targetStudent = Student::query()
            ->withoutUnitScope()
            ->whereDoesntHave('yudisiumApplications', static fn ($q) => $q->where('yudisium_period_id', $activePeriod->getKey()))
            ->first()
            ?? $nonParticipant->student;

        $targetStudent->status = StudentStatus::Active;
        $targetStudent->gpa = 3.65;
        $targetStudent->current_semester = 8;
        $targetStudent->save();

        Livewire::test(CreateYudisiumParticipant::class)
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('save')
            ->fillForm([
                'student_id' => (int) $targetStudent->getKey(),
                'yudisium_period_id' => (int) $activePeriod->getKey(),
                'graduation_date' => '2026-09-30',
                'sk_date' => '2026-09-25',
                'sk_number' => 'SK-YUD/AUTO/2026',
                'diploma_date' => '2026-10-01',
                'diploma_number' => 'IJZ-2026-001',
                'transcript_date' => '2026-10-01',
                'transcript_number' => 'TRK-2026-001',
                'skpi_number' => 'SKPI-2026-001',
                'skpi_date' => '2026-10-01',
                'pisn_number' => '',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = YudisiumApplication::query()
            ->where('student_id', (int) $targetStudent->getKey())
            ->where('yudisium_period_id', (int) $activePeriod->getKey())
            ->firstOrFail();

        $this->assertTrue((bool) $created->is_participant);
        $this->assertSame('SK-YUD/AUTO/2026', $created->sk_number);
        $this->assertSame('IJZ-2026-001', $created->diploma_number);
        $this->assertNull($created->pisn_number);
        $this->assertNotEmpty($created->graduation_predicate);

        $freshStudent = $targetStudent->fresh();
        $this->assertSame(StudentStatus::Graduated, $freshStudent->status);
        $this->assertSame(StudentStatusCode::Graduated, $freshStudent->status_code);
    }

    public function test_excel_templates_and_imports_for_pisn_and_yudisium(): void
    {
        $service = app(YudisiumParticipantService::class);
        $activePeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();

        /** @var YudisiumApplication $participant */
        $participant = YudisiumApplication::query()
            ->with('student')
            ->where('is_participant', true)
            ->where('yudisium_period_id', (int) $activePeriod->getKey())
            ->firstOrFail();

        $participant->update([
            'sk_number' => 'SK-KEEP-001',
            'diploma_number' => 'IJZ-KEEP-001',
            'pisn_number' => null,
        ]);

        // 1. Download PISN Template -> verify 200 & exact 1-sheet 12 columns
        $pisnResponse = $this->get('/academic/yudisium/template-pisn?yudisium_period_id='.$activePeriod->getKey());
        $pisnResponse->assertOk();
        $pisnContent = $pisnResponse->streamedContent();
        $this->assertNotEmpty($pisnContent);

        $tmpPisnTemplate = tempnam(sys_get_temp_dir(), 'pisn_tpl_').'.xlsx';
        file_put_contents($tmpPisnTemplate, $pisnContent);

        try {
            $loaded = IOFactory::load($tmpPisnTemplate);
            $this->assertSame(1, $loaded->getSheetCount());
            $sheet = $loaded->getSheetByName('Format Isian');
            $this->assertNotNull($sheet);

            $actualHeaders = [];
            for ($col = 1; $col <= 12; $col++) {
                $actualHeaders[] = (string) $sheet->getCell([$col, 1])->getValue();
            }
            $this->assertSame(YudisiumParticipantService::PISN_TEMPLATE_HEADERS, $actualHeaders);
            $loaded->disconnectWorksheets();
        } finally {
            @unlink($tmpPisnTemplate);
        }

        // 2. Import synthetic PISN .xlsx -> updates ONLY pisn_number on matched participant
        $tmpPisnImport = tempnam(sys_get_temp_dir(), 'pisn_imp_').'.xlsx';
        $pisnSheet = new Spreadsheet();
        $ws = $pisnSheet->getActiveSheet();
        $ws->setTitle('Format Isian');
        foreach (YudisiumParticipantService::PISN_TEMPLATE_HEADERS as $idx => $h) {
            $ws->setCellValue([$idx + 1, 1], $h);
        }
        $ws->setCellValue([1, 2], (string) $participant->student->nim);
        $ws->setCellValue([2, 2], (string) $participant->student->full_name);
        $ws->setCellValue([5, 2], 'SK-SHOULD-NOT-OVERWRITE');
        $ws->setCellValue([7, 2], 'IJZ-SHOULD-NOT-OVERWRITE');
        $ws->setCellValue([10, 2], 'PISN-2026-99887766');
        (new Xlsx($pisnSheet))->save($tmpPisnImport);
        $pisnSheet->disconnectWorksheets();

        try {
            $result = $service->importPisnFromExcel($tmpPisnImport, (int) $activePeriod->getKey(), null);
            $this->assertSame(1, $result['updated']);
            $this->assertSame(0, $result['not_found']);

            $participant->refresh();
            $this->assertSame('PISN-2026-99887766', $participant->pisn_number);
            $this->assertSame('SK-KEEP-001', $participant->sk_number);
            $this->assertSame('IJZ-KEEP-001', $participant->diploma_number);
        } finally {
            @unlink($tmpPisnImport);
        }

        // 3. Download Yudisium Template -> verify 200 & exact 2 sheets (15 cols + 3 cols)
        $yudResponse = $this->get('/academic/yudisium/template-yudisium');
        $yudResponse->assertOk();
        $yudContent = $yudResponse->streamedContent();
        $this->assertNotEmpty($yudContent);

        $tmpYudTemplate = tempnam(sys_get_temp_dir(), 'yud_tpl_').'.xlsx';
        file_put_contents($tmpYudTemplate, $yudContent);

        try {
            $loaded = IOFactory::load($tmpYudTemplate);
            $this->assertSame(2, $loaded->getSheetCount());

            $sheet1 = $loaded->getSheetByName('Format Isian');
            $sheet2 = $loaded->getSheetByName('Daftar Periode Yudisium');
            $this->assertNotNull($sheet1);
            $this->assertNotNull($sheet2);

            $headers1 = [];
            for ($col = 1; $col <= 15; $col++) {
                $headers1[] = (string) $sheet1->getCell([$col, 1])->getValue();
            }
            $this->assertSame(YudisiumParticipantService::YUDISIUM_TEMPLATE_HEADERS, $headers1);

            $headers2 = [];
            for ($col = 1; $col <= 3; $col++) {
                $headers2[] = (string) $sheet2->getCell([$col, 1])->getValue();
            }
            $this->assertSame(YudisiumParticipantService::YUDISIUM_PERIOD_SHEET_HEADERS, $headers2);
            $this->assertGreaterThanOrEqual(2, $sheet2->getHighestDataRow());
            $loaded->disconnectWorksheets();
        } finally {
            @unlink($tmpYudTemplate);
        }

        // 4. Import synthetic Yudisium .xlsx -> upserts participant & auto-graduates student!
        /** @var Student $importStudent */
        $importStudent = Student::query()
            ->withoutUnitScope()
            ->whereKeyNot($participant->student_id)
            ->orderByDesc('id')
            ->firstOrFail();

        $importStudent->status = StudentStatus::Active;
        $importStudent->gpa = 3.40;
        $importStudent->current_semester = 8;
        $importStudent->save();

        $tmpYudImport = tempnam(sys_get_temp_dir(), 'yud_imp_').'.xlsx';
        $yudSheet = new Spreadsheet();
        $ws2 = $yudSheet->getActiveSheet();
        $ws2->setTitle('Format Isian');
        foreach (YudisiumParticipantService::YUDISIUM_TEMPLATE_HEADERS as $idx => $h) {
            $ws2->setCellValue([$idx + 1, 1], $h);
        }
        $ws2->setCellValue([1, 2], (string) $importStudent->nim);
        $ws2->setCellValue([2, 2], (string) $importStudent->full_name);
        $ws2->setCellValue([3, 2], (string) $activePeriod->code);
        $ws2->setCellValue([4, 2], '2026-10-15');
        $ws2->setCellValue([5, 2], '2026-10-10');
        $ws2->setCellValue([6, 2], 'SK-YUD/IMP/2026');
        $ws2->setCellValue([7, 2], '2026-10-20');
        $ws2->setCellValue([8, 2], 'PISN-IMP-2026001');
        $ws2->setCellValue([9, 2], 'IJZ-IMP-001');
        $ws2->setCellValue([10, 2], '2026-10-20');
        $ws2->setCellValue([11, 2], 'TRK-IMP-001');
        $ws2->setCellValue([12, 2], '1');
        $ws2->setCellValue([13, 2], '2026-10-25');
        $ws2->setCellValue([14, 2], '2026-10-20');
        $ws2->setCellValue([15, 2], 'SKPI-IMP-001');
        (new Xlsx($yudSheet))->save($tmpYudImport);
        $yudSheet->disconnectWorksheets();

        try {
            $importResult = $service->importYudisiumFromExcel($tmpYudImport);
            $this->assertSame(1, $importResult['imported']);
            $this->assertSame(0, $importResult['skipped']);
            $this->assertSame([], $importResult['errors']);

            $upserted = YudisiumApplication::query()
                ->where('student_id', (int) $importStudent->getKey())
                ->where('yudisium_period_id', (int) $activePeriod->getKey())
                ->firstOrFail();

            $this->assertTrue((bool) $upserted->is_participant);
            $this->assertTrue((bool) $upserted->is_diploma_collected);
            $this->assertSame('SK-YUD/IMP/2026', $upserted->sk_number);
            $this->assertSame('PISN-IMP-2026001', $upserted->pisn_number);
            $this->assertSame('IJZ-IMP-001', $upserted->diploma_number);
            $this->assertSame('Sangat Memuaskan', $upserted->graduation_predicate);

            $freshImportedStudent = $importStudent->fresh();
            $this->assertSame(StudentStatus::Graduated, $freshImportedStudent->status);
            $this->assertSame(StudentStatusCode::Graduated, $freshImportedStudent->status_code);
        } finally {
            @unlink($tmpYudImport);
        }
    }

    public function test_graduate_photos_zip_generation_and_download(): void
    {
        $service = app(YudisiumParticipantService::class);
        $activePeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();

        // Zero photos initially -> returns null
        $this->assertNull($service->buildGraduatePhotosZip((int) $activePeriod->getKey(), null));

        /** @var YudisiumApplication $participant */
        $participant = YudisiumApplication::query()
            ->with('student')
            ->where('is_participant', true)
            ->where('yudisium_period_id', (int) $activePeriod->getKey())
            ->firstOrFail();

        $relativePhotoPath = 'yudisium-test-photos/test_grad_photo_'.Str::random(8).'.png';
        // Valid 1x1 transparent PNG bytes
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        Storage::disk('public')->put($relativePhotoPath, $pngBytes);

        $participant->update([
            'photo_file_path' => $relativePhotoPath,
        ]);

        $zipPath = null;
        try {
            $zipPath = $service->buildGraduatePhotosZip((int) $activePeriod->getKey(), null);
            $this->assertNotNull($zipPath);
            $this->assertFileExists($zipPath);

            $zip = new ZipArchive();
            $this->assertTrue($zip->open($zipPath) === true);
            $this->assertSame(1, $zip->numFiles);

            $expectedName = sprintf(
                '%s_%s.png',
                preg_replace('/[^A-Za-z0-9_-]/', '', (string) $participant->student->nim),
                Str::slug((string) $participant->student->full_name),
            );
            $this->assertSame($expectedName, $zip->getNameIndex(0));
            $zip->close();

            // Authenticated download endpoint returns 200 application/zip
            $downloadResponse = $this->get('/academic/yudisium/download-photos?yudisium_period_id='.$activePeriod->getKey());
            $downloadResponse->assertOk();
            $this->assertStringContainsString('zip', (string) $downloadResponse->headers->get('content-type'));
        } finally {
            if ($zipPath !== null && is_file($zipPath)) {
                @unlink($zipPath);
            }
            Storage::disk('public')->delete($relativePhotoPath);
        }
    }

    public function test_three_new_report_filter_pages_and_print_export_routes_return_200(): void
    {
        $activePeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();
        $participant = YudisiumApplication::query()
            ->with('student')
            ->where('is_participant', true)
            ->firstOrFail();

        // 1. Report filter pages (all 3) return 200 & verify panel: 'academic' URL resolution
        $this->get(YudisiumListReportPage::getUrl([], panel: 'academic'))
            ->assertOk()
            ->assertSee('Yudisium')
            ->assertSee('Status Pengambilan Ijazah');

        $this->get(StudentTranscriptReportPage::getUrl([], panel: 'academic'))
            ->assertOk()
            ->assertSee('Transkrip')
            ->assertSee('Isi jika hanya ingin menampilkan 1 mahasiswa yang dipilih');

        $this->get(StudentDiplomaReportPage::getUrl([], panel: 'academic'))
            ->assertOk()
            ->assertSee('Ijazah Mahasiswa')
            ->assertSee('Isi Jika hanya ingin menampilkan 1 mahasiswa yang dipilih');

        // 2. Authenticated print/export routes (HTML + Excel for Daftar Yudisium, HTML for Transcript & Diploma)
        $this->get('/academic/rep-yudisium?yudisium_period_id='.$activePeriod->getKey().'&diploma_collection_status=all&format=html&use_kop=1')
            ->assertOk()
            ->assertSee('DAFTAR PESERTA YUDISIUM')
            ->assertSee((string) $participant->student->nim);

        $excelResponse = $this->get('/academic/rep-yudisium?yudisium_period_id='.$activePeriod->getKey().'&diploma_collection_status=all&format=xlsx');
        $excelResponse->assertOk();
        $this->assertNotEmpty($excelResponse->streamedContent());

        $this->get('/academic/rep-transkrip?yudisium_period_id='.$activePeriod->getKey().'&use_kop=1')
            ->assertOk()
            ->assertSee('TRANSKRIP AKADEMIK')
            ->assertSee((string) $participant->student->nim);

        $this->get('/academic/rep-transkrip?student_id='.$participant->student_id.'&yudisium_period_id='.$activePeriod->getKey().'&use_kop=1')
            ->assertOk()
            ->assertSee('TRANSKRIP AKADEMIK')
            ->assertSee((string) $participant->student->full_name);

        $this->get('/academic/rep-ijazah?yudisium_period_id='.$activePeriod->getKey().'&use_kop=1')
            ->assertOk()
            ->assertSee('IJAZAH')
            ->assertSee((string) $participant->student->full_name);

        $this->get('/academic/rep-ijazah?student_id='.$participant->student_id.'&yudisium_period_id='.$activePeriod->getKey().'&use_kop=1')
            ->assertOk()
            ->assertSee('IJAZAH')
            ->assertSee((string) $participant->student->nim);
    }
}
