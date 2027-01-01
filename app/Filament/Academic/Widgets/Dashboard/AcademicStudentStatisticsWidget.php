<?php

namespace App\Filament\Academic\Widgets\Dashboard;

use App\Services\Academic\AcademicDashboardService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Full-width tabbed "Statistik Mahasiswa" container mounting native Filament 5
 * ChartWidget + TableWidget pairs per tab with reactive filter keys.
 */
class AcademicStudentStatisticsWidget extends Widget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.academic.widgets.dashboard.student-statistics-widget';

    public string $activeTab = AcademicDashboardService::TAB_AKM_COHORT;

    /**
     * Switch active Statistik Mahasiswa tab safely against an explicit allowlist.
     */
    public function setActiveTab(string $tab): void
    {
        $allowed = [
            AcademicDashboardService::TAB_AKM_COHORT,
            AcademicDashboardService::TAB_AKM_UNIT,
            AcademicDashboardService::TAB_NEW_STUDENTS,
            AcademicDashboardService::TAB_QUESTIONNAIRE,
            AcademicDashboardService::TAB_GRADUATES,
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    /**
     * Pre-compute normalized filters, active tab keys, and tab definitions (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $service = app(AcademicDashboardService::class);
        $normalizedFilters = $service->normalizeFilters($this->pageFilters ?? []);
        $periodLabel = $service->resolvePeriodLabel($normalizedFilters['academic_period_id']);
        $filterSignature = md5((string) json_encode($normalizedFilters));

        $tabs = [
            [
                'key' => AcademicDashboardService::TAB_AKM_COHORT,
                'label' => __('academic_dashboard.statistics.tabs.akm_angkatan'),
                'icon' => 'heroicon-o-chart-bar',
                'active' => $this->activeTab === AcademicDashboardService::TAB_AKM_COHORT,
            ],
            [
                'key' => AcademicDashboardService::TAB_AKM_UNIT,
                'label' => __('academic_dashboard.statistics.tabs.akm_unit'),
                'icon' => 'heroicon-o-building-office-2',
                'active' => $this->activeTab === AcademicDashboardService::TAB_AKM_UNIT,
            ],
            [
                'key' => AcademicDashboardService::TAB_NEW_STUDENTS,
                'label' => __('academic_dashboard.statistics.tabs.mahasiswa_baru'),
                'icon' => 'heroicon-o-user-plus',
                'active' => $this->activeTab === AcademicDashboardService::TAB_NEW_STUDENTS,
            ],
            [
                'key' => AcademicDashboardService::TAB_QUESTIONNAIRE,
                'label' => __('academic_dashboard.statistics.tabs.kuesioner'),
                'icon' => 'heroicon-o-clipboard-document-list',
                'active' => $this->activeTab === AcademicDashboardService::TAB_QUESTIONNAIRE,
            ],
            [
                'key' => AcademicDashboardService::TAB_GRADUATES,
                'label' => __('academic_dashboard.statistics.tabs.lulusan'),
                'icon' => 'heroicon-o-academic-cap',
                'active' => $this->activeTab === AcademicDashboardService::TAB_GRADUATES,
            ],
        ];

        $labelCount = match ($this->activeTab) {
            AcademicDashboardService::TAB_AKM_COHORT => count($service->getAkmByCohortData($normalizedFilters)['chart_labels']),
            AcademicDashboardService::TAB_AKM_UNIT => count($service->getAkmByUnitData($normalizedFilters)['chart_labels']),
            AcademicDashboardService::TAB_NEW_STUDENTS => count($service->getNewStudentsData($normalizedFilters)['chart_labels']),
            AcademicDashboardService::TAB_GRADUATES => count($service->getGraduatesData($normalizedFilters)['chart_labels']),
            default => 0,
        };
        $chartHeightPx = $service->resolveChartHeightPx($labelCount);

        return [
            'heading' => __('academic_dashboard.statistics.heading', ['period' => $periodLabel]),
            'tabs' => $tabs,
            'activeTab' => $this->activeTab,
            'normalizedFilters' => $normalizedFilters,
            'chartHeightPx' => $chartHeightPx,
            'chartKey' => sprintf('dashboard-chart-%s-%s', $this->activeTab, $filterSignature),
            'tableKey' => sprintf('dashboard-table-%s-%s', $this->activeTab, $filterSignature),
            'tabAkmCohort' => AcademicDashboardService::TAB_AKM_COHORT,
            'tabAkmUnit' => AcademicDashboardService::TAB_AKM_UNIT,
            'tabNewStudents' => AcademicDashboardService::TAB_NEW_STUDENTS,
            'tabQuestionnaire' => AcademicDashboardService::TAB_QUESTIONNAIRE,
            'tabGraduates' => AcademicDashboardService::TAB_GRADUATES,
            'akmCohortChartClass' => AkmByCohortChartWidget::class,
            'akmCohortTableClass' => AkmByCohortTableWidget::class,
            'akmUnitChartClass' => AkmByUnitChartWidget::class,
            'akmUnitTableClass' => AkmByUnitTableWidget::class,
            'newStudentsChartClass' => NewStudentsChartWidget::class,
            'newStudentsTableClass' => NewStudentsTableWidget::class,
            'questionnaireTableClass' => QuestionnaireRecapTableWidget::class,
            'graduatesChartClass' => GraduatesChartWidget::class,
            'graduatesTableClass' => GraduatesTableWidget::class,
        ];
    }
}
