<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\SupportingActivityReportPage;
use App\Filament\Academic\Resources\SupportingActivities\Pages\CreateSupportingActivity;
use App\Filament\Academic\Resources\SupportingActivities\Pages\CreateSupportingActivityLog;
use App\Filament\Academic\Resources\SupportingActivities\Pages\EditSupportingActivity;
use App\Filament\Academic\Resources\SupportingActivities\Pages\EditSupportingActivityLog;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ListSupportingActivities;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ManageSupportingActivityLogs;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ManageSupportingActivityParticipants;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ManageSupportingActivitySupervisors;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ViewSupportingActivity;
use App\Filament\Academic\Resources\SupportingActivities\Pages\ViewSupportingActivityLog;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityLog;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Academic\SupportingActivitySupervisor;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\SupportingActivityService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\SupportingActivitySeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY SIM Akademik
 * Perkuliahan > Kegiatan Pendukung (list-kkn) and
 * Laporan > Perkuliahan > Kegiatan Pendukung (repp-kegiatanpendukung / rep-kegiatanpendukung).
 */
class SupportingActivitySmokeTest extends TestCase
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
            SupportingActivitySeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Supporting Activity Admin',
                'username' => 'test_supporting_activity_admin',
                'email' => 'test_supporting_activity_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_all_supporting_activity_routes_return_http_200(): void
    {
        $plp = SupportingActivity::query()->where('name', 'PLP-2')->firstOrFail();
        $kkn = SupportingActivity::query()->where('name', 'KKN Tematik Desa')->firstOrFail();
        $kknLog = $kkn->logs()->firstOrFail();

        // 1. List, Create, View (Data Kegiatan), Edit
        $this->get('/academic/list-kkn')
            ->assertOk()
            ->assertSee('Kegiatan Pendukung')
            ->assertSee('Daftar Kegiatan Pendukung')
            ->assertSee('PLP-2')
            ->assertSee('KKN Tematik Desa');

        $this->get('/academic/list-kkn/tambah')
            ->assertOk()
            ->assertSee('Tambah Kegiatan Pendukung')
            ->assertSee('Sebaran Program Studi');

        $this->get("/academic/list-kkn/{$plp->getKey()}")
            ->assertOk()
            ->assertSee('Data Kegiatan')
            ->assertSee('PLP-2')
            ->assertSee('Sebaran Program Studi');

        $this->get("/academic/list-kkn/{$plp->getKey()}/edit")
            ->assertOk()
            ->assertSee('Edit Kegiatan Pendukung')
            ->assertSee('Sebaran Program Studi');

        // 2. Sub-Nav Tab 2 (Peserta), Tab 3 (Pembimbing), Tab 4 (Rincian Kegiatan + empty state + Create/View/Edit log)
        $this->get("/academic/list-kkn/{$plp->getKey()}/peserta")
            ->assertOk()
            ->assertSee('Peserta Kegiatan')
            ->assertSee('Informasi Penting!');

        $this->get("/academic/list-kkn/{$plp->getKey()}/pembimbing")
            ->assertOk()
            ->assertSee('Pembimbing')
            ->assertSee('Drs. Hendra Wijaya, M.Pd.');

        $this->get("/academic/list-kkn/{$plp->getKey()}/rincian-kegiatan")
            ->assertOk()
            ->assertSee('Rincian Kegiatan')
            ->assertSee('Data kosong');

        $this->get("/academic/list-kkn/{$kkn->getKey()}/rincian-kegiatan")
            ->assertOk()
            ->assertSee('Rincian Kegiatan')
            ->assertSee('Koordinasi Awal Program Literasi Digital Desa');

        $this->get("/academic/list-kkn/{$kkn->getKey()}/rincian-kegiatan/tambah")
            ->assertOk()
            ->assertSee('Detail Rincian Kegiatan')
            ->assertSee('Pendukung');

        $this->get("/academic/list-kkn/{$kkn->getKey()}/rincian-kegiatan/{$kknLog->getKey()}")
            ->assertOk()
            ->assertSee('Detail Rincian Kegiatan')
            ->assertSee('Koordinasi Awal Program Literasi Digital Desa');

        $this->get("/academic/list-kkn/{$kkn->getKey()}/rincian-kegiatan/{$kknLog->getKey()}/edit")
            ->assertOk()
            ->assertSee('Detail Rincian Kegiatan');
    }

    public function test_supporting_activity_full_crud_participants_supervisors_and_logs(): void
    {
        $service = app(SupportingActivityService::class);
        $periodId = $service->resolveDefaultAcademicPeriodId();
        $this->assertNotNull($periodId);

        $unitKey = $service->resolveDefaultUnitKey();
        $programIds = $service->resolveLeafStudyProgramIds($unitKey);
        $this->assertNotEmpty($programIds);

        // 1. Create SupportingActivity via Livewire CreateSupportingActivity page
        Livewire::test(CreateSupportingActivity::class)
            ->fillForm([
                'unit_key' => $unitKey,
                'ref_academic_period_id' => $periodId,
                'activity_type_code' => SupportingActivity::TYPE_PKM,
                'name' => 'PKM Riset Energi Bersih',
                'name_en' => 'Clean Energy Student Research',
                'group_name' => 'Tim Energi 01',
                'institution_name' => 'Laboratorium Energi Terbarukan',
                'institution_address' => 'Jl. Riset Inovasi No. 88',
                'start_date' => '2026-10-05',
                'end_date' => '2026-12-20',
                'sk_number' => 'SK/PKM/2026/099',
                'sk_date' => '2026-10-01',
            ])
            ->set('selectedStudyProgramIds', array_slice($programIds, 0, 1))
            ->call('saveActivity')
            ->assertHasNoFormErrors();

        $activity = SupportingActivity::query()->where('name', 'PKM Riset Energi Bersih')->firstOrFail();
        $this->assertSame(SupportingActivity::TYPE_PKM, $activity->activity_type_code);
        $this->assertSame(1, $activity->studyPrograms()->count());

        // Edit SupportingActivity via EditSupportingActivity
        Livewire::test(EditSupportingActivity::class, ['record' => $activity->getKey()])
            ->fillForm([
                'name' => 'PKM Riset Energi Bersih Nasional',
            ])
            ->call('saveActivity')
            ->assertHasNoFormErrors();

        $activity->refresh();
        $this->assertSame('PKM Riset Energi Bersih Nasional', $activity->name);

        // 2. Add Participant & verify Konversi Nilai URL (panel: 'academic') + dynamic conversion grade indicator
        $student = Student::query()->withoutUnitScope()->firstOrFail();

        Livewire::test(ManageSupportingActivityParticipants::class, ['record' => $activity->getKey()])
            ->callAction('addParticipant', [
                'student_id' => (int) $student->getKey(),
                'is_leader' => true,
            ])
            ->assertHasNoActionErrors();

        $participant = SupportingActivityParticipant::query()
            ->where('supporting_activity_id', $activity->getKey())
            ->where('student_id', $student->getKey())
            ->firstOrFail();
        $this->assertTrue((bool) $participant->is_leader);

        $conversionUrl = $service->resolveStudentConversionUrl($student, (int) $activity->ref_academic_period_id);
        $this->assertStringContainsString('/academic/students/'.$student->getKey().'/nilai-konversi', $conversionUrl);
        $this->assertStringContainsString('period_id='.$activity->ref_academic_period_id, $conversionUrl);
        $this->get($conversionUrl)->assertOk();

        $this->assertFalse($service->hasConversionGradeForPeriod($student, (int) $activity->ref_academic_period_id));

        StudentGradeConversion::query()->create([
            'student_id' => (int) $student->getKey(),
            'ref_academic_period_id' => (int) $activity->ref_academic_period_id,
            'origin_course_code' => 'PKM01',
            'origin_course_name' => 'Kreativitas Riset',
            'origin_credits' => 2,
            'origin_grade' => 'A',
            'target_course_code' => 'MKU01',
            'target_course_name' => 'Proyek Mandiri',
            'target_credits' => 2,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
        ]);

        $this->assertTrue($service->hasConversionGradeForPeriod($student, (int) $activity->ref_academic_period_id));

        // 3. Add BOTH Dosen Pembimbing (academic) & Pembimbing Lapangan (field)
        $lecturer = Lecturer::query()->withoutUnitScope()->firstOrFail();

        Livewire::test(ManageSupportingActivitySupervisors::class, ['record' => $activity->getKey()])
            ->callAction('addSupervisor', [
                'supervisor_type' => SupportingActivitySupervisor::TYPE_ACADEMIC,
                'employee_id' => (int) $lecturer->getKey(),
                'phone' => '081111111111',
                'email' => 'dosen.pkm@example.test',
                'sort_order' => 1,
            ])
            ->assertHasNoActionErrors()
            ->callAction('addSupervisor', [
                'supervisor_type' => SupportingActivitySupervisor::TYPE_FIELD,
                'name' => 'Ir. Ratna Dewi',
                'phone' => '082222222222',
                'email' => 'ratna.dewi@example.test',
                'sort_order' => 2,
            ])
            ->assertHasNoActionErrors();

        $academicSupervisor = SupportingActivitySupervisor::query()
            ->where('supporting_activity_id', $activity->getKey())
            ->where('supervisor_type', SupportingActivitySupervisor::TYPE_ACADEMIC)
            ->firstOrFail();

        $this->assertDatabaseHas('supporting_activity_supervisors', [
            'supporting_activity_id' => $activity->getKey(),
            'supervisor_type' => SupportingActivitySupervisor::TYPE_FIELD,
            'name' => 'Ir. Ratna Dewi',
            'sort_order' => 2,
        ]);

        // 4. Create, View, Edit, and Delete SupportingActivityLog with Repeater links & attachments
        Storage::fake('public');
        $fakePdf = UploadedFile::fake()->create('sample-report.pdf', 100, 'application/pdf');

        Livewire::test(CreateSupportingActivityLog::class, ['record' => $activity->getKey()])
            ->fillForm([
                'activity_date' => '2026-10-12',
                'supporting_activity_supervisor_id' => (int) $academicSupervisor->getKey(),
                'topic' => 'Pengujian Prototipe Panel Surya',
                'description' => 'Pengambilan data efisiensi panel pada pukul 09.00-14.00 WIB.',
                'supporting_links' => [
                    ['url' => 'https://example.test/pkm/log-1'],
                ],
                'supporting_attachments' => [
                    ['file' => [$fakePdf]],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $log = SupportingActivityLog::query()
            ->where('supporting_activity_id', $activity->getKey())
            ->where('topic', 'Pengujian Prototipe Panel Surya')
            ->firstOrFail();

        $this->assertSame(['https://example.test/pkm/log-1'], $log->supporting_links);
        $this->assertCount(1, (array) $log->supporting_attachments);
        $this->assertStringStartsWith('supporting-activity-logs/', (string) $log->supporting_attachments[0]);

        Livewire::test(ViewSupportingActivityLog::class, [
            'record' => $activity->getKey(),
            'log' => $log->getKey(),
        ])->assertSee('Pengujian Prototipe Panel Surya');

        Livewire::test(EditSupportingActivityLog::class, [
            'record' => $activity->getKey(),
            'log' => $log->getKey(),
        ])
            ->fillForm([
                'topic' => 'Pengujian Prototipe Panel Surya Revisi',
                'supporting_links' => [
                    ['url' => 'https://example.test/pkm/log-1-rev'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $log->refresh();
        $this->assertSame('Pengujian Prototipe Panel Surya Revisi', $log->topic);
        $this->assertSame(['https://example.test/pkm/log-1-rev'], $log->supporting_links);

        // Delete log via ViewSupportingActivityLog header action
        Livewire::test(ViewSupportingActivityLog::class, [
            'record' => $activity->getKey(),
            'log' => $log->getKey(),
        ])->callAction('deleteLog');

        $this->assertDatabaseMissing('supporting_activity_logs', ['id' => $log->getKey()]);

        // Verify ViewSupportingActivity & ManageSupportingActivityLogs render cleanly
        Livewire::test(ViewSupportingActivity::class, ['record' => $activity->getKey()])
            ->assertSee('PKM Riset Energi Bersih Nasional');
        Livewire::test(ManageSupportingActivityLogs::class, ['record' => $activity->getKey()])
            ->assertSee('Data kosong');
    }

    public function test_four_sheet_excel_template_download_and_import_flow(): void
    {
        // 1. Download template and inspect all 4 exact sheet names & Format Isian 13 headers
        $response = $this->get(route('academic.supporting-activities.template-import'));
        $response->assertOk();

        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tmpTemplate = tempnam(sys_get_temp_dir(), 'sa_tpl_').'.xlsx';
        file_put_contents($tmpTemplate, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpTemplate);
            $this->assertSame(
                [
                    SupportingActivityService::SHEET_INPUT,
                    SupportingActivityService::SHEET_UNITS,
                    SupportingActivityService::SHEET_PERIODS,
                    SupportingActivityService::SHEET_TYPES,
                ],
                $spreadsheet->getSheetNames(),
            );

            $inputSheet = $spreadsheet->getSheetByName(SupportingActivityService::SHEET_INPUT);
            $this->assertNotNull($inputSheet);
            $actualHeaders = [];
            for ($col = 1; $col <= 13; $col++) {
                $actualHeaders[] = (string) $inputSheet->getCell([$col, 1])->getValue();
            }
            $this->assertSame(SupportingActivityService::TEMPLATE_INPUT_HEADERS, $actualHeaders);

            $spreadsheet->disconnectWorksheets();
        } finally {
            @unlink($tmpTemplate);
        }

        // 2. Build a synthetic .xlsx and import activity + participant + supervisor
        $service = app(SupportingActivityService::class);
        $unitRows = $service->buildTemplateUnitRows();
        $this->assertNotEmpty($unitRows);

        $period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $student = Student::query()->withoutUnitScope()->firstOrFail();
        $lecturer = Lecturer::query()->withoutUnitScope()->whereNotNull('nip')->first()
            ?? Lecturer::query()->withoutUnitScope()->firstOrFail();

        $lecturerCode = filled($lecturer->nip) ? (string) $lecturer->nip : (string) $lecturer->nidn;

        $importWorkbook = new Spreadsheet();
        $sheet = $importWorkbook->getActiveSheet();
        $sheet->setTitle(SupportingActivityService::SHEET_INPUT);

        foreach (SupportingActivityService::TEMPLATE_INPUT_HEADERS as $idx => $header) {
            $sheet->setCellValue([$idx + 1, 1], $header);
        }

        $rowValues = [
            $unitRows[0]['code'],
            (string) $period->code,
            SupportingActivity::TYPE_COMPETITION,
            'Lomba Inovasi Aplikasi Kampus',
            'Campus App Innovation Competition',
            (string) $student->nim,
            $lecturerCode,
            'Kementerian Pendidikan Tinggi',
            'Tim Juara 01',
            '2026-11-01',
            '2026-11-10',
            'SK/LOMBA/2026/07',
            '2026-10-25',
        ];

        foreach ($rowValues as $idx => $val) {
            $sheet->setCellValue([$idx + 1, 2], $val);
        }

        $tmpImport = tempnam(sys_get_temp_dir(), 'sa_imp_').'.xlsx';
        try {
            (new Xlsx($importWorkbook))->save($tmpImport);
            $importWorkbook->disconnectWorksheets();

            $result = $service->importFromExcel($tmpImport);
            $this->assertSame(1, $result['activities_created']);
            $this->assertSame(1, $result['participants_added']);
            $this->assertSame(1, $result['supervisors_added']);
            $this->assertSame(0, $result['skipped']);

            $imported = SupportingActivity::query()
                ->where('name', 'Lomba Inovasi Aplikasi Kampus')
                ->firstOrFail();

            $this->assertDatabaseHas('supporting_activity_participants', [
                'supporting_activity_id' => $imported->getKey(),
                'student_id' => $student->getKey(),
            ]);

            $this->assertDatabaseHas('supporting_activity_supervisors', [
                'supporting_activity_id' => $imported->getKey(),
                'supervisor_type' => SupportingActivitySupervisor::TYPE_ACADEMIC,
                'employee_id' => $lecturer->getKey(),
            ]);
        } finally {
            @unlink($tmpImport);
        }
    }

    public function test_supporting_activity_report_filter_and_html_excel_outputs(): void
    {
        // Filter page returns 200 and resolves with panel: 'academic'
        $filterUrl = SupportingActivityReportPage::getUrl([], panel: 'academic');
        $this->assertStringContainsString('/academic/repp-kegiatanpendukung', $filterUrl);

        $this->get('/academic/repp-kegiatanpendukung')
            ->assertOk()
            ->assertSee('Laporan Kegiatan Pendukung')
            ->assertSee('Periode Akademik')
            ->assertSee('Unit Kerja')
            ->assertSee('Jenis Kegiatan');

        // HTML report output returns 200 with seeded activities and zero RouteNotFoundException
        $this->get('/academic/rep-kegiatanpendukung?format=html&use_kop=1')
            ->assertOk()
            ->assertSee('LAPORAN KEGIATAN PENDUKUNG')
            ->assertSee('PLP-2')
            ->assertSee('KKN Tematik Desa');

        // Excel report output returns 200 valid .xlsx stream
        $xlsxResponse = $this->get('/academic/rep-kegiatanpendukung?format=xlsx&use_kop=1');
        $xlsxResponse->assertOk();
        $this->assertNotEmpty($xlsxResponse->streamedContent());

        // List page Cetak action forwards cleanly with panel: 'academic'
        Livewire::test(ListSupportingActivities::class)
            ->assertSee('Kegiatan Pendukung')
            ->assertActionExists('printReport')
            ->assertActionExists('importActivities');
    }
}
