<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\FinalThesisReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated report output controller serving HTML, DomPDF, and PhpSpreadsheet
 * .xlsx exports for the 6 SIM Akademik Laporan > Tingkat Akhir final thesis reports:
 * - rep-skripsi (Daftar Tugas Akhir)
 * - rep-bimbinganta (Bimbingan TA)
 * - rep-jadwalujita (Jadwal Ujian Tugas Akhir)
 * - rep-mhsskripsi (Rekap Mahasiswa Tugas Akhir)
 * - rep-beritaacarata (Berita Acara TA)
 * - rep-nilaiujiskripsi (Nilai Uji Tugas Akhir)
 */
class FinalThesisReportController extends Controller
{
    public function __construct(
        private readonly FinalThesisReportService $reportService,
    ) {}

    /**
     * Render Laporan > Tingkat Akhir > Daftar Tugas Akhir (/academic/rep-skripsi).
     */
    public function finalThesisList(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildFinalThesisListReport($request->query());

        return $this->respond($request, 'academic.reports.final-thesis-list', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Bimbingan TA (/academic/rep-bimbinganta).
     */
    public function supervisions(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildSupervisionReport($request->query());

        return $this->respond($request, 'academic.reports.final-thesis-supervisions', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Jadwal Ujian Tugas Akhir (/academic/rep-jadwalujita).
     */
    public function examSchedules(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildExamScheduleReport($request->query());

        return $this->respond($request, 'academic.reports.final-thesis-exam-schedules', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Rekap Mahasiswa Tugas Akhir (/academic/rep-mhsskripsi).
     */
    public function studentRecap(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildStudentRecapReport($request->query());

        return $this->respond($request, 'academic.reports.final-thesis-student-recap', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Berita Acara TA (/academic/rep-beritaacarata).
     */
    public function minutes(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildMinutesReport($request->query());

        return $this->respond($request, 'academic.reports.final-thesis-minutes', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Nilai Uji Tugas Akhir (/academic/rep-nilaiujiskripsi).
     */
    public function examGrades(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildExamGradesReport($request->query());

        return $this->respond($request, 'academic.reports.final-thesis-exam-grades', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Jumlah Mahasiswa Tugas Akhir (/academic/rep-totalmhsskripsi).
     */
    public function totalStudents(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $periodId = is_numeric($request->query('academic_period_id'))
            ? (int) $request->query('academic_period_id')
            : (app(\App\Services\Academic\FinalThesisService::class)->resolveDefaultAcademicPeriodId() ?? 0);
        $useKop = filter_var($request->query('use_kop', true), FILTER_VALIDATE_BOOLEAN);

        $report = $this->reportService->buildTotalStudentsReport($periodId, $useKop);

        return $this->respond($request, 'academic.reports.final-thesis-total-students', $report);
    }

    /**
     * Dispatch HTML view, DomPDF stream, or .xlsx download based on requested format.
     *
     * @param  array<string, mixed>  $report
     */
    private function respond(Request $request, string $view, array $report): Response|StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-tugas-akhir');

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
