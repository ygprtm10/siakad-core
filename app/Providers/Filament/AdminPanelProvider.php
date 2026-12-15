<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\AdminDashboard;
use App\Filament\Admin\Pages\AdminLoginAsPage;
use App\Filament\Admin\Pages\LoginLogReportPage;
use App\Filament\Admin\Pages\RoleAccessMatrixPage;
use App\Filament\Admin\Pages\UserReportPage;
use App\Filament\Admin\Resources\LoginLogResource;
use App\Filament\Admin\Resources\RoleResource;
use App\Filament\Admin\Resources\SystemSettingResource;
use App\Filament\Admin\Resources\TransactionLogResource;
use App\Filament\Admin\Widgets\AdminLoginStatsWidget;
use App\Filament\Admin\Widgets\AdminLoginTrendChart;
use App\Filament\Resources\Gate\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Gate\Users\UserResource;
use App\Filament\Resources\Gate\WorkUnits\WorkUnitResource;
use App\Http\Middleware\AuthenticateToGate;
use App\Services\Gate\AdminImpersonationService;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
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
 * Slim Application Administration (/admin) Filament panel strictly scoped to SEVIMA system governance:
 * Dashboard, Users/Work Units/Roles/Access Matrix, Activity/Login/Transaction Logs, Application Settings, and Reports.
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
                static fn (): View => view('filament.components.admin-impersonation-return-action', [
                    'isImpersonating' => app(AdminImpersonationService::class)->isImpersonating(),
                    'leaveUrl' => route('admin.impersonation.leave'),
                ]),
            )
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
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                $collectVisibleItems = static function (array $classes): array {
                    /** @var array<int, NavigationItem> $items */
                    $items = [];

                    foreach ($classes as $class) {
                        if ($class::shouldRegisterNavigation() && $class::canAccess()) {
                            array_push($items, ...$class::getNavigationItems());
                        }
                    }

                    return $items;
                };

                return $builder
                    ->items($collectVisibleItems([
                        AdminDashboard::class,
                    ]))
                    ->groups([
                        NavigationGroup::make(__('gate.admin_nav.groups.users'))
                            ->items($collectVisibleItems([
                                WorkUnitResource::class,
                                UserResource::class,
                                RoleResource::class,
                                RoleAccessMatrixPage::class,
                            ])),
                        NavigationGroup::make(__('gate.admin_nav.groups.logs'))
                            ->items($collectVisibleItems([
                                LoginLogResource::class,
                                ActivityLogResource::class,
                                TransactionLogResource::class,
                            ])),
                        NavigationGroup::make(__('gate.admin_nav.groups.settings'))
                            ->items($collectVisibleItems([
                                SystemSettingResource::class,
                            ])),
                        NavigationGroup::make(__('gate.admin_nav.groups.reports'))
                            ->items($collectVisibleItems([
                                UserReportPage::class,
                                LoginLogReportPage::class,
                            ])),
                        NavigationGroup::make()
                            ->items($collectVisibleItems([
                                AdminLoginAsPage::class,
                            ])),
                    ]);
            })
            ->resources([
                RoleResource::class,
                LoginLogResource::class,
                TransactionLogResource::class,
                SystemSettingResource::class,
            ])
            ->discoverResources(in: app_path('Filament/Resources/Gate'), for: 'App\Filament\Resources\Gate')
            ->pages([
                AdminDashboard::class,
                RoleAccessMatrixPage::class,
                UserReportPage::class,
                LoginLogReportPage::class,
                AdminLoginAsPage::class,
            ])
            ->widgets([
                AdminLoginStatsWidget::class,
                AdminLoginTrendChart::class,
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
