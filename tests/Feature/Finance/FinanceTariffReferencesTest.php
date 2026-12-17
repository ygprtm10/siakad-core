<?php

namespace Tests\Feature\Finance;

use App\Enums\UserRole;
use App\Filament\Finance\Clusters\TariffReference\Resources\UktGroups\Pages\ManageUktGroups;
use App\Filament\Finance\Clusters\TariffReference\Resources\UktGroups\UktGroupResource;
use App\Filament\Finance\Clusters\TariffReferenceCluster;
use App\Models\Finance\FinUktGroup;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UktGroupSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Verify finance tariff navigation, UKT reference data and modal actions.
 */
class FinanceTariffReferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleAndPermissionSeeder::class, UktGroupSeeder::class]);
        $admin = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $admin->assignRole(UserRole::FinanceAdmin->value);
        $this->actingAs($admin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));
    }

    public function test_finance_navigation_opens_the_seeded_ukt_groups_in_code_order(): void
    {
        $this->seed(UktGroupSeeder::class);
        $groups = FinUktGroup::query()->orderBy('code')->get();
        $this->assertSame(['01', '02', '03', '04', '05'], $groups->pluck('code')->all());
        $this->assertSame([false, false, false, false, true], $groups->pluck('is_kip_kuliah')->all());
        $this->assertSame([
            'Kelompok 1', 'Kelompok 2', 'Kelompok 3', 'Kelompok 4', 'Kelompok 5',
        ], $groups->pluck('name')->all());

        $this->assertSame('Referensi', TariffReferenceCluster::getNavigationGroup());
        $this->assertSame(3, TariffReferenceCluster::getNavigationSort());
        $this->assertSame(1, UktGroupResource::getNavigationSort());
        $url = UktGroupResource::getUrl();
        $this->assertStringEndsWith('/finance/tariff-references/ms-kelompokukt', $url);
        $this->get('/finance')->assertOk()->assertSeeInOrder(['Referensi', 'Pembayaran', 'Tarif']);
        $this->get(TariffReferenceCluster::getUrl())->assertRedirect($url);
        $this->get($url)->assertOk()
            ->assertSee('Kelompok UKT')
            ->assertSeeInOrder(['Kode', 'Nama', 'KIP Kuliah?'])
            ->assertSeeInOrder($groups->pluck('name')->all());

        Livewire::test(ManageUktGroups::class)
            ->assertCanSeeTableRecords($groups, inOrder: true)
            ->assertTableColumnStateSet('is_kip_kuliah', false, $groups->first())
            ->assertTableColumnStateSet('is_kip_kuliah', true, $groups->last())
            ->searchTable('05')
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords([$groups->last()])
            ->searchTable('Kelompok 1')
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords([$groups->first()]);
    }

    public function test_tariff_references_have_english_labels(): void
    {
        app()->setLocale('en');

        $this->assertSame('Reference', TariffReferenceCluster::getNavigationGroup());
        $this->assertSame('Tariffs', TariffReferenceCluster::getNavigationLabel());
        $this->assertSame('UKT Groups', UktGroupResource::getNavigationLabel());
        Livewire::test(ManageUktGroups::class)->assertSeeInOrder(['Code', 'Name', 'KIP Kuliah?']);
    }

    public function test_modals_create_edit_and_delete_groups_including_seeded_rows(): void
    {
        $page = Livewire::test(ManageUktGroups::class)
            ->callAction(CreateAction::class, data: ['code' => '06', 'name' => 'Group 6'])
            ->assertHasNoActionErrors();

        $group = FinUktGroup::query()->where('code', '06')->firstOrFail();
        $this->assertFalse($group->is_kip_kuliah);

        $page->callTableAction(EditAction::class, $group, data: [
            'code' => '06',
            'name' => 'Updated group',
            'is_kip_kuliah' => true,
        ])->assertHasNoTableActionErrors();
        $this->assertSame('Updated group', $group->refresh()->name);
        $this->assertTrue($group->is_kip_kuliah);

        $seeded = FinUktGroup::query()->where('code', '05')->firstOrFail();
        $page->callTableAction(EditAction::class, $seeded, data: ['code' => '07'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('07', $seeded->refresh()->code);
        $page->callTableAction(DeleteAction::class, $seeded)->assertHasNoTableActionErrors();
        $this->assertModelMissing($seeded);
    }

    public function test_modals_reject_duplicate_codes_on_create_and_edit(): void
    {
        Livewire::test(ManageUktGroups::class)
            ->callAction(CreateAction::class, data: ['code' => '01', 'name' => 'Duplicate'])
            ->assertHasActionErrors(['code' => 'unique']);

        $group = FinUktGroup::query()->where('code', '02')->firstOrFail();
        Livewire::test(ManageUktGroups::class)
            ->callTableAction(EditAction::class, $group, data: ['code' => '01'])
            ->assertHasTableActionErrors(['code' => 'unique']);

        $this->assertSame('02', $group->refresh()->code);
        $this->assertDatabaseCount('fin_ukt_groups', 5);
    }
}
