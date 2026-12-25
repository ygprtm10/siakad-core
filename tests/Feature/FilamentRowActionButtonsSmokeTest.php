<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\Courses\Pages\ListCourses;
use App\Filament\Finance\Clusters\ComplementaryReference\Resources\Partners\Pages\ManagePartners;
use App\Models\Academic\Course;
use App\Models\Academic\LectureClass;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Finance\FinPartner;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinanceReferenceSeeder;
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
 * Targeted single-file smoke test for cross-panel Table Row `Aksi` Button Standardization:
 * - Solid-background colored (`fi-btn`), icon-only (`label-sr-only` / `hiddenLabel`), compact (`fi-size-sm`),
 *   localized tooltip (`x-tooltip`) buttons across Academic, Admin, Finance, SPMB, and BridgeFeeder panels
 * - Zero ghost `fi-icon-btn` inside `fi-ta-actions` cells
 * - Native Filament 5 modal headings remain intact when `->hiddenLabel()` is applied
 */
class FilamentRowActionButtonsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private LectureClass $lectureClass;

    private ThesisProposalStageRule $stageRule;

    private FinPartner $partner;

    private Course $course;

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
            FinanceReferenceSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Super Admin Row Actions Audit',
                'username' => 'superadmin_row_actions',
                'email' => 'superadmin.rowactions@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $period = AcademicPeriod::query()->where('is_active', true)->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $studyProgram = StudyProgram::query()->withoutUnitScope()->firstOrFail();
        $this->course = Course::query()->withoutUnitScope()->firstOrFail();

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler']);

        $this->lectureClass = LectureClass::query()->orderBy('id')->first()
            ?? LectureClass::query()->create([
                'ref_academic_period_id' => $period->getKey(),
                'study_program_id' => $studyProgram->getKey(),
                'course_id' => $this->course->getKey(),
                'lecture_system_id' => $learningSystem->getKey(),
                'curriculum_year' => '2026',
                'name' => 'TI-A',
                'capacity' => 40,
            ]);

        $this->stageRule = ThesisProposalStageRule::query()->orderBy('id')->firstOrFail();

        $this->partner = FinPartner::query()->first()
            ?? FinPartner::query()->create([
                'name' => 'BAZNAS Smoke Test',
                'city' => 'Pusat',
                'is_active' => true,
            ]);

        $this->actingAs($this->admin);
    }

    public function test_representative_pages_across_all_panels_render_solid_icon_only_row_actions(): void
    {
        $classId = $this->lectureClass->getKey();
        $stageRuleId = $this->stageRule->getKey();

        $routes = [
            // Academic panel
            '/academic/list-matakuliah' => ['expectRowButtons' => true, 'filamentTable' => true],
            '/academic/list-kelas' => ['expectRowButtons' => true, 'filamentTable' => true],
            "/academic/list-kelas/{$classId}/presensi-kelas" => ['expectRowButtons' => false, 'filamentTable' => true],
            '/academic/list-mhspa' => ['expectRowButtons' => false, 'filamentTable' => true],
            '/academic/list-pengajuanta' => ['expectRowButtons' => true, 'filamentTable' => true],
            "/academic/ms-syaratajuta/{$stageRuleId}/detail-tahap" => ['expectRowButtons' => true, 'filamentTable' => true],
            '/academic/ms-refnilaiajuta' => ['expectRowButtons' => false, 'filamentTable' => true],
            // Admin panel
            '/admin/gate/users' => ['expectRowButtons' => true, 'filamentTable' => true],
            '/admin/ms-setting' => ['expectRowButtons' => false, 'filamentTable' => true],
            // Finance panel
            '/finance/complementary-references/ms-rekanan' => ['expectRowButtons' => true, 'filamentTable' => true],
            '/finance/finance/fee-types' => ['expectRowButtons' => false, 'filamentTable' => true],
            // SPMB panel
            '/spmb/admission/admission-tracks' => ['expectRowButtons' => false, 'filamentTable' => true],
            '/spmb/admission/applicants' => ['expectRowButtons' => false, 'filamentTable' => true],
            // BridgeFeeder panel (custom Blade table Aksi column)
            '/bridgefeeder' => ['expectRowButtons' => true, 'filamentTable' => false],
        ];

        foreach ($routes as $url => $config) {
            $response = $this->get($url);
            $response->assertOk();

            $html = (string) $response->getContent();

            // Extract table body (`<tbody>...</tbody>`) so toolbar bulk-action dropdowns are excluded
            $tbodyHtml = '';
            if (preg_match_all('/<tbody\b[^>]*>(.*?)<\/tbody>/is', $html, $tbodyMatches)) {
                $tbodyHtml = implode("\n", $tbodyMatches[1]);
            }

            // Verify zero ghost fi-icon-btn buttons rendered inside any table row `Aksi` cell
            if ($tbodyHtml !== '') {
                $this->assertStringNotContainsString(
                    'fi-icon-btn',
                    $tbodyHtml,
                    "Ghost fi-icon-btn leaked inside <tbody> on {$url}",
                );
            }

            if ($config['expectRowButtons']) {
                if ($config['filamentTable']) {
                    $this->assertStringContainsString(
                        'fi-ta-actions',
                        $tbodyHtml,
                        "Expected row fi-ta-actions container inside <tbody> on {$url}",
                    );
                }
                $this->assertStringContainsString(
                    'fi-btn',
                    $tbodyHtml,
                    "Expected solid fi-btn row action button inside <tbody> on {$url}",
                );
                $this->assertStringContainsString(
                    'fi-size-sm',
                    $tbodyHtml,
                    "Expected compact fi-size-sm solid button inside <tbody> on {$url}",
                );
                $this->assertStringContainsString(
                    'x-tooltip=',
                    $tbodyHtml,
                    "Expected localized tooltip on row action button inside <tbody> on {$url}",
                );
            }
        }
    }

    public function test_hidden_label_solid_row_actions_preserve_native_modal_headings(): void
    {
        // Finance panel: ManagePartners modal EditAction & DeleteAction headings remain intact
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        Livewire::test(ManagePartners::class)
            ->assertOk()
            ->assertTableActionExists('edit', record: $this->partner)
            ->assertTableActionExists('delete', record: $this->partner)
            ->mountTableAction('edit', $this->partner)
            ->assertSee('Ubah')
            ->assertSee($this->partner->name);

        // Academic panel: CourseResource row actions exist & render cleanly
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        Livewire::test(ListCourses::class)
            ->assertOk()
            ->assertTableActionExists('view', record: $this->course)
            ->assertTableActionExists('delete', record: $this->course);
    }
}
