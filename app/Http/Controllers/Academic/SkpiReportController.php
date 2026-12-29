<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\StudentSkpiReportPage;
use App\Http\Controllers\Controller;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\SkpiService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated Bilingual A4 Printable SKPI (Diploma Supplement) Report Controller
 * powering GET /academic/rep-skpi/{student} (route: academic.kemahasiswaan.skpi.print).
 */
class SkpiReportController extends Controller
{
    public function __construct(
        private readonly SkpiService $service,
    ) {}

    /**
     * Render the formal bilingual A4 SKPI printable report for the chosen student.
     */
    public function show(Request $request, int|string $student): Response
    {
        $studentModel = $this->resolveAuthorizedStudent($request, $student);
        $report = $this->service->buildPrintableSkpiData($studentModel);

        return response()->view('academic.reports.rep_skpi', [
            'report' => $report,
        ]);
    }

    /**
     * Authorize /academic panel access, sync locale, and resolve target Student record.
     */
    private function resolveAuthorizedStudent(Request $request, int|string $student): Student
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! StudentSkpiReportPage::canAccess()
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        /** @var Student $studentModel */
        $studentModel = Student::query()
            ->withoutUnitScope()
            ->findOrFail((int) $student);

        return $studentModel;
    }
}
