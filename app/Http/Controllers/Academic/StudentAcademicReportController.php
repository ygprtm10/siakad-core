<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Http\Controllers\Controller;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\StudentTranscriptAndKhsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 report controller for SIM Akademik Portal > Mahasiswa:
 * - KHS (/academic/rep-khsmahasiswa/{student}, academic.student-khs.print)
 * - KHS Kolektif (/academic/rep-khsmhskolektif/{student}, academic.student-khs.collective-print)
 * - Transkrip Sementara (/academic/rep-transkripsmt/{student}, academic.student-transcript.temp-print)
 */
class StudentAcademicReportController extends Controller
{
    public function __construct(
        private readonly StudentTranscriptAndKhsService $service,
    ) {}

    /**
     * Render single-period printable KARTU HASIL STUDI (KHS).
     */
    public function printKhs(Request $request, int|string $student): Response
    {
        $studentModel = $this->resolveAuthorizedStudent($request, $student);
        $periodIdRaw = $request->query('period_id');
        $periodId = is_numeric($periodIdRaw) ? (int) $periodIdRaw : null;

        $report = $this->service->buildKhsPrintData($studentModel, $periodId);

        return $this->renderReport($request, 'academic.reports.rep_khsmahasiswa', $report);
    }

    /**
     * Render chronological multi-semester printable KARTU HASIL STUDI (KHS) Kolektif.
     */
    public function printCollectiveKhs(Request $request, int|string $student): Response
    {
        $studentModel = $this->resolveAuthorizedStudent($request, $student);
        $report = $this->service->buildCollectiveKhsData($studentModel);

        return $this->renderReport($request, 'academic.reports.rep_khsmhskolektif', $report);
    }

    /**
     * Render printable TRANSKRIP SEMENTARA report with dual Dean & Kaprodi signatures.
     */
    public function printTempTranscript(Request $request, int|string $student): Response
    {
        $studentModel = $this->resolveAuthorizedStudent($request, $student);
        $report = $this->service->buildTranscriptViewData($studentModel);

        return $this->renderReport($request, 'academic.reports.rep_transkripsmt', $report);
    }

    /**
     * Stream PDF (when ?format=pdf) or render printable HTML view.
     *
     * @param  array<string, mixed>  $report
     */
    private function renderReport(Request $request, string $view, array $report): Response
    {
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'laporan-mahasiswa');

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView($view, [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', 'portrait')
                ->stream("{$slug}.pdf");
        }

        return response()->view($view, [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Authorize /academic panel access, sync locale, and resolve viewable Student record.
     */
    private function resolveAuthorizedStudent(Request $request, int|string $student): Student
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! StudentResource::canViewAny()
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        /** @var Student $studentModel */
        $studentModel = Student::query()
            ->withoutUnitScope()
            ->findOrFail((int) $student);

        if (! StudentResource::canView($studentModel)) {
            abort(403);
        }

        return $studentModel;
    }
}
