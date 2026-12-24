<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefLearningSystem;
use App\Models\User;
use App\Settings\CampusSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared report data builder and Excel exporter for the 5 SIM Akademik
 * Laporan class/grade reports (rep-perkuliahan, rep-absensi, rep-nilaikuliah,
 * rep-nilaimhs, rep-distribusinilai). Produces logic-free view models so
 * Blade templates stay completely free of inline PHP blocks.
 */
class AcademicClassReportService
{
    public function __construct(
        public readonly LectureClassService $classService,
        public readonly LectureClassBatchService $batchService,
        public readonly LectureMonitoringService $monitoringService,
        public readonly CurriculumGradeScaleService $gradeScaleService,
    ) {}

    /**
     * Paper orientation options.
     *
     * @return array<string, string>
     */
    public static function paperSizeOptions(): array
    {
        return [
            'landscape' => __('academic.reports.common.orientations.landscape'),
            'portrait' => __('academic.reports.common.orientations.portrait'),
        ];
    }

    /**
     * Export format options (includes PDF when DomPDF is installed).
     *
     * @return array<string, string>
     */
    public static function formatOptions(): array
    {
        $options = [
            'html' => __('academic.reports.common.formats.html'),
        ];

        if (class_exists(Pdf::class)) {
            $options['pdf'] = __('academic.reports.common.formats.pdf');
        }

        $options['xlsx'] = __('academic.reports.common.formats.xlsx');

        return $options;
    }

    /**
     * Students-per-page pagination options for Daftar Hadir.
     *
     * @return array<string, string>
     */
    public static function studentsPerPageOptions(): array
    {
        $options = [];

        foreach ([5, 10, 15, 20, 25, 30, 40, 50] as $count) {
            $options[(string) $count] = __('academic.reports.attendance_sheet.per_page_option', ['count' => $count]);
        }

        return $options;
    }

    /**
     * Grade status filter options for Nilai Perkuliahan.
     *
     * @return array<string, string>
     */
    public static function gradeStatusOptions(): array
    {
        return [
            'all' => __('academic.reports.lecture_grades.grade_statuses.all'),
            'locked' => __('academic.reports.lecture_grades.grade_statuses.locked'),
            'unlocked' => __('academic.reports.lecture_grades.grade_statuses.unlocked'),
            'published' => __('academic.reports.lecture_grades.grade_statuses.published'),
            'hidden' => __('academic.reports.lecture_grades.grade_statuses.hidden'),
        ];
    }

    /**
     * Pass status filter options for Nilai Perkuliahan.
     *
     * @return array<string, string>
     */
    public static function passStatusOptions(): array
    {
        return [
            'all' => __('academic.reports.lecture_grades.pass_statuses.all'),
            'passed' => __('academic.reports.lecture_grades.pass_statuses.passed'),
            'failed' => __('academic.reports.lecture_grades.pass_statuses.failed'),
        ];
    }

    /**
     * Filled grade filter options for Distribusi Nilai.
     *
     * @return array<string, string>
     */
    public static function filledGradeOptions(): array
    {
        return [
            '' => __('academic.reports.common.placeholders.all'),
            'filled' => __('academic.reports.grade_distribution.filled_statuses.filled'),
            'empty' => __('academic.reports.grade_distribution.filled_statuses.empty'),
        ];
    }

    /**
     * Grade lock filter options for Distribusi Nilai.
     *
     * @return array<string, string>
     */
    public static function lockGradeOptions(): array
    {
        return [
            '' => __('academic.reports.common.placeholders.all'),
            'locked' => __('academic.reports.grade_distribution.lock_statuses.locked'),
            'unlocked' => __('academic.reports.grade_distribution.lock_statuses.unlocked'),
        ];
    }

    /**
     * Distinct class name options from lecture_classes scoped by optional period and unit.
     *
     * @return array<string, string>
     */
    public function getClassNameOptions(?int $periodId = null, ?string $unitKey = null): array
    {
        $query = LectureClass::query();

        if ($periodId !== null) {
            $query->where('ref_academic_period_id', $periodId);
        }

        if (filled($unitKey)) {
            $programIds = $this->batchService->resolveLeafStudyProgramIdsForUnitKey((string) $unitKey);
            if ($programIds === []) {
                return [];
            }
            $query->whereIn('study_program_id', $programIds);
        }

        return $query
            ->select('name')
            ->distinct()
            ->orderBy('name')
            ->pluck('name', 'name')
            ->mapWithKeys(static fn (mixed $name): array => [(string) $name => (string) $name])
            ->all();
    }

    /**
     * Searchable lecture class select options scoped by optional period, unit, lecturer, and system.
     *
     * @return array<int, string>
     */
    public function getLectureClassSelectOptions(
        ?int $periodId = null,
        ?string $unitKey = null,
        ?int $lecturerId = null,
        ?int $lectureSystemId = null,
    ): array {
        $query = LectureClass::query()->with(['course', 'studyProgram']);

        if ($periodId !== null) {
            $query->where('ref_academic_period_id', $periodId);
        }

        if (filled($unitKey)) {
            $programIds = $this->batchService->resolveLeafStudyProgramIdsForUnitKey((string) $unitKey);
            if ($programIds === []) {
                return [];
            }
            $query->whereIn('study_program_id', $programIds);
        }

        if ($lecturerId !== null) {
            $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
        }

        if ($lectureSystemId !== null) {
            $query->where('lecture_system_id', $lectureSystemId);
        }

        return $query
            ->orderBy('course_id')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (LectureClass $class): array => [
                (int) $class->getKey() => sprintf(
                    '%s - %s (%s)',
                    (string) ($class->course?->code ?? '-'),
                    (string) ($class->course?->name ?? '-'),
                    (string) $class->name,
                ),
            ])
            ->all();
    }

    /**
     * Lecturer options optionally scoped to classes in the selected period and unit.
     *
     * @return array<int, string>
     */
    public function getLecturerOptionsForScope(?int $periodId = null, ?string $unitKey = null): array
    {
        if ($periodId === null && blank($unitKey)) {
            return $this->classService->getEmployeeOptions();
        }

        $classQuery = LectureClass::query();
        if ($periodId !== null) {
            $classQuery->where('ref_academic_period_id', $periodId);
        }
        if (filled($unitKey)) {
            $programIds = $this->batchService->resolveLeafStudyProgramIdsForUnitKey((string) $unitKey);
            if ($programIds === []) {
                return [];
            }
            $classQuery->whereIn('study_program_id', $programIds);
        }

        $employeeIds = LectureClassLecturer::query()
            ->whereIn('lecture_class_id', $classQuery->select('id'))
            ->distinct()
            ->pluck('employee_id')
            ->all();

        if ($employeeIds === []) {
            return $this->classService->getEmployeeOptions();
        }

        return Employee::query()
            ->withoutUnitScope()
            ->whereIn('id', $employeeIds)
            ->orderBy('full_name')
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->classService->formatEmployeeLabel($employee),
            ])
            ->all();
    }

    /**
     * Build shared University KOP letterhead metadata including embedded logo data URI
     * compatible with both HTML print and DomPDF rendering, plus WIB timestamp.
     *
     * @return array{
     *     institution_name: string,
     *     subtitle: string,
     *     address: string,
     *     contact: string,
     *     logo_src: ?string,
     *     signatory_name: string,
     *     signatory_title: string,
     *     signatory_id: string,
     *     printed_by: string,
     *     printed_at: string
     * }
     */
    public function buildKopHeader(): array
    {
        /** @var CampusSettings $campus */
        $campus = app(CampusSettings::class);
        $logoSrc = null;

        if (filled($campus->logo_path) && Storage::disk('public')->exists($campus->logo_path)) {
            $absolute = Storage::disk('public')->path($campus->logo_path);
            if (is_readable($absolute)) {
                $mime = mime_content_type($absolute) ?: 'image/png';
                $raw = file_get_contents($absolute);
                if (is_string($raw) && $raw !== '') {
                    $logoSrc = 'data:'.$mime.';base64,'.base64_encode($raw);
                }
            }
        }

        $user = Auth::user();
        $printedBy = $user instanceof User ? (string) $user->name : '-';
        $printedAt = now('Asia/Jakarta')
            ->locale(app()->getLocale())
            ->translatedFormat('j F Y, H:i').' WIB';

        return [
            'institution_name' => (string) ($campus->letterhead_title ?: $campus->institution_name),
            'subtitle' => (string) ($campus->letterhead_subtitle ?: $campus->foundation_name ?: ''),
            'address' => (string) ($campus->address ?: ''),
            'contact' => implode(' · ', array_filter([$campus->phone, $campus->email, $campus->website])),
            'logo_src' => $logoSrc,
            'signatory_name' => (string) ($campus->signatory_name ?: ''),
            'signatory_title' => (string) ($campus->signatory_title ?: ''),
            'signatory_id' => (string) ($campus->signatory_id_number ?: ''),
            'printed_by' => $printedBy,
            'printed_at' => $printedAt,
        ];
    }

    /**
     * Build payload for Laporan > Perkuliahan > Pelaksanaan Perkuliahan (rep-perkuliahan).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLectureExecutionData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->classService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->classService->resolveDefaultProdiFilterKey();
        $className = filled($filters['class_name'] ?? null) ? trim((string) $filters['class_name']) : null;
        $distributedUnit = filled($filters['distributed_unit'] ?? null) ? (string) $filters['distributed_unit'] : null;
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $startDate = filled($filters['start_date'] ?? null) ? (string) $filters['start_date'] : null;
        $endDate = filled($filters['end_date'] ?? null) ? (string) $filters['end_date'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $showTime = filter_var($filters['show_time'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $blankTopic = filter_var($filters['blank_topic'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $useSignature = filter_var($filters['use_signature'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $orientation = $this->normalizeOrientation($filters['orientation'] ?? 'landscape');
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $query = $this->baseClassQuery($periodId, $unitKey)
            ->with(['academicPeriod', 'studyProgram', 'course', 'lecturers.employee', 'weeklySchedules', 'sessions.room', 'sessions.meetingType']);

        if ($className !== null) {
            $query->where('name', $className);
        }

        if ($distributedUnit !== null) {
            $this->classService->applyProdiSebaranFilter($query, $distributedUnit);
        }

        if ($lectureClassId !== null) {
            $query->whereKey($lectureClassId);
        }

        if ($lecturerId !== null) {
            $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
        }

        $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
        $statusLabels = $this->sessionStatusLabels();

        $formattedClasses = [];
        $excelRows = [];

        foreach ($classes as $class) {
            $sessions = $class->sessions->filter(static function (LectureClassSession $session) use ($startDate, $endDate): bool {
                $dateStr = $session->session_date?->toDateString();
                if ($dateStr === null) {
                    return true;
                }
                if ($startDate !== null && $dateStr < $startDate) {
                    return false;
                }
                if ($endDate !== null && $dateStr > $endDate) {
                    return false;
                }

                return true;
            })->values();

            $sessionRows = [];
            if ($sessions->isNotEmpty()) {
                foreach ($sessions as $session) {
                    $timeDisplay = substr((string) $session->start_time, 0, 5).' - '.substr((string) $session->end_time, 0, 5);
                    $statusLabel = $statusLabels[(string) $session->status] ?? (string) $session->status;
                    $dateDisplay = $session->session_date?->format('d-m-Y') ?? '-';
                    $roomName = (string) ($session->room?->name ?? '-');
                    $meetingName = (string) ($session->meetingType?->name ?? '-');

                    $sessionRows[] = [
                        'session_number' => (int) $session->session_number,
                        'date' => $dateDisplay,
                        'time' => $timeDisplay,
                        'room' => $roomName,
                        'meeting_type' => $meetingName,
                        'topic' => $blankTopic ? '' : '-',
                        'status' => $statusLabel,
                    ];

                    $excelRows[] = [
                        (string) ($class->studyProgram?->formatted_name ?? '-'),
                        (string) ($class->course?->code ?? '-'),
                        (string) ($class->course?->name ?? '-'),
                        (string) $class->name,
                        (string) $session->session_number,
                        $dateDisplay,
                        $showTime ? $timeDisplay : '-',
                        $roomName,
                        $meetingName,
                        $statusLabel,
                    ];
                }
            } else {
                $target = max(1, min(16, (int) ($class->meeting_count ?: 16)));
                for ($i = 1; $i <= $target; $i++) {
                    $sessionRows[] = [
                        'session_number' => $i,
                        'date' => '',
                        'time' => '',
                        'room' => '',
                        'meeting_type' => '',
                        'topic' => '',
                        'status' => $blankTopic ? '' : $statusLabels[LectureClassSession::STATUS_SCHEDULED],
                    ];
                }
            }

            $lecturerSignatures = $class->lecturers->map(function (LectureClassLecturer $item): array {
                $employee = $item->employee;
                $sigSrc = null;
                if ($employee !== null && filled($employee->signature_path) && Storage::disk('public')->exists($employee->signature_path)) {
                    $abs = Storage::disk('public')->path($employee->signature_path);
                    if (is_readable($abs)) {
                        $mime = mime_content_type($abs) ?: 'image/png';
                        $raw = file_get_contents($abs);
                        if (is_string($raw) && $raw !== '') {
                            $sigSrc = 'data:'.$mime.';base64,'.base64_encode($raw);
                        }
                    }
                }

                return [
                    'name' => $employee?->full_name_with_titles ?? '-',
                    'nip' => (string) ($employee?->nip ?: $employee?->nidn ?: '-'),
                    'signature_src' => $sigSrc,
                ];
            })->all();

            $formattedClasses[] = [
                'period' => (string) ($class->academicPeriod?->name ?? '-'),
                'study_program' => (string) ($class->studyProgram?->formatted_name ?? '-'),
                'course' => $class->course_display_label,
                'class_name' => (string) $class->name,
                'credits' => LectureClassService::formatSksNumber($class->effective_credits),
                'lecturers' => str_replace("\n", ', ', $class->lecturer_names_summary),
                'schedule' => str_replace("\n", '; ', $this->classService->formatWeeklySchedules($class)),
                'sessions' => $sessionRows,
                'signatures' => $lecturerSignatures,
            ];
        }

        return [
            'title' => __('academic.reports.class_journal.report_title'),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'kop' => $this->buildKopHeader(),
            'show_time' => $showTime,
            'blank_topic' => $blankTopic,
            'use_signature' => $useSignature,
            'meta' => [
                'period' => $this->resolvePeriodName($periodId),
                'unit' => $this->monitoringService->resolveUnitLabel($unitKey),
            ],
            'classes' => $formattedClasses,
            'excel_headers' => [
                __('academic.reports.common.columns.study_program'),
                __('academic.reports.common.columns.course_code'),
                __('academic.reports.common.columns.course_name'),
                __('academic.reports.common.columns.class'),
                __('academic.reports.class_journal.columns.meeting'),
                __('academic.reports.class_journal.columns.date'),
                __('academic.reports.class_journal.columns.time'),
                __('academic.reports.class_journal.columns.room'),
                __('academic.reports.class_journal.columns.meeting_type'),
                __('academic.reports.class_journal.columns.status'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'pelaksanaan-perkuliahan',
        ];
    }

    /**
     * Build payload for Laporan > Mahasiswa > Daftar Hadir (rep-absensi).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAttendanceSheetData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->classService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->classService->resolveDefaultProdiFilterKey();
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $lectureClassId = is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null;
        $perPage = max(5, min(50, (int) ($filters['per_page'] ?? 5)));
        $useApproval = filter_var($filters['use_approval'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $printDateRaw = filled($filters['print_date'] ?? null) ? (string) $filters['print_date'] : now()->toDateString();
        $printDateLabel = Carbon::parse($printDateRaw)->locale(app()->getLocale())->translatedFormat('j F Y');
        $orientation = $this->normalizeOrientation($filters['orientation'] ?? 'landscape');
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $query = $this->baseClassQuery($periodId, $unitKey)
            ->with(['academicPeriod', 'studyProgram', 'course', 'lecturers.employee', 'weeklySchedules']);

        if ($lecturerId !== null) {
            $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
        }

        if ($lectureClassId !== null) {
            $query->whereKey($lectureClassId);
        }

        $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

        $formattedClasses = [];
        $excelRows = [];

        foreach ($classes as $class) {
            $meetingCount = max(1, min(20, (int) ($class->meeting_count ?: 16)));
            $meetingNumbers = range(1, $meetingCount);
            $blankRowNumbers = range(1, $perPage);
            $primaryLecturer = $class->lecturers->first()?->employee;

            $formattedClasses[] = [
                'period' => (string) ($class->academicPeriod?->name ?? '-'),
                'study_program' => (string) ($class->studyProgram?->formatted_name ?? '-'),
                'course' => $class->course_display_label,
                'class_name' => (string) $class->name,
                'lecturers' => str_replace("\n", ', ', $class->lecturer_names_summary),
                'schedule' => str_replace("\n", '; ', $this->classService->formatWeeklySchedules($class)),
                'meeting_numbers' => $meetingNumbers,
                'meeting_count' => $meetingCount,
                'blank_rows' => $blankRowNumbers,
                'primary_lecturer_name' => $primaryLecturer?->full_name_with_titles ?? '-',
                'primary_lecturer_nip' => (string) ($primaryLecturer?->nip ?: $primaryLecturer?->nidn ?: '-'),
            ];

            $excelRows[] = [
                (string) ($class->studyProgram?->formatted_name ?? '-'),
                (string) ($class->course?->code ?? '-'),
                (string) ($class->course?->name ?? '-'),
                (string) $class->name,
                str_replace("\n", ', ', $class->lecturer_names_summary),
                (string) $meetingCount,
                (string) $class->enrolled_count,
            ];
        }

        return [
            'title' => __('academic.reports.attendance_sheet.report_title'),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'kop' => $this->buildKopHeader(),
            'use_approval' => $useApproval,
            'print_date_label' => $printDateLabel,
            'per_page' => $perPage,
            'no_enrollment_notice' => __('academic.reports.common.no_student_enrollment_notice'),
            'meta' => [
                'period' => $this->resolvePeriodName($periodId),
                'unit' => $this->monitoringService->resolveUnitLabel($unitKey),
            ],
            'classes' => $formattedClasses,
            'excel_headers' => [
                __('academic.reports.common.columns.study_program'),
                __('academic.reports.common.columns.course_code'),
                __('academic.reports.common.columns.course_name'),
                __('academic.reports.common.columns.class'),
                __('academic.reports.common.columns.lecturers'),
                __('academic.reports.attendance_sheet.columns.meeting_count'),
                __('academic.reports.common.columns.enrolled'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'daftar-hadir',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Cetak Nilai Perkuliahan (rep-nilaikuliah)
     * matching LAPORAN NILAI PERKULIAHAN MAHASISWA with real lecture_class_enrollments data.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLectureGradesData(array $filters): array
    {
        $lectureClassId = is_numeric($filters['class_id'] ?? null)
            ? (int) $filters['class_id']
            : (is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null);
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : ($lectureClassId !== null ? null : $this->classService->resolveDefaultAcademicPeriodId());
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : ($lectureClassId !== null ? null : $this->classService->resolveDefaultProdiFilterKey());
        $studentClassId = is_numeric($filters['student_class_id'] ?? null) ? (int) $filters['student_class_id'] : null;
        $gradeStatus = (string) ($filters['grade_status'] ?? 'all');
        $passStatus = (string) ($filters['pass_status'] ?? 'all');
        $useSignature = filter_var($filters['use_signature'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $orientation = $this->normalizeOrientation($filters['orientation'] ?? 'portrait');
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $query = $this->baseClassQuery($periodId, $unitKey)
            ->with([
                'academicPeriod',
                'studyProgram',
                'course',
                'studentClass',
                'lecturers.employee',
                'evaluationComponents.gradeElement',
                'enrollments',
            ]);

        if ($lectureClassId !== null) {
            $query->whereKey($lectureClassId);
        }

        if ($studentClassId !== null) {
            $query->where('student_class_id', $studentClassId);
        }

        $query = match ($gradeStatus) {
            'locked' => $query->where('is_grade_locked', true),
            'unlocked' => $query->where('is_grade_locked', false),
            'published' => $query->where('is_grade_published', true),
            'hidden' => $query->where('is_grade_published', false),
            default => $query,
        };

        $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
        $printTimestamp = now('Asia/Jakarta')
            ->locale(app()->getLocale())
            ->translatedFormat('l, j F Y, H:i:s');

        $formattedClasses = [];
        $excelRows = [];

        foreach ($classes as $class) {
            $enrollments = $class->enrollments
                ->sortBy(static fn (LectureClassEnrollment $e): string => (string) $e->student_nim)
                ->values();

            if ($passStatus === 'passed') {
                $enrollments = $enrollments->filter(static fn (LectureClassEnrollment $e): bool => $e->is_passed === true)->values();
            } elseif ($passStatus === 'failed') {
                $enrollments = $enrollments->filter(static fn (LectureClassEnrollment $e): bool => $e->is_passed === false)->values();
            }

            $studentRows = [];
            foreach ($enrollments as $idx => $enrollment) {
                $scoreDisplay = $enrollment->final_score !== null
                    ? number_format((float) $enrollment->final_score, 2, '.', '')
                    : '-';
                $gradeDisplay = filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-';
                $passedSymbol = $enrollment->is_passed === true ? '✓' : '';
                $krsEditedLabel = (bool) ($enrollment->is_krs_edited ?? false)
                    ? __('academic.reports.lecture_grades.yes')
                    : '';

                $infoParts = [];
                if ($class->is_grade_locked) {
                    $infoParts[] = __('academic.class_data.class_grades.notes.krs_grade_locked');
                }
                if ((bool) ($enrollment->is_krs_edited ?? false)) {
                    $infoParts[] = __('academic.class_data.class_grades.notes.krs_edited');
                }
                if (filled($enrollment->notes)) {
                    $infoParts[] = (string) $enrollment->notes;
                }
                $infoDisplay = implode('; ', $infoParts);

                $studentRows[] = [
                    'no' => $idx + 1,
                    'nim' => (string) $enrollment->student_nim,
                    'name' => (string) $enrollment->student_name,
                    'score' => $scoreDisplay,
                    'grade' => $gradeDisplay,
                    'passed' => $passedSymbol,
                    'krs_edited' => $krsEditedLabel,
                    'info' => $infoDisplay,
                ];

                $excelRows[] = [
                    (string) ($idx + 1),
                    (string) ($class->course?->code ?? '-'),
                    (string) ($class->course?->name ?? '-'),
                    (string) $class->name,
                    (string) $enrollment->student_nim,
                    (string) $enrollment->student_name,
                    $scoreDisplay,
                    $gradeDisplay,
                    $passedSymbol !== '' ? __('academic.reports.student_grades.passed') : '',
                    $krsEditedLabel,
                    $infoDisplay,
                ];
            }

            $primaryLecturer = $class->lecturers->first()?->employee;
            $signatureSrc = null;
            if ($useSignature && $primaryLecturer instanceof Employee && filled($primaryLecturer->signature_path) && Storage::disk('public')->exists($primaryLecturer->signature_path)) {
                $abs = Storage::disk('public')->path($primaryLecturer->signature_path);
                if (is_readable($abs)) {
                    $mime = mime_content_type($abs) ?: 'image/png';
                    $raw = file_get_contents($abs);
                    if (is_string($raw) && $raw !== '') {
                        $signatureSrc = 'data:'.$mime.';base64,'.base64_encode($raw);
                    }
                }
            }

            $program = $class->studyProgram;
            $programTitle = $program !== null
                ? trim(sprintf('%s %s', (string) ($program->degree_level ?? ''), (string) ($program->name ?? '')))
                : '-';

            $formattedClasses[] = [
                'period' => (string) ($class->academicPeriod?->name ?? '-'),
                'program_title' => $programTitle,
                'course_code' => (string) ($class->course?->code ?? '-'),
                'course_name' => (string) ($class->course?->name ?? '-'),
                'class_name' => (string) $class->name,
                'student_class' => (string) ($class->studentClass?->name ?? '-'),
                'credits' => LectureClassService::formatSksNumber($class->effective_credits),
                'primary_lecturer_name' => $primaryLecturer?->full_name_with_titles ?? '-',
                'primary_lecturer_nip' => (string) ($primaryLecturer?->nip ?: $primaryLecturer?->nidn ?: '-'),
                'signature_src' => $signatureSrc,
                'students' => $studentRows,
            ];
        }

        return [
            'title' => __('academic.reports.lecture_grades.report_title'),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'kop' => $this->buildKopHeader(),
            'use_signature' => $useSignature,
            'print_timestamp' => $printTimestamp,
            'back_url' => $lectureClassId !== null
                ? LectureClassResource::getUrl('grades', ['record' => $lectureClassId], panel: 'academic')
                : LectureClassResource::getUrl('index', panel: 'academic'),
            'meta' => [
                'period' => $this->resolvePeriodName($periodId),
                'unit' => $unitKey !== null ? $this->monitoringService->resolveUnitLabel($unitKey) : '-',
                'grade_status' => self::gradeStatusOptions()[$gradeStatus] ?? self::gradeStatusOptions()['all'],
                'pass_status' => self::passStatusOptions()[$passStatus] ?? self::passStatusOptions()['all'],
                'student_class' => $studentClassId !== null
                    ? (string) (RefClassSection::query()->whereKey($studentClassId)->value('name') ?? '-')
                    : __('academic.reports.common.placeholders.all'),
            ],
            'classes' => $formattedClasses,
            'empty_grades_notice' => __('academic.reports.common.no_student_grades_notice'),
            'excel_headers' => [
                __('academic.reports.lecture_grades.columns.no'),
                __('academic.reports.common.columns.course_code'),
                __('academic.reports.common.columns.course_name'),
                __('academic.reports.common.columns.class'),
                __('academic.reports.lecture_grades.columns.nim'),
                __('academic.reports.lecture_grades.columns.student_name'),
                __('academic.reports.lecture_grades.columns.score'),
                __('academic.reports.lecture_grades.columns.grade'),
                __('academic.reports.lecture_grades.columns.passed'),
                __('academic.reports.lecture_grades.columns.krs_edited'),
                __('academic.reports.lecture_grades.columns.info'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'nilai-perkuliahan',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Nilai Mahasiswa (rep-nilaimhs)
     * matching LAPORAN DAFTAR NILAI MAHASISWA with real lecture_class_enrollments data.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStudentGradesData(array $filters): array
    {
        $lectureClassId = is_numeric($filters['class_id'] ?? null)
            ? (int) $filters['class_id']
            : (is_numeric($filters['lecture_class_id'] ?? null) ? (int) $filters['lecture_class_id'] : null);
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : ($lectureClassId !== null ? null : $this->classService->resolveDefaultAcademicPeriodId());
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : ($lectureClassId !== null ? null : $this->classService->resolveDefaultProdiFilterKey());
        $lectureSystemId = is_numeric($filters['lecture_system_id'] ?? null) ? (int) $filters['lecture_system_id'] : null;
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $orientation = $this->normalizeOrientation($filters['orientation'] ?? 'portrait');
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $query = $this->baseClassQuery($periodId, $unitKey)
            ->with(['academicPeriod', 'studyProgram', 'course', 'lectureSystem', 'lecturers.employee', 'enrollments']);

        if ($lectureSystemId !== null) {
            $query->where('lecture_system_id', $lectureSystemId);
        }

        if ($lectureClassId !== null) {
            $query->whereKey($lectureClassId);
        }

        if ($lecturerId !== null) {
            $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
        }

        $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();

        $formattedClasses = [];
        $excelRows = [];

        foreach ($classes as $class) {
            $courseCode = (string) ($class->course?->code ?? '-');
            $courseName = (string) ($class->course?->name ?? '-');
            $courseLabel = sprintf('%s - %s', $courseCode, $courseName);
            $lecturers = str_replace("\n", ', ', $class->lecturer_names_summary);
            $program = $class->studyProgram;
            $programTitle = $program !== null
                ? trim(sprintf('%s %s', (string) ($program->degree_level ?? ''), (string) ($program->name ?? '')))
                : '-';

            $enrollments = $class->enrollments
                ->sortBy(static fn (LectureClassEnrollment $e): string => (string) $e->student_nim)
                ->values();

            $studentRows = [];
            foreach ($enrollments as $idx => $enrollment) {
                $scoreDisplay = $enrollment->final_score !== null
                    ? number_format((float) $enrollment->final_score, 2, '.', '')
                    : '-';
                $pointDisplay = $enrollment->grade_point !== null
                    ? number_format((float) $enrollment->grade_point, 2, '.', '')
                    : '-';
                $letterDisplay = filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-';

                $noteParts = [];
                if ($enrollment->is_passed === true) {
                    $noteParts[] = __('academic.reports.student_grades.passed');
                } elseif ($enrollment->is_passed === false) {
                    $noteParts[] = __('academic.reports.student_grades.failed');
                }
                if (filled($enrollment->notes)) {
                    $noteParts[] = (string) $enrollment->notes;
                }
                $noteDisplay = implode('; ', $noteParts);

                $studentRows[] = [
                    'no' => $idx + 1,
                    'nim' => (string) $enrollment->student_nim,
                    'name' => (string) $enrollment->student_name,
                    'score' => $scoreDisplay,
                    'grade_point' => $pointDisplay,
                    'grade_letter' => $letterDisplay,
                    'notes' => $noteDisplay,
                ];

                $excelRows[] = [
                    (string) ($idx + 1),
                    $courseCode,
                    $courseName,
                    (string) $class->name,
                    (string) $enrollment->student_nim,
                    (string) $enrollment->student_name,
                    $scoreDisplay,
                    $pointDisplay,
                    $letterDisplay,
                    $noteDisplay,
                ];
            }

            $formattedClasses[] = [
                'period' => (string) ($class->academicPeriod?->name ?? '-'),
                'program_title' => $programTitle,
                'course_label' => $courseLabel,
                'lecturers' => $lecturers,
                'class_name' => (string) $class->name,
                'lecture_system' => (string) ($class->lectureSystem?->name ?? '-'),
                'students' => $studentRows,
            ];
        }

        return [
            'title' => __('academic.reports.student_grades.report_title'),
            'orientation' => $orientation,
            'use_kop' => $useKop,
            'kop' => $this->buildKopHeader(),
            'back_url' => $lectureClassId !== null
                ? LectureClassResource::getUrl('grades', ['record' => $lectureClassId], panel: 'academic')
                : LectureClassResource::getUrl('index', panel: 'academic'),
            'meta' => [
                'period' => $this->resolvePeriodName($periodId),
                'unit' => $unitKey !== null ? $this->monitoringService->resolveUnitLabel($unitKey) : '-',
                'lecture_system' => $lectureSystemId !== null
                    ? (string) (RefLearningSystem::query()->whereKey($lectureSystemId)->value('name') ?? '-')
                    : __('academic.monitoring.lectures.filters.all_lecture_systems'),
            ],
            'classes' => $formattedClasses,
            'empty_grades_notice' => __('academic.reports.common.no_student_grades_notice'),
            'excel_headers' => [
                __('academic.reports.student_grades.columns.no'),
                __('academic.reports.common.columns.course_code'),
                __('academic.reports.common.columns.course_name'),
                __('academic.reports.common.columns.class'),
                __('academic.reports.student_grades.columns.nim'),
                __('academic.reports.student_grades.columns.name'),
                __('academic.reports.student_grades.columns.score'),
                __('academic.reports.student_grades.columns.grade_point'),
                __('academic.reports.student_grades.columns.grade_letter'),
                __('academic.reports.student_grades.columns.notes'),
            ],
            'excel_rows' => $excelRows,
            'filename_slug' => 'nilai-mahasiswa',
        ];
    }

    /**
     * Build payload for Laporan > Nilai > Distribusi Nilai (rep-distribusinilai).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildGradeDistributionData(array $filters): array
    {
        $periodId = is_numeric($filters['period_id'] ?? null)
            ? (int) $filters['period_id']
            : $this->classService->resolveDefaultAcademicPeriodId();
        $unitKey = filled($filters['unit'] ?? null)
            ? (string) $filters['unit']
            : $this->classService->resolveDefaultProdiFilterKey();
        $lecturerId = is_numeric($filters['lecturer_id'] ?? null) ? (int) $filters['lecturer_id'] : null;
        $filledStatus = (string) ($filters['filled_status'] ?? '');
        $lockStatus = (string) ($filters['lock_status'] ?? '');
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $query = $this->baseClassQuery($periodId, $unitKey)
            ->with(['studyProgram', 'course', 'lecturers.employee']);

        if ($lecturerId !== null) {
            $query->whereHas('lecturers', static fn (Builder $q): Builder => $q->where('employee_id', $lecturerId));
        }

        if ($lockStatus === 'locked') {
            $query->where('is_grade_locked', true);
        } elseif ($lockStatus === 'unlocked') {
            $query->where('is_grade_locked', false);
        }

        if ($filledStatus === 'filled') {
            $query->whereNotNull('grades_recalculated_at');
        } elseif ($filledStatus === 'empty') {
            $query->whereNull('grades_recalculated_at');
        }

        $classes = $query->orderBy('study_program_id')->orderBy('course_id')->orderBy('name')->get();
        $gradeLetters = $this->resolveGradeLettersForClasses($classes, $periodId);

        $rows = [];
        $excelRows = [];

        foreach ($classes as $index => $class) {
            $prodi = (string) ($class->studyProgram?->formatted_name ?? '-');
            $courseCode = (string) ($class->course?->code ?? '-');
            $courseName = (string) ($class->course?->name ?? '-');
            $lecturers = str_replace("\n", ', ', $class->lecturer_names_summary);
            $lockedText = $class->is_grade_locked
                ? __('academic.class_data.lecture_classes.grade_lock_status.locked')
                : __('academic.class_data.lecture_classes.grade_lock_status.unlocked');

            $counts = [];
            foreach ($gradeLetters as $letter) {
                $counts[$letter] = 0;
            }

            $rows[] = [
                'number' => $index + 1,
                'study_program' => $prodi,
                'course_code' => $courseCode,
                'course_name' => $courseName,
                'class_name' => (string) $class->name,
                'lecturers' => $lecturers,
                'enrolled' => (int) $class->enrolled_count,
                'filled' => 0,
                'locked' => $lockedText,
                'counts' => $counts,
            ];

            $excelRow = [
                (string) ($index + 1),
                $prodi,
                $courseCode,
                $courseName,
                (string) $class->name,
                $lecturers,
                (string) $class->enrolled_count,
                '0',
                $lockedText,
            ];
            foreach ($gradeLetters as $letter) {
                $excelRow[] = '0';
            }
            $excelRows[] = $excelRow;
        }

        $excelHeaders = array_merge([
            __('class_batch.number'),
            __('academic.reports.common.columns.study_program'),
            __('academic.reports.common.columns.course_code'),
            __('academic.reports.common.columns.course_name'),
            __('academic.reports.common.columns.class'),
            __('academic.reports.common.columns.lecturers'),
            __('academic.class_data.lecture_classes.columns.enrolled'),
            __('academic.reports.grade_distribution.columns.filled'),
            __('academic.reports.grade_distribution.columns.locked'),
        ], $gradeLetters);

        return [
            'title' => __('academic.reports.grade_distribution.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->buildKopHeader(),
            'meta' => [
                'period' => $this->resolvePeriodName($periodId),
                'unit' => $this->monitoringService->resolveUnitLabel($unitKey),
            ],
            'grade_letters' => $gradeLetters,
            'rows' => $rows,
            'excel_headers' => $excelHeaders,
            'excel_rows' => $excelRows,
            'filename_slug' => 'distribusi-nilai',
        ];
    }

    /**
     * Stream an .xlsx export using PhpOffice\PhpSpreadsheet with solid #E6F2F8 header
     * and thin #18181B borders.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function streamExcelExport(string $title, array $headers, array $rows, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\\/?*:\\[\\]]/', '', $title) ?: 'Laporan', 0, 31));

        $lastCol = Coordinate::stringFromColumnIndex(max(1, count($headers)));
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headerRow = 3;
        foreach ($headers as $offset => $header) {
            $col = Coordinate::stringFromColumnIndex($offset + 1);
            $sheet->setCellValue($col.$headerRow, $header);
            $sheet->getColumnDimension($col)->setWidth(min(40, max(14, mb_strlen($header) + 6)));
            $style = $sheet->getStyle($col.$headerRow);
            $style->getFont()->setBold(true)->getColor()->setRGB('18181B');
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F2F8');
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('18181B');
        }

        $rowNum = $headerRow;
        foreach ($rows as $row) {
            $rowNum++;
            foreach ($row as $offset => $value) {
                $col = Coordinate::stringFromColumnIndex($offset + 1);
                $sheet->setCellValueExplicit([$offset + 1, $rowNum], (string) $value, DataType::TYPE_STRING);
                $sheet->getStyle($col.$rowNum)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('18181B');
            }
        }

        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build a base LectureClass query scoped by period and hierarchical unit key.
     *
     * @return Builder<LectureClass>
     */
    private function baseClassQuery(?int $periodId, ?string $unitKey): Builder
    {
        $query = LectureClass::query();

        if ($periodId !== null) {
            $query->where('ref_academic_period_id', $periodId);
        }

        if (filled($unitKey)) {
            $programIds = $this->batchService->resolveLeafStudyProgramIdsForUnitKey((string) $unitKey);
            if ($programIds === []) {
                return $query->whereRaw('1 = 0');
            }
            $query->whereIn('study_program_id', $programIds);
        }

        return $query;
    }

    /**
     * Resolve dynamic grade letter columns via CurriculumGradeScaleService.
     *
     * @param  Collection<int, LectureClass>  $classes
     * @return list<string>
     */
    private function resolveGradeLettersForClasses(Collection $classes, ?int $periodId): array
    {
        /** @var LectureClass|null $first */
        $first = $classes->first();
        if ($first instanceof LectureClass) {
            $curriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $first->study_program_id)
                ->where('curriculum_year', (string) $first->curriculum_year)
                ->first();

            if ($curriculum instanceof StudyProgramCurriculum) {
                $resolved = $this->gradeScaleService->resolveScales($curriculum, $periodId);
                $letters = array_values(array_unique(array_filter(array_map(
                    static fn (array $item): string => trim((string) ($item['grade'] ?? '')),
                    $resolved['items'] ?? [],
                ))));
                if ($letters !== []) {
                    return $letters;
                }
            }
        }

        $defaults = $this->gradeScaleService->getUniversityDefaultScales();
        $letters = array_values(array_unique(array_filter(array_map(
            static fn (array $item): string => trim((string) ($item['grade'] ?? '')),
            $defaults,
        ))));

        return $letters !== [] ? $letters : ['A', 'B', 'C', 'D', 'E'];
    }

    /**
     * Resolve readable period name.
     */
    private function resolvePeriodName(?int $periodId): string
    {
        if ($periodId === null) {
            return '-';
        }

        return (string) (AcademicPeriod::query()->whereKey($periodId)->value('name') ?? '-');
    }

    /**
     * Normalize paper orientation to landscape or portrait.
     */
    private function normalizeOrientation(mixed $value): string
    {
        return strtolower((string) $value) === 'portrait' ? 'portrait' : 'landscape';
    }

    /**
     * Localized session status labels.
     *
     * @return array<string, string>
     */
    private function sessionStatusLabels(): array
    {
        return [
            LectureClassSession::STATUS_SCHEDULED => __('academic.reports.class_journal.session_statuses.scheduled'),
            LectureClassSession::STATUS_STARTED => __('academic.reports.class_journal.session_statuses.started'),
            LectureClassSession::STATUS_COMPLETED => __('academic.reports.class_journal.session_statuses.completed'),
            LectureClassSession::STATUS_RESCHEDULED => __('academic.reports.class_journal.session_statuses.rescheduled'),
        ];
    }
}
