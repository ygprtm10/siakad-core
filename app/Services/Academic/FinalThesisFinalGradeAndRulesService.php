<?php

namespace App\Services\Academic;

use App\Enums\CourseType;
use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\Course;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisExamRequirement;
use App\Models\Academic\FinalThesisGradeElement;
use App\Models\Academic\FinalThesisStage;
use App\Models\Academic\FinalThesisStageComposition;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\Academic\ThesisRequirementReference;
use App\Models\Reference\AcademicPeriod;
use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Data Tugas Akhir:
 * - Deliverable 1: Nilai Akhir (Nilai Komponen summary, Nilai Mata Kuliah Skripsi sync &
 *   class-lock vs TA-lock audit trail, and printable A4 rep-nilaita ViewModel)
 * - Deliverable 2 & 3: Tahap Tugas Akhir options, Aturan Tahap dan Syarat Ujian TA
 *   transactional stage synchronization, and 4-type Tambah Syarat modal persistence.
 *
 * All helper methods are public and all cross-panel Filament URLs explicitly pass panel: 'academic'.
 */
class FinalThesisFinalGradeAndRulesService
{
    public function __construct(
        public readonly FinalThesisService $finalThesisService,
        public readonly FinalThesisExamAndGradeService $examAndGradeService,
        public readonly LectureClassGradingService $gradingService,
        public readonly AcademicClassReportService $classReportService,
        public readonly ThesisProposalService $proposalService,
    ) {}

    /**
     * Localized stage type options for Daftar Tahapan (Tanpa Ujian / Dengan Ujian).
     *
     * @return array<string, string>
     */
    public static function stageTypeOptions(): array
    {
        return [
            FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM => __('academic.final_theses.stage_rules.stage_types.without_exam'),
            FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM => __('academic.final_theses.stage_rules.stage_types.with_exam'),
        ];
    }

    /**
     * Resolve localized stage type label.
     */
    public static function stageTypeLabel(?string $type): string
    {
        return match ((string) $type) {
            FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM => __('academic.final_theses.stage_rules.stage_types.with_exam'),
            default => __('academic.final_theses.stage_rules.stage_types.without_exam'),
        };
    }

    /**
     * Localized requirement type options for Tambah Syarat - {Nama Tahapan} modal (4 types).
     *
     * @return array<string, string>
     */
    public static function requirementTypeOptions(): array
    {
        return [
            FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD => __('academic.final_theses.stage_rules.requirement_types.no_upload'),
            FinalThesisStageRuleRequirement::TYPE_SUPERVISION => __('academic.final_theses.stage_rules.requirement_types.supervision'),
            FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE => __('academic.final_theses.stage_rules.requirement_types.upload_file'),
            FinalThesisStageRuleRequirement::TYPE_LINK => __('academic.final_theses.stage_rules.requirement_types.link'),
        ];
    }

    /**
     * Resolve localized requirement type label.
     */
    public static function requirementTypeLabel(?string $type): string
    {
        return match ((string) $type) {
            FinalThesisStageRuleRequirement::TYPE_SUPERVISION => __('academic.final_theses.stage_rules.requirement_types.supervision'),
            FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE => __('academic.final_theses.stage_rules.requirement_types.upload_file'),
            FinalThesisStageRuleRequirement::TYPE_LINK => __('academic.final_theses.stage_rules.requirement_types.link'),
            default => __('academic.final_theses.stage_rules.requirement_types.no_upload'),
        };
    }

    /**
     * Determine whether a requirement type requires a numeric Jumlah value.
     */
    public static function requirementTypeNeedsQuantity(?string $type): bool
    {
        return in_array((string) $type, [
            FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
            FinalThesisStageRuleRequirement::TYPE_SUPERVISION,
        ], true);
    }

    /**
     * Localized active/inactive status options for stage requirements.
     *
     * @return array<int, string>
     */
    public static function requirementStatusOptions(): array
    {
        return [
            1 => __('academic.final_theses.stage_rules.requirement_statuses.active'),
            0 => __('academic.final_theses.stage_rules.requirement_statuses.inactive'),
        ];
    }

    /**
     * Ordered master stage options keyed by final_thesis_stages.id.
     *
     * @return array<int, string>
     */
    public function getStageOptions(): array
    {
        if (! Schema::hasTable('final_thesis_stages')) {
            return [];
        }

        return FinalThesisStage::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (FinalThesisStage $stage): array => [
                (int) $stage->getKey() => (string) $stage->name,
            ])
            ->all();
    }

    /**
     * Ordered selectable grade element options from FinalThesisGradeElement
     * (falling back to ThesisProposalGradeElement if empty), formatted as "code - name".
     *
     * @return array<int, string>
     */
    public function getGradeElementOptions(): array
    {
        if (Schema::hasTable('final_thesis_grade_elements')) {
            $elements = FinalThesisGradeElement::query()
                ->orderBy('sort_order')
                ->orderBy('code')
                ->orderBy('name')
                ->get();

            if ($elements->isNotEmpty()) {
                return $elements
                    ->mapWithKeys(static fn (FinalThesisGradeElement $element): array => [
                        (int) $element->getKey() => sprintf('%s - %s', (string) $element->code, (string) $element->name),
                    ])
                    ->all();
            }
        }

        if (Schema::hasTable('thesis_proposal_grade_elements')) {
            return ThesisProposalGradeElement::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(static fn (ThesisProposalGradeElement $element): array => [
                    (int) $element->getKey() => sprintf('%s - %s', (string) $element->code, (string) $element->name),
                ])
                ->all();
        }

        return [];
    }

    /**
     * Map of selectable grade element IDs to display names.
     *
     * @return array<int, string>
     */
    public function getGradeElementNameMap(): array
    {
        if (Schema::hasTable('final_thesis_grade_elements')) {
            $elements = FinalThesisGradeElement::query()
                ->orderBy('sort_order')
                ->orderBy('code')
                ->orderBy('name')
                ->get();

            if ($elements->isNotEmpty()) {
                return $elements
                    ->mapWithKeys(static fn (FinalThesisGradeElement $element): array => [
                        (int) $element->getKey() => (string) $element->name,
                    ])
                    ->all();
            }
        }

        if (Schema::hasTable('thesis_proposal_grade_elements')) {
            return ThesisProposalGradeElement::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(static fn (ThesisProposalGradeElement $element): array => [
                    (int) $element->getKey() => (string) $element->name,
                ])
                ->all();
        }

        return [];
    }

    /**
     * Determine whether a FinalThesisGradeElement is currently referenced by any
     * stage rule composition or student stage composition.
     */
    public function isGradeElementInUse(FinalThesisGradeElement $element): bool
    {
        $targetId = (int) $element->getKey();

        if (Schema::hasTable('final_thesis_stage_rule_items')) {
            $ruleItems = FinalThesisStageRuleItem::query()
                ->select(['id', 'supervisor_components', 'examiner_components'])
                ->where(static function ($query): void {
                    $query->whereNotNull('supervisor_components')
                        ->orWhereNotNull('examiner_components');
                })
                ->get();

            foreach ($ruleItems as $item) {
                foreach (['supervisor_components', 'examiner_components'] as $column) {
                    $components = is_array($item->{$column}) ? $item->{$column} : [];
                    foreach ($components as $entry) {
                        if (is_array($entry) && (int) ($entry['element_id'] ?? 0) === $targetId) {
                            return true;
                        }
                    }
                }
            }
        }

        if (Schema::hasTable('final_thesis_stage_compositions')) {
            $compositions = FinalThesisStageComposition::query()
                ->select(['id', 'supervisor_components', 'examiner_components'])
                ->where(static function ($query): void {
                    $query->whereNotNull('supervisor_components')
                        ->orWhereNotNull('examiner_components');
                })
                ->get();

            foreach ($compositions as $composition) {
                foreach (['supervisor_components', 'examiner_components'] as $column) {
                    $components = is_array($composition->{$column}) ? $composition->{$column} : [];
                    foreach ($components as $entry) {
                        if (is_array($entry) && (int) ($entry['element_id'] ?? 0) === $targetId) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * Propagate a FinalThesisGradeElement rename to stored stage rule composition component snapshots.
     */
    public function syncGradeElementRename(FinalThesisGradeElement $element): void
    {
        if (! Schema::hasTable('final_thesis_stage_rule_items')) {
            return;
        }

        $targetId = (int) $element->getKey();
        $newName = trim((string) $element->name);

        if ($targetId <= 0 || $newName === '') {
            return;
        }

        $items = FinalThesisStageRuleItem::query()
            ->where(static function ($query): void {
                $query->whereNotNull('supervisor_components')
                    ->orWhereNotNull('examiner_components');
            })
            ->get();

        foreach ($items as $item) {
            $dirty = false;
            $updates = [];

            foreach (['supervisor_components', 'examiner_components'] as $column) {
                $components = is_array($item->{$column}) ? $item->{$column} : [];
                $changed = false;

                foreach ($components as $idx => $entry) {
                    if (is_array($entry) && (int) ($entry['element_id'] ?? 0) === $targetId) {
                        $components[$idx]['name'] = $newName;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $updates[$column] = $components;
                    $dirty = true;
                }
            }

            if ($dirty) {
                $item->update($updates);
            }
        }
    }

    /**
     * Deduplicated preset list of requirement names pulling active ThesisRequirementReference
     * rows first, merged cleanly with existing TA exam & stage rule requirement names.
     *
     * @return list<string>
     */
    public function requirementPresetOptions(): array
    {
        $names = [];

        if (Schema::hasTable('thesis_requirement_references')) {
            $refNames = ThesisRequirementReference::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name')
                ->all();

            foreach ($refNames as $name) {
                $trimmed = trim((string) $name);
                if ($trimmed !== '') {
                    $names[$trimmed] = $trimmed;
                }
            }
        }

        if (Schema::hasTable('final_thesis_exam_requirements')) {
            $examReqNames = FinalThesisExamRequirement::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name')
                ->all();

            foreach ($examReqNames as $name) {
                $trimmed = trim((string) $name);
                if ($trimmed !== '') {
                    $names[$trimmed] = $trimmed;
                }
            }
        }

        if (Schema::hasTable('final_thesis_stage_rule_requirements')) {
            $ruleReqNames = FinalThesisStageRuleRequirement::query()
                ->orderBy('name')
                ->pluck('name')
                ->all();

            foreach ($ruleReqNames as $name) {
                $trimmed = trim((string) $name);
                if ($trimmed !== '') {
                    $names[$trimmed] = $trimmed;
                }
            }
        }

        return array_values($names);
    }

    /**
     * Resolve all descendant unit keys for hierarchical filtering on Aturan Tahap dan Syarat Ujian TA.
     *
     * @return list<string>
     */
    public function resolveRuleUnitKeys(string $unitKey): array
    {
        return $this->proposalService->resolveStageRuleUnitKeys($unitKey);
    }

    /**
     * Resolve clean display label for a unit_key.
     */
    public function resolveUnitLabel(string $unitKey): string
    {
        return $this->proposalService->resolveUnitLabel($unitKey);
    }

    /**
     * Build complete logic-free ViewModel payload for Nilai Akhir page & rep-nilaita print view.
     *
     * @return array<string, mixed>
     */
    public function buildFinalGradesViewData(FinalThesis $thesis): array
    {
        $thesis->loadMissing([
            'student.studyProgram',
            'startAcademicPeriod',
            'advisors.lecturer',
            'examiners.lecturer',
        ]);

        $tabs = $this->examAndGradeService->resolveGradingTabs($thesis);
        $isFallbackScheme = false;
        $componentRows = [];
        $incompleteStages = [];
        $allStagesComplete = $tabs !== [];
        $totalFinalScoreSum = 0.0;

        foreach ($tabs as $tab) {
            if (! empty($tab['is_fallback_scheme'])) {
                $isFallbackScheme = true;
            }

            $stageData = $this->examAndGradeService->buildStageGradesViewData($thesis, (string) $tab['key']);
            $supMatrix = (array) ($stageData['supervisor_matrix'] ?? []);
            $exmMatrix = (array) ($stageData['examiner_matrix'] ?? []);

            $supRoleWeight = (float) ($supMatrix['role_weight'] ?? 0.0);
            $exmRoleWeight = (float) ($exmMatrix['role_weight'] ?? 0.0);
            $supHasComp = ! empty($supMatrix['has_components']);
            $exmHasComp = ! empty($exmMatrix['has_components']);
            $compositionEmpty = ($supRoleWeight <= 0.0 && $exmRoleWeight <= 0.0) && ! $supHasComp && ! $exmHasComp;

            $scorers = [];
            $hasAnyActiveRole = false;
            $allActiveScorersComplete = true;

            if (! $compositionEmpty) {
                $supRows = (array) ($supMatrix['breakdown_rows'] ?? []);
                if ($supRoleWeight > 0.0 || $supHasComp) {
                    $hasAnyActiveRole = true;
                    if ($supRows === []) {
                        $allActiveScorersComplete = false;
                    }
                    foreach ($supRows as $sRow) {
                        $isComplete = (bool) ($sRow['is_complete'] ?? false);
                        if (! $isComplete) {
                            $allActiveScorersComplete = false;
                        }
                        $scorers[] = [
                            'role_label' => (string) ($sRow['role_label'] ?? ''),
                            'name' => (string) ($sRow['name'] ?? '-'),
                            'score' => $sRow['total_score'] ?? null,
                            'score_formatted' => (string) ($sRow['total_score_formatted'] ?? '-'),
                            'is_complete' => $isComplete,
                        ];
                    }
                }

                $exmRows = (array) ($exmMatrix['breakdown_rows'] ?? []);
                if ($exmRoleWeight > 0.0 || $exmHasComp) {
                    $hasAnyActiveRole = true;
                    if ($exmRows === []) {
                        $allActiveScorersComplete = false;
                    }
                    foreach ($exmRows as $eRow) {
                        $isComplete = (bool) ($eRow['is_complete'] ?? false);
                        if (! $isComplete) {
                            $allActiveScorersComplete = false;
                        }
                        $scorers[] = [
                            'role_label' => (string) ($eRow['role_label'] ?? ''),
                            'name' => (string) ($eRow['name'] ?? '-'),
                            'score' => $eRow['total_score'] ?? null,
                            'score_formatted' => (string) ($eRow['total_score_formatted'] ?? '-'),
                            'is_complete' => $isComplete,
                        ];
                    }
                }
            }

            $stageComplete = ! $compositionEmpty && $hasAnyActiveRole && $allActiveScorersComplete && $scorers !== [];
            $stageWeightPct = (float) ($tab['weight_pct'] ?? 0.0);
            $stageTotal = $stageComplete ? round((float) ($stageData['stage_total'] ?? 0.0), 2) : null;
            $weightedValue = $stageTotal !== null ? round($stageTotal * ($stageWeightPct / 100.0), 2) : null;

            if ($stageComplete && $weightedValue !== null) {
                $totalFinalScoreSum += $weightedValue;
            } else {
                $allStagesComplete = false;
                $incompleteStages[] = (string) ($tab['label'] ?? '');
            }

            $componentRows[] = [
                'stage_key' => (string) ($tab['key'] ?? ''),
                'stage_label' => (string) ($tab['label'] ?? '-'),
                'is_complete' => $stageComplete,
                'composition_empty' => $compositionEmpty,
                'scorers' => $scorers,
                'rerata' => $stageTotal,
                'rerata_formatted' => $stageTotal !== null ? $this->examAndGradeService->formatScore($stageTotal) : '-',
                'bobot' => $stageWeightPct,
                'bobot_formatted' => $this->examAndGradeService->formatPercent($stageWeightPct),
                'weighted' => $weightedValue,
                'weighted_formatted' => $weightedValue !== null ? $this->examAndGradeService->formatScore($weightedValue) : '-',
            ];
        }

        $totalFinalScore = $allStagesComplete ? round($totalFinalScoreSum, 2) : null;
        $totalFinalScoreFormatted = $totalFinalScore !== null
            ? $this->examAndGradeService->formatScore($totalFinalScore)
            : '-';

        $courseRows = $this->buildThesisCourseGradeRows($thesis);

        $pendingReasons = [];
        if ($incompleteStages !== []) {
            $pendingReasons[] = __('academic.final_theses.final_grades.pending_stage_incomplete', [
                'stages' => implode(', ', $incompleteStages),
            ]);
        }

        $hasUnlockedLatestCourse = true;
        if ($courseRows !== []) {
            $latestCourse = $courseRows[count($courseRows) - 1];
            $hasUnlockedLatestCourse = ! (bool) ($latestCourse['is_locked'] ?? false);
        }

        if ($hasUnlockedLatestCourse) {
            $pendingReasons[] = __('academic.final_theses.final_grades.pending_course_unlocked');
        }

        $hasEditableRows = false;
        foreach ($courseRows as $cRow) {
            if (! empty($cRow['can_edit_lock']) || ! empty($cRow['can_edit_score'])) {
                $hasEditableRows = true;
                break;
            }
        }

        return [
            'is_fallback_scheme' => $isFallbackScheme,
            'component_rows' => $componentRows,
            'total_final_score' => $totalFinalScore,
            'total_final_score_formatted' => $totalFinalScoreFormatted,
            'course_rows' => $courseRows,
            'has_editable_rows' => $hasEditableRows,
            'status_final' => [
                'is_final' => $pendingReasons === [],
                'label' => $pendingReasons === []
                    ? __('academic.final_theses.final_grades.status_final')
                    : __('academic.final_theses.final_grades.status_not_final'),
                'pending_reasons' => $pendingReasons,
            ],
        ];
    }

    /**
     * Query and format chronological Skripsi / Tugas Akhir course enrollments for the student.
     *
     * @return list<array<string, mixed>>
     */
    public function buildThesisCourseGradeRows(FinalThesis $thesis): array
    {
        if (! Schema::hasTable('lecture_class_enrollments') || ! Schema::hasTable('lecture_classes')) {
            return [];
        }

        $student = $thesis->student;
        if (! $student instanceof Student) {
            return [];
        }

        $studentId = (int) $student->getKey();
        $studentNim = trim((string) $student->nim);

        $enrollments = LectureClassEnrollment::query()
            ->where(static function ($query) use ($studentId, $studentNim): void {
                $query->where('student_id', $studentId);
                if ($studentNim !== '') {
                    $query->orWhere('student_nim', $studentNim);
                }
            })
            ->with([
                'lectureClass.academicPeriod',
                'lectureClass.course.courseType',
                'lectureClass.gradeLockedBy',
                'gradeLockedBy',
            ])
            ->get()
            ->filter(fn (LectureClassEnrollment $enrollment): bool => $this->isEnrollmentThesisCourse($enrollment))
            ->sortBy(static fn (LectureClassEnrollment $enrollment): string => sprintf(
                '%s_%010d',
                (string) ($enrollment->lectureClass?->academicPeriod?->code ?? '00000'),
                (int) $enrollment->getKey(),
            ))
            ->values();

        if ($enrollments->isEmpty()) {
            return [];
        }

        $activePeriodId = Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()
                ->where('is_active', true)
                ->orderByDesc('code')
                ->value('id')
            : null;
        $activePeriodId = $activePeriodId !== null ? (int) $activePeriodId : null;

        /** @var LectureClassEnrollment|null $latestEnrollment */
        $latestEnrollment = $enrollments->last();
        $latestPeriodId = $latestEnrollment?->lectureClass?->ref_academic_period_id !== null
            ? (int) $latestEnrollment->lectureClass->ref_academic_period_id
            : null;

        $startPeriodId = $thesis->start_academic_period_id !== null
            ? (int) $thesis->start_academic_period_id
            : null;

        $rows = [];
        foreach ($enrollments as $index => $enrollment) {
            $class = $enrollment->lectureClass;
            $course = $class?->course;
            $period = $class?->academicPeriod;
            $periodId = $class?->ref_academic_period_id !== null ? (int) $class->ref_academic_period_id : null;

            $isLockedFromClass = $this->isEnrollmentLockedFromClass($enrollment);
            $isLockedFromThesis = ! $isLockedFromClass && (
                $enrollment->grade_lock_source === LectureClassEnrollment::LOCK_SOURCE_FINAL_THESIS
                || (bool) ($enrollment->is_grade_locked_override ?? false)
            );
            $isLocked = $isLockedFromClass || $isLockedFromThesis;

            $notes = '';
            if ($isLockedFromClass) {
                $locker = trim((string) (
                    $enrollment->grade_locked_by_name
                    ?: $class?->grade_locked_by_name
                    ?: $class?->gradeLockedBy?->name
                    ?: $enrollment->gradeLockedBy?->name
                    ?: __('academic.final_theses.final_grades.default_locker')
                ));
                $notes = __('academic.final_theses.final_grades.locked_from_class', ['user' => $locker]);
            } elseif ($isLockedFromThesis) {
                $locker = trim((string) (
                    $enrollment->grade_locked_by_name
                    ?: $enrollment->gradeLockedBy?->name
                    ?: __('academic.final_theses.final_grades.default_locker')
                ));
                $notes = __('academic.final_theses.final_grades.locked_from_thesis', ['user' => $locker]);
            }

            $isEditablePeriod = ($startPeriodId !== null && $periodId === $startPeriodId)
                || ($activePeriodId !== null && $periodId === $activePeriodId)
                || ($latestPeriodId !== null && $periodId === $latestPeriodId);

            $canEditLock = ! $isLockedFromClass;
            $canEditScore = ! $isLockedFromClass && $isEditablePeriod;

            $creditsFormatted = $course instanceof Course
                ? $course->formatted_credits
                : '0';

            $courseLabel = $course instanceof Course
                ? sprintf('%s - %s - %s SKS', (string) $course->code, (string) $course->name, $creditsFormatted)
                : '-';

            $scoreNumeric = $enrollment->final_score !== null
                ? number_format((float) $enrollment->final_score, 2, '.', '')
                : '';

            $scoreFormatted = $enrollment->final_score !== null
                ? number_format((float) $enrollment->final_score, 2, ',', '.')
                : '-';

            $rows[] = [
                'no' => $index + 1,
                'enrollment_id' => (int) $enrollment->getKey(),
                'period_id' => $periodId,
                'period_name' => (string) ($period?->name ?? '-'),
                'course_label' => $courseLabel,
                'score_numeric' => $scoreNumeric,
                'score_formatted' => $scoreFormatted,
                'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-',
                'is_passed' => (bool) ($enrollment->is_passed ?? false),
                'has_grade' => $enrollment->final_score !== null || filled($enrollment->grade_letter),
                'origin_label' => __('academic.final_theses.final_grades.origin_krs'),
                'is_locked_from_class' => $isLockedFromClass,
                'is_locked_from_thesis' => $isLockedFromThesis,
                'is_locked' => $isLocked,
                'is_deferred' => (bool) ($enrollment->is_grade_deferred ?? false),
                'notes' => $notes,
                'can_edit_score' => $canEditScore,
                'can_edit_lock' => $canEditLock,
            ];
        }

        return $rows;
    }

    /**
     * Determine safely whether an enrollment's LectureClass is a Skripsi / Final Project course
     * without directly casting PHP Enums to string.
     */
    public function isEnrollmentThesisCourse(LectureClassEnrollment $enrollment): bool
    {
        $class = $enrollment->lectureClass;
        if (! $class instanceof LectureClass) {
            return false;
        }

        $course = $class->course;
        if (! $course instanceof Course) {
            return false;
        }

        $courseTypeVal = $this->unwrapEnumValue($course->course_type);
        if ($courseTypeVal === CourseType::FinalProject->value) {
            return true;
        }

        if ($this->gradingService->isThesisCourse($class)) {
            return true;
        }

        $courseName = mb_strtolower(trim((string) $course->name));

        return str_contains($courseName, 'skripsi') || str_contains($courseName, 'tugas akhir');
    }

    /**
     * Determine whether a course enrollment is strictly locked from Kelas Kuliah.
     */
    public function isEnrollmentLockedFromClass(LectureClassEnrollment $enrollment): bool
    {
        if ($enrollment->grade_lock_source === LectureClassEnrollment::LOCK_SOURCE_CLASS) {
            return true;
        }

        if ($enrollment->grade_lock_source === LectureClassEnrollment::LOCK_SOURCE_FINAL_THESIS) {
            return false;
        }

        if ($enrollment->is_grade_locked_override === false) {
            return false;
        }

        return (bool) ($enrollment->lectureClass?->is_grade_locked ?? false);
    }

    /**
     * Transactionally persist editable unlocked Nilai Mata Kuliah rows, enforcing a strict
     * server-side guard so rows locked from Kelas Kuliah can NEVER be mutated, and syncing
     * the latest score & grade_letter back to final_theses.
     *
     * @param  array<int|string, array{score?: mixed, is_locked?: mixed}>  $rows
     *
     * @throws ValidationException
     */
    public function saveFinalCourseGrades(
        FinalThesis $thesis,
        array $rows,
        ?int $userId,
        ?string $userName,
    ): int {
        $viewData = $this->buildFinalGradesViewData($thesis);
        $metaById = [];
        foreach ($viewData['course_rows'] as $row) {
            $metaById[(int) $row['enrollment_id']] = $row;
        }

        if ($metaById === []) {
            return 0;
        }

        $errors = [];
        $parsedUpdates = [];

        foreach ($metaById as $enrollmentId => $meta) {
            if (! empty($meta['is_locked_from_class'])) {
                continue;
            }

            $input = $rows[$enrollmentId] ?? $rows[(string) $enrollmentId] ?? null;
            if (! is_array($input)) {
                continue;
            }

            $scoreValue = null;
            $hasScoreInput = false;

            if (! empty($meta['can_edit_score']) && array_key_exists('score', $input)) {
                $hasScoreInput = true;
                $rawScore = $input['score'];
                if ($rawScore !== null && trim((string) $rawScore) !== '') {
                    $normalized = str_replace(',', '.', trim((string) $rawScore));
                    if (! is_numeric($normalized)) {
                        $errors["courseInputs.{$enrollmentId}.score"] = __('academic.final_theses.final_grades.validation.score_numeric');
                        continue;
                    }
                    $numeric = round((float) $normalized, 2);
                    if ($numeric < 0.0 || $numeric > 100.0) {
                        $errors["courseInputs.{$enrollmentId}.score"] = __('academic.final_theses.final_grades.validation.score_range');
                        continue;
                    }
                    $scoreValue = $numeric;
                }
            }

            $lockFlag = ! empty($meta['can_edit_lock']) && array_key_exists('is_locked', $input)
                ? (bool) $input['is_locked']
                : (bool) $meta['is_locked'];

            $parsedUpdates[$enrollmentId] = [
                'has_score_input' => $hasScoreInput,
                'score' => $scoreValue,
                'is_locked' => $lockFlag,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($parsedUpdates === []) {
            return 0;
        }

        $lockerLabel = filled($userName)
            ? trim((string) $userName)
            : __('academic.final_theses.final_grades.default_locker');

        return DB::transaction(function () use ($thesis, $parsedUpdates, $userId, $lockerLabel): int {
            $updatedCount = 0;
            $latestScore = null;
            $latestGradeLetter = null;
            $syncThesisScore = false;

            $enrollments = LectureClassEnrollment::query()
                ->whereIn('id', array_keys($parsedUpdates))
                ->with(['lectureClass.academicPeriod', 'lectureClass.course', 'lectureClass.studyProgram'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($parsedUpdates as $enrollmentId => $payload) {
                /** @var LectureClassEnrollment|null $enrollment */
                $enrollment = $enrollments->get($enrollmentId);
                if (! $enrollment instanceof LectureClassEnrollment) {
                    continue;
                }

                // Double server-side guard against mutating class-locked rows
                if ($this->isEnrollmentLockedFromClass($enrollment)) {
                    continue;
                }

                $updateData = [];

                if ($payload['has_score_input']) {
                    $score = $payload['score'];
                    if ($score === null) {
                        $updateData['final_score'] = null;
                        $updateData['grade_letter'] = null;
                        $updateData['grade_point'] = null;
                        $updateData['is_passed'] = null;
                        $latestScore = null;
                        $latestGradeLetter = null;
                        $syncThesisScore = true;
                    } else {
                        $class = $enrollment->lectureClass;
                        $scales = $class instanceof LectureClass
                            ? $this->gradingService->resolveClassGradeScales($class)
                            : [];
                        $matchedScale = $scales !== []
                            ? $this->gradingService->matchScaleForScore($score, $scales)
                            : null;

                        $gradeLetter = $matchedScale !== null ? (string) $matchedScale['grade'] : $this->fallbackGradeLetter($score);
                        $gradePoint = $matchedScale !== null ? round((float) $matchedScale['grade_point'], 2) : $this->fallbackGradePoint($score);
                        $isPassed = $gradePoint >= 1.00;

                        $updateData['final_score'] = $score;
                        $updateData['grade_letter'] = $gradeLetter;
                        $updateData['grade_point'] = $gradePoint;
                        $updateData['is_passed'] = $isPassed;
                        $updateData['is_default_grade'] = false;

                        $latestScore = $score;
                        $latestGradeLetter = $gradeLetter;
                        $syncThesisScore = true;
                    }
                }

                if ($payload['is_locked']) {
                    $updateData['is_grade_locked_override'] = true;
                    $updateData['grade_lock_source'] = LectureClassEnrollment::LOCK_SOURCE_FINAL_THESIS;
                    $updateData['grade_locked_by'] = $userId;
                    $updateData['grade_locked_by_name'] = $lockerLabel;
                } else {
                    $updateData['is_grade_locked_override'] = false;
                    $updateData['grade_lock_source'] = null;
                    $updateData['grade_locked_by'] = null;
                    $updateData['grade_locked_by_name'] = null;
                }

                $enrollment->update($updateData);
                $updatedCount++;
            }

            if ($syncThesisScore) {
                $thesis->update([
                    'final_score' => $latestScore,
                    'grade_letter' => $latestGradeLetter,
                ]);
            }

            return $updatedCount;
        });
    }

    /**
     * Build logic-free payload for printable A4 LAPORAN NILAI TUGAS AKHIR
     * (/academic/rep-nilaita/{finalThesis}).
     *
     * @return array<string, mixed>
     */
    public function buildFinalGradesPrintData(FinalThesis $thesis): array
    {
        $thesis->loadMissing([
            'student.studyProgram',
            'startAcademicPeriod',
        ]);

        $student = $thesis->student;
        $viewData = $this->buildFinalGradesViewData($thesis);
        $kop = $this->classReportService->buildKopHeader();

        return [
            'title' => __('academic.final_theses.final_grades.print.report_title'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'kop' => $kop,
            'back_url' => FinalThesisResource::getUrl('final-grades', ['record' => $thesis], panel: 'academic'),
            'thesis' => [
                'nim' => (string) ($student?->nim ?? '-'),
                'student_name' => (string) ($student?->full_name ?? '-'),
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'title' => $this->finalThesisService->sanitizePlainTitle($thesis->title),
            ],
            'data' => $viewData,
        ];
    }

    /**
     * Synchronize ordered stages on a FinalThesisStageRule inside DB::transaction,
     * preserving existing FinalThesisStageRuleItem IDs (and their child requirements),
     * clearing weight & composition_configured when Tanpa Ujian, and recomputing
     * stage_count and total_weight.
     *
     * @param  array<int|string, array<string, mixed>>  $stageRows
     */
    public function syncRuleWithStages(FinalThesisStageRule $rule, array $stageRows): FinalThesisStageRule
    {
        return DB::transaction(static function () use ($rule, $stageRows): FinalThesisStageRule {
            $existingById = $rule->items()->get()->keyBy('id');
            $existingByStageId = $rule->items()->get()->keyBy('final_thesis_stage_id');

            $normalized = [];
            $seenStageIds = [];

            foreach (array_values($stageRows) as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $stageId = is_numeric($row['final_thesis_stage_id'] ?? null)
                    ? (int) $row['final_thesis_stage_id']
                    : 0;

                if ($stageId <= 0 || isset($seenStageIds[$stageId])) {
                    continue;
                }

                $seenStageIds[$stageId] = true;

                $stageType = (string) ($row['stage_type'] ?? FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM);
                if (! in_array($stageType, [
                    FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                    FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM,
                ], true)) {
                    $stageType = FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM;
                }

                $weight = null;
                if ($stageType === FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM) {
                    $rawWeight = $row['weight'] ?? null;
                    if ($rawWeight !== null && trim((string) $rawWeight) !== '') {
                        $parsed = str_replace(',', '.', trim((string) $rawWeight));
                        if (is_numeric($parsed)) {
                            $weight = round(min(100.0, max(0.0, (float) $parsed)), 2);
                        }
                    }
                }

                $itemId = is_numeric($row['id'] ?? null) ? (int) $row['id'] : null;

                $normalized[] = [
                    'id' => $itemId,
                    'final_thesis_stage_id' => $stageId,
                    'stage_type' => $stageType,
                    'weight' => $weight,
                ];
            }

            // Identify items to keep vs delete
            $keptItemIds = [];
            $plan = [];

            foreach ($normalized as $index => $entry) {
                /** @var FinalThesisStageRuleItem|null $matched */
                $matched = ($entry['id'] !== null && $existingById->has($entry['id']))
                    ? $existingById->get($entry['id'])
                    : ($existingByStageId->has($entry['final_thesis_stage_id'])
                        ? $existingByStageId->get($entry['final_thesis_stage_id'])
                        : null);

                if ($matched instanceof FinalThesisStageRuleItem) {
                    $keptItemIds[] = (int) $matched->getKey();
                }

                $plan[] = [
                    'matched' => $matched,
                    'sort_order' => $index + 1,
                    'final_thesis_stage_id' => $entry['final_thesis_stage_id'],
                    'stage_type' => $entry['stage_type'],
                    'weight' => $entry['weight'],
                ];
            }

            // Delete removed items first to prevent unique-key conflicts
            $rule->items()
                ->when($keptItemIds !== [], static fn ($q) => $q->whereNotIn('id', $keptItemIds))
                ->delete();

            $totalWeight = 0.0;

            foreach ($plan as $step) {
                $isWithExam = $step['stage_type'] === FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM;
                $weight = $isWithExam ? $step['weight'] : null;

                if ($isWithExam && $weight !== null) {
                    $totalWeight += $weight;
                }

                /** @var FinalThesisStageRuleItem|null $matched */
                $matched = $step['matched'];

                if ($matched instanceof FinalThesisStageRuleItem) {
                    $matched->update([
                        'final_thesis_stage_id' => $step['final_thesis_stage_id'],
                        'sort_order' => $step['sort_order'],
                        'stage_type' => $step['stage_type'],
                        'weight' => $weight,
                        'composition_configured' => $isWithExam ? (bool) $matched->composition_configured : false,
                    ]);
                } else {
                    FinalThesisStageRuleItem::query()->create([
                        'final_thesis_stage_rule_id' => (int) $rule->getKey(),
                        'final_thesis_stage_id' => $step['final_thesis_stage_id'],
                        'sort_order' => $step['sort_order'],
                        'stage_type' => $step['stage_type'],
                        'weight' => $weight,
                        'composition_configured' => false,
                    ]);
                }
            }

            $rule->update([
                'stage_count' => count($plan),
                'total_weight' => round($totalWeight, 2),
            ]);

            return $rule->fresh(['effectivePeriod', 'items.stage', 'items.requirements']) ?? $rule;
        });
    }

    /**
     * Transactionally replace requirements on a FinalThesisStageRuleItem:
     * - enforces required_quantity >= 1 for Tanpa Upload & Bimbingan
     * - enforces required_quantity = null for Upload File & Link.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     *
     * @throws ValidationException
     */
    public function saveStageRuleRequirements(FinalThesisStageRuleItem $item, array $rows): int
    {
        $validTypes = [
            FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
            FinalThesisStageRuleRequirement::TYPE_SUPERVISION,
            FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE,
            FinalThesisStageRuleRequirement::TYPE_LINK,
        ];

        $cleaned = [];
        $errors = [];

        foreach (array_values($rows) as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $type = (string) ($row['requirement_type'] ?? FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD);
            if (! in_array($type, $validTypes, true)) {
                $type = FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD;
            }

            $needsQty = self::requirementTypeNeedsQuantity($type);
            $quantity = null;

            if ($needsQty) {
                $rawQty = $row['required_quantity'] ?? null;
                if (! is_numeric($rawQty) || (int) $rawQty < 1) {
                    $errors["requirements.{$idx}.required_quantity"] = __('academic.final_theses.stage_rules.requirements_modal.validation.quantity_required');
                    continue;
                }
                $quantity = (int) $rawQty;
            }

            $cleaned[] = [
                'name' => $name,
                'description' => filled($row['description'] ?? null) ? trim((string) $row['description']) : null,
                'requirement_type' => $type,
                'required_quantity' => $quantity,
                'is_active' => (bool) ($row['is_active'] ?? true),
                'sort_order' => count($cleaned) + 1,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(static function () use ($item, $cleaned): int {
            $item->requirements()->delete();

            foreach ($cleaned as $entry) {
                FinalThesisStageRuleRequirement::query()->create([
                    'final_thesis_stage_rule_item_id' => (int) $item->getKey(),
                    ...$entry,
                ]);
            }

            return count($cleaned);
        });
    }

    /**
     * Delete a single requirement row transactionally and re-sequence remaining sort_order 1..N.
     */
    public function deleteStageRuleRequirement(FinalThesisStageRuleRequirement $requirement): void
    {
        DB::transaction(static function () use ($requirement): void {
            $itemId = (int) $requirement->final_thesis_stage_rule_item_id;
            $requirement->delete();

            $remaining = FinalThesisStageRuleRequirement::query()
                ->where('final_thesis_stage_rule_item_id', $itemId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($remaining->values() as $index => $row) {
                $expectedOrder = $index + 1;
                if ((int) $row->sort_order !== $expectedOrder) {
                    $row->update(['sort_order' => $expectedOrder]);
                }
            }
        });
    }

    /**
     * Compute compact sub-navigation badges for Detail Tahap, Syarat Tahapan,
     * and Komposisi Nilai Tugas Akhir without N+1 queries.
     *
     * @return array{
     *     stage_count: int,
     *     requirements_filled: int,
     *     requirements_total: int,
     *     requirements_badge: ?string,
     *     requirements_badge_color: string,
     *     unconfigured_compositions: int,
     *     compositions_badge: ?string,
     *     compositions_badge_color: string
     * }
     */
    public function buildRuleSubnavBadges(FinalThesisStageRule $rule): array
    {
        $items = $rule->items()
            ->withCount('requirements')
            ->get();

        $totalStages = $items->count();
        $filledRequirements = $items->filter(
            static fn (FinalThesisStageRuleItem $item): bool => (int) ($item->requirements_count ?? 0) > 0,
        )->count();

        $unconfiguredCompositions = $items->filter(
            static fn (FinalThesisStageRuleItem $item): bool => ! (bool) $item->composition_configured,
        )->count();

        return [
            'stage_count' => $totalStages,
            'requirements_filled' => $filledRequirements,
            'requirements_total' => $totalStages,
            'requirements_badge' => $totalStages > 0
                ? sprintf('%d/%d', $filledRequirements, $totalStages)
                : null,
            'requirements_badge_color' => $totalStages > 0 && $filledRequirements === $totalStages
                ? 'success'
                : 'warning',
            'unconfigured_compositions' => $unconfiguredCompositions,
            'compositions_badge' => $unconfiguredCompositions > 0
                ? (string) $unconfiguredCompositions
                : null,
            'compositions_badge_color' => 'warning',
        ];
    }

    /**
     * Transactionally persist evaluator flags, weights, portions, and component definitions
     * onto a FinalThesisStageRuleItem and refresh its composition_configured status.
     *
     * @param  array{
     *     use_supervisor_role?: mixed,
     *     supervisor_role_weight?: mixed,
     *     supervisor_portions?: mixed,
     *     supervisor_components?: mixed,
     *     use_examiner_role?: mixed,
     *     examiner_role_weight?: mixed,
     *     examiner_portions?: mixed,
     *     examiner_components?: mixed
     * }  $payload
     *
     * @throws ValidationException
     */
    public function saveRuleStageComposition(FinalThesisStageRuleItem $item, array $payload): FinalThesisStageRuleItem
    {
        $useSupervisor = (bool) ($payload['use_supervisor_role'] ?? false);
        $useExaminer = (bool) ($payload['use_examiner_role'] ?? false);

        $errors = [];
        $elementNameMap = $this->getGradeElementNameMap();

        $supervisorWeight = null;
        $supervisorPortions = null;
        $supervisorComponents = [];

        if ($useSupervisor) {
            $rawSupWeight = $payload['supervisor_role_weight'] ?? null;
            if ($rawSupWeight !== null && trim((string) $rawSupWeight) !== '') {
                $normalized = str_replace(',', '.', trim((string) $rawSupWeight));
                if (! is_numeric($normalized)) {
                    $errors['supervisorRoleWeight'] = __('academic.final_theses.stage_rules.compositions_page.validation.role_weight_numeric');
                } else {
                    $parsed = round((float) $normalized, 2);
                    if ($parsed < 0.0 || $parsed > 100.0) {
                        $errors['supervisorRoleWeight'] = __('academic.final_theses.stage_rules.compositions_page.validation.role_weight_range');
                    } else {
                        $supervisorWeight = $parsed;
                    }
                }
            }

            if (array_key_exists('supervisor_portions', $payload)) {
                $supervisorPortions = is_array($payload['supervisor_portions']) && $payload['supervisor_portions'] !== []
                    ? array_values($payload['supervisor_portions'])
                    : null;
            } else {
                $supervisorPortions = is_array($item->supervisor_portions) && $item->supervisor_portions !== []
                    ? $item->supervisor_portions
                    : null;
            }

            try {
                $supervisorComponents = $this->validateAndNormalizeRuleComponents(
                    $payload['supervisor_components'] ?? [],
                    'supervisor_components',
                    $elementNameMap,
                );
            } catch (ValidationException $e) {
                $errors = array_merge($errors, $e->errors());
            }
        }

        $examinerWeight = null;
        $examinerPortions = null;
        $examinerComponents = [];

        if ($useExaminer) {
            $rawExmWeight = $payload['examiner_role_weight'] ?? null;
            if ($rawExmWeight !== null && trim((string) $rawExmWeight) !== '') {
                $normalized = str_replace(',', '.', trim((string) $rawExmWeight));
                if (! is_numeric($normalized)) {
                    $errors['examinerRoleWeight'] = __('academic.final_theses.stage_rules.compositions_page.validation.role_weight_numeric');
                } else {
                    $parsed = round((float) $normalized, 2);
                    if ($parsed < 0.0 || $parsed > 100.0) {
                        $errors['examinerRoleWeight'] = __('academic.final_theses.stage_rules.compositions_page.validation.role_weight_range');
                    } else {
                        $examinerWeight = $parsed;
                    }
                }
            }

            if (array_key_exists('examiner_portions', $payload)) {
                $examinerPortions = is_array($payload['examiner_portions']) && $payload['examiner_portions'] !== []
                    ? array_values($payload['examiner_portions'])
                    : null;
            } else {
                $examinerPortions = is_array($item->examiner_portions) && $item->examiner_portions !== []
                    ? $item->examiner_portions
                    : null;
            }

            try {
                $examinerComponents = $this->validateAndNormalizeRuleComponents(
                    $payload['examiner_components'] ?? [],
                    'examiner_components',
                    $elementNameMap,
                );
            } catch (ValidationException $e) {
                $errors = array_merge($errors, $e->errors());
            }
        }

        $totalRoleWeight = round((float) ($supervisorWeight ?? 0.0) + (float) ($examinerWeight ?? 0.0), 2);
        if ($totalRoleWeight > 100.001) {
            $errors['totalRoleWeight'] = __('academic.final_theses.stage_rules.compositions_page.validation.total_role_weight_max');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $supervisorValid = ! $useSupervisor || ($supervisorWeight !== null && $supervisorWeight >= 0.0 && $supervisorWeight <= 100.0);
        $examinerValid = ! $useExaminer || ($examinerWeight !== null && $examinerWeight >= 0.0 && $examinerWeight <= 100.0);
        $compositionConfigured = ($useSupervisor || $useExaminer)
            && $supervisorValid
            && $examinerValid
            && abs($totalRoleWeight - 100.00) < 0.01;

        return DB::transaction(static function () use (
            $item,
            $useSupervisor,
            $supervisorWeight,
            $supervisorPortions,
            $supervisorComponents,
            $useExaminer,
            $examinerWeight,
            $examinerPortions,
            $examinerComponents,
            $compositionConfigured,
        ): FinalThesisStageRuleItem {
            $item->update([
                'use_supervisor_role' => $useSupervisor,
                'supervisor_role_weight' => $useSupervisor ? $supervisorWeight : null,
                'supervisor_portions' => $useSupervisor ? $supervisorPortions : null,
                'supervisor_components' => $useSupervisor ? $supervisorComponents : [],
                'use_examiner_role' => $useExaminer,
                'examiner_role_weight' => $useExaminer ? $examinerWeight : null,
                'examiner_portions' => $useExaminer ? $examinerPortions : null,
                'examiner_components' => $useExaminer ? $examinerComponents : [],
                'composition_configured' => $compositionConfigured,
            ]);

            return $item->fresh(['stage']) ?? $item;
        });
    }

    /**
     * Validate and normalize role assessment components (element_id, name, weight)
     * enforcing positive weights, unique element selection, and total component weight <= 100%.
     *
     * @param  array<int, string>  $elementNameMap
     * @return list<array{element_id: int, name: string, weight: float}>
     *
     * @throws ValidationException
     */
    public function validateAndNormalizeRuleComponents(mixed $raw, string $errorKey, array $elementNameMap): array
    {
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $normalized = [];
        $seenIds = [];
        $weightSum = 0.0;

        foreach (array_values($raw) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $elementId = is_numeric($entry['element_id'] ?? null) ? (int) $entry['element_id'] : 0;
            $rawName = trim((string) ($entry['name'] ?? ''));
            $rawWeight = $entry['weight'] ?? null;

            if ($elementId <= 0 && $rawName === '' && ($rawWeight === null || trim((string) $rawWeight) === '')) {
                continue;
            }

            if ($elementId <= 0) {
                throw ValidationException::withMessages([
                    $errorKey => __('academic.final_theses.stage_rules.compositions_page.validation.component_required'),
                ]);
            }

            if (isset($seenIds[$elementId])) {
                throw ValidationException::withMessages([
                    $errorKey => __('academic.final_theses.stage_rules.compositions_page.validation.component_duplicate'),
                ]);
            }

            $parsedWeightStr = str_replace(',', '.', trim((string) ($rawWeight ?? '')));
            if ($parsedWeightStr === '' || ! is_numeric($parsedWeightStr)) {
                throw ValidationException::withMessages([
                    $errorKey => __('academic.final_theses.stage_rules.compositions_page.validation.component_weight_range'),
                ]);
            }

            $weight = round((float) $parsedWeightStr, 2);
            if ($weight <= 0.0 || $weight > 100.0) {
                throw ValidationException::withMessages([
                    $errorKey => __('academic.final_theses.stage_rules.compositions_page.validation.component_weight_range'),
                ]);
            }

            $resolvedName = $elementNameMap[$elementId] ?? ($rawName !== '' ? $rawName : '-');

            $seenIds[$elementId] = true;
            $weightSum = round($weightSum + $weight, 2);

            $normalized[] = [
                'element_id' => $elementId,
                'name' => $resolvedName,
                'weight' => $weight,
            ];
        }

        if ($weightSum > 100.001) {
            throw ValidationException::withMessages([
                $errorKey => __('academic.final_theses.stage_rules.compositions_page.validation.component_total_max'),
            ]);
        }

        return $normalized;
    }

    /**
     * Build logic-free ViewModel payload for Komposisi & Bobot Penilai on
     * Komposisi Nilai Tugas Akhir (ViewFinalThesisStageRuleCompositions).
     *
     * @return array<string, mixed>
     */
    public function buildRuleStageCompositionViewData(FinalThesisStageRuleItem $item): array
    {
        $unfilledLabel = __('academic.final_theses.stage_rules.compositions_page.unfilled');

        $useSupervisor = (bool) $item->use_supervisor_role;
        $supervisorWeight = ($useSupervisor && $item->supervisor_role_weight !== null)
            ? round((float) $item->supervisor_role_weight, 2)
            : null;
        $supervisorPortions = $this->formatRuleRolePortions(
            is_array($item->supervisor_portions) ? $item->supervisor_portions : [],
            $supervisorWeight,
            'academic.final_theses.stage_rules.compositions_page.supervisor_nth',
        );

        $useExaminer = (bool) $item->use_examiner_role;
        $examinerWeight = ($useExaminer && $item->examiner_role_weight !== null)
            ? round((float) $item->examiner_role_weight, 2)
            : null;
        $examinerPortions = $this->formatRuleRolePortions(
            is_array($item->examiner_portions) ? $item->examiner_portions : [],
            $examinerWeight,
            'academic.final_theses.stage_rules.compositions_page.examiner_nth',
        );

        $hasAnyWeight = $supervisorWeight !== null || $examinerWeight !== null;
        $totalWeight = round(($supervisorWeight ?? 0.0) + ($examinerWeight ?? 0.0), 2);

        $supervisorComponents = $this->normalizeRuleCompositionComponents(
            is_array($item->supervisor_components) ? $item->supervisor_components : [],
        );
        $supervisorComponentsSum = round(array_sum(array_column($supervisorComponents, 'weight')), 2);

        $examinerComponents = $this->normalizeRuleCompositionComponents(
            is_array($item->examiner_components) ? $item->examiner_components : [],
        );
        $examinerComponentsSum = round(array_sum(array_column($examinerComponents, 'weight')), 2);

        return [
            'item_id' => (int) $item->getKey(),
            'stage_name' => (string) ($item->stage?->name ?? '-'),
            'stage_weight_formatted' => $this->formatCompactPercent((float) ($item->weight ?? 0.0)),
            'composition_configured' => (bool) $item->composition_configured,
            'use_supervisor_role' => $useSupervisor,
            'supervisor_role_weight' => $supervisorWeight,
            'supervisor_weight_is_filled' => $supervisorWeight !== null,
            'supervisor_weight_label' => $supervisorWeight !== null
                ? $this->formatDecimalPercent($supervisorWeight)
                : $unfilledLabel,
            'supervisor_portions' => $supervisorPortions,
            'supervisor_contribution_label' => $supervisorWeight !== null
                ? $this->formatDecimalPercent($supervisorWeight)
                : '-',
            'use_examiner_role' => $useExaminer,
            'examiner_role_weight' => $examinerWeight,
            'examiner_weight_is_filled' => $examinerWeight !== null,
            'examiner_weight_label' => $examinerWeight !== null
                ? $this->formatDecimalPercent($examinerWeight)
                : $unfilledLabel,
            'examiner_portions' => $examinerPortions,
            'examiner_contribution_label' => $examinerWeight !== null
                ? $this->formatDecimalPercent($examinerWeight)
                : '-',
            'total_weight' => $totalWeight,
            'total_weight_is_filled' => $hasAnyWeight,
            'total_weight_is_valid' => $hasAnyWeight && abs($totalWeight - 100.0) <= 0.01,
            'total_weight_exceeds' => $totalWeight > 100.001,
            'total_weight_label' => $hasAnyWeight
                ? $this->formatDecimalPercent($totalWeight)
                : $unfilledLabel,
            'total_contribution_formatted' => $this->formatDecimalPercent($totalWeight),
            'supervisor_components' => $supervisorComponents,
            'supervisor_components_sum' => $supervisorComponentsSum,
            'supervisor_components_sum_formatted' => $supervisorComponents !== []
                ? $this->formatDecimalPercent($supervisorComponentsSum)
                : $unfilledLabel,
            'supervisor_components_valid' => $supervisorComponents !== [] && $supervisorComponentsSum <= 100.001,
            'examiner_components' => $examinerComponents,
            'examiner_components_sum' => $examinerComponentsSum,
            'examiner_components_sum_formatted' => $examinerComponents !== []
                ? $this->formatDecimalPercent($examinerComponentsSum)
                : $unfilledLabel,
            'examiner_components_valid' => $examinerComponents !== [] && $examinerComponentsSum <= 100.001,
        ];
    }

    /**
     * Format stored lecturer portions for a stage rule role into ViewModel rows.
     *
     * @param  array<int|string, mixed>  $rawPortions
     * @return list<array{label: string, portion_formatted: string, contribution_formatted: string}>
     */
    public function formatRuleRolePortions(array $rawPortions, ?float $roleWeight, string $labelTranslationKey): array
    {
        $rows = [];

        foreach (array_values($rawPortions) as $index => $entry) {
            if (is_array($entry)) {
                $portionValue = is_numeric($entry['portion'] ?? null)
                    ? round((float) $entry['portion'], 2)
                    : (is_numeric($entry['weight'] ?? null) ? round((float) $entry['weight'], 2) : null);
                $label = filled($entry['label'] ?? null)
                    ? trim((string) $entry['label'])
                    : __($labelTranslationKey, ['no' => $index + 1]);
            } elseif (is_numeric($entry)) {
                $portionValue = round((float) $entry, 2);
                $label = __($labelTranslationKey, ['no' => $index + 1]);
            } else {
                continue;
            }

            if ($portionValue === null) {
                continue;
            }

            $contribution = $roleWeight !== null
                ? round(($roleWeight * $portionValue) / 100.0, 2)
                : 0.0;

            $rows[] = [
                'label' => $label,
                'portion_formatted' => $this->formatDecimalPercent($portionValue),
                'contribution_formatted' => $roleWeight !== null
                    ? $this->formatDecimalPercent($contribution)
                    : '-',
            ];
        }

        return $rows;
    }

    /**
     * Normalize stored role component arrays for Komposisi Nilai view models.
     *
     * @param  array<int|string, mixed>  $rawComponents
     * @return list<array{no: int, element_id: ?int, name: string, weight: float, weight_formatted: string}>
     */
    public function normalizeRuleCompositionComponents(array $rawComponents): array
    {
        $rows = [];
        $elementNameMap = $this->getGradeElementNameMap();

        foreach (array_values($rawComponents) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $elementId = is_numeric($entry['element_id'] ?? null) ? (int) $entry['element_id'] : null;
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '' && $elementId !== null && isset($elementNameMap[$elementId])) {
                $name = $elementNameMap[$elementId];
            }

            if ($name === '') {
                continue;
            }

            $weight = is_numeric($entry['weight'] ?? null) ? round((float) $entry['weight'], 2) : 0.0;

            $rows[] = [
                'no' => count($rows) + 1,
                'element_id' => $elementId,
                'name' => $name,
                'weight' => $weight,
                'weight_formatted' => $this->formatDecimalPercent($weight),
            ];
        }

        return $rows;
    }

    /**
     * Format a percentage value with two Indonesian decimal places (e.g. "0,00%", "50,00%").
     */
    public function formatDecimalPercent(float $value): string
    {
        return number_format(round($value, 2), 2, ',', '.').'%';
    }

    /**
     * Build logic-free ViewModel payload for ViewFinalThesisStageRule (Detail Tahap).
     *
     * @return array<string, mixed>
     */
    public function buildRuleDetailViewData(FinalThesisStageRule $rule): array
    {
        $rule->loadMissing([
            'effectivePeriod',
            'items.stage',
        ]);

        $items = $rule->items()
            ->with(['stage'])
            ->withCount('requirements')
            ->get();

        $stageRows = [];
        $totalWeight = 0.0;

        foreach ($items->values() as $idx => $item) {
            /** @var FinalThesisStageRuleItem $item */
            $isWithExam = $item->stage_type === FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM;
            $weight = $isWithExam && $item->weight !== null ? round((float) $item->weight, 2) : null;

            if ($weight !== null) {
                $totalWeight += $weight;
            }

            if (! $isWithExam) {
                $compositionLabel = __('academic.final_theses.stage_rules.composition_statuses.not_needed');
                $compositionColor = 'gray';
            } elseif ($item->composition_configured) {
                $compositionLabel = __('academic.final_theses.stage_rules.composition_statuses.complete');
                $compositionColor = 'success';
            } else {
                $compositionLabel = __('academic.final_theses.stage_rules.composition_statuses.unfilled');
                $compositionColor = 'warning';
            }

            $reqCount = (int) ($item->requirements_count ?? 0);

            $stageRows[] = [
                'id' => (int) $item->getKey(),
                'no' => $idx + 1,
                'stage_name' => (string) ($item->stage?->name ?? '-'),
                'stage_type' => (string) $item->stage_type,
                'stage_type_label' => self::stageTypeLabel((string) $item->stage_type),
                'is_with_exam' => $isWithExam,
                'weight' => $weight,
                'weight_formatted' => $isWithExam
                    ? ($weight !== null ? $this->formatCompactPercent($weight) : '-')
                    : '-',
                'requirements_count' => $reqCount,
                'requirements_button_label' => $reqCount > 0
                    ? __('academic.final_theses.stage_rules.stages.requirements_count_text', ['count' => $reqCount])
                    : __('academic.final_theses.stage_rules.stages.add_requirements_btn'),
                'composition_status_label' => $compositionLabel,
                'composition_status_color' => $compositionColor,
            ];
        }

        $totalWeight = round($totalWeight, 2);
        $isWeightComplete = abs($totalWeight - 100.0) <= 0.01;

        return [
            'unit_label' => (string) $rule->unit_label,
            'effective_period_label' => (string) ($rule->effectivePeriod?->name ?? '-'),
            'thesis_type_label' => ThesisProposalService::thesisTypeLabel((string) $rule->thesis_type),
            'total_weight' => $totalWeight,
            'total_weight_formatted' => $this->formatCompactPercent($totalWeight),
            'is_weight_complete' => $isWeightComplete,
            'stages' => $stageRows,
        ];
    }

    /**
     * Format percentage compactly (e.g. "0%", "100%", "50,5%").
     */
    public function formatCompactPercent(float $value): string
    {
        $rounded = round($value, 2);

        if ((float) (int) $rounded === $rounded) {
            return sprintf('%d%%', (int) $rounded);
        }

        return rtrim(rtrim(number_format($rounded, 2, ',', '.'), '0'), ',').'%';
    }

    /**
     * Safely unwrap a PHP BackedEnum or UnitEnum to a string without direct enum casting.
     */
    public function unwrapEnumValue(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Fallback letter grade mapping when a class has no configured Skala Nilai.
     */
    public function fallbackGradeLetter(float $score): string
    {
        return match (true) {
            $score >= 85.0 => 'A',
            $score >= 70.0 => 'B',
            $score >= 55.0 => 'C',
            $score >= 40.0 => 'D',
            default => 'E',
        };
    }

    /**
     * Fallback grade point mapping when a class has no configured Skala Nilai.
     */
    public function fallbackGradePoint(float $score): float
    {
        return match (true) {
            $score >= 85.0 => 4.00,
            $score >= 70.0 => 3.00,
            $score >= 55.0 => 2.00,
            $score >= 40.0 => 1.00,
            default => 0.00,
        };
    }
}
