<?php

namespace App\Providers\Filament;

use App\Filament\Actions\SwitchModuleAction;
use App\Filament\Finance\Resources\Discounts\DiscountResource;
use App\Http\Controllers\Finance\DownloadDiscountTemplate;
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
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Dedicated SIM Keuangan (/finance) Filament panel for Finance Administrators and Super Admins.
 */
class FinancePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('finance')
            ->path('finance')
            ->topNavigation()
            ->brandName(fn (): string => __('gate.panels.finance'))
            ->colors([
                'primary' => Color::Emerald,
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
                NavigationGroup::make(static fn (): string => __('gate.navigation.finance')),
                NavigationGroup::make(static fn (): string => __('finance.navigation.reference')),
                NavigationGroup::make(static fn (): string => __('finance.navigation.settings')),
            ])
            ->discoverClusters(in: app_path('Filament/Finance/Clusters'), for: 'App\Filament\Finance\Clusters')
            ->discoverResources(in: app_path('Filament/Resources/Finance'), for: 'App\Filament\Resources\Finance')
            ->resources([DiscountResource::class])
            ->authenticatedRoutes(static function (): void {
                Route::get('discounts/import-template', DownloadDiscountTemplate::class)
                    ->name('discounts.import-template');
            })
            ->discoverPages(in: app_path('Filament/Finance/Pages'), for: 'App\Filament\Finance\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Finance/Widgets'), for: 'App\Filament\Finance\Widgets')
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
