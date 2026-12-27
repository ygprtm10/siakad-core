<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\EdomCategories\Pages\ListEdomCategories;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\CreateGraduationPeriod;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\EditGraduationPeriod;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ListGraduationPeriods;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ManageGraduationGroups;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ManageGraduationYudisiumPeriods;
use App\Filament\Academic\Resources\GraduationPeriods\Pages\ViewGraduationPeriod;
use App\Filament\Academic\Resources\QuestionnaireAnswers\Pages\ListQuestionnaireAnswers;
use App\Filament\Academic\Resources\QuestionnaireQuestions\Pages\ListQuestionnaireQuestions;
use App\Models\Academic\Course;
use App\Models\Academic\EdomCategory;
use App\Models\Academic\Employee;
use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\QuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\User;
use App\Services\Academic\QuestionnaireMasterService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\QuestionnaireAndGraduationPeriodSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\YudisiumEligibilityAndValidationSeeder;
use Database\Seeders\YudisiumPeriodSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY SIM Akademik:
 * 1. Perkuliahan > Kuesioner (ms-pertanyaanangket, ms-jawabanangket, ms-katedom)
 * 2. Perkuliahan > Data Wisuda > Periode Wisuda (list-wisuda + Detail Wisuda, Periode Yudisium, Kelompok Wisuda)
 */
class QuestionnaireAndGraduationPeriodSmokeTest extends TestCase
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
            YudisiumEligibilityAndValidationSeeder::class,
            YudisiumPeriodSeeder::class,
            QuestionnaireAndGraduationPeriodSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Questionnaire Admin',
                'username' => 'test_questionnaire_admin',
                'email' => 'test_questionnaire_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_kuesioner_routes_return_http_200_with_seeded_records(): void
    {
        $this->get('/academic/ms-pertanyaanangket')
            ->assertOk()
            ->assertSee('Daftar Pertanyaan')
            ->assertSee('Capaian Pembelajaran')
            ->assertSee('Salin Data');

        $this->get('/academic/ms-jawabanangket')
            ->assertOk()
            ->assertSee('Daftar Jawaban')
            ->assertSee('Sangat Setuju')
            ->assertSee('Salin Data');

        $this->get('/academic/ms-katedom')
            ->assertOk()
            ->assertSee('Kategori Edom')
            ->assertSee('Capaian Pembelajaran')
            ->assertSee('Proses Pembelajaran')
            ->assertSee('Penilaian &amp; Profesionalisme', false)
            ->assertSee('Pertanyaan Terbuka (Kritik / Saran)');
    }

    public function test_kategori_edom_crud_works_cleanly(): void
    {
        Livewire::test(ListEdomCategories::class)
            ->callAction(CreateAction::class, data: [
                'sort_order' => 5,
                'name' => 'Evaluasi Laboratorium',
            ])
            ->assertHasNoActionErrors();

        $category = EdomCategory::query()->where('name', 'Evaluasi Laboratorium')->firstOrFail();
        $this->assertSame(5, (int) $category->sort_order);

        Livewire::test(ListEdomCategories::class)
            ->callTableAction(EditAction::class, $category, data: [
                'sort_order' => 6,
                'name' => 'Evaluasi Praktikum & Lab',
            ])
            ->assertHasNoTableActionErrors();

        $category->refresh();
        $this->assertSame(6, (int) $category->sort_order);
        $this->assertSame('Evaluasi Praktikum & Lab', $category->name);

        Livewire::test(ListEdomCategories::class)
            ->callTableAction(DeleteAction::class, $category)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('edom_categories', ['id' => $category->getKey()]);
    }

    public function test_kuesioner_salin_data_crud_and_reactive_response_lock_rule(): void
    {
        $period20252 = AcademicPeriod::query()->where('code', '20252')->firstOrFail();
        $period20261 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $s1Level = RefUniversityEducationLevel::query()->where('degree_code', 'S1')->firstOrFail();
        $category = EdomCategory::query()->orderBy('sort_order')->firstOrFail();

        // 1. Verify seeded counts on 2025 Genap (S1)
        $this->assertSame(
            14,
            QuestionnaireQuestion::query()
                ->where('ref_academic_period_id', $period20252->getKey())
                ->where('education_level_id', $s1Level->getKey())
                ->count(),
        );
        $this->assertSame(
            5,
            QuestionnaireAnswer::query()
                ->where('ref_academic_period_id', $period20252->getKey())
                ->where('education_level_id', $s1Level->getKey())
                ->count(),
        );

        // 2. Salin Data Pertanyaan from 2025 Genap (S1) -> 2026 Ganjil (S1)
        Livewire::test(ListQuestionnaireQuestions::class)
            ->filterTable('ref_academic_period_id', $period20252->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->callAction('copyData', data: [
                'target_period_id' => $period20261->getKey(),
                'target_education_level_id' => $s1Level->getKey(),
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(
            14,
            QuestionnaireQuestion::query()
                ->where('ref_academic_period_id', $period20261->getKey())
                ->where('education_level_id', $s1Level->getKey())
                ->count(),
        );

        // 3. Salin Data Jawaban from 2025 Genap (S1) -> 2026 Ganjil (S1)
        Livewire::test(ListQuestionnaireAnswers::class)
            ->filterTable('ref_academic_period_id', $period20252->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->callAction('copyData', data: [
                'target_period_id' => $period20261->getKey(),
                'target_education_level_id' => $s1Level->getKey(),
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(
            5,
            QuestionnaireAnswer::query()
                ->where('ref_academic_period_id', $period20261->getKey())
                ->where('education_level_id', $s1Level->getKey())
                ->count(),
        );

        // 4. Unlocked CRUD on 2026 Ganjil (S1) works for both Pertanyaan & Jawaban
        Livewire::test(ListQuestionnaireQuestions::class)
            ->filterTable('ref_academic_period_id', $period20261->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->assertActionVisible(CreateAction::class)
            ->callAction(CreateAction::class, data: [
                'sort_order' => 15,
                'question_text' => 'Pertanyaan tambahan untuk uji CRUD.',
                'edom_category_id' => $category->getKey(),
                'is_essay' => false,
            ])
            ->assertHasNoActionErrors();

        $createdQuestion = QuestionnaireQuestion::query()
            ->where('ref_academic_period_id', $period20261->getKey())
            ->where('sort_order', 15)
            ->firstOrFail();

        Livewire::test(ListQuestionnaireQuestions::class)
            ->filterTable('ref_academic_period_id', $period20261->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->callTableAction(EditAction::class, $createdQuestion, data: [
                'sort_order' => 15,
                'question_text' => 'Pertanyaan tambahan diperbarui.',
                'edom_category_id' => $category->getKey(),
                'is_essay' => true,
            ])
            ->assertHasNoTableActionErrors()
            ->callTableAction(DeleteAction::class, $createdQuestion)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('questionnaire_questions', ['id' => $createdQuestion->getKey()]);

        Livewire::test(ListQuestionnaireAnswers::class)
            ->filterTable('ref_academic_period_id', $period20261->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->assertActionVisible(CreateAction::class)
            ->callAction(CreateAction::class, data: [
                'sort_order' => 6,
                'label' => 'Luar Biasa',
                'score' => 6,
            ])
            ->assertHasNoActionErrors();

        $createdAnswer = QuestionnaireAnswer::query()
            ->where('ref_academic_period_id', $period20261->getKey())
            ->where('sort_order', 6)
            ->firstOrFail();

        Livewire::test(ListQuestionnaireAnswers::class)
            ->filterTable('ref_academic_period_id', $period20261->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->callTableAction(DeleteAction::class, $createdAnswer)
            ->assertHasNoTableActionErrors();

        // 5. Simulate student questionnaire response on 2026 Ganjil (S1) -> activates lock!
        $student = Student::query()
            ->withoutUnitScope()
            ->whereHas('studyProgram', static fn ($q) => $q->withoutUnitScope()->where('degree_level', 'S1'))
            ->firstOrFail();
        $course = Course::query()->withoutUnitScope()->firstOrFail();
        $employee = Employee::query()->withoutUnitScope()->firstOrFail();

        $lockedQuestion = QuestionnaireQuestion::query()
            ->where('ref_academic_period_id', $period20261->getKey())
            ->where('education_level_id', $s1Level->getKey())
            ->firstOrFail();
        $lockedAnswer = QuestionnaireAnswer::query()
            ->where('ref_academic_period_id', $period20261->getKey())
            ->where('education_level_id', $s1Level->getKey())
            ->firstOrFail();

        $lectureSystemId = RefLearningSystem::query()->value('id')
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler'])->getKey();

        $lectureClass = LectureClass::query()->create([
            'ref_academic_period_id' => $period20261->getKey(),
            'study_program_id' => $student->study_program_id,
            'curriculum_year' => '2026',
            'course_id' => $course->getKey(),
            'lecture_system_id' => (int) $lectureSystemId,
            'name' => 'A-EDOM',
            'capacity' => 40,
        ]);

        $enrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $lectureClass->getKey(),
            'student_id' => $student->getKey(),
            'student_nim' => (string) $student->nim,
            'student_name' => (string) $student->full_name,
            'study_program_id' => $student->study_program_id,
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
        ]);

        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $lectureClass->getKey(),
            'employee_id' => $employee->getKey(),
            'lecture_class_enrollment_id' => $enrollment->getKey(),
            'questionnaire_question_id' => $lockedQuestion->getKey(),
            'score' => 5,
            'submitted_at' => now(),
        ]);

        $expectedCallout = 'Saat ini kuesioner pada 2026 Ganjil telah diisi oleh mahasiswa sehingga anda tidak dapat mengubah data ini.';

        Livewire::test(ListQuestionnaireQuestions::class)
            ->filterTable('ref_academic_period_id', $period20261->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->assertSee($expectedCallout)
            ->assertActionHidden(CreateAction::class)
            ->assertActionVisible('copyData')
            ->assertTableActionHidden(EditAction::class, $lockedQuestion)
            ->assertTableActionHidden(DeleteAction::class, $lockedQuestion);

        Livewire::test(ListQuestionnaireAnswers::class)
            ->filterTable('ref_academic_period_id', $period20261->getKey())
            ->filterTable('education_level_id', $s1Level->getKey())
            ->assertSee($expectedCallout)
            ->assertActionHidden(CreateAction::class)
            ->assertActionVisible('copyData')
            ->assertTableActionHidden(EditAction::class, $lockedAnswer)
            ->assertTableActionHidden(DeleteAction::class, $lockedAnswer);

        // 6. Copying into a locked target must be blocked
        $this->expectException(ValidationException::class);
        app(QuestionnaireMasterService::class)->copyQuestions(
            (int) $period20252->getKey(),
            (int) $s1Level->getKey(),
            (int) $period20261->getKey(),
            (int) $s1Level->getKey(),
        );
    }

    public function test_periode_wisuda_routes_crud_yudisium_toggle_and_kelompok_wisuda(): void
    {
        $wisudaVi = GraduationPeriod::query()->where('name', 'WISUDA VI')->firstOrFail();
        $period20261 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $yudisium20261 = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();

        // 1. All 6 Periode Wisuda routes return HTTP 200
        $this->get('/academic/list-wisuda')
            ->assertOk()
            ->assertSee('Wisuda')
            ->assertSee('Daftar Wisuda')
            ->assertSee('WISUDA VI')
            ->assertSee('Wisuda IV');

        $this->get('/academic/list-wisuda/tambah')
            ->assertOk()
            ->assertSee('Tambah Periode Wisuda');

        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}")
            ->assertOk()
            ->assertSee('Detail Wisuda')
            ->assertSee('WISUDA VI');

        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}/edit")
            ->assertOk()
            ->assertSee('Edit Detail Wisuda');

        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}/periode-yudisium")
            ->assertOk()
            ->assertSee('Periode Peserta Yudisium')
            ->assertSee('Daftar Periode Peserta Yudisium')
            ->assertSee('YUDISIUM 20261');

        $this->get("/academic/list-wisuda/{$wisudaVi->getKey()}/kelompok-wisuda")
            ->assertOk()
            ->assertSee('Kelompok Wisuda')
            ->assertSee('Daftar Kelompok Wisuda')
            ->assertSee('Daftar Kelompok Wisuda belum dimasukkan')
            ->assertSee('Kembali ke Daftar')
            ->assertDontSee('Tambah Kelompok');

        // Confirm ManageGraduationGroups exposes ONLY Kembali ke Daftar (zero + Tambah action)
        Livewire::test(ManageGraduationGroups::class, ['record' => $wisudaVi->getKey()])
            ->assertActionExists('backToList')
            ->assertActionDoesNotExist('create')
            ->assertActionDoesNotExist('addGroup')
            ->assertSee('Daftar Kelompok Wisuda belum dimasukkan');

        // 2. Toggle YUDISIUM 20261 on & off on Periode Yudisium tab
        $this->assertDatabaseMissing('graduation_period_yudisium_period', [
            'graduation_period_id' => $wisudaVi->getKey(),
            'yudisium_period_id' => $yudisium20261->getKey(),
        ]);

        Livewire::test(ManageGraduationYudisiumPeriods::class, ['record' => $wisudaVi->getKey()])
            ->call('toggleYudisiumPeriod', (int) $yudisium20261->getKey(), true);

        $this->assertDatabaseHas('graduation_period_yudisium_period', [
            'graduation_period_id' => $wisudaVi->getKey(),
            'yudisium_period_id' => $yudisium20261->getKey(),
        ]);

        Livewire::test(ManageGraduationYudisiumPeriods::class, ['record' => $wisudaVi->getKey()])
            ->call('toggleYudisiumPeriod', (int) $yudisium20261->getKey(), false);

        $this->assertDatabaseMissing('graduation_period_yudisium_period', [
            'graduation_period_id' => $wisudaVi->getKey(),
            'yudisium_period_id' => $yudisium20261->getKey(),
        ]);

        // 3. Create, Update, and Delete a GraduationPeriod cleanly
        Livewire::test(CreateGraduationPeriod::class)
            ->fillForm([
                'name' => 'WISUDA VII',
                'ref_academic_period_id' => $period20261->getKey(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = GraduationPeriod::query()->where('name', 'WISUDA VII')->firstOrFail();

        Livewire::test(EditGraduationPeriod::class, ['record' => $created->getKey()])
            ->fillForm([
                'name' => 'WISUDA VII REVISI',
                'ref_academic_period_id' => $period20261->getKey(),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('graduation_periods', [
            'id' => $created->getKey(),
            'name' => 'WISUDA VII REVISI',
        ]);

        Livewire::test(ViewGraduationPeriod::class, ['record' => $created->getKey()])
            ->callAction('delete')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('graduation_periods', [
            'id' => $created->getKey(),
        ]);

        // List page still renders cleanly
        Livewire::test(ListGraduationPeriods::class)
            ->assertCanSeeTableRecords([$wisudaVi]);
    }
}
