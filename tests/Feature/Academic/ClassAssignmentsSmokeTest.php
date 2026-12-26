<?php

namespace Tests\Feature\Academic;

use App\Filament\Academic\Resources\LectureClasses\Pages\ManageLectureClassAssignments;
use App\Filament\Academic\Resources\LectureClasses\Pages\ListLectureClasses;
use App\Models\Academic\LectureClassAssignment;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CourseCatalogSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\LectureClassSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SpmbReferenceSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClassAssignmentsSmokeTest extends TestCase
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
            CourseCatalogSeeder::class,
            SpmbReferenceSeeder::class,
            LectureClassSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_assignments_admin',
                'email' => 'test_assignments_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_class_assignments_are_scoped_and_prerequisites_open(): void
    {
        $class = LectureClass::firstOrFail();
        $other = LectureClass::whereKeyNot($class->id)->firstOrFail();
        $data = ['title' => 'Essay', 'instructions' => 'Write a summary', 'due_at' => '2030-04-01 10:00:00'];
        $page = Livewire::test(ManageLectureClassAssignments::class, ['record' => $class->id])
            ->assertOk()
            ->callTableAction('create', data: $data)
            ->assertHasNoTableActionErrors();

        $task = LectureClassAssignment::sole();
        $this->assertEquals($class->id, $task->lecture_class_id);
        Livewire::test(ManageLectureClassAssignments::class, ['record' => $other->id])
            ->assertCanNotSeeTableRecords([$task]);

        $page->callTableAction('edit', $task, ['title' => 'Revised'] + $data);
        $this->assertSame('Revised', $task->refresh()->title);
        $page->callTableAction('delete', $task);
        $this->assertModelMissing($task);

        Livewire::test(ListLectureClasses::class)
            ->mountTableAction('prerequisites', $class)
            ->assertActionMounted(\Filament\Actions\Testing\TestAction::make('prerequisites')->table($class));
    }
}
