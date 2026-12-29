<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\KmStudentKrsReportPage;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmStudent;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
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
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik > Kampus Berdampak > Laporan > KRS Mahasiswa:
 * 1. Sidebar verification: /academic renders Kampus Berdampak, nested Laporan, and all 3 report submenus
 *    (Nilai per Mahasiswa, Nilai per Kelas, KRS Mahasiswa) cleanly.
 * 2. GET /academic/repp-krsmahasiswakm returns 200 and renders all 6 form fields + default active period.
 * 3. GET /academic/rep-krsmahasiswakm returns 200 for format=html (seeded KRS courses, Total SKS, back URL)
 *    and format=excel (valid .xlsx download named krs_mahasiswa_kampus_berdampak.xlsx).
 */
class KampusBerdampakKrsReportSmokeTest extends TestCase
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
                'name' => 'Synthetic KM KRS Tester',
                'username' => 'test_km_krs_admin',
                'email' => 'test_km_krs_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_sidebar_renders_kampus_berdampak_laporan_and_all_three_report_submenus(): void
    {
        $response = $this->get('/academic');

        $response
            ->assertOk()
            ->assertSee('Kampus Berdampak')
            ->assertSee('Laporan')
            ->assertSee('Nilai per Mahasiswa')
            ->assertSee('Nilai per Kelas')
            ->assertSee('KRS Mahasiswa')
            ->assertSee('/academic/repp-nilaimhskm')
            ->assertSee('/academic/repp-nilaikelaskm')
            ->assertSee('/academic/repp-krsmahasiswakm');
    }

    public function test_krs_filter_page_returns_200_and_renders_all_six_form_fields(): void
    {
        $activePeriod = AcademicPeriod::query()->where('is_active', true)->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->firstOrFail();

        $this->get('/academic/repp-krsmahasiswakm')
            ->assertOk()
            ->assertSee('KRS Mahasiswa')
            ->assertSee('Periode Akademik')
            ->assertSee('Perguruan Tinggi Asal')
            ->assertSee('Program Studi Asal')
            ->assertSee('Mahasiswa')
            ->assertSee('Format')
            ->assertSee('KOP')
            ->assertSee('Gunakan KOP')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(KmStudentKrsReportPage::class)
            ->assertSet('data.ref_academic_period_id', (int) $activePeriod->getKey())
            ->assertSet('data.format', 'html')
            ->assertSet('data.use_kop', true)
            ->call('openInNewTab')
            ->assertDispatched('open-report-tab');
    }

    public function test_krs_report_route_returns_200_for_html_and_valid_excel_download(): void
    {
        $student = KmStudent::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $kmClass = KmClass::query()->withoutUnitScope()->with('course')->orderBy('id')->firstOrFail();
        $periodId = (int) $kmClass->ref_academic_period_id;

        // 1. HTML format with seeded KRS courses, Total SKS, signature block, and explicit academic panel back link
        $this->get(route('academic.kampus-berdampak.reports.student-krs', [
            'ref_academic_period_id' => $periodId,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('KARTU RENCANA STUDI (KRS) MAHASISWA KAMPUS BERDAMPAK')
            ->assertSee('/academic/repp-krsmahasiswakm')
            ->assertSee((string) $student->nim)
            ->assertSee((string) $student->name)
            ->assertSee((string) $kmClass->course?->code)
            ->assertSee((string) $kmClass->course?->name)
            ->assertSee('Total SKS')
            ->assertSee('Mahasiswa');

        // 2. HTML format clean empty state when no student matches filter
        $this->get(route('academic.kampus-berdampak.reports.student-krs', [
            'ref_academic_period_id' => $periodId,
            'origin_university' => 'Universitas Tidak Terdaftar Sintetis',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Tidak ada data KRS mahasiswa Kampus Berdampak sesuai filter yang dipilih.');

        // 3. Excel (.xlsx) format download verification
        $excelResponse = $this->get(route('academic.kampus-berdampak.reports.student-krs', [
            'ref_academic_period_id' => $periodId,
            'format' => 'excel',
            'use_kop' => '1',
        ]));

        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('content-type'),
        );
        $this->assertStringContainsString(
            'krs_mahasiswa_kampus_berdampak.xlsx',
            (string) $excelResponse->headers->get('content-disposition'),
        );

        $binary = (string) $excelResponse->streamedContent();
        $this->assertStringStartsWith('PK', $binary);

        $tmpFile = tempnam(sys_get_temp_dir(), 'km_krs_').'.xlsx';
        file_put_contents($tmpFile, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();

            $headerRow = 7;
            $expectedHeaders = [
                'A' => 'No',
                'B' => 'NIM',
                'C' => 'Nama Mahasiswa',
                'D' => 'Perguruan Tinggi Asal',
                'E' => 'Program Studi Asal',
                'F' => 'Program Studi Tujuan',
                'G' => 'Kode MK',
                'H' => 'Mata Kuliah',
                'I' => 'Nama Kelas',
                'J' => 'SKS',
                'K' => 'Jadwal Mingguan',
                'L' => 'Dosen Pengajar',
            ];

            foreach ($expectedHeaders as $col => $expectedHeader) {
                $this->assertSame($expectedHeader, (string) $sheet->getCell("{$col}{$headerRow}")->getValue());
            }

            $this->assertNotEmpty((string) $sheet->getCell('B8')->getValue());
            $spreadsheet->disconnectWorksheets();
        } finally {
            @unlink($tmpFile);
        }
    }
}
