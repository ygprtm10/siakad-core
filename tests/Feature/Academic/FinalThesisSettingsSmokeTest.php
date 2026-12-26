<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\FinalThesisElements;
use App\Filament\Academic\Pages\FinalThesisRules;
use App\Filament\Academic\Pages\FinalThesisStages;
use App\Filament\Academic\Pages\ThesisRequirements;
use App\Filament\Academic\Resources\FinalTheses\Pages\CreateFinalThesis;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisExams;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisFinalGrade;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisStageGrades;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use App\Models\User;
use App\Services\Academic\FinalThesisService;
use App\Services\Academic\FinalThesisSettingsService;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\ThesisProposalSubnavSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinalThesisSettingsSmokeTest extends TestCase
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
            ThesisProposalSeeder::class,
            ThesisProposalSubnavSeeder::class,
            FinalThesisSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_ft_detail_admin',
                'email' => 'test_ft_detail_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_published_rules_feed_checklists_components_and_final_grades(): void
    {
        $thesis = FinalThesis::query()->where('status', 'active')->whereNull('exam_date')->firstOrFail();
        $settings = app(FinalThesisSettingsService::class);
        $stale = Livewire::test(FinalThesisStages::class)->assertOk();
        Livewire::test(FinalThesisStages::class)->fillForm(['items' => [
            ['name' => 'Research', 'has_exam' => false],
            ['name' => 'Defense', 'has_exam' => true],
        ]])->call('save')->assertHasNoErrors();
        $stale->call('save')->assertHasErrors(['data.items']);
        Livewire::test(FinalThesisElements::class)->fillForm(['items' => [
            ['name' => 'Presentation'], ['name' => 'Content'],
        ]])->call('save')->assertHasNoErrors();
        Livewire::test(ThesisRequirements::class)->fillForm(['items' => [
            ['name' => 'Signed draft'],
        ]])->call('save')->assertHasNoErrors();
        $this->assertContains('Signed draft', app(ThesisProposalGradingAndRulesService::class)->requirementPresetOptions());
        $this->assertCount(4, $settings->read()['published']);
        $rules = [
            ['weight_pct' => 30, 'elements' => []],
            ['weight_pct' => 60, 'requirements' => ['Signed draft'], 'elements' => [
                ['name' => 'Presentation', 'weight_pct' => 25],
                ['name' => 'Content', 'weight_pct' => 75],
            ]],
        ];
        Livewire::test(FinalThesisRules::class)->fillForm(['items' => $rules])
            ->call('save')->assertHasErrors(['data.items']);
        $rules[0]['weight_pct'] = 40;
        $rules[1]['elements'][0]['weight_pct'] = 24;
        Livewire::test(FinalThesisRules::class)->fillForm(['items' => $rules])
            ->call('save')->assertHasErrors(['data.items']);
        $rules[1]['elements'][0]['weight_pct'] = 25;
        Livewire::test(FinalThesisRules::class)->fillForm(['items' => $rules])->call('save')->assertHasNoErrors();
        $this->assertCount(2, $settings->read()['published']);
        $student = Student::query()->withoutUnitScope()->orderByDesc('id')->firstOrFail();
        Livewire::test(CreateFinalThesis::class)->fillForm([
            'student_id' => $student->id,
            'title' => '<p>Rule integration test</p>',
            'title_en' => '<p>Rule integration test</p>',
            'topic' => 'Testing',
            'topic_en' => 'Testing',
            'submission_date' => '2026-12-20',
            'start_date' => '2026-12-21',
            'sk_date' => '2026-12-22',
            'sk_number' => 'TA-RULES-001',
            'start_academic_period_id' => AcademicPeriod::query()->firstOrFail()->id,
            'status' => FinalThesis::STATUS_ACTIVE,
            'abstract' => 'Synthetic test for the published thesis rules.',
        ])->call('create')->assertHasNoFormErrors();
        $created = FinalThesis::where('sk_number', 'TA-RULES-001')->firstOrFail();
        $this->assertSame('Research', $created->current_stage_name);
        $this->assertSame('Signed draft', $created->exam_requirements[0]['name']);
        $this->assertSame(60, $created->stage_snapshots[1]['weight_pct']);
        $this->assertNotSame('Research', $thesis->refresh()->current_stage_name);
        $thesis = app(FinalThesisService::class)->resetStages($thesis);
        $this->assertSame('Research', $thesis->current_stage_name);
        $this->assertSame('Signed draft', $thesis->exam_requirements[0]['name']);
        $form = [
            'exam_date' => '2032-01-10', 'exam_start_time' => '09:00', 'exam_end_time' => '10:00',
            'exam_room_id' => RefClassroom::query()->firstOrFail()->id,
            'exam_requirements' => $thesis->exam_requirements,
        ];
        $params = ['record' => $thesis->id];
        Livewire::test(ManageFinalThesisExams::class, $params)->fillForm($form)
            ->call('save')->assertHasErrors(['data.exam_requirements']);
        Livewire::test(ManageFinalThesisExams::class, $params)
            ->fillForm(array_replace($form, ['exam_requirements' => []]))
            ->call('save')->assertHasErrors(['data.exam_requirements']);
        $form['exam_requirements'][0]['met'] = true;
        Livewire::test(ManageFinalThesisExams::class, $params)->fillForm($form)
            ->call('save')->assertHasNoErrors();
        Livewire::test(ManageFinalThesisStageGrades::class, $params)
            ->set('data.scores.0', 80)->set('data.components.1.0', 60)->set('data.components.1.1', 100)
            ->call('save')->assertHasNoErrors()->assertSee('86.00');
        Livewire::test(ManageFinalThesisStageGrades::class, $params)
            ->assertSet('data.components.1.0', '60.00')->assertSet('data.components.1.1', '100.00');
        $this->assertSame('90.00', $thesis->refresh()->stage_grades['Defense']);
        Livewire::test(ManageFinalThesisFinalGrade::class, $params)->call('save')->assertHasNoErrors();
        $this->assertSame('86.00', $thesis->refresh()->final_score);
        $this->assertSame('A', $thesis->grade_letter);
        $this->actingAs(User::factory()->create(['is_active' => true]));
        Livewire::test(FinalThesisStages::class)->assertForbidden();
    }
}
