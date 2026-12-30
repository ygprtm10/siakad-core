<?php

namespace App\Http\Controllers\Academic;

use App\Filament\Academic\Pages\Monitoring\AcademicCycleMonitoringPage;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\AcademicCycleMonitoringService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated print controller for SIM Akademik Monitoring > Siklus Akademik:
 * - GET /academic/monitoring-siklusakademik/cetak-ringkasan (A4 portrait executive summary)
 * - GET /academic/monitoring-siklusakademikcetak (A4 landscape full report Sections 1..6 + Appendices A & B)
 */
class AcademicCycleMonitoringController extends Controller
{
    public function __construct(
        private readonly AcademicCycleMonitoringService $monitoringService,
    ) {}

    /**
     * Render clean 1-page A4 portrait Ringkasan Agenda executive brief.
     */
    public function printSummary(Request $request): Response
    {
        $this->authorizeAcademic($request);
        [$periodId, $unitKey, $educationLevelId] = $this->resolveRequestScope($request);

        $report = $this->monitoringService->buildPrintableReportData(
            $periodId,
            $unitKey,
            $educationLevelId,
        );

        return response()->view('academic.monitoring.print_summary', [
            'report' => $report,
        ]);
    }

    /**
     * Render formal A4 landscape Laporan Siklus Akademik with live Alpine Appendix A & B toggle.
     */
    public function printReport(Request $request): Response
    {
        $this->authorizeAcademic($request);
        [$periodId, $unitKey, $educationLevelId] = $this->resolveRequestScope($request);

        $report = $this->monitoringService->buildPrintableReportData(
            $periodId,
            $unitKey,
            $educationLevelId,
        );

        return response()->view('academic.monitoring.print_report', [
            'report' => $report,
        ]);
    }

    /**
     * Resolve and validate period_id, unit_key, and education_level_id query parameters.
     *
     * @return array{0: int, 1: string, 2: ?int}
     */
    private function resolveRequestScope(Request $request): array
    {
        $periodOptions = $this->monitoringService->getAcademicPeriodOptions();
        $unitOptions = $this->monitoringService->getUnitFilterOptions();
        $levelOptions = $this->monitoringService->getEducationLevelOptions();

        $queryPeriod = $request->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : ($this->monitoringService->resolveDefaultAcademicPeriodId() ?? 0);

        $queryUnit = $request->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $this->monitoringService->resolveDefaultUnitKey();

        $queryLevel = $request->query('education_level_id');
        $educationLevelId = is_numeric($queryLevel) && array_key_exists((int) $queryLevel, $levelOptions)
            ? (int) $queryLevel
            : null;

        return [$periodId, $unitKey, $educationLevelId];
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
            || ! AcademicCycleMonitoringPage::canAccess()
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
