<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Enums\WorkUnitLevel;
use App\Filament\Academic\Pages\UniversityProfilePage;
use App\Filament\Academic\Resources\Faculties\FacultyResource;
use App\Filament\Academic\Resources\Faculties\Pages\CreateFaculty;
use App\Filament\Academic\Resources\Faculties\Pages\EditFaculty;
use App\Filament\Academic\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Academic\Resources\Faculties\Pages\ViewFaculty;
use App\Filament\Academic\Resources\LearningSystems\LearningSystemResource;
use App\Filament\Academic\Resources\LearningSystems\Pages\ManageLearningSystems;
use App\Filament\Academic\Resources\StudyConcentrations\Pages\ManageStudyConcentrations;
use App\Filament\Academic\Resources\StudyConcentrations\StudyConcentrationResource;
use App\Filament\Academic\Resources\StudyPrograms\Pages\CreateStudyProgram;
use App\Filament\Academic\Resources\StudyPrograms\Pages\EditStudyProgram;
use App\Filament\Academic\Resources\StudyPrograms\Pages\ListStudyPrograms;
use App\Filament\Academic\Resources\StudyPrograms\Pages\ViewStudyProgram;
use App\Filament\Academic\Resources\StudyPrograms\StudyProgramResource;
use App\Filament\Academic\Resources\UniversityEducationLevels\Pages\ManageUniversityEducationLevels;
use App\Filament\Academic\Resources\UniversityEducationLevels\UniversityEducationLevelResource;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefStudyConcentration;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\SpmbReferenceSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comprehensive Feature & Livewire tests for the 5 SIM Akademik (/academic)
 * Data Pelengkap > Perguruan Tinggi resources:
 * - Fakultas (FacultyResource — list-fakultas)
 * - Program Studi (StudyProgramResource — list-prodi)
 * - Konsentrasi (StudyConcentrationResource — ms-bidangstudi)
 * - Tingkat Pendidikan Universitas (UniversityEducationLevelResource — ms-jenjang)
 * - Sistem Kuliah (LearningSystemResource — ms-sistemkuliah)
 */
class HigherEducationReferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_academic_panel_groups_all_six_higher_education_menus_under_sidebar_navigation(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $panel = Filament::getPanel('academic');

        // Confirm /academic preserves sidebar navigation (not top navigation).
        $this->assertFalse($panel->hasTopNavigation());

        $expectedHierarchy = [
            [UniversityProfilePage::class, 1, 'Data Perguruan Tinggi', 'data-universitas'],
            [FacultyResource::class, 2, 'Fakultas', 'list-fakultas'],
            [StudyProgramResource::class, 3, 'Program Studi', 'list-prodi'],
            [StudyConcentrationResource::class, 4, 'Konsentrasi', 'ms-bidangstudi'],
            [UniversityEducationLevelResource::class, 5, 'Tingkat Pendidikan Universitas', 'ms-jenjang'],
            [LearningSystemResource::class, 6, 'Sistem Kuliah', 'ms-sistemkuliah'],
        ];

        foreach ($expectedHierarchy as [$entityClass, $sort, $label, $slug]) {
            $this->assertSame('Data Pelengkap', $entityClass::getNavigationGroup());
            $this->assertSame('Perguruan Tinggi', $entityClass::getNavigationParentItem());
            $this->assertSame($sort, $entityClass::getNavigationSort());
            $this->assertSame($label, $entityClass::getNavigationLabel());
            $this->assertSame($slug, $entityClass::getSlug());
        }

        // Confirm all 5 new/upgraded resource index routes return HTTP 200.
        $this->actingAs($superAdmin)->get('/academic/list-fakultas')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/list-prodi')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/ms-bidangstudi')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/ms-jenjang')->assertOk();
        $this->actingAs($superAdmin)->get('/academic/ms-sistemkuliah')->assertOk();

        // Confirm RoleMenuAccessService discovers all 5 resources under the academic panel.
        $academicMenuClasses = collect(app(RoleMenuAccessService::class)->discoverPanelMenus('academic'))
            ->pluck('entity_class')
            ->filter()
            ->all();

        $this->assertContains(FacultyResource::class, $academicMenuClasses);
        $this->assertContains(StudyProgramResource::class, $academicMenuClasses);
        $this->assertContains(StudyConcentrationResource::class, $academicMenuClasses);
        $this->assertContains(UniversityEducationLevelResource::class, $academicMenuClasses);
        $this->assertContains(LearningSystemResource::class, $academicMenuClasses);
    }

    public function test_seeders_populate_higher_education_references_idempotently(): void
    {
        $this->assertDatabaseHas('ref_university_education_levels', [
            'degree_code' => 'D3',
            'degree_name' => 'Diploma 3',
            'min_graduation_credits' => 108,
            'max_rpl_transfer_credits' => 76,
        ]);
        $this->assertDatabaseHas('ref_university_education_levels', [
            'degree_code' => 'S1',
            'degree_name' => 'Strata 1',
            'min_graduation_credits' => 144,
            'max_rpl_transfer_credits' => 101,
        ]);
        $this->assertDatabaseHas('ref_university_education_levels', [
            'degree_code' => 'S2',
            'degree_name' => 'Strata 2',
            'min_graduation_credits' => 36,
            'max_rpl_transfer_credits' => 25,
        ]);

        $this->assertDatabaseHas('ref_learning_systems', ['code' => '1', 'name' => 'Reguler', 'is_active' => true]);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '2', 'name' => 'Pondok Pesantren', 'is_active' => true]);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '3', 'name' => 'Kelas Kerjasama', 'is_active' => true]);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '4', 'name' => 'Kelas Paralel', 'is_active' => true]);
        $this->assertDatabaseHas('ref_learning_systems', ['code' => '5', 'name' => 'RPL', 'is_active' => true]);

        $fti = Faculty::query()->where('code', 'FTI')->firstOrFail();
        $this->assertNotEmpty($fti->name_en);
        $this->assertNotEmpty($fti->dean_name);
        $this->assertNotEmpty($fti->vision);
        $this->assertNotEmpty($fti->mission);

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $this->assertNotEmpty($ifProgram->name_en);
        $this->assertSame('S1 IF', $ifProgram->short_name);
        $this->assertNotEmpty($ifProgram->head_of_program_name);
        $this->assertSame('LAM INFOKOM', $ifProgram->accreditation_agency);
        $this->assertSame('Unggul', $ifProgram->accreditation_rank);
        $this->assertNotEmpty($ifProgram->vision);
        $this->assertNotEmpty($ifProgram->learning_outcomes);

        $levelCount = RefUniversityEducationLevel::query()->count();
        $learningSystemCount = RefLearningSystem::query()->count();
        $concentrationCount = RefStudyConcentration::query()->count();

        // Re-running seeders must remain strictly idempotent.
        $this->seed(ReferenceSeeder::class);
        $this->seed(SpmbReferenceSeeder::class);

        $this->assertSame($levelCount, RefUniversityEducationLevel::query()->count());
        $this->assertSame($learningSystemCount, RefLearningSystem::query()->count());
        $this->assertSame($concentrationCount, RefStudyConcentration::query()->count());
    }

    public function test_faculty_resource_crud_rich_text_and_work_unit_sync(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(FacultyResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Fakultas')
            ->assertSee('Kode')
            ->assertSee('Nama Fakultas')
            ->assertSee('Nama Singkat')
            ->assertSee('Alamat')
            ->assertSee('No. Telepon')
            ->assertSee('Aktif?');

        // Create Faculty with officials and RichEditor Vision/Mission.
        Livewire::test(CreateFaculty::class)
            ->assertOk()
            ->assertSee('Detail Fakultas')
            ->assertSee('Pejabat Fakultas')
            ->assertSee('Informasi Fakultas')
            ->fillForm([
                'code' => 'FH',
                'name' => 'Fakultas Hukum',
                'name_en' => 'Faculty of Law',
                'short_name' => 'FH',
                'address' => 'Gedung D Lt. 1, Jl. Pendidikan Tinggi No. 1',
                'phone' => '(021) 555-0190',
                'established_period_id' => $period->getKey(),
                'establishment_permit_number' => 'SK/FH/2026/001',
                'establishment_permit_date' => '2026-01-10',
                'is_active' => true,
                'dean_name' => 'Prof. Dr. H. Ridwan Kamil, S.H., M.H.',
                'vice_dean_1_name' => 'Dr. Nurul Huda, S.H., M.H.',
                'vice_dean_2_name' => 'Dr. Hendra Wijaya, M.H.',
                'vice_dean_3_name' => 'Siti Aminah, M.H.',
                'vice_dean_4_name' => 'Dr. Fajar Pratama, LL.M.',
                'vision' => '<p>Menjadi <strong>fakultas hukum unggul</strong> yang berintegritas dan berkeadilan.</p>',
                'mission' => '<ul><li>Menyelenggarakan pendidikan hukum modern.</li><li>Mengembangkan riset hukum nasional dan internasional.</li></ul>',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $faculty = Faculty::query()->where('code', 'FH')->firstOrFail();
        $this->assertSame('Faculty of Law', $faculty->name_en);
        $this->assertSame('Prof. Dr. H. Ridwan Kamil, S.H., M.H.', $faculty->dean_name);
        $this->assertStringContainsString('fakultas hukum unggul', (string) $faculty->vision);
        $this->assertStringContainsString('riset hukum nasional', (string) $faculty->mission);

        // WorkUnitSyncService automatically mirrors the new faculty.
        $this->assertDatabaseHas('ref_work_units', [
            'code' => 'FH',
            'name' => 'Fakultas Hukum',
            'name_en' => 'Faculty of Law',
            'unit_level' => WorkUnitLevel::Faculty->value,
            'ref_faculty_id' => $faculty->getKey(),
        ]);

        // View page renders RichEditor content and officials.
        Livewire::test(ViewFaculty::class, ['record' => $faculty->getKey()])
            ->assertOk()
            ->assertSee('Fakultas Hukum')
            ->assertSee('Faculty of Law')
            ->assertSee('Prof. Dr. H. Ridwan Kamil, S.H., M.H.')
            ->assertSee('fakultas hukum unggul');

        // Edit Faculty and verify WorkUnitSyncService updates ref_work_units.
        Livewire::test(EditFaculty::class, ['record' => $faculty->getKey()])
            ->assertOk()
            ->fillForm([
                'name' => 'Fakultas Hukum dan Syariah',
                'vision' => '<p>Visi <em>terbaru</em> fakultas hukum.</p>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Fakultas Hukum dan Syariah', $faculty->fresh()->name);
        $this->assertStringContainsString('Visi <em>terbaru</em>', (string) $faculty->fresh()->vision);
        $this->assertDatabaseHas('ref_work_units', [
            'code' => 'FH',
            'name' => 'Fakultas Hukum dan Syariah',
            'ref_faculty_id' => $faculty->getKey(),
        ]);

        // Delete Faculty via table action and verify WorkUnitSyncService removes mirrored unit.
        Livewire::test(ListFaculties::class)
            ->assertCanSeeTableRecords([$faculty])
            ->callTableAction(DeleteAction::class, $faculty)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_faculties', ['id' => $faculty->getKey()]);
        $this->assertDatabaseMissing('ref_work_units', ['ref_faculty_id' => $faculty->getKey()]);
    }

    public function test_study_program_resource_filters_all_six_sections_rich_editors_file_upload_and_sync(): void
    {
        Storage::fake('public');

        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $fti = Faculty::query()->where('code', 'FTI')->firstOrFail();
        $feb = Faculty::query()->where('code', 'FEB')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $mmProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'MM')->firstOrFail();

        // List page renders required headers, formatted "{degree_level} - {name}", and top filters.
        $this->actingAs($superAdmin)
            ->get(StudyProgramResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Program Studi')
            ->assertSee('Unit Kerja')
            ->assertSee('Jenjang')
            ->assertSee('Status')
            ->assertSee('S1 - Informatics')
            ->assertSee('S2 - Master of Management');

        Livewire::test(ListStudyPrograms::class)
            ->assertOk()
            ->filterTable('faculty_id', $fti->getKey())
            ->assertCanSeeTableRecords([$ifProgram])
            ->assertCanNotSeeTableRecords([$mmProgram])
            ->resetTableFilters()
            ->filterTable('degree_level', 'S2')
            ->assertCanSeeTableRecords([$mmProgram])
            ->assertCanNotSeeTableRecords([$ifProgram])
            ->resetTableFilters()
            ->filterTable('is_active', '1')
            ->assertCanSeeTableRecords([$ifProgram, $mmProgram]);

        // Create Study Program with all 6 SEVIMA sections, FileUpload, and 5 RichEditors.
        $certificate = UploadedFile::fake()->create('akreditasi-ds.pdf', 180, 'application/pdf');

        Livewire::test(CreateStudyProgram::class)
            ->assertOk()
            ->assertSee('Identitas Program Studi')
            ->assertSee('Pejabat Program Studi')
            ->assertSee('Informasi Akademik')
            ->assertSee('Akreditasi Program Studi')
            ->assertSee('Kontak Program Studi')
            ->assertSee('Informasi Program Studi')
            ->fillForm([
                'faculty_id' => $fti->getKey(),
                'code' => 'DS',
                'name' => 'Sains Data',
                'name_en' => 'Data Science',
                'short_name' => 'S1 DS',
                'degree_level' => 'S1',
                'established_period_id' => $period->getKey(),
                'establishment_permit_number' => 'SK/DS/2026/088',
                'establishment_permit_date' => '2026-02-01',
                'degree_title' => 'Sarjana Sains Data',
                'degree_short_title' => 'S.Si.D.',
                'degree_title_en' => 'Bachelor of Data Science',
                'degree_short_title_en' => 'B.D.S.',
                'is_active' => 1,
                'is_active_in_spmb' => 1,
                'is_lptk_registered' => false,
                'head_of_program_name' => 'Dr. Bima Sakti, M.Sc.',
                'secretary_of_program_name' => 'Citra Dewi, M.Kom.',
                'min_graduation_credits' => 146,
                'min_graduation_gpa' => '2.50',
                'is_thesis_required' => 1,
                'thesis_type' => 'Skripsi',
                'transfer_credit_rule' => 'Konversi nilai minimal B untuk matkul setara',
                'max_thesis_supervisors' => 2,
                'max_thesis_examiners' => 4,
                'previous_ips_period_mode' => 'last_registered_period',
                'has_custom_grading_scale' => 1,
                'accreditation_agency' => 'LAMSAMA',
                'accreditation_rank' => 'Baik Sekali',
                'accreditation_score' => '355',
                'accreditation_decree_number' => 'SK/LAMSAMA/2026/010',
                'accreditation_decree_date' => '2026-03-01',
                'accreditation_valid_from' => '2026-03-01',
                'accreditation_valid_until' => '2031-03-01',
                'accreditation_certificate_path' => $certificate,
                'address' => 'Gedung B Lt. 4, Jl. Pendidikan Tinggi No. 1',
                'phone' => '(021) 555-0199',
                'email' => 'ds@siakad.test',
                'website' => 'https://ds.siakad.test',
                'description' => '<p>Program studi <strong>Sains Data</strong> modern.</p>',
                'vision' => '<p>Menjadi prodi sains data rujukan di Asia Tenggara.</p>',
                'mission' => '<ol><li>Mengembangkan analitika data berskala besar.</li></ol>',
                'competencies' => '<p>Machine learning, statistik komputasional, dan big data engineering.</p>',
                'learning_outcomes' => '<p>Lulusan mampu membangun model prediktif yang akurat dan etis.</p>',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'DS')->firstOrFail();
        $this->assertSame('Data Science', $program->name_en);
        $this->assertSame('S1 DS', $program->short_name);
        $this->assertSame(146, $program->min_graduation_credits);
        $this->assertSame(146, $program->total_credits);
        $this->assertSame('2.50', (string) $program->min_graduation_gpa);
        $this->assertTrue($program->has_custom_grading_scale);
        $this->assertSame('LAMSAMA', $program->accreditation_agency);
        $this->assertSame('Baik Sekali', $program->accreditation_rank);
        $this->assertSame('Baik Sekali', $program->accreditation);
        $this->assertStringContainsString('Sains Data', (string) $program->description);
        $this->assertStringContainsString('analitika data', (string) $program->mission);
        $this->assertStringContainsString('big data engineering', (string) $program->competencies);
        $this->assertStringContainsString('model prediktif', (string) $program->learning_outcomes);
        $this->assertNotNull($program->accreditation_certificate_path);
        Storage::disk('public')->assertExists((string) $program->accreditation_certificate_path);

        // WorkUnitSyncService automatically mirrors the new study program.
        $this->assertDatabaseHas('ref_work_units', [
            'code' => 'DS',
            'name' => 'Sains Data',
            'short_name' => 'S1 DS',
            'name_en' => 'Data Science',
            'parent_code' => 'FTI',
            'unit_level' => WorkUnitLevel::StudyProgram->value,
            'ref_study_program_id' => $program->getKey(),
        ]);

        // View and Edit Study Program.
        Livewire::test(ViewStudyProgram::class, ['record' => $program->getKey()])
            ->assertOk()
            ->assertSee('Sains Data')
            ->assertSee('Dr. Bima Sakti, M.Sc.')
            ->assertSee('LAMSAMA')
            ->assertSee('Lihat / Unduh Sertifikat');

        Livewire::test(EditStudyProgram::class, ['record' => $program->getKey()])
            ->assertOk()
            ->fillForm([
                'faculty_id' => $feb->getKey(),
                'name' => 'Sains Data Bisnis',
                'is_active' => 0,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $program->refresh();
        $this->assertSame('Sains Data Bisnis', $program->name);
        $this->assertFalse($program->is_active);
        $this->assertDatabaseHas('ref_work_units', [
            'code' => 'DS',
            'name' => 'Sains Data Bisnis',
            'parent_code' => 'FEB',
            'is_active' => false,
            'ref_study_program_id' => $program->getKey(),
        ]);

        // Delete Study Program and verify mirrored ref_work_units row is removed.
        Livewire::test(ListStudyPrograms::class)
            ->callTableAction(DeleteAction::class, $program)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_study_programs', ['id' => $program->getKey()]);
        $this->assertDatabaseMissing('ref_work_units', ['ref_study_program_id' => $program->getKey()]);
    }

    public function test_study_concentration_resource_filter_and_modal_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $mnProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'MN')->firstOrFail();
        $seededIfConcentration = RefStudyConcentration::query()
            ->where('ref_study_program_id', $ifProgram->getKey())
            ->firstOrFail();
        $seededMnConcentration = RefStudyConcentration::query()
            ->where('ref_study_program_id', $mnProgram->getKey())
            ->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(StudyConcentrationResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Konsentrasi')
            ->assertSee('Program Studi')
            ->assertSee('Kode')
            ->assertSee('Nama Konsentrasi')
            ->assertSee('Nama Konsentrasi (EN)');

        $livewire = Livewire::test(ManageStudyConcentrations::class)
            ->assertOk()
            ->filterTable('ref_study_program_id', $ifProgram->getKey())
            ->assertCanSeeTableRecords([$seededIfConcentration])
            ->assertCanNotSeeTableRecords([$seededMnConcentration])
            ->resetTableFilters();

        $livewire->callAction(CreateAction::class, data: [
            'ref_study_program_id' => $ifProgram->getKey(),
            'code' => 'CS',
            'name' => 'Keamanan Siber',
            'name_en' => 'Cyber Security',
            'is_active' => true,
        ])->assertHasNoActionErrors();

        $created = RefStudyConcentration::query()
            ->where('ref_study_program_id', $ifProgram->getKey())
            ->where('code', 'CS')
            ->firstOrFail();
        $this->assertSame('Cyber Security', $created->name_en);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'ref_study_program_id' => $ifProgram->getKey(),
            'code' => 'CS',
            'name' => 'Keamanan Siber & Jaringan',
            'name_en' => 'Cyber & Network Security',
            'is_active' => true,
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Keamanan Siber & Jaringan', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_study_concentrations', ['id' => $created->getKey()]);
    }

    public function test_university_education_level_resource_callout_reactive_70_percent_rpl_and_crud(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(UniversityEducationLevelResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Tingkat Pendidikan Universitas')
            ->assertSee('Informasi: Maks. Batas SKS Konversi RPL mengikuti aturan sebesar 70% dari minimal SKS Lulus.')
            ->assertSee('Jenjang')
            ->assertSee('Masa Studi (Smt)')
            ->assertSee('Max. Studi (Smt)')
            ->assertSee('Max. Cuti (Smt)')
            ->assertSee('Max. Batas SKS Konversi RPL')
            ->assertSee('Min. SKS Lulus')
            ->assertSee('S1 - Strata 1');

        // Verify reactive 70% RPL calculation inside the Create modal (120 * 0.70 = 84).
        $livewire = Livewire::test(ManageUniversityEducationLevels::class)
            ->assertOk()
            ->mountAction(CreateAction::class)
            ->fillForm([
                'degree_code' => 'D4',
                'degree_name' => 'Sarjana Terapan',
                'normal_study_semesters' => 8,
                'max_study_semesters' => 14,
                'max_leave_semesters' => 4,
                'min_graduation_credits' => 120,
            ])
            ->assertSchemaStateSet([
                'max_rpl_transfer_credits' => 84,
            ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $created = RefUniversityEducationLevel::query()->where('degree_code', 'D4')->firstOrFail();
        $this->assertSame(120, $created->min_graduation_credits);
        $this->assertSame(84, $created->max_rpl_transfer_credits);

        // Edit modal recomputes 70% RPL (150 * 0.70 = 105).
        $livewire
            ->mountTableAction(EditAction::class, $created)
            ->fillForm([
                'min_graduation_credits' => 150,
            ])
            ->assertSchemaStateSet([
                'max_rpl_transfer_credits' => 105,
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame(150, $created->min_graduation_credits);
        $this->assertSame(105, $created->max_rpl_transfer_credits);

        // Delete education level.
        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_university_education_levels', ['id' => $created->getKey()]);
    }

    public function test_learning_system_resource_modal_crud_english_locale_and_zero_php_directives(): void
    {
        $superAdmin = $this->authenticateAs(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(LearningSystemResource::getUrl('index', panel: 'academic'))
            ->assertOk()
            ->assertSee('Daftar Sistem Kuliah')
            ->assertSee('Kode')
            ->assertSee('Nama Sistem Kuliah')
            ->assertSee('Keterangan')
            ->assertSee('Pondok Pesantren')
            ->assertSee('Kelas Kerjasama');

        $livewire = Livewire::test(ManageLearningSystems::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => '6',
                'name' => 'Kelas Internasional',
                'description' => 'Perkuliahan bilingual berbahasa Inggris',
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $created = RefLearningSystem::query()->where('code', '6')->firstOrFail();
        $this->assertSame('Kelas Internasional', $created->name);
        $this->assertTrue($created->is_active);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '6',
            'name' => 'Kelas Internasional Hybrid',
            'description' => 'Perkuliahan bilingual hybrid',
            'is_active' => true,
        ])->assertHasNoTableActionErrors();

        $this->assertSame('Kelas Internasional Hybrid', $created->fresh()->name);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_learning_systems', ['id' => $created->getKey()]);

        // Verify English locale renders cleanly across the new resources.
        $superAdmin->update(['locale' => 'en']);
        $this->actingAs($superAdmin->fresh())
            ->withSession(['locale' => 'en'])
            ->get('/academic/ms-jenjang')
            ->assertOk()
            ->assertSee('University Education Levels')
            ->assertSee('Information: Maximum RPL transfer credit limit follows the rule of 70% of minimum graduation credits (SKS).');

        // Confirm zero @php directives exist anywhere in resources/views/.
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/@php\b/i',
                File::get($file->getPathname()),
                sprintf('Found forbidden @php directive in Blade view: %s', $file->getRelativePathname()),
            );
        }
    }

    private function authenticateAs(UserRole $role): User
    {
        $user = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $user->assignRole($role->value);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        return $user;
    }
}
