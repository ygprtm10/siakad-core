<?php

namespace Tests\Feature\Academic;

use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisExams;
use App\Models\Reference\RefClassroom;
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

class FinalThesisExamSmokeTest extends TestCase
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

    public function test_exam_checklist_schedule_conflicts_and_concurrent_edits(): void
    {
        [$first, $second] = FinalThesis::query()->orderBy('id')->limit(2)->get()->all();
        $room = RefClassroom::query()->firstOrFail();
        $form = [
            'exam_requirements' => [['name' => 'Draft', 'met' => true, 'notes' => 'Reviewed']],
            'exam_date' => '2032-04-12',
            'exam_room_id' => $room->id,
            'exam_start_time' => '09:00',
            'exam_end_time' => '10:00',
        ];
        $open = fn ($thesis) => Livewire::test(ManageFinalThesisExams::class, ['record' => $thesis->id])
            ->assertOk()->assertSee(__('academic.final_theses.exams.title'));
        $stale = $open($first);
        $open($first)->fillForm($form)->call('save')->assertHasNoErrors();
        $this->assertSame('09:00', $first->refresh()->exam_start_time);
        $this->assertTrue($first->exam_requirements[0]['met']);
        $stale->fillForm($form)->call('save')->assertHasErrors(['data.exam_date']);
        $open($second)->fillForm($form)->call('save')->assertHasErrors(['data.exam_room_id']);
        $form['exam_end_time'] = '08:00';
        $open($second)->fillForm($form)->call('save')->assertHasErrors(['data.exam_end_time']);
        $form['exam_start_time'] = '10:00';
        $form['exam_end_time'] = '11:00';
        $open($second)->fillForm($form)->call('save')->assertHasNoErrors();
        $this->assertSame('10:00', $second->refresh()->exam_start_time);
    }
}
