<?php

namespace App\Http\Controllers\Academic;

use App\Filament\Academic\Pages\Monitoring\ClassProjectionPage;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\ClassProjectionService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated print controller for SIM Akademik (/academic) Proyeksi Kelas:
 * - GET /academic/proyeksikelas/cetak-ringkasan (A4 portrait executive brief)
 * - GET /academic/proyeksikelascetak (A4 landscape report: Sections 1-6 + Appendices A & B)
 */
class ClassProjectionController extends Controller
{
    public function __construct(
        private readonly ClassProjectionService $projectionService,
    ) {}

    /**
     * Render clean A4 portrait Ringkasan Proyeksi Kelas executive brief.
     */
    public function printSummary(Request $request): Response
    {
        $this->authorizeAcademic($request);
        $filters = $this->resolveFilters($request);

        $summary = $this->projectionService->buildSummaryModalData($filters);

        return response()->view('academic.monitoring.class_projection_print_summary', [
            'summary' => $summary,
        ]);
    }

    /**
     * Render formal A4 landscape Laporan Proyeksi Kelas (Sections 1-6 + Appendices A & B).
     */
    public function printReport(Request $request): Response
    {
        $user = $this->authorizeAcademic($request);
        $filters = $this->resolveFilters($request);

        $report = $this->projectionService->buildPrintableReportData(
            filters: $filters,
            userId: (int) $user->getKey(),
            userName: (string) $user->name,
        );

        return response()->view('academic.monitoring.class_projection_print_report', [
            'report' => $report,
        ]);
    }

    /**
     * Resolve and validate the 6 query filters for print routes.
     *
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request): array
    {
        $periodOptions = $this->projectionService->getAcademicPeriodOptions();
        $prodiOptions = $this->projectionService->getStudyProgramOptions();
        $yearOptions = $this->projectionService->getCurriculumYearOptions();
        $cohortOptions = $this->projectionService->getCohortYearOptions();
        $systemOptions = $this->projectionService->getLearningSystemOptions();
        $statusOptions = $this->projectionService->getStatusOptions();

        $queryPeriod = $request->query('period_id') ?? $request->query('academic_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : (int) ($this->projectionService->resolveDefaultAcademicPeriodId() ?? 0);

        $queryProdi = $request->query('study_program_id');
        $prodiId = is_numeric($queryProdi) && array_key_exists((int) $queryProdi, $prodiOptions)
            ? (int) $queryProdi
            : null;

        $queryYear = $request->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : $this->projectionService->resolveDefaultCurriculumYear($periodId);

        $queryCohort = $request->query('cohort_year');
        $cohortYear = is_string($queryCohort) && array_key_exists($queryCohort, $cohortOptions)
            ? $queryCohort
            : null;

        $querySystem = $request->query('learning_system_id');
        $systemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : null;

        $queryStatus = $request->query('status');
        $status = is_string($queryStatus) && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        return [
            'academic_period_id' => $periodId,
            'study_program_id' => $prodiId,
            'curriculum_year' => $curriculumYear,
            'cohort_year' => $cohortYear,
            'learning_system_id' => $systemId,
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
            || ! ClassProjectionPage::canAccess()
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
