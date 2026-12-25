<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\AcademicAdvisors\Pages\ListAcademicAdvisors;
use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Models\Academic\StudentConsultationNote;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\AcademicAdvisorExcelService;
use App\Services\Academic\SemesterStatusService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\LectureClassEnrollmentSeeder;
use Database\Seeders\LectureClassSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik:
 * - Perkuliahan > Administrasi > Pembimbing Akademik (/academic/list-mhspa)
 * - 3-sheet Excel template download (/academic/list-mhspa/template-import) & importer
 * - Direct print Daftar Mahasiswa Bimbingan (/academic/rep-mhspa)
 * - Laporan > Dosen > Dosen Pembimbing (repp-dpa / rep-dpa)
 * - Laporan > Dosen > Distribusi Dosen Wali (repp-distribusidosenwali / rep-distribusidosenwali)
 */
class AcademicAdvisorAndReportsSmokeTest extends TestCase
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
            LectureClassSeeder::class,
            StudentSeeder::class,
            LectureClassEnrollmentSeeder::class,
            StudentSemesterStatusSeeder::class,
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

    public function test_academic_advisor_page_renders_and_executes_bulk_and_row_actions(): void
    {
        $response = $this->get('/academic/list-mhspa');
        $response->assertOk();
        $response->assertSee('Pembimbing Akademik');
        $response->assertSee('Daftar Mahasiswa Bimbingan');
        $response->assertSee('periode nonaktif Program Studi');

        $periodId = app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId();
        $this->assertNotNull($periodId);

        /** @var StudentSemesterStatus $record */
        $record = StudentSemesterStatus::query()
            ->where('ref_academic_period_id', $periodId)
            ->orderBy('id')
            ->firstOrFail();

        // Reset record to unsubmitted state so every KRS bulk transition is exercised cleanly
        $record->update([
            'status' => StudentSemesterStatus::STATUS_INACTIVE,
            'krs_status' => StudentSemesterStatus::KRS_NOT_SUBMITTED,
            'is_krs_submitted' => false,
            'is_krs_approved' => false,
        ]);

        /** @var Employee $advisor */
        $advisor = Employee::query()->withoutUnitScope()->where('is_active', true)->orderBy('id')->firstOrFail();

        // 1. Bulk Ajukan KRS
        Livewire::test(ListAcademicAdvisors::class)
            ->selectTableRecords([$record->getKey()])
            ->callAction(TestAction::make('submitKrs')->table()->bulk())
            ->assertHasNoActionErrors()
            ->assertNotified();

        $record->refresh();
        $this->assertTrue((bool) $record->is_krs_submitted);
        $this->assertFalse((bool) $record->is_krs_approved);
        $this->assertSame(StudentSemesterStatus::KRS_PENDING, (string) $record->krs_status);

        // 2. Bulk Setujui KRS (also promotes inactive -> active)
        Livewire::test(ListAcademicAdvisors::class)
            ->selectTableRecords([$record->getKey()])
            ->callAction(TestAction::make('approveKrs')->table()->bulk())
            ->assertHasNoActionErrors()
            ->assertNotified();

        $record->refresh();
        $this->assertTrue((bool) $record->is_krs_submitted);
        $this->assertTrue((bool) $record->is_krs_approved);
        $this->assertSame(StudentSemesterStatus::KRS_APPROVED, (string) $record->krs_status);
        $this->assertSame(StudentSemesterStatus::STATUS_ACTIVE, (string) $record->status);

        // 3. Bulk Batalkan KRS
        Livewire::test(ListAcademicAdvisors::class)
            ->selectTableRecords([$record->getKey()])
            ->callAction(TestAction::make('cancelApproveKrs')->table()->bulk())
            ->assertHasNoActionErrors()
            ->assertNotified();

        $record->refresh();
        $this->assertFalse((bool) $record->is_krs_approved);
        $this->assertSame(StudentSemesterStatus::KRS_PENDING, (string) $record->krs_status);

        // 4. Bulk Batalkan Pengajuan KRS
        Livewire::test(ListAcademicAdvisors::class)
            ->selectTableRecords([$record->getKey()])
            ->callAction(TestAction::make('cancelSubmitKrs')->table()->bulk())
            ->assertHasNoActionErrors()
            ->assertNotified();

        $record->refresh();
        $this->assertFalse((bool) $record->is_krs_submitted);
        $this->assertSame(StudentSemesterStatus::KRS_NOT_SUBMITTED, (string) $record->krs_status);

        // 5. Bulk Set Pembimbing Akademik
        Livewire::test(ListAcademicAdvisors::class)
            ->selectTableRecords([$record->getKey()])
            ->callAction(
                TestAction::make('setAcademicAdvisor')->table()->bulk(),
                data: [
                    'employee_id' => $advisor->getKey(),
                    'advisor_sk_number' => 'SK-PA/20261/TEST-01',
                    'advisor_sk_date' => '2026-09-01',
                ],
            )
            ->assertHasNoActionErrors()
            ->assertNotified();

        $record->refresh();
        $student = Student::query()->withoutUnitScope()->findOrFail($record->student_id);
        $this->assertSame((int) $advisor->getKey(), (int) $record->advisor_employee_id);
        $this->assertSame('SK-PA/20261/TEST-01', (string) $record->advisor_sk_number);
        $this->assertSame((int) $advisor->getKey(), (int) $student->academic_advisor_id);

        // 6. Row Edit (Batas SKS, PA, No. SK, Tgl. SK)
        Livewire::test(ListAcademicAdvisors::class)
            ->callTableAction('editAdvisorRow', $record, data: [
                'max_credit_limit' => 22,
                'advisor_employee_id' => $advisor->getKey(),
                'advisor_sk_number' => 'SK-PA/20261/EDIT-02',
                'advisor_sk_date' => '2026-09-10',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $record->refresh();
        $this->assertSame(22, (int) $record->max_credit_limit);
        $this->assertSame('SK-PA/20261/EDIT-02', (string) $record->advisor_sk_number);

        // 7. Row Biodata Singkat & Catatan Konsultasi
        Livewire::test(ListAcademicAdvisors::class)
            ->callTableAction('biodataConsultations', $record, data: [
                'consultations' => [
                    [
                        'id' => null,
                        'consultation_date' => '2026-09-15',
                        'notes' => 'Bimbingan rencana studi semester ganjil 2026.',
                    ],
                ],
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $this->assertDatabaseHas('student_consultation_notes', [
            'student_semester_status_id' => $record->getKey(),
            'notes' => 'Bimbingan rencana studi semester ganjil 2026.',
        ]);
        $this->assertSame(
            1,
            StudentConsultationNote::query()->where('student_semester_status_id', $record->getKey())->count(),
        );
    }

    public function test_excel_template_download_has_three_sheets_and_importer_imports_sample_row(): void
    {
        $downloadResponse = $this->get(route('academic.advisors.template.download'));
        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $templateBytes = $downloadResponse->streamedContent();
        $this->assertNotEmpty($templateBytes);

        $tmpTemplatePath = tempnam(sys_get_temp_dir(), 'pa_tpl_').'.xlsx';
        file_put_contents($tmpTemplatePath, $templateBytes);

        try {
            $loaded = IOFactory::load($tmpTemplatePath);
            $this->assertSame(
                [
                    AcademicAdvisorExcelService::SHEET_INPUT,
                    AcademicAdvisorExcelService::SHEET_PERIODS,
                    AcademicAdvisorExcelService::SHEET_LECTURERS,
                ],
                $loaded->getSheetNames(),
            );
            $loaded->disconnectWorksheets();
        } finally {
            @unlink($tmpTemplatePath);
        }

        // Build a valid sample import workbook and run importAdvisors()
        $periodId = app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId();
        $period = AcademicPeriod::query()->findOrFail($periodId);
        $student = Student::query()->withoutUnitScope()->orderBy('nim')->firstOrFail();
        $advisor = Employee::query()->withoutUnitScope()->where('is_active', true)->orderByDesc('id')->firstOrFail();
        $advisorNip = (string) ($advisor->nip ?: $advisor->nidn);
        $this->assertNotSame('', $advisorNip);

        $importBook = new Spreadsheet();
        $sheet = $importBook->getActiveSheet();
        $sheet->setTitle(AcademicAdvisorExcelService::SHEET_INPUT);
        $sheet->fromArray(AcademicAdvisorExcelService::INPUT_HEADERS, null, 'A1');
        $sheet->fromArray([
            (string) $student->nim,
            (string) $period->code,
            $advisorNip,
            'SK-IMPORT/20261/777',
            '2026-09-20',
        ], null, 'A2');

        $tmpImportPath = tempnam(sys_get_temp_dir(), 'pa_imp_').'.xlsx';
        (new Xlsx($importBook))->save($tmpImportPath);
        $importBook->disconnectWorksheets();

        try {
            $result = app(AcademicAdvisorExcelService::class)->importAdvisors($tmpImportPath);
            $this->assertSame(1, $result['imported']);
            $this->assertSame(0, $result['skipped']);
            $this->assertSame([], $result['errors']);

            $updatedStatus = StudentSemesterStatus::query()
                ->where('student_id', $student->getKey())
                ->where('ref_academic_period_id', $period->getKey())
                ->firstOrFail();

            $this->assertSame((int) $advisor->getKey(), (int) $updatedStatus->advisor_employee_id);
            $this->assertSame('SK-IMPORT/20261/777', (string) $updatedStatus->advisor_sk_number);
            $this->assertSame('2026-09-20', $updatedStatus->advisor_sk_date?->format('Y-m-d'));

            $student->refresh();
            $this->assertSame((int) $advisor->getKey(), (int) $student->academic_advisor_id);
        } finally {
            @unlink($tmpImportPath);
        }
    }

    public function test_advisor_list_and_laporan_dosen_pages_and_reports_return_200(): void
    {
        $service = app(SemesterStatusService::class);
        $periodId = $service->resolveDefaultAcademicPeriodId()
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');
        $unitKey = $service->resolveDefaultUnitKey();

        $baseQuery = [
            'period_id' => $periodId,
            'unit' => $unitKey,
            'use_kop' => '1',
        ];

        // 1. Direct print /academic/rep-mhspa (HTML + Excel)
        $this->get(route('academic.reports.advisor-list', array_merge($baseQuery, ['format' => 'html'])))
            ->assertOk()
            ->assertSee('DAFTAR MAHASISWA BIMBINGAN PERIODE')
            ->assertSee('/academic/list-mhspa');

        $this->get(route('academic.reports.advisor-list', array_merge($baseQuery, ['format' => 'xlsx'])))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 2. Laporan > Dosen filter pages
        $this->get('/academic/repp-dpa')
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan');

        $this->get('/academic/repp-distribusidosenwali')
            ->assertOk()
            ->assertSee('Distribusi Dosen Wali');

        // 3. Laporan > Dosen > Dosen Pembimbing (/academic/rep-dpa, HTML + Excel)
        $this->get(route('academic.reports.advisor-students', array_merge($baseQuery, [
            'guidance_type' => 'academic_advisor',
            'format' => 'html',
        ])))
            ->assertOk()
            ->assertSee('LAPORAN MAHASISWA BIMBINGAN')
            ->assertSee('/academic/repp-dpa');

        $this->get(route('academic.reports.advisor-students', array_merge($baseQuery, [
            'guidance_type' => 'academic_advisor',
            'format' => 'xlsx',
        ])))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 4. Laporan > Dosen > Distribusi Dosen Wali (/academic/rep-distribusidosenwali, HTML + Excel)
        $this->get(route('academic.reports.advisor-distribution', array_merge($baseQuery, ['format' => 'html'])))
            ->assertOk()
            ->assertSee('LAPORAN DISTRIBUSI DOSEN WALI')
            ->assertSee('/academic/repp-distribusidosenwali');

        $this->get(route('academic.reports.advisor-distribution', array_merge($baseQuery, ['format' => 'xlsx'])))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
