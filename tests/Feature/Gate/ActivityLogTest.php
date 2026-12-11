<?php

namespace Tests\Feature\Gate;

use App\Filament\Resources\Gate\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Gate\ActivityLogs\Pages\ListActivityLogs;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\User;
use App\Services\Reference\AcademicPeriodService;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
        ]);
    }

    public function test_model_create_update_and_delete_events_are_recorded_in_activity_log(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        $faculty = Faculty::query()->create([
            'code' => 'FKIP',
            'name' => 'Faculty of Education',
            'short_name' => 'FKIP',
            'is_active' => true,
        ]);

        $createdLog = Activity::query()
            ->forSubject($faculty)
            ->forEvent('created')
            ->latest('id')
            ->first();

        $this->assertNotNull($createdLog);
        $this->assertSame($superAdmin->id, $createdLog->causer_id);
        $this->assertSame('Faculty of Education', $createdLog->attribute_changes->get('attributes')['name']);

        $faculty->update(['name' => 'Faculty of Teacher Training and Education']);

        $updatedLog = Activity::query()
            ->forSubject($faculty)
            ->forEvent('updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($updatedLog);
        $this->assertSame('Faculty of Education', $updatedLog->attribute_changes->get('old')['name']);
        $this->assertSame('Faculty of Teacher Training and Education', $updatedLog->attribute_changes->get('attributes')['name']);

        $facultyId = $faculty->id;
        $faculty->delete();

        $deletedLog = Activity::query()
            ->where('subject_type', Faculty::class)
            ->where('subject_id', $facultyId)
            ->forEvent('deleted')
            ->latest('id')
            ->first();

        $this->assertNotNull($deletedLog);
        $this->assertSame('FKIP', $deletedLog->attribute_changes->get('old')['code']);
    }

    public function test_activating_one_academic_period_deactivates_others_and_records_activity_logs(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        $previousActive = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $targetPeriod = AcademicPeriod::query()->where('code', '20252')->firstOrFail();

        $this->assertTrue($previousActive->is_active);
        $this->assertFalse($targetPeriod->is_active);

        app(AcademicPeriodService::class)->activate($targetPeriod);

        $this->assertFalse($previousActive->fresh()->is_active);
        $this->assertTrue($targetPeriod->fresh()->is_active);
        $this->assertSame(1, AcademicPeriod::query()->active()->count());

        $this->assertTrue(
            Activity::query()
                ->forSubject($targetPeriod)
                ->forEvent('updated')
                ->exists(),
        );
    }

    public function test_activity_log_resource_is_read_only_and_supports_filters(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        $faculty = Faculty::query()->create([
            'code' => 'FH',
            'name' => 'Faculty of Law',
            'is_active' => true,
        ]);

        $activity = Activity::query()->forSubject($faculty)->firstOrFail();

        $this->assertFalse(ActivityLogResource::canCreate());
        $this->assertFalse(ActivityLogResource::canEdit($activity));
        $this->assertFalse(ActivityLogResource::canDelete($activity));
        $this->assertFalse(ActivityLogResource::canDeleteAny());

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListActivityLogs::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$activity])
            ->filterTable('causer_id', $superAdmin->id)
            ->filterTable('subject_type', Faculty::class)
            ->assertCanSeeTableRecords([$activity]);
    }
}
