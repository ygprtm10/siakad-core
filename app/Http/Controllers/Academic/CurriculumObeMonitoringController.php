<?php

namespace App\Http\Controllers\Academic;

use App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\CurriculumObeMonitoringService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated print controller for SIM Akademik Monitoring > Kurikulum OBE:
 * - GET /academic/monitoring-kurikulum/cetak-ringkasan (A4 portrait executive summary)
 * - GET /academic/monitoring-kurikulumcetak?curriculum={id} (A4 landscape 15-section per-curriculum report + Appendices A-E)
 * - GET /academic/monitoring-kurikulumcetak (without ?curriculum: A4 landscape institutional/filtered overview report + Appendices A & B)
 */
class CurriculumObeMonitoringController extends Controller
{
    public function __construct(
        private readonly CurriculumObeMonitoringService $monitoringService,
    ) {}

    /**
     * Render clean A4 portrait Ringkasan Kurikulum OBE executive brief.
     */
    public function printSummary(Request $request): Response
    {
        $this->authorizeAcademic($request);
        $filters = $this->resolveSummaryFilters($request);

        $summary = $this->monitoringService->buildSummaryModalData($filters);

        return response()->view('academic.monitoring.curriculum_obe_print_summary', [
            'summary' => $summary,
        ]);
    }

    /**
     * Dual-mode A4 landscape report dispatcher:
     * - With ?curriculum={id}: existing 15-section per-curriculum report + Appendices A..E.
     * - Without ?curriculum: institutional/filtered overview report (Sections 1..4 + Appendices A & B).
     */
    public function printReport(Request $request): Response
    {
        $user = $this->authorizeAcademic($request);

        if ($request->filled('curriculum')) {
            $curriculumId = is_numeric($request->query('curriculum'))
                ? (int) $request->query('curriculum')
                : 0;

            if ($curriculumId <= 0) {
                abort(404);
            }

            $report = $this->monitoringService->buildPrintableReportData(
                curriculumId: $curriculumId,
                userId: (int) $user->getKey(),
                userName: (string) $user->name,
            );

            if (! (bool) ($report['found'] ?? false)) {
                abort(404);
            }

            return response()->view('academic.monitoring.curriculum_obe_print_report', [
                'report' => $report,
            ]);
        }

        $filters = $this->resolveSummaryFilters($request);
        $report = $this->monitoringService->buildPrintableOverviewReportData(
            filters: $filters,
            userId: (int) $user->getKey(),
            userName: (string) $user->name,
        );

        return response()->view('academic.monitoring.curriculum_obe_print_overview_report', [
            'report' => $report,
        ]);
    }

    /**
     * Resolve and validate unit_key, curriculum_year, education_level_id, and status query filters.
     *
     * @return array<string, mixed>
     */
    private function resolveSummaryFilters(Request $request): array
    {
        $unitOptions = $this->monitoringService->getUnitFilterOptions();
        $yearOptions = $this->monitoringService->getCurriculumYearOptions();
        $levelOptions = $this->monitoringService->getEducationLevelOptions();
        $statusOptions = $this->monitoringService->getStatusFilterOptions();

        $queryUnit = $request->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $this->monitoringService->resolveDefaultUnitKey();

        $queryYear = $request->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : null;

        $queryLevel = $request->query('education_level_id');
        $educationLevelId = is_numeric($queryLevel) && array_key_exists((int) $queryLevel, $levelOptions)
            ? (int) $queryLevel
            : null;

        $queryStatus = $request->query('status');
        $status = is_string($queryStatus) && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        return [
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'education_level_id' => $educationLevelId,
            'status' => $status,
        ];
    }

    /**
     * Authorize /academic panel access and apply active session/user locale.
     */
    private function authorizeAcademic(Request $request): User
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || ! CurriculumObeMonitoringPage::canAccess()
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $user;
    }
}
