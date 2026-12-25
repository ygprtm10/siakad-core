<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\SemesterStatusPage;
use App\Filament\Academic\Pages\StudentEvaluationPage;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentKrsEdits;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentStudyLeaves;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentKhs;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentKrs;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentQuestionnaires;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentRepeatedCourses;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentTranscript;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ManageThesisProposalStageRuleRequirements;
use App\Models\Academic\Course;
use App\Models\Academic\LectureClass;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalGradesAndRulesSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\ThesisProposalSubnavSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik (/academic) Filament 5 Native UI Standardization:
 * - Native Filament 5 Tables & neutral fi-ta-* complex matrices (zero legacy #0E4D82 / #0F4C81 headers)
 * - Unified gray + heroicon-o-arrow-uturn-left back buttons
 * - Native <x-filament::callout> notice & legend boxes
 * - Native ->requiresConfirmation() confirmation modals
 */
class AcademicUiStandardizationSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Student $student;

    private LectureClass $lectureClass;

    private ThesisProposal $proposal;

    private ThesisProposalStageRule $stageRule;

    protected function setUp(): void
    {
        parent::setUp();

        App::setLocale('id');

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            StudentSeeder::class,
            ThesisProposalSeeder::class,
            ThesisProposalSubnavSeeder::class,
            ThesisProposalGradesAndRulesSeeder::class,
        ]);

        RefEmployeeActiveStatus::query()->firstOrCreate(
            ['code' => 'AA'],
            ['name' => 'Aktif Akademik', 'status_keluar' => false],
        );

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Super Admin UI Audit',
                'username' => 'superadmin_ui_audit',
                'email' => 'superadmin.ui@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        $period = AcademicPeriod::query()->where('is_active', true)->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $studyProgram = StudyProgram::query()->withoutUnitScope()->firstOrFail();
        $course = Course::query()->withoutUnitScope()->firstOrFail();

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler']);

        $this->lectureClass = LectureClass::query()->orderBy('id')->first()
            ?? LectureClass::query()->create([
                'ref_academic_period_id' => $period->getKey(),
                'study_program_id' => $studyProgram->getKey(),
                'course_id' => $course->getKey(),
                'lecture_system_id' => $learningSystem->getKey(),
                'curriculum_year' => '2026',
                'name' => 'TI-A',
                'capacity' => 40,
            ]);

        $this->proposal = ThesisProposal::query()->orderBy('id')->firstOrFail();
        $this->stageRule = ThesisProposalStageRule::query()->orderBy('id')->firstOrFail();

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_representative_academic_pages_render_native_filament5_ui_without_legacy_blue_headers(): void
    {
        $studentId = $this->student->getKey();
        $classId = $this->lectureClass->getKey();
        $proposalId = $this->proposal->getKey();
        $stageRuleId = $this->stageRule->getKey();

        $routes = [
            '/academic/list-pegawai' => ['fi-callout'],
            "/academic/students/{$studentId}/semesters" => ['fi-ta-table'],
            "/academic/students/{$studentId}/kartu-rencana-studi" => ['fi-ta-table', 'fi-callout'],
            "/academic/students/{$studentId}/kartu-hasil-studi" => ['fi-ta-table', 'fi-callout'],
            "/academic/students/{$studentId}/kurikulum-mahasiswa" => ['fi-ta-table'],
            "/academic/students/{$studentId}/transkrip" => ['fi-ta-table'],
            "/academic/students/{$studentId}/kuesioner" => ['fi-ta-table', 'fi-callout'],
            "/academic/students/{$studentId}/mk-mengulang" => ['fi-ta-table'],
            "/academic/students/{$studentId}/berhenti-studi" => ['fi-ta-table', 'fi-callout'],
            "/academic/students/{$studentId}/sunting-krs" => ['fi-ta-table'],
            "/academic/students/{$studentId}/nilai-konversi" => ['fi-callout'],
            "/academic/list-kelas/{$classId}/nilai-perkuliahan" => ['fi-section'],
            '/academic/set-semester' => ['fi-ta-table', 'fi-callout'],
            '/academic/list-evaluasimhs' => ['fi-ta-table'],
            "/academic/list-pengajuanta/{$proposalId}" => ['fi-section'],
            "/academic/ms-syaratajuta/{$stageRuleId}/detail-tahap" => ['fi-ta-table'],
            "/academic/ms-syaratajuta/{$stageRuleId}/syarat-proposal" => ['fi-ta-table', 'fi-callout'],
            '/academic/data-monitorruang' => ['fi-ta-ctn'],
            '/academic/list-rekapruang' => ['fi-ta-table'],
        ];

        foreach ($routes as $url => $expectedClasses) {
            $response = $this->get($url);
            $response->assertOk();

            $html = (string) $response->getContent();
            $this->assertStringNotContainsString('#0E4D82', $html, "Legacy #0E4D82 header leaked on {$url}");
            $this->assertStringNotContainsString('#0F4C81', $html, "Legacy #0F4C81 header leaked on {$url}");
            $this->assertStringNotContainsString('wire:confirm', $html, "Legacy wire:confirm leaked on {$url}");

            foreach ($expectedClasses as $expectedClass) {
                $this->assertStringContainsString(
                    $expectedClass,
                    $html,
                    "Expected Filament 5 class [{$expectedClass}] not found on {$url}",
                );
            }
        }
    }

    public function test_converted_tables_back_buttons_and_confirmation_modals_work_via_livewire(): void
    {
        $studentId = $this->student->getKey();
        $stageRuleId = $this->stageRule->getKey();

        // Converted Student sub-pages render native tables & unified gray back buttons
        Livewire::test(ViewStudentKrs::class, ['record' => $studentId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray');

        Livewire::test(ViewStudentKhs::class, ['record' => $studentId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray');

        Livewire::test(ViewStudentQuestionnaires::class, ['record' => $studentId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray');

        Livewire::test(ViewStudentRepeatedCourses::class, ['record' => $studentId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray')
            ->callAction('recalculateRepeatedCourses')
            ->assertNotified();

        Livewire::test(ViewStudentTranscript::class, ['record' => $studentId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray')
            ->callAction('recalculateTranscript')
            ->assertNotified();

        Livewire::test(ManageStudentStudyLeaves::class, ['record' => $studentId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray');

        Livewire::test(ManageStudentKrsEdits::class, ['record' => $studentId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray');

        // Converted Syarat Proposal view table + gray back button
        Livewire::test(ManageThesisProposalStageRuleRequirements::class, ['record' => $stageRuleId])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionHasColor('backToList', 'gray');

        // Native confirmation modals on Status Semester & Evaluasi Mahasiswa
        Livewire::test(SemesterStatusPage::class)
            ->assertOk()
            ->assertActionExists('generateSemesterStatus')
            ->assertActionExists('recalculateGradesAndGpa')
            ->callAction('recalculateGradesAndGpa')
            ->assertNotified();

        Livewire::test(StudentEvaluationPage::class)
            ->assertOk()
            ->assertActionExists('recomputeEvaluation')
            ->callAction('recomputeEvaluation')
            ->assertNotified();
    }
}
