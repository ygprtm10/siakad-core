<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated Excel template download controller for SIM Akademik
 * Kemahasiswaan > Aktivitas > Aktivitas dan Prestasi:
 * - GET /academic/kemahasiswaan/template-aktivitas-prestasi (7-sheet Template Aktivitas dan Prestasi.xlsx)
 */
class StudentActivityController extends Controller
{
    public function __construct(
        private readonly StudentActivityService $studentActivityService,
    ) {}

    /**
     * Stream the exact 7-sheet Template Aktivitas dan Prestasi.xlsx workbook.
     */
    public function templateImport(Request $request): StreamedResponse
    {
        $this->authorizeAcademic($request);

        $spreadsheet = $this->studentActivityService->buildImportTemplateSpreadsheet();

        return $this->studentActivityService->streamSpreadsheet(
            $spreadsheet,
            'Template Aktivitas dan Prestasi.xlsx',
        );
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
