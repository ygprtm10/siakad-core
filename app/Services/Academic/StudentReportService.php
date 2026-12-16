<?php

namespace App\Services\Academic;

use App\Enums\StudentStatusCode;
use App\Models\Academic\Student;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Builds print-ready ViewModel payloads and UTF-8 CSV exports for all 5 SIM Akademik
 * Portal > Mahasiswa print actions using the institutional letterhead from SystemSettingService.
 */
class StudentReportService
{
    public const TYPE_STUDENT_LIST = 'student-list';

    public const TYPE_TRANSFER_STUDENTS = 'transfer-students';

    public const TYPE_KRS = 'krs';

    public const TYPE_KHS = 'khs';

    public const TYPE_PROVISIONAL_TRANSCRIPT = 'provisional-transcript';

    public function __construct(
        private readonly SystemSettingService $systemSettingService,
    ) {}

    /**
     * Return all supported report type slugs.
     *
     * @return list<string>
     */
    public static function supportedTypes(): array
    {
        return [
            self::TYPE_STUDENT_LIST,
            self::TYPE_TRANSFER_STUDENTS,
            self::TYPE_KRS,
            self::TYPE_KHS,
            self::TYPE_PROVISIONAL_TRANSCRIPT,
        ];
    }

    /**
     * Query unit-scoped students filtered by optional table parameters and report type.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Student>
     */
    public function queryStudents(string $reportType, array $filters = []): Collection
    {
        $query = Student::query()
            ->with([
                'studyProgram',
                'entryPeriod',
                'registrationType',
                'admissionTrack',
                'admissionWave',
                'advisorLecturer',
                'studyPlans.academicPeriod',
                'studentActivities.academicPeriod',
            ])
            ->orderBy('nim')
            ->orderBy('id');

        if (filled($filters['study_program_id'] ?? null)) {
            $query->where('study_program_id', (int) $filters['study_program_id']);
        }

        if (filled($filters['cohort_year'] ?? null)) {
            $query->where('cohort_year', (int) $filters['cohort_year']);
        }

        if (filled($filters['status_code'] ?? null)) {
            $query->where('status_code', (string) $filters['status_code']);
        }

        if (filled($filters['learning_system'] ?? null)) {
            $query->where('learning_system', (string) $filters['learning_system']);
        }

        if (filled($filters['ref_registration_type_id'] ?? null)) {
            $regTypeId = (int) $filters['ref_registration_type_id'];
            $query->where(static function (Builder $sub) use ($regTypeId): void {
                $sub->where('ref_registration_type_id', $regTypeId)
                    ->orWhere('registration_type_id', $regTypeId);
            });
        }

        if (filled($filters['admission_track_id'] ?? null)) {
            $query->where('admission_track_id', (int) $filters['admission_track_id']);
        }

        if (filled($filters['admission_wave_id'] ?? null)) {
            $query->where('admission_wave_id', (int) $filters['admission_wave_id']);
        }

        if (filled($filters['curriculum_year'] ?? null)) {
            $query->where('curriculum_year', (string) $filters['curriculum_year']);
        }

        if ($reportType === self::TYPE_TRANSFER_STUDENTS) {
            $query->where(static function (Builder $sub): void {
                $sub->whereIn('status_code', [
                    StudentStatusCode::TransferStudent->value,
                    StudentStatusCode::Transferred->value,
                    StudentStatusCode::InternalTransfer->value,
                    StudentStatusCode::InstitutionalTransfer->value,
                ])->orWhereHas('registrationType', static function (Builder $regQuery): void {
                    $regQuery->where('feeder_code', '2')
                        ->orWhere('name', 'like', '%Pindah%')
                        ->orWhere('name', 'like', '%Transfer%');
                });
            });
        }

        return $query->get();
    }

    /**
     * Build a logic-free ViewModel payload for print-ready HTML and CSV output.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     report_type: string,
     *     filename_base: string,
     *     document_title: string,
     *     document_subtitle: string,
     *     report_header_html: string,
     *     institution_name: string,
     *     printed_at: string,
     *     csv_url: string,
     *     columns: list<string>,
     *     rows: list<list<string>>,
     *     total_count: int
     * }
     */
    public function buildPayload(string $reportType, array $filters = []): array
    {
        $students = $this->queryStudents($reportType, $filters);

        [$title, $subtitle, $filenameBase, $columns, $rows] = match ($reportType) {
            self::TYPE_TRANSFER_STUDENTS => $this->buildTransferStudentsTable($students),
            self::TYPE_KRS => $this->buildKrsTable($students),
            self::TYPE_KHS => $this->buildKhsTable($students),
            self::TYPE_PROVISIONAL_TRANSCRIPT => $this->buildProvisionalTranscriptTable($students),
            default => $this->buildStudentListTable($students),
        };

        $csvParams = array_filter(array_merge($filters, ['format' => 'csv']), static fn (mixed $v): bool => filled($v));

        return [
            'report_type' => $reportType,
            'filename_base' => $filenameBase,
            'document_title' => $title,
            'document_subtitle' => $subtitle,
            'report_header_html' => $this->resolveReportHeaderHtml(),
            'institution_name' => $this->resolveInstitutionName(),
            'printed_at' => now()->translatedFormat('d F Y H:i'),
            'csv_url' => route('academic.reports.students', array_merge(['reportType' => $reportType], $csvParams)),
            'columns' => $columns,
            'rows' => $rows,
            'total_count' => count($rows),
        ];
    }

    /**
     * Render a UTF-8 CSV export string from a pre-built report payload.
     *
     * @param  array{columns: list<string>, rows: list<list<string>>}  $payload
     */
    public function buildCsv(array $payload): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fputcsv($handle, $payload['columns']);

        foreach ($payload['rows'] as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Resolve institutional report letterhead HTML from SystemSettingService::get('report_header').
     */
    public function resolveReportHeaderHtml(): string
    {
        $configured = $this->systemSettingService->get('report_header');

        if (is_string($configured) && trim($configured) !== '') {
            return $configured;
        }

        $institutionName = $this->resolveInstitutionName();
        $address = (string) ($this->systemSettingService->get('university_address') ?? '');

        return sprintf(
            '<div style="text-align:center;"><h3><strong>%s</strong></h3>%s<hr /></div>',
            e($institutionName),
            $address !== '' ? '<p>'.e($address).'</p>' : '',
        );
    }

    /**
     * Resolve institution name from SystemSettingService or CampusSettings.
     */
    private function resolveInstitutionName(): string
    {
        $fromSetting = $this->systemSettingService->get('university_name');

        if (is_string($fromSetting) && trim($fromSetting) !== '') {
            return $fromSetting;
        }

        try {
            return (string) (app(CampusSettings::class)->institution_name ?: config('app.name', 'SIAKAD Core'));
        } catch (Throwable) {
            return (string) config('app.name', 'SIAKAD Core');
        }
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{string, string, string, list<string>, list<list<string>>}
     */
    private function buildStudentListTable(Collection $students): array
    {
        $columns = [
            __('academic.pdf.labels.no'),
            __('academic.students.fields.nim'),
            __('academic.students.fields.full_name'),
            __('academic.students.fields.degree_level'),
            __('academic.students.fields.study_program'),
            __('academic.students.fields.entry_short'),
            __('academic.students.fields.status_short'),
            __('academic.students.fields.current_semester'),
            __('academic.students.fields.total_credits'),
            __('academic.students.fields.gpa'),
        ];

        $rows = [];
        $number = 1;

        foreach ($students as $student) {
            $rows[] = [
                (string) $number++,
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->degree_level ?? '-'),
                (string) ($student->studyProgram?->name ?? '-'),
                (string) ($student->entry_period_code ?: $student->entryPeriod?->code ?: '-'),
                $this->formatStatusLabel($student),
                (string) ($student->current_semester ?? 1),
                (string) ($student->total_credits ?? 0),
                number_format((float) ($student->gpa ?? 0), 2),
            ];
        }

        return [
            __('academic.students.reports.student_list_title'),
            __('academic.students.reports.student_list_subtitle'),
            'daftar-mahasiswa',
            $columns,
            $rows,
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{string, string, string, list<string>, list<list<string>>}
     */
    private function buildTransferStudentsTable(Collection $students): array
    {
        $columns = [
            __('academic.pdf.labels.no'),
            __('academic.students.fields.nim'),
            __('academic.students.fields.full_name'),
            __('academic.students.fields.study_program'),
            __('academic.students.fields.registration_type'),
            __('academic.students.fields.entry_period'),
            __('academic.students.fields.status_short'),
            __('academic.students.fields.origin_education_level'),
        ];

        $rows = [];
        $number = 1;

        foreach ($students as $student) {
            $rows[] = [
                (string) $number++,
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->name ?? '-'),
                (string) ($student->registrationType?->name ?? '-'),
                (string) ($student->entry_period_code ?: $student->entryPeriod?->code ?: '-'),
                $this->formatStatusLabel($student),
                (string) ($student->origin_education_level ?: '-'),
            ];
        }

        return [
            __('academic.students.reports.transfer_students_title'),
            __('academic.students.reports.transfer_students_subtitle'),
            'daftar-mahasiswa-pindahan',
            $columns,
            $rows,
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{string, string, string, list<string>, list<list<string>>}
     */
    private function buildKrsTable(Collection $students): array
    {
        $columns = [
            __('academic.pdf.labels.no'),
            __('academic.students.fields.nim'),
            __('academic.students.fields.full_name'),
            __('academic.students.fields.study_program'),
            __('academic.fields.academic_period'),
            __('academic.study_plans.fields.total_credits'),
            __('academic.study_plans.fields.status'),
            __('academic.students.fields.advisor_lecturer'),
        ];

        $rows = [];
        $number = 1;

        foreach ($students as $student) {
            $latestPlan = $student->studyPlans->sortByDesc('id')->first();

            $rows[] = [
                (string) $number++,
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->name ?? '-'),
                (string) ($latestPlan?->academicPeriod?->code ?: $student->entry_period_code ?: '-'),
                (string) ($latestPlan?->total_credits ?? $student->total_credits ?? 0),
                (string) ($latestPlan?->status?->getLabel() ?? '-'),
                (string) ($student->advisorLecturer?->display_name ?? '-'),
            ];
        }

        return [
            __('academic.students.reports.krs_title'),
            __('academic.students.reports.krs_subtitle'),
            'krs-mahasiswa',
            $columns,
            $rows,
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{string, string, string, list<string>, list<list<string>>}
     */
    private function buildKhsTable(Collection $students): array
    {
        $columns = [
            __('academic.pdf.labels.no'),
            __('academic.students.fields.nim'),
            __('academic.students.fields.full_name'),
            __('academic.students.fields.study_program'),
            __('academic.fields.academic_period'),
            __('academic.student_activities.fields.semester_credits'),
            __('academic.student_activities.fields.semester_gpa'),
            __('academic.students.fields.total_credits'),
            __('academic.students.fields.gpa'),
        ];

        $rows = [];
        $number = 1;

        foreach ($students as $student) {
            $latestActivity = $student->studentActivities->sortByDesc('id')->first();

            $rows[] = [
                (string) $number++,
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->name ?? '-'),
                (string) ($latestActivity?->academicPeriod?->code ?: $student->entry_period_code ?: '-'),
                (string) ($latestActivity?->semester_credits ?? 0),
                number_format((float) ($latestActivity?->semester_gpa ?? $student->gpa ?? 0), 2),
                (string) ($latestActivity?->total_credits ?? $student->total_credits ?? 0),
                number_format((float) ($latestActivity?->cumulative_gpa ?? $student->gpa ?? 0), 2),
            ];
        }

        return [
            __('academic.students.reports.khs_title'),
            __('academic.students.reports.khs_subtitle'),
            'khs-mahasiswa',
            $columns,
            $rows,
        ];
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{string, string, string, list<string>, list<list<string>>}
     */
    private function buildProvisionalTranscriptTable(Collection $students): array
    {
        $columns = [
            __('academic.pdf.labels.no'),
            __('academic.students.fields.nim'),
            __('academic.students.fields.full_name'),
            __('academic.students.fields.degree_level'),
            __('academic.students.fields.study_program'),
            __('academic.students.fields.cohort_year'),
            __('academic.students.fields.current_semester'),
            __('academic.students.fields.total_credits'),
            __('academic.students.fields.gpa'),
            __('academic.students.fields.status_short'),
        ];

        $rows = [];
        $number = 1;

        foreach ($students as $student) {
            $rows[] = [
                (string) $number++,
                (string) $student->nim,
                (string) $student->full_name,
                (string) ($student->studyProgram?->degree_level ?? '-'),
                (string) ($student->studyProgram?->name ?? '-'),
                (string) $student->getCohortYear(),
                (string) ($student->current_semester ?? 1),
                (string) ($student->total_credits ?? 0),
                number_format((float) ($student->gpa ?? 0), 2),
                $this->formatStatusLabel($student),
            ];
        }

        return [
            __('academic.students.reports.provisional_transcript_title'),
            __('academic.students.reports.provisional_transcript_subtitle'),
            'transkrip-sementara',
            $columns,
            $rows,
        ];
    }

    /**
     * Format student status code label safely.
     */
    private function formatStatusLabel(Student $student): string
    {
        if ($student->status_code instanceof StudentStatusCode) {
            return sprintf('%s (%s)', $student->status_code->value, $student->status_code->getLabel());
        }

        return (string) ($student->status_code ?: 'A');
    }
}
