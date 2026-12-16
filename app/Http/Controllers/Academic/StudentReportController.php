<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\StudentReportService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves print-ready HTML and UTF-8 CSV exports for SIM Akademik Portal > Mahasiswa reports.
 */
class StudentReportController extends Controller
{
    public function __construct(
        private readonly StudentReportService $reportService,
    ) {}

    /**
     * Render print-ready HTML or stream UTF-8 CSV for the requested student report type.
     */
    public function show(Request $request, string $reportType): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (! $user->hasRole(UserRole::SuperAdmin->value) && ! $user->can('ViewAny:Student'))
        ) {
            abort(403);
        }

        if (! in_array($reportType, StudentReportService::supportedTypes(), true)) {
            abort(404);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $filters = [
            'study_program_id' => $request->query('study_program_id'),
            'cohort_year' => $request->query('cohort_year'),
            'status_code' => $request->query('status_code'),
            'learning_system' => $request->query('learning_system'),
            'ref_registration_type_id' => $request->query('ref_registration_type_id'),
            'admission_track_id' => $request->query('admission_track_id'),
            'admission_wave_id' => $request->query('admission_wave_id'),
            'curriculum_year' => $request->query('curriculum_year'),
        ];

        $payload = $this->reportService->buildPayload($reportType, $filters);
        $format = strtolower((string) $request->query('format', 'html'));

        if ($format === 'csv') {
            $csv = $this->reportService->buildCsv($payload);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => sprintf('attachment; filename="%s.csv"', $payload['filename_base']),
            ]);
        }

        return response()->view('reports.academic.students-print', [
            'report' => $payload,
        ]);
    }
}
