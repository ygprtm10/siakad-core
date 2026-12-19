<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\User;
use App\Services\Academic\GraduateProfileExcelService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Authenticated Excel download controller for Graduate Profile (PL) blank template
 * and pre-populated existing data exports.
 */
class GraduateProfileExcelController extends Controller
{
    public function __construct(
        private readonly GraduateProfileExcelService $excelService,
    ) {}

    /**
     * Stream the blank 5-column PL Excel template ("template_pl_{year}.xlsx").
     */
    public function downloadTemplate(Request $request, int $curriculum): BinaryFileResponse
    {
        $record = $this->resolveAuthorizedCurriculum($request, $curriculum);

        return $this->excelService->downloadTemplate($record);
    }

    /**
     * Stream existing PL rows for the curriculum ("data_pl_{prodi_code}_{year}.xlsx").
     */
    public function downloadExistingData(Request $request, int $curriculum): BinaryFileResponse
    {
        $record = $this->resolveAuthorizedCurriculum($request, $curriculum);

        return $this->excelService->downloadExistingData($record);
    }

    /**
     * Authorize /academic panel access + study program unit scope and resolve the curriculum record.
     */
    private function resolveAuthorizedCurriculum(Request $request, int $curriculumId): StudyProgramCurriculum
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

        $record = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->findOrFail($curriculumId);

        if (! $user->hasFullUnitAccess() && ! $user->canAccessStudyProgram((int) $record->study_program_id)) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $record;
    }
}
