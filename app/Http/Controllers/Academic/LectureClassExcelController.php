<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassBatchService;
use App\Services\Academic\LectureClassExcelService;
use App\Services\Academic\LectureClassGradeExcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LectureClassExcelController extends Controller
{
    public function __construct(
        private readonly LectureClassExcelService $excel,
        private readonly LectureClassBatchService $batch,
        private readonly LectureClassGradeExcelService $gradeExcel,
    ) {}

    public function gradeTemplate(LectureClass $lectureClass): StreamedResponse
    {
        Gate::authorize('view', $lectureClass);

        return $this->gradeExcel->downloadTemplate($lectureClass);
    }

    public function scheduleTemplate(Request $request): StreamedResponse
    {
        return $this->excel->downloadScheduleTemplate(...$this->parameters($request));
    }

    public function classTemplate(Request $request): StreamedResponse
    {
        return $this->excel->downloadClassTemplate(...$this->parameters($request));
    }

    public function updateClassExport(Request $request): StreamedResponse
    {
        return $this->excel->downloadUpdateClassExport(...$this->parameters($request));
    }

    private function parameters(Request $request): array
    {
        Gate::authorize('create', LectureClass::class);
        $data = $request->validate([
            'period_id' => ['required', 'integer', 'exists:ref_academic_periods,id'],
            'study_program_id' => ['required', 'integer', Rule::in(array_keys($this->batch->programOptions()))],
            'curriculum_year' => ['required', 'string', 'max:10', Rule::in(array_keys($this->batch->classes->getCurriculumYearOptions()))],
        ]);

        return [(int) $data['period_id'], (int) $data['study_program_id'], $data['curriculum_year']];
    }
}
