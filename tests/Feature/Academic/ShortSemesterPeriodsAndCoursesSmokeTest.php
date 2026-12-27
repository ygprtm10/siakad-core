<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\CreateShortSemesterRegistrants;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\ListShortSemesterCourses;
use App\Filament\Academic\Resources\ShortSemesterCourses\Pages\ViewShortSemesterCourse;
use App\Filament\Academic\Resources\ShortSemesterPeriods\Pages\CreateShortSemesterPeriod;
use App\Filament\Academic\Resources\ShortSemesterPeriods\Pages\EditShortSemesterPeriod;
use App\Filament\Academic\Resources\ShortSemesterPeriods\Pages\ViewShortSemesterPeriod;
use App\Models\Academic\Course;
use App\Models\Academic\ShortSemesterCourse;
use App\Models\Academic\ShortSemesterImportLog;
use App\Models\Academic\ShortSemesterPeriod;
use App\Models\Academic\ShortSemesterRegistration;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\ShortSemesterCourseService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\GraduationParticipantsAndShortSemesterSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\ShortSemesterPeriodsSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudyProgramCurriculumSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY the 2 new submenus under
 * SIM Akademik Perkuliahan > Semester Pendek:
 * 1. Periode Semester Pendek (list, create/view/edit/delete, Set Aktif single-active guarantee)
 * 2. Buka Mata Kuliah dan Kelas (list without Aksi dropdown, Tambah Pendaftar staging + save,
 *    Detail tabs, 3-sheet Excel template download + Excel import + Log Import audit row)
 */
class ShortSemesterPeriodsAndCoursesSmokeTest extends TestCase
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
            CourseCatalogSeeder::class,
            StudyProgramCurriculumSeeder::class,
            StudentSeeder::class,
            GraduationParticipantsAndShortSemesterSeeder::class,
            ShortSemesterPeriodsSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Short Semester Admin',
                'username' => 'test_short_semester_admin',
                'email' => 'test_short_semester_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_periode_semester_pendek_crud_and_single_active_guarantee(): void
    {
        // 1. List and Create pages return HTTP 200 with seeded historical periods
        $this->get('/academic/list-semesterpendek')
            ->assertOk()
            ->assertSee('Periode Semester Pendek')
            ->assertSee('Daftar Periode Semester Pendek')
            ->assertSee('20223')
            ->assertSee('2022 Pendek');

        $this->get('/academic/list-semesterpendek/tambah')
            ->assertOk()
            ->assertSee('Data Periode Semester Pendek')
            ->assertSee('Detail Periode')
            ->assertSee('Detail Aturan');

        // 2. Create period 20263 via CreateShortSemesterPeriod
        Livewire::test(CreateShortSemesterPeriod::class)
            ->fillForm([
                'academic_year' => '2026/2027',
                'code' => '20263',
                'name' => '2026 Pendek',
                'short_name' => '2026 SP',
                'is_active' => false,
                'offering_start_date' => '2026-07-01',
                'offering_end_date' => '2026-07-15',
                'lecture_start_date' => '2026-07-20',
                'lecture_end_date' => '2026-08-29',
                'min_applicants' => 10,
                'show_fee_estimation' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $period2026 = ShortSemesterPeriod::query()->where('code', '20263')->firstOrFail();
        $period2022 = ShortSemesterPeriod::query()->where('code', '20223')->firstOrFail();

        $this->assertFalse($period2026->is_active);
        $this->assertSame(10, (int) $period2026->min_applicants);
        $this->assertTrue($period2026->show_fee_estimation);

        // 3. View & Edit pages return HTTP 200
        $this->get("/academic/list-semesterpendek/{$period2026->getKey()}")
            ->assertOk()
            ->assertSee('Data Periode Semester Pendek')
            ->assertSee('20263')
            ->assertSee('Set Aktif');

        $this->get("/academic/list-semesterpendek/{$period2026->getKey()}/edit")
            ->assertOk()
            ->assertSee('Data Periode Semester Pendek');

        // 4. Activate 20263 via Set Aktif action
        Livewire::test(ViewShortSemesterPeriod::class, ['record' => $period2026->getKey()])
            ->assertActionVisible('setActive')
            ->callAction('setActive')
            ->assertHasNoActionErrors()
            ->assertActionHidden('setActive');

        $this->assertTrue($period2026->fresh()->is_active);
        $this->assertSame(1, ShortSemesterPeriod::query()->where('is_active', true)->count());

        // 5. Activate 20223 via Set Aktif -> guarantees ONLY ONE period is active
        Livewire::test(ViewShortSemesterPeriod::class, ['record' => $period2022->getKey()])
            ->callAction('setActive')
            ->assertHasNoActionErrors();

        $this->assertTrue($period2022->fresh()->is_active);
        $this->assertFalse($period2026->fresh()->is_active);
        $this->assertSame(1, ShortSemesterPeriod::query()->where('is_active', true)->count());

        // 6. Edit 20263 cleanly
        Livewire::test(EditShortSemesterPeriod::class, ['record' => $period2026->getKey()])
            ->fillForm([
                'academic_year' => '2026/2027',
                'code' => '20263',
                'name' => '2026 Pendek Revisi',
                'short_name' => '2026 SP Rev',
                'is_active' => false,
                'offering_start_date' => '2026-07-02',
                'offering_end_date' => '2026-07-16',
                'lecture_start_date' => '2026-07-21',
                'lecture_end_date' => '2026-08-30',
                'min_applicants' => 15,
                'show_fee_estimation' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $period2026->refresh();
        $this->assertSame('2026 Pendek Revisi', $period2026->name);
        $this->assertSame(15, (int) $period2026->min_applicants);

        // 7. Delete 20263 cleanly from View page
        Livewire::test(ViewShortSemesterPeriod::class, ['record' => $period2026->getKey()])
            ->callAction('delete')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('short_semester_periods', ['id' => $period2026->getKey()]);
    }

    public function test_buka_mata_kuliah_dan_kelas_add_registrants_detail_tabs_and_delete(): void
    {
        $period2022 = ShortSemesterPeriod::query()->where('code', '20223')->firstOrFail();
        $period2022->update(['is_active' => true, 'min_applicants' => 2]);

        $course = Course::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $students = Student::query()->withoutUnitScope()->orderBy('id')->limit(2)->get();
        $this->assertCount(2, $students);

        // 1. List & Add Registrants pages return HTTP 200 (and NO deferred Aksi dropdown on list)
        $this->get('/academic/list-mkpendek')
            ->assertOk()
            ->assertSee('Pembukaan Mata Kuliah dan Kelas Semester Pendek')
            ->assertSee('Tambah Pendaftar Semester Pendek')
            ->assertSee('Import')
            ->assertSee('Data kosong');

        Livewire::test(ListShortSemesterCourses::class)
            ->assertActionExists('addRegistrants')
            ->assertActionExists('importExcel')
            ->assertActionExists('importLogs')
            ->assertActionDoesNotExist('generateClass');

        $this->get('/academic/list-mkpendek/tambah')
            ->assertOk()
            ->assertSee('Tambah Pendaftar')
            ->assertSee('Tambahkan Pendaftar')
            ->assertSee('Pendaftar Ditambahkan (0)');

        // 2. Stage 2 students (blocking duplicate cleanly) and save registrants
        $studentA = $students[0];
        $studentB = $students[1];

        Livewire::test(CreateShortSemesterRegistrants::class)
            ->fillForm([
                'curriculum_year' => (string) $course->curriculum_year,
                'course_id' => (int) $course->getKey(),
                'selected_student_id' => (int) $studentA->getKey(),
            ])
            ->call('stageSelectedStudent')
            ->assertSet('stagedStudentIds', [(int) $studentA->getKey()])
            // Attempt duplicate staging of studentA -> must not duplicate
            ->set('data.selected_student_id', (int) $studentA->getKey())
            ->call('stageSelectedStudent')
            ->assertSet('stagedStudentIds', [(int) $studentA->getKey()])
            // Stage studentB
            ->set('data.selected_student_id', (int) $studentB->getKey())
            ->call('stageSelectedStudent')
            ->assertSet('stagedStudentIds', [(int) $studentA->getKey(), (int) $studentB->getKey()])
            ->call('saveRegistrants')
            ->assertHasNoFormErrors();

        $offering = ShortSemesterCourse::query()
            ->where('short_semester_period_id', $period2022->getKey())
            ->where('course_id', $course->getKey())
            ->firstOrFail();

        $this->assertSame(2, (int) $offering->registered_count);
        $this->assertSame(ShortSemesterCourse::STATUS_QUOTA_MET, $offering->status);
        $this->assertSame(2, ShortSemesterRegistration::query()->where('short_semester_course_id', $offering->getKey())->count());

        // 3. Visit Detail page (HTTP 200) and verify both tabs
        $this->get("/academic/list-mkpendek/{$offering->getKey()}")
            ->assertOk()
            ->assertSee('Detail Mata Kuliah Semester Pendek')
            ->assertSee('Daftar Pendaftar & Peserta')
            ->assertSee('Daftar Kelas Semester Pendek')
            ->assertSee((string) $studentA->nim)
            ->assertSee((string) $studentB->nim);

        $firstRegistration = ShortSemesterRegistration::query()
            ->where('short_semester_course_id', $offering->getKey())
            ->orderBy('id')
            ->firstOrFail();

        Livewire::test(ViewShortSemesterCourse::class, ['record' => $offering->getKey()])
            ->assertCanSeeTableRecords([$firstRegistration])
            ->call('setActiveTab', 'classes')
            ->assertSee('Belum ada kelas semester pendek yang dibuka untuk mata kuliah ini')
            ->call('setActiveTab', 'registrations')
            ->callTableAction('deleteRegistration', $firstRegistration)
            ->assertHasNoTableActionErrors();

        $offering->refresh();
        $this->assertSame(1, (int) $offering->registered_count);
        $this->assertSame(ShortSemesterCourse::STATUS_WAITING, $offering->status);

        // 4. Delete offering cleanly
        Livewire::test(ViewShortSemesterCourse::class, ['record' => $offering->getKey()])
            ->callAction('delete')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('short_semester_courses', ['id' => $offering->getKey()]);
    }

    public function test_template_download_excel_import_and_log_import_audit(): void
    {
        $period2022 = ShortSemesterPeriod::query()->where('code', '20223')->firstOrFail();
        $course = Course::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        // 0. Verify Log Import modal shows empty state "Tidak ada data" before any import
        $emptyLogComponent = Livewire::test(ListShortSemesterCourses::class)
            ->mountAction('importLogs')
            ->assertActionMounted('importLogs');
        $mountedEmpty = $emptyLogComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedEmpty);
        $this->assertSame('Log Import Pengajuan MK dan Pendaftar SP', (string) $mountedEmpty->getModalHeading());
        $this->assertStringContainsString('Tidak ada data', $mountedEmpty->getModalContent()?->render() ?? '');
        $emptyLogComponent->unmountAction();

        // 1. Authenticated 3-sheet Excel template download returns valid .xlsx
        $response = $this->get('/academic/semester-pendek/template-import');
        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type'),
        );

        $content = $response->streamedContent();
        $this->assertNotEmpty($content);

        $tempTemplate = tempnam(sys_get_temp_dir(), 'sp_tpl_').'.xlsx';
        file_put_contents($tempTemplate, $content);

        try {
            $loaded = IOFactory::load($tempTemplate);
            $this->assertSame(
                ['Format Isian', 'Referensi Mata Kuliah', 'Daftar Periode Akademik'],
                $loaded->getSheetNames(),
            );
            $this->assertSame('ID PERIODE', (string) $loaded->getSheetByName('Format Isian')?->getCell('A1')->getValue());
            $this->assertSame('NIM', (string) $loaded->getSheetByName('Format Isian')?->getCell('F1')->getValue());
            $this->assertSame('Kode Periode Akademik', (string) $loaded->getSheetByName('Daftar Periode Akademik')?->getCell('A1')->getValue());
            $loaded->disconnectWorksheets();
        } finally {
            @unlink($tempTemplate);
        }

        // 2. Build synthetic .xlsx with 1 valid row + 1 invalid NIM row and import
        $importWorkbook = new Spreadsheet();
        $sheet = $importWorkbook->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray(['ID PERIODE', 'ID KURIKULUM', 'KODE MK', 'NAMA MK', 'SKS MK', 'NIM', 'NAMA'], null, 'A1');
        $sheet->fromArray([
            $period2022->code,
            (string) $course->curriculum_year,
            (string) $course->code,
            (string) $course->name,
            (string) $course->formatted_credits,
            (string) $student->nim,
            (string) $student->full_name,
        ], null, 'A2');
        $sheet->fromArray([
            $period2022->code,
            (string) $course->curriculum_year,
            (string) $course->code,
            (string) $course->name,
            (string) $course->formatted_credits,
            'NIM-TIDAK-ADA-99999',
            'Mahasiswa Tidak Ditemukan',
        ], null, 'A3');

        $tempImport = tempnam(sys_get_temp_dir(), 'sp_imp_').'.xlsx';
        (new Xlsx($importWorkbook))->save($tempImport);
        $importWorkbook->disconnectWorksheets();

        try {
            $log = app(ShortSemesterCourseService::class)->importFromExcel(
                $tempImport,
                (int) $this->admin->getKey(),
            );
        } finally {
            @unlink($tempImport);
        }

        $this->assertInstanceOf(ShortSemesterImportLog::class, $log);
        $this->assertSame(2, (int) $log->total_rows);
        $this->assertSame(1, (int) $log->success_count);
        $this->assertSame(1, (int) $log->failed_count);
        $this->assertDatabaseHas('short_semester_import_logs', [
            'id' => $log->getKey(),
            'total_rows' => 2,
            'success_count' => 1,
            'failed_count' => 1,
        ]);

        $offering = ShortSemesterCourse::query()
            ->where('short_semester_period_id', $period2022->getKey())
            ->where('course_id', $course->getKey())
            ->firstOrFail();

        $this->assertSame(1, (int) $offering->registered_count);
        $this->assertDatabaseHas('short_semester_registrations', [
            'short_semester_course_id' => $offering->getKey(),
            'student_id' => $student->getKey(),
            'status' => ShortSemesterRegistration::STATUS_REGISTERED,
        ]);

        // 3. Verify Log Import modal renders the recorded audit log cleanly
        $logComponent = Livewire::test(ListShortSemesterCourses::class)
            ->mountAction('importLogs')
            ->assertActionMounted('importLogs');
        $mountedLog = $logComponent->instance()->getMountedAction();
        $this->assertNotNull($mountedLog);
        $this->assertSame('Log Import Pengajuan MK dan Pendaftar SP', (string) $mountedLog->getModalHeading());
        $logHtml = $mountedLog->getModalContent()?->render() ?? '';
        $this->assertStringContainsString('Waktu Request Mulai', $logHtml);
        $this->assertStringContainsString((string) $log->notes, $logHtml);
        $logComponent->unmountAction();
    }
}
