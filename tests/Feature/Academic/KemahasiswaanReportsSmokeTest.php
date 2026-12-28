<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\Reports\SkkmReportPage;
use App\Filament\Academic\Pages\Reports\SkpiListReportPage;
use App\Filament\Academic\Pages\Reports\StudentAchievementRecapReportPage;
use App\Models\Academic\Student;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\ActivityValidationAndViolationsSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentActivitySeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\SupportingActivitySeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\ViolationValidationAndSkpiSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY the 3 SIM Akademik Kemahasiswaan > Laporan deliverables:
 * 1. Rekap Prestasi Mahasiswa (repp-prestasimhs + /academic/rep-prestasimhs)
 * 2. Laporan SKPI (repp-skpi-mahasiswa + /academic/rep-skpi-mahasiswa)
 * 3. Laporan SKKM (repp-skkm + /academic/rep-skkm)
 */
class KemahasiswaanReportsSmokeTest extends TestCase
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
            EmployeeSeeder::class,
            StudentSeeder::class,
            SupportingActivitySeeder::class,
            StudentActivitySeeder::class,
            ActivityValidationAndViolationsSeeder::class,
            ViolationValidationAndSkpiSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Synthetic Academic Tester',
                'username' => 'test_kemahasiswaan_reports_admin',
                'email' => 'test_kemahasiswaan_reports_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_academic_sidebar_renders_kemahasiswaan_laporan_and_preserves_top_level_laporan_group(): void
    {
        $response = $this->get('/academic');

        $response
            ->assertOk()
            ->assertSee('Kemahasiswaan')
            ->assertSee('Laporan')
            ->assertSee('Rekap Prestasi Mahasiswa')
            ->assertSee('Laporan SKPI')
            ->assertSee('Laporan SKKM')
            ->assertSee('/academic/repp-prestasimhs')
            ->assertSee('/academic/repp-skpi-mahasiswa')
            ->assertSee('/academic/repp-skkm')
            // Confirm separate top-level Laporan group items remain intact without collision
            ->assertSee('/academic/repp-yudisium')
            ->assertSee('/academic/repp-kegiatanpendukung');
    }

    public function test_all_three_filter_pages_return_200_and_skkm_conditional_student_validation_works(): void
    {
        $this->get('/academic/repp-prestasimhs')
            ->assertOk()
            ->assertSee('Rekap Prestasi Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-skpi-mahasiswa')
            ->assertOk()
            ->assertSee('Laporan SKPI Mahasiswa')
            ->assertSee('Periode Yudisium')
            ->assertSee('Periode Masuk')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-skkm')
            ->assertOk()
            ->assertSee('Laporan SKKM Mahasiswa')
            ->assertSee('Semua Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        // Verify Livewire form actions on Rekap Prestasi & Laporan SKPI
        Livewire::test(StudentAchievementRecapReportPage::class)
            ->call('openInNewTab')
            ->assertDispatched('open-report-tab');

        Livewire::test(SkpiListReportPage::class)
            ->call('openInNewTab')
            ->assertDispatched('open-report-tab');

        // Verify SkkmReportPage: switching all_students to '0' reveals required student_id
        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        Livewire::test(SkkmReportPage::class)
            ->assertFormFieldIsHidden('student_id')
            ->fillForm([
                'all_students' => '0',
                'student_id' => null,
            ])
            ->assertFormFieldIsVisible('student_id')
            ->call('showReport')
            ->assertHasFormErrors(['student_id' => 'required'])
            ->fillForm([
                'all_students' => '0',
                'student_id' => $student->getKey(),
            ])
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');
    }

    public function test_all_three_print_and_excel_export_routes_return_200_with_valid_html_and_xlsx(): void
    {
        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $activity = StudentActivity::query()->where('student_id', $student->getKey())->first();

        // 1. Rekap Prestasi Mahasiswa — HTML + Excel
        $achievementHtml = $this->get(route('academic.kemahasiswaan.reports.achievement-recap', [
            'format' => 'html',
            'use_kop' => '1',
        ]));

        $achievementHtml
            ->assertOk()
            ->assertSee('REKAP PRESTASI MAHASISWA')
            ->assertSee('/academic/repp-prestasimhs')
            ->assertSee((string) $student->full_name);

        if ($activity instanceof StudentActivity) {
            $achievementHtml->assertSee((string) $activity->name);
        }

        $achievementExcel = $this->get(route('academic.kemahasiswaan.reports.achievement-recap', [
            'format' => 'excel',
            'use_kop' => '1',
        ]));

        $achievementExcel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $achievementExcel->headers->get('content-type'),
        );
        $this->assertStringStartsWith('PK', (string) $achievementExcel->streamedContent());

        // 2. Laporan SKPI Mahasiswa — HTML + Excel
        $skpiHtml = $this->get(route('academic.kemahasiswaan.reports.skpi', [
            'format' => 'html',
            'use_kop' => '1',
        ]));

        $skpiHtml
            ->assertOk()
            ->assertSee('LAPORAN SKPI MAHASISWA')
            ->assertSee('/academic/repp-skpi-mahasiswa')
            ->assertSee((string) $student->full_name);

        $skpiExcel = $this->get(route('academic.kemahasiswaan.reports.skpi', [
            'format' => 'excel',
            'use_kop' => '1',
        ]));

        $skpiExcel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $skpiExcel->headers->get('content-type'),
        );
        $this->assertStringStartsWith('PK', (string) $skpiExcel->streamedContent());

        // 3. Laporan SKKM Mahasiswa — HTML (all students + single student) + Excel
        $skkmHtmlAll = $this->get(route('academic.kemahasiswaan.reports.skkm', [
            'all_students' => '1',
            'format' => 'html',
            'use_kop' => '1',
        ]));

        $skkmHtmlAll
            ->assertOk()
            ->assertSee('LAPORAN SATUAN KREDIT KEGIATAN MAHASISWA (SKKM)')
            ->assertSee('/academic/repp-skkm')
            ->assertSee((string) $student->full_name);

        $skkmHtmlSingle = $this->get(route('academic.kemahasiswaan.reports.skkm', [
            'all_students' => '0',
            'student_id' => $student->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]));

        $skkmHtmlSingle
            ->assertOk()
            ->assertSee((string) $student->nim)
            ->assertSee((string) $student->full_name);

        $skkmExcel = $this->get(route('academic.kemahasiswaan.reports.skkm', [
            'all_students' => '0',
            'student_id' => $student->getKey(),
            'format' => 'excel',
            'use_kop' => '1',
        ]));

        $skkmExcel->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $skkmExcel->headers->get('content-type'),
        );
        $this->assertStringStartsWith('PK', (string) $skkmExcel->streamedContent());
    }
}
