<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Gate\LoginLogReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves print-ready HTML, A4 landscape DomPDF, and UTF-8 CSV exports for the Admin User Login Log Report.
 */
class LoginLogReportController extends Controller
{
    public function __construct(
        private readonly LoginLogReportService $reportService,
    ) {}

    /**
     * Export the filtered user login activity logs in HTML, PDF, or CSV format.
     */
    public function export(Request $request): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->canAccessPanel(Filament::getPanel('admin'))
            || (
                ! $user->hasRole(UserRole::SuperAdmin->value)
                && ! $user->can('ViewAny:AdminLoginLog')
                && ! $user->can('View:LoginLogReportPage')
            )
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $roleId = $request->filled('role_id') ? $request->integer('role_id') : null;
        $startDate = $request->filled('start_date') ? (string) $request->query('start_date') : null;
        $endDate = $request->filled('end_date') ? (string) $request->query('end_date') : null;
        $useLetterhead = $request->boolean('use_letterhead', true);
        $format = strtolower((string) $request->query('format', 'html'));

        if (! in_array($format, ['html', 'pdf', 'csv'], true)) {
            $format = 'html';
        }

        $payload = $this->reportService->buildReportPayload(
            roleId: $roleId,
            startDate: $startDate,
            endDate: $endDate,
            useLetterhead: $useLetterhead,
        );

        if ($format === 'csv') {
            $csv = $this->reportService->buildCsv($payload);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="log-login-user.csv"',
            ]);
        }

        if ($format === 'pdf') {
            return Pdf::loadView('reports.login-logs-pdf', ['report' => $payload])
                ->setPaper('a4', 'landscape')
                ->stream('log-login-user.pdf');
        }

        return response()->view('reports.login-logs-print', ['report' => $payload]);
    }
}
