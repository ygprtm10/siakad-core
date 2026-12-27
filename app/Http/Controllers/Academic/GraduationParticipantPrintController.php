<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\GraduationManagementService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated A4 printable report controller for SIM Akademik
 * Perkuliahan > Data Wisuda > Peserta Wisuda (/academic/rep-pesertawisuda).
 */
class GraduationParticipantPrintController extends Controller
{
    public function __construct(
        private readonly GraduationManagementService $graduationManagementService,
    ) {}

    /**
     * Render printable A4 DAFTAR PESERTA WISUDA report forwarding active filters.
     */
    public function show(Request $request): Response
    {
        $this->authorizeAcademic($request);

        $report = $this->graduationManagementService->buildParticipantsPrintData($request->query());

        return response()->view('academic.reports.rep_pesertawisuda', [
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
