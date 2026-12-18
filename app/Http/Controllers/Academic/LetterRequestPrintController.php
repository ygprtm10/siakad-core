<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\LetterRequest;
use App\Models\User;
use App\Services\Academic\LetterRequestService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves the authenticated inline A4 PDF printable letter (SEVIMA rep-persuratan)
 * for validated SIM Akademik Portal > Pengajuan Surat records.
 */
class LetterRequestPrintController extends Controller
{
    public function __construct(
        private readonly LetterRequestService $letterRequestService,
    ) {}

    /**
     * Stream an inline A4 PDF correspondence letter for the given LetterRequest record.
     */
    public function show(Request $request, LetterRequest $letterRequest): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! $user->hasRole(UserRole::SuperAdmin->value)
                && ! $user->can('ViewAny:LetterRequest')
                && ! $user->can('View:LetterRequest')
            )
        ) {
            abort(403);
        }

        if (
            blank($letterRequest->letter_number)
            || ! in_array($letterRequest->status, [LetterRequest::STATUS_PROCESSING, LetterRequest::STATUS_COMPLETED], true)
        ) {
            abort(404);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $document = $this->letterRequestService->buildPrintDocument($letterRequest);
        $filename = sprintf('surataktif_%d.pdf', (int) $letterRequest->getKey());

        return Pdf::loadView('pdf.letter-request', [
            'document' => $document,
        ])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }
}
