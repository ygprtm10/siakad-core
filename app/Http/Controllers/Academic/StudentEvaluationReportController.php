<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\StudentEvaluationService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable report controller for SIM Akademik
 * Perkuliahan > Administrasi > Evaluasi Mahasiswa:
 * - /academic/list-evaluasimhscetak (Executive A4 Landscape Report + Lampiran A & B)
 * - /academic/list-evaluasimhs-ringkasan-cetak (Clean print-only Summary sheet)
 */
class StudentEvaluationReportController extends Controller
{
    public function __construct(
        private readonly StudentEvaluationService $evaluationService,
    ) {}

    /**
     * Render executive A4 landscape evaluation report (/academic/list-evaluasimhscetak).
     */
    public function report(Request $request): Response
    {
        $user = $this->authorizeAcademic($request);

        $periodId = is_numeric($request->query('period_id'))
            ? (int) $request->query('period_id')
            : ($this->evaluationService->resolveDefaultAcademicPeriodId() ?? 0);

        $unitKey = filled($request->query('unit'))
            ? (string) $request->query('unit')
            : $this->evaluationService->resolveDefaultUnitKey();

        $statusFilter = filled($request->query('status')) ? (string) $request->query('status') : null;
        $includeAppendix = filter_var($request->query('include_appendix', '1'), FILTER_VALIDATE_BOOLEAN);

        $report = $this->evaluationService->buildPrintableReportData(
            periodId: $periodId,
            unitKey: $unitKey,
            statusFilter: $statusFilter,
            includeAppendix: $includeAppendix,
            preparedBy: (string) $user->name,
        );

        return response()->view('academic.reports.rep_evaluasimhs', [
            'report' => $report,
        ]);
    }

    /**
     * Render clean print-only Ringkasan Evaluasi Mahasiswa sheet (/academic/list-evaluasimhs-ringkasan-cetak).
     */
    public function summary(Request $request): Response
    {
        $user = $this->authorizeAcademic($request);

        $periodId = is_numeric($request->query('period_id'))
            ? (int) $request->query('period_id')
            : ($this->evaluationService->resolveDefaultAcademicPeriodId() ?? 0);

        $unitKey = filled($request->query('unit'))
            ? (string) $request->query('unit')
            : $this->evaluationService->resolveDefaultUnitKey();

        $report = $this->evaluationService->buildPrintableReportData(
            periodId: $periodId,
            unitKey: $unitKey,
            statusFilter: null,
            includeAppendix: false,
            preparedBy: (string) $user->name,
        );

        return response()->view('academic.reports.rep_evaluasimhs_ringkasan', [
            'report' => $report,
        ]);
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
