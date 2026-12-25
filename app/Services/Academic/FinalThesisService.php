<?php

namespace App\Services\Academic;

use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisMember;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
    ) {}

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
        $options = [
            'Pengerjaan Skripsi' => 'Pengerjaan Skripsi',
            'Sidang Skripsi' => 'Sidang Skripsi',
            'Revisi Skripsi' => 'Revisi Skripsi',
        ];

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
        return self::INITIAL_STAGE_NAME;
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
