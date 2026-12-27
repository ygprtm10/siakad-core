<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\SupportingActivityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated Excel template download and printable report controller for
 * SIM Akademik Perkuliahan > Kegiatan Pendukung:
 * - GET /academic/kegiatan-pendukung/template-import (4-sheet Template Kegiatan Pendukung.xlsx)
 * - GET /academic/rep-kegiatanpendukung (HTML / PDF / Excel report)
 */
class SupportingActivityController extends Controller
{
    public function __construct(
        private readonly SupportingActivityService $supportingActivityService,
    ) {}

    /**
     * Stream the exact 4-sheet Template Kegiatan Pendukung.xlsx workbook.
     */
    public function templateImport(Request $request): StreamedResponse
    {
        $this->authorizeAcademic($request);

        $spreadsheet = $this->supportingActivityService->buildImportTemplateSpreadsheet();

        return $this->supportingActivityService->streamSpreadsheet(
            $spreadsheet,
            'Template Kegiatan Pendukung.xlsx',
        );
    }

    /**
     * Render Laporan > Perkuliahan > Kegiatan Pendukung (/academic/rep-kegiatanpendukung)
     * in HTML, landscape A4 PDF, or .xlsx format.
     */
    public function report(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->supportingActivityService->buildReportData($request->query());
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-kegiatan-pendukung');

        if ($format === 'xlsx' || $format === 'excel') {
            return $this->supportingActivityService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                "{$slug}.xlsx",
            );
        }

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView('academic.reports.rep_kegiatanpendukung', [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', (string) ($report['orientation'] ?? 'landscape'))
                ->stream("{$slug}.pdf");
        }

        return response()->view('academic.reports.rep_kegiatanpendukung', [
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
