<?php

namespace Tests\Feature\Gate;

use App\Enums\BridgefeederEntityType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Exceptions\FinanceException;
use App\Filament\Admin\Pages\LoginLogReportPage;
use App\Filament\Admin\Resources\LoginLogResource;
use App\Filament\Admin\Resources\LoginLogResource\Pages\ListLoginLogs;
use App\Filament\Admin\Resources\TransactionLogResource;
use App\Filament\Admin\Resources\TransactionLogResource\Pages\ListTransactionLogs;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use App\Models\Gate\AdminLoginLog;
use App\Models\Gate\AdminTransactionLog;
use App\Models\Gate\Role;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\BridgeFeeder\BridgefeederSyncService;
use App\Services\Finance\MidtransSnapService;
use App\Settings\IntegrationSettings;
use Database\Seeders\AdminLogSeeder;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginAndTransactionLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_log_navigation_structure_and_read_only_guards(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertSame('Log', LoginLogResource::getNavigationGroup());
        $this->assertNull(LoginLogResource::getNavigationIcon());
        $this->assertSame(1, LoginLogResource::getNavigationSort());
        $this->assertSame('Log Login', LoginLogResource::getNavigationLabel());
        $this->assertSame('list-log', LoginLogResource::getSlug());

        $this->assertSame('Log', TransactionLogResource::getNavigationGroup());
        $this->assertNull(TransactionLogResource::getNavigationIcon());
        $this->assertSame(3, TransactionLogResource::getNavigationSort());
        $this->assertSame('Log Transaksi', TransactionLogResource::getNavigationLabel());
        $this->assertSame('list-trxlog', TransactionLogResource::getSlug());

        $this->assertSame('Laporan', LoginLogReportPage::getNavigationGroup());
        $this->assertNull(LoginLogReportPage::getNavigationIcon());
        $this->assertSame(2, LoginLogReportPage::getNavigationSort());
        $this->assertSame('Log Login User', LoginLogReportPage::getNavigationLabel());
        $this->assertSame('repp-log', LoginLogReportPage::getSlug());

        $loginLog = AdminLoginLog::query()->firstOrFail();
        $this->assertFalse(LoginLogResource::canCreate());
        $this->assertFalse(LoginLogResource::canEdit($loginLog));
        $this->assertFalse(LoginLogResource::canDelete($loginLog));
        $this->assertFalse(LoginLogResource::canDeleteAny());

        $trxLog = AdminTransactionLog::query()->firstOrFail();
        $this->assertFalse(TransactionLogResource::canCreate());
        $this->assertFalse(TransactionLogResource::canEdit($trxLog));
        $this->assertFalse(TransactionLogResource::canDelete($trxLog));
        $this->assertFalse(TransactionLogResource::canDeleteAny());
    }

    public function test_auth_login_and_logout_events_insert_incrementing_admin_login_logs(): void
    {
        $user = User::factory()->create([
            'username' => 'audit.login.user',
            'name' => 'Audit Login User',
            'is_active' => true,
        ]);
        $user->assignRole(UserRole::Lecturer->value);

        request()->server->set('REMOTE_ADDR', '198.51.100.25');
        request()->headers->set('User-Agent', 'SIAKADTestAgent/1.0');

        Event::dispatch(new Login('web', $user, false));
        Event::dispatch(new Logout('web', $user));
        Event::dispatch(new Login('web', $user, true));

        $logs = AdminLoginLog::query()
            ->where('user_id', $user->id)
            ->orderBy('activity_sequence')
            ->get();

        $this->assertCount(3, $logs);

        $this->assertSame('login', $logs[0]->activity);
        $this->assertSame(1, $logs[0]->activity_sequence);
        $this->assertSame('audit.login.user', $logs[0]->username);
        $this->assertSame('Audit Login User', $logs[0]->user_name);
        $this->assertSame('198.51.100.25', $logs[0]->ip_address);
        $this->assertSame('SIAKADTestAgent/1.0', $logs[0]->user_agent);

        $this->assertSame('logout', $logs[1]->activity);
        $this->assertSame(2, $logs[1]->activity_sequence);

        $this->assertSame('login', $logs[2]->activity);
        $this->assertSame(3, $logs[2]->activity_sequence);
    }

    public function test_login_log_list_page_filters_by_role_and_redirects_to_report_page(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $lecturerRole = Role::query()->where('name', UserRole::Lecturer->value)->firstOrFail();
        $financeRole = Role::query()->where('name', UserRole::FinanceAdmin->value)->firstOrFail();

        $lecturer = User::factory()->create([
            'username' => 'dsn.log.test',
            'name' => 'Dosen Uji Login',
            'is_active' => true,
        ]);
        $lecturer->assignRole($lecturerRole->name);

        $financeUser = User::factory()->create([
            'username' => 'keu.log.test',
            'name' => 'Staf Keuangan Uji',
            'is_active' => true,
        ]);
        $financeUser->assignRole($financeRole->name);

        $lecturerLog = AdminLoginLog::recordForUser($lecturer, 'login', '10.20.30.40');
        $financeLog = AdminLoginLog::recordForUser($financeUser, 'logout', '10.20.30.41');

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/list-log')
            ->assertOk()
            ->assertSee('Aktivitas Login Pengguna')
            ->assertSee('Waktu')
            ->assertSee('Akun')
            ->assertSee('Nama Pengguna')
            ->assertSee('Aktivitas Ke-')
            ->assertSee('Alamat IP')
            ->assertSee('Cetak');

        Livewire::test(ListLoginLogs::class)
            ->assertOk()
            ->filterTable('role', (string) $lecturerRole->id)
            ->assertCanSeeTableRecords([$lecturerLog])
            ->assertCanNotSeeTableRecords([$financeLog])
            ->resetTableFilters()
            ->callAction('printReport')
            ->assertRedirect(LoginLogReportPage::getUrl());
    }

    public function test_login_log_report_page_preview_and_html_pdf_csv_exports_work(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $lecturerRole = Role::query()->where('name', UserRole::Lecturer->value)->firstOrFail();

        $lecturer = User::factory()->create([
            'username' => 'dsn.report.test',
            'name' => 'Dosen Laporan Login',
            'is_active' => true,
        ]);
        $lecturer->assignRole($lecturerRole->name);

        $targetDate = now()->subDays(10)->toDateString();

        AdminLoginLog::recordForUser(
            user: $lecturer,
            activity: 'login',
            ipAddress: '172.16.0.99',
            loggedAt: now()->subDays(10)->setTime(9, 30, 0),
        );

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin/repp-log')
            ->assertOk()
            ->assertSee('Laporan Log Login User')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru')
            ->assertSee('Gunakan KOP')
            ->assertDontSee('<table', false);

        Livewire::test(LoginLogReportPage::class)
            ->assertOk()
            ->fillForm([
                'role_id' => $lecturerRole->id,
                'start_date' => $targetDate,
                'end_date' => $targetDate,
                'format' => 'html',
                'use_letterhead' => true,
            ])
            ->call('showReport')
            ->assertRedirect(route('admin.reports.login-logs.output', [
                'role_id' => $lecturerRole->id,
                'start_date' => $targetDate,
                'end_date' => $targetDate,
                'format' => 'html',
                'use_letterhead' => '1',
            ]));

        // HTML output with and without KOP.
        $this->get(route('admin.reports.login-logs.output', [
            'role_id' => $lecturerRole->id,
            'start_date' => $targetDate,
            'end_date' => $targetDate,
            'format' => 'html',
            'use_letterhead' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN LOG LOGIN USER')
            ->assertSee('Dosen Laporan Login')
            ->assertSee('<div class="letterhead">', false);

        $this->get(route('admin.reports.login-logs.output', [
            'role_id' => $lecturerRole->id,
            'start_date' => $targetDate,
            'end_date' => $targetDate,
            'format' => 'html',
            'use_letterhead' => '0',
        ]))
            ->assertOk()
            ->assertSee('Dosen Laporan Login')
            ->assertDontSee('<div class="letterhead">', false);

        // PDF output streams valid application/pdf content.
        $pdfResponse = $this->get(route('admin.reports.login-logs.output', [
            'role_id' => $lecturerRole->id,
            'format' => 'pdf',
            'use_letterhead' => '1',
        ]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // CSV output returns filtered rows.
        $csvResponse = $this->get(route('admin.reports.login-logs.output', [
            'role_id' => $lecturerRole->id,
            'start_date' => $targetDate,
            'end_date' => $targetDate,
            'format' => 'csv',
        ]));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $this->assertStringContainsString('dsn.report.test', (string) $csvResponse->getContent());
        $this->assertStringNotContainsString('superadmin', (string) $csvResponse->getContent());

        // Non-admin is forbidden.
        $student = User::factory()->create(['is_active' => true]);
        $student->assignRole(UserRole::Student->value);

        $this->actingAs($student)
            ->get(route('admin.reports.login-logs.output', ['format' => 'html']))
            ->assertForbidden();
    }

    public function test_transaction_log_list_filters_csv_download_and_payload_detail_modal(): void
    {
        app()->setLocale('id');

        // Re-running seeder must stay idempotent and provide canonical INTEGRATOR rows.
        $initialCount = AdminTransactionLog::query()->count();
        $this->seed(AdminLogSeeder::class);
        $this->assertSame($initialCount, AdminTransactionLog::query()->count());

        $this->assertDatabaseHas('admin_transaction_logs', [
            'transaction_type' => 'INTEGRATOR',
            'transaction_code' => 'vc_kuliah_mahasiswa',
        ]);
        $this->assertDatabaseHas('admin_transaction_logs', [
            'transaction_type' => 'INTEGRATOR',
            'transaction_code' => 'vr_program_studi',
        ]);

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $specialDate = now()->subDays(5);
        $successLog = AdminTransactionLog::record(
            transactionType: 'INTEGRATOR',
            transactionCode: 'vc_custom_test_ok',
            requestPayload: ['view' => 'vc_custom_test_ok', 'filter' => 'angkatan=2026', 'long_note' => str_repeat('A', 80)],
            responsePayload: ['status' => 'ok', 'rows' => 15, 'detail' => str_repeat('B', 60)],
            isSuccess: true,
            executionTimeSeconds: 0.3456,
            ipAddress: '10.10.10.10',
            executedAt: $specialDate,
        );

        $failedLog = AdminTransactionLog::record(
            transactionType: 'MIDTRANS',
            transactionCode: 'midtrans_failed_case',
            requestPayload: ['order_id' => 'ORD-FAIL-01'],
            responsePayload: ['status' => 'error', 'message' => 'Invalid signature'],
            isSuccess: false,
            executionTimeSeconds: 0.0123,
            ipAddress: '10.10.10.11',
            executedAt: now(),
        );

        $this->get('/admin/list-trxlog')
            ->assertOk()
            ->assertSee('Aktivitas Transaksi')
            ->assertSee('vc_kuliah_mahasiswa')
            ->assertSee('vr_program_studi')
            ->assertSee('Unduh');

        // Filter by Tipe Transaksi, Tgl Transaksi, and Status, then download filtered CSV.
        $downloadTest = Livewire::test(ListTransactionLogs::class)
            ->assertOk()
            ->filterTable('transaction_type', 'INTEGRATOR')
            ->assertCanSeeTableRecords([$successLog])
            ->assertCanNotSeeTableRecords([$failedLog])
            ->filterTable('executed_date', ['date' => $specialDate->toDateString()])
            ->assertCanSeeTableRecords([$successLog])
            ->filterTable('is_success', '1')
            ->assertCanSeeTableRecords([$successLog])
            ->callAction('downloadCsv')
            ->assertFileDownloaded();

        $downloadedCsv = base64_decode((string) data_get($downloadTest->effects, 'download.content'));
        $this->assertStringContainsString('vc_custom_test_ok', $downloadedCsv);
        $this->assertStringContainsString('0.3456', $downloadedCsv);
        $this->assertStringNotContainsString('midtrans_failed_case', $downloadedCsv);

        // Filter Status = Gagal shows only failed records.
        Livewire::test(ListTransactionLogs::class)
            ->filterTable('is_success', '0')
            ->assertCanSeeTableRecords([$failedLog])
            ->assertCanNotSeeTableRecords([$successLog]);

        // ViewAction opens Detail Payload Log Transaksi modal with full Data Masuk & Respon.
        $modalTest = Livewire::test(ListTransactionLogs::class)
            ->mountTableAction('view', $successLog)
            ->assertTableActionDataSet([
                'request_payload' => AdminTransactionLog::formatPayloadForDisplay($successLog->request_payload),
                'response_payload' => AdminTransactionLog::formatPayloadForDisplay($successLog->response_payload),
            ]);

        $modalHtml = $modalTest->getMountedActionModalHtml();
        $this->assertStringContainsString('Detail Payload Log Transaksi', $modalHtml);
        $this->assertStringContainsString('Data Masuk', $modalHtml);
        $this->assertStringContainsString('Respon', $modalHtml);
        $this->assertStringContainsString('Tutup', $modalHtml);
    }

    public function test_bridgefeeder_sync_and_midtrans_webhook_automatically_log_transactions(): void
    {
        // 1. BridgeFeeder pullEntity logs a BRIDGEFEEDER transaction.
        app(BridgefeederSyncService::class)->pullEntity(BridgefeederEntityType::LecturePeriod);

        $this->assertDatabaseHas('admin_transaction_logs', [
            'transaction_type' => 'BRIDGEFEEDER',
            'transaction_code' => 'BridgeFeeder:Unduh:'.BridgefeederEntityType::LecturePeriod->value,
            'is_success' => true,
        ]);

        // 2. Midtrans webhook logs both successful settlement and rejected signature callbacks.
        $settings = app(IntegrationSettings::class);
        $settings->midtrans_server_key = 'SB-Mid-server-TESTKEY123';
        $settings->save();

        $period = AcademicPeriod::query()->firstOrFail();
        $feeType = FeeType::query()->firstOrFail();

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-TRXLOG-001',
            'academic_period_id' => $period->id,
            'fee_type_id' => $feeType->id,
            'gross_amount' => 1500000,
            'discount_amount' => 0,
            'net_amount' => 1500000,
            'admin_fee' => 0,
            'total_payable' => 1500000,
            'status' => InvoiceStatus::Unpaid,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);

        $orderId = 'FIN-TRXLOG-001';
        Payment::query()->create([
            'invoice_id' => $invoice->id,
            'payment_method' => PaymentMethod::MidtransSnap,
            'midtrans_order_id' => $orderId,
            'amount_paid' => 1500000,
            'admin_fee_paid' => 0,
            'status' => PaymentStatus::Pending,
        ]);

        $midtransService = app(MidtransSnapService::class);

        // Valid signed settlement callback -> is_success = true.
        $validSignature = hash('sha512', $orderId.'2001500000.00SB-Mid-server-TESTKEY123');
        $midtransService->handleWebhook([
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '1500000.00',
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'MID-TRX-OK-99',
        ]);

        $this->assertDatabaseHas('admin_transaction_logs', [
            'transaction_type' => 'MIDTRANS',
            'transaction_code' => 'midtrans_notification',
            'is_success' => true,
        ]);

        // Invalid signature callback -> exception thrown AND logged with is_success = false.
        try {
            $midtransService->handleWebhook([
                'order_id' => $orderId,
                'status_code' => '200',
                'gross_amount' => '1500000.00',
                'signature_key' => 'invalid-signature',
                'transaction_status' => 'settlement',
            ]);
            $this->fail('Expected FinanceException for invalid Midtrans signature.');
        } catch (FinanceException) {
            // Expected exception.
        }

        $this->assertDatabaseHas('admin_transaction_logs', [
            'transaction_type' => 'MIDTRANS',
            'transaction_code' => 'midtrans_notification',
            'is_success' => false,
        ]);
    }

    public function test_zero_php_directives_in_all_blade_views(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));

        $this->assertNotEmpty($bladeFiles);

        foreach ($bladeFiles as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/@php\b/i',
                File::get($file->getPathname()),
                sprintf('Found forbidden @php directive in Blade view: %s', $file->getRelativePathname()),
            );
        }
    }
}
