<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Employee;
use App\Models\Academic\EvaluationResponse;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassGradeLog;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Academic\LectureClassStudentScoreLog;
use App\Models\Academic\LectureMonitoringSnapshot;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Shared read-only aggregation and snapshot service for SIM Akademik
 * Monitoring > Perkuliahan (/academic/monitoring-perkuliahan).
 *
 * Powers all 5 tabs (perkuliahan, penilaian, pertemuankelas, keaktifandosen,
 * kuesionerdosen) using live academic tables with SQLite + MySQL Schema guards,
 * plus backward-compatible snapshot/print helpers for existing consumers.
 */
class LectureMonitoringService
{
    public const TAB_PERKULIAHAN = 'perkuliahan';

    public const TAB_PENILAIAN = 'penilaian';

    public const TAB_PERTEMUAN_KELAS = 'pertemuankelas';

    public const TAB_KEAKTIFAN_DOSEN = 'keaktifandosen';

    public const TAB_KUESIONER_DOSEN = 'kuesionerdosen';

    /**
     * Request-scoped memoized schema table existence cache.
     *
     * @var array<string, bool>
     */
    private array $tableExistsCache = [];

    /**
     * Request-scoped memoized schema column existence cache.
     *
     * @var array<string, bool>
     */
    private array $columnExistsCache = [];

    /**
     * Request-scoped memoized scope bundle cache keyed by normalized filter signature.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $scopeBundleCache = [];

    /**
     * Request-scoped memoized questionnaire rows cache keyed by normalized filter signature.
     *
     * @var array<string, list<array<string, mixed>>>
     */
    private array $questionnaireRowsCache = [];

    public function __construct(
        public readonly LectureClassBatchService $batchService,
        public readonly LectureClassService $classService,
        public readonly StudyProgramSettingService $unitSettingService,
    ) {}

    /**
     * Clear in-memory request caches after filter changes.
     */
    public function clearMemoCache(): void
    {
        $this->scopeBundleCache = [];
        $this->questionnaireRowsCache = [];
    }

    /**
     * Normalize tab identifier (including legacy aliases) into one of the 5 canonical keys.
     */
    public function normalizeTab(?string $tab): string
    {
        $key = strtolower(trim((string) $tab));

        return match ($key) {
            'penilaian', 'grading' => self::TAB_PENILAIAN,
            'pertemuankelas', 'meetings', 'pertemuan' => self::TAB_PERTEMUAN_KELAS,
            'keaktifandosen', 'lecturers', 'dosen' => self::TAB_KEAKTIFAN_DOSEN,
            'kuesionerdosen', 'questionnaires', 'kuesioner', 'edom' => self::TAB_KUESIONER_DOSEN,
            default => self::TAB_PERKULIAHAN,
        };
    }

    /**
     * Resolve banner heading metadata (period name, active unit label, and status line).
     *
     * @param  array<string, mixed>  $filters
     * @return array{period_name: string, unit_label: string, status_text: string, subtitle: string}
     */
    public function resolveBannerMeta(string $tab, array $filters): array
    {
        $normalizedTab = $this->normalizeTab($tab);
        $normalizedFilters = $this->normalizeFilters($filters);

        $period = $normalizedFilters['period_id'] !== null && $this->hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($normalizedFilters['period_id'])
            : null;
        $periodName = $period instanceof AcademicPeriod ? (string) $period->name : '-';
        $unitLabel = $this->resolveUnitLabel($normalizedFilters['unit_key']);

        if ($normalizedTab === self::TAB_KUESIONER_DOSEN && $this->buildQuestionnaireRows($normalizedFilters) === []) {
            $statusText = __('lecture_monitoring.banner.status_empty_questionnaire');
        } else {
            $statusText = __('lecture_monitoring.banner.status_live', [
                'time' => now()->locale(app()->getLocale())->translatedFormat('j F Y, H:i'),
            ]);
        }

        return [
            'period_name' => $periodName,
            'unit_label' => $unitLabel,
            'status_text' => $statusText,
            'subtitle' => __('lecture_monitoring.banner.subtitle', [
                'period' => $periodName,
                'unit' => $unitLabel,
                'status' => $statusText,
            ]),
        ];
    }

    /**
     * Return dynamic summary KPI cards tailored for the active monitoring tab.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{key: string, label: string, value: string, color: string, icon: string}>
     */
    public function getTabSummaryKpis(string $tab, array $filters): array
    {
        $normalizedTab = $this->normalizeTab($tab);
        $normalizedFilters = $this->normalizeFilters($filters);

        return match ($normalizedTab) {
            self::TAB_PENILAIAN => $this->buildGradingKpis($normalizedFilters),
            self::TAB_PERTEMUAN_KELAS => $this->buildClassMeetingKpis($normalizedFilters),
            self::TAB_KEAKTIFAN_DOSEN => $this->buildLecturerActivityKpis($normalizedFilters),
            self::TAB_KUESIONER_DOSEN => $this->buildQuestionnaireKpis($normalizedFilters),
            default => $this->buildLectureKpis($normalizedFilters),
        };
    }

    /**
     * Return the top University / active unit summary row for Tabs 1 & 2 (null for Tabs 3-5).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>|null
     */
    public function getInstitutionSummaryRow(string $tab, array $filters): ?array
    {
        $normalizedTab = $this->normalizeTab($tab);

        if (! in_array($normalizedTab, [self::TAB_PERKULIAHAN, self::TAB_PENILAIAN], true)) {
            return null;
        }

        $normalizedFilters = $this->normalizeFilters($filters);
        $bundle = $this->getScopeBundle($normalizedFilters);
        $unitLabel = $this->resolveUnitLabel($normalizedFilters['unit_key']);

        if ($normalizedTab === self::TAB_PERKULIAHAN) {
            $totals = $bundle['lecture_totals'];
            $recordedPct = (float) $totals['attendance_recorded_pct'];
            $onTimePct = (float) $totals['attendance_on_time_pct'];

            return [
                'tab' => self::TAB_PERKULIAHAN,
                'unit_label' => $unitLabel,
                'score_display' => '-',
                'class_count' => (int) $totals['class_count'],
                'scheduled_sessions' => (int) $totals['scheduled_sessions'],
                'completed_sessions' => (int) $totals['completed_sessions'],
                'manual_completed_sessions' => (int) $totals['manual_completed_sessions'],
                'edlink_completed_sessions' => (int) $totals['edlink_completed_sessions'],
                'attendance_recorded_pct' => $recordedPct,
                'attendance_recorded_label' => $this->formatPercent($recordedPct),
                'attendance_recorded_color' => $this->resolvePercentageColor($recordedPct),
                'attendance_on_time_pct' => $onTimePct,
                'attendance_on_time_label' => $this->formatPercent($onTimePct),
                'attendance_on_time_color' => $this->resolvePercentageColor($onTimePct),
            ];
        }

        $totals = $bundle['grading_totals'];
        $lockedPct = (float) $totals['locked_pct'];
        $gradedPct = (float) $totals['graded_krs_pct'];
        $editedPct = (float) $totals['edited_after_lock_pct'];
        $onTimePct = (float) $totals['on_time_pct'];

        return [
            'tab' => self::TAB_PENILAIAN,
            'unit_label' => $unitLabel,
            'score_display' => '-',
            'class_count' => (int) $totals['class_count'],
            'locked_pct' => $lockedPct,
            'locked_pct_label' => $this->formatPercent($lockedPct),
            'locked_pct_color' => $this->resolvePercentageColor($lockedPct),
            'total_krs' => (int) $totals['total_krs'],
            'graded_krs_pct' => $gradedPct,
            'graded_krs_pct_label' => $this->formatPercent($gradedPct),
            'graded_krs_pct_color' => $this->resolvePercentageColor($gradedPct),
            'ungraded_krs' => (int) $totals['ungraded_krs'],
            'edited_after_lock_pct' => $editedPct,
            'edited_after_lock_label' => $this->formatPercent($editedPct),
            'edited_after_lock_color' => $this->resolvePercentageColor($editedPct, invert: true),
            'on_time_pct' => $onTimePct,
            'on_time_label' => $this->formatPercent($onTimePct),
            'on_time_color' => $this->resolvePercentageColor($onTimePct),
        ];
    }

    /**
     * Build live per-study-program metrics for Tabs 1 (perkuliahan) and 2 (penilaian).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildProdiMetrics(string $tab, StudyProgram $prodi, array $filters): array
    {
        $normalizedTab = $this->normalizeTab($tab);
        $normalizedFilters = $this->normalizeFilters($filters);
        $bundle = $this->getScopeBundle($normalizedFilters);
        $prodiId = (int) $prodi->getKey();

        if ($normalizedTab === self::TAB_PENILAIAN) {
            return $bundle['grading_by_prodi'][$prodiId] ?? $this->emptyGradingProdiMetrics($prodi);
        }

        return $bundle['lecture_by_prodi'][$prodiId] ?? $this->emptyLectureProdiMetrics($prodi);
    }

    /**
     * Build live meeting execution metrics for a single LectureClass (Tab 3: pertemuankelas).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildClassMeetingMetrics(LectureClass $class, array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $bundle = $this->getScopeBundle($normalizedFilters);
        $classId = (int) $class->getKey();

        if (isset($bundle['class_metrics'][$classId])) {
            return $bundle['class_metrics'][$classId];
        }

        return $this->computeSingleClassMeetingMetrics($class);
    }

    /**
     * Build live teaching activity metrics for a single lecturer/employee (Tab 4: keaktifandosen).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildLecturerActivityMetrics(Model $lecturer, array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $bundle = $this->getScopeBundle($normalizedFilters);
        $lecturerId = (int) $lecturer->getKey();

        if (isset($bundle['lecturer_metrics'][$lecturerId])) {
            return $bundle['lecturer_metrics'][$lecturerId];
        }

        $scoreBadge = $this->resolveScoreBadge(0);

        return [
            'employee_id' => $lecturerId,
            'lecturer_name' => (string) ($lecturer->getAttribute('full_name_with_titles') ?: $lecturer->getAttribute('full_name') ?: '-'),
            'lecturer_identifier' => (string) ($lecturer->getAttribute('nip') ?: $lecturer->getAttribute('nidn') ?: ''),
            'unit_label' => '-',
            'class_count' => 0,
            'completed_sessions' => 0,
            'total_sessions' => 0,
            'sessions_display' => '0 / 0',
            'manual_pct' => 0.0,
            'manual_pct_label' => '0.0%',
            'manual_pct_color' => 'danger',
            'attendance_pct' => 0.0,
            'attendance_pct_label' => '0.0%',
            'attendance_pct_color' => 'danger',
            'edlink_pct' => null,
            'edlink_display' => '-',
            'edlink_color' => 'gray',
            'activity_score' => 0,
            'score_display' => $scoreBadge['display'],
            'score_color' => $scoreBadge['color'],
            'score_status' => $scoreBadge['label'],
        ];
    }

    /**
     * Query real EDOM / questionnaire response rows for Tab 5 (kuesionerdosen),
     * guarded by Schema::hasTable so SQLite & MySQL never fail when unpopulated.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function buildQuestionnaireRows(array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $cacheKey = $this->buildFilterCacheKey($normalizedFilters);

        if (isset($this->questionnaireRowsCache[$cacheKey])) {
            return $this->questionnaireRowsCache[$cacheKey];
        }

        $periodId = $normalizedFilters['period_id'];
        $programIds = $this->resolveScopedProgramIds($normalizedFilters['unit_key']);
        $search = $normalizedFilters['search'];

        if ($periodId === null || $programIds === []) {
            return $this->questionnaireRowsCache[$cacheKey] = [];
        }

        $rows = [];

        if (
            $this->hasTable('lecture_class_questionnaire_answers')
            && $this->hasTable('lecture_classes')
            && $this->hasTable('academic_lecturers')
        ) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->where('ref_academic_period_id', $periodId)
                ->whereIn('study_program_id', $programIds)
                ->with(['course', 'studyProgram', 'enrollments']);

            $classes = $classQuery->get()->keyBy('id');

            if ($classes->isNotEmpty()) {
                $answers = LectureClassQuestionnaireAnswer::query()
                    ->whereIn('lecture_class_id', $classes->keys()->all())
                    ->whereNotNull('score')
                    ->get();

                if ($answers->isNotEmpty()) {
                    $lecturerIds = $answers->pluck('employee_id')->filter()->unique()->values()->all();
                    $lecturers = Employee::query()
                        ->withoutUnitScope()
                        ->with('homebaseProgram')
                        ->whereIn('id', $lecturerIds)
                        ->get()
                        ->keyBy('id');

                    $grouped = [];

                    foreach ($answers as $answer) {
                        $empId = (int) $answer->employee_id;
                        $classId = (int) $answer->lecture_class_id;
                        $class = $classes->get($classId);
                        $lecturer = $lecturers->get($empId);

                        if (! $class instanceof LectureClass || ! $lecturer instanceof Employee) {
                            continue;
                        }

                        if (! $this->matchesLecturerOrCourseSearch($search, $lecturer, [$class])) {
                            continue;
                        }

                        if (! isset($grouped[$empId])) {
                            $grouped[$empId] = [
                                'employee' => $lecturer,
                                'class_ids' => [],
                                'units' => [],
                                'respondent_keys' => [],
                                'scores' => [],
                            ];
                        }

                        $grouped[$empId]['class_ids'][$classId] = $class;
                        if ($class->studyProgram?->formatted_name) {
                            $grouped[$empId]['units'][$class->studyProgram->formatted_name] = true;
                        }
                        $respKey = $classId.':'.((int) ($answer->lecture_class_enrollment_id ?? $answer->getKey()));
                        $grouped[$empId]['respondent_keys'][$respKey] = true;
                        $grouped[$empId]['scores'][] = (float) $answer->score;
                    }

                    foreach ($grouped as $empId => $item) {
                        /** @var Employee $lecturer */
                        $lecturer = $item['employee'];
                        /** @var array<int, LectureClass> $taughtClasses */
                        $taughtClasses = $item['class_ids'];

                        $totalEnrolled = 0;
                        $gradeScores = [];

                        foreach ($taughtClasses as $taughtClass) {
                            $enrCount = $taughtClass->enrollments->count();
                            $totalEnrolled += max((int) $taughtClass->enrolled_count, $enrCount);

                            foreach ($taughtClass->enrollments as $enrollment) {
                                if ($enrollment->final_score !== null) {
                                    $gradeScores[] = (float) $enrollment->final_score;
                                }
                            }
                        }

                        $respondentCount = count($item['respondent_keys']);
                        $participationPct = $totalEnrolled > 0
                            ? round(min(100.0, ($respondentCount / $totalEnrolled) * 100.0), 1)
                            : 0.0;
                        $avgEdom = count($item['scores']) > 0
                            ? round(array_sum($item['scores']) / count($item['scores']), 2)
                            : 0.0;
                        $avgGrade = count($gradeScores) > 0
                            ? round(array_sum($gradeScores) / count($gradeScores), 2)
                            : null;

                        $edomBadge = $this->resolveEdomStatusBadge($avgEdom);
                        $unitNames = array_keys($item['units']);
                        $unitLabel = $lecturer->homebaseProgram?->formatted_name
                            ?: ($unitNames !== [] ? implode(', ', array_slice($unitNames, 0, 2)) : '-');

                        $rows[] = [
                            'id' => 'emp-'.$empId,
                            'employee_id' => $empId,
                            'lecturer_name' => (string) $lecturer->full_name_with_titles,
                            'lecturer_identifier' => (string) ($lecturer->nip ?: $lecturer->nidn ?: ''),
                            'unit_label' => (string) $unitLabel,
                            'class_count' => count($taughtClasses),
                            'participation_pct' => $participationPct,
                            'participation_label' => $this->formatPercent($participationPct),
                            'participation_color' => $this->resolvePercentageColor($participationPct),
                            'avg_edom' => $avgEdom,
                            'avg_edom_display' => number_format($avgEdom, 2),
                            'avg_grade' => $avgGrade,
                            'avg_grade_display' => $avgGrade !== null ? number_format($avgGrade, 2) : '-',
                            'status_label' => $edomBadge['label'],
                            'status_color' => $edomBadge['color'],
                            'needs_review' => $avgEdom < 3.0,
                        ];
                    }
                }
            }
        }

        // Secondary fallback: legacy academic_evaluation_responses if primary table has 0 rows
        if (
            $rows === []
            && $this->hasTable('academic_evaluation_responses')
            && $this->hasColumn('academic_evaluation_responses', 'academic_period_id')
            && $this->hasTable('academic_lecturers')
        ) {
            $evalResponses = EvaluationResponse::query()
                ->where('academic_period_id', $periodId)
                ->whereNotNull('lecturer_id')
                ->whereNotNull('average_score')
                ->with(['lecturer.homebaseProgram'])
                ->get();

            $groupedLegacy = [];

            foreach ($evalResponses as $resp) {
                $lecturer = $resp->lecturer;
                if (! $lecturer instanceof Model) {
                    continue;
                }

                $homebaseId = (int) ($lecturer->getAttribute('homebase_program_id') ?? 0);
                if ($homebaseId > 0 && ! in_array($homebaseId, $programIds, true)) {
                    continue;
                }

                if ($search !== '' && ! $this->matchesTextSearch($search, [
                    (string) $lecturer->getAttribute('full_name'),
                    (string) ($lecturer->getAttribute('nip') ?? ''),
                    (string) ($lecturer->getAttribute('nidn') ?? ''),
                ])) {
                    continue;
                }

                $empId = (int) $lecturer->getKey();
                if (! isset($groupedLegacy[$empId])) {
                    $groupedLegacy[$empId] = [
                        'lecturer' => $lecturer,
                        'class_ids' => [],
                        'scores' => [],
                    ];
                }

                if ($resp->course_class_id) {
                    $groupedLegacy[$empId]['class_ids'][(int) $resp->course_class_id] = true;
                }
                $groupedLegacy[$empId]['scores'][] = (float) $resp->average_score;
            }

            foreach ($groupedLegacy as $empId => $item) {
                $lecturer = $item['lecturer'];
                $avgEdom = count($item['scores']) > 0
                    ? round(array_sum($item['scores']) / count($item['scores']), 2)
                    : 0.0;
                $edomBadge = $this->resolveEdomStatusBadge($avgEdom);

                $rows[] = [
                    'id' => 'legacy-emp-'.$empId,
                    'employee_id' => $empId,
                    'lecturer_name' => (string) ($lecturer->getAttribute('full_name_with_titles') ?: $lecturer->getAttribute('full_name') ?: '-'),
                    'lecturer_identifier' => (string) ($lecturer->getAttribute('nip') ?: $lecturer->getAttribute('nidn') ?: ''),
                    'unit_label' => (string) ($lecturer->homebaseProgram?->formatted_name ?? '-'),
                    'class_count' => max(1, count($item['class_ids'])),
                    'participation_pct' => 100.0,
                    'participation_label' => '100.0%',
                    'participation_color' => 'success',
                    'avg_edom' => $avgEdom,
                    'avg_edom_display' => number_format($avgEdom, 2),
                    'avg_grade' => null,
                    'avg_grade_display' => '-',
                    'status_label' => $edomBadge['label'],
                    'status_color' => $edomBadge['color'],
                    'needs_review' => $avgEdom < 3.0,
                ];
            }
        }

        usort($rows, static fn (array $a, array $b): int => strcmp($a['lecturer_name'], $b['lecturer_name']));

        return $this->questionnaireRowsCache[$cacheKey] = $rows;
    }

    /**
     * Build SQLite + MySQL compatible Eloquent query for Tabs 1 & 2 (collapsible Faculty-grouped prodi list).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<StudyProgram>
     */
    public function buildProdiTableQuery(array $filters): Builder
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $programIds = $this->resolveScopedProgramIds($normalizedFilters['unit_key']);

        $query = StudyProgram::query()
            ->withoutUnitScope()
            ->leftJoin('ref_faculties', 'ref_faculties.id', '=', 'ref_study_programs.faculty_id')
            ->select([
                'ref_study_programs.*',
                DB::raw("COALESCE(ref_faculties.name, '') as faculty_group_name"),
            ])
            ->where('ref_study_programs.is_active', true);

        if ($programIds === []) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('ref_study_programs.id', $programIds);
        }

        return $query
            ->orderBy('faculty_group_name', 'asc')
            ->orderBy('ref_study_programs.name', 'asc');
    }

    /**
     * Build SQLite + MySQL compatible paginated & sortable Eloquent query for Tab 3 (Pertemuan per Kelas).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<LectureClass>
     */
    public function buildClassMeetingTableQuery(array $filters): Builder
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $periodId = $normalizedFilters['period_id'];
        $programIds = $this->resolveScopedProgramIds($normalizedFilters['unit_key']);

        $query = LectureClass::query()
            ->withoutUnitScope()
            ->leftJoin('academic_courses as ac', 'ac.id', '=', 'lecture_classes.course_id')
            ->leftJoin('ref_study_programs as rsp', 'rsp.id', '=', 'lecture_classes.study_program_id')
            ->with(['course', 'studyProgram', 'lecturers.employee', 'sessions.studentAttendances', 'enrollments']);

        $completedSub = '(SELECT COUNT(*) FROM lecture_class_sessions lcs WHERE lcs.lecture_class_id = lecture_classes.id AND lcs.status = \'completed\')';
        $manualSub = '(SELECT COUNT(*) FROM lecture_class_sessions lcs WHERE lcs.lecture_class_id = lecture_classes.id AND lcs.status = \'completed\' AND lcs.completion_source = \'lecturer_manual\')';
        $onTimeSub = '(SELECT COUNT(*) FROM lecture_class_sessions lcs WHERE lcs.lecture_class_id = lecture_classes.id AND lcs.status = \'completed\' AND lcs.is_attendance_on_time = 1)';
        $targetExpr = 'CASE WHEN COALESCE(lecture_classes.meeting_count, 16) > 0 THEN COALESCE(lecture_classes.meeting_count, 16) ELSE 16 END';

        $selects = [
            'lecture_classes.*',
            DB::raw("COALESCE(ac.name, '') as course_sort_name"),
            DB::raw("COALESCE(rsp.name, '') as prodi_sort_name"),
        ];

        if ($this->hasTable('lecture_class_sessions')) {
            $selects[] = DB::raw("{$completedSub} as completed_sessions_sort");
            $selects[] = DB::raw("CASE WHEN ({$completedSub} * 100.0 / {$targetExpr}) > 100.0 THEN 100.0 ELSE ({$completedSub} * 100.0 / {$targetExpr}) END as achievement_pct_sort");
            $selects[] = DB::raw("CASE WHEN {$completedSub} > 0 THEN ({$manualSub} * 100.0 / {$completedSub}) ELSE -1.0 END as closed_by_lecturer_pct_sort");
            $selects[] = DB::raw("CASE WHEN {$completedSub} > 0 THEN ({$onTimeSub} * 100.0 / {$completedSub}) ELSE -1.0 END as on_time_pct_sort");
        } else {
            $selects[] = DB::raw('0 as completed_sessions_sort');
            $selects[] = DB::raw('0.0 as achievement_pct_sort');
            $selects[] = DB::raw('-1.0 as closed_by_lecturer_pct_sort');
            $selects[] = DB::raw('-1.0 as on_time_pct_sort');
        }

        if ($this->hasTable('lecture_class_enrollments')) {
            $selects[] = DB::raw('(SELECT COALESCE(AVG(lce.attendance_pct), -1.0) FROM lecture_class_enrollments lce WHERE lce.lecture_class_id = lecture_classes.id) as attendance_pct_sort');
        } else {
            $selects[] = DB::raw('-1.0 as attendance_pct_sort');
        }

        $query->select($selects);

        if ($periodId === null || $programIds === [] || ! $this->hasTable('lecture_classes')) {
            return $query->whereRaw('1 = 0');
        }

        $query
            ->where('lecture_classes.ref_academic_period_id', $periodId)
            ->whereIn('lecture_classes.study_program_id', $programIds);

        if ($normalizedFilters['curriculum_year'] !== null && $this->hasColumn('lecture_classes', 'curriculum_year')) {
            $query->where('lecture_classes.curriculum_year', $normalizedFilters['curriculum_year']);
        }

        if ($normalizedFilters['lecture_system_id'] !== null && $this->hasColumn('lecture_classes', 'lecture_system_id')) {
            $query->where('lecture_classes.lecture_system_id', $normalizedFilters['lecture_system_id']);
        }

        return $query
            ->orderBy('rsp.name', 'asc')
            ->orderBy('ac.name', 'asc')
            ->orderBy('lecture_classes.name', 'asc');
    }

    /**
     * Build SQLite + MySQL compatible paginated & sortable Eloquent query for Tab 4 (Keaktifan Dosen).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Employee>
     */
    public function buildLecturerActivityTableQuery(array $filters): Builder
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $bundle = $this->getScopeBundle($normalizedFilters);
        $matchingLecturerIds = array_keys($bundle['lecturer_metrics']);

        $query = Employee::query()
            ->withoutUnitScope()
            ->leftJoin('ref_study_programs as homebase_sp', 'homebase_sp.id', '=', 'academic_lecturers.homebase_program_id')
            ->with(['homebaseProgram']);

        $periodId = (int) ($normalizedFilters['period_id'] ?? 0);
        $programIds = $this->resolveScopedProgramIds($normalizedFilters['unit_key']);
        $programIdList = $programIds !== [] ? implode(',', array_map('intval', $programIds)) : '0';

        $classCountSub = "(SELECT COUNT(DISTINCT lcl.lecture_class_id) FROM lecture_class_lecturers lcl INNER JOIN lecture_classes lc ON lc.id = lcl.lecture_class_id WHERE lcl.employee_id = academic_lecturers.id AND lc.ref_academic_period_id = {$periodId} AND lc.study_program_id IN ({$programIdList}))";
        $completedSub = "(SELECT COUNT(lcs.id) FROM lecture_class_sessions lcs INNER JOIN lecture_classes lc ON lc.id = lcs.lecture_class_id INNER JOIN lecture_class_lecturers lcl ON lcl.lecture_class_id = lc.id WHERE lcl.employee_id = academic_lecturers.id AND lc.ref_academic_period_id = {$periodId} AND lc.study_program_id IN ({$programIdList}) AND lcs.status = 'completed')";

        $selects = [
            'academic_lecturers.*',
            DB::raw("COALESCE(homebase_sp.name, '') as unit_sort_name"),
        ];

        if ($this->hasTable('lecture_class_lecturers') && $this->hasTable('lecture_classes')) {
            $selects[] = DB::raw("{$classCountSub} as taught_class_count_sort");
        } else {
            $selects[] = DB::raw('0 as taught_class_count_sort');
        }

        if ($this->hasTable('lecture_class_sessions') && $this->hasTable('lecture_class_lecturers') && $this->hasTable('lecture_classes')) {
            $selects[] = DB::raw("{$completedSub} as completed_sessions_sort");
        } else {
            $selects[] = DB::raw('0 as completed_sessions_sort');
        }

        $query->select($selects);

        if ($matchingLecturerIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereIn('academic_lecturers.id', $matchingLecturerIds)
            ->orderBy('academic_lecturers.full_name', 'asc');
    }

    /**
     * Resolve semantic score badge metadata (`>= 80` Kondisi Baik, `60-79` Perlu Pemantauan, `< 60` Perlu Perhatian).
     *
     * @return array{score: int, label: string, color: string, display: string}
     */
    public function resolveScoreBadge(int|float $score): array
    {
        $rounded = (int) max(0, min(100, round($score)));

        if ($rounded >= 80) {
            $label = __('lecture_monitoring.status_badges.good');
            $color = 'success';
        } elseif ($rounded >= 60) {
            $label = __('lecture_monitoring.status_badges.monitor');
            $color = 'warning';
        } else {
            $label = __('lecture_monitoring.status_badges.attention');
            $color = 'danger';
        }

        return [
            'score' => $rounded,
            'label' => $label,
            'color' => $color,
            'display' => sprintf('%d · %s', $rounded, $label),
        ];
    }

    /**
     * Resolve semantic badge color for percentage values (`>= 80` success, `60-79.9` warning, `< 60` danger).
     * When `$invert` is true (e.g. edited-after-lock rate), lower percentages are better (`0%` success).
     */
    public function resolvePercentageColor(float $pct, bool $invert = false): string
    {
        if ($invert) {
            if ($pct <= 0.0) {
                return 'success';
            }

            return $pct <= 10.0 ? 'warning' : 'danger';
        }

        if ($pct >= 80.0) {
            return 'success';
        }

        return $pct >= 60.0 ? 'warning' : 'danger';
    }

    /**
     * Format a percentage cleanly with 1 decimal place.
     */
    public function formatPercent(float $value): string
    {
        return number_format($value, 1).'%';
    }

    /**
     * Resolve a clean display label for a composite unit filter key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        $options = $this->classService->getProdiFilterOptions();

        if (filled($unitKey) && isset($options[$unitKey])) {
            return (string) preg_replace('/^—+\s*/u', '', $options[$unitKey]);
        }

        $first = reset($options);

        return is_string($first) ? (string) preg_replace('/^—+\s*/u', '', $first) : '-';
    }

    /**
     * Retrieve the latest saved snapshot for the exact filter scope, or null before first refresh.
     */
    public function getSnapshot(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
    ): ?LectureMonitoringSnapshot {
        if (! $this->hasTable('lecture_monitoring_snapshots')) {
            return null;
        }

        $normalizedYear = filled($curriculumYear) ? trim((string) $curriculumYear) : null;

        return LectureMonitoringSnapshot::query()
            ->where('ref_academic_period_id', $periodId)
            ->where('unit_key', $unitKey)
            ->when(
                $normalizedYear === null,
                static fn (Builder $query): Builder => $query->whereNull('curriculum_year'),
                static fn (Builder $query): Builder => $query->where('curriculum_year', $normalizedYear),
            )
            ->when(
                $lectureSystemId === null,
                static fn (Builder $query): Builder => $query->whereNull('lecture_system_id'),
                static fn (Builder $query): Builder => $query->where('lecture_system_id', $lectureSystemId),
            )
            ->latest('refreshed_at')
            ->first();
    }

    /**
     * Recompute monitoring metrics for the selected scope and store/update the snapshot.
     */
    public function refreshSnapshot(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
        ?int $userId,
    ): LectureMonitoringSnapshot {
        $normalizedYear = filled($curriculumYear) ? trim((string) $curriculumYear) : null;
        $payload = $this->computePayload($periodId, $unitKey, $normalizedYear, $lectureSystemId);

        return DB::transaction(function () use ($periodId, $unitKey, $normalizedYear, $lectureSystemId, $userId, $payload): LectureMonitoringSnapshot {
            $existing = $this->getSnapshot($periodId, $unitKey, $normalizedYear, $lectureSystemId);

            if ($existing instanceof LectureMonitoringSnapshot) {
                $existing->update([
                    'summary_payload' => $payload,
                    'refreshed_by' => $userId,
                    'refreshed_at' => now(),
                ]);

                return $existing->refresh();
            }

            return LectureMonitoringSnapshot::query()->create([
                'ref_academic_period_id' => $periodId,
                'unit_key' => $unitKey,
                'curriculum_year' => $normalizedYear,
                'lecture_system_id' => $lectureSystemId,
                'summary_payload' => $payload,
                'refreshed_by' => $userId,
                'refreshed_at' => now(),
            ]);
        });
    }

    /**
     * Compute real-time monitoring KPIs and tab payloads from lecture_classes,
     * lecture_class_sessions, and lecture_class_lecturers (preserved for print compatibility).
     *
     * @return array<string, mixed>
     */
    public function computePayload(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
    ): array {
        $filters = $this->normalizeFilters([
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'lecture_system_id' => $lectureSystemId,
        ]);

        $bundle = $this->getScopeBundle($filters);

        $perkuliahanRows = [];
        $penilaianRows = [];

        foreach ($bundle['lecture_by_prodi'] as $prodiId => $row) {
            $perkuliahanRows[] = [
                'study_program_id' => (int) $prodiId,
                'unit_key' => StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    (int) $prodiId,
                ),
                'unit_label' => (string) $row['unit_label'],
                'readiness_score' => (int) $row['score'],
                'class_count' => (int) $row['class_count'],
                'scheduled_sessions' => (int) $row['scheduled_sessions'],
                'completed_sessions' => (int) $row['completed_sessions'],
                'manual_completed_sessions' => (int) $row['manual_completed_sessions'],
                'edlink_completed_sessions' => (int) $row['edlink_completed_sessions'],
                'attendance_recorded_pct' => (float) $row['attendance_recorded_pct'],
                'attendance_on_time_pct' => (float) $row['attendance_on_time_pct'],
                'needs_attention' => (int) $row['score'] < 60,
            ];
        }

        foreach ($bundle['grading_by_prodi'] as $prodiId => $row) {
            $penilaianRows[] = [
                'study_program_id' => (int) $prodiId,
                'unit_label' => (string) $row['unit_label'],
                'class_count' => (int) $row['class_count'],
                'locked_count' => (int) $row['locked_classes'],
                'unlocked_count' => max(0, (int) $row['class_count'] - (int) $row['locked_classes']),
                'published_count' => (int) $row['published_classes'],
                'hidden_count' => max(0, (int) $row['class_count'] - (int) $row['published_classes']),
            ];
        }

        $meetingRows = [];
        foreach ($bundle['class_metrics'] as $classId => $row) {
            $meetingRows[] = [
                'class_id' => (int) $classId,
                'course_label' => (string) $row['course_name'],
                'class_name' => (string) $row['class_name'],
                'study_program_label' => (string) $row['study_program_name'],
                'target_meetings' => (int) $row['target_meetings'],
                'scheduled_count' => (int) $row['planned_meetings'],
                'completed_count' => (int) $row['done_meetings'],
                'progress_pct' => (float) $row['achievement_pct'],
            ];
        }

        $lecturerRows = [];
        foreach ($bundle['lecturer_metrics'] as $empId => $row) {
            $lecturerRows[] = [
                'employee_id' => (int) $empId,
                'employee_label' => (string) $row['lecturer_name'],
                'class_count' => (int) $row['class_count'],
                'total_sks' => (float) ($row['total_sks'] ?? 0.0),
                'total_sks_display' => LectureClassService::formatSksNumber((float) ($row['total_sks'] ?? 0.0)),
                'scheduled_sessions' => (int) $row['total_sessions'],
                'completed_sessions' => (int) $row['completed_sessions'],
            ];
        }

        $totals = $bundle['lecture_totals'];
        $kpiCompletedDisplay = $totals['scheduled_sessions'] > 0
            ? sprintf('%d (%s%%)', $totals['completed_sessions'], number_format((float) $totals['sessions_held_pct'], 1))
            : '—';
        $kpiAttendanceDisplay = $totals['completed_sessions'] > 0
            ? sprintf('%s%%', number_format((float) $totals['attendance_recorded_pct'], 1))
            : '—';

        return [
            'kpis' => [
                'completed_sessions' => $kpiCompletedDisplay,
                'recorded_attendance' => $kpiAttendanceDisplay,
                'attention_programs_count' => (int) $totals['attention_programs_count'],
                'total_classes' => (int) $totals['class_count'],
                'total_sessions' => (int) $totals['scheduled_sessions'],
                'completed_sessions_count' => (int) $totals['completed_sessions'],
                'total_programs' => count($perkuliahanRows),
            ],
            'perkuliahan_rows' => $perkuliahanRows,
            'penilaian_rows' => $penilaianRows,
            'meeting_rows' => $meetingRows,
            'lecturer_rows' => $lecturerRows,
        ];
    }

    /**
     * Build logic-free view data for the A4 printable Monitoring Perkuliahan report (preserved).
     *
     * @return array<string, mixed>
     */
    public function buildPrintViewData(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
    ): array {
        $snapshot = $this->getSnapshot($periodId, $unitKey, $curriculumYear, $lectureSystemId);
        $payload = $snapshot instanceof LectureMonitoringSnapshot
            ? (array) $snapshot->summary_payload
            : $this->computePayload($periodId, $unitKey, $curriculumYear, $lectureSystemId);

        $period = AcademicPeriod::query()->find($periodId);
        $system = $lectureSystemId !== null ? RefLearningSystem::query()->find($lectureSystemId) : null;

        /** @var CampusSettings $campus */
        $campus = app(CampusSettings::class);
        $logoUrl = null;
        if (filled($campus->logo_path) && Storage::disk('public')->exists($campus->logo_path)) {
            $logoUrl = Storage::disk('public')->url($campus->logo_path);
        }

        return [
            'document_title' => __('academic.monitoring.lectures.print.document_title'),
            'campus' => [
                'institution_name' => $campus->letterhead_title ?: $campus->institution_name,
                'subtitle' => $campus->letterhead_subtitle ?: $campus->foundation_name,
                'address' => $campus->address,
                'contact' => implode(' · ', array_filter([$campus->phone, $campus->email, $campus->website])),
                'logo_url' => $logoUrl,
            ],
            'meta' => [
                'period' => (string) ($period?->name ?? '-'),
                'unit' => $this->resolveUnitLabel($unitKey),
                'curriculum' => filled($curriculumYear) ? (string) $curriculumYear : __('lecture_monitoring.filters.all_curricula'),
                'lecture_system' => $system instanceof RefLearningSystem ? (string) $system->name : __('lecture_monitoring.filters.all_lecture_systems'),
                'refreshed_at' => $snapshot?->refreshed_at?->locale(app()->getLocale())->translatedFormat('j F Y, H:i')
                    ?? now()->locale(app()->getLocale())->translatedFormat('j F Y, H:i'),
                'is_snapshot' => $snapshot instanceof LectureMonitoringSnapshot,
            ],
            'kpis' => $payload['kpis'] ?? [],
            'perkuliahan_rows' => $payload['perkuliahan_rows'] ?? [],
            'penilaian_rows' => $payload['penilaian_rows'] ?? [],
        ];
    }

    /**
     * Build Tab 1 (Perkuliahan) 3 KPI cards.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{key: string, label: string, value: string, color: string, icon: string}>
     */
    private function buildLectureKpis(array $filters): array
    {
        $totals = $this->getScopeBundle($filters)['lecture_totals'];
        $sessionsPct = (float) $totals['sessions_held_pct'];
        $attendancePct = (float) $totals['attendance_recorded_pct'];
        $attentionCount = (int) $totals['attention_programs_count'];

        return [
            [
                'key' => 'sessions_held',
                'label' => __('lecture_monitoring.kpis.perkuliahan.sessions_held'),
                'value' => $this->formatPercent($sessionsPct),
                'color' => $this->resolvePercentageColor($sessionsPct),
                'icon' => 'heroicon-o-calendar-days',
            ],
            [
                'key' => 'attendance_recorded',
                'label' => __('lecture_monitoring.kpis.perkuliahan.attendance_recorded'),
                'value' => $this->formatPercent($attendancePct),
                'color' => $this->resolvePercentageColor($attendancePct),
                'icon' => 'heroicon-o-clipboard-document-check',
            ],
            [
                'key' => 'attention_programs',
                'label' => __('lecture_monitoring.kpis.perkuliahan.attention_programs'),
                'value' => (string) $attentionCount,
                'color' => $attentionCount > 0 ? 'danger' : 'success',
                'icon' => 'heroicon-o-exclamation-triangle',
            ],
        ];
    }

    /**
     * Build Tab 2 (Penilaian) 3 KPI cards.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{key: string, label: string, value: string, color: string, icon: string}>
     */
    private function buildGradingKpis(array $filters): array
    {
        $totals = $this->getScopeBundle($filters)['grading_totals'];
        $lockedPct = (float) $totals['locked_pct'];
        $gradedPct = (float) $totals['graded_krs_pct'];
        $attentionCount = (int) $totals['attention_programs_count'];

        return [
            [
                'key' => 'classes_locked',
                'label' => __('lecture_monitoring.kpis.penilaian.classes_locked'),
                'value' => $this->formatPercent($lockedPct),
                'color' => $this->resolvePercentageColor($lockedPct),
                'icon' => 'heroicon-o-lock-closed',
            ],
            [
                'key' => 'krs_graded',
                'label' => __('lecture_monitoring.kpis.penilaian.krs_graded'),
                'value' => $this->formatPercent($gradedPct),
                'color' => $this->resolvePercentageColor($gradedPct),
                'icon' => 'heroicon-o-academic-cap',
            ],
            [
                'key' => 'attention_programs',
                'label' => __('lecture_monitoring.kpis.penilaian.attention_programs'),
                'value' => (string) $attentionCount,
                'color' => $attentionCount > 0 ? 'danger' : 'success',
                'icon' => 'heroicon-o-exclamation-triangle',
            ],
        ];
    }

    /**
     * Build Tab 3 (Pertemuan per Kelas) 4 KPI cards.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{key: string, label: string, value: string, color: string, icon: string}>
     */
    private function buildClassMeetingKpis(array $filters): array
    {
        $totals = $this->getScopeBundle($filters)['meeting_totals'];
        $achievementPct = (float) $totals['achievement_pct'];
        $closedPct = (float) $totals['closed_by_lecturer_pct'];
        $attendancePct = (float) $totals['student_attendance_pct'];
        $laggingCount = (int) $totals['lagging_classes_count'];

        return [
            [
                'key' => 'meeting_achievement',
                'label' => __('lecture_monitoring.kpis.pertemuankelas.meeting_achievement'),
                'value' => $this->formatPercent($achievementPct),
                'color' => $this->resolvePercentageColor($achievementPct),
                'icon' => 'heroicon-o-chart-bar',
            ],
            [
                'key' => 'closed_by_lecturer',
                'label' => __('lecture_monitoring.kpis.pertemuankelas.closed_by_lecturer'),
                'value' => $this->formatPercent($closedPct),
                'color' => $this->resolvePercentageColor($closedPct),
                'icon' => 'heroicon-o-check-badge',
            ],
            [
                'key' => 'student_attendance',
                'label' => __('lecture_monitoring.kpis.pertemuankelas.student_attendance'),
                'value' => $this->formatPercent($attendancePct),
                'color' => $this->resolvePercentageColor($attendancePct),
                'icon' => 'heroicon-o-user-group',
            ],
            [
                'key' => 'lagging_classes',
                'label' => __('lecture_monitoring.kpis.pertemuankelas.lagging_classes'),
                'value' => (string) $laggingCount,
                'color' => $laggingCount > 0 ? 'danger' : 'success',
                'icon' => 'heroicon-o-clock',
            ],
        ];
    }

    /**
     * Build Tab 4 (Keaktifan Dosen) 3 KPI cards.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{key: string, label: string, value: string, color: string, icon: string}>
     */
    private function buildLecturerActivityKpis(array $filters): array
    {
        $totals = $this->getScopeBundle($filters)['lecturer_totals'];
        $teachingCount = (int) $totals['teaching_lecturers_count'];
        $qualifyingPct = (float) $totals['qualifying_score_pct'];
        $edlinkPct = (float) $totals['active_edlink_pct'];

        return [
            [
                'key' => 'teaching_lecturers',
                'label' => __('lecture_monitoring.kpis.keaktifandosen.teaching_lecturers'),
                'value' => (string) $teachingCount,
                'color' => 'primary',
                'icon' => 'heroicon-o-user',
            ],
            [
                'key' => 'qualifying_score',
                'label' => __('lecture_monitoring.kpis.keaktifandosen.qualifying_score'),
                'value' => $this->formatPercent($qualifyingPct),
                'color' => $this->resolvePercentageColor($qualifyingPct),
                'icon' => 'heroicon-o-check-circle',
            ],
            [
                'key' => 'active_edlink',
                'label' => __('lecture_monitoring.kpis.keaktifandosen.active_edlink'),
                'value' => $this->formatPercent($edlinkPct),
                'color' => $edlinkPct > 0 ? $this->resolvePercentageColor($edlinkPct) : 'gray',
                'icon' => 'heroicon-o-link',
            ],
        ];
    }

    /**
     * Build Tab 5 (Kuesioner Dosen) 4 KPI cards.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{key: string, label: string, value: string, color: string, icon: string}>
     */
    private function buildQuestionnaireKpis(array $filters): array
    {
        $rows = $this->buildQuestionnaireRows($filters);
        $count = count($rows);

        if ($count === 0) {
            return [
                [
                    'key' => 'evaluated_lecturers',
                    'label' => __('lecture_monitoring.kpis.kuesionerdosen.evaluated_lecturers'),
                    'value' => '0',
                    'color' => 'gray',
                    'icon' => 'heroicon-o-users',
                ],
                [
                    'key' => 'avg_edom',
                    'label' => __('lecture_monitoring.kpis.kuesionerdosen.avg_edom'),
                    'value' => '-',
                    'color' => 'gray',
                    'icon' => 'heroicon-o-star',
                ],
                [
                    'key' => 'edom_grade_correlation',
                    'label' => __('lecture_monitoring.kpis.kuesionerdosen.edom_grade_correlation'),
                    'value' => '-',
                    'color' => 'gray',
                    'icon' => 'heroicon-o-arrows-right-left',
                ],
                [
                    'key' => 'lecturers_to_review',
                    'label' => __('lecture_monitoring.kpis.kuesionerdosen.lecturers_to_review'),
                    'value' => '0',
                    'color' => 'gray',
                    'icon' => 'heroicon-o-exclamation-circle',
                ],
            ];
        }

        $edomValues = array_column($rows, 'avg_edom');
        $avgEdom = round(array_sum($edomValues) / $count, 2);
        $reviewCount = count(array_filter($rows, static fn (array $r): bool => (bool) ($r['needs_review'] ?? false)));

        $pairsX = [];
        $pairsY = [];
        foreach ($rows as $row) {
            if ($row['avg_grade'] !== null) {
                $pairsX[] = (float) $row['avg_edom'];
                $pairsY[] = (float) $row['avg_grade'];
            }
        }
        $correlation = $this->computePearsonCorrelation($pairsX, $pairsY);

        return [
            [
                'key' => 'evaluated_lecturers',
                'label' => __('lecture_monitoring.kpis.kuesionerdosen.evaluated_lecturers'),
                'value' => (string) $count,
                'color' => 'primary',
                'icon' => 'heroicon-o-users',
            ],
            [
                'key' => 'avg_edom',
                'label' => __('lecture_monitoring.kpis.kuesionerdosen.avg_edom'),
                'value' => number_format($avgEdom, 2),
                'color' => $avgEdom >= 4.0 ? 'success' : ($avgEdom >= 3.0 ? 'info' : 'danger'),
                'icon' => 'heroicon-o-star',
            ],
            [
                'key' => 'edom_grade_correlation',
                'label' => __('lecture_monitoring.kpis.kuesionerdosen.edom_grade_correlation'),
                'value' => $correlation !== null ? number_format($correlation, 2) : '-',
                'color' => $correlation !== null ? 'info' : 'gray',
                'icon' => 'heroicon-o-arrows-right-left',
            ],
            [
                'key' => 'lecturers_to_review',
                'label' => __('lecture_monitoring.kpis.kuesionerdosen.lecturers_to_review'),
                'value' => (string) $reviewCount,
                'color' => $reviewCount > 0 ? 'danger' : 'success',
                'icon' => 'heroicon-o-exclamation-circle',
            ],
        ];
    }

    /**
     * Load and aggregate the full read-only scope bundle once per request + filter set.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function getScopeBundle(array $filters): array
    {
        $cacheKey = $this->buildFilterCacheKey($filters);

        if (isset($this->scopeBundleCache[$cacheKey])) {
            return $this->scopeBundleCache[$cacheKey];
        }

        $periodId = $filters['period_id'];
        $programIds = $this->resolveScopedProgramIds($filters['unit_key']);

        $period = $periodId !== null && $this->hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $gradingDeadline = $period instanceof AcademicPeriod ? $period->grading_end_at : null;

        /** @var Collection<int, StudyProgram> $programs */
        $programs = ($programIds !== [] && $this->hasTable('ref_study_programs'))
            ? StudyProgram::query()
                ->withoutUnitScope()
                ->with('faculty')
                ->whereIn('id', $programIds)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();

        $classes = collect();
        if ($periodId !== null && $programIds !== [] && $this->hasTable('lecture_classes')) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->where('ref_academic_period_id', $periodId)
                ->whereIn('study_program_id', $programIds)
                ->with([
                    'course',
                    'studyProgram.faculty',
                    'weeklySchedules',
                    'lecturers.employee.homebaseProgram',
                    'sessions.studentAttendances',
                    'enrollments',
                ]);

            if ($filters['curriculum_year'] !== null && $this->hasColumn('lecture_classes', 'curriculum_year')) {
                $classQuery->where('curriculum_year', $filters['curriculum_year']);
            }

            if ($filters['lecture_system_id'] !== null && $this->hasColumn('lecture_classes', 'lecture_system_id')) {
                $classQuery->where('lecture_system_id', $filters['lecture_system_id']);
            }

            $classes = $classQuery->get();
        }

        $classIds = $classes->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        // Detect classes edited/unlocked after lock via real audit tables (Schema-guarded)
        $editedAfterLockClassIds = $this->resolveEditedAfterLockClassIds($classes, $classIds);

        $classesByProgram = $classes->groupBy('study_program_id');

        $lectureByProdi = [];
        $gradingByProdi = [];

        $sumClasses = 0;
        $sumScheduled = 0;
        $sumCompleted = 0;
        $sumManual = 0;
        $sumEdlink = 0;
        $sumAttendanceRecorded = 0;
        $sumAttendanceOnTime = 0;
        $lectureAttentionPrograms = 0;

        $sumLockedClasses = 0;
        $sumTotalKrs = 0;
        $sumGradedKrs = 0;
        $sumUngradedKrs = 0;
        $sumEditedAfterLockClasses = 0;
        $sumOnTimeLockedClasses = 0;
        $gradingAttentionPrograms = 0;

        foreach ($programs as $prodi) {
            $prodiId = (int) $prodi->getKey();
            /** @var Collection<int, LectureClass> $prodiClasses */
            $prodiClasses = $classesByProgram->get($prodiId, collect());
            $classCount = $prodiClasses->count();

            $scheduled = 0;
            $completed = 0;
            $manual = 0;
            $edlink = 0;
            $attRecorded = 0;
            $attOnTime = 0;
            $withLecturer = 0;
            $withSchedule = 0;

            $lockedClasses = 0;
            $publishedClasses = 0;
            $totalKrs = 0;
            $gradedKrs = 0;
            $editedAfterLockCount = 0;
            $onTimeLockedCount = 0;

            foreach ($prodiClasses as $class) {
                if ($class->lecturers->isNotEmpty()) {
                    $withLecturer++;
                }
                if ($class->weeklySchedules->isNotEmpty() || $class->sessions->isNotEmpty()) {
                    $withSchedule++;
                }

                if ($class->is_grade_locked) {
                    $lockedClasses++;

                    if (isset($editedAfterLockClassIds[(int) $class->getKey()])) {
                        $editedAfterLockCount++;
                    }

                    if ($gradingDeadline === null || ($class->grade_locked_at !== null && $class->grade_locked_at->lte($gradingDeadline))) {
                        $onTimeLockedCount++;
                    }
                }

                if ($class->is_grade_published) {
                    $publishedClasses++;
                }

                foreach ($class->enrollments as $enrollment) {
                    $totalKrs++;
                    if ($enrollment->final_score !== null || filled($enrollment->grade_letter)) {
                        $gradedKrs++;
                    }
                }

                foreach ($class->sessions as $session) {
                    $scheduled++;
                    if ($session->status === LectureClassSession::STATUS_COMPLETED) {
                        $completed++;

                        if ($session->completion_source === LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL) {
                            $manual++;
                        } elseif ($session->completion_source === LectureClassSession::COMPLETION_SOURCE_EDLINK) {
                            $edlink++;
                        }

                        $hasAttendance = (bool) $session->has_attendance || $session->studentAttendances->isNotEmpty();
                        if ($hasAttendance) {
                            $attRecorded++;
                            if ((bool) $session->is_attendance_on_time) {
                                $attOnTime++;
                            }
                        }
                    }
                }
            }

            $attRecordedPct = $completed > 0 ? round(($attRecorded / $completed) * 100.0, 1) : 0.0;
            $attOnTimePct = $completed > 0 ? round(($attOnTime / $completed) * 100.0, 1) : 0.0;

            if ($classCount === 0) {
                $lectureScore = 0;
            } elseif ($scheduled > 0) {
                $sessionRate = min(1.0, $completed / $scheduled);
                $lectureScore = (int) round(
                    ($sessionRate * 40.0)
                    + (($attRecordedPct / 100.0) * 35.0)
                    + (($attOnTimePct / 100.0) * 25.0)
                );
            } else {
                $lecturerRatio = $withLecturer / $classCount;
                $scheduleRatio = $withSchedule / $classCount;
                $lectureScore = (int) min(50, round(($lecturerRatio * 25.0) + ($scheduleRatio * 25.0)));
            }

            $lectureScoreBadge = $this->resolveScoreBadge($lectureScore);
            if ($lectureScore < 60) {
                $lectureAttentionPrograms++;
            }

            $lectureByProdi[$prodiId] = [
                'study_program_id' => $prodiId,
                'unit_label' => $prodi->formatted_name,
                'score' => $lectureScore,
                'score_display' => $lectureScoreBadge['display'],
                'score_color' => $lectureScoreBadge['color'],
                'score_status' => $lectureScoreBadge['label'],
                'class_count' => $classCount,
                'scheduled_sessions' => $scheduled,
                'completed_sessions' => $completed,
                'manual_completed_sessions' => $manual,
                'edlink_completed_sessions' => $edlink,
                'attendance_recorded_pct' => $attRecordedPct,
                'attendance_recorded_label' => $this->formatPercent($attRecordedPct),
                'attendance_recorded_color' => $this->resolvePercentageColor($attRecordedPct),
                'attendance_on_time_pct' => $attOnTimePct,
                'attendance_on_time_label' => $this->formatPercent($attOnTimePct),
                'attendance_on_time_color' => $this->resolvePercentageColor($attOnTimePct),
            ];

            $lockedPct = $classCount > 0 ? round(($lockedClasses / $classCount) * 100.0, 1) : 0.0;
            $gradedPct = $totalKrs > 0 ? round(($gradedKrs / $totalKrs) * 100.0, 1) : 0.0;
            $ungradedKrs = max(0, $totalKrs - $gradedKrs);
            $editedPct = $lockedClasses > 0 ? round(($editedAfterLockCount / $lockedClasses) * 100.0, 1) : 0.0;
            $onTimeLockedPct = $lockedClasses > 0 ? round(($onTimeLockedCount / $lockedClasses) * 100.0, 1) : 0.0;

            if ($classCount === 0) {
                $gradingScore = 0;
            } else {
                $rawGradingScore = ($lockedPct * 0.40) + ($gradedPct * 0.40) + ($onTimeLockedPct * 0.20) - min(20.0, $editedPct * 0.20);
                $gradingScore = (int) max(0, min(100, round($rawGradingScore)));
            }

            $gradingScoreBadge = $this->resolveScoreBadge($gradingScore);
            if ($gradingScore < 60) {
                $gradingAttentionPrograms++;
            }

            $gradingByProdi[$prodiId] = [
                'study_program_id' => $prodiId,
                'unit_label' => $prodi->formatted_name,
                'score' => $gradingScore,
                'score_display' => $gradingScoreBadge['display'],
                'score_color' => $gradingScoreBadge['color'],
                'score_status' => $gradingScoreBadge['label'],
                'class_count' => $classCount,
                'locked_classes' => $lockedClasses,
                'published_classes' => $publishedClasses,
                'locked_pct' => $lockedPct,
                'locked_pct_label' => $this->formatPercent($lockedPct),
                'locked_pct_color' => $this->resolvePercentageColor($lockedPct),
                'total_krs' => $totalKrs,
                'graded_krs' => $gradedKrs,
                'graded_krs_pct' => $gradedPct,
                'graded_krs_pct_label' => $this->formatPercent($gradedPct),
                'graded_krs_pct_color' => $this->resolvePercentageColor($gradedPct),
                'ungraded_krs' => $ungradedKrs,
                'edited_after_lock_pct' => $editedPct,
                'edited_after_lock_label' => $this->formatPercent($editedPct),
                'edited_after_lock_color' => $this->resolvePercentageColor($editedPct, invert: true),
                'on_time_pct' => $onTimeLockedPct,
                'on_time_label' => $this->formatPercent($onTimeLockedPct),
                'on_time_color' => $this->resolvePercentageColor($onTimeLockedPct),
            ];

            $sumClasses += $classCount;
            $sumScheduled += $scheduled;
            $sumCompleted += $completed;
            $sumManual += $manual;
            $sumEdlink += $edlink;
            $sumAttendanceRecorded += $attRecorded;
            $sumAttendanceOnTime += $attOnTime;

            $sumLockedClasses += $lockedClasses;
            $sumTotalKrs += $totalKrs;
            $sumGradedKrs += $gradedKrs;
            $sumUngradedKrs += $ungradedKrs;
            $sumEditedAfterLockClasses += $editedAfterLockCount;
            $sumOnTimeLockedClasses += $onTimeLockedCount;
        }

        // Tab 3: Per-class meeting metrics
        $classMetrics = [];
        $sumMeetingDone = 0;
        $sumMeetingTarget = 0;
        $sumMeetingManual = 0;
        $attendancePctSamples = [];
        $laggingClassesCount = 0;

        foreach ($classes as $class) {
            $metrics = $this->computeSingleClassMeetingMetrics($class);
            $classMetrics[(int) $class->getKey()] = $metrics;

            $sumMeetingDone += (int) $metrics['done_meetings'];
            $sumMeetingTarget += (int) $metrics['target_meetings'];
            $sumMeetingManual += (int) $metrics['manual_done_meetings'];
            if ($metrics['attendance_pct'] !== null) {
                $attendancePctSamples[] = (float) $metrics['attendance_pct'];
            }
            if ((float) $metrics['achievement_pct'] < 80.0) {
                $laggingClassesCount++;
            }
        }

        // Tab 4: Per-lecturer activity metrics (respecting period + unit + search; ignores curriculum/system filters on Tab 4)
        $lecturerClasses = ($filters['curriculum_year'] !== null || $filters['lecture_system_id'] !== null)
            ? $this->loadClassesForLecturerTab($periodId, $programIds)
            : $classes;

        $lecturerAccumulator = [];

        foreach ($lecturerClasses as $class) {
            $classScheduled = $class->sessions->count();
            $classCompleted = 0;
            $classManual = 0;
            $classEdlink = 0;
            $classAttRecorded = 0;

            foreach ($class->sessions as $session) {
                if ($session->status === LectureClassSession::STATUS_COMPLETED) {
                    $classCompleted++;
                    if ($session->completion_source === LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL) {
                        $classManual++;
                    } elseif ($session->completion_source === LectureClassSession::COMPLETION_SOURCE_EDLINK) {
                        $classEdlink++;
                    }

                    if ((bool) $session->has_attendance || $session->studentAttendances->isNotEmpty()) {
                        $classAttRecorded++;
                    }
                }
            }

            foreach ($class->lecturers as $assignment) {
                $employee = $assignment->employee;
                if (! $employee instanceof Employee) {
                    continue;
                }

                $empId = (int) $employee->getKey();

                if (! isset($lecturerAccumulator[$empId])) {
                    $lecturerAccumulator[$empId] = [
                        'employee' => $employee,
                        'classes' => [],
                        'units' => [],
                        'class_count' => 0,
                        'total_sks' => 0.0,
                        'total_sessions' => 0,
                        'completed_sessions' => 0,
                        'manual_completed' => 0,
                        'edlink_completed' => 0,
                        'attendance_recorded' => 0,
                    ];
                }

                $sks = $assignment->sks_load !== null ? (float) $assignment->sks_load : $class->effective_credits;
                $lecturerAccumulator[$empId]['classes'][] = $class;
                if ($class->studyProgram?->formatted_name) {
                    $lecturerAccumulator[$empId]['units'][$class->studyProgram->formatted_name] = true;
                }
                $lecturerAccumulator[$empId]['class_count']++;
                $lecturerAccumulator[$empId]['total_sks'] = round($lecturerAccumulator[$empId]['total_sks'] + $sks, 2);
                $lecturerAccumulator[$empId]['total_sessions'] += $classScheduled;
                $lecturerAccumulator[$empId]['completed_sessions'] += $classCompleted;
                $lecturerAccumulator[$empId]['manual_completed'] += $classManual;
                $lecturerAccumulator[$empId]['edlink_completed'] += $classEdlink;
                $lecturerAccumulator[$empId]['attendance_recorded'] += $classAttRecorded;
            }
        }

        $lecturerMetrics = [];
        $qualifyingLecturersCount = 0;
        $activeEdlinkLecturersCount = 0;

        foreach ($lecturerAccumulator as $empId => $acc) {
            /** @var Employee $employee */
            $employee = $acc['employee'];

            if (! $this->matchesLecturerOrCourseSearch($filters['search'], $employee, $acc['classes'])) {
                continue;
            }

            $totalSessions = (int) $acc['total_sessions'];
            $completedSessions = (int) $acc['completed_sessions'];
            $manualPct = $completedSessions > 0 ? round(($acc['manual_completed'] / $completedSessions) * 100.0, 1) : 0.0;
            $attPct = $completedSessions > 0 ? round(($acc['attendance_recorded'] / $completedSessions) * 100.0, 1) : 0.0;
            $edlinkPct = ($completedSessions > 0 && $acc['edlink_completed'] > 0)
                ? round(($acc['edlink_completed'] / $completedSessions) * 100.0, 1)
                : null;

            $completionRate = $totalSessions > 0 ? min(1.0, $completedSessions / $totalSessions) : 0.0;
            $activityScore = (int) round(
                ($completionRate * 50.0)
                + (($attPct / 100.0) * 35.0)
                + (($manualPct / 100.0) * 15.0)
            );
            $scoreBadge = $this->resolveScoreBadge($activityScore);

            if ($activityScore >= 80) {
                $qualifyingLecturersCount++;
            }
            if ($acc['edlink_completed'] > 0) {
                $activeEdlinkLecturersCount++;
            }

            $unitNames = array_keys($acc['units']);
            $unitLabel = $employee->homebaseProgram?->formatted_name
                ?: ($unitNames !== [] ? implode(', ', array_slice($unitNames, 0, 2)) : '-');

            $lecturerMetrics[$empId] = [
                'employee_id' => $empId,
                'lecturer_name' => (string) $employee->full_name_with_titles,
                'lecturer_identifier' => (string) ($employee->nip ?: $employee->nidn ?: ''),
                'unit_label' => (string) $unitLabel,
                'class_count' => (int) $acc['class_count'],
                'total_sks' => (float) $acc['total_sks'],
                'completed_sessions' => $completedSessions,
                'total_sessions' => $totalSessions,
                'sessions_display' => sprintf('%d / %d', $completedSessions, $totalSessions),
                'manual_pct' => $manualPct,
                'manual_pct_label' => $this->formatPercent($manualPct),
                'manual_pct_color' => $this->resolvePercentageColor($manualPct),
                'attendance_pct' => $attPct,
                'attendance_pct_label' => $this->formatPercent($attPct),
                'attendance_pct_color' => $this->resolvePercentageColor($attPct),
                'edlink_pct' => $edlinkPct,
                'edlink_display' => $edlinkPct !== null ? $this->formatPercent($edlinkPct) : '-',
                'edlink_color' => $edlinkPct !== null ? $this->resolvePercentageColor($edlinkPct) : 'gray',
                'activity_score' => $activityScore,
                'score_display' => $scoreBadge['display'],
                'score_color' => $scoreBadge['color'],
                'score_status' => $scoreBadge['label'],
            ];
        }

        $teachingLecturersCount = count($lecturerMetrics);

        return $this->scopeBundleCache[$cacheKey] = [
            'lecture_by_prodi' => $lectureByProdi,
            'grading_by_prodi' => $gradingByProdi,
            'class_metrics' => $classMetrics,
            'lecturer_metrics' => $lecturerMetrics,
            'lecture_totals' => [
                'class_count' => $sumClasses,
                'scheduled_sessions' => $sumScheduled,
                'completed_sessions' => $sumCompleted,
                'manual_completed_sessions' => $sumManual,
                'edlink_completed_sessions' => $sumEdlink,
                'sessions_held_pct' => $sumScheduled > 0 ? round(($sumCompleted / $sumScheduled) * 100.0, 1) : 0.0,
                'attendance_recorded_pct' => $sumCompleted > 0 ? round(($sumAttendanceRecorded / $sumCompleted) * 100.0, 1) : 0.0,
                'attendance_on_time_pct' => $sumCompleted > 0 ? round(($sumAttendanceOnTime / $sumCompleted) * 100.0, 1) : 0.0,
                'attention_programs_count' => $lectureAttentionPrograms,
            ],
            'grading_totals' => [
                'class_count' => $sumClasses,
                'locked_classes' => $sumLockedClasses,
                'locked_pct' => $sumClasses > 0 ? round(($sumLockedClasses / $sumClasses) * 100.0, 1) : 0.0,
                'total_krs' => $sumTotalKrs,
                'graded_krs' => $sumGradedKrs,
                'graded_krs_pct' => $sumTotalKrs > 0 ? round(($sumGradedKrs / $sumTotalKrs) * 100.0, 1) : 0.0,
                'ungraded_krs' => $sumUngradedKrs,
                'edited_after_lock_pct' => $sumLockedClasses > 0 ? round(($sumEditedAfterLockClasses / $sumLockedClasses) * 100.0, 1) : 0.0,
                'on_time_pct' => $sumLockedClasses > 0 ? round(($sumOnTimeLockedClasses / $sumLockedClasses) * 100.0, 1) : 0.0,
                'attention_programs_count' => $gradingAttentionPrograms,
            ],
            'meeting_totals' => [
                'achievement_pct' => $sumMeetingTarget > 0 ? round(min(100.0, ($sumMeetingDone / $sumMeetingTarget) * 100.0), 1) : 0.0,
                'closed_by_lecturer_pct' => $sumMeetingDone > 0 ? round(($sumMeetingManual / $sumMeetingDone) * 100.0, 1) : 0.0,
                'student_attendance_pct' => count($attendancePctSamples) > 0
                    ? round(array_sum($attendancePctSamples) / count($attendancePctSamples), 1)
                    : 0.0,
                'lagging_classes_count' => $laggingClassesCount,
            ],
            'lecturer_totals' => [
                'teaching_lecturers_count' => $teachingLecturersCount,
                'qualifying_score_pct' => $teachingLecturersCount > 0
                    ? round(($qualifyingLecturersCount / $teachingLecturersCount) * 100.0, 1)
                    : 0.0,
                'active_edlink_pct' => $teachingLecturersCount > 0
                    ? round(($activeEdlinkLecturersCount / $teachingLecturersCount) * 100.0, 1)
                    : 0.0,
            ],
        ];
    }

    /**
     * Compute meeting execution metrics for a single LectureClass instance.
     *
     * @return array<string, mixed>
     */
    private function computeSingleClassMeetingMetrics(LectureClass $class): array
    {
        $target = max(1, (int) ($class->meeting_count ?: 16));
        $planned = $class->sessions->count();
        $done = 0;
        $manualDone = 0;
        $onTimeDone = 0;
        $presentAttendances = 0;
        $totalAttendances = 0;

        foreach ($class->sessions as $session) {
            if ($session->status === LectureClassSession::STATUS_COMPLETED) {
                $done++;
                if ($session->completion_source === LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL) {
                    $manualDone++;
                }
                if ((bool) $session->is_attendance_on_time) {
                    $onTimeDone++;
                }
            }

            foreach ($session->studentAttendances as $att) {
                if (! $att->is_valid) {
                    continue;
                }
                $totalAttendances++;
                if ($att->status === LectureClassSessionStudentAttendance::STATUS_PRESENT) {
                    $presentAttendances++;
                }
            }
        }

        $achievementPct = round(min(100.0, ($done / $target) * 100.0), 1);
        $closedPct = $done > 0 ? round(($manualDone / $done) * 100.0, 1) : null;
        $onTimePct = $done > 0 ? round(($onTimeDone / $done) * 100.0, 1) : null;

        $attendancePct = null;
        if ($totalAttendances > 0) {
            $attendancePct = round(($presentAttendances / $totalAttendances) * 100.0, 1);
        } elseif ($class->enrollments->isNotEmpty()) {
            $nonZero = $class->enrollments->filter(static fn (LectureClassEnrollment $e): bool => (float) $e->attendance_pct > 0 || (int) $e->attended_sessions_count > 0);
            if ($nonZero->isNotEmpty()) {
                $attendancePct = round((float) $class->enrollments->avg('attendance_pct'), 1);
            }
        }

        $participantCount = max((int) $class->enrolled_count, $class->enrollments->count());
        $courseCode = (string) ($class->course?->code ?? '-');
        $courseName = (string) ($class->course?->name ?? '-');
        $sksDisplay = LectureClassService::formatSksNumber($class->effective_credits);

        $lecturerNames = $class->lecturers
            ->map(static fn (LectureClassLecturer $item): ?string => $item->employee?->full_name_with_titles)
            ->filter(static fn (?string $name): bool => filled($name))
            ->values()
            ->all();

        return [
            'class_id' => (int) $class->getKey(),
            'course_name' => $courseName,
            'class_name' => (string) $class->name,
            'course_meta' => __('lecture_monitoring.columns.pertemuankelas.course_meta', [
                'code' => $courseCode,
                'sks' => $sksDisplay,
                'class' => (string) $class->name,
            ]),
            'study_program_name' => (string) ($class->studyProgram?->formatted_name ?? '-'),
            'lecturers_label' => $lecturerNames !== [] ? implode(', ', $lecturerNames) : '-',
            'done_meetings' => $done,
            'manual_done_meetings' => $manualDone,
            'target_meetings' => $target,
            'planned_meetings' => $planned,
            'meetings_display' => sprintf('%d / %d', $done, $target),
            'meetings_plan_sub' => __('lecture_monitoring.columns.pertemuankelas.from_plan', ['plan' => $planned]),
            'achievement_pct' => $achievementPct,
            'achievement_label' => $this->formatPercent($achievementPct),
            'achievement_color' => $this->resolvePercentageColor($achievementPct),
            'closed_by_lecturer_pct' => $closedPct,
            'closed_by_lecturer_label' => $closedPct !== null ? $this->formatPercent($closedPct) : '-',
            'closed_by_lecturer_color' => $closedPct !== null ? $this->resolvePercentageColor($closedPct) : 'gray',
            'on_time_pct' => $onTimePct,
            'on_time_label' => $onTimePct !== null ? $this->formatPercent($onTimePct) : '-',
            'on_time_color' => $onTimePct !== null ? $this->resolvePercentageColor($onTimePct) : 'gray',
            'attendance_pct' => $attendancePct,
            'attendance_label' => $attendancePct !== null ? $this->formatPercent($attendancePct) : '-',
            'attendance_color' => $attendancePct !== null ? $this->resolvePercentageColor($attendancePct) : 'gray',
            'participant_count' => $participantCount,
            'participants_sub' => __('lecture_monitoring.columns.pertemuankelas.participants_count', ['count' => $participantCount]),
        ];
    }

    /**
     * Load classes for Tab 4 (Keaktifan Dosen) scoped strictly by period + unit_key.
     *
     * @param  list<int>  $programIds
     * @return Collection<int, LectureClass>
     */
    private function loadClassesForLecturerTab(?int $periodId, array $programIds): Collection
    {
        if ($periodId === null || $programIds === [] || ! $this->hasTable('lecture_classes')) {
            return collect();
        }

        return LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $periodId)
            ->whereIn('study_program_id', $programIds)
            ->with(['course', 'studyProgram', 'lecturers.employee.homebaseProgram', 'sessions.studentAttendances'])
            ->get();
    }

    /**
     * Identify locked classes that had grade edits or unlocks after grade_locked_at.
     *
     * @param  Collection<int, LectureClass>  $classes
     * @param  list<int>  $classIds
     * @return array<int, true>
     */
    private function resolveEditedAfterLockClassIds(Collection $classes, array $classIds): array
    {
        if ($classIds === []) {
            return [];
        }

        $edited = [];

        foreach ($classes as $class) {
            if (! $class->is_grade_locked) {
                continue;
            }

            foreach ($class->enrollments as $enrollment) {
                if ((bool) $enrollment->is_krs_edited) {
                    $edited[(int) $class->getKey()] = true;
                    break;
                }
            }
        }

        if ($this->hasTable('lecture_class_grade_logs')) {
            $unlockedIds = LectureClassGradeLog::query()
                ->whereIn('lecture_class_id', $classIds)
                ->where('action_type', LectureClassGradeLog::ACTION_UNLOCK)
                ->distinct()
                ->pluck('lecture_class_id')
                ->all();

            foreach ($unlockedIds as $id) {
                $edited[(int) $id] = true;
            }
        }

        if ($this->hasTable('lecture_class_student_score_logs')) {
            $lockedMap = [];
            foreach ($classes as $class) {
                if ($class->is_grade_locked && $class->grade_locked_at !== null) {
                    $lockedMap[(int) $class->getKey()] = $class->grade_locked_at;
                }
            }

            if ($lockedMap !== []) {
                $scoreLogs = LectureClassStudentScoreLog::query()
                    ->whereIn('lecture_class_id', array_keys($lockedMap))
                    ->select(['lecture_class_id', 'changed_at'])
                    ->get();

                foreach ($scoreLogs as $log) {
                    $cid = (int) $log->lecture_class_id;
                    if ($log->changed_at !== null && isset($lockedMap[$cid]) && $log->changed_at->gt($lockedMap[$cid])) {
                        $edited[$cid] = true;
                    }
                }
            }
        }

        return $edited;
    }

    /**
     * Resolve EDOM status badge label & color.
     *
     * @return array{label: string, color: string}
     */
    private function resolveEdomStatusBadge(float $avgEdom): array
    {
        if ($avgEdom >= 4.0) {
            return [
                'label' => __('lecture_monitoring.status_badges.edom_very_good'),
                'color' => 'success',
            ];
        }

        if ($avgEdom >= 3.0) {
            return [
                'label' => __('lecture_monitoring.status_badges.edom_good'),
                'color' => 'info',
            ];
        }

        return [
            'label' => __('lecture_monitoring.status_badges.edom_review'),
            'color' => 'danger',
        ];
    }

    /**
     * Compute Pearson correlation coefficient r between two numeric series, or null when insufficient variance/data.
     *
     * @param  list<float>  $xs
     * @param  list<float>  $ys
     */
    private function computePearsonCorrelation(array $xs, array $ys): ?float
    {
        $n = count($xs);
        if ($n < 2 || $n !== count($ys)) {
            return null;
        }

        $meanX = array_sum($xs) / $n;
        $meanY = array_sum($ys) / $n;

        $num = 0.0;
        $denX = 0.0;
        $denY = 0.0;

        for ($i = 0; $i < $n; $i++) {
            $dx = $xs[$i] - $meanX;
            $dy = $ys[$i] - $meanY;
            $num += $dx * $dy;
            $denX += $dx * $dx;
            $denY += $dy * $dy;
        }

        $den = sqrt($denX * $denY);
        if ($den <= 0.0) {
            return null;
        }

        return round($num / $den, 2);
    }

    /**
     * Match free-text search against lecturer name/NIP/NIDN and taught course code/name.
     *
     * @param  array<int, LectureClass>  $classes
     */
    private function matchesLecturerOrCourseSearch(string $search, Employee $lecturer, array $classes): bool
    {
        if ($search === '') {
            return true;
        }

        $haystacks = [
            (string) $lecturer->full_name,
            (string) $lecturer->full_name_with_titles,
            (string) ($lecturer->nip ?? ''),
            (string) ($lecturer->nidn ?? ''),
        ];

        foreach ($classes as $class) {
            if ($class->course !== null) {
                $haystacks[] = (string) ($class->course->name ?? '');
                $haystacks[] = (string) ($class->course->code ?? '');
            }
        }

        return $this->matchesTextSearch($search, $haystacks);
    }

    /**
     * Case-insensitive substring match against a list of candidate strings.
     *
     * @param  list<string>  $haystacks
     */
    private function matchesTextSearch(string $needle, array $haystacks): bool
    {
        $lowerNeedle = mb_strtolower(trim($needle));
        if ($lowerNeedle === '') {
            return true;
        }

        foreach ($haystacks as $value) {
            if ($value !== '' && str_contains(mb_strtolower($value), $lowerNeedle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Empty fallback metric array for a study program on Tab 1 (Perkuliahan).
     *
     * @return array<string, mixed>
     */
    private function emptyLectureProdiMetrics(StudyProgram $prodi): array
    {
        $badge = $this->resolveScoreBadge(0);

        return [
            'study_program_id' => (int) $prodi->getKey(),
            'unit_label' => $prodi->formatted_name,
            'score' => 0,
            'score_display' => $badge['display'],
            'score_color' => $badge['color'],
            'score_status' => $badge['label'],
            'class_count' => 0,
            'scheduled_sessions' => 0,
            'completed_sessions' => 0,
            'manual_completed_sessions' => 0,
            'edlink_completed_sessions' => 0,
            'attendance_recorded_pct' => 0.0,
            'attendance_recorded_label' => '0.0%',
            'attendance_recorded_color' => 'danger',
            'attendance_on_time_pct' => 0.0,
            'attendance_on_time_label' => '0.0%',
            'attendance_on_time_color' => 'danger',
        ];
    }

    /**
     * Empty fallback metric array for a study program on Tab 2 (Penilaian).
     *
     * @return array<string, mixed>
     */
    private function emptyGradingProdiMetrics(StudyProgram $prodi): array
    {
        $badge = $this->resolveScoreBadge(0);

        return [
            'study_program_id' => (int) $prodi->getKey(),
            'unit_label' => $prodi->formatted_name,
            'score' => 0,
            'score_display' => $badge['display'],
            'score_color' => $badge['color'],
            'score_status' => $badge['label'],
            'class_count' => 0,
            'locked_classes' => 0,
            'published_classes' => 0,
            'locked_pct' => 0.0,
            'locked_pct_label' => '0.0%',
            'locked_pct_color' => 'danger',
            'total_krs' => 0,
            'graded_krs' => 0,
            'graded_krs_pct' => 0.0,
            'graded_krs_pct_label' => '0.0%',
            'graded_krs_pct_color' => 'danger',
            'ungraded_krs' => 0,
            'edited_after_lock_pct' => 0.0,
            'edited_after_lock_label' => '0.0%',
            'edited_after_lock_color' => 'success',
            'on_time_pct' => 0.0,
            'on_time_label' => '0.0%',
            'on_time_color' => 'danger',
        ];
    }

    /**
     * Normalize incoming filter dictionary into strict typed values.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     period_id: ?int,
     *     unit_key: ?string,
     *     curriculum_year: ?string,
     *     lecture_system_id: ?int,
     *     search: string
     * }
     */
    private function normalizeFilters(array $filters): array
    {
        $rawPeriod = $filters['period_id'] ?? $filters['academic_period_id'] ?? null;
        $periodId = is_numeric($rawPeriod) && (int) $rawPeriod > 0 ? (int) $rawPeriod : null;

        $rawUnit = $filters['unit_key'] ?? $filters['unit'] ?? null;
        $unitKey = filled($rawUnit) ? trim((string) $rawUnit) : null;

        $rawCurriculum = $filters['curriculum_year'] ?? null;
        $curriculumYear = filled($rawCurriculum) ? trim((string) $rawCurriculum) : null;

        $rawSystem = $filters['lecture_system_id'] ?? null;
        $lectureSystemId = is_numeric($rawSystem) && (int) $rawSystem > 0 ? (int) $rawSystem : null;

        $search = trim((string) ($filters['search'] ?? ''));

        return [
            'period_id' => $periodId,
            'unit_key' => $unitKey,
            'curriculum_year' => $curriculumYear,
            'lecture_system_id' => $lectureSystemId,
            'search' => $search,
        ];
    }

    /**
     * Resolve leaf active StudyProgram IDs for a given unit_key (defaulting to all active programs).
     *
     * @return list<int>
     */
    private function resolveScopedProgramIds(?string $unitKey): array
    {
        if (filled($unitKey)) {
            return $this->batchService->resolveLeafStudyProgramIdsForUnitKey((string) $unitKey);
        }

        if (! $this->hasTable('ref_study_programs')) {
            return [];
        }

        return StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Build a deterministic cache key for normalized filters.
     *
     * @param  array<string, mixed>  $filters
     */
    private function buildFilterCacheKey(array $filters): string
    {
        return implode('|', [
            (string) ($filters['period_id'] ?? ''),
            (string) ($filters['unit_key'] ?? ''),
            (string) ($filters['curriculum_year'] ?? ''),
            (string) ($filters['lecture_system_id'] ?? ''),
            mb_strtolower((string) ($filters['search'] ?? '')),
        ]);
    }

    /**
     * Memoized SQLite + MySQL safe Schema::hasTable check.
     */
    private function hasTable(string $table): bool
    {
        if (! array_key_exists($table, $this->tableExistsCache)) {
            $this->tableExistsCache[$table] = Schema::hasTable($table);
        }

        return $this->tableExistsCache[$table];
    }

    /**
     * Memoized SQLite + MySQL safe Schema::hasColumn check.
     */
    private function hasColumn(string $table, string $column): bool
    {
        $key = $table.'.'.$column;

        if (! array_key_exists($key, $this->columnExistsCache)) {
            $this->columnExistsCache[$key] = $this->hasTable($table) && Schema::hasColumn($table, $column);
        }

        return $this->columnExistsCache[$key];
    }
}
