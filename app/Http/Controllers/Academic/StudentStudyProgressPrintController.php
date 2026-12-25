<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Http\Controllers\Controller;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\StudentAcademicProgressService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 report controller for Cetak Grafik
 * (/academic/rep-kemajuan-belajar/{student}, route academic.student-progress.print).
 */
class StudentStudyProgressPrintController extends Controller
{
    public function __construct(
        private readonly StudentAcademicProgressService $progressService,
    ) {}

    /**
     * Render printable HTML or optional DomPDF A4 portrait study progress report.
     */
    public function show(Request $request, int|string $student): Response
    {
        $this->authorizeAcademic($request);

        /** @var Student $studentModel */
        $studentModel = Student::query()
            ->withoutUnitScope()
            ->findOrFail((int) $student);

        if (! StudentResource::canView($studentModel)) {
            abort(403);
        }

        $report = $this->progressService->buildPrintableProgressReportData($studentModel);
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'kemajuan-belajar');

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView('academic.reports.rep_kemajuan_belajar', [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', 'portrait')
                ->stream("{$slug}.pdf");
        }

        return response()->view('academic.reports.rep_kemajuan_belajar', [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Authorize /academic panel access and synchronize active application locale.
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

        return $user;
    }
}
