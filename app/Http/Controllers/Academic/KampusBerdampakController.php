<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\KampusBerdampakReportService;
use App\Services\Academic\KampusBerdampakService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated Excel template download and print/export controller for
 * SIM Akademik > Kampus Berdampak:
 * - GET /academic/kampus-berdampak/template-mahasiswa (6-sheet Excel template)
 * - GET /academic/rep-nilaimhskm (Laporan Nilai per Mahasiswa)
 * - GET /academic/rep-nilaikelaskm (Laporan Nilai per Kelas)
 * - GET /academic/rep-krsmahasiswakm (Laporan KRS Mahasiswa)
 */
class KampusBerdampakController extends Controller
{
    public function __construct(
        private readonly KampusBerdampakService $service,
        private readonly KampusBerdampakReportService $reportService,
    ) {}

    /**
     * Download the 6-sheet Excel student import template (template_import_mahasiswa_merdeka.xlsx).
     */
    public function studentImportTemplate(Request $request): StreamedResponse
    {
        $this->authorizeAcademic($request);

        $spreadsheet = $this->service->buildStudentImportTemplateSpreadsheet();

        return $this->service->streamSpreadsheet($spreadsheet, 'template_import_mahasiswa_merdeka.xlsx');
    }

    /**
     * Render or export Kampus Berdampak > Laporan > Nilai per Mahasiswa (/academic/rep-nilaimhskm).
     */
    public function gradesByStudent(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->reportService->buildGradesByStudentData($request->query());

        return $this->respond(
            request: $request,
            view: 'academic.reports.rep_nilaimhskm',
            report: $report,
            spreadsheetFactory: fn (array $data): Spreadsheet => $this->reportService->buildGradesByStudentSpreadsheet($data),
        );
    }

    /**
     * Render or export Kampus Berdampak > Laporan > Nilai per Kelas (/academic/rep-nilaikelaskm).
     */
    public function gradesByClass(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->reportService->buildGradesByClassData($request->query());

        return $this->respond(
            request: $request,
            view: 'academic.reports.rep_nilaikelaskm',
            report: $report,
            spreadsheetFactory: fn (array $data): Spreadsheet => $this->reportService->buildGradesByClassSpreadsheet($data),
        );
    }

    /**
     * Render or export Kampus Berdampak > Laporan > KRS Mahasiswa (/academic/rep-krsmahasiswakm).
     */
    public function studentKrs(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->reportService->buildKrsByStudentData($request->query());

        return $this->respond(
            request: $request,
            view: 'academic.reports.rep_krsmahasiswakm',
            report: $report,
            spreadsheetFactory: fn (array $data): Spreadsheet => $this->reportService->buildKrsByStudentSpreadsheet($data),
        );
    }

    /**
     * Dispatch HTML view, A4 DomPDF stream, or PhpOffice .xlsx download based on format query param.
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
        $slug = (string) ($report['filename_slug'] ?? 'laporan-kampus-berdampak');

        if (in_array($format, ['excel', 'xlsx'], true)) {
            return $this->reportService->streamSpreadsheet($spreadsheetFactory($report), "{$slug}.xlsx");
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
