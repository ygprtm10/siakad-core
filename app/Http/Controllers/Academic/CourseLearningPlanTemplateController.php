<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\Course;
use App\Models\User;
use App\Services\Academic\CourseLearningPlanExcelService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Authenticated download controller serving the exact 3-sheet "Template Rincian RPS.xlsx" workbook.
 */
class CourseLearningPlanTemplateController extends Controller
{
    public function __invoke(CourseLearningPlanExcelService $excelService): BinaryFileResponse
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && $user->is_active
                && ! $user->isExpired()
                && ($user->can('viewAny', Course::class) || $user->hasAnyRole(UserRole::academicStaffRoles())),
            403,
        );

        return $excelService->downloadTemplate();
    }
}
