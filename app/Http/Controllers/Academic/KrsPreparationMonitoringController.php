<?php

namespace App\Http\Controllers\Academic;

use App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\KrsPreparationMonitoringService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated print controller for SIM Akademik (/academic) Monitoring > Persiapan KRS:
 * - GET /academic/monitoring-krs/cetak-ringkasan (A4 portrait executive brief)
 * - GET /academic/monitoring-krscetak (A4 landscape report: Sections 1-4, Appendices A1-A5 & B)
 */
class KrsPreparationMonitoringController extends Controller
{
    public function __construct(
        private readonly KrsPreparationMonitoringService $monitoringService,
    ) {}

    /**
     * Render clean A4 portrait Ringkasan Persiapan KRS executive brief.
     */
    public function printSummary(Request $request): Response
    {
        $this->authorizeAcademic($request);
        [$periodId, $educationLevelId, $conclusion] = $this->resolveFilters($request);

        $summary = $this->monitoringService->buildSummaryModalData(
            academicPeriodId: $periodId,
            educationLevelId: $educationLevelId,
            conclusionFilter: $conclusion,
        );

        return response()->view('academic.monitoring.krs_preparation_print_summary', [
            'summary' => $summary,
        ]);
    }

    /**
     * Render formal A4 landscape Laporan Kesiapan Persiapan KRS (Sections 1-4 + Appendices A1-A5 & B).
     */
    public function printReport(Request $request): Response
    {
        $user = $this->authorizeAcademic($request);
        [$periodId, $educationLevelId, $conclusion] = $this->resolveFilters($request);

        $report = $this->monitoringService->buildPrintableReportData(
            academicPeriodId: $periodId,
            educationLevelId: $educationLevelId,
            conclusionFilter: $conclusion,
            userId: (int) $user->getKey(),
            userName: (string) $user->name,
        );

        return response()->view('academic.monitoring.krs_preparation_print_report', [
            'report' => $report,
        ]);
    }

    /**
     * Resolve and validate period_id/academic_period_id, education_level_id, and conclusion query filters.
     *
     * @return array{0: int, 1: ?int, 2: ?string}
     */
    private function resolveFilters(Request $request): array
    {
        $periodOptions = $this->monitoringService->getAcademicPeriodOptions();
        $levelOptions = $this->monitoringService->getEducationLevelOptions();
        $conclusionOptions = $this->monitoringService->getConclusionFilterOptions();

        $queryPeriod = $request->query('period_id') ?? $request->query('academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : (int) ($this->monitoringService->resolveDefaultAcademicPeriodId() ?? 0);

        $queryLevel = $request->query('education_level_id');
        $educationLevelId = is_numeric($queryLevel) && array_key_exists((int) $queryLevel, $levelOptions)
            ? (int) $queryLevel
            : null;

        $queryConclusion = $request->query('conclusion');
        $conclusion = is_string($queryConclusion) && array_key_exists($queryConclusion, $conclusionOptions)
            ? $queryConclusion
            : null;

        return [$periodId, $educationLevelId, $conclusion];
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
            || ! KrsPreparationMonitoringPage::canAccess()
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
