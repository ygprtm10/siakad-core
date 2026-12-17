<?php

namespace Tests\Feature\Finance;

use App\Enums\UserRole;
use App\Filament\Finance\Clusters\TransactionReference\Resources\Frequencies\FrequencyResource;
use App\Filament\Finance\Clusters\TransactionReference\Resources\Frequencies\Pages\ManageFrequencies;
use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionAccounts\Pages\ManageTransactionAccounts;
use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionAccounts\TransactionAccountResource;
use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionGroups\Pages\ManageTransactionGroups;
use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionGroups\TransactionGroupResource;
use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionTypes\Pages\ManageTransactionTypes;
use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionTypes\TransactionTypeResource;
use App\Filament\Finance\Clusters\TransactionReferenceCluster;
use App\Models\Finance\FinFrequency;
use App\Models\Finance\FinTransactionAccount;
use App\Models\Finance\FinTransactionGroup;
use App\Models\Finance\FinTransactionType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FinanceReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for SIM Keuangan (/finance) Referensi > Transaksi:
 * - TransactionTypeResource (Jenis Transaksi — read-only + numbering format callout)
 * - TransactionGroupResource (Kelompok — CRUD + Jenis Transaksi filter)
 * - FrequencyResource (Frekuensi — read-only)
 * - TransactionAccountResource (Akun Transaksi — CRUD + filters + bulk Pilih Jenis Biaya + Neo Feeder callout)
 */
class FinanceTransactionReferencesTest extends TestCase
{
    use RefreshDatabase;

    private User $financeAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            FinanceReferenceSeeder::class,
        ]);

        $this->financeAdmin = User::factory()->create([
            'name' => 'Finance Reference Admin',
            'email' => 'finance.ref@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->financeAdmin->assignRole(UserRole::FinanceAdmin->value);
    }

    public function test_seeded_finance_transaction_references_are_complete_and_idempotent(): void
    {
        // Re-running DatabaseSeeder (which wires FinanceReferenceSeeder) must remain idempotent.
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, FinTransactionType::query()->count());
        $this->assertDatabaseHas('fin_transaction_types', [
            'code' => 'DEP',
            'name' => 'Deposit',
            'number_format' => 'DEP/{{periode}}/{{urutan}}',
        ]);
        $this->assertDatabaseHas('fin_transaction_types', [
            'code' => 'PAY',
            'name' => 'Pembayaran',
            'number_format' => 'PAY/{{periode}}/{{urutan}}',
        ]);
        $this->assertDatabaseHas('fin_transaction_types', [
            'code' => 'INV',
            'name' => 'Tagihan',
            'number_format' => 'INV/{{periode}}/{{urutan}}',
        ]);

        $depType = FinTransactionType::query()->where('code', 'DEP')->firstOrFail();
        $invType = FinTransactionType::query()->where('code', 'INV')->firstOrFail();

        $this->assertSame(0, FinTransactionGroup::query()->where('fin_transaction_type_id', $depType->getKey())->count());
        $this->assertSame(2, FinTransactionGroup::query()->where('fin_transaction_type_id', $invType->getKey())->count());
        $this->assertDatabaseHas('fin_transaction_groups', [
            'fin_transaction_type_id' => $invType->getKey(),
            'code' => 'KUL',
            'name' => 'Kuliah',
            'user_type' => 'student',
        ]);
        $this->assertDatabaseHas('fin_transaction_groups', [
            'fin_transaction_type_id' => $invType->getKey(),
            'code' => 'FRM',
            'name' => 'Formulir',
            'user_type' => 'applicant',
        ]);

        $this->assertSame(11, FinFrequency::query()->count());
        $this->assertDatabaseHas('fin_frequencies', ['code' => 'KK', 'name' => 'Tiap Transaksi', 'days_count' => null]);
        $this->assertDatabaseHas('fin_frequencies', ['code' => 'WB', 'name' => 'Bulanan', 'days_count' => 30]);
        $this->assertDatabaseHas('fin_frequencies', ['code' => 'WH', 'name' => 'Harian', 'days_count' => 1]);
        $this->assertDatabaseHas('fin_frequencies', ['code' => 'WM', 'name' => 'Mingguan', 'days_count' => 7]);
        $this->assertDatabaseHas('fin_frequencies', ['code' => 'WS', 'name' => 'Semester', 'days_count' => 180]);
        $this->assertDatabaseHas('fin_frequencies', ['code' => 'WT', 'name' => 'Tahunan', 'days_count' => 365]);

        $this->assertSame(10, FinTransactionAccount::query()->count());
        $this->assertDatabaseHas('fin_transaction_accounts', [
            'code' => 'AM',
            'name' => 'Almamater',
            'applies_to_student' => true,
            'applies_to_applicant' => true,
            'generate_lecture' => true,
            'use_edufin' => true,
        ]);
        $this->assertDatabaseHas('fin_transaction_accounts', [
            'code' => 'FRM',
            'name' => 'Formulir',
            'applies_to_student' => false,
            'applies_to_applicant' => true,
            'generate_lecture' => true,
            'use_edufin' => true,
        ]);
        $this->assertDatabaseHas('fin_transaction_accounts', [
            'code' => 'UK',
            'name' => 'UANG KULIAH SEMESTER',
            'applies_to_student' => true,
            'applies_to_applicant' => true,
        ]);
    }

    public function test_finance_panel_uses_top_navigation_and_groups_transaction_references_cluster(): void
    {
        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        $panel = Filament::getPanel('finance');
        Filament::setCurrentPanel($panel);

        $this->assertTrue($panel->hasTopNavigation());

        $switchModuleItem = collect($panel->getUserMenuItems())->first(
            static fn ($item): bool => method_exists($item, 'getName') && $item->getName() === 'switchModule',
        );
        $this->assertNotNull($switchModuleItem);
        $this->assertSame('Ganti Modul', $switchModuleItem->getLabel());

        $this->assertSame('Referensi', TransactionReferenceCluster::getNavigationGroup());
        $this->assertSame('Transaksi', TransactionReferenceCluster::getNavigationLabel());
        $this->assertSame('Transaksi', TransactionReferenceCluster::getClusterBreadcrumb());
        $this->assertSame(1, TransactionReferenceCluster::getNavigationSort());

        $this->assertSame(1, TransactionTypeResource::getNavigationSort());
        $this->assertSame(2, TransactionGroupResource::getNavigationSort());
        $this->assertSame(3, FrequencyResource::getNavigationSort());
        $this->assertSame(4, TransactionAccountResource::getNavigationSort());

        $this->assertStringEndsWith('/finance/transaction-references/ms-jenistransaksi', TransactionTypeResource::getUrl('index'));
        $this->assertStringEndsWith('/finance/transaction-references/ms-kelompok', TransactionGroupResource::getUrl('index'));
        $this->assertStringEndsWith('/finance/transaction-references/ms-frekuensi', FrequencyResource::getUrl('index'));
        $this->assertStringEndsWith('/finance/transaction-references/ms-jenisakun', TransactionAccountResource::getUrl('index'));

        $this->get(TransactionReferenceCluster::getUrl())
            ->assertRedirect(TransactionTypeResource::getUrl('index'));
    }

    public function test_transaction_type_resource_renders_and_is_strictly_read_only(): void
    {
        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        $invType = FinTransactionType::query()->where('code', 'INV')->firstOrFail();

        $this->assertFalse(TransactionTypeResource::canCreate());
        $this->assertFalse(TransactionTypeResource::canEdit($invType));
        $this->assertFalse(TransactionTypeResource::canDelete($invType));
        $this->assertFalse(TransactionTypeResource::canDeleteAny());

        $this->get(TransactionTypeResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jenis Transaksi')
            ->assertSee('Format Kode Transaksi')
            ->assertSee('DEP/{{periode}}/{{urutan}}')
            ->assertSee('PAY/{{periode}}/{{urutan}}')
            ->assertSee('INV/{{periode}}/{{urutan}}')
            ->assertSee('Format Pengkodean Transaksi')
            ->assertSee('Urutan : {{urutan}}')
            ->assertSee('Periode : {{periode}}');

        Livewire::test(ManageTransactionTypes::class)
            ->assertOk()
            ->assertCanSeeTableRecords(FinTransactionType::all())
            ->assertActionDoesNotExist(CreateAction::class)
            ->assertTableActionDoesNotExist(EditAction::class)
            ->assertTableActionDoesNotExist(DeleteAction::class);
    }

    public function test_frequency_resource_renders_all_rows_and_is_strictly_read_only(): void
    {
        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        $semesterFreq = FinFrequency::query()->where('code', 'WS')->firstOrFail();

        $this->assertFalse(FrequencyResource::canCreate());
        $this->assertFalse(FrequencyResource::canEdit($semesterFreq));
        $this->assertFalse(FrequencyResource::canDelete($semesterFreq));
        $this->assertFalse(FrequencyResource::canDeleteAny());

        $this->get(FrequencyResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Frekuensi')
            ->assertSee('Jumlah Hari')
            ->assertSee('Tiap Transaksi')
            ->assertSee('Semester')
            ->assertSee('180')
            ->assertSee('365');

        Livewire::test(ManageFrequencies::class)
            ->assertOk()
            ->assertCanSeeTableRecords(FinFrequency::all())
            ->assertActionDoesNotExist(CreateAction::class)
            ->assertTableActionDoesNotExist(EditAction::class)
            ->assertTableActionDoesNotExist(DeleteAction::class);
    }

    public function test_transaction_group_resource_supports_filtering_and_modal_crud(): void
    {
        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        $depType = FinTransactionType::query()->where('code', 'DEP')->firstOrFail();
        $invType = FinTransactionType::query()->where('code', 'INV')->firstOrFail();
        $kulGroup = FinTransactionGroup::query()->where('code', 'KUL')->firstOrFail();

        $this->get(TransactionGroupResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Kelompok')
            ->assertSee('Jenis Transaksi')
            ->assertSee('Jenis User')
            ->assertSee('Kuliah')
            ->assertSee('Formulir')
            ->assertSee('Mahasiswa')
            ->assertSee('Pendaftar');

        $livewire = Livewire::test(ManageTransactionGroups::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kulGroup])
            ->filterTable('fin_transaction_type_id', $depType->getKey())
            ->assertCanNotSeeTableRecords([$kulGroup])
            ->filterTable('fin_transaction_type_id', $invType->getKey())
            ->assertCanSeeTableRecords([$kulGroup])
            ->removeTableFilter('fin_transaction_type_id');

        $livewire->callAction(CreateAction::class, data: [
            'fin_transaction_type_id' => $depType->getKey(),
            'code' => 'DEP-MHS',
            'name' => 'Deposit Mahasiswa',
            'user_type' => FinTransactionGroup::USER_TYPE_STUDENT,
        ])->assertHasNoActionErrors();

        $created = FinTransactionGroup::query()
            ->where('fin_transaction_type_id', $depType->getKey())
            ->where('code', 'DEP-MHS')
            ->firstOrFail();

        $this->assertSame('Deposit Mahasiswa', $created->name);
        $this->assertSame('student', $created->user_type);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'fin_transaction_type_id' => $depType->getKey(),
            'code' => 'DEP-PMB',
            'name' => 'Deposit Pendaftar',
            'user_type' => FinTransactionGroup::USER_TYPE_APPLICANT,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('DEP-PMB', $created->code);
        $this->assertSame('Deposit Pendaftar', $created->name);
        $this->assertSame('applicant', $created->user_type);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('fin_transaction_groups', ['id' => $created->getKey()]);
    }

    public function test_transaction_account_resource_supports_filters_crud_and_bulk_assign_neofeeder_fee_type(): void
    {
        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        $kulGroup = FinTransactionGroup::query()->where('code', 'KUL')->firstOrFail();
        $frmGroup = FinTransactionGroup::query()->where('code', 'FRM')->firstOrFail();
        $wsFrequency = FinFrequency::query()->where('code', 'WS')->firstOrFail();
        $pmFrequency = FinFrequency::query()->where('code', 'PM')->firstOrFail();

        $ukAccount = FinTransactionAccount::query()->where('code', 'UK')->firstOrFail();
        $upaAccount = FinTransactionAccount::query()->where('code', 'UPA')->firstOrFail();
        $frmAccount = FinTransactionAccount::query()->where('code', 'FRM')->firstOrFail();

        $this->get(TransactionAccountResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Akun Transaksi')
            ->assertSee('Nama Jenis Tagihan')
            ->assertSee('Jenis Biaya Neofeeder')
            ->assertSee('Pilih Jenis Biaya')
            ->assertSee('UANG KULIAH SEMESTER')
            ->assertSee('Informasi Penting !')
            ->assertSee('Histori Pendidikan / Riwayat Pendidikan')
            ->assertSee('Aktivitas Kuliah Mahasiswa');

        $livewire = Livewire::test(ManageTransactionAccounts::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$ukAccount, $upaAccount, $frmAccount])
            ->assertTableBulkActionExists('assignNeofeederFeeType')
            ->assertTableBulkActionExists(DeleteBulkAction::class);

        // Filtering by Kelompok and Frekuensi narrows visible rows accurately.
        $livewire
            ->filterTable('fin_transaction_group_id', $frmGroup->getKey())
            ->assertCanSeeTableRecords([$frmAccount])
            ->assertCanNotSeeTableRecords([$ukAccount])
            ->removeTableFilter('fin_transaction_group_id')
            ->filterTable('fin_frequency_id', $wsFrequency->getKey())
            ->assertCanSeeTableRecords([$ukAccount, $upaAccount])
            ->assertCanNotSeeTableRecords([$frmAccount])
            ->removeTableFilter('fin_frequency_id');

        // Triggering header Pilih Jenis Biaya with zero checked records sends warning notification.
        $livewire
            ->callAction('selectNeofeederFeeType')
            ->assertNotified('Silakan centang terlebih dahulu data yang ingin diubah');

        // Bulk action Pilih Jenis Biaya updates neofeeder_fee_type on selected rows.
        $livewire
            ->callTableBulkAction('assignNeofeederFeeType', [$ukAccount, $upaAccount], data: [
                'neofeeder_fee_type' => FinTransactionAccount::NEOFEEDER_SEMESTER_FEE,
            ])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame('semester_fee', $ukAccount->fresh()->neofeeder_fee_type);
        $this->assertSame('semester_fee', $upaAccount->fresh()->neofeeder_fee_type);
        $this->assertNull($frmAccount->fresh()->neofeeder_fee_type);

        // Modal CRUD on TransactionAccountResource.
        $livewire->callAction(CreateAction::class, data: [
            'code' => 'WIS',
            'name' => 'Biaya Wisuda',
            'fin_transaction_group_id' => $kulGroup->getKey(),
            'neofeeder_fee_type' => FinTransactionAccount::NEOFEEDER_NOT_REPORTED,
            'fin_frequency_id' => $pmFrequency->getKey(),
            'auto_event' => FinTransactionAccount::EVENT_GRADUATION,
            'applies_to_student' => true,
            'applies_to_applicant' => false,
            'generate_lecture' => false,
            'use_edufin' => true,
        ])->assertHasNoActionErrors();

        $created = FinTransactionAccount::query()->where('code', 'WIS')->firstOrFail();
        $this->assertSame('Biaya Wisuda', $created->name);
        $this->assertSame('not_reported', $created->neofeeder_fee_type);
        $this->assertSame('graduation', $created->auto_event);
        $this->assertTrue($created->applies_to_student);
        $this->assertFalse($created->applies_to_applicant);
        $this->assertFalse($created->generate_lecture);
        $this->assertTrue($created->use_edufin);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'WIS',
            'name' => 'Biaya Yudisium & Wisuda',
            'fin_transaction_group_id' => $kulGroup->getKey(),
            'neofeeder_fee_type' => FinTransactionAccount::NEOFEEDER_ENTRY_FEE,
            'fin_frequency_id' => $wsFrequency->getKey(),
            'auto_event' => FinTransactionAccount::EVENT_REREGISTRATION,
            'applies_to_student' => true,
            'applies_to_applicant' => true,
            'generate_lecture' => true,
            'use_edufin' => false,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Biaya Yudisium & Wisuda', $created->name);
        $this->assertSame('entry_fee', $created->neofeeder_fee_type);
        $this->assertSame('reregistration', $created->auto_event);
        $this->assertTrue($created->applies_to_applicant);
        $this->assertFalse($created->use_edufin);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('fin_transaction_accounts', ['id' => $created->getKey()]);
    }
}

