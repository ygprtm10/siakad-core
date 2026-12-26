<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\CourseReportPage;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\Employee;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CourseReportService
{
    private ?array $choices = null;

    public function __construct(
        private CourseCatalogService $catalog,
        private AcademicClassReportService $reports,
    ) {}

    public function options(): array
    {
        return $this->choices ??= [
            'curriculum_year' => $this->catalog->getCurriculumYearOptions(),
            'unit' => $this->units(),
            'course_type_id' => $this->catalog->getCourseTypeOptions(),
            'course_group_id' => $this->catalog->getCourseGroupOptions(),
            'coordinator_id' => Employee::query()->withoutUnitScope()
                ->whereIn('id', Course::query()->select('coordinator_id')->whereNotNull('coordinator_id'))
                ->orderBy('full_name')->get()
                ->mapWithKeys(fn ($person) => [$person->id => $this->catalog->formatEmployeeDisplay($person)])->all(),
            'format' => AcademicClassReportService::formatOptions(),
        ];
    }

    private function units(): array
    {
        $units = $this->catalog->getProdiFilterOptions();
        if (auth()->user()->hasFullUnitAccess()) {
            return $units;
        }

        $allowed = [array_key_first($units) => true];
        foreach (StudyProgram::query()->whereIn('id', auth()->user()->assignedStudyProgramIds())->get(['id', 'faculty_id']) as $program) {
            $allowed[StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $program->id)] = true;
            if ($program->faculty_id) {
                $allowed[StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, $program->faculty_id)] = true;
            }
        }

        return array_intersect_key($units, $allowed);
    }

    public function filters(array $query): array
    {
        $options = $this->options();
        $query += [
            'curriculum_year' => Course::query()->max('curriculum_year') ?: RefCurriculumYear::query()->max('year')
                ?: array_key_first($options['curriculum_year']),
            'unit' => array_key_first($options['unit']),
            'format' => 'html',
            'use_kop' => true,
        ];
        $rules = ['use_kop' => ['required', 'boolean']];
        foreach ($options as $key => $values) {
            $rules[$key] = [
                in_array($key, ['unit', 'format', 'curriculum_year'], true) ? 'required' : 'nullable',
                Rule::in(array_keys($values)),
            ];
        }
        $validator = Validator::make($query, $rules);
        abort_if($validator->fails(), 422, $validator->errors()->first());

        return $validator->validated();
    }

    public function build(array $query): array
    {
        $filters = $this->filters($query);
        $options = $this->options();
        $labels = __('academic.curriculum_management.course_report');
        $courses = $this->catalog->applyProdiFilter(Course::query(), $filters['unit'])
            ->where('curriculum_year', $filters['curriculum_year'])
            ->with(['studyProgram', 'courseType', 'courseGroup', 'coordinator'])
            ->orderBy('study_program_id')->orderBy('code')->orderBy('id');
        $details = [
            $labels['year'] => $filters['curriculum_year'],
            $labels['unit'] => $options['unit'][$filters['unit']],
        ];
        foreach (['course_type_id' => 'type', 'course_group_id' => 'group', 'coordinator_id' => 'coordinator'] as $key => $label) {
            if (filled($filters[$key] ?? null)) {
                $courses->where($key, $filters[$key]);
                $details[$labels[$label]] = $options[$key][$filters[$key]];
            }
        }
        $rows = [];
        foreach ($courses->get() as $course) {
            $rows[] = [
                count($rows) + 1, $course->code, $course->name, $course->studyProgram?->formatted_name ?? '-',
                $course->courseType?->name ?? '-', $course->courseGroup?->name ?? '-',
                $this->catalog->formatEmployeeDisplay($course->coordinator), $course->formatted_credits,
            ];
        }
        $kop = $filters['use_kop'] ? $this->reports->buildKopHeader() : [];
        $title = $labels['title'].' ('.$filters['curriculum_year'].')';
        if ($filters['format'] === 'xlsx' && filled($kop['institution_name'] ?? null)) {
            $title .= ' - '.$kop['institution_name'];
        }

        return [
            'title' => $title,
            'filename_slug' => 'courses-'.$filters['curriculum_year'],
            'orientation' => 'landscape',
            'use_kop' => (bool) $filters['use_kop'],
            'kop' => $kop,
            'back_url' => CourseReportPage::getUrl($filters, panel: 'academic'),
            'details' => $details,
            'excel_headers' => ['#', $labels['code'], $labels['name'], $labels['unit'], $labels['type'],
                $labels['group'], $labels['coordinator'], $labels['credits']],
            'excel_rows' => $rows,
        ];
    }
}
