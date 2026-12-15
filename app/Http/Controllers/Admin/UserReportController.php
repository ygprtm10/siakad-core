<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Gate\UserReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves print-ready HTML, A4 landscape DomPDF, and UTF-8 CSV exports for the Admin User List Report.
 */
class UserReportController extends Controller
{
    public function __construct(
        private readonly UserReportService $reportService,
    ) {}

    /**
     * Export the filtered user list in HTML, PDF, or CSV format.
     */
    public function export(Request $request): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->canAccessPanel(Filament::getPanel('admin'))
            || (! $user->hasRole(UserRole::SuperAdmin->value) && ! $user->can('ViewAny:User'))
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $roleId = $request->filled('role_id') ? $request->integer('role_id') : null;
        $workUnitId = $request->filled('work_unit_id') ? $request->integer('work_unit_id') : null;
        $status = $request->filled('status') ? (string) $request->query('status') : null;
        $useLetterhead = $request->boolean('use_letterhead', true);
        $format = strtolower((string) $request->query('format', 'html'));

        if (! in_array($format, ['html', 'pdf', 'csv'], true)) {
            $format = 'html';
        }

        $payload = $this->reportService->buildReportPayload(
            roleId: $roleId,
            workUnitId: $workUnitId,
            status: $status,
            useLetterhead: $useLetterhead,
        );

        if ($format === 'csv') {
            $csv = $this->reportService->buildCsv($payload);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="daftar-user.csv"',
            ]);
        }

        if ($format === 'pdf') {
            return Pdf::loadView('reports.users-pdf', ['report' => $payload])
                ->setPaper('a4', 'landscape')
                ->stream('daftar-user.pdf');
        }

        return response()->view('reports.users-print', ['report' => $payload]);
    }
}
