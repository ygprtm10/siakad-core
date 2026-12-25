<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\AcademicAdvisors\AcademicAdvisorResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\AcademicAdvisorExcelService;
use App\Services\Academic\AcademicAdvisorReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated controller serving:
 * - /academic/list-mhspa/template-import (3-sheet Pembimbing Akademik Excel template)
 * - /academic/rep-mhspa (Daftar Mahasiswa Bimbingan direct print)
 * - /academic/rep-dpa (Laporan > Dosen > Dosen Pembimbing — Mahasiswa Bimbingan)
 * - /academic/rep-distribusidosenwali (Laporan > Dosen > Distribusi Dosen Wali)
 */
class AcademicAdvisorReportController extends Controller
{
    public function __construct(
        private readonly AcademicAdvisorReportService $reportService,
        private readonly AcademicAdvisorExcelService $excelService,
    ) {}

    /**
     * Download the 3-sheet Excel import template for Pembimbing Akademik.
     */
    public function templateDownload(Request $request): StreamedResponse
    {
        $this->authorizeAcademic($request);

        return $this->excelService->downloadTemplate();
    }

    /**
     * Render direct printable Daftar Mahasiswa Bimbingan (/academic/rep-mhspa).
     */
    public function advisorList(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildAdvisorListReportData($request->query());

        return $this->respond($request, 'academic.reports.advisor-list', $report);
    }

    /**
     * Render Laporan > Dosen > Dosen Pembimbing (/academic/rep-dpa).
     */
    public function advisorStudents(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildAdvisorStudentsReportData($request->query());

        return $this->respond($request, 'academic.reports.advisor-students', $report);
    }

    /**
     * Render Laporan > Dosen > Distribusi Dosen Wali (/academic/rep-distribusidosenwali).
     */
    public function advisorDistribution(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildAdvisorDistributionReportData($request->query());

        return $this->respond($request, 'academic.reports.advisor-distribution', $report);
    }

    /**
     * Dispatch HTML view, DomPDF stream, or .xlsx download based on the requested format.
     *
     * @param  array<string, mixed>  $report
     */
    private function respond(Request $request, string $view, array $report): Response|StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-dosen');

        if ($format === 'xlsx') {
            return $this->reportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                "{$slug}.xlsx",
            );
        }

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView($view, [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', (string) ($report['orientation'] ?? 'landscape'))
                ->stream("{$slug}.pdf");
        }

        return response()->view($view, [
            'report' => $report,
            'isPdf' => false,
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
                ! AcademicAdvisorResource::canViewAny()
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
