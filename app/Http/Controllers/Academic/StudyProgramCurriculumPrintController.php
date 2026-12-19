<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\User;
use App\Services\Academic\StudyProgramCurriculumService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 controller for Study Program Curriculum (Kurikulum Prodi) reports:
 * - Silabus MK (SEVIMA rep-silabus): batch RPS sheets for all active courses in the curriculum
 * - Laporan Daftar Kurikulum Program Studi (SEVIMA rep-kurikulumprodi): semester-grouped table
 */
class StudyProgramCurriculumPrintController extends Controller
{
    public function __construct(
        private readonly StudyProgramCurriculumService $curriculumService,
    ) {}

    /**
     * Render printable A4 Silabus MK (batch RPS sheets for all active curriculum courses).
     */
    public function printRps(Request $request, int $curriculum): Response
    {
        [$user, $curriculumRecord] = $this->resolveAuthorizedCurriculum($request, $curriculum);
        $batch = $this->curriculumService->buildCurriculumRpsBatch($curriculumRecord);

        return response()->view('reports.academic.silabus-mk', $batch);
    }

    /**
     * Render printable A4 Laporan Daftar Kurikulum Program Studi (semester-grouped SKS report).
     */
    public function printCurriculumList(Request $request, int $curriculum): Response
    {
        [$user, $curriculumRecord] = $this->resolveAuthorizedCurriculum($request, $curriculum);
        $report = $this->curriculumService->buildCurriculumListReport($curriculumRecord, $user);

        return response()->view('reports.academic.daftar-kurikulum-prodi', [
            'report' => $report,
        ]);
    }

    /**
     * Authorize /academic panel access + study program unit scope, apply active locale,
     * and resolve the StudyProgramCurriculum record cleanly.
     *
     * @return array{0: User, 1: StudyProgramCurriculum}
     */
    private function resolveAuthorizedCurriculum(Request $request, int $curriculumId): array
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

        return [$user, $record];
    }
}
