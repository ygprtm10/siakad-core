<?php

namespace Tests\Feature\Gate;

use App\Filament\Admin\Resources\SystemSettingResource\Pages\ManageSystemSettings;
use App\Filament\Finance\Pages\ManageFinanceSettings;
use App\Models\Gate\SystemSetting;
use App\Models\User;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use App\Settings\FinanceSettings;
use App\Settings\IntegrationSettings;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SystemSettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class IntegrationSettingsEncryptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            SystemSettingSeeder::class,
        ]);
    }

    public function test_integration_credentials_are_stored_encrypted_and_decrypted_on_retrieval(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        $clientKey = 'SB-Mid-client-TestKey12345';
        $serverKey = 'SB-Mid-server-SuperSecretKey98765';
        $feederPassword = 'FeederSecretPassword!2026';

        $settings = app(IntegrationSettings::class);
        $settings->midtrans_environment = 'sandbox';
        $settings->midtrans_merchant_id = 'G123456789';
        $settings->midtrans_client_key = $clientKey;
        $settings->midtrans_server_key = $serverKey;
        $settings->feeder_sandbox_mode = true;
        $settings->feeder_base_url = 'http://localhost:3003/ws/sandbox2.php';
        $settings->feeder_username = 'feeder_admin';
        $settings->feeder_password = $feederPassword;
        $settings->save();

        foreach ([
            'midtrans_client_key' => $clientKey,
            'midtrans_server_key' => $serverKey,
            'feeder_password' => $feederPassword,
        ] as $name => $plainValue) {
            $rawPayload = DB::table('settings')
                ->where('group', 'integration')
                ->where('name', $name)
                ->value('payload');

            $this->assertNotNull($rawPayload);
            $this->assertStringNotContainsString($plainValue, (string) $rawPayload);
        }

        $reloaded = app(IntegrationSettings::class)->refresh();

        $this->assertSame($clientKey, $reloaded->midtrans_client_key);
        $this->assertSame($serverKey, $reloaded->midtrans_server_key);
        $this->assertSame($feederPassword, $reloaded->feeder_password);
        $this->assertTrue($reloaded->feeder_sandbox_mode);

        $auditLog = Activity::query()
            ->inLog('settings')
            ->latest('id')
            ->first();

        $this->assertNotNull($auditLog);
        $loggedValues = $auditLog->getProperty('values');
        $this->assertSame('[REDACTED]', $loggedValues['midtrans_server_key']);
        $this->assertSame('[REDACTED]', $loggedValues['feeder_password']);
    }

    public function test_admin_settings_pages_render_and_persist_updates(): void
    {
        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $universityName = SystemSetting::query()->where('key', 'university_name')->firstOrFail();

        Livewire::test(ManageSystemSettings::class)
            ->assertOk()
            ->set('activeTab', SystemSetting::GROUP_UNIVERSITY)
            ->callTableAction('edit', $universityName, data: [
                'value' => 'Universitas Nusantara Digital',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Universitas Nusantara Digital', app(SystemSettingService::class)->get('university_name'));
        $this->assertSame('Universitas Nusantara Digital', app(CampusSettings::class)->refresh()->institution_name);

        $midtransServerKey = SystemSetting::query()->where('key', 'midtrans_server_key')->firstOrFail();

        Livewire::test(ManageSystemSettings::class)
            ->assertOk()
            ->set('activeTab', SystemSetting::GROUP_PLUGIN)
            ->callTableAction('edit', $midtransServerKey, data: [
                'value' => 'SB-Mid-server-LivewireSecret',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('SB-Mid-server-LivewireSecret', app(SystemSettingService::class)->get('midtrans_server_key'));
        $this->assertSame('SB-Mid-server-LivewireSecret', app(IntegrationSettings::class)->refresh()->midtrans_server_key);

        Filament::setCurrentPanel(Filament::getPanel('finance'));

        Livewire::test(ManageFinanceSettings::class)
            ->assertOk()
            ->fillForm([
                'pass_on_fee' => true,
                'admin_fee_type' => 'fixed',
                'admin_fee_value' => 5000,
                'enable_manual_transfer' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $finance = app(FinanceSettings::class)->refresh();
        $this->assertTrue($finance->pass_on_fee);
        $this->assertSame(5000.0, $finance->admin_fee_value);
    }
}
