<?php

namespace App\Http\Controllers\Academic;

use App\Filament\Academic\Pages\MonitoringPerkuliahanPage;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureMonitoringService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated A4 print controller for SIM Akademik (/academic) Monitoring > Perkuliahan:
 * - GET /academic/monitoring-perkuliahan/cetak-ringkasan (A4 portrait executive brief)
 * - GET /academic/monitoring-perkuliahancetak (A4 landscape report: Sections 1-3 + Appendix A1-A4)
 */
class LectureMonitoringController extends Controller
{
    public function __construct(
        private readonly LectureMonitoringService $monitoringService,
        private readonly LectureClassService $classService,
    ) {}

    /**
     * Render clean A4 portrait Ringkasan Perkuliahan executive brief.
     */
    public function printSummary(Request $request): Response
    {
        $user = $this->authorizeAcademic($request);
        $filters = $this->resolveFilters($request);

        $summary = $this->monitoringService->buildSummaryModalData(
            filters: $filters,
            userName: (string) $user->name,
        );

        return response()->view('academic.monitoring.lecture_monitoring_print_summary', [
            'summary' => $summary,
        ]);
    }

    /**
     * Render formal A4 landscape Laporan Monitoring Perkuliahan · Perkuliahan
     * (Sections 1-3 + Appendix A: A1-A4).
     */
    public function printReport(Request $request): Response
    {
        $user = $this->authorizeAcademic($request);
        $filters = $this->resolveFilters($request);

        $report = $this->monitoringService->buildPrintableReportData(
            filters: $filters,
            userId: (int) $user->getKey(),
            userName: (string) $user->name,
        );

        return response()->view('academic.monitoring.lecture_monitoring_print_report', [
            'report' => $report,
        ]);
    }

    /**
     * Resolve and validate period_id, unit_key, curriculum_year, and study_system / lecture_system_id query filters.
     *
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request): array
    {
        $periodOptions = $this->classService->getAcademicPeriodOptions();
        $unitOptions = $this->classService->getProdiFilterOptions();
        $yearOptions = $this->classService->getCurriculumYearOptions();
        $systemOptions = $this->classService->getLectureSystemOptions();

        $queryPeriod = $request->query('period_id') ?? $request->query('academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $this->classService->resolveDefaultAcademicPeriodId();

        $queryUnit = $request->query('unit_key') ?? $request->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $this->classService->resolveDefaultProdiFilterKey();

        $queryYear = $request->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && $queryYear !== '' && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : null;

        $querySystem = $request->query('study_system') ?? $request->query('lecture_system_id');
        $lectureSystemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : null;

        return [
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'lecture_system_id' => $lectureSystemId,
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
            || ! MonitoringPerkuliahanPage::canAccess()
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
