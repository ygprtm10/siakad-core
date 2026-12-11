<?php

namespace App\Providers\Filament;

use App\Filament\Admission\Pages\ApplicantJourneyPage;
use App\Filament\Admission\Pages\Auth\RegisterApplicant;
use App\Http\Middleware\AuthenticateToGate;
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

class AdmissionPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admission')
            ->path('admission')
            ->registration(RegisterApplicant::class)
            ->brandName(fn (): string => __('gate.panels.admission'))
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.switch-module-action'),
            )
            ->navigation(false)
            ->discoverPages(in: app_path('Filament/Admission/Pages'), for: 'App\Filament\Admission\Pages')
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
                AuthenticateToGate::class,
            ]);
    }
}
