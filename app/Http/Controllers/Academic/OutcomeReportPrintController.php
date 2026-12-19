<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\OutcomeManagementService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 controller for Manajemen Capaian OBE Report (SEVIMA rep-printoutobe).
 */
class OutcomeReportPrintController extends Controller
{
    public function __construct(
        private readonly OutcomeManagementService $outcomeService,
    ) {}

    /**
     * Render printable A4 Laporan Manajemen Capaian Pembelajaran (OBE) for selected curriculum IDs.
     */
    public function show(Request $request): Response
    {
        $user = $this->resolveAuthorizedUser($request);
        $ids = $this->parseCurriculumIds($request->query('ids'));

        $report = $this->outcomeService->buildObeReportData($ids, $user);

        return response()->view('reports.academic.outcome-obe-report', [
            'report' => $report,
        ]);
    }

    /**
     * Authorize /academic panel access and apply active session/user locale.
     */
    private function resolveAuthorizedUser(Request $request): User
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! $user->hasRole(UserRole::SuperAdmin->value)
                && ! $user->can('View:StudyProgramCurriculum')
                && ! $user->can('ViewAny:StudyProgramCurriculum')
                && ! $user->can('View:Curriculum')
                && ! $user->can('ViewAny:Curriculum')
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

    /**
     * Parse comma-separated or array query parameter "ids" into unique positive integers.
     *
     * @return list<int>
     */
    private function parseCurriculumIds(mixed $raw): array
    {
        $tokens = [];

        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (is_scalar($item)) {
                    $tokens = array_merge($tokens, explode(',', (string) $item));
                }
            }
        } elseif (is_scalar($raw)) {
            $tokens = explode(',', (string) $raw);
        }

        $ids = [];

        foreach ($tokens as $token) {
            $trimmed = trim($token);

            if ($trimmed !== '' && ctype_digit($trimmed) && (int) $trimmed > 0) {
                $ids[] = (int) $trimmed;
            }
        }

        return array_values(array_unique($ids));
    }
}
