<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisConsultationMessage;
use App\Models\Academic\FinalThesisMember;
use App\Models\Academic\FinalThesisSupervision;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Data Tugas Akhir:
 * option helpers, stage resolution, grade formatting, hierarchical unit scoping,
 * entry-period filtering, and transactional advisor/examiner assignment syncing.
 */
class FinalThesisService
{
    public const INITIAL_STAGE_NAME = 'Pengerjaan Skripsi';

    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly SemesterStatusService $semesterStatusService,
        public readonly ThesisProposalService $thesisProposalService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Canonical 4-step final thesis stage definitions used by Progres Tahap and Reset Tahap.
     *
     * @return list<array{order: int, name: string, has_exam: bool, weight_pct: float}>
     */
    public static function defaultStageDefinitions(): array
    {
        return [
            ['order' => 1, 'name' => 'Pengerjaan Skripsi', 'has_exam' => false, 'weight_pct' => 0.00],
            ['order' => 2, 'name' => 'Sidang Skripsi', 'has_exam' => true, 'weight_pct' => 0.00],
            ['order' => 3, 'name' => 'Revisi Skripsi', 'has_exam' => false, 'weight_pct' => 0.00],
            ['order' => 4, 'name' => 'Lulus Skripsi', 'has_exam' => false, 'weight_pct' => 0.00],
        ];
    }

    /**
     * Consultation message sender role options.
     *
     * @return array<string, string>
     */
    public static function senderRoleOptions(): array
    {
        return [
            FinalThesisConsultationMessage::ROLE_STUDENT => __('academic.final_theses.supervisions.sender_roles.student'),
            FinalThesisConsultationMessage::ROLE_LECTURER => __('academic.final_theses.supervisions.sender_roles.lecturer'),
            FinalThesisConsultationMessage::ROLE_ADMIN => __('academic.final_theses.supervisions.sender_roles.admin'),
        ];
    }

    /**
     * Resolve localized display label for a consultation sender role.
     */
    public static function senderRoleLabel(?string $role): string
    {
        $options = self::senderRoleOptions();

        if ($role === null || $role === '') {
            return '-';
        }

        return $options[$role] ?? ucfirst($role);
    }

    /**
     * Canonical final thesis types.
     *
     * @return array<string, string>
     */
    public static function thesisTypeOptions(): array
    {
        return [
            FinalThesis::TYPE_SKRIPSI => __('academic.final_theses.types.skripsi'),
            FinalThesis::TYPE_TUGAS_AKHIR => __('academic.final_theses.types.tugas_akhir'),
            FinalThesis::TYPE_TESIS => __('academic.final_theses.types.tesis'),
            FinalThesis::TYPE_DISERTASI => __('academic.final_theses.types.disertasi'),
        ];
    }

    /**
     * Resolve localized display label for a thesis type key.
     */
    public static function thesisTypeLabel(?string $type): string
    {
        $options = self::thesisTypeOptions();

        if ($type === null || $type === '') {
            return $options[FinalThesis::TYPE_SKRIPSI];
        }

        return $options[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /**
     * Canonical final thesis status options.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            FinalThesis::STATUS_ACTIVE => __('academic.final_theses.statuses.active'),
            FinalThesis::STATUS_COMPLETED => __('academic.final_theses.statuses.completed'),
            FinalThesis::STATUS_FAILED => __('academic.final_theses.statuses.failed'),
            FinalThesis::STATUS_CANCELLED => __('academic.final_theses.statuses.cancelled'),
        ];
    }

    /**
     * Resolve localized display label for a final thesis status.
     */
    public static function statusLabel(?string $status): string
    {
        $options = self::statusOptions();

        if ($status === null || $status === '') {
            return '-';
        }

        return $options[$status] ?? ucfirst($status);
    }

    /**
     * Resolve semantic Filament badge color for a final thesis status.
     */
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            FinalThesis::STATUS_ACTIVE => 'info',
            FinalThesis::STATUS_COMPLETED => 'success',
            FinalThesis::STATUS_FAILED => 'danger',
            FinalThesis::STATUS_CANCELLED => 'gray',
            default => 'gray',
        };
    }

    /**
     * Completeness filter options for Daftar Tugas Akhir.
     *
     * @return array<string, string>
     */
    public static function completenessOptions(): array
    {
        return [
            'complete' => __('academic.final_theses.completeness.complete'),
            'missing_supervisor' => __('academic.final_theses.completeness.missing_supervisor'),
            'missing_examiner' => __('academic.final_theses.completeness.missing_examiner'),
            'missing_both' => __('academic.final_theses.completeness.missing_both'),
            'missing_grade' => __('academic.final_theses.completeness.missing_grade'),
        ];
    }

    /**
     * Stage rule compliance filter options for Daftar Tugas Akhir.
     *
     * @return array<string, string>
     */
    public static function ruleFilterOptions(): array
    {
        return [
            'normal' => __('academic.final_theses.rule_filters.normal'),
            'changed' => __('academic.final_theses.rule_filters.changed'),
        ];
    }

    /**
     * Report scope switch options for Laporan Bimbingan TA (Proposal vs Tugas Akhir).
     *
     * @return array<string, string>
     */
    public static function supervisionReportTypeOptions(): array
    {
        return [
            'proposal' => __('academic.reports_final_level.final_thesis_supervisions.types.proposal'),
            'thesis' => __('academic.reports_final_level.final_thesis_supervisions.types.thesis'),
        ];
    }

    /**
     * Default thesis stages merged with existing final_theses and thesis_proposal_stages names.
     *
     * @return array<string, string>
     */
    public static function defaultStageOptions(): array
    {
        $options = [];

        foreach (app(FinalThesisSettingsService::class)->read()['published'] as $stage) {
            $options[$stage['name']] = $stage['name'];
        }

        if (Schema::hasTable('final_theses')) {
            $existing = FinalThesis::query()
                ->whereNotNull('current_stage_name')
                ->where('current_stage_name', '!=', '')
                ->distinct()
                ->orderBy('current_stage_name')
                ->pluck('current_stage_name');

            foreach ($existing as $name) {
                $trimmed = trim((string) $name);
                if ($trimmed !== '') {
                    $options[$trimmed] = $trimmed;
                }
            }
        }

        if (Schema::hasTable('thesis_proposal_stages')) {
            $proposalStages = ThesisProposalStage::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name');

            foreach ($proposalStages as $name) {
                $trimmed = trim((string) $name);
                if ($trimmed !== '') {
                    $options[$trimmed] = $trimmed;
                }
            }
        }

        return $options;
    }

    /**
     * Return the default first stage auto-assigned when creating a new FinalThesis.
     */
    public function resolveInitialStageName(): string
    {
        return app(FinalThesisSettingsService::class)->read()['published'][0]['name'];
    }

    /**
     * Format grade display (e.g. "E (10,00)", "T", or null when both grade_letter and final_score are empty).
     */
    public function formatGradeDisplay(FinalThesis $thesis): ?string
    {
        $letter = filled($thesis->grade_letter) ? trim((string) $thesis->grade_letter) : null;
        $score = $thesis->final_score;

        if ($letter === null && $score === null) {
            return null;
        }

        if ($score === null) {
            return $letter;
        }

        $formattedScore = number_format((float) $score, 2, ',', '.');

        if ($letter === null) {
            return $formattedScore;
        }

        return sprintf('%s (%s)', $letter, $formattedScore);
    }

    /**
     * Sanitize RichEditor HTML title into clean plain text for table cells and printable reports.
     */
    public function sanitizePlainTitle(?string $html): string
    {
        if (blank($html)) {
            return '-';
        }

        $plain = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/\s+/u', ' ', trim($plain));

        return filled($normalized) ? (string) $normalized : '-';
    }

    /**
     * Searchable student dropdown options displaying "{nim} - {full_name}".
     *
     * @return array<int, string>
     */
    public function getStudentOptions(?int $includeStudentId = null): array
    {
        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim')
            ->get(['id', 'nim', 'full_name']);

        $options = [];

        foreach ($students as $student) {
            $options[(int) $student->getKey()] = sprintf(
                '%s - %s',
                (string) $student->nim,
                (string) $student->full_name,
            );
        }

        if ($includeStudentId !== null && ! array_key_exists($includeStudentId, $options)) {
            $student = Student::query()->withoutUnitScope()->find($includeStudentId, ['id', 'nim', 'full_name']);
            if ($student instanceof Student) {
                $options[(int) $student->getKey()] = sprintf(
                    '%s - %s',
                    (string) $student->nim,
                    (string) $student->full_name,
                );
            }
        }

        return $options;
    }

    /**
     * Study program dropdown options keyed by ref_study_programs.id.
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get();

        $options = [];

        foreach ($programs as $program) {
            $options[(int) $program->getKey()] = $program->formatted_name;
        }

        return $options;
    }

    /**
     * Academic period dropdown options ordered latest first.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->semesterStatusService->getAcademicPeriodOptions();
    }

    /**
     * Resolve default active academic period ID (prefers 2026 Ganjil / 20261).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->semesterStatusService->resolveDefaultAcademicPeriodId();
    }

    /**
     * Distinct student cohort / entry year options ordered descending.
     *
     * @return array<string, string>
     */
    public function getEntryYearOptions(): array
    {
        return $this->semesterStatusService->getEntryYearOptions();
    }

    /**
     * Distinct student entry period options ordered descending (uses entry_period_code/name or cohort_year).
     *
     * @return array<string, string>
     */
    public function getEntryPeriodOptions(): array
    {
        $periodsByCode = AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'code')
            ->all();

        $students = Student::query()
            ->withoutUnitScope()
            ->with('entryPeriod')
            ->get(['id', 'entry_period_id', 'entry_period_code', 'cohort_year']);

        $entries = [];

        foreach ($students as $student) {
            $code = filled($student->entry_period_code)
                ? trim((string) $student->entry_period_code)
                : ($student->entryPeriod instanceof AcademicPeriod ? trim((string) $student->entryPeriod->code) : null);

            if ($code !== null && $code !== '') {
                $label = $student->entryPeriod?->name
                    ?? ($periodsByCode[$code] ?? $this->formatPeriodCodeFallback($code));
                $entries[$code] = (string) $label;

                continue;
            }

            if ($student->cohort_year !== null && (int) $student->cohort_year > 0) {
                $yearKey = (string) $student->cohort_year;
                $entries[$yearKey] = $yearKey;
            }
        }

        krsort($entries, SORT_NATURAL);

        return $entries;
    }

    /**
     * Resolve human-readable entry period label for a student row (e.g. "2026 Ganjil" or "2026").
     */
    public function formatStudentEntryPeriodLabel(?Student $student): string
    {
        if (! $student instanceof Student) {
            return '-';
        }

        if ($student->entryPeriod instanceof AcademicPeriod && filled($student->entryPeriod->name)) {
            return (string) $student->entryPeriod->name;
        }

        if (filled($student->entry_period_code)) {
            return $this->formatPeriodCodeFallback((string) $student->entry_period_code);
        }

        if ($student->cohort_year !== null && (int) $student->cohort_year > 0) {
            return (string) $student->cohort_year;
        }

        return '-';
    }

    /**
     * Hierarchical Unit Kerja filter options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->thesisProposalService->getUnitFilterOptions();
    }

    /**
     * Resolve the default root University unit key.
     */
    public function resolveDefaultUnitKey(): string
    {
        return $this->thesisProposalService->resolveDefaultUnitKey();
    }

    /**
     * Resolve human-readable unit label for a hierarchical unit key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        return $this->thesisProposalService->resolveUnitLabel($unitKey);
    }

    /**
     * Resolve all leaf study program IDs under a selected hierarchical unit key.
     *
     * @return list<int>
     */
    public function resolveLeafStudyProgramIds(?string $unitKey): array
    {
        return $this->thesisProposalService->resolveLeafStudyProgramIds($unitKey);
    }

    /**
     * Apply completeness filter condition to a FinalThesis query builder.
     *
     * @param  Builder<FinalThesis>  $query
     * @return Builder<FinalThesis>
     */
    public function applyCompletenessFilter(Builder $query, ?string $completeness): Builder
    {
        return match ($completeness) {
            'complete' => $query->has('advisors')->has('examiners'),
            'missing_supervisor' => $query->doesntHave('advisors'),
            'missing_examiner' => $query->doesntHave('examiners'),
            'missing_both' => $query->doesntHave('advisors')->doesntHave('examiners'),
            'missing_grade' => $query->whereNull('final_score')->whereNull('grade_letter'),
            default => $query,
        };
    }

    /**
     * Filter a Student query builder by one or more entry period codes or 4-digit cohort years.
     *
     * @param  Builder<Student>  $studentQuery
     * @param  list<string>  $entryPeriods
     */
    public function applyEntryPeriodFilter(Builder $studentQuery, array $entryPeriods): void
    {
        $normalized = array_values(array_filter(
            array_map(static fn (mixed $v): string => trim((string) $v), $entryPeriods),
            static fn (string $v): bool => $v !== '',
        ));

        if ($normalized === []) {
            return;
        }

        $studentQuery->where(static function (Builder $inner) use ($normalized): void {
            foreach ($normalized as $value) {
                if (preg_match('/^\d{4}$/', $value) === 1) {
                    $yearInt = (int) $value;
                    $inner->orWhere(static function (Builder $yr) use ($value, $yearInt): void {
                        $yr->where('cohort_year', $yearInt)
                            ->orWhere('entry_period_code', 'like', $value.'%');
                    });
                } else {
                    $inner->orWhere('entry_period_code', $value);
                }
            }
        });
    }

    /**
     * Replace advisors and examiners for a FinalThesis transactionally.
     *
     * @param  list<int>  $supervisorIds
     * @param  list<int>  $examinerIds
     */
    public function syncMembers(FinalThesis $thesis, array $supervisorIds, array $examinerIds): void
    {
        DB::transaction(function () use ($thesis, $supervisorIds, $examinerIds): void {
            FinalThesisMember::query()
                ->where('final_thesis_id', $thesis->getKey())
                ->delete();

            $supOrder = 1;
            foreach (array_values(array_unique(array_filter($supervisorIds, static fn (int $id): bool => $id > 0))) as $employeeId) {
                FinalThesisMember::query()->create([
                    'final_thesis_id' => $thesis->getKey(),
                    'employee_id' => $employeeId,
                    'role' => FinalThesisMember::ROLE_SUPERVISOR,
                    'sort_order' => $supOrder++,
                ]);
            }

            $examOrder = 1;
            foreach (array_values(array_unique(array_filter($examinerIds, static fn (int $id): bool => $id > 0))) as $employeeId) {
                FinalThesisMember::query()->create([
                    'final_thesis_id' => $thesis->getKey(),
                    'employee_id' => $employeeId,
                    'role' => FinalThesisMember::ROLE_EXAMINER,
                    'sort_order' => $examOrder++,
                ]);
            }
        });
    }

    /**
     * Resolve active stage definitions for a thesis (falls back to defaultStageDefinitions).
     *
     * @return list<array{order: int, name: string, has_exam: bool, weight_pct: float}>
     */
    public function resolveActiveStageDefinitions(FinalThesis $thesis): array
    {
        $raw = $thesis->stage_snapshots;

        if (! is_array($raw) || $raw === []) {
            return self::defaultStageDefinitions();
        }

        $normalized = [];

        foreach (array_values($raw) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $normalized[] = [
                'order' => is_numeric($item['order'] ?? null) ? (int) $item['order'] : ($index + 1),
                'name' => $name,
                'has_exam' => (bool) ($item['has_exam'] ?? false),
                'elements' => $item['elements'] ?? [],
                'requirements' => $item['requirements'] ?? [],
                'weight_pct' => is_numeric($item['weight_pct'] ?? null) ? (float) $item['weight_pct'] : 0.00,
            ];
        }

        if ($normalized === []) {
            return self::defaultStageDefinitions();
        }

        usort($normalized, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return array_values($normalized);
    }

    /**
     * Build ordered Progres Tahap stepper view data for Detail and Edit pages.
     *
     * @return list<array{
     *     order: int,
     *     name: string,
     *     has_exam: bool,
     *     stage_type_label: string,
     *     weight_pct: float,
     *     status: string,
     *     status_label: string,
     *     is_completed: bool,
     *     is_current: bool,
     *     is_pending: bool
     * }>
     */
    public function buildStageProgressStepper(FinalThesis $thesis, ?string $selectedStageName = null): array
    {
        $stages = $this->resolveActiveStageDefinitions($thesis);
        $targetStage = filled($selectedStageName)
            ? trim((string) $selectedStageName)
            : trim((string) ($thesis->current_stage_name ?? ''));

        $currentIndex = -1;
        foreach ($stages as $index => $stage) {
            if (strcasecmp($stage['name'], $targetStage) === 0) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex === -1 && $stages !== []) {
            $currentIndex = 0;
        }

        $steps = [];

        foreach ($stages as $index => $stage) {
            $status = match (true) {
                $index < $currentIndex => 'completed',
                $index === $currentIndex => 'current',
                default => 'pending',
            };

            $statusLabel = match ($status) {
                'completed' => __('academic.final_theses.stage_progress.status_completed'),
                'current' => __('academic.final_theses.stage_progress.status_current'),
                default => __('academic.final_theses.stage_progress.status_pending'),
            };

            $stageTypeLabel = $stage['has_exam']
                ? __('academic.final_theses.stage_progress.type_exam')
                : __('academic.final_theses.stage_progress.type_no_exam');

            $steps[] = [
                'order' => $stage['order'],
                'name' => $stage['name'],
                'has_exam' => $stage['has_exam'],
                'stage_type_label' => $stageTypeLabel,
                'weight_pct' => $stage['weight_pct'],
                'status' => $status,
                'status_label' => $statusLabel,
                'is_completed' => $status === 'completed',
                'is_current' => $status === 'current',
                'is_pending' => $status === 'pending',
            ];
        }

        return $steps;
    }

    /**
     * Validate and move a FinalThesis to a target stage in its active stage definitions.
     *
     * @throws ValidationException
     */
    public function moveToStage(FinalThesis $thesis, string $targetStageName): FinalThesis
    {
        $trimmed = trim($targetStageName);
        $stages = $this->resolveActiveStageDefinitions($thesis);
        $matchedName = null;

        foreach ($stages as $stage) {
            if (strcasecmp($stage['name'], $trimmed) === 0) {
                $matchedName = $stage['name'];
                break;
            }
        }

        if ($matchedName === null) {
            throw ValidationException::withMessages([
                'current_stage_name' => __('academic.final_theses.stage_progress.invalid_stage'),
            ]);
        }

        return DB::transaction(static function () use ($thesis, $matchedName): FinalThesis {
            $thesis->current_stage_name = $matchedName;
            $thesis->save();

            return $thesis->fresh([
                'student.studyProgram',
                'startAcademicPeriod',
                'endAcademicPeriod',
                'advisors.lecturer',
                'examiners.lecturer',
            ]) ?? $thesis;
        });
    }

    /**
     * Build Konfirmasi Reset Tahap simulation payload comparing current thesis stage snapshot
     * (Sebelum Reset) against active canonical stage rules (Sesudah Reset).
     *
     * @return array<string, mixed>
     */
    public function buildResetStageSimulation(FinalThesis $thesis): array
    {
        $before = $this->resolveActiveStageDefinitions($thesis);
        $after = app(FinalThesisSettingsService::class)->read()['published'];

        $beforeCurrent = filled($thesis->current_stage_name)
            ? trim((string) $thesis->current_stage_name)
            : ($before[0]['name'] ?? self::INITIAL_STAGE_NAME);

        $afterNames = array_map(static fn (array $item): string => $item['name'], $after);
        $stageExistsInAfter = in_array($beforeCurrent, $afterNames, true);
        $afterCurrent = $stageExistsInAfter
            ? $beforeCurrent
            : ($after[0]['name'] ?? self::INITIAL_STAGE_NAME);

        $hasStageDiff = $this->stageDefinitionsDiffer($before, $after);
        $hasChanges = $hasStageDiff || (bool) $thesis->is_rule_changed || ! $stageExistsInAfter;

        $beforeRows = array_map(static fn (array $item): array => [
            'order' => $item['order'],
            'name' => $item['name'],
            'stage_type_label' => $item['has_exam']
                ? __('academic.final_theses.stage_progress.type_exam')
                : __('academic.final_theses.stage_progress.type_no_exam'),
            'element_summary' => implode(', ', array_map(fn ($element) => $element['name'].' ('.$element['weight_pct'].'%)', $item['elements'] ?? [])),
            'requirement_summary' => implode(', ', $item['requirements'] ?? []),
            'weight_label' => number_format($item['weight_pct'], 2, ',', '.').'%',
            'is_current' => strcasecmp($item['name'], $beforeCurrent) === 0,
        ], $before);

        $afterRows = array_map(static fn (array $item): array => [
            'order' => $item['order'],
            'name' => $item['name'],
            'stage_type_label' => $item['has_exam']
                ? __('academic.final_theses.stage_progress.type_exam')
                : __('academic.final_theses.stage_progress.type_no_exam'),
            'element_summary' => implode(', ', array_map(fn ($element) => $element['name'].' ('.$element['weight_pct'].'%)', $item['elements'] ?? [])),
            'requirement_summary' => implode(', ', $item['requirements'] ?? []),
            'weight_label' => number_format($item['weight_pct'], 2, ',', '.').'%',
            'is_current' => strcasecmp($item['name'], $afterCurrent) === 0,
        ], $after);

        return [
            'has_changes' => $hasChanges,
            'summary_message' => $hasChanges
                ? __('academic.final_theses.reset_stage.has_changes')
                : __('academic.final_theses.reset_stage.no_changes'),
            'before_rows' => $beforeRows,
            'after_rows' => $afterRows,
            'before_current_stage' => $beforeCurrent,
            'after_current_stage' => $afterCurrent,
            'stage_will_change' => ! $stageExistsInAfter,
            'after_stage_note' => $stageExistsInAfter
                ? __('academic.final_theses.reset_stage.stage_kept_note')
                : __('academic.final_theses.reset_stage.stage_reset_note', ['stage' => $afterCurrent]),
        ];
    }

    /**
     * Transactionally reset a thesis's stage_snapshots to active stage rules, preserve
     * current_stage_name if still present (else reset to first stage), and clear is_rule_changed.
     */
    public function resetStages(FinalThesis $thesis): FinalThesis
    {
        return DB::transaction(function () use ($thesis): FinalThesis {
            $settings = app(FinalThesisSettingsService::class);
            $after = $settings->read(true)['published'];
            $thesis = FinalThesis::query()->lockForUpdate()->findOrFail($thesis->id);
            $before = array_column($this->resolveActiveStageDefinitions($thesis), null, 'name');
            $nextStage = in_array($thesis->current_stage_name, array_column($after, 'name'), true)
                ? $thesis->current_stage_name : $after[0]['name'];
            foreach ($after as $stage) {
                $name = $stage['name'];
                if (($before[$name]['elements'] ?? []) != ($stage['elements'] ?? [])
                    && (isset($thesis->stage_grades[$name]) || ! empty($thesis->element_scores[$name]))) {
                    throw ValidationException::withMessages(['stage' => __('academic.thesis_settings.graded')]);
                }
            }
            $thesis->exam_requirements = $settings->checklist($after, $thesis->exam_requirements ?? []);
            $thesis->stage_snapshots = $after;
            $thesis->current_stage_name = $nextStage;
            $thesis->is_rule_changed = false;
            $thesis->save();

            return $thesis->fresh([
                'student.studyProgram',
                'startAcademicPeriod',
                'endAcademicPeriod',
                'advisors.lecturer',
                'examiners.lecturer',
            ]) ?? $thesis;
        });
    }

    /**
     * Transactionally sync up to 3 supervisor slots (Pembimbing 1..3) without touching examiners.
     *
     * @param  array<int|string, mixed>  $slots
     */
    public function syncSupervisors(FinalThesis $thesis, array $slots): void
    {
        $ids = [];
        foreach ($slots as $slot) {
            $rawId = is_array($slot) ? ($slot['employee_id'] ?? null) : $slot;
            if (is_numeric($rawId) && (int) $rawId > 0) {
                $ids[] = (int) $rawId;
            }
        }

        $uniqueIds = array_slice(array_values(array_unique($ids)), 0, 3);

        DB::transaction(static function () use ($thesis, $uniqueIds): void {
            FinalThesisMember::query()
                ->where('final_thesis_id', $thesis->getKey())
                ->where('role', FinalThesisMember::ROLE_SUPERVISOR)
                ->delete();

            foreach ($uniqueIds as $index => $employeeId) {
                FinalThesisMember::query()->create([
                    'final_thesis_id' => $thesis->getKey(),
                    'employee_id' => $employeeId,
                    'role' => FinalThesisMember::ROLE_SUPERVISOR,
                    'sort_order' => $index + 1,
                ]);
            }
        });
    }

    /**
     * Delete stored Final Thesis file from public disk and clear final_file_path.
     */
    public function deleteFinalFile(FinalThesis $thesis): void
    {
        DB::transaction(static function () use ($thesis): void {
            $path = filled($thesis->final_file_path) ? trim((string) $thesis->final_file_path) : null;

            if ($path !== null && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            $thesis->final_file_path = null;
            $thesis->save();
        });
    }

    /**
     * Searchable lecturer dropdown options keyed by academic_lecturers.id.
     *
     * @return array<int, string>
     */
    public function getLecturerOptions(?int $includeEmployeeId = null): array
    {
        $options = $this->thesisProposalService->getLecturerOptions();

        if ($includeEmployeeId !== null && $includeEmployeeId > 0 && ! array_key_exists($includeEmployeeId, $options)) {
            $lecturer = Lecturer::query()->withoutUnitScope()->find($includeEmployeeId);
            if ($lecturer instanceof Lecturer) {
                $identifier = filled($lecturer->nip)
                    ? (string) $lecturer->nip
                    : (filled($lecturer->nidn) ? (string) $lecturer->nidn : (string) $lecturer->getKey());
                $options[(int) $lecturer->getKey()] = sprintf('%s - %s', $identifier, $lecturer->full_name_with_titles);
            }
        }

        return $options;
    }

    /**
     * Map of lecturer ID => NIP (falling back to NIDN) for live NIP display in EditFinalThesis.
     *
     * @return array<int, string>
     */
    public function getLecturerNipMap(): array
    {
        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->get(['id', 'nip', 'nidn']);

        $map = [];
        foreach ($lecturers as $lecturer) {
            $map[(int) $lecturer->getKey()] = filled($lecturer->nip)
                ? (string) $lecturer->nip
                : (filled($lecturer->nidn) ? (string) $lecturer->nidn : '');
        }

        return $map;
    }

    /**
     * Build Daftar Bimbingan Dosen modal payload for a given lecturer ID.
     *
     * @return array<string, mixed>
     */
    public function getLecturerThesisAdviseeList(int $employeeId): array
    {
        if ($employeeId <= 0) {
            return [
                'has_lecturer' => false,
                'lecturer_label' => '-',
                'lecturer_name' => '-',
                'lecturer_nip' => '-',
                'used_quota' => 0,
                'max_quota' => 100,
                'quota_label' => __('academic.final_theses.advisee_modal.quota_usage', ['used' => 0, 'max' => 100]),
                'rows' => [],
            ];
        }

        $lecturer = Lecturer::query()->withoutUnitScope()->find($employeeId);

        if (! $lecturer instanceof Lecturer) {
            return [
                'has_lecturer' => false,
                'lecturer_label' => '-',
                'lecturer_name' => '-',
                'lecturer_nip' => '-',
                'used_quota' => 0,
                'max_quota' => 100,
                'quota_label' => __('academic.final_theses.advisee_modal.quota_usage', ['used' => 0, 'max' => 100]),
                'rows' => [],
            ];
        }

        $identifier = filled($lecturer->nip)
            ? (string) $lecturer->nip
            : (filled($lecturer->nidn) ? (string) $lecturer->nidn : '-');
        $lecturerLabel = $identifier !== '-'
            ? sprintf('%s - %s', $identifier, $lecturer->full_name_with_titles)
            : $lecturer->full_name_with_titles;

        $theses = FinalThesis::query()
            ->with(['student.studyProgram'])
            ->whereHas('advisors', static fn (Builder $q): Builder => $q->where('employee_id', $employeeId))
            ->orderByDesc('submission_date')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($theses as $index => $item) {
            $student = $item->student;
            if (! $student instanceof Student) {
                continue;
            }

            $rows[] = [
                'no' => $index + 1,
                'student_name' => (string) $student->full_name,
                'nim' => (string) $student->nim,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'submission_date_formatted' => $this->formatDateShort($item->submission_date),
                'thesis_type_label' => self::thesisTypeLabel((string) $item->thesis_type),
                'title_plain' => $this->sanitizePlainTitle($item->title),
            ];
        }

        $usedQuota = count($rows);
        $maxQuota = ($lecturer->thesis_advisor_quota !== null && (int) $lecturer->thesis_advisor_quota > 0)
            ? (int) $lecturer->thesis_advisor_quota
            : 100;

        return [
            'has_lecturer' => true,
            'lecturer_label' => $lecturerLabel,
            'lecturer_name' => $lecturer->full_name_with_titles,
            'lecturer_nip' => $identifier,
            'used_quota' => $usedQuota,
            'max_quota' => $maxQuota,
            'quota_label' => __('academic.final_theses.advisee_modal.quota_usage', [
                'used' => $usedQuota,
                'max' => $maxQuota,
            ]),
            'rows' => $rows,
        ];
    }

    /**
     * Build 3 fixed supervisor slot rows (Pembimbing 1..3) for ViewFinalThesis.
     *
     * @return list<array{
     *     slot_number: int,
     *     role_label: string,
     *     has_lecturer: bool,
     *     employee_id: int|null,
     *     lecturer_name: string,
     *     nip: string,
     *     has_nip: bool
     * }>
     */
    public function buildSupervisorSlotsViewData(FinalThesis $thesis): array
    {
        $thesis->loadMissing('advisors.lecturer');
        $advisors = $thesis->advisors->values();
        $slots = [];

        for ($i = 0; $i < 3; $i++) {
            /** @var FinalThesisMember|null $member */
            $member = $advisors->get($i);
            $lecturer = $member?->lecturer;

            if ($lecturer instanceof Lecturer) {
                $nip = filled($lecturer->nip)
                    ? (string) $lecturer->nip
                    : (filled($lecturer->nidn) ? (string) $lecturer->nidn : '');

                $slots[] = [
                    'slot_number' => $i + 1,
                    'role_label' => __('academic.final_theses.supervisor_role', ['number' => $i + 1]),
                    'has_lecturer' => true,
                    'employee_id' => (int) $lecturer->getKey(),
                    'lecturer_name' => $lecturer->full_name_with_titles,
                    'nip' => $nip !== '' ? $nip : __('academic.final_theses.supervisors.nip_unavailable'),
                    'has_nip' => $nip !== '',
                ];
            } else {
                $slots[] = [
                    'slot_number' => $i + 1,
                    'role_label' => __('academic.final_theses.supervisor_role', ['number' => $i + 1]),
                    'has_lecturer' => false,
                    'employee_id' => null,
                    'lecturer_name' => __('academic.final_theses.supervisors.unassigned'),
                    'nip' => __('academic.final_theses.supervisors.nip_unavailable'),
                    'has_nip' => false,
                ];
            }
        }

        return $slots;
    }

    /**
     * Build read-only Data Tugas Akhir view payload for ViewFinalThesis.
     *
     * @return array<string, mixed>
     */
    public function buildThesisDetailViewData(FinalThesis $thesis): array
    {
        $thesis->loadMissing(['student.studyProgram', 'startAcademicPeriod', 'endAcademicPeriod']);
        $student = $thesis->student;
        $studentDisplay = $student instanceof Student
            ? sprintf('%s - %s', (string) $student->nim, (string) $student->full_name)
            : '-';

        $filePath = filled($thesis->final_file_path) ? trim((string) $thesis->final_file_path) : null;
        $fileName = $filePath !== null ? basename($filePath) : null;
        $fileUrl = $filePath !== null ? Storage::disk('public')->url($filePath) : null;

        return [
            'thesis_type_label' => self::thesisTypeLabel((string) $thesis->thesis_type),
            'student_display' => $studentDisplay,
            'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
            'title_plain' => $this->sanitizePlainTitle($thesis->title),
            'title_en_plain' => filled($thesis->title_en) ? $this->sanitizePlainTitle($thesis->title_en) : '-',
            'topic' => filled($thesis->topic) ? (string) $thesis->topic : '-',
            'topic_en' => filled($thesis->topic_en) ? (string) $thesis->topic_en : '-',
            'submission_date' => $this->formatDateLong($thesis->submission_date),
            'status_label' => self::statusLabel((string) $thesis->status),
            'status_color' => self::statusColor((string) $thesis->status),
            'is_rule_changed' => (bool) $thesis->is_rule_changed,
            'start_date' => $this->formatDateLong($thesis->start_date),
            'end_date' => $thesis->end_date !== null ? $this->formatDateLong($thesis->end_date) : '-',
            'sk_date' => $thesis->sk_date !== null ? $this->formatDateLong($thesis->sk_date) : '-',
            'sk_number' => filled($thesis->sk_number) ? (string) $thesis->sk_number : '-',
            'start_period' => (string) ($thesis->startAcademicPeriod?->name ?? '-'),
            'end_period' => (string) ($thesis->endAcademicPeriod?->name ?? '-'),
            'abstract' => filled($thesis->abstract) ? (string) $thesis->abstract : '-',
            'has_final_file' => $filePath !== null,
            'final_file_name' => $fileName,
            'final_file_url' => $fileUrl,
        ];
    }

    /**
     * Build shared 2-column overflow-safe TA summary strip for Bimbingan pages.
     *
     * @return array<string, mixed>
     */
    public function buildThesisSummaryHeader(FinalThesis $thesis): array
    {
        $thesis->loadMissing(['student.studyProgram', 'startAcademicPeriod']);
        $student = $thesis->student;
        $passedSks = (int) ($student?->total_credits ?? 0);

        $stages = $this->resolveActiveStageDefinitions($thesis);
        $stageName = filled($thesis->current_stage_name)
            ? trim((string) $thesis->current_stage_name)
            : ($stages[0]['name'] ?? self::INITIAL_STAGE_NAME);

        $hasExam = false;
        foreach ($stages as $stage) {
            if (strcasecmp($stage['name'], $stageName) === 0) {
                $hasExam = (bool) $stage['has_exam'];
                break;
            }
        }

        $stageType = $hasExam
            ? __('academic.final_theses.stage_progress.type_exam')
            : __('academic.final_theses.stage_progress.type_no_exam');

        return [
            'nim' => (string) ($student?->nim ?? '-'),
            'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
            'start_period' => (string) ($thesis->startAcademicPeriod?->name ?? '-'),
            'start_date' => $this->formatDateLong($thesis->start_date),
            'stage_display' => sprintf('%s (%s)', $stageName, $stageType),
            'student_name' => (string) ($student?->full_name ?? '-'),
            'thesis_type' => self::thesisTypeLabel((string) $thesis->thesis_type),
            'passed_sks_label' => sprintf('%d SKS', $passedSks),
            'title' => $this->sanitizePlainTitle($thesis->title),
            'status_label' => self::statusLabel((string) $thesis->status),
            'status_color' => self::statusColor((string) $thesis->status),
        ];
    }

    /**
     * Supervisor dropdown options for Bimbingan form: assigned supervisors first, fallback active lecturers.
     *
     * @return array<int, string>
     */
    public function getSupervisionLecturerOptions(FinalThesis $thesis, ?int $includeEmployeeId = null): array
    {
        $thesis->loadMissing('advisors.lecturer');
        $options = [];

        foreach ($thesis->advisors as $member) {
            $lecturer = $member->lecturer;
            if (! $lecturer instanceof Lecturer) {
                continue;
            }

            $identifier = filled($lecturer->nip)
                ? (string) $lecturer->nip
                : (filled($lecturer->nidn) ? (string) $lecturer->nidn : (string) $lecturer->getKey());

            $options[(int) $lecturer->getKey()] = sprintf('%s - %s', $identifier, $lecturer->full_name_with_titles);
        }

        if ($options === []) {
            $options = $this->getLecturerOptions($includeEmployeeId);
        } elseif ($includeEmployeeId !== null && $includeEmployeeId > 0 && ! array_key_exists($includeEmployeeId, $options)) {
            $lecturer = Lecturer::query()->withoutUnitScope()->find($includeEmployeeId);
            if ($lecturer instanceof Lecturer) {
                $identifier = filled($lecturer->nip)
                    ? (string) $lecturer->nip
                    : (filled($lecturer->nidn) ? (string) $lecturer->nidn : (string) $lecturer->getKey());
                $options[(int) $lecturer->getKey()] = sprintf('%s - %s', $identifier, $lecturer->full_name_with_titles);
            }
        }

        return $options;
    }

    /**
     * Stage dropdown options for a thesis's Bimbingan filter & Add/Edit forms.
     *
     * @return array<string, string>
     */
    public function getSupervisionStageOptions(FinalThesis $thesis): array
    {
        $options = [];
        foreach ($this->resolveActiveStageDefinitions($thesis) as $stage) {
            $options[$stage['name']] = $stage['name'];
        }

        if (filled($thesis->current_stage_name)) {
            $current = trim((string) $thesis->current_stage_name);
            if ($current !== '' && ! array_key_exists($current, $options)) {
                $options[$current] = $current;
            }
        }

        return $options;
    }

    /**
     * Compute next sequential Bimbingan Ke number for a thesis.
     */
    public function nextSupervisionNumber(FinalThesis $thesis): int
    {
        $max = (int) $thesis->supervisions()->max('supervision_number');

        return $max + 1;
    }

    /**
     * Save (create or update) a FinalThesisSupervision record with normalized Repeater links & attachments.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSupervision(
        FinalThesis $thesis,
        array $data,
        ?FinalThesisSupervision $existing = null,
    ): FinalThesisSupervision {
        $links = $this->normalizeSupportingLinks($data['supporting_links'] ?? []);
        $attachments = $this->normalizeSupportingAttachments($data['supporting_attachments'] ?? []);
        $isApproved = (bool) ($data['is_approved'] ?? false);

        $approvedAt = $existing?->approved_at;
        if ($isApproved && $approvedAt === null) {
            $approvedAt = now();
        } elseif (! $isApproved) {
            $approvedAt = null;
        }

        $payload = [
            'final_thesis_id' => (int) $thesis->getKey(),
            'employee_id' => is_numeric($data['employee_id'] ?? null) && (int) $data['employee_id'] > 0
                ? (int) $data['employee_id']
                : null,
            'stage_name' => trim((string) ($data['stage_name'] ?? $thesis->current_stage_name ?? self::INITIAL_STAGE_NAME)),
            'supervision_number' => max(1, min(999, (int) ($data['supervision_number'] ?? $this->nextSupervisionNumber($thesis)))),
            'supervision_date' => (string) ($data['supervision_date'] ?? now()->toDateString()),
            'topic' => trim((string) ($data['topic'] ?? '')),
            'description' => filled($data['description'] ?? null) ? (string) $data['description'] : null,
            'is_approved' => $isApproved,
            'approved_at' => $approvedAt,
            'supporting_links' => $links,
            'supporting_attachments' => $attachments,
        ];

        return DB::transaction(static function () use ($payload, $existing): FinalThesisSupervision {
            if ($existing instanceof FinalThesisSupervision) {
                $existing->update($payload);

                return $existing->fresh(['lecturer', 'messages']) ?? $existing;
            }

            /** @var FinalThesisSupervision $created */
            $created = FinalThesisSupervision::query()->create($payload);

            return $created->fresh(['lecturer', 'messages']) ?? $created;
        });
    }

    /**
     * Append a consultation message to a FinalThesisSupervision session.
     */
    public function addConsultationMessage(
        FinalThesisSupervision $supervision,
        string $senderRole,
        string $message,
        ?User $user = null,
    ): FinalThesisConsultationMessage {
        $supervision->loadMissing(['finalThesis.student', 'lecturer']);

        $validRole = in_array($senderRole, [
            FinalThesisConsultationMessage::ROLE_STUDENT,
            FinalThesisConsultationMessage::ROLE_LECTURER,
            FinalThesisConsultationMessage::ROLE_ADMIN,
        ], true) ? $senderRole : FinalThesisConsultationMessage::ROLE_ADMIN;

        $senderName = match ($validRole) {
            FinalThesisConsultationMessage::ROLE_STUDENT => (string) ($supervision->finalThesis?->student?->full_name ?? ($user?->name ?? 'Mahasiswa')),
            FinalThesisConsultationMessage::ROLE_LECTURER => (string) ($supervision->lecturer?->full_name_with_titles ?? ($user?->name ?? 'Dosen Pembimbing')),
            default => (string) ($user?->name ?? 'Admin Akademik'),
        };

        return DB::transaction(static function () use ($supervision, $validRole, $senderName, $user, $message): FinalThesisConsultationMessage {
            return FinalThesisConsultationMessage::query()->create([
                'final_thesis_supervision_id' => (int) $supervision->getKey(),
                'sender_role' => $validRole,
                'sender_name' => $senderName,
                'user_id' => $user?->getKey(),
                'message' => trim($message),
                'sent_at' => now(),
            ]);
        });
    }

    /**
     * Build logic-free A4 printable payload for Cetak > Semua Bimbingan (/academic/rep-bimbingan-ta/{finalThesis}).
     * Returns has_conversations = false when zero messages exist -> renders "Tidak ada data percakapan".
     *
     * @return array<string, mixed>
     */
    public function buildAllSupervisionsPrintData(FinalThesis $thesis): array
    {
        $thesis->loadMissing([
            'student.studyProgram',
            'startAcademicPeriod',
            'advisors.lecturer',
            'supervisions.lecturer',
            'supervisions.messages',
        ]);

        $student = $thesis->student;
        $studentDisplay = $student instanceof Student
            ? sprintf('%s - %s', (string) $student->nim, (string) $student->full_name)
            : '-';

        $supervisorLines = [];
        foreach ($thesis->advisors->values() as $idx => $member) {
            /** @var FinalThesisMember $member */
            $supervisorLines[] = sprintf('%d. %s', $idx + 1, (string) ($member->lecturer?->full_name_with_titles ?? '-'));
        }

        $sessions = [];
        $totalMessages = 0;

        foreach ($thesis->supervisions as $supervision) {
            /** @var FinalThesisSupervision $supervision */
            $messages = [];

            foreach ($supervision->messages as $msg) {
                /** @var FinalThesisConsultationMessage $msg */
                $totalMessages++;
                $messages[] = [
                    'sent_at' => $msg->sent_at !== null
                        ? $msg->sent_at->format('d-m-Y H:i')
                        : '-',
                    'sender_name' => (string) $msg->sender_name,
                    'sender_role_label' => self::senderRoleLabel((string) $msg->sender_role),
                    'message' => (string) $msg->message,
                ];
            }

            $attachmentNames = [];
            foreach ((array) ($supervision->supporting_attachments ?? []) as $path) {
                if (is_string($path) && trim($path) !== '') {
                    $attachmentNames[] = basename($path);
                }
            }

            $sessions[] = [
                'number' => (int) $supervision->supervision_number,
                'date' => $this->formatDateLong($supervision->supervision_date),
                'stage_name' => (string) $supervision->stage_name,
                'lecturer_name' => (string) ($supervision->lecturer?->full_name_with_titles ?? '-'),
                'topic' => (string) $supervision->topic,
                'description' => trim((string) ($supervision->description ?? '')),
                'approval_label' => $supervision->is_approved
                    ? __('academic.final_theses.supervisions.approved_yes')
                    : __('academic.final_theses.supervisions.approved_no'),
                'supporting_links' => array_values(array_filter((array) ($supervision->supporting_links ?? []), 'is_string')),
                'supporting_attachments' => $attachmentNames,
                'messages' => $messages,
            ];
        }

        $kop = $this->classReportService->buildKopHeader();

        return [
            'title' => __('academic.final_theses.supervisions.print.report_title'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'kop' => $kop,
            'back_url' => FinalThesisResource::getUrl('supervisions', ['record' => $thesis], panel: 'academic'),
            'thesis' => [
                'title' => $this->sanitizePlainTitle($thesis->title),
                'student_display' => $studentDisplay,
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'supervisors_lines' => $supervisorLines,
                'supervisors_display' => $supervisorLines !== [] ? implode('; ', $supervisorLines) : '-',
            ],
            'has_conversations' => $totalMessages > 0,
            'supervisions' => $sessions,
            'printed_at' => $kop['printed_at'] ?? now()->format('d-m-Y H:i'),
        ];
    }

    /**
     * Compare two stage definition arrays for meaningful differences.
     *
     * @param  list<array{order: int, name: string, has_exam: bool, weight_pct: float}>  $before
     * @param  list<array{order: int, name: string, has_exam: bool, weight_pct: float}>  $after
     */
    private function stageDefinitionsDiffer(array $before, array $after): bool
    {
        if (count($before) !== count($after)) {
            return true;
        }

        foreach ($before as $index => $item) {
            $other = $after[$index] ?? null;
            if (
                ! is_array($other)
                || $item['order'] !== $other['order']
                || $item['name'] !== $other['name']
                || $item['has_exam'] !== $other['has_exam']
                || ($item['elements'] ?? []) != ($other['elements'] ?? [])
                || ($item['requirements'] ?? []) !== ($other['requirements'] ?? [])
                || abs($item['weight_pct'] - $other['weight_pct']) > 0.001
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Normalize supporting_links Repeater values into a clean list of non-empty URL strings.
     *
     * @return list<string>
     */
    private function normalizeSupportingLinks(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $links = [];
        foreach ($raw as $item) {
            $url = is_array($item) ? trim((string) ($item['url'] ?? '')) : trim((string) $item);
            if ($url !== '') {
                $links[] = $url;
            }
        }

        return array_values(array_unique($links));
    }

    /**
     * Normalize supporting_attachments Repeater values into a clean list of stored file paths.
     *
     * @return list<string>
     */
    private function normalizeSupportingAttachments(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $paths = [];
        foreach ($raw as $item) {
            $candidate = is_array($item) ? ($item['file'] ?? null) : $item;

            if (is_array($candidate)) {
                foreach ($candidate as $nested) {
                    if (is_string($nested) && trim($nested) !== '') {
                        $paths[] = trim($nested);
                    }
                }
            } elseif (is_string($candidate) && trim($candidate) !== '') {
                $paths[] = trim($candidate);
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Format a date using localized short month name (e.g. "25 Des 2026" in id).
     */
    public function formatDateShort(?Carbon $date): string
    {
        return $this->thesisProposalService->formatDateShort($date);
    }

    /**
     * Format a date using localized full month name (e.g. "25 Desember 2026" in id).
     */
    public function formatDateLong(?Carbon $date): string
    {
        return $this->thesisProposalService->formatDateLong($date);
    }

    /**
     * Format a 5-digit period code (e.g. 20261 -> "2026 Ganjil") when period relation is absent.
     */
    public function formatPeriodCodeFallback(string $code): string
    {
        $trimmed = trim($code);
        if (preg_match('/^(\d{4})([123])$/', $trimmed, $matches) === 1) {
            $suffix = match ($matches[2]) {
                '1' => __('academic.final_theses.semester_labels.odd'),
                '2' => __('academic.final_theses.semester_labels.even'),
                '3' => __('academic.final_theses.semester_labels.short'),
                default => $matches[2],
            };

            return $matches[1].' '.$suffix;
        }

        return $trimmed !== '' ? $trimmed : '-';
    }
}
