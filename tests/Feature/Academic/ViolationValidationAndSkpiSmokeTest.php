<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\StudentSkpiReportPage;
use App\Filament\Academic\Pages\StudentViolationValidationPage;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\CreateSkpiProgramSetting;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\EditSkpiProgramSetting;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\ViewSkpiProgramSetting;
use App\Models\Academic\Student;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\StudentAffairs\SkpiProgramSetting;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\User;
use App\Services\Academic\SkpiService;
use App\Services\Academic\StudentViolationService;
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
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY the 3 new Kemahasiswaan deliverables:
 * 1. Pelanggaran > Validasi Pelanggaran (set-validasipelanggaran)
 * 2. SKPI > Setting Informasi Prodi (list-settingskpiprodi CRUD + 4 RichEditor tabs + Format Nomor SKPI)
 * 3. SKPI > SKPI Mahasiswa (repp-skpi) + Bilingual A4 Print Report (rep-skpi/{student})
 */
class ViolationValidationAndSkpiSmokeTest extends TestCase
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
                'username' => 'test_skpi_admin',
                'email' => 'test_skpi_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_validasi_pelanggaran_loads_student_validates_rows_and_recalculates_total_valid_points(): void
    {
        $this->get('/academic/set-validasipelanggaran')
            ->assertOk()
            ->assertSee('Validasi Pelanggaran Mahasiswa')
            ->assertSee('Cari Mahasiswa');

        $studentWithViolations = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $violations = StudentViolation::query()
            ->where('student_id', $studentWithViolations->getKey())
            ->get();

        $this->assertGreaterThanOrEqual(2, $violations->count());

        $pendingViolation = $violations->firstWhere('is_valid', false);
        $this->assertInstanceOf(StudentViolation::class, $pendingViolation);

        $initialValidPoints = (int) $violations->where('is_valid', true)->sum('points');
        $totalPoints = (int) $violations->sum('points');

        // Load student via Livewire and validate pending violation
        $component = Livewire::test(StudentViolationValidationPage::class)
            ->fillForm(['student_id' => $studentWithViolations->getKey()])
            ->call('searchStudent')
            ->assertSet('selectedStudentId', (int) $studentWithViolations->getKey())
            ->assertSet('validationSummary.total_points', $totalPoints)
            ->assertSet('validationSummary.total_valid_points', $initialValidPoints)
            ->assertSee('Informasi Mahasiswa')
            ->assertSee('Data Pelanggaran')
            ->assertSee((string) $pendingViolation->name);

        $component
            ->set("rowForms.{$pendingViolation->getKey()}.is_valid", true)
            ->call('saveValidation')
            ->assertSet('validationSummary.total_valid_points', $initialValidPoints + (int) $pendingViolation->points);

        $pendingViolation->refresh();
        $this->assertTrue((bool) $pendingViolation->is_valid);
        $this->assertSame((int) $this->admin->getKey(), (int) $pendingViolation->validated_by);
        $this->assertNotNull($pendingViolation->validated_at);

        // Uncheck via StudentViolationService::saveStudentViolationsValidation and verify clearing metadata
        $service = app(StudentViolationService::class);
        $updatedCount = $service->saveStudentViolationsValidation(
            (int) $studentWithViolations->getKey(),
            [$pendingViolation->getKey() => ['is_valid' => false]],
            (int) $this->admin->getKey(),
        );

        $this->assertSame(1, $updatedCount);

        $pendingViolation->refresh();
        $this->assertFalse((bool) $pendingViolation->is_valid);
        $this->assertNull($pendingViolation->validated_by);
        $this->assertNull($pendingViolation->validated_at);

        $summaryAfterUncheck = $service->buildStudentViolationValidationSummary((int) $studentWithViolations->getKey());
        $this->assertSame($initialValidPoints, $summaryAfterUncheck['total_valid_points']);

        // Verify student with 0 violations renders clean empty '-' state
        $studentWithoutViolations = Student::query()
            ->withoutUnitScope()
            ->whereDoesntHave('studyProgram', static fn ($q) => $q->whereRaw('1 = 0'))
            ->whereNotIn('id', StudentViolation::query()->pluck('student_id'))
            ->first();

        if ($studentWithoutViolations instanceof Student) {
            Livewire::test(StudentViolationValidationPage::class)
                ->fillForm(['student_id' => $studentWithoutViolations->getKey()])
                ->call('searchStudent')
                ->assertSet('validationSummary.total_points', 0)
                ->assertSet('validationSummary.total_valid_points', 0)
                ->assertSee('Mahasiswa ini belum memiliki data pelanggaran.');
        }
    }

    public function test_setting_informasi_prodi_crud_rich_editor_tabs_and_skpi_number_formatting(): void
    {
        $seededSetting = SkpiProgramSetting::query()->with('studyProgram')->firstOrFail();

        // List, Create, View, and Edit pages all return 200
        $this->get('/academic/list-settingskpiprodi')
            ->assertOk()
            ->assertSee('Setting Informasi Prodi')
            ->assertSee('Daftar Setting Informasi Prodi')
            ->assertSee((string) $seededSetting->studyProgram?->name);

        $this->get('/academic/list-settingskpiprodi/tambah')
            ->assertOk()
            ->assertSee('Detail Setting Informasi Prodi')
            ->assertSee('{{nomor}}')
            ->assertSee('{{bulan_romawi}}')
            ->assertSee('{{bulan_biasa}}')
            ->assertSee('{{tahun}}');

        $this->get("/academic/list-settingskpiprodi/{$seededSetting->getKey()}")
            ->assertOk()
            ->assertSee('Detail Setting Informasi Prodi')
            ->assertSee('Setting KKNI')
            ->assertSee('Kemampuan Kerja')
            ->assertSee('Penguasaan Pengetahuan')
            ->assertSee('Sikap Khusus');

        $this->get("/academic/list-settingskpiprodi/{$seededSetting->getKey()}/edit")
            ->assertOk()
            ->assertSee('Detail Setting Informasi Prodi')
            ->assertSee('Format Nomor SKPI');

        // Verify SkpiService::formatSkpiNumber placeholder substitutions
        $skpiService = app(SkpiService::class);
        $formattedRoman = $skpiService->formatSkpiNumber(
            'SKPI/{{nomor}}/FT/{{bulan_romawi}}/{{tahun}}',
            7,
            Carbon::create(2024, 8, 15),
        );
        $this->assertSame('SKPI/007/FT/VIII/2024', $formattedRoman);

        $formattedNumeric = $skpiService->formatSkpiNumber(
            'DOC-{{nomor}}-{{bulan_biasa}}-{{tahun}}',
            42,
            Carbon::create(2026, 3, 1),
        );
        $this->assertSame('DOC-042-03-2026', $formattedNumeric);

        // Create a second SkpiProgramSetting on an unconfigured StudyProgram via Livewire CreateSkpiProgramSetting
        $otherProgram = StudyProgram::query()
            ->withoutUnitScope()
            ->whereNotIn('id', SkpiProgramSetting::query()->pluck('study_program_id'))
            ->first();

        if (! $otherProgram instanceof StudyProgram) {
            $facultyId = (int) $seededSetting->studyProgram->faculty_id;
            $otherProgram = StudyProgram::query()->create([
                'faculty_id' => $facultyId,
                'code' => 'SKPI-SYN-02',
                'name' => 'Teknik Sistem Informasi Sintetis',
                'degree_level' => 'S1',
                'is_active' => true,
            ]);
        }

        $furtherLevel = RefEducationLevel::query()->orderByDesc('sort_order')->firstOrFail();

        Livewire::test(CreateSkpiProgramSetting::class)
            ->fillForm([
                'study_program_id' => $otherProgram->getKey(),
                'further_education_level_id' => $furtherLevel->getKey(),
                'admission_requirements' => 'Lulus SMA/SMK dan seleksi masuk',
                'admission_requirements_en' => 'High school graduate and entrance exam',
                'study_duration' => '8 Semester',
                'education_type' => 'Akademik',
                'education_type_en' => 'Academic',
                'further_education_type' => 'Program Magister',
                'further_education_type_en' => 'Master Program',
                'kkni_level' => 'Level 6',
                'professional_status' => 'Calon Analis Sistem',
                'instruction_language' => 'Bahasa Indonesia',
                'instruction_language_en' => 'Indonesian',
                'skpi_number_format' => 'SKPI/{{nomor}}/SI/{{bulan_romawi}}/{{tahun}}',
                'kkni_introduction' => '<p>Pendahuluan SKPI Sintetis ID.</p>',
                'kkni_introduction_en' => '<p>Synthetic SKPI Introduction EN.</p>',
                'kkni_info' => '<p>Info KKNI Sintetis ID.</p>',
                'kkni_info_en' => '<p>Synthetic KKNI Info EN.</p>',
                'working_capability' => '<ul><li>Kemampuan kerja sintetis ID.</li></ul>',
                'working_capability_en' => '<ul><li>Synthetic working capability EN.</li></ul>',
                'knowledge_competency' => '<ul><li>Penguasaan pengetahuan sintetis ID.</li></ul>',
                'knowledge_competency_en' => '<ul><li>Synthetic knowledge competency EN.</li></ul>',
                'special_attitude' => '<ul><li>Sikap khusus sintetis ID.</li></ul>',
                'special_attitude_en' => '<ul><li>Synthetic special attitude EN.</li></ul>',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = SkpiProgramSetting::query()
            ->where('study_program_id', $otherProgram->getKey())
            ->firstOrFail();

        $this->assertSame('SKPI/{{nomor}}/SI/{{bulan_romawi}}/{{tahun}}', $created->skpi_number_format);
        $this->assertStringContainsString('Kemampuan kerja sintetis ID.', (string) $created->working_capability);
        $this->assertStringContainsString('Sikap khusus sintetis ID.', (string) $created->special_attitude);

        // Update via Livewire EditSkpiProgramSetting
        Livewire::test(EditSkpiProgramSetting::class, ['record' => $created->getKey()])
            ->fillForm([
                'study_duration' => '7-8 Semester',
                'special_attitude' => '<p>Sikap khusus diperbarui.</p>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame('7-8 Semester', $created->study_duration);
        $this->assertStringContainsString('Sikap khusus diperbarui.', (string) $created->special_attitude);

        // Delete via Livewire ViewSkpiProgramSetting header action
        Livewire::test(ViewSkpiProgramSetting::class, ['record' => $created->getKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('skpi_program_settings', [
            'id' => $created->getKey(),
        ]);
    }

    public function test_skpi_mahasiswa_readiness_page_and_bilingual_a4_print_report(): void
    {
        $this->get('/academic/repp-skpi')
            ->assertOk()
            ->assertSee('SKPI Mahasiswa')
            ->assertSee('Laporan SKPI Mahasiswa')
            ->assertSee('Cetak SKPI');

        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        // Ensure primary student has a valid show_in_skpi activity & Kampus Berdampak activity
        $validSkpiActivity = StudentActivity::query()
            ->where('student_id', $student->getKey())
            ->where('validation_status', StudentActivity::VALIDATION_VALID)
            ->where('show_in_skpi', true)
            ->first();
        $this->assertInstanceOf(StudentActivity::class, $validSkpiActivity);

        $kampusBerdampak = SupportingActivityParticipant::query()
            ->with('supportingActivity')
            ->where('student_id', $student->getKey())
            ->first();
        $this->assertInstanceOf(SupportingActivityParticipant::class, $kampusBerdampak);

        // Select student on StudentSkpiReportPage and verify readiness badges + print URL
        Livewire::test(StudentSkpiReportPage::class)
            ->fillForm(['student_id' => $student->getKey()])
            ->call('searchStudent')
            ->assertSet('studentId', (int) $student->getKey())
            ->assertSet('readinessSummary.has_student', true)
            ->assertSee('IPK')
            ->assertSee('MK Tidak Lulus')
            ->assertSee('Tagihan')
            ->assertSee('SKS Lulus')
            ->assertSee('Sisa MK Wajib')
            ->assertSee('Lulus Skripsi')
            ->assertSee(route('academic.kemahasiswaan.skpi.print', ['student' => $student->getKey()]))
            ->call('resetFilter')
            ->assertSet('studentId', null);

        // Render authenticated bilingual A4 printable SKPI report (rep-skpi/{student})
        $expectedActivityPoints = (int) StudentActivity::query()
            ->where('student_id', $student->getKey())
            ->where('validation_status', StudentActivity::VALIDATION_VALID)
            ->sum('points');

        $this->get(route('academic.kemahasiswaan.skpi.print', ['student' => $student->getKey()]))
            ->assertOk()
            ->assertSee('Laporan SKPI Mahasiswa')
            ->assertSee('Surat Keterangan Pendamping Ijazah')
            ->assertSee('DIPLOMA SUPPLEMENT')
            ->assertSee('01. INFORMASI TENTANG IDENTITAS DIRI PEMEGANG SKPI.')
            ->assertSee('02. INFORMASI TENTANG IDENTITAS DIRI PENYELENGGARA PROGRAM.')
            ->assertSee('03. INFORMASI TENTANG KUALIFIKASI DAN HASIL YANG DICAPAI.')
            ->assertSee('04. Informasi Tambahan')
            ->assertSee('04. Additional Informations')
            ->assertSee('05. KERANGKA KUALIFIKASI NASIONAL INDONESIA (KKNI).')
            ->assertSee('06. KAMPUS BERDAMPAK')
            ->assertSee('Bentuk Kegiatan Kampus Berdampak yang pernah diikuti')
            ->assertSee('POIN KEMAHASISWAAN')
            ->assertSee((string) $expectedActivityPoints)
            ->assertSee((string) $student->full_name)
            ->assertSee((string) $validSkpiActivity->name)
            ->assertSee((string) $kampusBerdampak->supportingActivity?->name)
            ->assertSee('PENDIDIKAN / GELAR AKADEMIK')
            ->assertSee('/academic/repp-skpi');
    }
}
