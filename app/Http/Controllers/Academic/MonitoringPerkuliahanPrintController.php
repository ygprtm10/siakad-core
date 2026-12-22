<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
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
 * Authenticated A4 printable report controller for SIM Akademik Monitoring > Perkuliahan
 * (/academic/rep-monitoring-perkuliahan).
 */
class MonitoringPerkuliahanPrintController extends Controller
{
    public function __construct(
        private readonly LectureMonitoringService $monitoringService,
        private readonly LectureClassService $classService,
    ) {}

    /**
     * Render printable A4 Monitoring Perkuliahan report for the requested filter scope.
     */
    public function show(Request $request): Response
    {
        $this->resolveAuthorizedUser($request);

        $periodOptions = $this->classService->getAcademicPeriodOptions();
        $unitOptions = $this->classService->getProdiFilterOptions();
        $yearOptions = $this->classService->getCurriculumYearOptions();
        $systemOptions = $this->classService->getLectureSystemOptions();

        $queryPeriod = $request->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : ($this->classService->resolveDefaultAcademicPeriodId() ?? 0);

        $queryUnit = $request->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : ($this->classService->resolveDefaultProdiFilterKey() ?? '');

        $queryYear = $request->query('curriculum_year');
        $curriculumYear = is_string($queryYear) && $queryYear !== '' && array_key_exists($queryYear, $yearOptions)
            ? $queryYear
            : null;

        $querySystem = $request->query('lecture_system_id');
        $lectureSystemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : null;

        $report = $this->monitoringService->buildPrintViewData(
            $periodId,
            $unitKey,
            $curriculumYear,
            $lectureSystemId,
        );

        return response()->view('reports.academic.monitoring-perkuliahan-print', [
            'report' => $report,
        ]);
    }

    /**
     * Authorize /academic panel access and apply active session/user locale.
     */
    private function resolveAuthorizedUser(Request $request): User
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! LectureClassResource::canViewAny()
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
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
