<?php

namespace App\Providers\Filament;

use App\Filament\BridgeFeeder\Pages\BridgefeederDashboardPage;
use App\Filament\BridgeFeeder\Pages\FeederDataPage;
use App\Filament\BridgeFeeder\Pages\Reporting\ActivityExaminerReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\ActivityGradeReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\ActivityMemberReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\ActivitySupervisorReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\BiodataReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\ClassParticipantReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\CourseClassReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\CourseReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\CurriculumReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\EducationHistoryReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\GradeScaleReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\GraduationDropOutReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\LearningPlanReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\LecturePeriodReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\StudentAchievementReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\StudentActivityReportingPage;
use App\Filament\BridgeFeeder\Pages\Reporting\StudentNonAcademicActivityReportingPage;
use App\Filament\BridgeFeeder\Pages\Settings\ConnectionSettingPage;
use App\Filament\BridgeFeeder\Pages\Settings\InitialDataSetupPage;
use App\Http\Middleware\AuthenticateToGate;
use App\Services\Gate\AdminImpersonationService;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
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
 * Dedicated SIM BridgeFeeder (/bridgefeeder) Filament 5 panel adopting SEVIMA ProFeeder
 * top-navigation layout and 4-box PDDikti reporting workflow.
 */
class BridgeFeederPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('bridgefeeder')
            ->path('bridgefeeder')
            ->topNavigation()
            ->font('Inter')
            ->brandName(static fn (): string => __('gate.panels.bridgefeeder'))
            ->brandLogo(static fn (): View => view('filament.bridgefeeder.components.brand-logo'))
            ->brandLogoHeight('2.5rem')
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
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                static fn (): View => view('filament.components.switch-module-action'),
            )
            ->navigationGroups([
                NavigationGroup::make(static fn (): string => __('bridgefeeder.navigation.groups.reporting')),
                NavigationGroup::make(static fn (): string => __('bridgefeeder.navigation.groups.feeder_data')),
                NavigationGroup::make(static fn (): string => __('bridgefeeder.navigation.groups.settings')),
            ])
            ->discoverResources(
                in: app_path('Filament/BridgeFeeder/Resources'),
                for: 'App\Filament\BridgeFeeder\Resources',
            )
            ->pages([
                BridgefeederDashboardPage::class,
                BiodataReportingPage::class,
                EducationHistoryReportingPage::class,
                StudentAchievementReportingPage::class,
                LecturePeriodReportingPage::class,
                CourseReportingPage::class,
                CurriculumReportingPage::class,
                LearningPlanReportingPage::class,
                CourseClassReportingPage::class,
                ClassParticipantReportingPage::class,
                GradeScaleReportingPage::class,
                StudentActivityReportingPage::class,
                GraduationDropOutReportingPage::class,
                StudentNonAcademicActivityReportingPage::class,
                ActivityMemberReportingPage::class,
                ActivitySupervisorReportingPage::class,
                ActivityExaminerReportingPage::class,
                ActivityGradeReportingPage::class,
                FeederDataPage::class,
                InitialDataSetupPage::class,
                ConnectionSettingPage::class,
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
