<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\LetterTemplate;
use App\Models\User;
use App\Services\Academic\LetterTemplateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves authenticated DomPDF previews and .docx file downloads for SIM Akademik
 * Setting > Setting Persuratan letter templates.
 */
class LetterTemplatePreviewController extends Controller
{
    public function __construct(
        private readonly LetterTemplateService $letterTemplateService,
    ) {}

    /**
     * Stream a DomPDF preview summarizing template metadata, active numbering, and resolved variables.
     */
    public function previewPdf(Request $request, LetterTemplate $letterTemplate): Response
    {
        $this->authorizeAcademicStaff($request);

        $studentId = $request->filled('student_id') && ctype_digit((string) $request->query('student_id'))
            ? (int) $request->query('student_id')
            : null;
        $periodId = $request->filled('period_id') && ctype_digit((string) $request->query('period_id'))
            ? (int) $request->query('period_id')
            : null;

        $document = $this->letterTemplateService->buildPreviewDocument(
            $letterTemplate,
            $studentId,
            $periodId,
        );

        $filename = sprintf('Preview-Template-%d.pdf', (int) $letterTemplate->getKey());

        return Pdf::loadView('pdf.letter-template-preview', [
            'document' => $document,
        ])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    /**
     * Download the uploaded .docx template file when present on disk.
     */
    public function download(Request $request, LetterTemplate $letterTemplate): StreamedResponse
    {
        $this->authorizeAcademicStaff($request);

        $storedFile = $this->letterTemplateService->resolveStoredFile($letterTemplate);

        if ($storedFile === null) {
            abort(404, __('academic.letter_templates.preview.file_missing'));
        }

        return Storage::disk($storedFile['disk'])->download(
            $storedFile['path'],
            $storedFile['download_name'],
        );
    }

    /**
     * Ensure the requester is an active SIM Akademik user with permission to view letter templates.
     */
    private function authorizeAcademicStaff(Request $request): User
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! $user->hasRole(UserRole::SuperAdmin->value)
                && ! $user->can('ViewAny:LetterTemplate')
                && ! $user->can('View:LetterTemplate')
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
