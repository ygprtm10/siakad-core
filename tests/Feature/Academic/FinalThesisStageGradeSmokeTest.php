<?php

namespace Tests\Feature\Academic;

use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisStageGrades;
use App\Enums\UserRole;
use App\Models\Academic\FinalThesis;
use App\Models\User;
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

class FinalThesisStageGradeSmokeTest extends TestCase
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


    public function test_stage_grades_are_validated_and_previewed_without_changing_official_grades(): void
    {
        $thesis = FinalThesis::query()->where('status', FinalThesis::STATUS_ACTIVE)->firstOrFail();
        $open = fn () => Livewire::test(ManageFinalThesisStageGrades::class, ['record' => $thesis->id])->assertOk();
        $open()->assertSee(__('academic.final_theses.stage_grades.weights'));
        $thesis->update([
            'stage_snapshots' => [
                ['name' => 'Draft', 'weight_pct' => 25],
                ['name' => 'Defense', 'weight_pct' => 75, 'has_exam' => true],
            ],
            'final_score' => 89,
            'grade_letter' => 'A',
        ]);
        $stale = $open();
        $open()->assertSee(__('academic.final_theses.stage_grades.incomplete'))
            ->set('data.scores.0', 101)->call('save')->assertHasErrors(['data.scores.0']);
        $open()->set('data.scores.0', 0)->set('data.scores.1', '80.20')
            ->call('save')->assertHasNoErrors()->assertSee('60.15');
        $this->assertSame('0.00', $thesis->refresh()->stage_grades['Draft']);
        $this->assertSame('89.00', $thesis->final_score);
        $this->assertSame('A', $thesis->grade_letter);
        $stale->set('data.scores.0', 65)->call('save')->assertHasErrors(['data.scores']);
        $open()->assertSee('60.15')->set('data.scores.0', null)->call('save')->assertHasNoErrors()
            ->assertSee(__('academic.final_theses.stage_grades.incomplete'));
        $this->assertArrayNotHasKey('Draft', $thesis->refresh()->stage_grades);
        $thesis->update(['status' => FinalThesis::STATUS_COMPLETED]);
        $open()->assertSee(__('academic.final_theses.stage_grades.locked'))->call('save')->assertForbidden();
    }
}
