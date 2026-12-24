<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\Academic\LectureClass;
use App\Models\User;
use App\Services\Academic\LectureClassRpsService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 report controller for SIM Akademik
 * Perkuliahan > Data Kelas > Kelas Kuliah > RPS:
 * Laporan RPS Mata Kuliah (/academic/rep-rps/{lectureClass}).
 */
class LectureClassRpsPrintController extends Controller
{
    public function __construct(
        private readonly LectureClassRpsService $lectureClassRpsService,
    ) {}

    /**
     * Render the formal printable A4 RENCANA PEMBELAJARAN SEMESTER report for a LectureClass.
     */
    public function show(Request $request, LectureClass $lectureClass): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! LectureClassResource::canView($lectureClass)
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $report = $this->lectureClassRpsService->buildPrintableRpsData($lectureClass, $user);

        return response()->view('academic.reports.rep_rps', [
            'report' => $report,
        ]);
    }
}
