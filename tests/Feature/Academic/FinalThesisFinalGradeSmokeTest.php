<?php

namespace Tests\Feature\Academic;

use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisFinalGrade;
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

class FinalThesisFinalGradeSmokeTest extends TestCase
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


    public function test_only_complete_current_scores_can_be_applied_to_an_active_thesis(): void
    {
        $thesis = FinalThesis::query()->where('status', FinalThesis::STATUS_ACTIVE)->firstOrFail();
        $open = fn () => Livewire::test(ManageFinalThesisFinalGrade::class, ['record' => $thesis->id])->assertOk();
        $open()->assertSee(__('academic.final_theses.stage_grades.weights'))->call('save')->assertHasErrors(['grade']);
        $thesis->update([
            'stage_snapshots' => [
                ['name' => 'Draft', 'weight_pct' => 25],
                ['name' => 'Defense', 'weight_pct' => 75],
            ],
            'stage_grades' => ['Draft' => '70.00'],
            'final_score' => null,
            'grade_letter' => 'T',
        ]);
        $open()->assertSee(__('academic.final_theses.stage_grades.incomplete'))->call('save')->assertHasErrors(['grade']);
        $thesis->update(['stage_grades' => ['Draft' => '70.00', 'Defense' => '90.00']]);
        $stale = $open()->assertSee('85.00 (A)');
        $thesis->update(['stage_grades' => ['Draft' => '70.00', 'Defense' => '86.00']]);
        $stale->call('save')->assertHasErrors(['grade']);
        $this->assertSame('T', $thesis->refresh()->grade_letter);
        $open()->assertSee('82.00 (A-)')->call('save')->assertHasNoErrors()
            ->assertSee(__('academic.final_theses.final_grade.matches'));
        $this->assertSame('82.00', $thesis->refresh()->final_score);
        $this->assertSame('A-', $thesis->grade_letter);
        $this->assertSame(FinalThesis::STATUS_ACTIVE, $thesis->status);
        $thesis->update(['status' => FinalThesis::STATUS_COMPLETED]);
        $open()->call('save')->assertForbidden();
    }
}
