<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\KmGradesByClassReportPage;
use App\Filament\Academic\Pages\Reports\KmGradesByStudentReportPage;
use App\Filament\Academic\Resources\KmClasses\Pages\ManageKmClassGrades;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassEnrollment;
use App\Models\Academic\KmStudent;
use App\Models\Academic\KmStudentSemesterHistory;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\KampusBerdampakService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\KampusBerdampakSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RegionReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentActivitySeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\SupportingActivitySeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik > Kampus Berdampak:
 * 1. Sidebar verification (Kampus Berdampak, Mahasiswa, Kelas Kuliah, nested Laporan -> Nilai per Mahasiswa & Nilai per Kelas)
 *    while preserving Kemahasiswaan > Laporan and top-level Laporan without collisions.
 * 2. Mahasiswa CRUD + all 5 record sub-navigation tabs + 6-sheet Excel template & synthetic import.
 * 3. Kelas Kuliah CRUD + all 4 record sub-navigation tabs + enrollment, grading, IPS/IPK recalculation, and lock/unlock.
 * 4. Both reports (repp-nilaimhskm, repp-nilaikelaskm) and print/export routes (rep-nilaimhskm, rep-nilaikelaskm) in HTML & Excel.
 */
class KampusBerdampakSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            RegionReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            EmployeeSeeder::class,
            StudentSeeder::class,
            SupportingActivitySeeder::class,
            StudentActivitySeeder::class,
            KampusBerdampakSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Synthetic KM Tester',
                'username' => 'test_kampus_berdampak_admin',
                'email' => 'test_kampus_berdampak_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_sidebar_renders_kampus_berdampak_without_colliding_with_kemahasiswaan_or_top_level_laporan(): void
    {
        $response = $this->get('/academic');

        $response
            ->assertOk()
            ->assertSee('Kampus Berdampak')
            ->assertSee('Mahasiswa')
            ->assertSee('Kelas Kuliah')
            ->assertSee('Laporan')
            ->assertSee('Nilai per Mahasiswa')
            ->assertSee('Nilai per Kelas')
            ->assertSee('/academic/list-mahasiswakm')
            ->assertSee('/academic/list-kelaskm')
            ->assertSee('/academic/repp-nilaimhskm')
            ->assertSee('/academic/repp-nilaikelaskm')
            // Confirm Kemahasiswaan > Laporan and top-level Laporan remain intact
            ->assertSee('/academic/repp-prestasimhs')
            ->assertSee('/academic/repp-yudisium');
    }

    public function test_mahasiswa_resource_all_five_subnav_tabs_and_six_sheet_excel_template_and_import(): void
    {
        $student = KmStudent::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        $this->get('/academic/list-mahasiswakm')->assertOk()->assertSee((string) $student->nim);
        $this->get('/academic/list-mahasiswakm/tambah')->assertOk();
        $this->get("/academic/list-mahasiswakm/{$student->getKey()}")->assertOk()->assertSee((string) $student->name);
        $this->get("/academic/list-mahasiswakm/{$student->getKey()}/edit")->assertOk();
        $this->get("/academic/list-mahasiswakm/{$student->getKey()}/krs")->assertOk();
        $this->get("/academic/list-mahasiswakm/{$student->getKey()}/khs")->assertOk();
        $this->get("/academic/list-mahasiswakm/{$student->getKey()}/riwayat-semester")->assertOk();
        $this->get("/academic/list-mahasiswakm/{$student->getKey()}/kelulusan")->assertOk();

        // Download 6-sheet Excel template and verify exact sheet names and 23 headers
        $templateResponse = $this->get(route('academic.kampus-berdampak.students.template-import'));
        $templateResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $templateResponse->headers->get('content-type'),
        );

        $binary = (string) $templateResponse->streamedContent();
        $this->assertStringStartsWith('PK', $binary);

        $tmpTemplate = tempnam(sys_get_temp_dir(), 'km_tpl_').'.xlsx';
        file_put_contents($tmpTemplate, $binary);

        try {
            $loaded = IOFactory::load($tmpTemplate);
            $this->assertSame(
                [
                    'Format Isian',
                    'Daftar Periode',
                    'Daftar Program Studi',
                    'Daftar Agama',
                    'Daftar Negara',
                    'Daftar Provinsi',
                ],
                $loaded->getSheetNames(),
            );

            $formatSheet = $loaded->getSheetByName('Format Isian');
            $this->assertNotNull($formatSheet);
            $this->assertSame('NIM', (string) $formatSheet->getCell('A1')->getValue());
            $this->assertSame('Dusun', (string) $formatSheet->getCell('W1')->getValue());
            $loaded->disconnectWorksheets();
        } finally {
            @unlink($tmpTemplate);
        }

        // Import a synthetic .xlsx student via KampusBerdampakService
        $period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $prodi = StudyProgram::query()->withoutUnitScope()->orderBy('code')->firstOrFail();

        $importBook = new Spreadsheet();
        $sheet = $importBook->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray([
            KampusBerdampakService::studentImportHeaders(),
            [
                'KM20269988',
                'Synthetic Imported Student',
                'P',
                'Surabaya',
                '20-04-2004',
                '1',
                'Synthetic Mother',
                (string) $period->code,
                (string) $prodi->code,
                'Universitas Sintetis Impor',
                'S1 Ilmu Komputer',
                'domestic',
                'IDN',
                '3578016004040009',
                '',
                '0044209988',
                'imported.km@sintetis.test',
                '081299887766',
                '32',
                'Kota Bandung',
                'Coblong',
                'Dago',
                'Dusun Impor',
            ],
        ]);

        $tmpImport = tempnam(sys_get_temp_dir(), 'km_imp_').'.xlsx';
        (new Xlsx($importBook))->save($tmpImport);
        $importBook->disconnectWorksheets();

        try {
            $result = app(KampusBerdampakService::class)->importStudentsFromExcel($tmpImport);
            $this->assertSame(1, $result['imported']);
            $this->assertSame(0, $result['skipped']);
            $this->assertSame([], $result['errors']);

            $importedStudent = KmStudent::query()->withoutUnitScope()->where('nim', 'KM20269988')->first();
            $this->assertInstanceOf(KmStudent::class, $importedStudent);
            $this->assertTrue(
                KmStudentSemesterHistory::query()
                    ->where('km_student_id', $importedStudent->getKey())
                    ->where('ref_academic_period_id', $period->getKey())
                    ->exists(),
            );
        } finally {
            @unlink($tmpImport);
        }
    }

    public function test_kelas_kuliah_resource_all_four_subnav_tabs_enrollment_grading_and_lock_unlock(): void
    {
        $unlockedClass = KmClass::query()->withoutUnitScope()->where('is_grades_locked', false)->firstOrFail();
        $student = KmStudent::query()->withoutUnitScope()->orderByDesc('id')->firstOrFail();

        $this->get('/academic/list-kelaskm')->assertOk()->assertSee((string) $unlockedClass->name);
        $this->get('/academic/list-kelaskm/tambah')->assertOk();
        $this->get("/academic/list-kelaskm/{$unlockedClass->getKey()}")->assertOk();
        $this->get("/academic/list-kelaskm/{$unlockedClass->getKey()}/edit")->assertOk();
        $this->get("/academic/list-kelaskm/{$unlockedClass->getKey()}/pengajar")->assertOk();
        $this->get("/academic/list-kelaskm/{$unlockedClass->getKey()}/peserta")->assertOk();
        $this->get("/academic/list-kelaskm/{$unlockedClass->getKey()}/nilai")->assertOk();

        // Enroll student into unlocked class if not already enrolled
        $service = app(KampusBerdampakService::class);
        $enrollment = KmClassEnrollment::query()
            ->where('km_class_id', $unlockedClass->getKey())
            ->where('km_student_id', $student->getKey())
            ->first()
            ?? $service->enrollStudentInClass($student, $unlockedClass);

        // Save grade via Livewire page, then lock and unlock via header actions
        Livewire::test(ManageKmClassGrades::class, ['record' => $unlockedClass->getKey()])
            ->set("scores.{$enrollment->getKey()}", '88.00')
            ->call('saveGrades')
            ->assertHasNoErrors();

        $enrollment->refresh();
        $this->assertSame('A', $enrollment->letter_grade);
        $this->assertSame(4.0, (float) $enrollment->grade_point);
        $this->assertTrue((bool) $enrollment->is_passed);

        $history = KmStudentSemesterHistory::query()
            ->where('km_student_id', $student->getKey())
            ->where('ref_academic_period_id', $unlockedClass->ref_academic_period_id)
            ->first();
        $this->assertNotNull($history);
        $this->assertGreaterThan(0, (float) $history->ips);
        $this->assertGreaterThan(0, (float) $history->ipk);

        // Lock then unlock grades via Livewire header actions
        Livewire::test(ManageKmClassGrades::class, ['record' => $unlockedClass->getKey()])
            ->callAction('lockGrades');

        $this->assertTrue((bool) $unlockedClass->fresh()->is_grades_locked);

        Livewire::test(ManageKmClassGrades::class, ['record' => $unlockedClass->getKey()])
            ->callAction('unlockGrades');

        $this->assertFalse((bool) $unlockedClass->fresh()->is_grades_locked);
    }

    public function test_both_kampus_berdampak_reports_return_200_for_filter_pages_html_and_excel(): void
    {
        $student = KmStudent::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $kmClass = KmClass::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        // Filter pages
        $this->get('/academic/repp-nilaimhskm')
            ->assertOk()
            ->assertSee('Nilai per Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-nilaikelaskm')
            ->assertOk()
            ->assertSee('Nilai per Kelas')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(KmGradesByStudentReportPage::class)
            ->call('openInNewTab')
            ->assertDispatched('open-report-tab');

        Livewire::test(KmGradesByClassReportPage::class)
            ->call('openInNewTab')
            ->assertDispatched('open-report-tab');

        // 1. Nilai per Mahasiswa — HTML & Excel
        $this->get(route('academic.kampus-berdampak.reports.grades-by-student', [
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN NILAI PER MAHASISWA KAMPUS BERDAMPAK')
            ->assertSee('/academic/repp-nilaimhskm')
            ->assertSee((string) $student->name);

        $studentExcel = $this->get(route('academic.kampus-berdampak.reports.grades-by-student', [
            'format' => 'excel',
            'use_kop' => '1',
        ]));
        $studentExcel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $studentExcel->headers->get('content-type'),
        );
        $this->assertStringStartsWith('PK', (string) $studentExcel->streamedContent());

        // 2. Nilai per Kelas — HTML & Excel
        $this->get(route('academic.kampus-berdampak.reports.grades-by-class', [
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN NILAI PER KELAS KAMPUS BERDAMPAK')
            ->assertSee('/academic/repp-nilaikelaskm')
            ->assertSee((string) $kmClass->name);

        $classExcel = $this->get(route('academic.kampus-berdampak.reports.grades-by-class', [
            'format' => 'excel',
            'use_kop' => '1',
        ]));
        $classExcel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $classExcel->headers->get('content-type'),
        );
        $this->assertStringStartsWith('PK', (string) $classExcel->streamedContent());
    }
}
