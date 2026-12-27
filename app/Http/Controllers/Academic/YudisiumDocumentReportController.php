<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\YudisiumDocumentReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated print/export controller for the 3 SIM Akademik Yudisium & Student Document reports:
 * - Laporan > Tingkat Akhir > Daftar Yudisium (/academic/rep-yudisium) [HTML / PDF / Excel]
 * - Laporan > Mahasiswa > Transkrip Mahasiswa (/academic/rep-transkrip) [HTML / PDF]
 * - Laporan > Mahasiswa > Ijazah Mahasiswa (/academic/rep-ijazah) [HTML / PDF]
 */
class YudisiumDocumentReportController extends Controller
{
    public function __construct(
        private readonly YudisiumDocumentReportService $reportService,
    ) {}

    /**
     * Render Laporan > Tingkat Akhir > Daftar Yudisium (/academic/rep-yudisium).
     */
    public function yudisiumList(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildYudisiumListReportData($request->query());

        return $this->respond($request, 'academic.reports.yudisium-list', $report, allowExcel: true);
    }

    /**
     * Render Laporan > Mahasiswa > Transkrip Mahasiswa (/academic/rep-transkrip).
     */
    public function studentTranscript(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildTranscriptReportData($request->query());

        return $this->respond($request, 'academic.reports.student-transcript', $report, allowExcel: false);
    }

    /**
     * Render Laporan > Mahasiswa > Ijazah Mahasiswa (/academic/rep-ijazah).
     */
    public function studentDiploma(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildDiplomaReportData($request->query());

        return $this->respond($request, 'academic.reports.student-diploma', $report, allowExcel: false);
    }

    /**
     * Dispatch HTML view, DomPDF stream, or .xlsx download based on requested format.
     *
     * @param  array<string, mixed>  $report
     */
    private function respond(Request $request, string $view, array $report, bool $allowExcel = false): Response|StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-yudisium');

        if ($allowExcel && $format === 'xlsx') {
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
                ->setPaper('a4', (string) ($report['orientation'] ?? 'portrait'))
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
