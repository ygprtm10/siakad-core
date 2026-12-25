<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\Academic\ThesisProposal;
use App\Models\User;
use App\Services\Academic\ThesisProposalWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 consultation recap report controller for
 * ThesisProposalResource > Rekap Percakapan Bimbingan (/academic/rep-bimbingan-proposal/{thesisProposal}).
 *
 * Supports printing either a single supervision session (?supervision_id=...)
 * or all supervision sessions for the proposal.
 */
class ThesisProposalConsultationPrintController extends Controller
{
    public function __construct(
        private readonly ThesisProposalWorkflowService $workflowService,
    ) {}

    /**
     * Render printable A4 consultation recap (HTML or DomPDF stream).
     */
    public function show(Request $request, ThesisProposal $thesisProposal): Response
    {
        $this->authorizeAcademic($request);

        $rawSupervisionId = $request->query('supervision_id');
        $supervisionId = is_numeric($rawSupervisionId) && (int) $rawSupervisionId > 0
            ? (int) $rawSupervisionId
            : null;

        $report = $this->workflowService->buildConsultationPrintData($thesisProposal, $supervisionId);
        $format = strtolower((string) $request->query('format', 'html'));

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            $filename = $supervisionId !== null
                ? "rekap-bimbingan-proposal-{$thesisProposal->getKey()}-{$supervisionId}.pdf"
                : "rekap-bimbingan-proposal-{$thesisProposal->getKey()}-semua.pdf";

            return Pdf::loadView('academic.reports.rep_bimbingan_proposal', [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', 'portrait')
                ->stream($filename);
        }

        return response()->view('academic.reports.rep_bimbingan_proposal', [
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
