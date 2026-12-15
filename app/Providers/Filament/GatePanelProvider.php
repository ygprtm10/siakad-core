<?php

namespace App\Providers\Filament;

use App\Filament\Gate\Pages\Auth\GateLogin;
use App\Filament\Gate\Pages\GateDashboard;
use App\Http\Middleware\AuthenticateToGate;
use App\Services\Gate\AdminImpersonationService;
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
 * Native Filament 5 Gate panel hosting centralized Single Sign-On login (/gate/login)
 * and the full-width role-filtered Module Launcher (/gate).
 */
class GatePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('gate')
            ->path('gate')
            ->login(GateLogin::class)
            ->brandName(fn (): string => __('gate.panels.gate'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->navigation(false)
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.admin-impersonation-return-action', [
                    'isImpersonating' => app(AdminImpersonationService::class)->isImpersonating(),
                    'leaveUrl' => route('admin.impersonation.leave'),
                ]),
            )
            ->discoverResources(in: app_path('Filament/Gate/Resources'), for: 'App\Filament\Gate\Resources')
            ->discoverPages(in: app_path('Filament/Gate/Pages'), for: 'App\Filament\Gate\Pages')
            ->pages([
                GateDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Gate/Widgets'), for: 'App\Filament\Gate\Widgets')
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
                AuthenticateToGate::class,
            ]);
    }
}
