<?php

namespace App\Providers\Filament;

use App\Filament\Actions\SwitchModuleAction;
use App\Filament\Pages\Settings\ManageAcademicSettings;
use App\Http\Middleware\AuthenticateToGate;
use App\Services\Gate\AdminImpersonationService;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Unified SIM Akademik (/academic) Filament panel serving Academic Admins, Faculty Admins,
 * Lecturers, and Super Admins with role-based menus and study-program unit scope filtering.
 */
class AcademicPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('academic')
            ->path('academic')
            ->brandName(fn (): string => __('gate.panels.academic'))
            ->colors([
                'primary' => Color::Blue,
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.admin-impersonation-return-action', [
                    'isImpersonating' => app(AdminImpersonationService::class)->isImpersonating(),
                    'leaveUrl' => route('admin.impersonation.leave'),
                ]),
            )
            ->userMenuItems([
                SwitchModuleAction::make(),
            ])
            ->navigationGroups([
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.portal')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.perkuliahan')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.kemahasiswaan')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.kampus_berdampak')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.data_pelengkap')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.laporan')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.setting')),
                NavigationGroup::make(static fn (): string => __('academic.nav_groups.monitoring')),
            ])
            ->discoverResources(in: app_path('Filament/Resources/Academic'), for: 'App\Filament\Resources\Academic')
            ->discoverResources(in: app_path('Filament/Academic/Resources'), for: 'App\Filament\Academic\Resources')
            ->discoverPages(in: app_path('Filament/Academic/Pages'), for: 'App\Filament\Academic\Pages')
            ->pages([
                Dashboard::class,
                ManageAcademicSettings::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Academic/Widgets'), for: 'App\Filament\Academic\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
