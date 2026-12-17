<?php

namespace Tests\Feature\Finance;

use App\Enums\UserRole;
use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels\Pages\ManagePaymentChannels;
use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels\PaymentChannelResource;
use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentMethods\Pages\ManagePaymentMethods;
use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentMethods\PaymentMethodResource;
use App\Filament\Finance\Clusters\PaymentReferenceCluster;
use App\Models\Finance\FinPaymentChannel;
use App\Models\Finance\FinPaymentMethod;
use App\Models\User;
use App\Services\Finance\PaymentChannelService;
use App\Services\Gate\SystemSettingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PaymentReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SystemSettingSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for SIM Keuangan (/finance) Referensi > Pembayaran:
 * - PaymentReferenceCluster (Referensi > Pembayaran, sort 2)
 * - PaymentMethodResource (Pengaturan Metode Pembayaran / ms-switchingbank)
 * - PaymentChannelResource (Channel Pembayaran / ms-channel)
 * - PaymentChannelService (active Midtrans codes, internal channels, default enforcement, pass-on fee)
 */
class FinancePaymentReferencesTest extends TestCase
{
    use RefreshDatabase;

    private User $financeAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            SystemSettingSeeder::class,
            PaymentReferenceSeeder::class,
        ]);

        $this->financeAdmin = User::factory()->create([
            'name' => 'Finance Payment Admin',
            'email' => 'finance.payment@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->financeAdmin->assignRole(UserRole::FinanceAdmin->value);
    }

    public function test_seeded_payment_references_are_complete_and_idempotent(): void
    {
        // Re-running DatabaseSeeder (which calls PaymentReferenceSeeder) must stay idempotent.
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, FinPaymentMethod::query()->count());
        $this->assertDatabaseHas('fin_payment_methods', [
            'code' => 'MIDTRANS',
            'name' => 'Midtrans Payment Gateway',
            'provider' => 'midtrans',
            'method_type' => 'ONLINE',
            'is_default' => true,
            'is_active' => true,
            'is_system' => true,
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('fin_payment_methods', [
            'code' => '01',
            'name' => 'Bank Mandiri',
            'provider' => 'internal',
            'method_type' => 'OFFLINE',
            'is_system' => false,
            'sort_order' => 2,
        ]);
        $this->assertDatabaseHas('fin_payment_methods', [
            'code' => '03',
            'name' => 'Kasir Bank',
            'provider' => 'internal',
            'method_type' => 'OFFLINE',
            'is_system' => false,
            'sort_order' => 4,
        ]);
        $this->assertDatabaseHas('fin_payment_methods', [
            'code' => '04',
            'name' => 'Host to Host',
            'provider' => 'internal',
            'method_type' => 'H2H',
            'is_system' => true,
            'sort_order' => 5,
        ]);
        $this->assertDatabaseHas('fin_payment_methods', [
            'code' => '06',
            'name' => 'Deposit',
            'provider' => 'internal',
            'method_type' => 'DEPOSIT',
            'is_system' => true,
            'sort_order' => 6,
        ]);

        $this->assertSame(12, FinPaymentChannel::query()->count());
        $this->assertSame(11, FinPaymentChannel::query()->where('provider', 'midtrans')->count());
        $this->assertSame(1, FinPaymentChannel::query()->where('provider', 'internal')->count());

        $cashierBank = FinPaymentMethod::query()->where('code', '03')->firstOrFail();
        $this->assertDatabaseHas('fin_payment_channels', [
            'fin_payment_method_id' => $cashierBank->getKey(),
            'code' => 'bsi_cashier',
            'name' => 'Bank BSI',
            'provider' => 'internal',
            'channel_category' => 'bank_transfer',
            'is_active' => true,
        ]);

        $service = app(PaymentChannelService::class);
        $this->assertSame(
            ['qris', 'gopay', 'shopeepay', 'bca_va', 'bni_va', 'bri_va', 'echannel', 'permata_va'],
            $service->getActiveMidtransChannelCodes(),
        );
        $this->assertSame(['bsi_cashier'], $service->getActiveInternalChannels()->pluck('code')->all());
    }

    public function test_finance_panel_registers_payment_reference_cluster_and_two_resources(): void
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

        $this->assertSame('Referensi', PaymentReferenceCluster::getNavigationGroup());
        $this->assertSame('Pembayaran', PaymentReferenceCluster::getNavigationLabel());
        $this->assertSame('Pembayaran', PaymentReferenceCluster::getClusterBreadcrumb());
        $this->assertSame(2, PaymentReferenceCluster::getNavigationSort());

        $this->assertSame(1, PaymentMethodResource::getNavigationSort());
        $this->assertSame(2, PaymentChannelResource::getNavigationSort());

        $this->assertSame('Pengaturan Metode Pembayaran', PaymentMethodResource::getNavigationLabel());
        $this->assertSame('Channel Pembayaran', PaymentChannelResource::getNavigationLabel());

        $this->assertStringEndsWith('/finance/payment-references/ms-switchingbank', PaymentMethodResource::getUrl('index'));
        $this->assertStringEndsWith('/finance/payment-references/ms-channel', PaymentChannelResource::getUrl('index'));

        $this->get(PaymentReferenceCluster::getUrl())
            ->assertRedirect(PaymentMethodResource::getUrl('index'));
    }

    public function test_payment_method_resource_tabs_system_protection_and_default_switching(): void
    {
        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        $midtrans = FinPaymentMethod::query()->where('code', 'MIDTRANS')->firstOrFail();
        $mandiri = FinPaymentMethod::query()->where('code', '01')->firstOrFail();
        $facultyCashier = FinPaymentMethod::query()->where('code', '02')->firstOrFail();
        $bankCashier = FinPaymentMethod::query()->where('code', '03')->firstOrFail();
        $h2h = FinPaymentMethod::query()->where('code', '04')->firstOrFail();
        $deposit = FinPaymentMethod::query()->where('code', '06')->firstOrFail();

        // System methods cannot be deleted.
        $this->assertFalse(PaymentMethodResource::canDelete($midtrans));
        $this->assertFalse(PaymentMethodResource::canDelete($h2h));
        $this->assertFalse(PaymentMethodResource::canDelete($deposit));
        $this->assertTrue(PaymentMethodResource::canDelete($mandiri));

        // Initial page renders Midtrans tab with read-only SystemSettingService status callout & link.
        $this->get(PaymentMethodResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Pengaturan Metode Pembayaran')
            ->assertSee('Metode Pembayaran Midtrans')
            ->assertSee('Metode Pembayaran Internal')
            ->assertSee('Midtrans Payment Gateway')
            ->assertSee('Sandbox')
            ->assertSee('/admin/ms-setting');

        // Midtrans tab shows MIDTRANS only and hides DeleteAction for system method.
        $livewire = Livewire::test(ManagePaymentMethods::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$midtrans])
            ->assertCanNotSeeTableRecords([$mandiri, $bankCashier, $h2h, $deposit])
            ->assertTableActionHidden(DeleteAction::class, $midtrans);

        // Switching to Internal tab filters internal methods, hides delete on H2H & Deposit, shows Bank BSI badge.
        $livewire
            ->set('activeTab', FinPaymentMethod::PROVIDER_INTERNAL)
            ->assertCanSeeTableRecords([$mandiri, $facultyCashier, $bankCashier, $h2h, $deposit])
            ->assertCanNotSeeTableRecords([$midtrans])
            ->assertSee('Bank BSI')
            ->assertTableActionVisible(DeleteAction::class, $mandiri)
            ->assertTableActionHidden(DeleteAction::class, $h2h)
            ->assertTableActionHidden(DeleteAction::class, $deposit);

        // Toggling Default? on Bank Mandiri marks it default, then toggling Kasir Bank unsets Bank Mandiri.
        $livewire->call('updateTableColumnState', 'is_default', (string) $mandiri->getKey(), true);
        $this->assertTrue($mandiri->fresh()->is_default);
        $this->assertFalse($bankCashier->fresh()->is_default);
        // Midtrans default in the other provider remains unaffected.
        $this->assertTrue($midtrans->fresh()->is_default);

        $livewire->call('updateTableColumnState', 'is_default', (string) $bankCashier->getKey(), true);
        $this->assertFalse($mandiri->fresh()->is_default);
        $this->assertTrue($bankCashier->fresh()->is_default);

        // Modal CRUD for a new internal payment method.
        $livewire->callAction(CreateAction::class, data: [
            'code' => '07',
            'name' => 'Transfer Bank BNI',
            'method_type' => FinPaymentMethod::TYPE_OFFLINE,
            'sort_order' => 7,
            'is_active' => true,
            'is_default' => false,
        ])->assertHasNoActionErrors();

        $created = FinPaymentMethod::query()->where('code', '07')->firstOrFail();
        $this->assertSame(FinPaymentMethod::PROVIDER_INTERNAL, $created->provider);
        $this->assertFalse($created->is_system);

        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => '07',
            'name' => 'Transfer Bank BNI Syariah',
            'method_type' => FinPaymentMethod::TYPE_OFFLINE,
            'sort_order' => 8,
            'is_active' => false,
            'is_default' => false,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Transfer Bank BNI Syariah', $created->name);
        $this->assertFalse($created->is_active);

        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('fin_payment_methods', ['id' => $created->getKey()]);
    }

    public function test_adding_child_internal_channel_from_payment_methods_persists_and_appears_in_payment_channels(): void
    {
        Storage::fake('public');

        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        $mandiri = FinPaymentMethod::query()->where('code', '01')->firstOrFail();
        $logo = UploadedFile::fake()->image('mandiri-logo.png', 160, 160);

        Livewire::test(ManagePaymentMethods::class)
            ->set('activeTab', FinPaymentMethod::PROVIDER_INTERNAL)
            ->callTableAction('addChannel', $mandiri, data: [
                'code' => 'mandiri_manual',
                'name' => 'Bank Mandiri Rekening Kampus',
                'channel_category' => FinPaymentChannel::CATEGORY_BANK_TRANSFER,
                'account_number' => '1370098765432',
                'account_holder' => 'Yayasan Universitas SIAKAD',
                'logo_path' => $logo,
                'is_active' => true,
            ])
            ->assertHasNoTableActionErrors();

        $channel = FinPaymentChannel::query()->where('code', 'mandiri_manual')->firstOrFail();
        $this->assertSame($mandiri->getKey(), $channel->fin_payment_method_id);
        $this->assertSame(FinPaymentChannel::PROVIDER_INTERNAL, $channel->provider);
        $this->assertSame('1370098765432', $channel->account_number);
        $this->assertSame('Yayasan Universitas SIAKAD', $channel->account_holder);
        $this->assertNotNull($channel->logo_path);
        $this->assertStringStartsWith('finance/channels/', (string) $channel->logo_path);
        Storage::disk('public')->assertExists((string) $channel->logo_path);

        // Verify the newly added child channel appears under Channel Pembayaran -> Internal tab.
        Livewire::test(ManagePaymentChannels::class)
            ->set('activeTab', FinPaymentChannel::PROVIDER_INTERNAL)
            ->assertCanSeeTableRecords([$channel]);
    }

    public function test_payment_channel_tabs_filters_toggling_and_logo_upload(): void
    {
        Storage::fake('public');

        $this->actingAs($this->financeAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('finance'));

        $qris = FinPaymentChannel::query()->where('code', 'qris')->firstOrFail();
        $indomaret = FinPaymentChannel::query()->where('code', 'indomaret')->firstOrFail();
        $bsiCashier = FinPaymentChannel::query()->where('code', 'bsi_cashier')->firstOrFail();
        $midtransMethod = FinPaymentMethod::query()->where('code', 'MIDTRANS')->firstOrFail();

        $this->get(PaymentChannelResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Channel Pembayaran')
            ->assertSee('Channel Pembayaran Midtrans')
            ->assertSee('Channel Pembayaran Internal')
            ->assertSee('enabled_payments')
            ->assertSee('/admin/ms-setting');

        $livewire = Livewire::test(ManagePaymentChannels::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$qris, $indomaret])
            ->assertCanNotSeeTableRecords([$bsiCashier]);

        // Filter by channel_category and is_active on Midtrans tab.
        $livewire
            ->filterTable('channel_category', FinPaymentChannel::CATEGORY_RETAIL)
            ->assertCanSeeTableRecords([$indomaret])
            ->assertCanNotSeeTableRecords([$qris])
            ->removeTableFilter('channel_category')
            ->filterTable('is_active', '0')
            ->assertCanSeeTableRecords([$indomaret])
            ->assertCanNotSeeTableRecords([$qris])
            ->removeTableFilter('is_active');

        // Toggling is_active immediately updates PaymentChannelService::getActiveMidtransChannelCodes().
        $service = app(PaymentChannelService::class);
        $this->assertContains('qris', $service->getActiveMidtransChannelCodes());
        $this->assertNotContains('indomaret', $service->getActiveMidtransChannelCodes());

        $livewire->call('updateTableColumnState', 'is_active', (string) $qris->getKey(), false);
        $livewire->call('updateTableColumnState', 'is_active', (string) $indomaret->getKey(), true);

        $activeCodes = $service->getActiveMidtransChannelCodes();
        $this->assertNotContains('qris', $activeCodes);
        $this->assertContains('indomaret', $activeCodes);

        // Switching to Internal tab shows internal channels only.
        $livewire
            ->set('activeTab', FinPaymentChannel::PROVIDER_INTERNAL)
            ->assertCanSeeTableRecords([$bsiCashier])
            ->assertCanNotSeeTableRecords([$qris, $indomaret]);

        // Creating a channel with a fake logo image stores it on the public disk.
        $fakeLogo = UploadedFile::fake()->image('danamon-va.png', 120, 120);

        $livewire
            ->set('activeTab', FinPaymentChannel::PROVIDER_MIDTRANS)
            ->callAction(CreateAction::class, data: [
                'fin_payment_method_id' => $midtransMethod->getKey(),
                'provider' => FinPaymentChannel::PROVIDER_MIDTRANS,
                'code' => 'cimb_va',
                'name' => 'CIMB Niaga Virtual Account',
                'channel_category' => FinPaymentChannel::CATEGORY_VA,
                'logo_path' => $fakeLogo,
                'admin_fee_type' => FinPaymentChannel::ADMIN_FEE_FIXED,
                'admin_fee_value' => 4000,
                'min_amount' => 10000,
                'max_amount' => 50000000,
                'instructions' => 'Transfer ke nomor Virtual Account CIMB Niaga.',
                'sort_order' => 12,
                'is_default' => false,
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();

        $created = FinPaymentChannel::query()->where('code', 'cimb_va')->firstOrFail();
        $this->assertNotNull($created->logo_path);
        $this->assertStringStartsWith('finance/channels/', (string) $created->logo_path);
        Storage::disk('public')->assertExists((string) $created->logo_path);
        $this->assertContains('cimb_va', $service->getActiveMidtransChannelCodes());
    }

    public function test_payment_channel_service_respects_midtrans_pass_on_fee_setting(): void
    {
        $settings = app(SystemSettingService::class);
        $service = app(PaymentChannelService::class);

        $qris = FinPaymentChannel::query()->where('code', 'qris')->firstOrFail();
        $qris->update([
            'admin_fee_type' => FinPaymentChannel::ADMIN_FEE_PERCENT,
            'admin_fee_value' => 0.70,
        ]);

        $bcaVa = FinPaymentChannel::query()->where('code', 'bca_va')->firstOrFail();
        $bcaVa->update([
            'admin_fee_type' => FinPaymentChannel::ADMIN_FEE_FIXED,
            'admin_fee_value' => 4000.00,
        ]);

        $bsi = FinPaymentChannel::query()->where('code', 'bsi_cashier')->firstOrFail();
        $bsi->update([
            'admin_fee_type' => FinPaymentChannel::ADMIN_FEE_FIXED,
            'admin_fee_value' => 2500.00,
        ]);

        // When midtrans_pass_on_fee is 0, Midtrans channels yield 0.00 while internal channels keep their configured fee.
        $settings->set('midtrans_pass_on_fee', '0');
        $this->assertSame(0.0, $service->calculateAdminFee($qris, 1_000_000.0));
        $this->assertSame(0.0, $service->calculateAdminFee($bcaVa, 1_000_000.0));
        $this->assertSame(2500.0, $service->calculateAdminFee($bsi, 1_000_000.0));

        // When midtrans_pass_on_fee is 1, Midtrans channels calculate percent and fixed fees accurately.
        $settings->set('midtrans_pass_on_fee', '1');
        $this->assertSame(7000.0, $service->calculateAdminFee($qris, 1_000_000.0));
        $this->assertSame(4000.0, $service->calculateAdminFee($bcaVa, 1_000_000.0));
    }
}

