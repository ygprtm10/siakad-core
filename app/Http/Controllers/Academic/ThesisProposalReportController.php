<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\ThesisProposalReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated report output controller serving HTML, DomPDF, and PhpSpreadsheet
 * .xlsx exports for SIM Akademik Laporan > Tingkat Akhir:
 * - rep-beritaacaraajuta (Berita Acara Proposal TA)
 * - rep-proposalskripsi (Proposal Tugas Akhir)
 */
class ThesisProposalReportController extends Controller
{
    public function __construct(
        private readonly ThesisProposalReportService $reportService,
    ) {}

    /**
     * Render Laporan > Tingkat Akhir > Berita Acara Proposal TA (/academic/rep-beritaacaraajuta).
     */
    public function minutes(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildMinutesReportData($request->query());

        return $this->respond($request, 'academic.reports.thesis-proposal-minutes', $report);
    }

    /**
     * Render Laporan > Tingkat Akhir > Proposal Tugas Akhir (/academic/rep-proposalskripsi).
     */
    public function proposalList(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildProposalListReportData($request->query());

        return $this->respond($request, 'academic.reports.thesis-proposal-list', $report);
    }

    /**
     * Dispatch HTML view, DomPDF stream, or .xlsx download based on requested format.
     *
     * @param  array<string, mixed>  $report
     */
    private function respond(Request $request, string $view, array $report): Response|StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-proposal-ta');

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
