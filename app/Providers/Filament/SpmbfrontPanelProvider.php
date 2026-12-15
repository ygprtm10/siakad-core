<?php

namespace App\Providers\Filament;

use App\Filament\Spmbfront\Pages\ApplicantJourneyPage;
use App\Filament\Spmbfront\Pages\Auth\SpmbfrontLogin;
use App\Services\Admission\ApplicantImpersonationService;
use App\Services\Gate\AdminImpersonationService;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Dedicated native Filament 5 Applicant Portal (/spmbfront) with isolated ID Pendaftar + PIN login
 * and focused full-width Applicant Journey stepper (no internal Gate access).
 */
class SpmbfrontPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('spmbfront')
            ->path('spmbfront')
            ->login(SpmbfrontLogin::class)
            ->brandName(fn (): string => __('gate.panels.spmbfront'))
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->navigation(false)
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.admin-impersonation-return-action', [
                    'isImpersonating' => app(AdminImpersonationService::class)->isImpersonating(),
                    'leaveUrl' => route('admin.impersonation.leave'),
                ]),
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                static fn (): View|string => app(ApplicantImpersonationService::class)->isImpersonating()
                    ? view('filament.spmbfront.components.impersonation-banner', [
                        'banner' => app(ApplicantImpersonationService::class)->getBannerData(),
                    ])
                    : '',
            )
            ->discoverPages(in: app_path('Filament/Spmbfront/Pages'), for: 'App\Filament\Spmbfront\Pages')
            ->pages([
                ApplicantJourneyPage::class,
            ])
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
