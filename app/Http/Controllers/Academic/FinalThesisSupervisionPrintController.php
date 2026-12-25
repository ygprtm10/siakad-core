<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\Academic\FinalThesis;
use App\Models\User;
use App\Services\Academic\FinalThesisService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 consultation recap controller for
 * Data Tugas Akhir > Bimbingan > Cetak > Semua Bimbingan
 * (/academic/rep-bimbingan-ta/{finalThesis}).
 */
class FinalThesisSupervisionPrintController extends Controller
{
    public function __construct(
        private readonly FinalThesisService $thesisService,
    ) {}

    /**
     * Render printable A4 Rekap Percakapan Bimbingan (HTML or DomPDF stream).
     */
    public function show(Request $request, FinalThesis $finalThesis): Response
    {
        $this->authorizeAcademic($request);

        $report = $this->thesisService->buildAllSupervisionsPrintData($finalThesis);
        $format = strtolower((string) $request->query('format', 'html'));

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView('academic.reports.rep_bimbingan_ta', [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', 'portrait')
                ->stream("rekap-bimbingan-ta-{$finalThesis->getKey()}-semua.pdf");
        }

        return response()->view('academic.reports.rep_bimbingan_ta', [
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
