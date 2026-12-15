<?php

namespace Tests\Feature\Gate;

use App\Enums\UserRole;
use App\Filament\Admin\Pages\AdminLoginAsPage;
use App\Filament\Admin\Widgets\AdminLoginStatsWidget;
use App\Filament\Admin\Widgets\AdminLoginTrendChart;
use App\Models\Gate\AdminLoginLog;
use App\Models\User;
use App\Services\Gate\AdminImpersonationService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class AdminNativeUiPolishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_dashboard_renders_native_login_stats_widget_with_accurate_student_and_lecturer_counts(): void
    {
        app()->setLocale('id');

        AdminLoginLog::query()->delete();

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();

        $studentToday = User::factory()->create(['username' => 'mhs.today', 'is_active' => true]);
        $studentToday->assignRole(UserRole::Student->value);

        $studentLastWeek = User::factory()->create(['username' => 'mhs.week', 'is_active' => true]);
        $studentLastWeek->assignRole(UserRole::Student->value);

        $studentExpiredWindow = User::factory()->create(['username' => 'mhs.old', 'is_active' => true]);
        $studentExpiredWindow->assignRole(UserRole::Student->value);

        $lecturerToday = User::factory()->create(['username' => 'dsn.today', 'is_active' => true]);
        $lecturerToday->assignRole(UserRole::Lecturer->value);

        $lecturerLastMonth = User::factory()->create(['username' => 'dsn.month', 'is_active' => true]);
        $lecturerLastMonth->assignRole(UserRole::Lecturer->value);

        // Two logins today for the same student must count as 1 unique student today.
        AdminLoginLog::recordForUser($studentToday, 'login', '10.0.0.1', loggedAt: now()->subMinutes(30));
        AdminLoginLog::recordForUser($studentToday, 'login', '10.0.0.1', loggedAt: now()->subMinutes(5));
        AdminLoginLog::recordForUser($studentToday, 'logout', '10.0.0.1', loggedAt: now()->subMinute());

        // Second student logged in 10 days ago (counted in 30-day window, not today).
        AdminLoginLog::recordForUser($studentLastWeek, 'login', '10.0.0.2', loggedAt: now()->subDays(10));

        // Third student logged in 45 days ago (outside 30-day window).
        AdminLoginLog::recordForUser($studentExpiredWindow, 'login', '10.0.0.3', loggedAt: now()->subDays(45));

        // Lecturer logged in today, second lecturer logged in 12 days ago.
        AdminLoginLog::recordForUser($lecturerToday, 'login', '10.0.0.4', loggedAt: now()->subMinutes(15));
        AdminLoginLog::recordForUser($lecturerLastMonth, 'login', '10.0.0.5', loggedAt: now()->subDays(12));

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Mahasiswa Login hari ini')
            ->assertSee('Mahasiswa Login 30 hari terakhir')
            ->assertSee('Dosen Login hari ini')
            ->assertSee('Dosen Login 30 hari terakhir')
            ->assertSee('Statistik Login Pengguna 30 Hari Terakhir');

        $widgetTest = Livewire::test(AdminLoginStatsWidget::class)
            ->assertOk()
            ->assertSee('Mahasiswa Login hari ini')
            ->assertSee('Mahasiswa Login 30 hari terakhir')
            ->assertSee('Dosen Login hari ini')
            ->assertSee('Dosen Login 30 hari terakhir');

        $statsMethod = new \ReflectionMethod(AdminLoginStatsWidget::class, 'getStats');
        $stats = $statsMethod->invoke($widgetTest->instance());

        $this->assertCount(4, $stats);
        $this->assertSame('1', $stats[0]->getValue());
        $this->assertSame('2', $stats[1]->getValue());
        $this->assertSame('1', $stats[2]->getValue());
        $this->assertSame('2', $stats[3]->getValue());
    }

    public function test_admin_login_trend_chart_aggregates_30_days_across_all_six_role_series(): void
    {
        app()->setLocale('id');

        AdminLoginLog::query()->delete();

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();

        $student = User::factory()->create(['is_active' => true]);
        $student->assignRole(UserRole::Student->value);

        $lecturer = User::factory()->create(['is_active' => true]);
        $lecturer->assignRole(UserRole::Lecturer->value);

        $academicAdmin = User::factory()->create(['is_active' => true]);
        $academicAdmin->assignRole(UserRole::AcademicAdmin->value);

        $financeAdmin = User::factory()->create(['is_active' => true]);
        $financeAdmin->assignRole(UserRole::FinanceAdmin->value);

        $admissionAdmin = User::factory()->create(['is_active' => true]);
        $admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);

        AdminLoginLog::recordForUser($student, 'login', loggedAt: now()->subMinutes(20));
        AdminLoginLog::recordForUser($student, 'login', loggedAt: now()->subMinutes(10));
        AdminLoginLog::recordForUser($lecturer, 'login', loggedAt: now()->subDays(2));
        AdminLoginLog::recordForUser($superAdmin, 'login', loggedAt: now()->subDays(1));
        AdminLoginLog::recordForUser($academicAdmin, 'login', loggedAt: now()->subDays(3));
        AdminLoginLog::recordForUser($financeAdmin, 'login', loggedAt: now()->subDays(4));
        AdminLoginLog::recordForUser($admissionAdmin, 'login', loggedAt: now()->subDays(5));
        // Logout events must not be counted in login series.
        AdminLoginLog::recordForUser($student, 'logout', loggedAt: now()->subMinute());

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $chartTest = Livewire::test(AdminLoginTrendChart::class)
            ->assertOk()
            ->assertSee('Statistik Login Pengguna 30 Hari Terakhir')
            ->assertSee('History Login 1 Bulan Terakhir');

        $typeMethod = new \ReflectionMethod(AdminLoginTrendChart::class, 'getType');
        $this->assertSame('line', $typeMethod->invoke($chartTest->instance()));

        $dataMethod = new \ReflectionMethod(AdminLoginTrendChart::class, 'getData');
        /** @var array{labels: list<string>, datasets: list<array{label: string, data: list<int>}>} $chartData */
        $chartData = $dataMethod->invoke($chartTest->instance());

        $this->assertCount(30, $chartData['labels']);
        $this->assertCount(6, $chartData['datasets']);

        $seriesTotals = [];

        foreach ($chartData['datasets'] as $dataset) {
            $this->assertCount(30, $dataset['data']);
            $seriesTotals[$dataset['label']] = array_sum($dataset['data']);
        }

        $this->assertSame([
            'Mahasiswa' => 2,
            'Dosen' => 1,
            'Admin PT' => 1,
            'Admin Akademik' => 1,
            'Admin Keuangan' => 1,
            'Role Lain' => 1,
        ], $seriesTotals);
    }

    public function test_admin_login_as_page_lists_only_active_users_with_roles_impersonates_and_returns_safely(): void
    {
        app()->setLocale('id');

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();

        $activeLecturer = User::factory()->create([
            'username' => 'dsn.aktif.01',
            'name' => 'Dr. Siti Aktif',
            'is_active' => true,
        ]);
        $activeLecturer->assignRole(UserRole::Lecturer->value);

        $inactiveUser = User::factory()->create([
            'username' => 'user.nonaktif.01',
            'name' => 'Pengguna Nonaktif',
            'is_active' => false,
        ]);
        $inactiveUser->assignRole(UserRole::Lecturer->value);

        $rolelessUser = User::factory()->create([
            'username' => 'user.tanparole.01',
            'name' => 'Pengguna Tanpa Role',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertSame(99, AdminLoginAsPage::getNavigationSort());
        $this->assertNull(AdminLoginAsPage::getNavigationGroup());
        $this->assertNull(AdminLoginAsPage::getNavigationIcon());
        $this->assertSame('set-loginas', AdminLoginAsPage::getSlug());

        $this->get('/admin/set-loginas')
            ->assertOk()
            ->assertSee('Login As')
            ->assertSee('Hanya user')
            ->assertSee('Pengguna')
            ->assertSee('Login')
            ->assertSeeInOrder([
                'Dashboard',
                'Pengguna',
                'Log',
                'Pengaturan',
                'Laporan',
                'Login As',
            ]);

        // Verify eligible user options format "{username} - {name} ({role})" and exclude ineligible accounts.
        $impersonationService = app(AdminImpersonationService::class);
        $options = $impersonationService->searchUsers('', $superAdmin->id, 100);

        $this->assertArrayHasKey($activeLecturer->id, $options);
        $this->assertSame('dsn.aktif.01 - Dr. Siti Aktif (Dosen)', $options[$activeLecturer->id]);
        $this->assertArrayNotHasKey($inactiveUser->id, $options);
        $this->assertArrayNotHasKey($rolelessUser->id, $options);
        $this->assertArrayNotHasKey($superAdmin->id, $options);

        // Execute Login As via Livewire -> stores admin_impersonator_id, switches auth user, redirects to /academic.
        Livewire::test(AdminLoginAsPage::class)
            ->assertOk()
            ->fillForm([
                'target_user_id' => $activeLecturer->id,
            ])
            ->call('loginAs')
            ->assertRedirect(url('/academic'));

        $this->assertSame($superAdmin->id, session(AdminImpersonationService::SESSION_KEY));
        $this->assertSame($activeLecturer->id, Auth::id());

        // Visiting the impersonated user's panel renders the native topbar return button.
        $this->get('/academic')
            ->assertOk()
            ->assertSee('Kembali ke Panel Admin');

        // Leaving impersonation restores Super Admin, clears admin_impersonator_id, and returns to /admin/set-loginas.
        $this->post(route('admin.impersonation.leave'))
            ->assertRedirect(url('/admin/set-loginas'));

        $this->assertNull(session(AdminImpersonationService::SESSION_KEY));
        $this->assertSame($superAdmin->id, Auth::id());
    }

    public function test_admin_pages_contain_zero_php_directives_and_no_raw_html_tables(): void
    {
        $adminPages = [
            resource_path('views/filament/admin/pages/admin-login-as-page.blade.php'),
            resource_path('views/filament/admin/pages/user-report-page.blade.php'),
            resource_path('views/filament/admin/pages/login-log-report-page.blade.php'),
            resource_path('views/filament/admin/pages/role-access-matrix-page.blade.php'),
            resource_path('views/filament/components/admin-impersonation-return-action.blade.php'),
        ];

        foreach ($adminPages as $viewPath) {
            $this->assertFileExists($viewPath);
            $contents = File::get($viewPath);

            $this->assertDoesNotMatchRegularExpression('/@php\b/i', $contents);
            $this->assertDoesNotMatchRegularExpression('/<table\b/i', $contents);
        }

        // Also assert zero @php directives across the entire resources/views directory.
        foreach (File::allFiles(resource_path('views')) as $file) {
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
