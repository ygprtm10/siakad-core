<?php

namespace App\Providers\Filament;

use App\Enums\ApplicantStatus;
use App\Filament\Resources\Admission\Applicants\ApplicantResource;
use App\Filament\Spmb\Pages\LoginAsApplicantPage;
use App\Filament\Spmb\Pages\OneDayServicePage;
use App\Filament\Spmb\Pages\SpmbDashboard;
use App\Filament\Spmb\Widgets\SpmbStatsOverviewWidget;
use App\Http\Middleware\AuthenticateToGate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Dedicated SIM SPMB (/spmb) Filament 5 panel with SEVIMA-style top navigation
 * for Admission Staff and Super Admins via centralized Gate SSO.
 */
class SpmbPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('spmb')
            ->path('spmb')
            ->topNavigation()
            ->brandName(fn (): string => __('gate.panels.spmb'))
            ->brandLogo(static fn (): View => view('filament.spmb.components.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.switch-module-action'),
            )
            ->navigationGroups([
                NavigationGroup::make(static fn (): string => __('spmb.navigation.groups.settings')),
                NavigationGroup::make(static fn (): string => __('spmb.navigation.groups.selection')),
                NavigationGroup::make(static fn (): string => __('spmb.navigation.groups.graduation')),
                NavigationGroup::make(static fn (): string => __('spmb.navigation.groups.reference')),
                NavigationGroup::make(static fn (): string => __('spmb.navigation.groups.reports')),
            ])
            ->navigationItems([
                NavigationItem::make('selection_participants')
                    ->label(static fn (): string => __('spmb.navigation.items.selection_participants'))
                    ->group(static fn (): string => __('spmb.navigation.groups.selection'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->sort(1)
                    ->url(static fn (): string => ApplicantResource::getUrl('index', [
                        'filters' => ['status' => ['value' => ApplicantStatus::Verified->value]],
                    ])),
                NavigationItem::make('selection_ods')
                    ->label(static fn (): string => __('spmb.navigation.items.selection_ods'))
                    ->group(static fn (): string => __('spmb.navigation.groups.selection'))
                    ->icon(Heroicon::OutlinedBolt)
                    ->sort(2)
                    ->url(static fn (): string => OneDayServicePage::getUrl(['stage' => 'selection'])),
                NavigationItem::make('graduation_passed')
                    ->label(static fn (): string => __('spmb.navigation.items.graduation_passed'))
                    ->group(static fn (): string => __('spmb.navigation.groups.graduation'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->sort(1)
                    ->url(static fn (): string => ApplicantResource::getUrl('index', [
                        'filters' => ['status' => ['value' => ApplicantStatus::Passed->value]],
                    ])),
                NavigationItem::make('graduation_reregistration')
                    ->label(static fn (): string => __('spmb.navigation.items.graduation_reregistration'))
                    ->group(static fn (): string => __('spmb.navigation.groups.graduation'))
                    ->icon(Heroicon::OutlinedIdentification)
                    ->sort(2)
                    ->url(static fn (): string => OneDayServicePage::getUrl(['stage' => 'reregistration'])),
                NavigationItem::make('reports_summary')
                    ->label(static fn (): string => __('spmb.navigation.items.reports_summary'))
                    ->group(static fn (): string => __('spmb.navigation.groups.reports'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->sort(1)
                    ->url(static fn (): string => SpmbDashboard::getUrl()),
                NavigationItem::make('reports_leads')
                    ->label(static fn (): string => __('spmb.navigation.items.reports_leads'))
                    ->group(static fn (): string => __('spmb.navigation.groups.reports'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->sort(2)
                    ->url(static fn (): string => OneDayServicePage::getUrl(['stage' => 'interests'])),
            ])
            ->discoverClusters(in: app_path('Filament/Spmb/Clusters'), for: 'App\Filament\Spmb\Clusters')
            ->discoverResources(in: app_path('Filament/Spmb/Resources'), for: 'App\Filament\Spmb\Resources')
            ->discoverResources(in: app_path('Filament/Resources/Admission'), for: 'App\Filament\Resources\Admission')
            ->discoverPages(in: app_path('Filament/Spmb/Pages'), for: 'App\Filament\Spmb\Pages')
            ->pages([
                SpmbDashboard::class,
                OneDayServicePage::class,
                LoginAsApplicantPage::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Spmb/Widgets'), for: 'App\Filament\Spmb\Widgets')
            ->widgets([
                SpmbStatsOverviewWidget::class,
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
