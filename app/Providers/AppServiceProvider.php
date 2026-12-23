<?php

namespace App\Providers;

use App\Http\Responses\GateLoginResponse;
use App\Http\Responses\GateLogoutResponse;
use App\Models\Gate\AdminLoginLog;
use App\Models\Gate\AdminTransactionLog;
use App\Models\Gate\Role as GateRole;
use App\Models\Gate\SystemSetting;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\AdminLoginLogPolicy;
use App\Policies\AdminTransactionLogPolicy;
use App\Policies\RolePolicy;
use App\Policies\SystemSettingPolicy;
use App\Services\Admission\PmbStorefrontService;
use App\Services\Gate\WorkUnitSyncService;
use App\Settings\CampusSettings;
use BezhanSalleh\LanguageSwitch\Events\LocaleChanged;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationManager;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\Permission\Models\Role as SpatieRole;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginResponseContract::class, GateLoginResponse::class);
        $this->app->bind(LogoutResponseContract::class, GateLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(AdminLoginLog::class, AdminLoginLogPolicy::class);
        Gate::policy(AdminTransactionLog::class, AdminTransactionLogPolicy::class);
        Gate::policy(GateRole::class, RolePolicy::class);
        Gate::policy(SpatieRole::class, RolePolicy::class);
        Gate::policy(SystemSetting::class, SystemSettingPolicy::class);

        $this->configureLanguageSwitch();
        $this->registerAuditListeners();

        Filament::serving(static function (): void {
            app()->forgetInstance(NavigationManager::class);
        });

        View::composer('layouts.pmb', static function (\Illuminate\View\View $view): void {
            $view->with('pmbBranding', app(PmbStorefrontService::class)->getBrandingData());
        });
    }

    /**
     * Configure bilingual Filament LanguageSwitch (Indonesian primary, English fallback).
     */
    protected function configureLanguageSwitch(): void
    {
        LanguageSwitch::configureUsing(function (LanguageSwitch $switch): void {
            $switch
                ->locales(['id', 'en'])
                ->labels([
                    'id' => 'Bahasa Indonesia',
                    'en' => 'English',
                ])
                ->userPreferredLocale(static fn (): string => Auth::user()?->locale ?: (string) config('app.locale', 'id'));
        });
    }

    /**
     * Register event listeners for locale persistence, login metadata, impersonation, and settings audit logs.
     */
    protected function registerAuditListeners(): void
    {
        Event::listen(LocaleChanged::class, static function (LocaleChanged $event): void {
            $user = Auth::user();

            if ($user instanceof User && in_array($event->locale, ['id', 'en'], true)) {
                $user->disableLogging();
                $user->forceFill(['locale' => $event->locale])->save();
                $user->enableLogging();
            }
        });

        Event::listen(Login::class, static function (Login $event): void {
            if ($event->user instanceof User) {
                $loggedAt = now();
                $ipAddress = request()?->ip();
                $userAgent = request()?->userAgent();

                $event->user->disableLogging();
                $event->user->forceFill([
                    'last_login_at' => $loggedAt,
                    'last_login_ip' => $ipAddress,
                ])->save();
                $event->user->enableLogging();

                AdminLoginLog::recordForUser(
                    user: $event->user,
                    activity: 'login',
                    ipAddress: $ipAddress,
                    userAgent: $userAgent,
                    loggedAt: $loggedAt,
                );
            }
        });

        Event::listen(Logout::class, static function (Logout $event): void {
            if ($event->user instanceof User) {
                AdminLoginLog::recordForUser(
                    user: $event->user,
                    activity: 'logout',
                    ipAddress: request()?->ip(),
                    userAgent: request()?->userAgent(),
                    loggedAt: now(),
                );
            }
        });

        Event::listen(EnterImpersonation::class, static function (EnterImpersonation $event): void {
            activity('gate')
                ->causedBy($event->impersonator)
                ->performedOn($event->impersonated)
                ->event('impersonate_enter')
                ->withProperties([
                    'impersonator_id' => $event->impersonator->getAuthIdentifier(),
                    'impersonated_id' => $event->impersonated->getAuthIdentifier(),
                ])
                ->log('Started user impersonation');
        });

        Event::listen(LeaveImpersonation::class, static function (LeaveImpersonation $event): void {
            $logger = activity('gate')
                ->causedBy($event->impersonator)
                ->event('impersonate_leave')
                ->withProperties([
                    'impersonator_id' => $event->impersonator->getAuthIdentifier(),
                    'impersonated_id' => $event->impersonated?->getAuthIdentifier(),
                ]);

            if ($event->impersonated !== null) {
                $logger->performedOn($event->impersonated);
            }

            $logger->log('Ended user impersonation');
        });

        Event::listen(SettingsSaved::class, static function (SettingsSaved $event): void {
            $settings = $event->settings;
            $encryptedKeys = $settings::encrypted();
            $sanitized = collect($settings->toArray())
                ->map(static fn (mixed $value, string $key): mixed => in_array($key, $encryptedKeys, true) && filled($value)
                    ? '[REDACTED]'
                    : $value)
                ->all();

            $logger = activity('settings')
                ->event('updated')
                ->withProperties([
                    'group' => $settings::group(),
                    'settings_class' => $settings::class,
                    'values' => $sanitized,
                ]);

            if (Auth::hasUser()) {
                $logger->causedBy(Auth::user());
            }

            $logger->log(sprintf('Updated %s settings', $settings::group()));

            if ($settings instanceof CampusSettings) {
                app(WorkUnitSyncService::class)->sync();
            }
        });
    }
}
