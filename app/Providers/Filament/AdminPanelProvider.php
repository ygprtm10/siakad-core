<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\AdminDashboard;
use App\Filament\Admin\Pages\UserReportPage;
use App\Filament\Admin\Widgets\RecentLoginActivityWidget;
use App\Filament\Admin\Widgets\SystemSummaryStatsWidget;
use App\Filament\Pages\Settings\ManageCampusSettings;
use App\Filament\Pages\Settings\ManageFinanceSettings;
use App\Filament\Pages\Settings\ManageIntegrationSettings;
use App\Filament\Resources\Gate\Users\UserResource;
use App\Http\Middleware\AuthenticateToGate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Facades\Filament;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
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
 * Slim Application Administration (/admin) Filament panel strictly scoped to system governance:
 * Login Statistics Dashboard, Users, Roles/Permissions, Unit Scopes, Activity Logs, Settings, and Master References.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->topNavigation()
            ->brandName(fn (): string => __('gate.panels.admin'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.switch-module-action'),
            )
            ->navigationGroups([
                NavigationGroup::make(static fn (): string => __('gate.admin_nav.groups.users')),
                NavigationGroup::make(static fn (): string => __('gate.admin_nav.groups.logs')),
                NavigationGroup::make(static fn (): string => __('gate.admin_nav.groups.settings')),
                NavigationGroup::make(static fn (): string => __('gate.admin_nav.groups.reports')),
            ])
            ->navigationItems([
                NavigationItem::make('access_rights')
                    ->label(static fn (): string => __('gate.admin_nav.items.access_rights'))
                    ->group(static fn (): string => __('gate.admin_nav.groups.users'))
                    ->sort(4)
                    ->url(static fn (): string => RoleResource::getUrl(panel: 'admin'))
                    ->visible(static fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin' && RoleResource::canViewAny()),
                NavigationItem::make('login_as')
                    ->label(static fn (): string => __('gate.admin_nav.login_as'))
                    ->icon(null)
                    ->sort(6)
                    ->url(static fn (): string => UserResource::getUrl(panel: 'admin'))
                    ->visible(static fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin' && UserResource::canViewAny()),
            ])
            ->discoverResources(in: app_path('Filament/Resources/Gate'), for: 'App\Filament\Resources\Gate')
            ->discoverResources(in: app_path('Filament/Resources/Reference'), for: 'App\Filament\Resources\Reference')
            ->pages([
                AdminDashboard::class,
                UserReportPage::class,
                ManageCampusSettings::class,
                ManageFinanceSettings::class,
                ManageIntegrationSettings::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->widgets([
                AccountWidget::class,
                SystemSummaryStatsWidget::class,
                RecentLoginActivityWidget::class,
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
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup(static fn (): string => __('gate.admin_nav.groups.users'))
                    ->navigationLabel(static fn (): string => __('gate.admin_nav.items.role'))
                    ->navigationSort(3)
                    ->navigationIcon(null)
                    ->activeNavigationIcon(null),
            ])
            ->authMiddleware([
                AuthenticateToGate::class,
            ]);
    }
}
