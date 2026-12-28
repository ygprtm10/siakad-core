<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\StudentSkpiReportPage;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\CreateSkpiProgramSetting;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\EditSkpiProgramSetting;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\ViewSkpiProgramSetting;
use App\Models\Academic\Student;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\StudentAffairs\SkpiProgramSetting;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\User;
use App\Services\Academic\SkpiService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\ActivityValidationAndViolationsSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SkpiProgramSettingSeeder;
use Database\Seeders\StudentActivitySeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\SupportingActivitySeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\ViolationValidationAndSkpiSeeder;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY SIM Akademik Kemahasiswaan > SKPI:
 * 1. Rendered /academic sidebar contains SKPI, Setting Informasi Prodi, and SKPI Mahasiswa
 * 2. Setting Informasi Prodi (list-settingskpiprodi CRUD + 4 RichEditor tabs + Format Nomor SKPI)
 * 3. SKPI Mahasiswa (repp-skpi) + Bilingual A4 Print Report (rep-skpi/{student})
 */
class SkpiSmokeTest extends TestCase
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
            SkpiProgramSettingSeeder::class,
            ViolationValidationAndSkpiSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Synthetic SKPI Verifier',
                'username' => 'test_skpi_verifier',
                'email' => 'test_skpi_verifier@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_academic_sidebar_renders_kemahasiswaan_skpi_and_both_submenus(): void
    {
        $response = $this->get('/academic')
            ->assertOk()
            ->assertSee('Kemahasiswaan')
            ->assertSee('SKPI')
            ->assertSee('Setting Informasi Prodi')
            ->assertSee('SKPI Mahasiswa');

        $panel = Filament::getPanel('academic');
        $navigation = $panel->getNavigation();

        /** @var NavigationGroup|null $kemahasiswaanGroup */
        $kemahasiswaanGroup = collect($navigation)->first(
            static fn (NavigationGroup $group): bool => $group->getLabel() === 'Kemahasiswaan',
        );

        $this->assertInstanceOf(NavigationGroup::class, $kemahasiswaanGroup);

        $parentLabels = collect($kemahasiswaanGroup->getItems())
            ->map(static fn (NavigationItem $item): string => (string) $item->getLabel())
            ->values()
            ->all();

        $this->assertSame(['Aktivitas', 'Pelanggaran', 'SKPI'], $parentLabels);

        /** @var NavigationItem|null $skpiParent */
        $skpiParent = collect($kemahasiswaanGroup->getItems())->first(
            static fn (NavigationItem $item): bool => $item->getLabel() === 'SKPI',
        );

        $this->assertInstanceOf(NavigationItem::class, $skpiParent);

        $childLabels = collect($skpiParent->getChildItems())
            ->map(static fn (NavigationItem $child): string => (string) $child->getLabel())
            ->values()
            ->all();

        $this->assertSame(['Setting Informasi Prodi', 'SKPI Mahasiswa'], $childLabels);
        $this->assertStringContainsString('/academic/list-settingskpiprodi', $response->getContent());
        $this->assertStringContainsString('/academic/repp-skpi', $response->getContent());
    }

    public function test_setting_informasi_prodi_crud_four_rich_editor_tabs_and_format_skpi_number(): void
    {
        $seededSetting = SkpiProgramSetting::query()->with('studyProgram')->firstOrFail();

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

        $this->assertSame(
            'SKPI/007/FT/VIII/2024',
            app(SkpiService::class)->formatSkpiNumber(
                'SKPI/{{nomor}}/FT/{{bulan_romawi}}/{{tahun}}',
                7,
                Carbon::parse('2024-08-15'),
            ),
        );

        $otherProgram = StudyProgram::query()
            ->withoutUnitScope()
            ->whereNotIn('id', SkpiProgramSetting::query()->pluck('study_program_id'))
            ->first();

        if (! $otherProgram instanceof StudyProgram) {
            $otherProgram = StudyProgram::query()->create([
                'faculty_id' => (int) $seededSetting->studyProgram->faculty_id,
                'code' => 'SKPI-TEST-02',
                'name' => 'Teknik Komputer Sintetis',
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
                'admission_requirements_en' => 'Senior high school graduate and entrance selection',
                'study_duration' => '8 Semester',
                'education_type' => 'Akademik',
                'education_type_en' => 'Academic',
                'further_education_type' => 'Program Magister',
                'further_education_type_en' => 'Master Program',
                'kkni_level' => 'Level 6',
                'professional_status' => 'Calon Rekayasa Sistem',
                'instruction_language' => 'Bahasa Indonesia',
                'instruction_language_en' => 'Indonesian',
                'skpi_number_format' => 'SKPI/{{nomor}}/FT/{{bulan_romawi}}/{{tahun}}',
                'kkni_introduction' => '<p>Pendahuluan KKNI ID.</p>',
                'kkni_introduction_en' => '<p>KKNI Introduction EN.</p>',
                'kkni_info' => '<p>Info KKNI ID.</p>',
                'kkni_info_en' => '<p>KKNI Info EN.</p>',
                'working_capability' => '<ul><li>Kemampuan kerja ID.</li></ul>',
                'working_capability_en' => '<ul><li>Working capability EN.</li></ul>',
                'knowledge_competency' => '<ul><li>Penguasaan pengetahuan ID.</li></ul>',
                'knowledge_competency_en' => '<ul><li>Knowledge competency EN.</li></ul>',
                'special_attitude' => '<ul><li>Sikap khusus ID.</li></ul>',
                'special_attitude_en' => '<ul><li>Special attitude EN.</li></ul>',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = SkpiProgramSetting::query()
            ->where('study_program_id', $otherProgram->getKey())
            ->firstOrFail();

        Livewire::test(EditSkpiProgramSetting::class, ['record' => $created->getKey()])
            ->fillForm([
                'study_duration' => '8 Semester (4 Tahun)',
                'knowledge_competency' => '<p>Penguasaan pengetahuan diperbarui.</p>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame('8 Semester (4 Tahun)', $created->study_duration);
        $this->assertStringContainsString('Penguasaan pengetahuan diperbarui.', (string) $created->knowledge_competency);

        Livewire::test(ViewSkpiProgramSetting::class, ['record' => $created->getKey()])
            ->callAction('delete');

        $this->assertDatabaseMissing('skpi_program_settings', [
            'id' => $created->getKey(),
        ]);
    }

    public function test_skpi_mahasiswa_page_and_bilingual_a4_print_report_render_all_six_sections(): void
    {
        $this->get('/academic/repp-skpi')
            ->assertOk()
            ->assertSee('SKPI Mahasiswa')
            ->assertSee('Laporan SKPI Mahasiswa')
            ->assertSee('Cetak SKPI');

        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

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
            ->assertSee(route('academic.kemahasiswaan.skpi.print', ['student' => $student->getKey()]));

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
            ->assertSee('POIN KEMAHASISWAAN')
            ->assertSee((string) $expectedActivityPoints)
            ->assertSee((string) $validSkpiActivity->name)
            ->assertSee((string) $kampusBerdampak->supportingActivity?->name)
            ->assertSee('/academic/repp-skpi');
    }
}
