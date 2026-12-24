<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\SemesterStatusPage;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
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
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik:
 * - Perkuliahan > Administrasi > Status Semester (/academic/set-semester)
 * - Laporan > Administrasi > Status Semester Mahasiswa (repp-statussemester / rep-statussemester)
 * - Laporan > Administrasi > Rekap Mahasiswa (repp-rekapmhsprodi / rep-rekapmhsprodi)
 * - Laporan > Administrasi > Status Mahasiswa (repp-statusmhs / rep-statusmhs)
 */
class SemesterStatusAndAdminReportsSmokeTest extends TestCase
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

    public function test_semester_status_page_renders_and_executes_generate_recalculate_and_drilldown_actions(): void
    {
        $response = $this->get('/academic/set-semester');
        $response->assertOk();
        $response->assertSee('Status Semester');
        $response->assertSee('Daftar Status Semester Mahasiswa');
        $response->assertSee('Mahasiswa Aktif');
        $response->assertSee('Mahasiswa Non Aktif');
        $response->assertSee('Mahasiswa Skripsi');
        $response->assertSee('Mahasiswa Lulus');

        $service = app(SemesterStatusService::class);
        $periodId = $service->resolveDefaultAcademicPeriodId();
        $unitKey = $service->resolveDefaultUnitKey();
        $this->assertNotNull($periodId);

        $beforeCount = StudentSemesterStatus::query()
            ->where('ref_academic_period_id', $periodId)
            ->count();
        $totalStudents = Student::query()->withoutUnitScope()->count();
        $this->assertGreaterThan($beforeCount, $totalStudents, 'Seeder must leave ungenerated students so Belum Ada > 0.');

        // 1. Checkbox validation blocks Generate Status Semester when unchecked
        Livewire::test(SemesterStatusPage::class)
            ->callAction('generateSemesterStatus', data: ['confirmed' => false])
            ->assertHasActionErrors(['confirmed']);

        $this->assertSame(
            $beforeCount,
            StudentSemesterStatus::query()->where('ref_academic_period_id', $periodId)->count(),
        );

        // 2. Checked Generate Status Semester creates missing AKM rows cleanly
        Livewire::test(SemesterStatusPage::class)
            ->callAction('generateSemesterStatus', data: ['confirmed' => true])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $afterCount = StudentSemesterStatus::query()
            ->where('ref_academic_period_id', $periodId)
            ->count();
        $this->assertGreaterThan($beforeCount, $afterCount);

        // 3. Hitung Ulang actions (Nilai & Indeks Prestasi, Batas SKS, SKS Semester) execute cleanly
        Livewire::test(SemesterStatusPage::class)
            ->callAction('recalculateGradesAndGpa')
            ->assertHasNoActionErrors()
            ->assertNotified()
            ->callAction('recalculateCreditLimits')
            ->assertHasNoActionErrors()
            ->assertNotified()
            ->callAction('recalculateSemesterCredits')
            ->assertHasNoActionErrors()
            ->assertNotified();

        // 4. Matrix cell drilldown opens modal and loads matching students
        Livewire::test(SemesterStatusPage::class)
            ->call('openMetricDetail', $unitKey, 'aktif', 'Universitas', 'Aktif')
            ->assertActionMounted('metricDetail')
            ->assertSet('detailModalTitle', 'Aktif — Universitas');
    }

    public function test_all_three_laporan_administrasi_filter_pages_return_200(): void
    {
        $this->get('/academic/repp-statussemester')
            ->assertOk()
            ->assertSee('Laporan status Semester Mahasiswa');

        $this->get('/academic/repp-rekapmhsprodi')
            ->assertOk()
            ->assertSee('Rekap Mahasiswa');

        $this->get('/academic/repp-statusmhs')
            ->assertOk()
            ->assertSee('Rekap Status Akademik');
    }

    public function test_all_three_laporan_administrasi_html_and_excel_outputs_return_200(): void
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

        // 1. rep-statussemester (HTML + Excel)
        $this->get(route('academic.reports.semester-status', array_merge($baseQuery, [
            'show_contact' => '1',
            'format' => 'html',
        ])))
            ->assertOk()
            ->assertSee('LAPORAN STATUS SEMESTER MAHASISWA')
            ->assertSee('/academic/repp-statussemester');

        $this->get(route('academic.reports.semester-status', array_merge($baseQuery, [
            'show_contact' => '1',
            'format' => 'xlsx',
        ])))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 2. rep-rekapmhsprodi (HTML + Excel)
        $this->get(route('academic.reports.student-program-recap', array_merge($baseQuery, [
            'format' => 'html',
        ])))
            ->assertOk()
            ->assertSee('LAPORAN REKAP MAHASISWA PER PROGRAM STUDI')
            ->assertSee('/academic/repp-rekapmhsprodi');

        $this->get(route('academic.reports.student-program-recap', array_merge($baseQuery, [
            'format' => 'xlsx',
        ])))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 3. rep-statusmhs (HTML + Excel)
        $this->get(route('academic.reports.student-academic-status', array_merge($baseQuery, [
            'format' => 'html',
        ])))
            ->assertOk()
            ->assertSee('REKAP STATUS AKADEMIK MAHASISWA')
            ->assertSee('/academic/repp-statusmhs');

        $this->get(route('academic.reports.student-academic-status', array_merge($baseQuery, [
            'format' => 'xlsx',
        ])))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
