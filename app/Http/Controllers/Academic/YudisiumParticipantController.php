<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\YudisiumParticipants\YudisiumParticipantResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\YudisiumParticipantService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated utility download controller for SIM Akademik
 * Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta:
 * - GET /academic/yudisium/template-pisn (1-sheet 12-column PISN Excel template)
 * - GET /academic/yudisium/template-yudisium (2-sheet 15-column + Periods Excel template)
 * - GET /academic/yudisium/download-photos (ZIP archive of graduated students' photos)
 */
class YudisiumParticipantController extends Controller
{
    public function __construct(
        private readonly YudisiumParticipantService $participantService,
    ) {}

    /**
     * Stream template_import_pisn.xlsx (Sheet 1: Format Isian, 12 exact columns).
     */
    public function templatePisn(Request $request): StreamedResponse
    {
        $this->authorizeAcademic($request);

        $periodId = is_numeric($request->query('yudisium_period_id'))
            ? (int) $request->query('yudisium_period_id')
            : null;
        $unitKey = is_string($request->query('unit_key')) && trim($request->query('unit_key')) !== ''
            ? trim((string) $request->query('unit_key'))
            : null;

        $spreadsheet = $this->participantService->buildPisnTemplateSpreadsheet($periodId, $unitKey);

        return $this->participantService->streamSpreadsheet($spreadsheet, 'template_import_pisn.xlsx');
    }

    /**
     * Stream template_import_yudisium.xlsx (Sheet 1: Format Isian [15 cols] + Sheet 2: Daftar Periode Yudisium [3 cols]).
     */
    public function templateYudisium(Request $request): StreamedResponse
    {
        $this->authorizeAcademic($request);

        $spreadsheet = $this->participantService->buildYudisiumTemplateSpreadsheet();

        return $this->participantService->streamSpreadsheet($spreadsheet, 'template_import_yudisium.xlsx');
    }

    /**
     * Stream foto_mahasiswa_lulus.zip containing readable photos for matching graduates,
     * or redirect back with a clean warning notification when zero photos exist.
     */
    public function downloadPhotos(Request $request): BinaryFileResponse|RedirectResponse
    {
        $this->authorizeAcademic($request);

        $periodId = is_numeric($request->query('yudisium_period_id'))
            ? (int) $request->query('yudisium_period_id')
            : null;
        $unitKey = is_string($request->query('unit_key')) && trim($request->query('unit_key')) !== ''
            ? trim((string) $request->query('unit_key'))
            : null;

        $zipPath = $this->participantService->buildGraduatePhotosZip($periodId, $unitKey);

        if ($zipPath === null || ! is_file($zipPath)) {
            Notification::make()
                ->warning()
                ->title(__('yudisium.participants.notifications.no_photos'))
                ->send();

            return redirect()->to(YudisiumParticipantResource::getUrl('index', panel: 'academic'));
        }

        return response()->download($zipPath, 'foto_mahasiswa_lulus.zip', [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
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
