<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\KemahasiswaanReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated print and Excel export controller for the 3 SIM Akademik
 * Kemahasiswaan > Laporan routes:
 * - GET /academic/rep-prestasimhs (Rekap Prestasi Mahasiswa)
 * - GET /academic/rep-skpi-mahasiswa (Laporan SKPI Mahasiswa)
 * - GET /academic/rep-skkm (Laporan SKKM Mahasiswa)
 */
class KemahasiswaanReportController extends Controller
{
    public function __construct(
        private readonly KemahasiswaanReportService $reportService,
    ) {}

    /**
     * Render or export Kemahasiswaan > Laporan > Rekap Prestasi Mahasiswa (/academic/rep-prestasimhs).
     */
    public function achievementRecap(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->reportService->buildAchievementRecapData($request->query());

        return $this->respond(
            request: $request,
            view: 'academic.reports.rep_prestasimhs',
            report: $report,
            spreadsheetFactory: fn (array $data): Spreadsheet => $this->reportService->buildAchievementRecapSpreadsheet($data),
        );
    }

    /**
     * Render or export Kemahasiswaan > Laporan > Laporan SKPI (/academic/rep-skpi-mahasiswa).
     */
    public function skpi(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->reportService->buildSkpiReportData($request->query());

        return $this->respond(
            request: $request,
            view: 'academic.reports.rep_skpi_mahasiswa',
            report: $report,
            spreadsheetFactory: fn (array $data): Spreadsheet => $this->reportService->buildSkpiReportSpreadsheet($data),
        );
    }

    /**
     * Render or export Kemahasiswaan > Laporan > Laporan SKKM (/academic/rep-skkm).
     */
    public function skkm(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->reportService->buildSkkmReportData($request->query());

        return $this->respond(
            request: $request,
            view: 'academic.reports.rep_skkm',
            report: $report,
            spreadsheetFactory: fn (array $data): Spreadsheet => $this->reportService->buildSkkmReportSpreadsheet($data),
        );
    }

    /**
     * Dispatch HTML view, A4 DomPDF stream, or PhpOffice .xlsx download based on requested format.
     *
     * @param  array<string, mixed>  $report
     * @param  callable(array<string, mixed>): Spreadsheet  $spreadsheetFactory
     */
    private function respond(
        Request $request,
        string $view,
        array $report,
        callable $spreadsheetFactory,
    ): Response|StreamedResponse {
        $format = strtolower(trim((string) $request->query('format', 'html')));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-kemahasiswaan');

        if (in_array($format, ['excel', 'xlsx'], true)) {
            $spreadsheet = $spreadsheetFactory($report);

            return $this->reportService->streamSpreadsheet($spreadsheet, "{$slug}.xlsx");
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
