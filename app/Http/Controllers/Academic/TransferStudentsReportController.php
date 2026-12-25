<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\TransferStudentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated report output controller for SIM Akademik
 * Laporan > Mahasiswa > Mahasiswa Transfer (/academic/rep-daftarmhstransfer)
 * supporting HTML, DomPDF, and PhpSpreadsheet .xlsx export.
 */
class TransferStudentsReportController extends Controller
{
    public function __construct(
        private readonly TransferStudentService $transferService,
        private readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Render Laporan Daftar Mahasiswa Pindahan in HTML, PDF, or Excel format.
     */
    public function show(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);

        $report = $this->transferService->buildTransferReportData($request->query());
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'daftar-mahasiswa-pindahan');

        if ($format === 'xlsx') {
            return $this->classReportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                "{$slug}.xlsx",
            );
        }

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView('academic.reports.transfer-students', [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', 'landscape')
                ->stream("{$slug}.pdf");
        }

        return response()->view('academic.reports.transfer-students', [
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
