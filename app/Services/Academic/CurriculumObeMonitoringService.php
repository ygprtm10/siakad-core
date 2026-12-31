<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage;
use App\Filament\Academic\Resources\Courses\CourseResource;
use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use App\Filament\Academic\Resources\OutcomeManagements\OutcomeManagementResource;
use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\CourseCplMapping;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseEvaluationComponent;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseRps;
use App\Models\Academic\CurriculumObeSnapshot;
use App\Models\Academic\CurriculumObeSnapshotItem;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\StudyProgramGraduateProfile;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Throwable;
use UnitEnum;

/**
 * Read-only computation, table query, and modal view-model service for SIM Akademik
 * Monitoring > Kurikulum OBE (/academic/monitoring-kurikulum).
 * All methods are public, guard optional OBE tables with Schema::hasTable(...),
 * and produce Blade-ready payloads (zero @php in Blade).
 */
class CurriculumObeMonitoringService
{
    public const STATUS_OBE = 'obe';

    public const STATUS_NON_OBE = 'non_obe';

    public const STAGE_NOT_STARTED = 'not_started';

    public const STAGE_DESIGN = 'design';

    public const STAGE_IMPLEMENTATION = 'implementation';

    public const STAGE_READY = 'ready';

    /**
     * Per-request cache of computed row metrics keyed by study_program_curricula.id.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $rowMetricsCache = [];

    public function __construct(
        public readonly StudyProgramSettingService $unitSettingService,
        public readonly ?AcademicClassReportService $classReportService = null,
    ) {}

    /**
     * Exact 5 sequential refresh step labels for the Perbarui Data modal.
     *
     * @return list<string>
     */
    public static function refreshSteps(): array
    {
        return [
            __('curriculum_obe.refresh_modal.steps.0'),
            __('curriculum_obe.refresh_modal.steps.1'),
            __('curriculum_obe.refresh_modal.steps.2'),
            __('curriculum_obe.refresh_modal.steps.3'),
            __('curriculum_obe.refresh_modal.steps.4'),
        ];
    }

    /**
     * Retrieve the latest persisted OBE monitoring snapshot, if the table exists and has records.
     */
    public function getLatestSnapshot(): ?CurriculumObeSnapshot
    {
        if (! Schema::hasTable('curriculum_obe_snapshots')) {
            return null;
        }

        return CurriculumObeSnapshot::query()
            ->orderByDesc('computed_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Execute one step (0..4) of the 5-step live Livewire refresh workflow, returning updated lightweight context.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function computeStep(int $stepIndex, array $context = []): array
    {
        $stepStartMs = (int) round(microtime(true) * 1000);
        $stepTimings = is_array($context['step_timings_ms'] ?? null) ? $context['step_timings_ms'] : [];

        if ($stepIndex === 0) {
            $curricula = Schema::hasTable('study_program_curricula')
                ? $this->buildBaseCurriculumQuery([])->get(['study_program_curricula.id'])
                : collect();

            $context['curriculum_ids'] = $curricula
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();
            $context['total_curricula'] = count($context['curriculum_ids']);
        } elseif ($stepIndex === 1) {
            $this->rowMetricsCache = [];
            $curricula = Schema::hasTable('study_program_curricula')
                ? $this->buildBaseCurriculumQuery([])->get()
                : collect();

            foreach ($curricula as $curriculum) {
                $this->buildRowMetrics($curriculum);
            }
            $context['metrics_computed'] = $curricula->count();
        } elseif ($stepIndex === 2) {
            $curricula = Schema::hasTable('study_program_curricula')
                ? $this->buildBaseCurriculumQuery([])->get()
                : collect();

            $measuredCount = 0;
            foreach ($curricula as $curriculum) {
                $dist = $this->computeCurriculumGradeDistribution($curriculum);
                if ($dist !== []) {
                    $measuredCount++;
                }
            }
            $context['measured_curricula'] = $measuredCount;
        } elseif ($stepIndex === 3) {
            $curricula = Schema::hasTable('study_program_curricula')
                ? $this->buildBaseCurriculumQuery([])->get()
                : collect();

            $semestersEvaluated = 0;
            foreach ($curricula as $curriculum) {
                $perSem = $this->buildPerSemesterTabData($curriculum);
                $semestersEvaluated += (int) ($perSem['total_semesters'] ?? 0);
            }
            $context['semesters_evaluated'] = $semestersEvaluated;
        } elseif ($stepIndex === 4) {
            $stepElapsed = max(1, (int) round(microtime(true) * 1000) - $stepStartMs);
            $stepTimings[$stepIndex] = $stepElapsed;

            $userId = is_numeric($context['computed_by'] ?? null) ? (int) $context['computed_by'] : null;
            $userName = filled($context['computed_by_name'] ?? null) ? (string) $context['computed_by_name'] : null;

            $snapshot = $this->computeAndStoreSnapshot($userId, $userName, $stepTimings);

            $context['snapshot_id'] = (int) $snapshot->getKey();
            $context['duration_ms'] = (int) $snapshot->duration_ms;
            $context['step_timings_ms'] = $stepTimings;
            $context['last_step_duration_ms'] = $stepElapsed;

            return $context;
        }

        $stepElapsed = max(1, (int) round(microtime(true) * 1000) - $stepStartMs);
        $stepTimings[$stepIndex] = $stepElapsed;
        $context['step_timings_ms'] = $stepTimings;
        $context['last_step_duration_ms'] = $stepElapsed;

        return $context;
    }

    /**
     * Compute fresh OBE metrics for all active curricula and store a persistent snapshot transactionally.
     *
     * @param  array<int|string, int|float>  $stepTimingsMs
     */
    public function computeAndStoreSnapshot(?int $userId = null, ?string $userName = null, array $stepTimingsMs = []): CurriculumObeSnapshot
    {
        $startedAtMs = (int) round(microtime(true) * 1000);
        $this->rowMetricsCache = [];

        $resolvedUser = Auth::user();
        if ($userId === null && $resolvedUser instanceof User) {
            $userId = (int) $resolvedUser->getKey();
        }
        if (blank($userName)) {
            $userName = $resolvedUser instanceof User
                ? (string) $resolvedUser->name
                : __('curriculum_obe.system_user');
        }

        $curricula = Schema::hasTable('study_program_curricula')
            ? $this->buildBaseCurriculumQuery([])->get()
            : collect();

        $scopedPrograms = $this->resolveScopedStudyPrograms('');
        $totalProdiCount = $scopedPrograms->count();
        $scopedProgramIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $obeCurriculaCount = 0;
        $nonObeCurriculaCount = 0;
        $readinessSum = 0.0;
        $obeProdiIds = [];
        $prodiWithCurriculum = [];
        $itemPayloads = [];
        $now = Carbon::now();

        foreach ($curricula as $curriculum) {
            $metrics = $this->buildRowMetrics($curriculum);
            $gradeDist = $this->computeCurriculumGradeDistribution($curriculum);
            $readinessSum += (float) ($metrics['readiness_score'] ?? 0.0);
            $pid = (int) $curriculum->study_program_id;
            $prodiWithCurriculum[$pid] = true;

            if ((bool) ($metrics['is_obe'] ?? false)) {
                $obeCurriculaCount++;
                $obeProdiIds[$pid] = true;
            } else {
                $nonObeCurriculaCount++;
            }

            $itemPayloads[] = [
                'study_program_curriculum_id' => (int) $curriculum->getKey(),
                'row_metrics' => $metrics,
                'grade_distribution' => $gradeDist,
                'computed_at' => $now,
            ];
        }

        $prodiWithoutCurriculumCount = 0;
        foreach ($scopedProgramIds as $pid) {
            if (! isset($prodiWithCurriculum[$pid])) {
                $prodiWithoutCurriculumCount++;
            }
        }

        $totalCurricula = $curricula->count();
        $avgReadiness = $totalCurricula > 0
            ? round($readinessSum / $totalCurricula, 2)
            : 0.00;

        $defaultUnitKey = $this->resolveDefaultUnitKey();
        $summaryData = $this->buildSummaryModalData([
            'unit_key' => $defaultUnitKey,
            'curriculum_year' => null,
            'education_level_id' => null,
            'status' => null,
        ], $now);

        $computedMs = max(1, (int) round(microtime(true) * 1000) - $startedAtMs);
        $sumTimings = 0;
        foreach ($stepTimingsMs as $ms) {
            $sumTimings += max(0, (int) round((float) $ms));
        }
        $durationMs = max($computedMs, $sumTimings);

        return DB::transaction(static function () use (
            $now,
            $userId,
            $userName,
            $durationMs,
            $totalCurricula,
            $obeCurriculaCount,
            $nonObeCurriculaCount,
            $obeProdiIds,
            $totalProdiCount,
            $prodiWithoutCurriculumCount,
            $avgReadiness,
            $summaryData,
            $itemPayloads,
        ): CurriculumObeSnapshot {
            $snapshot = CurriculumObeSnapshot::query()->create([
                'computed_at' => $now,
                'computed_by' => $userId,
                'computed_by_name' => $userName,
                'duration_ms' => $durationMs,
                'total_curricula' => $totalCurricula,
                'obe_curricula_count' => $obeCurriculaCount,
                'non_obe_curricula_count' => $nonObeCurriculaCount,
                'obe_prodi_count' => count($obeProdiIds),
                'total_prodi_count' => $totalProdiCount,
                'prodi_without_curriculum_count' => $prodiWithoutCurriculumCount,
                'avg_readiness_score' => $avgReadiness,
                'summary_payload' => [
                    'conditions' => $summaryData['conditions'],
                    'attention_items' => $summaryData['attention_items'],
                    'copy_text' => $summaryData['copy_text'],
                ],
            ]);

            foreach ($itemPayloads as $item) {
                CurriculumObeSnapshotItem::query()->updateOrCreate(
                    [
                        'curriculum_obe_snapshot_id' => (int) $snapshot->getKey(),
                        'study_program_curriculum_id' => (int) $item['study_program_curriculum_id'],
                    ],
                    [
                        'row_metrics' => $item['row_metrics'],
                        'grade_distribution' => $item['grade_distribution'],
                        'computed_at' => $item['computed_at'],
                    ],
                );
            }

            return $snapshot->load('items');
        });
    }

    /**
     * Compute grade distribution buckets from CPL scores (or locked class enrollments fallback) guarded by Schema::hasTable.
     *
     * @return list<array{range: string, count: int, pct: float, pct_label: string}>
     */
    public function computeCurriculumGradeDistribution(StudyProgramCurriculum $curriculum): array
    {
        $studyProgramId = (int) $curriculum->study_program_id;
        $curriculumYear = trim((string) $curriculum->curriculum_year);

        $cplIds = Schema::hasTable('study_program_cpls')
            ? StudyProgramCpl::query()
                ->where('study_program_id', $studyProgramId)
                ->where('curriculum_year', $curriculumYear)
                ->pluck('id')
                ->map(static fn (mixed $v): int => (int) $v)
                ->all()
            : [];

        $scores = collect();
        if ($cplIds !== [] && Schema::hasTable('student_cpl_scores')) {
            $scores = DB::table('student_cpl_scores')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->pluck('score')
                ->map(static fn (mixed $v): float => (float) $v);
        }

        if ($scores->isEmpty()) {
            return [];
        }

        $total = $scores->count();
        $buckets = [
            '≥ 80,0' => $scores->filter(static fn (float $v): bool => $v >= 80.0)->count(),
            '70,0 – 79,9' => $scores->filter(static fn (float $v): bool => $v >= 70.0 && $v < 80.0)->count(),
            '60,0 – 69,9' => $scores->filter(static fn (float $v): bool => $v >= 60.0 && $v < 70.0)->count(),
            '< 60,0' => $scores->filter(static fn (float $v): bool => $v < 60.0)->count(),
        ];

        $result = [];
        foreach ($buckets as $range => $cnt) {
            $pct = $total > 0 ? round(($cnt / $total) * 100.0, 1) : 0.0;
            $result[] = [
                'range' => $range,
                'count' => $cnt,
                'pct' => $pct,
                'pct_label' => $this->formatPercent($pct),
            ];
        }

        return $result;
    }

    /**
     * Build Ringkasan Kurikulum OBE modal & A4 portrait print data respecting active filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSummaryModalData(array $filters, ?Carbon $overrideTimestamp = null): array
    {
        $unitKey = $this->stringifyEnumOrScalar($filters['unit_key'] ?? null);
        $unitOptions = $this->getUnitFilterOptions();
        $unitName = trim((string) ($unitOptions[$unitKey] ?? ''));
        if ($unitName === '') {
            $kop = $this->resolveKopHeader();
            $unitName = (string) ($kop['institution_name'] ?? config('app.name'));
        } else {
            $unitName = ltrim($unitName, " \t\n\r\0\x0B\xC2\xA0-—•·");
        }

        $latestSnapshot = $this->getLatestSnapshot();
        $effectiveTimestamp = $overrideTimestamp
            ?? ($latestSnapshot?->computed_at instanceof Carbon ? $latestSnapshot->computed_at : Carbon::now());
        $timestampFormatted = $this->formatIndonesianTimestamp($effectiveTimestamp);

        $scopedPrograms = $this->resolveScopedStudyPrograms(
            unitKey: $unitKey,
            educationLevelId: is_numeric($filters['education_level_id'] ?? null)
                ? (int) $filters['education_level_id']
                : null,
        );
        $totalProdiCount = $scopedPrograms->count();
        $scopedProgramIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $curricula = Schema::hasTable('study_program_curricula')
            ? $this->buildTableQuery($filters)->get()
            : collect();

        $obeCount = 0;
        $nonObeCount = 0;
        $obeProgramIds = [];
        $attentionItems = [];

        foreach ($curricula as $curriculum) {
            $metrics = $this->buildRowMetrics($curriculum);
            $pid = (int) $curriculum->study_program_id;
            $isObe = (bool) ($metrics['is_obe'] ?? false);

            if ($isObe) {
                $obeCount++;
                $obeProgramIds[$pid] = true;

                $readiness = (float) ($metrics['readiness_score'] ?? 0.0);
                if ($readiness < 80.0) {
                    $headline = $this->formatProgramHeadline($curriculum->studyProgram);
                    $attentionItems[] = __('curriculum_obe.summary_modal.attention_item_format', [
                        'program' => $headline,
                        'year' => (string) $curriculum->curriculum_year,
                        'readiness' => (string) $metrics['readiness_formatted'],
                        'stage' => (string) $metrics['stage_label'],
                        'action' => (string) $metrics['next_action_primary'],
                    ]);
                }
            } else {
                $nonObeCount++;
            }
        }

        $yearFilter = $this->stringifyEnumOrScalar($filters['curriculum_year'] ?? null);
        $existingProdiWithCurriculum = ($scopedProgramIds !== [] && Schema::hasTable('study_program_curricula'))
            ? StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->whereIn('study_program_id', $scopedProgramIds)
                ->when($yearFilter !== '', static fn ($q) => $q->where('curriculum_year', $yearFilter))
                ->distinct()
                ->pluck('study_program_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $prodiWithoutCurriculumCount = 0;
        foreach ($scopedProgramIds as $pid) {
            if (! isset($existingProdiWithCurriculum[$pid])) {
                $prodiWithoutCurriculumCount++;
            }
        }

        $conditions = [];
        if ($obeCount === 0) {
            $conditions[] = __('curriculum_obe.summary_modal.condition_no_obe', [
                'non_obe' => $nonObeCount,
            ]);
        } else {
            $conditions[] = __('curriculum_obe.summary_modal.condition_with_obe', [
                'obe' => $obeCount,
                'non_obe' => $nonObeCount,
            ]);
        }

        $conditions[] = __('curriculum_obe.summary_modal.condition_prodi_obe', [
            'obe_prodi' => count($obeProgramIds),
            'total_prodi' => $totalProdiCount,
        ]);

        if ($prodiWithoutCurriculumCount > 0) {
            $conditions[] = __('curriculum_obe.summary_modal.condition_without_curriculum', [
                'count' => $prodiWithoutCurriculumCount,
            ]);
        }

        $attentionCount = count($attentionItems);
        $attentionHeading = __('curriculum_obe.summary_modal.attention_heading', [
            'attention' => $attentionCount,
            'total' => $obeCount,
        ]);

        $attentionEmpty = $obeCount === 0
            ? __('curriculum_obe.summary_modal.attention_empty_no_obe')
            : __('curriculum_obe.summary_modal.attention_empty_all_ready');

        $subtitle = __('curriculum_obe.summary_modal.subtitle_format', [
            'unit' => $unitName,
            'timestamp' => $timestampFormatted,
        ]);

        $copyLines = [
            __('curriculum_obe.summary_modal.heading'),
            $subtitle,
            '',
            __('curriculum_obe.summary_modal.conditions_heading').':',
        ];
        foreach ($conditions as $cond) {
            $copyLines[] = '- '.$cond;
        }
        $copyLines[] = '';
        $copyLines[] = $attentionHeading.':';
        if ($attentionItems !== []) {
            foreach ($attentionItems as $item) {
                $copyLines[] = '- '.$item;
            }
        } else {
            $copyLines[] = '- '.$attentionEmpty;
        }

        $queryParams = array_filter([
            'unit_key' => $unitKey !== '' ? $unitKey : null,
            'curriculum_year' => $yearFilter !== '' ? $yearFilter : null,
            'education_level_id' => is_numeric($filters['education_level_id'] ?? null)
                ? (int) $filters['education_level_id']
                : null,
            'status' => filled($filters['status'] ?? null) ? (string) $filters['status'] : null,
        ], static fn (mixed $v): bool => filled($v));

        $kop = $this->resolveKopHeader();
        $user = Auth::user();
        $printedBy = $user instanceof User
            ? (string) $user->name
            : (string) ($kop['printed_by'] ?? __('curriculum_obe.system_user'));
        $printedAt = $this->formatIndonesianTimestamp(Carbon::now());

        return [
            'title' => __('curriculum_obe.summary_modal.heading'),
            'subtitle' => $subtitle,
            'unit_label' => $unitName,
            'data_timestamp' => $timestampFormatted,
            'conditions' => $conditions,
            'attention_count' => $attentionCount,
            'obe_total_count' => $obeCount,
            'attention_heading' => $attentionHeading,
            'attention_items' => $attentionItems,
            'attention_empty' => $attentionEmpty,
            'copy_text' => implode("\n", $copyLines),
            'print_summary_url' => route('academic.monitoring.curriculum.print-summary', $queryParams),
            'back_url' => CurriculumObeMonitoringPage::getUrl($queryParams, panel: 'academic'),
            'kop' => $kop,
            'meta' => [
                'data_state' => $latestSnapshot instanceof CurriculumObeSnapshot
                    ? __('curriculum_obe.report.meta.snapshot_state', [
                        'time' => $timestampFormatted,
                        'user' => (string) ($latestSnapshot->computed_by_name ?: __('curriculum_obe.system_user')),
                    ])
                    : __('curriculum_obe.report.meta.live_state', ['time' => $timestampFormatted]),
                'printed_at' => $printedAt,
                'printed_by' => $printedBy,
            ],
        ];
    }

    /**
     * Build the complete 15-section + Appendices A-E printable A4 landscape report payload.
     * Reuses buildCurriculumDetailPayload(...) so all numbers match the modal verbatim.
     *
     * @return array<string, mixed>
     */
    public function buildPrintableReportData(int $curriculumId, ?int $userId = null, ?string $userName = null): array
    {
        $detail = $this->buildCurriculumDetailPayload($curriculumId);
        if (! (bool) ($detail['found'] ?? false)) {
            return ['found' => false];
        }

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->with(['studyProgram.faculty'])
            ->findOrFail($curriculumId);

        $metrics = $this->buildRowMetrics($curriculum);
        $kop = $this->resolveKopHeader();
        $institutionName = (string) ($kop['institution_name'] ?? config('app.name'));

        $authUser = Auth::user();
        $preparedBy = filled($userName)
            ? (string) $userName
            : ($authUser instanceof User
                ? (string) $authUser->name
                : (string) ($kop['printed_by'] ?? __('curriculum_obe.system_user')));
        $preparedAt = $this->formatIndonesianTimestamp(Carbon::now());

        $latestSnapshot = $this->getLatestSnapshot();
        $dataStateLabel = $latestSnapshot instanceof CurriculumObeSnapshot && $latestSnapshot->computed_at instanceof Carbon
            ? __('curriculum_obe.report.meta.snapshot_state', [
                'time' => $this->formatIndonesianTimestamp($latestSnapshot->computed_at),
                'user' => (string) ($latestSnapshot->computed_by_name ?: __('curriculum_obe.system_user')),
            ])
            : __('curriculum_obe.report.meta.live_state', ['time' => $preparedAt]);

        $program = $curriculum->studyProgram;
        $programDisplay = $this->formatProgramHeadline($program);
        $programCode = (string) ($program?->code ?: '-');

        // Section 1: 6 KPI Boxes + Tindakan yang Dibutuhkan
        $summaryKpis = [
            [
                'label' => __('curriculum_obe.report.kpis.readiness_score'),
                'value' => (string) $metrics['readiness_formatted'],
                'sub' => sprintf(
                    '%s %s · %s %s',
                    __('curriculum_obe.table.micro.design_short'),
                    (string) $metrics['design_formatted'],
                    __('curriculum_obe.table.micro.assessment_short'),
                    (string) $metrics['assessment_formatted'],
                ),
                'accent' => '#0E4D82',
            ],
            [
                'label' => __('curriculum_obe.report.kpis.pl_cpl'),
                'value' => sprintf('%d / %d', (int) $metrics['pl_count'], (int) $metrics['cpl_count']),
                'sub' => __('curriculum_obe.report.kpis.pl_cpl_sub', [
                    'mapped' => (int) $metrics['cpl_to_pl_mapped'],
                    'total' => (int) $metrics['cpl_count'],
                ]),
                'accent' => '#0284C7',
            ],
            [
                'label' => __('curriculum_obe.report.kpis.mandatory_mk'),
                'value' => sprintf('%d / %d', (int) $metrics['mandatory_mk_count'], (int) $metrics['total_mk_count']),
                'sub' => __('curriculum_obe.report.kpis.mandatory_mk_sub', [
                    'rps' => (string) $this->formatPercent((float) $metrics['mk_with_rps_pct']),
                ]),
                'accent' => '#0F766E',
            ],
            [
                'label' => __('curriculum_obe.report.kpis.implemented_semesters'),
                'value' => (string) ((int) $metrics['implemented_semesters']),
                'sub' => __('curriculum_obe.report.kpis.implemented_sub', [
                    'evaluated' => (string) $this->formatPercent((float) $metrics['evaluated_courses_pct']),
                ]),
                'accent' => '#4F46E5',
            ],
            [
                'label' => __('curriculum_obe.report.kpis.assessed_students'),
                'value' => (string) ((int) $metrics['assessed_students']),
                'sub' => __('curriculum_obe.report.kpis.assessed_students_sub'),
                'accent' => '#B45309',
            ],
            [
                'label' => __('curriculum_obe.report.kpis.cpl_attainment'),
                'value' => $metrics['cpl_attainment_score'] !== null
                    ? (string) $metrics['cpl_attainment_label']
                    : '-',
                'sub' => $metrics['cpl_attainment_score'] !== null
                    ? __('curriculum_obe.report.kpis.cpl_measured_sub')
                    : __('curriculum_obe.table.no_cpl_score'),
                'accent' => $metrics['cpl_attainment_score'] !== null ? '#15803D' : '#64748B',
            ],
        ];

        // Section 3: Pure-SVG Charts Geometry (crisp PDF/print, zero canvas, zero @php in Blade)
        $perSemester = (array) $detail['per_semester'];
        $readinessSvg = $this->buildPerSemesterReadinessSvgData($perSemester);
        $componentSvg = $this->buildComponentCompletenessSvgData($perSemester);

        // Section 12: Ukuran Tidak Langsung with 4 columns (Instrumen, Sumber, Status, Ringkasan)
        $indirectRows = (array) ($detail['analisis_lengkap']['indirect_measures']['rows'] ?? []);
        $indirectSources = [
            0 => __('curriculum_obe.report.indirect_sources.edom'),
            1 => __('curriculum_obe.report.indirect_sources.tracer'),
            2 => __('curriculum_obe.report.indirect_sources.not_integrated'),
            3 => __('curriculum_obe.report.indirect_sources.not_integrated'),
        ];
        $indirectTableRows = [];
        foreach ($indirectRows as $idx => $row) {
            $indirectTableRows[] = [
                'instrument' => (string) ($row['instrument'] ?? '-'),
                'source' => (string) ($indirectSources[$idx] ?? __('curriculum_obe.report.indirect_sources.not_integrated')),
                'status_label' => (string) ($row['status_label'] ?? '-'),
                'status_color' => (string) ($row['status_color'] ?? 'gray'),
                'detail' => (string) ($row['detail'] ?? '-'),
            ];
        }

        // Section 14: Evaluasi dan Rencana Tindak Lanjut (10-column worksheet + 1 blank fillable row)
        $evaluationWorksheetRows = [];
        $cplRows = (array) ($detail['capaian_cpl']['cpl_rows'] ?? []);
        $seq = 1;
        foreach ($cplRows as $cplRow) {
            if (($cplRow['status_color'] ?? '') === 'danger') {
                $evaluationWorksheetRows[] = [
                    'no' => (string) $seq++,
                    'item' => sprintf('%s — %s', (string) ($cplRow['code'] ?? '-'), (string) ($cplRow['description'] ?? '-')),
                    'target' => (string) ($cplRow['target_display'] ?? '-'),
                    'attainment' => (string) ($cplRow['attainment_display'] ?? '-'),
                    'root_cause' => '',
                    'action_plan' => '',
                    'pic' => '',
                    'timeline' => '',
                    'resources' => '',
                    'status_notes' => '',
                ];
            }
        }
        if ($evaluationWorksheetRows === []) {
            $evaluationWorksheetRows[] = [
                'no' => '1',
                'item' => '',
                'target' => '',
                'attainment' => '',
                'root_cause' => '',
                'action_plan' => '',
                'pic' => '',
                'timeline' => '',
                'resources' => '',
                'status_notes' => '',
            ];
        }

        // Section 15: Appendices A..E payloads
        $appendices = $this->buildReportAppendicesData($curriculum, $detail, $metrics);

        $backUrl = CurriculumObeMonitoringPage::getUrl([], panel: 'academic');

        return [
            'found' => true,
            'title' => __('curriculum_obe.report.document_title'),
            'subtitle' => __('curriculum_obe.report.subtitle_format', [
                'program' => $programDisplay,
                'year' => (string) $curriculum->curriculum_year,
            ]),
            'back_url' => $backUrl,
            'kop' => $kop,
            'institution_name' => $institutionName,
            'prepared_by' => $preparedBy,
            'prepared_at' => $preparedAt,
            'meta' => [
                'program_code' => $programCode,
                'obe_status' => (string) $detail['obe_label'],
                'obe_stage' => sprintf('%s (%s)', (string) $detail['stage_label'], (string) $detail['readiness_formatted']),
                'data_state' => $dataStateLabel,
                'printed_at' => $preparedAt,
            ],
            'detail' => $detail,
            'summary_kpis' => $summaryKpis,
            'readiness_svg' => $readinessSvg,
            'component_svg' => $componentSvg,
            'indirect_table_rows' => $indirectTableRows,
            'evaluation_worksheet_rows' => $evaluationWorksheetRows,
            'appendix_bullets' => [
                __('curriculum_obe.report.appendices.bullet_a'),
                __('curriculum_obe.report.appendices.bullet_b'),
                __('curriculum_obe.report.appendices.bullet_c'),
                __('curriculum_obe.report.appendices.bullet_d'),
                __('curriculum_obe.report.appendices.bullet_e'),
            ],
            'appendices' => $appendices,
            'footer_prepared_line' => __('curriculum_obe.report.footer_prepared', [
                'user' => $preparedBy,
                'time' => $preparedAt,
            ]),
            'footer_source_line' => __('curriculum_obe.report.footer_source', [
                'institution' => $institutionName,
            ]),
        ];
    }

    /**
     * Build the 100% view-ready institutional/filtered overview A4 landscape report payload
     * for GET /academic/monitoring-kurikulumcetak (when ?curriculum is NOT present).
     * Reuses latest CurriculumObeSnapshot/CurriculumObeSnapshotItem when available with live buildRowMetrics fallback.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildPrintableOverviewReportData(array $filters, ?int $userId = null, ?string $userName = null): array
    {
        $unitKey = $this->stringifyEnumOrScalar($filters['unit_key'] ?? null);
        $yearFilter = $this->stringifyEnumOrScalar($filters['curriculum_year'] ?? null);
        $educationLevelId = is_numeric($filters['education_level_id'] ?? null)
            ? (int) $filters['education_level_id']
            : null;
        $statusFilter = $this->stringifyEnumOrScalar($filters['status'] ?? null);

        $kop = $this->resolveKopHeader();
        $institutionName = (string) ($kop['institution_name'] ?? config('app.name'));
        $addressParts = array_filter([
            trim((string) ($kop['address'] ?? '')),
            trim((string) ($kop['contact'] ?? '')),
        ]);
        $institutionAddressLine = implode(' · ', $addressParts);
        $institutionLogoUrl = filled($kop['logo_src'] ?? null) ? (string) $kop['logo_src'] : null;

        $unitOptions = $this->getUnitFilterOptions();
        $rawUnitLabel = trim((string) ($unitOptions[$unitKey] ?? ''));
        $scopeLabel = $rawUnitLabel !== ''
            ? ltrim($rawUnitLabel, " \t\n\r\0\x0B\xC2\xA0-—•·")
            : $institutionName;

        $filterBadges = [];
        if ($yearFilter !== '') {
            $filterBadges[] = __('curriculum_obe.overview_report.filter_year', ['year' => $yearFilter]);
        }
        if ($educationLevelId !== null) {
            $levelOptions = $this->getEducationLevelOptions();
            if (isset($levelOptions[$educationLevelId])) {
                $filterBadges[] = __('curriculum_obe.overview_report.filter_level', ['level' => $levelOptions[$educationLevelId]]);
            }
        }
        if ($statusFilter !== '') {
            $statusOptions = $this->getStatusFilterOptions();
            if (isset($statusOptions[$statusFilter])) {
                $filterBadges[] = __('curriculum_obe.overview_report.filter_status', ['status' => $statusOptions[$statusFilter]]);
            }
        }

        $subtitle = $filterBadges !== []
            ? __('curriculum_obe.overview_report.subtitle_format', [
                'scope' => $scopeLabel,
                'filters' => implode(' · ', $filterBadges),
            ])
            : __('curriculum_obe.overview_report.subtitle_scope_only', ['scope' => $scopeLabel]);

        $authUser = Auth::user();
        $preparedBy = filled($userName)
            ? (string) $userName
            : ($authUser instanceof User
                ? (string) $authUser->name
                : (string) ($kop['printed_by'] ?? __('curriculum_obe.system_user')));
        $printedAt = $this->formatIndonesianTimestamp(Carbon::now());

        $latestSnapshot = $this->getLatestSnapshot();
        $snapshotTimestamp = $latestSnapshot?->computed_at instanceof Carbon
            ? $this->formatIndonesianTimestamp($latestSnapshot->computed_at)
            : $printedAt;
        $dataTimestamp = __('curriculum_obe.banner.data_as_of', ['timestamp' => $snapshotTimestamp]);

        $snapshotItems = collect();
        if ($latestSnapshot instanceof CurriculumObeSnapshot && Schema::hasTable('curriculum_obe_snapshot_items')) {
            $snapshotItems = CurriculumObeSnapshotItem::query()
                ->where('curriculum_obe_snapshot_id', $latestSnapshot->getKey())
                ->get()
                ->keyBy('study_program_curriculum_id');
        }

        $scopedPrograms = $this->resolveScopedStudyPrograms(
            unitKey: $unitKey,
            educationLevelId: $educationLevelId,
        );
        $totalProdiCount = $scopedPrograms->count();
        $scopedProgramIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $existingProdiWithCurriculum = ($scopedProgramIds !== [] && Schema::hasTable('study_program_curricula'))
            ? StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->whereIn('study_program_id', $scopedProgramIds)
                ->when($yearFilter !== '', static fn ($q) => $q->where('curriculum_year', $yearFilter))
                ->distinct()
                ->pluck('study_program_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $noFacultyLabel = __('curriculum_obe.table.no_faculty');

        // Seed faculty buckets from all scoped study programs so prodi without curricula are counted accurately.
        $facultyBuckets = [];
        $prodiWithoutCurriculumCount = 0;
        foreach ($scopedPrograms as $program) {
            $pid = (int) $program->getKey();
            $facultyName = trim((string) ($program->faculty?->name ?? ''));
            if ($facultyName === '') {
                $facultyName = $noFacultyLabel;
            }

            if (! isset($facultyBuckets[$facultyName])) {
                $facultyBuckets[$facultyName] = [
                    'faculty_name' => $facultyName,
                    'prodi_ids' => [],
                    'obe_curricula_count' => 0,
                    'obe_readiness_sum' => 0.0,
                    'ready_count' => 0,
                    'not_ready_count' => 0,
                    'without_curriculum_count' => 0,
                ];
            }

            $facultyBuckets[$facultyName]['prodi_ids'][$pid] = true;
            if (! isset($existingProdiWithCurriculum[$pid])) {
                $facultyBuckets[$facultyName]['without_curriculum_count']++;
                $prodiWithoutCurriculumCount++;
            }
        }

        $candidateCurricula = (Schema::hasTable('study_program_curricula') && Schema::hasTable('ref_study_programs'))
            ? $this->buildBaseCurriculumQuery($filters)
                ->orderBy('faculty_group_name', 'asc')
                ->orderBy('prodi_sort_name', 'asc')
                ->orderBy('study_program_curricula.curriculum_year', 'desc')
                ->get()
            : collect();

        $obeCurriculaCount = 0;
        $obeReadyCount = 0;
        $obeNotReadyCount = 0;
        $nonObeCount = 0;
        $obeReadinessSum = 0.0;
        $obeProgramIds = [];
        $priorityCurricula = [];
        $appendixGroupsRaw = [];
        $totalCurriculumRows = 0;

        foreach ($candidateCurricula as $curriculum) {
            $cid = (int) $curriculum->getKey();
            $snapshotItem = $snapshotItems->get($cid);
            $metrics = ($snapshotItem instanceof CurriculumObeSnapshotItem && is_array($snapshotItem->row_metrics) && $snapshotItem->row_metrics !== [])
                ? $snapshotItem->row_metrics
                : $this->buildRowMetrics($curriculum);

            if ($statusFilter !== '' && ! $this->matchesStatusFilter($metrics, $statusFilter)) {
                continue;
            }

            $totalCurriculumRows++;
            $pid = (int) $curriculum->study_program_id;
            $program = $curriculum->studyProgram;
            $programHeadline = $this->formatProgramHeadline($program);
            $prodiSortName = (string) ($curriculum->getAttribute('prodi_sort_name') ?: ($program?->name ?? $programHeadline));
            $curriculumYear = (string) $curriculum->curriculum_year;
            $facultyName = trim((string) ($curriculum->getAttribute('faculty_group_name') ?: ($program?->faculty?->name ?? '')));
            if ($facultyName === '') {
                $facultyName = $noFacultyLabel;
            }

            if (! isset($facultyBuckets[$facultyName])) {
                $facultyBuckets[$facultyName] = [
                    'faculty_name' => $facultyName,
                    'prodi_ids' => [],
                    'obe_curricula_count' => 0,
                    'obe_readiness_sum' => 0.0,
                    'ready_count' => 0,
                    'not_ready_count' => 0,
                    'without_curriculum_count' => 0,
                ];
            }
            $facultyBuckets[$facultyName]['prodi_ids'][$pid] = true;

            $isObe = (bool) ($metrics['is_obe'] ?? false);
            $designScore = (float) ($metrics['design_score'] ?? 0.0);
            $assessmentScore = (float) ($metrics['assessment_score'] ?? 0.0);
            $readinessScore = (float) ($metrics['readiness_score'] ?? 0.0);
            $stageLabel = $this->resolveOverviewStageLabel($metrics);
            $designColor = $this->resolvePercentageColor($designScore);
            $assessmentColor = $this->resolvePercentageColor($assessmentScore);
            $readinessColor = $this->resolvePercentageColor($readinessScore);
            $nextActionLabel = (string) ($metrics['next_action_primary'] ?? __('curriculum_obe.next_actions.design_obe'));

            if ($isObe) {
                $obeCurriculaCount++;
                $obeReadinessSum += $readinessScore;
                $obeProgramIds[$pid] = true;
                $facultyBuckets[$facultyName]['obe_curricula_count']++;
                $facultyBuckets[$facultyName]['obe_readiness_sum'] += $readinessScore;

                if ($readinessScore >= 80.0) {
                    $obeReadyCount++;
                    $facultyBuckets[$facultyName]['ready_count']++;
                } else {
                    $obeNotReadyCount++;
                    $facultyBuckets[$facultyName]['not_ready_count']++;
                    $priorityCurricula[] = [
                        'program_name' => $programHeadline,
                        'prodi_sort_name' => $prodiSortName,
                        'faculty_name' => $facultyName,
                        'curriculum_year' => $curriculumYear,
                        'stage_label' => $stageLabel,
                        'design_pct_label' => $this->formatPercent($designScore),
                        'design_color' => $designColor,
                        'assessment_pct_label' => $this->formatPercent($assessmentScore),
                        'assessment_color' => $assessmentColor,
                        'readiness_score' => $readinessScore,
                        'readiness_pct_label' => $this->formatPercent($readinessScore),
                        'readiness_color' => $readinessColor,
                        'next_action_label' => $nextActionLabel,
                    ];
                }
            } else {
                $nonObeCount++;
            }

            [$cplAchievedLabel, $studentsAchievedLabel] = $this->resolveOverviewAttainmentLabels($curriculum, $metrics);

            if (! isset($appendixGroupsRaw[$facultyName])) {
                $appendixGroupsRaw[$facultyName] = [
                    'faculty_name' => $facultyName,
                    'prodi_ids' => [],
                    'rows' => [],
                ];
            }
            $appendixGroupsRaw[$facultyName]['prodi_ids'][$pid] = true;
            $appendixGroupsRaw[$facultyName]['rows'][] = [
                'prodi_sort_name' => $prodiSortName,
                'program_name' => $programHeadline,
                'curriculum_year' => $curriculumYear,
                'status_label' => $isObe ? __('curriculum_obe.statuses.obe') : __('curriculum_obe.statuses.non_obe'),
                'is_obe' => $isObe,
                'stage_label' => $stageLabel,
                'pl_count' => (int) ($metrics['pl_count'] ?? 0),
                'cpl_to_pl_label' => sprintf(
                    '%d/%d',
                    (int) ($metrics['cpl_to_pl_mapped'] ?? 0),
                    (int) ($metrics['cpl_count'] ?? 0),
                ),
                'mandatory_mk_label' => sprintf(
                    '%d/%d',
                    (int) ($metrics['mandatory_mk_count'] ?? 0),
                    (int) ($metrics['total_mk_count'] ?? 0),
                ),
                'design_pct_label' => $this->formatPercent($designScore),
                'design_color' => $designColor,
                'assessment_pct_label' => $this->formatPercent($assessmentScore),
                'assessment_color' => $assessmentColor,
                'readiness_pct_label' => $this->formatPercent($readinessScore),
                'readiness_color' => $readinessColor,
                'cpl_achieved_label' => $cplAchievedLabel,
                'students_achieved_label' => $studentsAchievedLabel,
                'next_action_label' => $nextActionLabel,
            ];
        }

        // Section 1: Ringkasan Eksekutif
        $avgReadiness = $obeCurriculaCount > 0
            ? round($obeReadinessSum / $obeCurriculaCount, 1)
            : 0.0;
        $avgReadinessPct = $this->formatPercent($avgReadiness);
        $obeProdiCount = count($obeProgramIds);
        $obeProdiLabel = __('curriculum_obe.overview_report.kpis.obe_prodi_value', [
            'obe' => $obeProdiCount,
            'total' => $totalProdiCount,
        ]);

        $currentConditions = [];
        if ($obeCurriculaCount === 0) {
            $currentConditions[] = __('curriculum_obe.overview_report.condition_no_obe', [
                'non_obe' => $nonObeCount,
            ]);
        } else {
            $currentConditions[] = __('curriculum_obe.overview_report.condition_with_obe', [
                'obe' => $obeCurriculaCount,
                'ready' => $obeReadyCount,
                'not_ready' => $obeNotReadyCount,
                'non_obe' => $nonObeCount,
            ]);
        }
        $currentConditions[] = __('curriculum_obe.overview_report.condition_prodi_obe', [
            'obe_prodi' => $obeProdiCount,
            'total_prodi' => $totalProdiCount,
        ]);
        if ($prodiWithoutCurriculumCount > 0) {
            $currentConditions[] = __('curriculum_obe.overview_report.condition_without_curriculum', [
                'count' => $prodiWithoutCurriculumCount,
            ]);
        }

        $kpiBoxes = [
            [
                'label' => __('curriculum_obe.overview_report.kpis.avg_readiness'),
                'value' => $avgReadinessPct,
                'sub' => __('curriculum_obe.overview_report.kpis.avg_readiness_sub'),
                'accent' => '#0E4D82',
            ],
            [
                'label' => __('curriculum_obe.overview_report.kpis.obe_prodi'),
                'value' => $obeProdiLabel,
                'sub' => __('curriculum_obe.overview_report.kpis.obe_prodi_sub'),
                'accent' => '#0284C7',
            ],
            [
                'label' => __('curriculum_obe.overview_report.kpis.obe_ready'),
                'value' => (string) $obeReadyCount,
                'sub' => __('curriculum_obe.overview_report.kpis.obe_ready_sub'),
                'accent' => '#15803D',
            ],
            [
                'label' => __('curriculum_obe.overview_report.kpis.obe_not_ready'),
                'value' => (string) $obeNotReadyCount,
                'sub' => __('curriculum_obe.overview_report.kpis.obe_not_ready_sub'),
                'accent' => '#B45309',
            ],
            [
                'label' => __('curriculum_obe.overview_report.kpis.non_obe'),
                'value' => (string) $nonObeCount,
                'sub' => __('curriculum_obe.overview_report.kpis.non_obe_sub'),
                'accent' => '#475569',
            ],
            [
                'label' => __('curriculum_obe.overview_report.kpis.without_curriculum'),
                'value' => (string) $prodiWithoutCurriculumCount,
                'sub' => __('curriculum_obe.overview_report.kpis.without_curriculum_sub'),
                'accent' => $prodiWithoutCurriculumCount > 0 ? '#DC2626' : '#64748B',
            ],
        ];

        // Section 2: Rekap per Fakultas (sorted alphabetically by faculty_name ASC)
        ksort($facultyBuckets, SORT_NATURAL | SORT_FLAG_CASE);
        $facultyRows = [];
        $totalFacultyProdi = 0;
        foreach ($facultyBuckets as $bucket) {
            $fProdiCount = count($bucket['prodi_ids']);
            $totalFacultyProdi += $fProdiCount;
            $fObeCount = (int) $bucket['obe_curricula_count'];
            $fAvgLabel = $fObeCount > 0
                ? $this->formatPercent(round($bucket['obe_readiness_sum'] / $fObeCount, 1))
                : '-';

            $facultyRows[] = [
                'faculty_name' => $bucket['faculty_name'],
                'prodi_count' => $fProdiCount,
                'obe_curricula_count' => $fObeCount,
                'avg_readiness_label' => $fAvgLabel,
                'ready_count' => (int) $bucket['ready_count'],
                'not_ready_count' => (int) $bucket['not_ready_count'],
                'without_curriculum_count' => (int) $bucket['without_curriculum_count'],
            ];
        }

        $facultyTotals = [
            'label' => __('curriculum_obe.overview_report.faculty_total_label'),
            'prodi_count' => $totalFacultyProdi,
            'obe_curricula_count' => $obeCurriculaCount,
            'avg_readiness_label' => $obeCurriculaCount > 0 ? $avgReadinessPct : '-',
            'ready_count' => $obeReadyCount,
            'not_ready_count' => $obeNotReadyCount,
            'without_curriculum_count' => $prodiWithoutCurriculumCount,
        ];

        // Section 3: Kurikulum OBE yang Perlu Didahulukan (ascending by readiness_score)
        usort($priorityCurricula, static function (array $a, array $b): int {
            $scoreCmp = $a['readiness_score'] <=> $b['readiness_score'];
            if ($scoreCmp !== 0) {
                return $scoreCmp;
            }

            $facCmp = strcasecmp($a['faculty_name'], $b['faculty_name']);
            if ($facCmp !== 0) {
                return $facCmp;
            }

            $progCmp = strcasecmp($a['prodi_sort_name'], $b['prodi_sort_name']);
            if ($progCmp !== 0) {
                return $progCmp;
            }

            return strcmp($b['curriculum_year'], $a['curriculum_year']);
        });

        $priorityEmptyMessage = $obeCurriculaCount === 0
            ? __('curriculum_obe.overview_report.priority_empty_no_obe')
            : __('curriculum_obe.overview_report.priority_empty_all_ready');

        // Lampiran A: Grouped by faculty (faculty_name ASC, prodi_name ASC, year DESC)
        ksort($appendixGroupsRaw, SORT_NATURAL | SORT_FLAG_CASE);
        $appendixAGroups = [];
        foreach ($appendixGroupsRaw as $group) {
            $rows = $group['rows'];
            usort($rows, static function (array $a, array $b): int {
                $nameCmp = strcasecmp($a['prodi_sort_name'], $b['prodi_sort_name']);
                if ($nameCmp !== 0) {
                    return $nameCmp;
                }

                return strcmp($b['curriculum_year'], $a['curriculum_year']);
            });

            $cleanRows = array_map(static function (array $r): array {
                unset($r['prodi_sort_name']);

                return $r;
            }, $rows);

            $fProdiCount = count($group['prodi_ids']);
            $appendixAGroups[] = [
                'faculty_name' => $group['faculty_name'],
                'prodi_count' => $fProdiCount,
                'banner_label' => __('curriculum_obe.overview_report.appendix_a_faculty_banner', [
                    'faculty' => $group['faculty_name'],
                    'count' => $fProdiCount,
                ]),
                'rows' => $cleanRows,
            ];
        }

        // Lampiran B: Exact 3 bullets + 5-row Tahap OBE / Syarat table
        $appendixBBullets = [
            __('curriculum_obe.overview_report.appendix_b_bullets.0'),
            __('curriculum_obe.overview_report.appendix_b_bullets.1'),
            __('curriculum_obe.overview_report.appendix_b_bullets.2'),
        ];

        $stageCriteria = [
            [
                'stage' => __('curriculum_obe.overview_report.stages.not_started'),
                'criteria' => __('curriculum_obe.overview_report.appendix_b_criteria.not_started'),
            ],
            [
                'stage' => __('curriculum_obe.overview_report.stages.design'),
                'criteria' => __('curriculum_obe.overview_report.appendix_b_criteria.design'),
            ],
            [
                'stage' => __('curriculum_obe.overview_report.stages.mapping'),
                'criteria' => __('curriculum_obe.overview_report.appendix_b_criteria.mapping'),
            ],
            [
                'stage' => __('curriculum_obe.overview_report.stages.implementation'),
                'criteria' => __('curriculum_obe.overview_report.appendix_b_criteria.implementation'),
            ],
            [
                'stage' => __('curriculum_obe.overview_report.stages.evaluation'),
                'criteria' => __('curriculum_obe.overview_report.appendix_b_criteria.evaluation'),
            ],
        ];

        $queryParams = array_filter([
            'unit_key' => $unitKey !== '' ? $unitKey : null,
            'curriculum_year' => $yearFilter !== '' ? $yearFilter : null,
            'education_level_id' => $educationLevelId,
            'status' => $statusFilter !== '' ? $statusFilter : null,
        ], static fn (mixed $v): bool => filled($v));

        return [
            'title' => __('curriculum_obe.overview_report.document_title'),
            'subtitle' => $subtitle,
            'back_url' => CurriculumObeMonitoringPage::getUrl($queryParams, panel: 'academic'),
            'kop' => $kop,
            'institution_name' => $institutionName,
            'institution_address_line' => $institutionAddressLine,
            'institution_logo_url' => $institutionLogoUrl,
            'scope_label' => $scopeLabel,
            'prodi_count' => $totalProdiCount,
            'prodi_count_label' => __('curriculum_obe.overview_report.meta.prodi_count_value', ['count' => $totalProdiCount]),
            'data_timestamp' => $dataTimestamp,
            'printed_at' => $printedAt,
            'prepared_by' => $preparedBy,

            'executive_summary' => [
                'avg_readiness_pct' => $avgReadinessPct,
                'obe_prodi_label' => $obeProdiLabel,
                'obe_ready_count' => $obeReadyCount,
                'obe_not_ready_count' => $obeNotReadyCount,
                'non_obe_count' => $nonObeCount,
                'prodi_without_curriculum_count' => $prodiWithoutCurriculumCount,
                'kpi_boxes' => $kpiBoxes,
                'current_conditions' => $currentConditions,
            ],

            'faculty_rows' => $facultyRows,
            'faculty_totals' => $facultyTotals,

            'priority_curricula' => $priorityCurricula,
            'priority_empty_message' => $priorityEmptyMessage,

            'total_curriculum_rows' => $totalCurriculumRows,
            'supporting_bullets' => [
                __('curriculum_obe.overview_report.supporting_bullet_a', ['count' => $totalCurriculumRows]),
                __('curriculum_obe.overview_report.supporting_bullet_b'),
            ],

            'appendix_a_groups' => $appendixAGroups,
            'appendix_b_bullets' => $appendixBBullets,
            'stage_criteria' => $stageCriteria,

            'footer_prepared_line' => __('curriculum_obe.report.footer_prepared', [
                'user' => $preparedBy,
                'time' => $printedAt,
            ]),
            'footer_source_line' => __('curriculum_obe.report.footer_source', [
                'institution' => $institutionName,
            ]),
        ];
    }

    /**
     * Resolve the 5-stage OBE label for Lampiran A matching Lampiran B criteria verbatim.
     *
     * @param  array<string, mixed>  $metrics
     */
    public function resolveOverviewStageLabel(array $metrics): string
    {
        $cplCount = (int) ($metrics['cpl_count'] ?? 0);
        if ($cplCount === 0) {
            return __('curriculum_obe.overview_report.stages.not_started');
        }

        $cplToMandatoryMk = (int) ($metrics['cpl_to_mandatory_mk_mapped'] ?? 0);
        if ($cplToMandatoryMk === 0) {
            return __('curriculum_obe.overview_report.stages.design');
        }

        $designScore = (float) ($metrics['design_score'] ?? 0.0);
        $hasCplScore = ($metrics['cpl_attainment_score'] ?? null) !== null;
        if ($designScore < 80.0 || ! $hasCplScore) {
            return __('curriculum_obe.overview_report.stages.mapping');
        }

        $assessmentScore = (float) ($metrics['assessment_score'] ?? 0.0);
        $cplTargeted = (int) ($metrics['cpl_targeted'] ?? 0);
        if ($assessmentScore >= 80.0 && $cplTargeted >= $cplCount) {
            return __('curriculum_obe.overview_report.stages.evaluation');
        }

        return __('curriculum_obe.overview_report.stages.implementation');
    }

    /**
     * Compute formatted CPL Tercapai and Mhs Tercapai labels for Lampiran A rows without N+1 when unmeasured.
     *
     * @param  array<string, mixed>  $metrics
     * @return array{0: string, 1: string}
     */
    public function resolveOverviewAttainmentLabels(StudyProgramCurriculum $curriculum, array $metrics): array
    {
        if (($metrics['cpl_attainment_score'] ?? null) === null || ! Schema::hasTable('student_cpl_scores') || ! Schema::hasTable('study_program_cpls')) {
            return ['-', '-'];
        }

        $cpls = StudyProgramCpl::query()
            ->where('study_program_id', (int) $curriculum->study_program_id)
            ->where('curriculum_year', trim((string) $curriculum->curriculum_year))
            ->get();

        if ($cpls->isEmpty()) {
            return ['-', '-'];
        }

        $cplIds = $cpls->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $hasDirectTarget = Schema::hasColumn('study_program_cpls', 'target_score');
        $universityTargets = [];
        if (Schema::hasTable('university_cpls') && Schema::hasColumn('university_cpls', 'target_score')) {
            $univIds = $cpls->pluck('university_cpl_id')->filter()->unique()->all();
            if ($univIds !== []) {
                $universityTargets = DB::table('university_cpls')
                    ->whereIn('id', $univIds)
                    ->where('target_score', '>', 0)
                    ->pluck('target_score', 'id')
                    ->all();
            }
        }

        $cplTargets = [];
        foreach ($cpls as $cpl) {
            $cid = (int) $cpl->getKey();
            $directVal = $hasDirectTarget ? (float) ($cpl->getAttribute('target_score') ?? 0) : 0.0;
            $target = $directVal > 0
                ? $directVal
                : (float) ($cpl->university_cpl_id !== null ? ($universityTargets[$cpl->university_cpl_id] ?? 0.0) : 0.0);
            if ($target > 0) {
                $cplTargets[$cid] = $target;
            }
        }

        if ($cplTargets === []) {
            return ['-', '-'];
        }

        $scores = DB::table('student_cpl_scores')
            ->whereIn('study_program_cpl_id', $cplIds)
            ->get(['student_id', 'study_program_cpl_id', 'score']);

        if ($scores->isEmpty()) {
            return ['-', '-'];
        }

        $scoresByCpl = $scores->groupBy('study_program_cpl_id');
        $achievedCount = 0;
        foreach ($cplTargets as $cid => $target) {
            $group = $scoresByCpl->get($cid, collect());
            if ($group->isNotEmpty() && round((float) $group->avg('score'), 1) >= $target) {
                $achievedCount++;
            }
        }

        $scoresByStudent = $scores->groupBy('student_id');
        $passedAllCount = 0;
        $totalStudents = $scoresByStudent->count();
        foreach ($scoresByStudent as $studentRows) {
            $scoreMap = [];
            foreach ($studentRows as $r) {
                $scoreMap[(int) $r->study_program_cpl_id] = (float) ($r->score ?? 0);
            }
            $allMet = true;
            foreach ($cplTargets as $cid => $target) {
                if (! isset($scoreMap[$cid]) || $scoreMap[$cid] < $target) {
                    $allMet = false;
                    break;
                }
            }
            if ($allMet) {
                $passedAllCount++;
            }
        }

        $cplAchievedLabel = sprintf('%d/%d', $achievedCount, count($cplTargets));
        $studentsAchievedLabel = $totalStudents > 0
            ? $this->formatPercent(round(($passedAllCount / $totalStudents) * 100.0, 1))
            : '-';

        return [$cplAchievedLabel, $studentsAchievedLabel];
    }

    /**
     * Build pure-SVG vertical bar chart geometry for Section 3 (Kesiapan OBE per Semester with 80% dashed line).
     *
     * @param  array<string, mixed>  $perSemester
     * @return array<string, mixed>
     */
    public function buildPerSemesterReadinessSvgData(array $perSemester): array
    {
        $chart = (array) ($perSemester['semester_chart'] ?? []);
        $labels = array_values((array) ($chart['labels'] ?? []));
        $values = array_values((array) ($chart['readiness_values'] ?? []));
        $runningFlags = array_values((array) ($chart['is_running_flags'] ?? []));

        if ($labels === []) {
            $labels = [__('curriculum_obe.modal.per_semester.semester_short', ['number' => 1])];
            $values = [0.0];
            $runningFlags = [false];
        }

        $plotLeft = 40;
        $plotRight = 446;
        $plotTop = 22;
        $plotBottom = 176;
        $plotWidth = $plotRight - $plotLeft;
        $plotHeight = $plotBottom - $plotTop;

        $gridLines = [];
        foreach ([0, 20, 40, 60, 80, 100] as $pct) {
            $y = round($plotBottom - (($pct / 100.0) * $plotHeight), 1);
            $gridLines[] = [
                'pct' => $pct,
                'label' => $pct.'%',
                'y' => $y,
            ];
        }

        $thresholdY = round($plotBottom - (0.8 * $plotHeight), 1);
        $count = count($labels);
        $slotWidth = $plotWidth / max(1, $count);
        $barWidth = round(min(32.0, max(12.0, $slotWidth * 0.56)), 1);

        $bars = [];
        foreach ($labels as $idx => $label) {
            $val = max(0.0, min(100.0, (float) ($values[$idx] ?? 0.0)));
            $isRunning = (bool) ($runningFlags[$idx] ?? false);
            $centerX = $plotLeft + ($slotWidth * ($idx + 0.5));
            $barX = round($centerX - ($barWidth / 2.0), 1);
            $barHeight = round(($val / 100.0) * $plotHeight, 1);
            $barY = round($plotBottom - $barHeight, 1);

            $bars[] = [
                'label' => (string) $label,
                'value_label' => $this->formatPercent($val),
                'x' => $barX,
                'y' => $barY,
                'width' => $barWidth,
                'height' => max(1.0, $barHeight),
                'center_x' => round($centerX, 1),
                'value_y' => round(max($plotTop + 9, $barY - 4), 1),
                'label_y' => $plotBottom + 14,
                'fill' => $isRunning ? '#0E4D82' : '#94A3B8',
            ];
        }

        return [
            'view_box' => '0 0 460 205',
            'plot_left' => $plotLeft,
            'plot_right' => $plotRight,
            'plot_top' => $plotTop,
            'plot_bottom' => $plotBottom,
            'threshold_y' => $thresholdY,
            'grid_lines' => $gridLines,
            'bars' => $bars,
        ];
    }

    /**
     * Build pure-SVG horizontal bar chart geometry for Section 3 (Kelengkapan Komponen OBE — semua MK).
     *
     * @param  array<string, mixed>  $perSemester
     * @return array<string, mixed>
     */
    public function buildComponentCompletenessSvgData(array $perSemester): array
    {
        $items = (array) ($perSemester['component_items'] ?? []);

        if ($items === []) {
            $chart = (array) ($perSemester['component_chart'] ?? []);
            $labels = array_values((array) ($chart['labels'] ?? []));
            $values = array_values((array) ($chart['values'] ?? []));
            foreach ($labels as $idx => $label) {
                $pct = (float) ($values[$idx] ?? 0.0);
                $items[] = [
                    'label' => (string) $label,
                    'done' => 0,
                    'total' => 0,
                    'pct' => $pct,
                    'display_label' => sprintf('%s (0/0)', $this->formatPercent($pct)),
                ];
            }
        }

        $barLeft = 112;
        $barMaxWidth = 238;
        $rowHeight = 32;
        $topOffset = 22;

        $rows = [];
        foreach ($items as $idx => $item) {
            $pct = max(0.0, min(100.0, (float) ($item['pct'] ?? 0.0)));
            $y = $topOffset + ($idx * $rowHeight);
            $fillWidth = round(($pct / 100.0) * $barMaxWidth, 1);

            $rows[] = [
                'label' => (string) ($item['label'] ?? '-'),
                'display_label' => (string) ($item['display_label'] ?? sprintf('%s (0/0)', $this->formatPercent($pct))),
                'y' => $y,
                'text_y' => $y + 12,
                'bar_x' => $barLeft,
                'bar_y' => $y + 2,
                'track_width' => $barMaxWidth,
                'fill_width' => $fillWidth,
                'value_x' => $barLeft + $barMaxWidth + 8,
            ];
        }

        $height = max(180, $topOffset + (count($rows) * $rowHeight) + 18);

        return [
            'view_box' => '0 0 460 '.$height,
            'rows' => $rows,
        ];
    }

    /**
     * Build Appendices A through E payloads for the 15-section A4 landscape print report.
     *
     * @param  array<string, mixed>  $detail
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    public function buildReportAppendicesData(StudyProgramCurriculum $curriculum, array $detail, array $metrics): array
    {
        $curriculumId = (int) $curriculum->getKey();
        $studyProgramId = (int) $curriculum->study_program_id;
        $curriculumYear = trim((string) $curriculum->curriculum_year);

        // Appendix C: Daftar PL & CPL
        $plList = Schema::hasTable('study_program_graduate_profiles')
            ? StudyProgramGraduateProfile::query()
                ->where('study_program_curriculum_id', $curriculumId)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get(['code', 'name', 'description'])
                ->map(static fn (StudyProgramGraduateProfile $pl): array => [
                    'code' => (string) $pl->code,
                    'name' => (string) ($pl->name ?: '-'),
                    'description' => (string) ($pl->description ?: '-'),
                ])
                ->all()
            : [];

        $cplList = Schema::hasTable('study_program_cpls')
            ? StudyProgramCpl::query()
                ->where('study_program_id', $studyProgramId)
                ->where('curriculum_year', $curriculumYear)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get(['code', 'description_id', 'description_en'])
                ->map(static fn (StudyProgramCpl $cpl): array => [
                    'code' => (string) $cpl->code,
                    'description_id' => (string) ($cpl->description_id ?: '-'),
                    'description_en' => (string) ($cpl->description_en ?: '-'),
                ])
                ->all()
            : [];

        // Appendix D: Daftar Mata Kuliah Aktif dalam Kurikulum
        $courseList = [];
        if (Schema::hasTable('study_program_curriculum_courses')) {
            $items = StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculumId)
                ->where('is_active', true)
                ->with('course:id,code,name,credits,total_credits')
                ->orderBy('semester')
                ->orderBy('id')
                ->get();

            $courseIds = $items->pluck('course_id')->unique()->all();
            $cplCounts = ($courseIds !== [] && Schema::hasTable('course_cpl_mappings'))
                ? CourseCplMapping::query()
                    ->whereIn('course_id', $courseIds)
                    ->selectRaw('course_id, COUNT(*) as cnt')
                    ->groupBy('course_id')
                    ->pluck('cnt', 'course_id')
                : collect();
            $cpmkCounts = ($courseIds !== [] && Schema::hasTable('course_cpmks'))
                ? CourseCpmk::query()
                    ->whereIn('course_id', $courseIds)
                    ->selectRaw('course_id, COUNT(*) as cnt')
                    ->groupBy('course_id')
                    ->pluck('cnt', 'course_id')
                : collect();
            $rpsSet = [];
            if ($courseIds !== [] && Schema::hasTable('course_rps')) {
                foreach (CourseRps::query()->whereIn('course_id', $courseIds)->pluck('course_id') as $cid) {
                    $rpsSet[(int) $cid] = true;
                }
            }

            foreach ($items as $idx => $item) {
                $cid = (int) $item->course_id;
                $sks = (float) ($item->course?->credits ?? 0);
                if ($sks <= 0) {
                    $sks = (float) ($item->course?->total_credits ?? 0);
                }
                $courseList[] = [
                    'no' => $idx + 1,
                    'semester' => (int) $item->semester,
                    'code' => (string) ($item->course?->code ?: '-'),
                    'name' => (string) ($item->course?->name ?: '-'),
                    'sks' => number_format($sks, 0, ',', '.'),
                    'type' => (bool) $item->is_mandatory
                        ? __('curriculum_obe.report.appendices.course_mandatory')
                        : __('curriculum_obe.report.appendices.course_elective'),
                    'cpl_count' => (int) ($cplCounts->get($cid) ?? 0),
                    'cpmk_count' => (int) ($cpmkCounts->get($cid) ?? 0),
                    'has_rps' => isset($rpsSet[$cid])
                        ? __('curriculum_obe.report.appendices.yes')
                        : __('curriculum_obe.report.appendices.no'),
                ];
            }
        }

        // Appendix E: Scoring Methodology & Stage Thresholds Reference
        $methodologyRows = [
            [
                'component' => __('curriculum_obe.modal.readiness.groups.design'),
                'weight' => '60%',
                'indicators' => __('curriculum_obe.report.appendices.method_design_desc'),
                'current' => (string) $metrics['design_formatted'],
            ],
            [
                'component' => __('curriculum_obe.modal.readiness.groups.assessment'),
                'weight' => '40%',
                'indicators' => __('curriculum_obe.report.appendices.method_assessment_desc'),
                'current' => (string) $metrics['assessment_formatted'],
            ],
            [
                'component' => __('curriculum_obe.modal.readiness.groups.sub_cpmk'),
                'weight' => __('curriculum_obe.modal.not_scored_badge'),
                'indicators' => __('curriculum_obe.report.appendices.method_sub_cpmk_desc'),
                'current' => '-',
            ],
        ];

        $stageLegend = [
            ['stage' => __('curriculum_obe.statuses.ready'), 'criteria' => __('curriculum_obe.report.appendices.stage_ready_desc')],
            ['stage' => __('curriculum_obe.statuses.implementation'), 'criteria' => __('curriculum_obe.report.appendices.stage_implementation_desc')],
            ['stage' => __('curriculum_obe.statuses.design'), 'criteria' => __('curriculum_obe.report.appendices.stage_design_desc')],
            ['stage' => __('curriculum_obe.statuses.not_started'), 'criteria' => __('curriculum_obe.report.appendices.stage_not_started_desc')],
        ];

        return [
            'a' => [
                'has_data' => (bool) ($detail['pengukuran_cpl']['has_data'] ?? false),
                'summary_rows' => (array) ($detail['pengukuran_cpl']['summary_rows'] ?? []),
                'student_matrix_headers' => (array) ($detail['pengukuran_cpl']['student_matrix_headers'] ?? []),
                'student_matrix_rows' => (array) ($detail['pengukuran_cpl']['student_matrix_rows'] ?? []),
                'empty_message' => (string) ($detail['pengukuran_cpl']['empty_message'] ?? ''),
            ],
            'b' => [
                'has_data' => (array) ($detail['pengukuran_cpl']['source_courses'] ?? []) !== [],
                'source_courses' => (array) ($detail['pengukuran_cpl']['source_courses'] ?? []),
                'empty_message' => (string) ($detail['pengukuran_cpl']['empty_message'] ?? ''),
            ],
            'c' => [
                'pl_list' => $plList,
                'cpl_list' => $cplList,
            ],
            'd' => [
                'courses' => $courseList,
            ],
            'e' => [
                'methodology_rows' => $methodologyRows,
                'stage_legend' => $stageLegend,
            ],
        ];
    }

    /**
     * Resolve institutional KOP header reusing AcademicClassReportService.
     *
     * @return array<string, mixed>
     */
    public function resolveKopHeader(): array
    {
        $reportService = $this->classReportService ?? app(AcademicClassReportService::class);

        return $reportService->buildKopHeader();
    }

    /**
     * Safely unwrap any PHP enum or scalar value to a plain string without direct enum casting.
     */
    public function stringifyEnumOrScalar(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value === null || is_array($value) || is_object($value)) {
            return '';
        }

        return (string) $value;
    }

    /**
     * Build hierarchical Unit Kerja filter options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->unitSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default University unit filter key.
     */
    public function resolveDefaultUnitKey(): string
    {
        $options = $this->getUnitFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : '';
    }

    /**
     * Build distinct curriculum year options ordered descending.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = collect();

        if (Schema::hasTable('study_program_curricula')) {
            $years = $years->merge(
                StudyProgramCurriculum::query()
                    ->withoutUnitScope()
                    ->whereNotNull('curriculum_year')
                    ->distinct()
                    ->pluck('curriculum_year'),
            );
        }

        if (Schema::hasTable('ref_curriculum_years')) {
            $years = $years->merge(
                RefCurriculumYear::query()
                    ->whereNotNull('year')
                    ->distinct()
                    ->pluck('year'),
            );
        }

        $sorted = $years
            ->map(static fn (mixed $v): string => trim((string) $v))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $options = [];
        foreach ($sorted as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Build selectable education level (Jenjang) options from ref_education_levels.
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        if (! Schema::hasTable('ref_education_levels')) {
            return [];
        }

        $usedDegreeCodes = Schema::hasTable('ref_study_programs')
            ? StudyProgram::query()
                ->withoutUnitScope()
                ->where('is_active', true)
                ->whereNotNull('degree_level')
                ->distinct()
                ->pluck('degree_level')
                ->map(static fn (mixed $v): string => strtoupper(trim((string) $v)))
                ->filter()
                ->all()
            : [];

        $levels = RefEducationLevel::query()
            ->when(
                $usedDegreeCodes !== [],
                static fn ($q) => $q->where(static function ($sub) use ($usedDegreeCodes): void {
                    $sub->where('is_higher_education', true)
                        ->orWhereIn(DB::raw('UPPER(code)'), $usedDegreeCodes);
                }),
                static fn ($q) => $q->where('is_higher_education', true),
            )
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        if ($levels->isEmpty()) {
            $levels = RefEducationLevel::query()->orderBy('sort_order')->orderBy('code')->get();
        }

        $options = [];
        foreach ($levels as $level) {
            $options[(int) $level->getKey()] = sprintf('%s - %s', $level->code, $level->name);
        }

        return $options;
    }

    /**
     * Build Status Kurikulum filter options (OBE, Non OBE, and 4 readiness stages).
     *
     * @return array<string, string>
     */
    public function getStatusFilterOptions(): array
    {
        return [
            self::STATUS_OBE => __('curriculum_obe.statuses.obe'),
            self::STATUS_NON_OBE => __('curriculum_obe.statuses.non_obe'),
            self::STAGE_NOT_STARTED => __('curriculum_obe.statuses.not_started'),
            self::STAGE_DESIGN => __('curriculum_obe.statuses.design'),
            self::STAGE_IMPLEMENTATION => __('curriculum_obe.statuses.implementation'),
            self::STAGE_READY => __('curriculum_obe.statuses.ready'),
        ];
    }

    /**
     * Build the SQLite + MySQL safe Eloquent query for the native Filament 5 grouped Table.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<StudyProgramCurriculum>
     */
    public function buildTableQuery(array $filters): Builder
    {
        if (! Schema::hasTable('study_program_curricula') || ! Schema::hasTable('ref_study_programs')) {
            return StudyProgramCurriculum::query()->withoutUnitScope()->whereRaw('1 = 0');
        }

        $query = $this->buildBaseCurriculumQuery($filters);

        $statusFilter = $this->stringifyEnumOrScalar($filters['status'] ?? null);
        if ($statusFilter !== '') {
            $matchingIds = [];
            $candidates = (clone $query)->get();

            foreach ($candidates as $curriculum) {
                $metrics = $this->buildRowMetrics($curriculum);
                if ($this->matchesStatusFilter($metrics, $statusFilter)) {
                    $matchingIds[] = (int) $curriculum->getKey();
                }
            }

            if ($matchingIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('study_program_curricula.id', $matchingIds);
            }
        }

        return $query
            ->orderBy('faculty_group_name', 'asc')
            ->orderBy('prodi_sort_name', 'asc')
            ->orderBy('study_program_curricula.curriculum_year', 'desc');
    }

    /**
     * Compute top-banner KPI summary stats for the active filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     avg_readiness_pct: string,
     *     obe_prodi_count: int,
     *     total_prodi_count: int,
     *     prodi_without_curriculum_count: int,
     *     data_timestamp: string,
     *     curriculum_count: int
     * }
     */
    public function buildSummaryStats(array $filters): array
    {
        $scopedPrograms = $this->resolveScopedStudyPrograms(
            unitKey: $this->stringifyEnumOrScalar($filters['unit_key'] ?? null),
            educationLevelId: is_numeric($filters['education_level_id'] ?? null)
                ? (int) $filters['education_level_id']
                : null,
        );

        $totalProdiCount = $scopedPrograms->count();
        $scopedProgramIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $curricula = Schema::hasTable('study_program_curricula')
            ? $this->buildTableQuery($filters)->get()
            : collect();

        $readinessSum = 0.0;
        $obeProgramIds = [];
        $programsWithCurriculum = [];

        foreach ($curricula as $curriculum) {
            $metrics = $this->buildRowMetrics($curriculum);
            $readinessSum += (float) $metrics['readiness_score'];
            $pid = (int) $curriculum->study_program_id;
            $programsWithCurriculum[$pid] = true;

            if ((bool) $metrics['is_obe']) {
                $obeProgramIds[$pid] = true;
            }
        }

        // Count study programs in scope without any curriculum matching the year filter.
        $yearFilter = $this->stringifyEnumOrScalar($filters['curriculum_year'] ?? null);
        if ($scopedProgramIds !== [] && Schema::hasTable('study_program_curricula')) {
            $existingProdiWithCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->whereIn('study_program_id', $scopedProgramIds)
                ->when($yearFilter !== '', static fn ($q) => $q->where('curriculum_year', $yearFilter))
                ->distinct()
                ->pluck('study_program_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();
        } else {
            $existingProdiWithCurriculum = [];
        }

        $prodiWithoutCurriculumCount = 0;
        foreach ($scopedProgramIds as $pid) {
            if (! isset($existingProdiWithCurriculum[$pid])) {
                $prodiWithoutCurriculumCount++;
            }
        }

        $avgReadiness = $curricula->isNotEmpty()
            ? round($readinessSum / $curricula->count(), 1)
            : 0.0;

        $latestSnapshot = $this->getLatestSnapshot();
        $timestamp = $latestSnapshot?->computed_at instanceof Carbon
            ? $latestSnapshot->computed_at
            : Carbon::now();

        return [
            'avg_readiness_pct' => $this->formatPercent($avgReadiness),
            'obe_prodi_count' => count($obeProgramIds),
            'total_prodi_count' => $totalProdiCount,
            'prodi_without_curriculum_count' => $prodiWithoutCurriculumCount,
            'data_timestamp' => $this->formatIndonesianTimestamp($timestamp),
            'has_snapshot' => $latestSnapshot instanceof CurriculumObeSnapshot,
            'curriculum_count' => $curricula->count(),
        ];
    }

    /**
     * Compute structured read-only OBE metrics for all 8 table columns of a single curriculum.
     *
     * @return array<string, mixed>
     */
    public function buildRowMetrics(StudyProgramCurriculum $curriculum): array
    {
        $curriculumId = (int) $curriculum->getKey();
        if (isset($this->rowMetricsCache[$curriculumId])) {
            return $this->rowMetricsCache[$curriculumId];
        }

        $studyProgramId = (int) $curriculum->study_program_id;
        $curriculumYear = trim((string) $curriculum->curriculum_year);

        // 1. Graduate Profiles (PL)
        $plCount = Schema::hasTable('study_program_graduate_profiles')
            ? StudyProgramGraduateProfile::query()
                ->where('study_program_curriculum_id', $curriculumId)
                ->count()
            : 0;

        // 2. Program Learning Outcomes (CPL)
        $cpls = Schema::hasTable('study_program_cpls')
            ? StudyProgramCpl::query()
                ->where('study_program_id', $studyProgramId)
                ->where('curriculum_year', $curriculumYear)
                ->get()
            : collect();
        $cplCount = $cpls->count();
        $cplIds = $cpls->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        // Optional CPL -> PL mapping table
        $cplToPlMapped = 0;
        if ($cplIds !== [] && Schema::hasTable('study_program_cpl_graduate_profiles')) {
            $cplToPlMapped = (int) DB::table('study_program_cpl_graduate_profiles')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->distinct()
                ->count('study_program_cpl_id');
        } elseif ($cplIds !== [] && Schema::hasTable('cpl_graduate_profile_mappings')) {
            $cplToPlMapped = (int) DB::table('cpl_graduate_profile_mappings')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->distinct()
                ->count('study_program_cpl_id');
        }

        // CPL realistic target count (either direct target_score column or linked university_cpls.target_score)
        $cplTargeted = 0;
        if ($cplCount > 0) {
            $hasDirectTarget = Schema::hasColumn('study_program_cpls', 'target_score');
            $universityTargets = [];
            if (Schema::hasTable('university_cpls') && Schema::hasColumn('university_cpls', 'target_score')) {
                $univIds = $cpls->pluck('university_cpl_id')->filter()->unique()->all();
                if ($univIds !== []) {
                    $universityTargets = DB::table('university_cpls')
                        ->whereIn('id', $univIds)
                        ->where('target_score', '>', 0)
                        ->pluck('target_score', 'id')
                        ->all();
                }
            }

            foreach ($cpls as $cpl) {
                $directVal = $hasDirectTarget ? (float) ($cpl->getAttribute('target_score') ?? 0) : 0.0;
                $univId = $cpl->university_cpl_id;
                if ($directVal > 0 || ($univId !== null && isset($universityTargets[$univId]))) {
                    $cplTargeted++;
                }
            }
        }

        // 3. Active Curriculum Courses & Mandatory Courses
        $activeCourses = Schema::hasTable('study_program_curriculum_courses')
            ? StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculumId)
                ->where('is_active', true)
                ->get(['id', 'course_id', 'semester', 'is_mandatory'])
            : collect();

        $totalMkCount = $activeCourses->count();
        $mandatoryCourses = $activeCourses->where('is_mandatory', true)->values();
        $mandatoryMkCount = $mandatoryCourses->count();
        $mandatoryCourseIds = $mandatoryCourses
            ->pluck('course_id')
            ->unique()
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        // 4. CPL <-> Mandatory Course Mappings
        $cplToMandatoryMkMapped = 0;
        $mkWithCplCount = 0;
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_cpl_mappings')) {
            $mkWithCplCount = (int) CourseCplMapping::query()
                ->whereIn('course_id', $mandatoryCourseIds)
                ->when($cplIds !== [], static fn ($q) => $q->whereIn('study_program_cpl_id', $cplIds))
                ->distinct()
                ->count('course_id');

            if ($cplIds !== []) {
                $cplToMandatoryMkMapped = (int) CourseCplMapping::query()
                    ->whereIn('course_id', $mandatoryCourseIds)
                    ->whereIn('study_program_cpl_id', $cplIds)
                    ->distinct()
                    ->count('study_program_cpl_id');
            }
        }

        // 5. CPMK on Mandatory Courses
        $mkWithCpmkCount = 0;
        $totalCpmkCount = 0;
        $cpmkIds = [];
        $cpmkTargetedCount = 0;
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_cpmks')) {
            $cpmkRows = CourseCpmk::query()
                ->whereIn('course_id', $mandatoryCourseIds)
                ->get();

            $totalCpmkCount = $cpmkRows->count();
            $mkWithCpmkCount = $cpmkRows->pluck('course_id')->unique()->count();
            $cpmkIds = $cpmkRows->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            if (Schema::hasColumn('course_cpmks', 'target_score')) {
                $cpmkTargetedCount = $cpmkRows
                    ->filter(static fn (CourseCpmk $row): bool => (float) ($row->getAttribute('target_score') ?? 0) > 0)
                    ->count();
            }
        }

        // Optional CPMK -> CPL mapping table
        $cpmkToCplCount = 0;
        if ($cpmkIds !== [] && Schema::hasTable('course_cpmk_cpls')) {
            $cpmkToCplCount = (int) DB::table('course_cpmk_cpls')
                ->whereIn('course_cpmk_id', $cpmkIds)
                ->distinct()
                ->count('course_cpmk_id');
        } elseif ($cpmkIds !== [] && Schema::hasTable('course_cpmk_cpl_mappings')) {
            $cpmkToCplCount = (int) DB::table('course_cpmk_cpl_mappings')
                ->whereIn('course_cpmk_id', $cpmkIds)
                ->distinct()
                ->count('course_cpmk_id');
        }

        // 6. Optional Sub-CPMK tables
        $mkWithSubCpmkCount = 0;
        $totalSubCpmkCount = 0;
        $subCpmkToCplCount = 0;
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_sub_cpmks')) {
            $subRows = DB::table('course_sub_cpmks')
                ->whereIn('course_id', $mandatoryCourseIds)
                ->get();
            $totalSubCpmkCount = $subRows->count();
            $mkWithSubCpmkCount = $subRows->pluck('course_id')->unique()->count();

            if (Schema::hasTable('course_sub_cpmk_cpls')) {
                $subIds = $subRows->pluck('id')->all();
                if ($subIds !== []) {
                    $subCpmkToCplCount = (int) DB::table('course_sub_cpmk_cpls')
                        ->whereIn('course_sub_cpmk_id', $subIds)
                        ->distinct()
                        ->count('course_sub_cpmk_id');
                }
            }
        }

        // 7. RPS on Mandatory Courses (course_rps or course_learning_plans)
        $rpsCourseIds = [];
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_rps')) {
            foreach (CourseRps::query()->whereIn('course_id', $mandatoryCourseIds)->pluck('course_id') as $cid) {
                $rpsCourseIds[(int) $cid] = true;
            }
        }
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_learning_plans')) {
            foreach (CourseLearningPlan::query()->whereIn('course_id', $mandatoryCourseIds)->distinct()->pluck('course_id') as $cid) {
                $rpsCourseIds[(int) $cid] = true;
            }
        }
        $mkWithRpsCount = count($rpsCourseIds);

        // 8. CPMK Assessments (requires CPMK + evaluation components or dedicated CPMK assessment table)
        $cpmkAssessedCount = 0;
        if ($cpmkIds !== [] && Schema::hasTable('course_cpmk_assessments')) {
            $cpmkAssessedCount = (int) DB::table('course_cpmk_assessments')
                ->whereIn('course_cpmk_id', $cpmkIds)
                ->distinct()
                ->count('course_cpmk_id');
        } elseif ($cpmkIds !== [] && $mandatoryCourseIds !== [] && Schema::hasTable('course_evaluation_components')) {
            $evalCourseIds = CourseEvaluationComponent::query()
                ->whereIn('course_id', $mandatoryCourseIds)
                ->where('weight', '>', 0)
                ->distinct()
                ->pluck('course_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            if ($evalCourseIds !== []) {
                $cpmkAssessedCount = CourseCpmk::query()
                    ->whereIn('course_id', $evalCourseIds)
                    ->count();
            }
        }

        // 9. Implementation Metrics (Lecture Classes & Graded Enrollments)
        $implementedSemesters = 0;
        $evaluatedCoursesCount = 0;
        $assessedStudents = 0;

        if ($mandatoryCourseIds !== [] && Schema::hasTable('lecture_classes')) {
            $classRows = LectureClass::query()
                ->withoutUnitScope()
                ->where('study_program_id', $studyProgramId)
                ->whereIn('course_id', $mandatoryCourseIds)
                ->when(
                    $curriculumYear !== '' && Schema::hasColumn('lecture_classes', 'curriculum_year'),
                    static fn ($q) => $q->where('curriculum_year', $curriculumYear),
                )
                ->get(['id', 'course_id', 'ref_academic_period_id']);

            $implementedSemesters = $classRows->pluck('ref_academic_period_id')->filter()->unique()->count();
            $classIds = $classRows->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            if ($classIds !== [] && Schema::hasTable('lecture_class_enrollments')) {
                $gradedEnrollments = LectureClassEnrollment::query()
                    ->whereIn('lecture_class_id', $classIds)
                    ->whereNotNull('final_score')
                    ->get(['lecture_class_id', 'student_id']);

                $assessedStudents = $gradedEnrollments->pluck('student_id')->filter()->unique()->count();
                $gradedClassIds = $gradedEnrollments->pluck('lecture_class_id')->unique()->flip()->all();

                $evaluatedCourseIds = [];
                foreach ($classRows as $cls) {
                    if (isset($gradedClassIds[(int) $cls->getKey()])) {
                        $evaluatedCourseIds[(int) $cls->course_id] = true;
                    }
                }
                $evaluatedCoursesCount = count($evaluatedCourseIds);
            }
        }

        // 10. Optional CPL Attainment Score
        $cplAttainmentScore = null;
        if ($cplIds !== [] && Schema::hasTable('student_cpl_scores')) {
            $avgVal = DB::table('student_cpl_scores')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->avg('score');
            if ($avgVal !== null) {
                $cplAttainmentScore = round((float) $avgVal, 1);
            }
        }

        // Compute percentage indicators
        $cplToPlPct = $this->safePercent($cplToPlMapped, $cplCount);
        $cplToMandatoryMkPct = $this->safePercent($cplToMandatoryMkMapped, $cplCount);
        $mkWithCplPct = $this->safePercent($mkWithCplCount, $mandatoryMkCount);
        $mkWithCpmkPct = $this->safePercent($mkWithCpmkCount, $mandatoryMkCount);
        $cpmkToCplPct = $this->safePercent($cpmkToCplCount, $totalCpmkCount);
        $mkWithRpsPct = $this->safePercent($mkWithRpsCount, $mandatoryMkCount);

        $cplTargetedPct = $this->safePercent($cplTargeted, $cplCount);
        $cpmkTargetedPct = $this->safePercent($cpmkTargetedCount, $totalCpmkCount);
        $cpmkAssessedPct = $this->safePercent($cpmkAssessedCount, $totalCpmkCount);
        $evaluatedCoursesPct = $this->safePercent($evaluatedCoursesCount, $mandatoryMkCount);

        $mkWithSubCpmkPct = $this->safePercent($mkWithSubCpmkCount, $mandatoryMkCount);
        $subCpmkToCplPct = $this->safePercent($subCpmkToCplCount, $totalSubCpmkCount);

        // Compute Design Score (6 indicators), Assessment Score (4 indicators), and Readiness Score
        $designScore = round((
            ($cplToPlPct ?? 0.0)
            + ($cplToMandatoryMkPct ?? 0.0)
            + ($mkWithCplPct ?? 0.0)
            + ($mkWithCpmkPct ?? 0.0)
            + ($cpmkToCplPct ?? 0.0)
            + ($mkWithRpsPct ?? 0.0)
        ) / 6.0, 1);

        $assessmentScore = round((
            ($cplTargetedPct ?? 0.0)
            + ($cpmkTargetedPct ?? 0.0)
            + ($cpmkAssessedPct ?? 0.0)
            + ($evaluatedCoursesPct ?? 0.0)
        ) / 4.0, 1);

        $isObe = $plCount > 0
            || $cplCount > 0
            || $mkWithCplCount > 0
            || $mkWithCpmkCount > 0;

        $readinessScore = round(($designScore * 0.6) + ($assessmentScore * 0.4), 1);

        $stageKey = match (true) {
            $readinessScore >= 80.0 => self::STAGE_READY,
            $assessmentScore > 0.0 || ($implementedSemesters > 0 && $designScore >= 50.0) => self::STAGE_IMPLEMENTATION,
            $isObe || $designScore > 0.0 => self::STAGE_DESIGN,
            default => self::STAGE_NOT_STARTED,
        };

        $stageLabel = match ($stageKey) {
            self::STAGE_READY => __('curriculum_obe.statuses.ready'),
            self::STAGE_IMPLEMENTATION => __('curriculum_obe.statuses.implementation'),
            self::STAGE_DESIGN => __('curriculum_obe.statuses.design'),
            default => __('curriculum_obe.statuses.not_started'),
        };

        $stageColor = match ($stageKey) {
            self::STAGE_READY => 'success',
            self::STAGE_IMPLEMENTATION => 'info',
            self::STAGE_DESIGN => 'warning',
            default => 'gray',
        };

        $nextActions = $this->resolveNextActionsList(
            isObe: $isObe,
            plCount: $plCount,
            cplCount: $cplCount,
            mandatoryMkCount: $mandatoryMkCount,
            cplToPlPct: $cplToPlPct,
            cplToMandatoryMkPct: $cplToMandatoryMkPct,
            mkWithCplPct: $mkWithCplPct,
            mkWithCpmkPct: $mkWithCpmkPct,
            cpmkToCplPct: $cpmkToCplPct,
            mkWithRpsPct: $mkWithRpsPct,
            cplTargetedPct: $cplTargetedPct,
            cpmkTargetedPct: $cpmkTargetedPct,
            cpmkAssessedPct: $cpmkAssessedPct,
            evaluatedCoursesPct: $evaluatedCoursesPct,
        );

        $metrics = [
            'is_obe' => $isObe,
            'obe_label' => $isObe ? __('curriculum_obe.statuses.obe') : __('curriculum_obe.statuses.non_obe'),
            'obe_color' => $isObe ? 'success' : 'gray',

            'pl_count' => $plCount,
            'cpl_count' => $cplCount,
            'cpl_to_pl_mapped' => $cplToPlMapped,
            'cpl_to_mandatory_mk_mapped' => $cplToMandatoryMkMapped,
            'cpl_targeted' => $cplTargeted,

            'mandatory_mk_count' => $mandatoryMkCount,
            'total_mk_count' => $totalMkCount,
            'mk_with_cpl_count' => $mkWithCplCount,
            'mk_with_cpmk_count' => $mkWithCpmkCount,
            'total_cpmk_count' => $totalCpmkCount,
            'cpmk_to_cpl_count' => $cpmkToCplCount,
            'mk_with_sub_cpmk_count' => $mkWithSubCpmkCount,
            'total_sub_cpmk_count' => $totalSubCpmkCount,
            'sub_cpmk_to_cpl_count' => $subCpmkToCplCount,
            'mk_with_rps_count' => $mkWithRpsCount,
            'cpmk_targeted_count' => $cpmkTargetedCount,
            'cpmk_assessed_count' => $cpmkAssessedCount,
            'evaluated_courses_count' => $evaluatedCoursesCount,

            'cpl_to_pl_pct' => $cplToPlPct ?? 0.0,
            'cpl_to_mandatory_mk_pct' => $cplToMandatoryMkPct ?? 0.0,
            'mk_with_cpl_pct' => $mkWithCplPct ?? 0.0,
            'mk_with_cpmk_pct' => $mkWithCpmkPct ?? 0.0,
            'cpmk_to_cpl_pct' => $cpmkToCplPct ?? 0.0,
            'mk_with_sub_cpmk_pct' => $mkWithSubCpmkPct ?? 0.0,
            'sub_cpmk_to_cpl_pct' => $subCpmkToCplPct ?? 0.0,
            'mk_with_rps_pct' => $mkWithRpsPct ?? 0.0,
            'cpl_targeted_pct' => $cplTargetedPct ?? 0.0,
            'cpmk_targeted_pct' => $cpmkTargetedPct ?? 0.0,
            'cpmk_assessed_pct' => $cpmkAssessedPct ?? 0.0,

            // Nullable raw percents for '-' vs '0,0%' chip distinction inside Detail Modal
            'raw_pcts' => [
                'cpl_to_pl' => $cplToPlPct,
                'cpl_to_mandatory_mk' => $cplToMandatoryMkPct,
                'mk_with_cpl' => $mkWithCplPct,
                'mk_with_cpmk' => $mkWithCpmkPct,
                'cpmk_to_cpl' => $cpmkToCplPct,
                'mk_with_rps' => $mkWithRpsPct,
                'cpl_targeted' => $cplTargetedPct,
                'cpmk_targeted' => $cpmkTargetedPct,
                'cpmk_assessed' => $cpmkAssessedPct,
                'evaluated_courses' => $evaluatedCoursesPct,
                'mk_with_sub_cpmk' => $mkWithSubCpmkPct,
                'sub_cpmk_to_cpl' => $subCpmkToCplPct,
            ],

            'implemented_semesters' => $implementedSemesters,
            'evaluated_courses_pct' => $evaluatedCoursesPct ?? 0.0,
            'assessed_students' => $assessedStudents,

            'cpl_attainment_score' => $cplAttainmentScore,
            'cpl_attainment_label' => $cplAttainmentScore !== null
                ? $this->formatPercent($cplAttainmentScore)
                : __('curriculum_obe.table.no_cpl_score'),

            'stage_key' => $stageKey,
            'stage_label' => $stageLabel,
            'stage_color' => $stageColor,
            'readiness_score' => $readinessScore,
            'design_score' => $designScore,
            'assessment_score' => $assessmentScore,
            'readiness_formatted' => $this->formatPercent($readinessScore),
            'design_formatted' => $this->formatPercent($designScore),
            'assessment_formatted' => $this->formatPercent($assessmentScore),

            'next_action_primary' => $nextActions[0] ?? __('curriculum_obe.next_actions.ready'),
            'next_action_extra_count' => max(0, count($nextActions) - 1),
        ];

        $this->rowMetricsCache[$curriculumId] = $metrics;

        return $metrics;
    }

    /**
     * Build the complete 7-tab view-ready payload for the Detail Kurikulum modal.
     *
     * @return array<string, mixed>
     */
    public function buildCurriculumDetailPayload(int $curriculumId, string $measurementCplFilter = ''): array
    {
        if ($curriculumId <= 0 || ! Schema::hasTable('study_program_curricula')) {
            return ['found' => false];
        }

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->with(['studyProgram.faculty'])
            ->find($curriculumId);

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return ['found' => false];
        }

        $metrics = $this->buildRowMetrics($curriculum);
        $program = $curriculum->studyProgram;
        $programDisplay = $this->formatProgramHeadline($program);
        $programCode = (string) ($program?->code ?: '-');
        $urls = $this->resolveDestinationUrls($curriculum);

        $kesiapan = $this->buildReadinessIndicatorGroups($metrics, $urls);
        $perSemester = $this->buildPerSemesterTabData($curriculum);
        $capaianCpl = $this->buildCapaianCplTabData($curriculum, $metrics);
        $pengukuranCpl = $this->buildPengukuranCplTabData($curriculum, $measurementCplFilter);
        $capaianPl = $this->buildCapaianPlTabData($curriculum, $metrics);
        $analisisLengkap = $this->buildFullAnalysisTabData($curriculum, $metrics);
        $temuanTindakan = $this->buildFindingsTabRows($metrics, $kesiapan, $urls);

        return [
            'found' => true,
            'curriculum_id' => $curriculumId,
            'title' => __('curriculum_obe.modal.title_format', ['program' => $programDisplay]),
            'subtitle' => __('curriculum_obe.modal.subtitle_format', [
                'year' => $curriculum->curriculum_year,
                'code' => $programCode,
            ]),
            'obe_label' => $metrics['obe_label'],
            'obe_color' => $metrics['obe_color'],
            'stage_key' => $metrics['stage_key'],
            'stage_label' => $metrics['stage_label'],
            'stage_color' => $metrics['stage_color'],
            'readiness_formatted' => $metrics['readiness_formatted'],
            'design_formatted' => $metrics['design_formatted'],
            'assessment_formatted' => $metrics['assessment_formatted'],
            'score_summary' => __('curriculum_obe.modal.score_summary', [
                'readiness' => $metrics['readiness_formatted'],
                'design' => $metrics['design_formatted'],
                'assessment' => $metrics['assessment_formatted'],
            ]),
            'print_report_url' => route('academic.monitoring.curriculum.print-report', [
                'curriculum' => $curriculumId,
            ]),
            'findings_count' => count($temuanTindakan),

            // 7 Modal Tab Payloads
            'kesiapan' => $kesiapan,
            'readiness_groups' => $kesiapan,
            'per_semester' => $perSemester,
            'capaian_cpl' => $capaianCpl,
            'pengukuran_cpl' => $pengukuranCpl,
            'capaian_pl' => $capaianPl,
            'analisis_lengkap' => $analisisLengkap,
            'temuan_tindakan' => $temuanTindakan,
        ];
    }

    /**
     * Resolve safe Filament academic-panel destination URLs for Halaman Pengisian and Temuan links.
     *
     * @return array<string, ?string>
     */
    public function resolveDestinationUrls(StudyProgramCurriculum $curriculum): array
    {
        $curriculumId = (int) $curriculum->getKey();
        $curriculumYear = trim((string) $curriculum->curriculum_year);

        $curriculumYearRecordId = null;
        if ($curriculumYear !== '' && Schema::hasTable('ref_curriculum_years')) {
            $yearId = RefCurriculumYear::query()
                ->where('year', $curriculumYear)
                ->value('id');
            if ($yearId !== null) {
                $curriculumYearRecordId = (int) $yearId;
            }
        }

        return [
            'manajemen_capaian' => $this->resolveSafeAcademicUrl(
                static fn (): string => OutcomeManagementResource::getUrl('graduate-profiles', ['record' => $curriculumId], panel: 'academic'),
                static fn (): string => OutcomeManagementResource::getUrl('index', [], panel: 'academic'),
            ),
            'manajemen_cpl' => $this->resolveSafeAcademicUrl(
                static fn (): string => OutcomeManagementResource::getUrl('cpls', ['record' => $curriculumId], panel: 'academic'),
                static fn (): string => OutcomeManagementResource::getUrl('index', [], panel: 'academic'),
            ),
            'pemetaan_cpl_mk' => $this->resolveSafeAcademicUrl(
                static fn (): string => OutcomeManagementResource::getUrl('cpl-course-mapping', ['record' => $curriculumId], panel: 'academic'),
                static fn (): string => OutcomeManagementResource::getUrl('index', [], panel: 'academic'),
            ),
            'kurikulum_prodi' => $this->resolveSafeAcademicUrl(
                static fn (): string => StudyProgramCurriculumResource::getUrl('courses', ['record' => $curriculumId], panel: 'academic'),
                static fn (): string => StudyProgramCurriculumResource::getUrl('index', [], panel: 'academic'),
            ),
            'mata_kuliah' => $this->resolveSafeAcademicUrl(
                static fn (): string => CourseResource::getUrl('index', [], panel: 'academic'),
            ),
            'tahun_kurikulum' => $curriculumYearRecordId !== null
                ? $this->resolveSafeAcademicUrl(
                    static fn (): string => CurriculumYearResource::getUrl('view', ['record' => $curriculumYearRecordId], panel: 'academic'),
                    static fn (): string => CurriculumYearResource::getUrl('index', [], panel: 'academic'),
                )
                : $this->resolveSafeAcademicUrl(
                    static fn (): string => CurriculumYearResource::getUrl('index', [], panel: 'academic'),
                ),
        ];
    }

    /**
     * Safely resolve a Filament panel URL without throwing RouteNotFoundException.
     */
    public function resolveSafeAcademicUrl(callable $primary, ?callable $fallback = null): ?string
    {
        try {
            $url = (string) $primary();
            if ($url !== '') {
                return $url;
            }
        } catch (Throwable) {
            // Fall through to fallback resolver.
        }

        if ($fallback !== null) {
            try {
                $url = (string) $fallback();

                return $url !== '' ? $url : null;
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Render a compact 2-line column header (title + optional muted sublabel) for the native Filament Table.
     */
    public function renderColumnHeaderHtml(string $title, ?string $sublabel = null, string $align = 'left'): HtmlString
    {
        $alignItems = match ($align) {
            'center' => 'center',
            'right' => 'flex-end',
            default => 'flex-start',
        };

        $html = '<span style="display: inline-flex; flex-direction: column; align-items: '.$alignItems.'; gap: 0.12rem; line-height: 1.25;">'
            .'<span style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.02em;">'.e($title).'</span>';

        if (filled($sublabel)) {
            $html .= '<span style="font-size: 0.68rem; font-weight: 400; opacity: 0.68; text-transform: none;">'.e((string) $sublabel).'</span>';
        }

        $html .= '</span>';

        return new HtmlString($html);
    }

    /**
     * Column 1: PROGRAM STUDI (bold "{Jenjang} · {Prodi}" + muted code below).
     */
    public function renderProgramCellHtml(StudyProgramCurriculum $curriculum): HtmlString
    {
        $program = $curriculum->studyProgram;
        $headline = $this->formatProgramHeadline($program);
        $code = (string) ($program?->code ?: $curriculum->getAttribute('prodi_code') ?: '-');

        return new HtmlString(
            '<div style="display: grid; gap: 0.15rem; min-width: 10.5rem;">'
            .'<span style="font-weight: 700; font-size: 0.8125rem; line-height: 1.3;">'.e($headline).'</span>'
            .'<span style="font-size: 0.72rem; opacity: 0.68; font-variant-numeric: tabular-nums;">'.e($code).'</span>'
            .'</div>'
        );
    }

    /**
     * Column 2: KURIKULUM (bold year + soft OBE / Non OBE pill).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderCurriculumCellHtml(StudyProgramCurriculum $curriculum, array $metrics): HtmlString
    {
        $isObe = (bool) ($metrics['is_obe'] ?? false);
        $badgeBg = $isObe ? 'rgba(22, 163, 74, 0.14)' : 'rgba(100, 116, 139, 0.14)';
        $badgeFg = $isObe ? '#15803D' : '#64748B';

        return new HtmlString(
            '<div style="display: inline-flex; flex-direction: column; align-items: flex-start; gap: 0.25rem; min-width: 4.5rem;">'
            .'<span style="font-weight: 700; font-size: 0.85rem; font-variant-numeric: tabular-nums;">'.e((string) $curriculum->curriculum_year).'</span>'
            .'<span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; background: '.$badgeBg.'; color: '.$badgeFg.'; white-space: nowrap;">'.e((string) $metrics['obe_label']).'</span>'
            .'</div>'
        );
    }

    /**
     * Column 3: PROFIL LULUSAN & CPL (5 aligned micro-rows).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderPlCplCellHtml(array $metrics): HtmlString
    {
        $cplCount = (int) ($metrics['cpl_count'] ?? 0);
        $rows = [
            [__('curriculum_obe.table.micro.pl'), (string) ($metrics['pl_count'] ?? 0)],
            [__('curriculum_obe.table.micro.cpl'), (string) $cplCount],
            [__('curriculum_obe.table.micro.cpl_to_pl'), sprintf('%d / %d', (int) ($metrics['cpl_to_pl_mapped'] ?? 0), $cplCount)],
            [__('curriculum_obe.table.micro.cpl_to_mk'), sprintf('%d / %d', (int) ($metrics['cpl_to_mandatory_mk_mapped'] ?? 0), $cplCount)],
            [__('curriculum_obe.table.micro.cpl_targeted'), sprintf('%d / %d', (int) ($metrics['cpl_targeted'] ?? 0), $cplCount)],
        ];

        return $this->renderMicroRowsHtml($rows, '9.5rem');
    }

    /**
     * Column 4: MK WAJIB (8 aligned micro-rows).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderMandatoryMkCellHtml(array $metrics): HtmlString
    {
        $rows = [
            [__('curriculum_obe.table.micro.mandatory_total'), sprintf('%d / %d', (int) ($metrics['mandatory_mk_count'] ?? 0), (int) ($metrics['total_mk_count'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_cpl'), $this->formatPercent((float) ($metrics['mk_with_cpl_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_cpmk'), $this->formatPercent((float) ($metrics['mk_with_cpmk_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.cpmk_to_cpl'), $this->formatPercent((float) ($metrics['cpmk_to_cpl_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_sub_cpmk'), $this->formatPercent((float) ($metrics['mk_with_sub_cpmk_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.sub_cpmk_to_cpl'), $this->formatPercent((float) ($metrics['sub_cpmk_to_cpl_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_rps'), $this->formatPercent((float) ($metrics['mk_with_rps_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.cpmk_assessed'), $this->formatPercent((float) ($metrics['cpmk_assessed_pct'] ?? 0))],
        ];

        return $this->renderMicroRowsHtml($rows, '11.5rem');
    }

    /**
     * Column 5: IMPLEMENTASI (3 aligned micro-rows).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderImplementationCellHtml(array $metrics): HtmlString
    {
        $rows = [
            [__('curriculum_obe.table.micro.semesters'), (string) ($metrics['implemented_semesters'] ?? 0)],
            [__('curriculum_obe.table.micro.evaluated_mk'), $this->formatPercent((float) ($metrics['evaluated_courses_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.assessed_students'), (string) ($metrics['assessed_students'] ?? 0)],
        ];

        return $this->renderMicroRowsHtml($rows, '8.5rem');
    }

    /**
     * Column 6: CAPAIAN CPL ("Belum ada nilai CPL" or formatted score badge).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderCplAttainmentCellHtml(array $metrics): HtmlString
    {
        $score = $metrics['cpl_attainment_score'] ?? null;
        if ($score === null) {
            return new HtmlString(
                '<span style="font-size: 0.75rem; opacity: 0.65; line-height: 1.35;">'.e((string) $metrics['cpl_attainment_label']).'</span>'
            );
        }

        $scoreFloat = (float) $score;
        $bg = $scoreFloat >= 80.0 ? 'rgba(22, 163, 74, 0.14)' : ($scoreFloat >= 60.0 ? 'rgba(217, 119, 6, 0.14)' : 'rgba(220, 38, 38, 0.14)');
        $fg = $scoreFloat >= 80.0 ? '#15803D' : ($scoreFloat >= 60.0 ? '#B45309' : '#DC2626');

        return new HtmlString(
            '<span style="display: inline-flex; align-items: center; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; font-variant-numeric: tabular-nums; background: '.$bg.'; color: '.$fg.';">'
            .e((string) $metrics['cpl_attainment_label'])
            .'</span>'
        );
    }

    /**
     * Column 7: TAHAP & KESIAPAN (stage badge + % + slim progress bar + Desain & Asesmen %).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderStageReadinessCellHtml(array $metrics): HtmlString
    {
        $stageKey = (string) ($metrics['stage_key'] ?? self::STAGE_NOT_STARTED);
        [$badgeBg, $badgeFg, $barColor] = match ($stageKey) {
            self::STAGE_READY => ['rgba(22, 163, 74, 0.14)', '#15803D', '#16A34A'],
            self::STAGE_IMPLEMENTATION => ['rgba(37, 99, 235, 0.14)', '#1D4ED8', '#2563EB'],
            self::STAGE_DESIGN => ['rgba(217, 119, 6, 0.14)', '#B45309', '#D97706'],
            default => ['rgba(100, 116, 139, 0.14)', '#64748B', '#94A3B8'],
        };

        $readinessWidth = max(0, min(100, (int) round((float) ($metrics['readiness_score'] ?? 0))));
        $designLabel = __('curriculum_obe.table.micro.design_short');
        $assessmentLabel = __('curriculum_obe.table.micro.assessment_short');

        return new HtmlString(
            '<div style="display: grid; gap: 0.3rem; min-width: 9rem;">'
            .'<div style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem;">'
            .'<span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; background: '.$badgeBg.'; color: '.$badgeFg.'; white-space: nowrap;">'.e((string) $metrics['stage_label']).'</span>'
            .'<span style="font-size: 0.78rem; font-weight: 700; font-variant-numeric: tabular-nums;">'.e((string) $metrics['readiness_formatted']).'</span>'
            .'</div>'
            .'<div style="width: 100%; height: 0.35rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">'
            .'<div style="width: '.$readinessWidth.'%; height: 100%; border-radius: 9999px; background: '.$barColor.';"></div>'
            .'</div>'
            .'<div style="display: flex; flex-wrap: wrap; gap: 0.45rem; font-size: 0.69rem; opacity: 0.75; font-variant-numeric: tabular-nums;">'
            .'<span>'.e($designLabel).' '.e((string) $metrics['design_formatted']).'</span>'
            .'<span>·</span>'
            .'<span>'.e($assessmentLabel).' '.e((string) $metrics['assessment_formatted']).'</span>'
            .'</div>'
            .'</div>'
        );
    }

    /**
     * Column 8: TINDAKAN BERIKUTNYA (muted primary-colored recommendation label + optional "+N tindakan lain", non-clickable).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderNextActionCellHtml(array $metrics): HtmlString
    {
        $primary = (string) ($metrics['next_action_primary'] ?? __('curriculum_obe.next_actions.ready'));
        $extraCount = (int) ($metrics['next_action_extra_count'] ?? 0);

        $html = '<div style="display: grid; gap: 0.2rem; min-width: 9rem;">'
            .'<span style="font-size: 0.76rem; font-weight: 600; color: var(--primary-600); opacity: 0.82; line-height: 1.35;">'
            .e($primary)
            .'</span>';

        if ($extraCount > 0) {
            $html .= '<span style="font-size: 0.69rem; opacity: 0.65;">'
                .e(__('curriculum_obe.table.micro.more_actions', ['count' => $extraCount]))
                .'</span>';
        }

        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * Format a floating-point percentage using Indonesian decimal comma ("0,0%").
     */
    public function formatPercent(float $value): string
    {
        return number_format($value, 1, ',', '.').'%';
    }

    /**
     * Format a Carbon timestamp into Indonesian display format (e.g. "30 Des 2026, 15.55 WIB").
     */
    public function formatIndonesianTimestamp(Carbon $timestamp): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $monthLabel = $months[(int) $timestamp->format('n')] ?? $timestamp->format('M');

        return sprintf(
            '%s %s %s, %s WIB',
            $timestamp->format('d'),
            $monthLabel,
            $timestamp->format('Y'),
            $timestamp->format('H.i'),
        );
    }

    /**
     * Format "{Jenjang} · {Prodi}" headline cleanly from a StudyProgram model.
     */
    public function formatProgramHeadline(?StudyProgram $program): string
    {
        if (! $program instanceof StudyProgram) {
            return '-';
        }

        $degree = trim((string) ($program->degree_level ?? ''));
        $name = trim((string) ($program->name ?? ''));

        if ($degree !== '' && $name !== '') {
            return sprintf('%s · %s', $degree, $name);
        }

        return $name !== '' ? $name : '-';
    }

    /**
     * Resolve all active study programs matching the selected Unit Kerja and Jenjang filters.
     *
     * @return Collection<int, StudyProgram>
     */
    public function resolveScopedStudyPrograms(string $unitKey, ?int $educationLevelId = null): Collection
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return collect();
        }

        [$unitType, $unitId] = $this->unitSettingService->parseUnitKey($unitKey);

        $query = StudyProgram::query()
            ->withoutUnitScope()
            ->with('faculty')
            ->where('is_active', true);

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $unitId !== null) {
            $query->where('faculty_id', $unitId);
        } elseif ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $unitId !== null) {
            $query->whereKey($unitId);
        }

        if ($educationLevelId !== null && Schema::hasTable('ref_education_levels')) {
            $level = RefEducationLevel::query()->find($educationLevelId);
            if ($level instanceof RefEducationLevel && filled($level->code)) {
                $query->whereRaw('UPPER(degree_level) = ?', [strtoupper(trim((string) $level->code))]);
            }
        }

        return $query->orderBy('faculty_id')->orderBy('code')->get();
    }

    /**
     * Build the base joined StudyProgramCurriculum query applying Unit Kerja, Year, and Jenjang filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<StudyProgramCurriculum>
     */
    public function buildBaseCurriculumQuery(array $filters): Builder
    {
        $unitKey = $this->stringifyEnumOrScalar($filters['unit_key'] ?? null);
        $yearFilter = $this->stringifyEnumOrScalar($filters['curriculum_year'] ?? null);
        $educationLevelId = is_numeric($filters['education_level_id'] ?? null)
            ? (int) $filters['education_level_id']
            : null;

        [$unitType, $unitId] = $this->unitSettingService->parseUnitKey($unitKey);

        $query = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->with(['studyProgram.faculty'])
            ->leftJoin('ref_study_programs', 'ref_study_programs.id', '=', 'study_program_curricula.study_program_id')
            ->leftJoin('ref_faculties', 'ref_faculties.id', '=', 'ref_study_programs.faculty_id')
            ->select([
                'study_program_curricula.*',
                'ref_faculties.name as faculty_group_name',
                'ref_study_programs.name as prodi_sort_name',
                'ref_study_programs.degree_level as prodi_degree_level',
                'ref_study_programs.code as prodi_code',
            ])
            ->where('ref_study_programs.is_active', true);

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $unitId !== null) {
            $query->where('ref_study_programs.faculty_id', $unitId);
        } elseif ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $unitId !== null) {
            $query->where('study_program_curricula.study_program_id', $unitId);
        }

        if ($yearFilter !== '') {
            $query->where('study_program_curricula.curriculum_year', $yearFilter);
        }

        if ($educationLevelId !== null && Schema::hasTable('ref_education_levels')) {
            $level = RefEducationLevel::query()->find($educationLevelId);
            if ($level instanceof RefEducationLevel && filled($level->code)) {
                $query->whereRaw('UPPER(ref_study_programs.degree_level) = ?', [strtoupper(trim((string) $level->code))]);
            }
        }

        return $query;
    }

    /**
     * Check whether a computed curriculum metrics array matches the selected Status Kurikulum filter.
     *
     * @param  array<string, mixed>  $metrics
     */
    public function matchesStatusFilter(array $metrics, string $statusFilter): bool
    {
        return match ($statusFilter) {
            self::STATUS_OBE => (bool) ($metrics['is_obe'] ?? false),
            self::STATUS_NON_OBE => ! (bool) ($metrics['is_obe'] ?? false),
            self::STAGE_NOT_STARTED,
            self::STAGE_DESIGN,
            self::STAGE_IMPLEMENTATION,
            self::STAGE_READY => (string) ($metrics['stage_key'] ?? '') === $statusFilter,
            default => true,
        };
    }

    /**
     * Build the exact 3 flat groups & 12 indicator rows for Modal Tab 1 (Kesiapan)
     * with clickable panel:'academic' Halaman Pengisian links.
     *
     * @param  array<string, mixed>  $metrics
     * @param  array<string, ?string>  $urls
     * @return list<array<string, mixed>>
     */
    public function buildReadinessIndicatorGroups(array $metrics, array $urls = []): array
    {
        $rawPcts = (array) ($metrics['raw_pcts'] ?? []);
        $cplCount = (int) ($metrics['cpl_count'] ?? 0);
        $mandatoryMkCount = (int) ($metrics['mandatory_mk_count'] ?? 0);
        $totalCpmkCount = (int) ($metrics['total_cpmk_count'] ?? 0);
        $totalSubCpmkCount = (int) ($metrics['total_sub_cpmk_count'] ?? 0);

        $designScore = (float) ($metrics['design_score'] ?? 0.0);
        $assessmentScore = (float) ($metrics['assessment_score'] ?? 0.0);

        $linkManajemenCapaian = [
            ['label' => __('curriculum_obe.modal.readiness.sources.manajemen_capaian'), 'url' => $urls['manajemen_capaian'] ?? null],
        ];
        $linkPemetaanCplMk = [
            ['label' => __('curriculum_obe.modal.readiness.sources.pemetaan_cpl_mk'), 'url' => $urls['pemetaan_cpl_mk'] ?? null],
        ];
        $linkKurikulumDanMk = [
            ['label' => __('curriculum_obe.modal.readiness.sources.kurikulum_prodi'), 'url' => $urls['kurikulum_prodi'] ?? null],
            ['label' => __('curriculum_obe.modal.readiness.sources.mata_kuliah'), 'url' => $urls['mata_kuliah'] ?? null],
        ];
        $linkManajemenCpl = [
            ['label' => __('curriculum_obe.modal.readiness.sources.manajemen_cpl'), 'url' => $urls['manajemen_cpl'] ?? null],
        ];
        $linkTahunKurikulum = [
            ['label' => __('curriculum_obe.modal.readiness.sources.tahun_kurikulum'), 'url' => $urls['tahun_kurikulum'] ?? null],
        ];
        $linkKurikulumProdi = [
            ['label' => __('curriculum_obe.modal.readiness.sources.kurikulum_prodi'), 'url' => $urls['kurikulum_prodi'] ?? null],
        ];
        $mutedNilaiKelas = [
            ['label' => __('curriculum_obe.modal.readiness.sources.dari_nilai_kelas'), 'url' => null],
        ];

        return [
            [
                'key' => 'design',
                'title' => __('curriculum_obe.modal.readiness.groups.design'),
                'score_label' => $this->formatPercent($designScore),
                'score_color' => $this->resolvePercentageColor($designScore),
                'rows' => [
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.cpl_to_pl'),
                        fulfilled: (int) ($metrics['cpl_to_pl_mapped'] ?? 0),
                        total: $cplCount,
                        rawPct: $rawPcts['cpl_to_pl'] ?? null,
                        links: $linkManajemenCapaian,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.cpl_to_mandatory_mk'),
                        fulfilled: (int) ($metrics['cpl_to_mandatory_mk_mapped'] ?? 0),
                        total: $cplCount,
                        rawPct: $rawPcts['cpl_to_mandatory_mk'] ?? null,
                        links: $linkPemetaanCplMk,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.mk_with_cpl'),
                        fulfilled: (int) ($metrics['mk_with_cpl_count'] ?? 0),
                        total: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_cpl'] ?? null,
                        links: $linkPemetaanCplMk,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.mk_with_cpmk'),
                        fulfilled: (int) ($metrics['mk_with_cpmk_count'] ?? 0),
                        total: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_cpmk'] ?? null,
                        links: $linkKurikulumDanMk,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.cpmk_to_cpl'),
                        fulfilled: (int) ($metrics['cpmk_to_cpl_count'] ?? 0),
                        total: $totalCpmkCount,
                        rawPct: $rawPcts['cpmk_to_cpl'] ?? null,
                        links: $linkKurikulumDanMk,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.mk_with_rps'),
                        fulfilled: (int) ($metrics['mk_with_rps_count'] ?? 0),
                        total: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_rps'] ?? null,
                        links: $linkKurikulumDanMk,
                    ),
                ],
            ],
            [
                'key' => 'assessment',
                'title' => __('curriculum_obe.modal.readiness.groups.assessment'),
                'score_label' => $this->formatPercent($assessmentScore),
                'score_color' => $this->resolvePercentageColor($assessmentScore),
                'rows' => [
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.cpl_realistic_target'),
                        fulfilled: (int) ($metrics['cpl_targeted'] ?? 0),
                        total: $cplCount,
                        rawPct: $rawPcts['cpl_targeted'] ?? null,
                        links: $linkManajemenCpl,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.cpmk_realistic_target'),
                        fulfilled: (int) ($metrics['cpmk_targeted_count'] ?? 0),
                        total: $totalCpmkCount,
                        rawPct: $rawPcts['cpmk_targeted'] ?? null,
                        links: $linkTahunKurikulum,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.cpmk_has_assessment'),
                        fulfilled: (int) ($metrics['cpmk_assessed_count'] ?? 0),
                        total: $totalCpmkCount,
                        rawPct: $rawPcts['cpmk_assessed'] ?? null,
                        links: $linkKurikulumProdi,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.mk_evaluated'),
                        fulfilled: (int) ($metrics['evaluated_courses_count'] ?? 0),
                        total: $mandatoryMkCount,
                        rawPct: $rawPcts['evaluated_courses'] ?? null,
                        links: $mutedNilaiKelas,
                    ),
                ],
            ],
            [
                'key' => 'sub_cpmk',
                'title' => __('curriculum_obe.modal.readiness.groups.sub_cpmk'),
                'score_label' => __('curriculum_obe.modal.not_scored_badge'),
                'score_color' => 'gray',
                'rows' => [
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.mk_with_sub_cpmk'),
                        fulfilled: (int) ($metrics['mk_with_sub_cpmk_count'] ?? 0),
                        total: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_sub_cpmk'] ?? null,
                        links: $linkKurikulumProdi,
                    ),
                    $this->makeIndicatorRow(
                        indicator: __('curriculum_obe.modal.readiness.indicators.sub_cpmk_to_cpl'),
                        fulfilled: (int) ($metrics['sub_cpmk_to_cpl_count'] ?? 0),
                        total: $totalSubCpmkCount,
                        rawPct: $rawPcts['sub_cpmk_to_cpl'] ?? null,
                        links: $linkKurikulumProdi,
                    ),
                ],
            ],
        ];
    }

    /**
     * Build Tab 2 (Per Semester) full payload: summary strip, 2 Analisa callouts,
     * 2 ChartWidget datasets, 10-column Rincian per Semester rows, and footnote.
     *
     * @return array<string, mixed>
     */
    public function buildPerSemesterTabData(StudyProgramCurriculum $curriculum): array
    {
        $thresholdPct = 80;
        $componentLabels = [
            'mk_to_cpl' => __('curriculum_obe.modal.per_semester.components.mk_to_cpl'),
            'cpmk' => __('curriculum_obe.modal.per_semester.components.cpmk'),
            'cpmk_to_cpl' => __('curriculum_obe.modal.per_semester.components.cpmk_to_cpl'),
            'rps' => __('curriculum_obe.modal.per_semester.components.rps'),
            'eval_plan' => __('curriculum_obe.modal.per_semester.components.eval_plan'),
        ];

        $items = Schema::hasTable('study_program_curriculum_courses')
            ? StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('is_active', true)
                ->with('course:id,code,name,credits,total_credits')
                ->orderBy('semester')
                ->get()
            : collect();

        if ($items->isEmpty()) {
            return [
                'consecutive_ready_count' => 0,
                'consecutive_ready_label' => __('curriculum_obe.modal.per_semester.consecutive_none'),
                'threshold_pct' => $thresholdPct,
                'total_semesters' => 0,
                'running_semesters_count' => 0,
                'analysis_warnings' => __('curriculum_obe.modal.per_semester.analysis_warning_none'),
                'analysis_warnings_color' => 'warning',
                'analysis_info' => __('curriculum_obe.modal.per_semester.analysis_lagging_empty'),
                'semester_chart' => [
                    'labels' => [__('curriculum_obe.modal.per_semester.semester_short', ['number' => 1])],
                    'readiness_values' => [0.0],
                    'running_values' => [0.0],
                    'inactive_values' => [0.0],
                    'is_running_flags' => [false],
                    'threshold_line' => [$thresholdPct],
                ],
                'component_chart' => [
                    'labels' => array_values($componentLabels),
                    'values' => [0.0, 0.0, 0.0, 0.0, 0.0],
                ],
                'component_items' => array_values(array_map(
                    fn (string $label): array => [
                        'label' => $label,
                        'done' => 0,
                        'total' => 0,
                        'pct' => 0.0,
                        'display_label' => '0,0% (0/0)',
                    ],
                    $componentLabels,
                )),
                'rows' => [],
                'footnote' => __('curriculum_obe.modal.per_semester.footnote'),
            ];
        }

        $courseIds = $items->pluck('course_id')->unique()->map(static fn (mixed $id): int => (int) $id)->values()->all();

        $withCpl = Schema::hasTable('course_cpl_mappings')
            ? CourseCplMapping::query()->whereIn('course_id', $courseIds)->distinct()->pluck('course_id')->map(static fn (mixed $v): int => (int) $v)->flip()->all()
            : [];

        $cpmkByCourse = [];
        $cpmkIds = [];
        if (Schema::hasTable('course_cpmks')) {
            $cpmkRows = CourseCpmk::query()->whereIn('course_id', $courseIds)->get(['id', 'course_id']);
            foreach ($cpmkRows as $row) {
                $cid = (int) $row->course_id;
                $cpmkByCourse[$cid][] = (int) $row->getKey();
                $cpmkIds[] = (int) $row->getKey();
            }
        }
        $withCpmk = array_fill_keys(array_keys($cpmkByCourse), true);

        $mappedCpmkSet = [];
        if ($cpmkIds !== [] && Schema::hasTable('course_cpmk_cpls')) {
            foreach (DB::table('course_cpmk_cpls')->whereIn('course_cpmk_id', $cpmkIds)->distinct()->pluck('course_cpmk_id') as $id) {
                $mappedCpmkSet[(int) $id] = true;
            }
        } elseif ($cpmkIds !== [] && Schema::hasTable('course_cpmk_cpl_mappings')) {
            foreach (DB::table('course_cpmk_cpl_mappings')->whereIn('course_cpmk_id', $cpmkIds)->distinct()->pluck('course_cpmk_id') as $id) {
                $mappedCpmkSet[(int) $id] = true;
            }
        }

        $withCpmkToCpl = [];
        foreach ($cpmkByCourse as $cid => $ids) {
            foreach ($ids as $cpmkId) {
                if (isset($mappedCpmkSet[$cpmkId])) {
                    $withCpmkToCpl[$cid] = true;
                    break;
                }
            }
        }

        $withRps = [];
        if (Schema::hasTable('course_rps')) {
            foreach (CourseRps::query()->whereIn('course_id', $courseIds)->pluck('course_id') as $cid) {
                $withRps[(int) $cid] = true;
            }
        }
        if (Schema::hasTable('course_learning_plans')) {
            foreach (CourseLearningPlan::query()->whereIn('course_id', $courseIds)->distinct()->pluck('course_id') as $cid) {
                $withRps[(int) $cid] = true;
            }
        }

        $withEvalPlan = Schema::hasTable('course_evaluation_components')
            ? CourseEvaluationComponent::query()
                ->whereIn('course_id', $courseIds)
                ->where('weight', '>', 0)
                ->distinct()
                ->pluck('course_id')
                ->map(static fn (mixed $v): int => (int) $v)
                ->flip()
                ->all()
            : [];

        $runningCourseIds = [];
        if (Schema::hasTable('lecture_classes')) {
            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->where('study_program_id', $curriculum->study_program_id)
                ->whereIn('course_id', $courseIds);

            $curriculumYear = trim((string) $curriculum->curriculum_year);
            if ($curriculumYear !== '' && Schema::hasColumn('lecture_classes', 'curriculum_year')) {
                $classQuery->where('curriculum_year', $curriculumYear);
            }

            foreach ($classQuery->distinct()->pluck('course_id') as $cid) {
                $runningCourseIds[(int) $cid] = true;
            }
        }

        $rows = [];
        $chartLabels = [];
        $chartReadinessValues = [];
        $chartRunningValues = [];
        $chartInactiveValues = [];
        $chartIsRunningFlags = [];
        $chartThresholdLine = [];

        $overallTotals = [
            'total' => 0,
            'mk_to_cpl' => 0,
            'cpmk' => 0,
            'cpmk_to_cpl' => 0,
            'rps' => 0,
            'eval_plan' => 0,
        ];

        $runningSemestersCount = 0;

        foreach ($items->groupBy('semester') as $semester => $group) {
            $semNum = (int) $semester;
            $mkTotal = $group->count();
            $mkMandatory = 0;
            $totalSks = 0.0;
            $mkToCplDone = 0;
            $cpmkDone = 0;
            $cpmkToCplDone = 0;
            $rpsDone = 0;
            $evalPlanDone = 0;
            $isRunning = false;

            foreach ($group as $item) {
                $cid = (int) $item->course_id;
                if ((bool) $item->is_mandatory) {
                    $mkMandatory++;
                }

                $credits = (float) ($item->course?->credits ?? 0);
                if ($credits <= 0) {
                    $credits = (float) ($item->course?->total_credits ?? 0);
                }
                $totalSks += $credits;

                if (isset($withCpl[$cid])) {
                    $mkToCplDone++;
                }
                if (isset($withCpmk[$cid])) {
                    $cpmkDone++;
                }
                if (isset($withCpmkToCpl[$cid])) {
                    $cpmkToCplDone++;
                }
                if (isset($withRps[$cid])) {
                    $rpsDone++;
                }
                if (isset($withEvalPlan[$cid])) {
                    $evalPlanDone++;
                }
                if (isset($runningCourseIds[$cid])) {
                    $isRunning = true;
                }
            }

            if ($isRunning) {
                $runningSemestersCount++;
            }

            $overallTotals['total'] += $mkTotal;
            $overallTotals['mk_to_cpl'] += $mkToCplDone;
            $overallTotals['cpmk'] += $cpmkDone;
            $overallTotals['cpmk_to_cpl'] += $cpmkToCplDone;
            $overallTotals['rps'] += $rpsDone;
            $overallTotals['eval_plan'] += $evalPlanDone;

            $semReadiness = $mkTotal > 0
                ? round((
                    (($mkToCplDone / $mkTotal) * 100.0)
                    + (($cpmkDone / $mkTotal) * 100.0)
                    + (($cpmkToCplDone / $mkTotal) * 100.0)
                    + (($rpsDone / $mkTotal) * 100.0)
                    + (($evalPlanDone / $mkTotal) * 100.0)
                ) / 5.0, 1)
                : 0.0;

            $semShort = __('curriculum_obe.modal.per_semester.semester_short', ['number' => $semNum]);
            $chartLabels[] = $semShort;
            $chartReadinessValues[] = $semReadiness;
            $chartRunningValues[] = $isRunning ? $semReadiness : 0.0;
            $chartInactiveValues[] = $isRunning ? 0.0 : $semReadiness;
            $chartIsRunningFlags[] = $isRunning;
            $chartThresholdLine[] = $thresholdPct;

            $rows[] = [
                'semester' => $semNum,
                'semester_short' => $semShort,
                'semester_label' => __('curriculum_obe.modal.per_semester.semester_label', ['number' => $semNum]),
                'is_running' => $isRunning,
                'status_label' => $isRunning
                    ? __('curriculum_obe.modal.per_semester.status_running')
                    : __('curriculum_obe.modal.per_semester.status_not_running'),
                'status_color' => $isRunning ? 'info' : 'gray',
                'mk_total' => $mkTotal,
                'mk_mandatory' => $mkMandatory,
                'mk_summary' => sprintf('%d (%d)', $mkTotal, $mkMandatory),
                'total_sks' => number_format($totalSks, 0, ',', '.'),
                'mk_to_cpl_done' => $mkToCplDone,
                'mk_to_cpl_total' => $mkTotal,
                'cpmk_done' => $cpmkDone,
                'cpmk_total' => $mkTotal,
                'cpmk_to_cpl_done' => $cpmkToCplDone,
                'cpmk_to_cpl_total' => $mkTotal,
                'rps_done' => $rpsDone,
                'rps_total' => $mkTotal,
                'eval_plan_done' => $evalPlanDone,
                'eval_plan_total' => $mkTotal,
                'readiness_pct' => $semReadiness,
                'readiness_label' => $this->formatPercent($semReadiness),
                'readiness_color' => $this->resolvePercentageColor($semReadiness),
            ];
        }

        // Consecutive ready semesters starting from Semester 1
        $consecutiveReady = 0;
        $expectedSem = 1;
        foreach ($rows as $row) {
            if ((int) $row['semester'] === $expectedSem && (float) $row['readiness_pct'] >= $thresholdPct) {
                $consecutiveReady++;
                $expectedSem++;
            } else {
                break;
            }
        }

        $consecutiveReadyLabel = match (true) {
            $consecutiveReady === 0 => __('curriculum_obe.modal.per_semester.consecutive_none'),
            $consecutiveReady === 1 => __('curriculum_obe.modal.per_semester.consecutive_single'),
            default => __('curriculum_obe.modal.per_semester.consecutive_range', ['end' => $consecutiveReady]),
        };

        $analysisWarnings = $consecutiveReady === 0
            ? __('curriculum_obe.modal.per_semester.analysis_warning_none')
            : __('curriculum_obe.modal.per_semester.analysis_ready_prefix', [
                'end' => $consecutiveReady,
                'threshold' => $thresholdPct,
            ]);

        // Overall 5 component completion percentages & most lagging component
        $overallTotalMk = max(0, (int) $overallTotals['total']);
        $componentValues = [];
        $componentItems = [];
        $lagging = null;

        foreach ($componentLabels as $key => $label) {
            $done = (int) ($overallTotals[$key] ?? 0);
            $pct = $overallTotalMk > 0 ? round(($done / $overallTotalMk) * 100.0, 1) : 0.0;
            $componentValues[] = $pct;
            $componentItems[] = [
                'label' => $label,
                'done' => $done,
                'total' => $overallTotalMk,
                'pct' => $pct,
                'display_label' => sprintf('%s (%d/%d)', $this->formatPercent($pct), $done, $overallTotalMk),
            ];

            if ($lagging === null || $pct < $lagging['pct']) {
                $lagging = [
                    'name' => $label,
                    'done' => $done,
                    'total' => $overallTotalMk,
                    'pct' => $pct,
                ];
            }
        }

        $analysisInfo = $lagging !== null && $overallTotalMk > 0
            ? __('curriculum_obe.modal.per_semester.analysis_lagging_info', [
                'name' => $lagging['name'],
                'done' => $lagging['done'],
                'total' => $lagging['total'],
                'pct' => $this->formatPercent((float) $lagging['pct']),
            ])
            : __('curriculum_obe.modal.per_semester.analysis_lagging_empty');

        return [
            'consecutive_ready_count' => $consecutiveReady,
            'consecutive_ready_label' => $consecutiveReadyLabel,
            'threshold_pct' => $thresholdPct,
            'total_semesters' => count($rows),
            'running_semesters_count' => $runningSemestersCount,
            'analysis_warnings' => $analysisWarnings,
            'analysis_warnings_color' => $consecutiveReady === 0 ? 'warning' : 'success',
            'analysis_info' => $analysisInfo,
            'semester_chart' => [
                'labels' => $chartLabels,
                'readiness_values' => $chartReadinessValues,
                'running_values' => $chartRunningValues,
                'inactive_values' => $chartInactiveValues,
                'is_running_flags' => $chartIsRunningFlags,
                'threshold_line' => $chartThresholdLine,
            ],
            'component_chart' => [
                'labels' => array_values($componentLabels),
                'values' => $componentValues,
            ],
            'component_items' => $componentItems,
            'rows' => $rows,
            'footnote' => __('curriculum_obe.modal.per_semester.footnote'),
        ];
    }

    /**
     * Build Tab 3 (Capaian CPL) payload: OBE/non-OBE info notice, 2-col summary card
     * (exact 5 left + 6 right metrics), and attainment table or clean empty state.
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    public function buildCapaianCplTabData(StudyProgramCurriculum $curriculum, array $metrics): array
    {
        $isObe = (bool) ($metrics['is_obe'] ?? false);
        $cplCount = (int) ($metrics['cpl_count'] ?? 0);
        $cplTargeted = (int) ($metrics['cpl_targeted'] ?? 0);

        $cpls = Schema::hasTable('study_program_cpls')
            ? StudyProgramCpl::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->with('universityCpl:id,target_score')
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get()
            : collect();

        $cplIds = $cpls->pluck('id')->map(static fn (mixed $v): int => (int) $v)->all();

        $scoresByCpl = collect();
        $scoresByStudent = collect();
        $hasScores = false;

        if ($cplIds !== [] && Schema::hasTable('student_cpl_scores')) {
            $rawScores = DB::table('student_cpl_scores')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->get();

            if ($rawScores->isNotEmpty()) {
                $hasScores = true;
                $scoresByCpl = $rawScores->groupBy('study_program_cpl_id');
                $scoresByStudent = $rawScores->groupBy('student_id');
            }
        }

        $hasDirectTarget = Schema::hasTable('study_program_cpls') && Schema::hasColumn('study_program_cpls', 'target_score');
        $cplTargetValues = [];
        foreach ($cpls as $cpl) {
            $val = $hasDirectTarget
                ? (float) ($cpl->getAttribute('target_score') ?? 0)
                : (float) ($cpl->universityCpl?->target_score ?? 0);
            if ($val > 0) {
                $cplTargetValues[(int) $cpl->getKey()] = $val;
            }
        }

        $avgCplTarget = $cplTargetValues !== []
            ? $this->formatPercent(round(array_sum($cplTargetValues) / count($cplTargetValues), 1))
            : null;
        $prodiTargetsLabel = $avgCplTarget !== null
            ? sprintf('%s / -', $avgCplTarget)
            : __('curriculum_obe.modal.capaian_cpl.not_configured');

        $cplRows = [];
        $achievedCount = 0;
        $avgList = [];
        $highestCpl = null;
        $lowestCpl = null;

        if ($hasScores) {
            $mandatoryCourseIds = Schema::hasTable('study_program_curriculum_courses')
                ? StudyProgramCurriculumCourse::query()
                    ->where('study_program_curriculum_id', $curriculum->getKey())
                    ->where('is_active', true)
                    ->where('is_mandatory', true)
                    ->pluck('course_id')
                    ->all()
                : [];

            $mkCountsByCpl = ($mandatoryCourseIds !== [] && Schema::hasTable('course_cpl_mappings'))
                ? CourseCplMapping::query()
                    ->whereIn('course_id', $mandatoryCourseIds)
                    ->whereIn('study_program_cpl_id', $cplIds)
                    ->selectRaw('study_program_cpl_id, COUNT(DISTINCT course_id) as cnt')
                    ->groupBy('study_program_cpl_id')
                    ->pluck('cnt', 'study_program_cpl_id')
                : collect();

            foreach ($cpls as $cpl) {
                $cplId = (int) $cpl->getKey();
                $targetVal = $cplTargetValues[$cplId] ?? 0.0;
                $groupScores = $scoresByCpl->get($cplId, collect());
                $avgVal = $groupScores->isNotEmpty() ? round((float) $groupScores->avg('score'), 1) : null;

                $passedStudents = 0;
                if ($targetVal > 0 && $groupScores->isNotEmpty()) {
                    $passedStudents = $groupScores->filter(static fn (object $s): bool => (float) ($s->score ?? 0) >= $targetVal)->count();
                }

                if ($avgVal !== null) {
                    $avgList[] = $avgVal;
                    if ($highestCpl === null || $avgVal > $highestCpl['score']) {
                        $highestCpl = ['code' => (string) $cpl->code, 'score' => $avgVal];
                    }
                    if ($lowestCpl === null || $avgVal < $lowestCpl['score']) {
                        $lowestCpl = ['code' => (string) $cpl->code, 'score' => $avgVal];
                    }
                }

                $statusLabel = __('curriculum_obe.modal.capaian_cpl.status_not_targeted');
                $statusColor = 'gray';
                if ($targetVal > 0 && $avgVal !== null) {
                    if ($avgVal >= $targetVal) {
                        $achievedCount++;
                        $statusLabel = __('curriculum_obe.modal.capaian_cpl.status_achieved');
                        $statusColor = 'success';
                    } else {
                        $statusLabel = __('curriculum_obe.modal.capaian_cpl.status_not_achieved');
                        $statusColor = 'danger';
                    }
                }

                $cplRows[] = [
                    'code' => (string) $cpl->code,
                    'description' => (string) ($cpl->description_id ?: '-'),
                    'mapped_mk_count' => (int) ($mkCountsByCpl->get($cplId) ?? 0),
                    'target_display' => $targetVal > 0 ? $this->formatPercent($targetVal) : '-',
                    'attainment_display' => $avgVal !== null ? $this->formatPercent($avgVal) : '-',
                    'students_passed_label' => $targetVal > 0
                        ? sprintf('%d / %d', $passedStudents, $groupScores->count())
                        : '-',
                    'status_label' => $statusLabel,
                    'status_color' => $statusColor,
                ];
            }
        }

        // Students passing all targeted CPLs
        $passedAllCount = 0;
        $totalScoredStudents = $scoresByStudent->count();
        if ($hasScores && $cplTargetValues !== []) {
            foreach ($scoresByStudent as $studentRows) {
                $scoreMap = [];
                foreach ($studentRows as $r) {
                    $scoreMap[(int) $r->study_program_cpl_id] = (float) ($r->score ?? 0);
                }
                $allMet = true;
                foreach ($cplTargetValues as $cid => $target) {
                    if (! isset($scoreMap[$cid]) || $scoreMap[$cid] < $target) {
                        $allMet = false;
                        break;
                    }
                }
                if ($allMet) {
                    $passedAllCount++;
                }
            }
        }

        $achievedCplLabel = $cplTargeted === 0
            ? __('curriculum_obe.modal.capaian_cpl.not_targeted')
            : sprintf('%d / %d', $achievedCount, $cplTargeted);

        $avgAttainmentLabel = $avgList !== []
            ? $this->formatPercent(round(array_sum($avgList) / count($avgList), 1))
            : '-';

        $studentsPassedAllLabel = $totalScoredStudents > 0 && $cplTargetValues !== []
            ? __('curriculum_obe.modal.capaian_cpl.students_passed_format', [
                'pct' => $this->formatPercent(round(($passedAllCount / $totalScoredStudents) * 100.0, 1)),
                'count' => $passedAllCount,
            ])
            : __('curriculum_obe.modal.capaian_cpl.students_passed_none');

        $highestLowestLabel = ($highestCpl !== null && $lowestCpl !== null)
            ? sprintf(
                '%s (%s) / %s (%s)',
                $highestCpl['code'],
                $this->formatPercent((float) $highestCpl['score']),
                $lowestCpl['code'],
                $this->formatPercent((float) $lowestCpl['score']),
            )
            : '- / -';

        return [
            'notice_text' => $isObe
                ? __('curriculum_obe.modal.capaian_cpl.notice_obe')
                : __('curriculum_obe.modal.capaian_cpl.notice_non_obe'),
            'left_metrics' => [
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.mk_total_mandatory'),
                    'value' => sprintf('%d / %d', (int) ($metrics['total_mk_count'] ?? 0), (int) ($metrics['mandatory_mk_count'] ?? 0)),
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.pl_cpl'),
                    'value' => sprintf('%d / %d', (int) ($metrics['pl_count'] ?? 0), $cplCount),
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.implemented_semesters'),
                    'value' => (string) ((int) ($metrics['implemented_semesters'] ?? 0)),
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.evaluated_mandatory_mk'),
                    'value' => sprintf(
                        '%d / %d (%s)',
                        (int) ($metrics['evaluated_courses_count'] ?? 0),
                        (int) ($metrics['mandatory_mk_count'] ?? 0),
                        $this->formatPercent((float) ($metrics['evaluated_courses_pct'] ?? 0.0)),
                    ),
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.evaluated_students'),
                    'value' => (string) ((int) ($metrics['assessed_students'] ?? 0)),
                ],
            ],
            'right_metrics' => [
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.prodi_targets'),
                    'value' => $prodiTargetsLabel,
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.realistic_targeted_cpl'),
                    'value' => sprintf('%d / %d', $cplTargeted, $cplCount),
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.achieved_cpl'),
                    'value' => $achievedCplLabel,
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.avg_cpl_attainment'),
                    'value' => $avgAttainmentLabel,
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.students_passed_all_cpl'),
                    'value' => $studentsPassedAllLabel,
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_cpl.metrics.highest_lowest_cpl'),
                    'value' => $highestLowestLabel,
                ],
            ],
            'has_scores' => $hasScores,
            'cpl_rows' => $cplRows,
            'empty_message' => __('curriculum_obe.modal.capaian_cpl.empty_scores'),
        ];
    }

    /**
     * Build Tab 4 (Pengukuran CPL) payload: filterable summary-per-CPL, student x CPL matrix,
     * and contributing MK/CPMK sources when CPL scores exist, or clean empty state otherwise.
     *
     * @return array<string, mixed>
     */
    public function buildPengukuranCplTabData(StudyProgramCurriculum $curriculum, string $cplFilter = ''): array
    {
        $emptyPayload = [
            'has_data' => false,
            'cpl_filter_options' => [],
            'summary_rows' => [],
            'student_matrix_headers' => [],
            'student_matrix_rows' => [],
            'source_courses' => [],
            'empty_message' => __('curriculum_obe.modal.pengukuran_cpl.empty_scores'),
        ];

        if (! Schema::hasTable('study_program_cpls') || ! Schema::hasTable('student_cpl_scores')) {
            return $emptyPayload;
        }

        $cpls = StudyProgramCpl::query()
            ->where('study_program_id', $curriculum->study_program_id)
            ->where('curriculum_year', $curriculum->curriculum_year)
            ->with('universityCpl:id,target_score')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        if ($cpls->isEmpty()) {
            return $emptyPayload;
        }

        $cplIds = $cpls->pluck('id')->map(static fn (mixed $v): int => (int) $v)->all();
        $rawScores = DB::table('student_cpl_scores')
            ->whereIn('study_program_cpl_id', $cplIds)
            ->get();

        if ($rawScores->isEmpty()) {
            return $emptyPayload;
        }

        $cplFilterOptions = [];
        foreach ($cpls as $cpl) {
            $cplFilterOptions[(string) $cpl->code] = sprintf('%s — %s', $cpl->code, str((string) $cpl->description_id)->limit(60));
        }

        $filteredCpls = $cplFilter !== ''
            ? $cpls->where('code', $cplFilter)->values()
            : $cpls;

        if ($filteredCpls->isEmpty()) {
            $filteredCpls = $cpls;
        }

        $hasDirectTarget = Schema::hasColumn('study_program_cpls', 'target_score');
        $scoresByCpl = $rawScores->groupBy('study_program_cpl_id');

        $summaryRows = [];
        foreach ($filteredCpls as $cpl) {
            $cid = (int) $cpl->getKey();
            $group = $scoresByCpl->get($cid, collect());
            $target = $hasDirectTarget
                ? (float) ($cpl->getAttribute('target_score') ?? 0)
                : (float) ($cpl->universityCpl?->target_score ?? 0);

            $count = $group->count();
            $passed = $target > 0
                ? $group->filter(static fn (object $r): bool => (float) ($r->score ?? 0) >= $target)->count()
                : 0;

            $summaryRows[] = [
                'code' => (string) $cpl->code,
                'description' => (string) ($cpl->description_id ?: '-'),
                'student_count' => $count,
                'avg_score' => $count > 0 ? $this->formatPercent(round((float) $group->avg('score'), 1)) : '-',
                'min_score' => $count > 0 ? $this->formatPercent(round((float) $group->min('score'), 1)) : '-',
                'max_score' => $count > 0 ? $this->formatPercent(round((float) $group->max('score'), 1)) : '-',
                'passed_label' => ($target > 0 && $count > 0)
                    ? sprintf('%d / %d (%s)', $passed, $count, $this->formatPercent(round(($passed / $count) * 100.0, 1)))
                    : '-',
            ];
        }

        // Student x CPL Matrix
        $matrixHeaders = $filteredCpls->pluck('code')->map(static fn (mixed $v): string => (string) $v)->values()->all();
        $studentIds = $rawScores->pluck('student_id')->filter()->unique()->all();
        $students = ($studentIds !== [] && Schema::hasTable('academic_students'))
            ? Student::query()
                ->withoutUnitScope()
                ->whereIn('id', $studentIds)
                ->get(['id', 'nim', 'full_name', 'cohort_year'])
                ->keyBy('id')
            : collect();

        $studentMatrixRows = [];
        foreach ($rawScores->groupBy('student_id') as $studentId => $studentScores) {
            $student = $students->get($studentId);
            $byCplId = $studentScores->keyBy('study_program_cpl_id');
            $cells = [];
            $vals = [];

            foreach ($filteredCpls as $cpl) {
                $entry = $byCplId->get($cpl->getKey());
                if ($entry !== null) {
                    $val = round((float) ($entry->score ?? 0), 1);
                    $vals[] = $val;
                    $cells[] = $this->formatPercent($val);
                } else {
                    $cells[] = '-';
                }
            }

            $studentMatrixRows[] = [
                'nim' => (string) ($student?->nim ?: '-'),
                'name' => (string) ($student?->full_name ?: '-'),
                'cohort' => (string) ($student?->cohort_year ?: '-'),
                'scores' => $cells,
                'average' => $vals !== [] ? $this->formatPercent(round(array_sum($vals) / count($vals), 1)) : '-',
            ];
        }

        // Contributing MK / CPMK source courses
        $sourceCourses = [];
        $filteredCplIds = $filteredCpls->pluck('id')->all();
        if (Schema::hasTable('course_cpl_mappings') && Schema::hasTable('lecture_classes')) {
            $mappedCourseIds = CourseCplMapping::query()
                ->whereIn('study_program_cpl_id', $filteredCplIds)
                ->distinct()
                ->pluck('course_id')
                ->all();

            if ($mappedCourseIds !== []) {
                $cplCodeByCourse = CourseCplMapping::query()
                    ->whereIn('course_id', $mappedCourseIds)
                    ->whereIn('study_program_cpl_id', $filteredCplIds)
                    ->join('study_program_cpls', 'study_program_cpls.id', '=', 'course_cpl_mappings.study_program_cpl_id')
                    ->get(['course_cpl_mappings.course_id', 'study_program_cpls.code'])
                    ->groupBy('course_id');

                $cpmkCounts = Schema::hasTable('course_cpmks')
                    ? CourseCpmk::query()
                        ->whereIn('course_id', $mappedCourseIds)
                        ->selectRaw('course_id, COUNT(*) as cnt')
                        ->groupBy('course_id')
                        ->pluck('cnt', 'course_id')
                    : collect();

                $classes = LectureClass::query()
                    ->withoutUnitScope()
                    ->where('study_program_id', $curriculum->study_program_id)
                    ->whereIn('course_id', $mappedCourseIds)
                    ->with(['course:id,code,name', 'academicPeriod:id,name'])
                    ->orderByDesc('ref_academic_period_id')
                    ->limit(50)
                    ->get();

                foreach ($classes as $cls) {
                    $codes = $cplCodeByCourse->get($cls->course_id, collect())->pluck('code')->unique()->implode(', ');
                    $sourceCourses[] = [
                        'course_code' => (string) ($cls->course?->code ?: '-'),
                        'course_name' => (string) ($cls->course?->name ?: '-'),
                        'class_name' => (string) ($cls->name ?: '-'),
                        'period_name' => (string) ($cls->academicPeriod?->name ?: '-'),
                        'cpmk_count' => (int) ($cpmkCounts->get($cls->course_id) ?? 0),
                        'cpl_codes' => $codes !== '' ? $codes : '-',
                    ];
                }
            }
        }

        return [
            'has_data' => true,
            'cpl_filter_options' => $cplFilterOptions,
            'summary_rows' => $summaryRows,
            'student_matrix_headers' => $matrixHeaders,
            'student_matrix_rows' => $studentMatrixRows,
            'source_courses' => $sourceCourses,
            'empty_message' => __('curriculum_obe.modal.pengukuran_cpl.empty_scores'),
        ];
    }

    /**
     * Build Tab 5 (Capaian PL) payload: 2-col summary card (exact 2 left + 2 right metrics)
     * and PL attainment table or clean empty state when no PL -> CPL mapping exists.
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    public function buildCapaianPlTabData(StudyProgramCurriculum $curriculum, array $metrics): array
    {
        $profiles = Schema::hasTable('study_program_graduate_profiles')
            ? StudyProgramGraduateProfile::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get()
            : collect();

        $plCount = $profiles->count();
        $plIds = $profiles->pluck('id')->map(static fn (mixed $v): int => (int) $v)->all();

        $mappingTable = null;
        if (Schema::hasTable('study_program_cpl_graduate_profiles')) {
            $mappingTable = 'study_program_cpl_graduate_profiles';
        } elseif (Schema::hasTable('cpl_graduate_profile_mappings')) {
            $mappingTable = 'cpl_graduate_profile_mappings';
        }

        $mappingsByPl = collect();
        if ($plIds !== [] && $mappingTable !== null) {
            $mappingsByPl = DB::table($mappingTable)
                ->whereIn('study_program_graduate_profile_id', $plIds)
                ->get()
                ->groupBy('study_program_graduate_profile_id');
        }

        $mappedPlCount = $mappingsByPl->count();
        $targetedPlCount = 0;
        $achievedPlCount = 0;
        $plAttainmentVals = [];
        $plRows = [];

        if ($mappedPlCount > 0) {
            $allMappedCplIds = $mappingsByPl->flatten()->pluck('study_program_cpl_id')->unique()->all();
            $cpls = Schema::hasTable('study_program_cpls')
                ? StudyProgramCpl::query()
                    ->whereIn('id', $allMappedCplIds)
                    ->with('universityCpl:id,target_score')
                    ->get()
                    ->keyBy('id')
                : collect();

            $hasDirectTarget = Schema::hasTable('study_program_cpls') && Schema::hasColumn('study_program_cpls', 'target_score');
            $cplAvgScores = ($allMappedCplIds !== [] && Schema::hasTable('student_cpl_scores'))
                ? DB::table('student_cpl_scores')
                    ->whereIn('study_program_cpl_id', $allMappedCplIds)
                    ->selectRaw('study_program_cpl_id, AVG(score) as avg_score')
                    ->groupBy('study_program_cpl_id')
                    ->pluck('avg_score', 'study_program_cpl_id')
                : collect();

            foreach ($profiles as $profile) {
                $pid = (int) $profile->getKey();
                $plMaps = $mappingsByPl->get($pid, collect());
                if ($plMaps->isEmpty()) {
                    continue;
                }

                $targetVals = [];
                $scoreVals = [];
                foreach ($plMaps as $map) {
                    $cid = (int) $map->study_program_cpl_id;
                    $cpl = $cpls->get($cid);
                    if ($cpl instanceof StudyProgramCpl) {
                        $t = $hasDirectTarget
                            ? (float) ($cpl->getAttribute('target_score') ?? 0)
                            : (float) ($cpl->universityCpl?->target_score ?? 0);
                        if ($t > 0) {
                            $targetVals[] = $t;
                        }
                    }
                    if ($cplAvgScores->has($cid)) {
                        $scoreVals[] = (float) $cplAvgScores->get($cid);
                    }
                }

                $plTarget = $targetVals !== [] ? round(array_sum($targetVals) / count($targetVals), 1) : null;
                $plScore = $scoreVals !== [] ? round(array_sum($scoreVals) / count($scoreVals), 1) : null;

                if ($plTarget !== null) {
                    $targetedPlCount++;
                }
                if ($plScore !== null) {
                    $plAttainmentVals[] = $plScore;
                }

                $statusLabel = __('curriculum_obe.modal.capaian_pl.status_not_measured');
                $statusColor = 'gray';
                if ($plTarget !== null && $plScore !== null) {
                    if ($plScore >= $plTarget) {
                        $achievedPlCount++;
                        $statusLabel = __('curriculum_obe.modal.capaian_pl.status_achieved');
                        $statusColor = 'success';
                    } else {
                        $statusLabel = __('curriculum_obe.modal.capaian_pl.status_not_achieved');
                        $statusColor = 'danger';
                    }
                }

                $plRows[] = [
                    'code' => (string) $profile->code,
                    'name' => (string) $profile->name,
                    'mapped_cpl_count' => $plMaps->count(),
                    'target_display' => $plTarget !== null ? $this->formatPercent($plTarget) : '-',
                    'attainment_display' => $plScore !== null ? $this->formatPercent($plScore) : '-',
                    'status_label' => $statusLabel,
                    'status_color' => $statusColor,
                ];
            }
        }

        return [
            'left_metrics' => [
                [
                    'label' => __('curriculum_obe.modal.capaian_pl.metrics.pl_mapped_to_cpl'),
                    'value' => sprintf('%d / %d', $mappedPlCount, $plCount),
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_pl.metrics.pl_targeted_from_cpl'),
                    'value' => sprintf('%d / %d', $targetedPlCount, $plCount),
                ],
            ],
            'right_metrics' => [
                [
                    'label' => __('curriculum_obe.modal.capaian_pl.metrics.pl_achieved'),
                    'value' => $targetedPlCount === 0
                        ? __('curriculum_obe.modal.capaian_pl.cpl_target_missing')
                        : sprintf('%d / %d', $achievedPlCount, $targetedPlCount),
                ],
                [
                    'label' => __('curriculum_obe.modal.capaian_pl.metrics.avg_pl_attainment'),
                    'value' => $plAttainmentVals !== []
                        ? $this->formatPercent(round(array_sum($plAttainmentVals) / count($plAttainmentVals), 1))
                        : '-',
                ],
            ],
            'has_mapping' => $plRows !== [],
            'pl_rows' => $plRows,
            'empty_message' => __('curriculum_obe.modal.capaian_pl.empty_mapping'),
        ];
    }

    /**
     * Build Tab 6 (Analisis Lengkap) with ALL 8 numbered sections computed from real DB data
     * and graceful empty states matching the reference screenshots verbatim.
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    public function buildFullAnalysisTabData(StudyProgramCurriculum $curriculum, array $metrics): array
    {
        $studyProgramId = (int) $curriculum->study_program_id;
        $curriculumYear = trim((string) $curriculum->curriculum_year);

        // Fetch student CPL scores if available
        $cplIds = Schema::hasTable('study_program_cpls')
            ? StudyProgramCpl::query()
                ->where('study_program_id', $studyProgramId)
                ->where('curriculum_year', $curriculumYear)
                ->pluck('id')
                ->map(static fn (mixed $v): int => (int) $v)
                ->all()
            : [];

        $cplScores = ($cplIds !== [] && Schema::hasTable('student_cpl_scores'))
            ? DB::table('student_cpl_scores')->whereIn('study_program_cpl_id', $cplIds)->get()
            : collect();

        $measuredStudentIds = $cplScores->pluck('student_id')->filter()->unique()->flip()->all();

        // Section 1: Analisis Capaian CPL per Angkatan
        $cohortRows = [];
        // Section 2: Cakupan Pengukuran Lulusan (real DB query on academic_students)
        $graduateCoverageRows = [];

        if (Schema::hasTable('academic_students')) {
            $students = Student::query()
                ->withoutUnitScope()
                ->where('study_program_id', $studyProgramId)
                ->get(['id', 'nim', 'full_name', 'cohort_year', 'entry_period_code', 'status', 'status_code']);

            $yudisiumApprovedIds = [];
            if ($students->isNotEmpty() && Schema::hasTable('yudisium_applications')) {
                $yudisiumApprovedIds = DB::table('yudisium_applications')
                    ->whereIn('student_id', $students->pluck('id')->all())
                    ->where(static function ($q): void {
                        $q->where('verification_status', 'approved')
                            ->orWhere('is_participant', true);
                    })
                    ->pluck('student_id')
                    ->map(static fn (mixed $v): int => (int) $v)
                    ->flip()
                    ->all();
            }

            $groupedByCohort = $students->groupBy(static function (Student $student): string {
                if ($student->cohort_year !== null && (int) $student->cohort_year > 0) {
                    return (string) $student->cohort_year;
                }
                $entryCode = trim((string) ($student->entry_period_code ?? ''));
                if (preg_match('/^(\d{4})/', $entryCode, $m) === 1) {
                    return $m[1];
                }

                return '-';
            })->sortKeysDesc();

            foreach ($groupedByCohort as $cohort => $cohortStudents) {
                $registered = $cohortStudents->count();
                $active = 0;
                $graduated = 0;
                $exited = 0;
                $measured = 0;

                foreach ($cohortStudents as $student) {
                    $sid = (int) $student->getKey();
                    $statusCode = strtoupper($this->stringifyEnumOrScalar($student->status_code));
                    $legacyStatus = strtolower($this->stringifyEnumOrScalar($student->status));

                    $isGraduated = $statusCode === 'L'
                        || $legacyStatus === 'graduated'
                        || isset($yudisiumApprovedIds[$sid]);

                    $isExited = in_array($statusCode, ['D', 'K', 'H', 'P', 'W', 'T', 'F', 'M', 'PN'], true)
                        || in_array($legacyStatus, ['dropped_out', 'withdrawn'], true);

                    if ($isGraduated) {
                        $graduated++;
                    } elseif ($isExited) {
                        $exited++;
                    } else {
                        $active++;
                    }

                    if (isset($measuredStudentIds[$sid])) {
                        $measured++;
                    }
                }

                $coveragePct = $registered > 0 ? round(($measured / $registered) * 100.0, 1) : 0.0;

                $graduateCoverageRows[] = [
                    'cohort' => (string) $cohort,
                    'registered' => $registered,
                    'active' => $active,
                    'graduated' => $graduated,
                    'exited' => $exited,
                    'measured' => $measured,
                    'coverage_label' => $this->formatPercent($coveragePct),
                ];

                if ($measured > 0) {
                    $cohortStudentIds = $cohortStudents->pluck('id')->all();
                    $cohortScoreRows = $cplScores->whereIn('student_id', $cohortStudentIds);
                    $cohortAvg = $cohortScoreRows->isNotEmpty()
                        ? round((float) $cohortScoreRows->avg('score'), 1)
                        : 0.0;

                    $cohortRows[] = [
                        'cohort' => (string) $cohort,
                        'students' => $measured,
                        'avg_label' => $this->formatPercent($cohortAvg),
                        'passed_label' => '-',
                    ];
                }
            }
        }

        // Section 3: Tren Capaian Tahunan
        $yearlyTrendRows = [];

        // Section 4: Distribusi Nilai CPL
        $gradeDistBuckets = [];
        if ($cplScores->isNotEmpty()) {
            $totalScoreCount = $cplScores->count();
            $buckets = [
                '≥ 80,0' => $cplScores->filter(static fn (object $r): bool => (float) ($r->score ?? 0) >= 80.0)->count(),
                '70,0 – 79,9' => $cplScores->filter(static fn (object $r): bool => (float) ($r->score ?? 0) >= 70.0 && (float) ($r->score ?? 0) < 80.0)->count(),
                '60,0 – 69,9' => $cplScores->filter(static fn (object $r): bool => (float) ($r->score ?? 0) >= 60.0 && (float) ($r->score ?? 0) < 70.0)->count(),
                '< 60,0' => $cplScores->filter(static fn (object $r): bool => (float) ($r->score ?? 0) < 60.0)->count(),
            ];
            foreach ($buckets as $range => $cnt) {
                $gradeDistBuckets[] = [
                    'range' => $range,
                    'count' => $cnt,
                    'pct_label' => $this->formatPercent($totalScoreCount > 0 ? round(($cnt / $totalScoreCount) * 100.0, 1) : 0.0),
                ];
            }
        }

        // Section 5 & 6: Akar Masalah CPMK & Mahasiswa Perlu Perhatian / Remedial
        $cpmkRootCauseRows = [];
        $remedialStudentRows = [];

        // Section 7: Perbandingan (Benchmark) across Faculty & University
        $benchmark = $this->buildBenchmarkAnalysisData($curriculum, $metrics);

        // Section 8: Ukuran Tidak Langsung + Tracer Study Lulusan
        $indirectData = $this->buildIndirectMeasuresData($curriculum);

        return [
            'cohort_analysis' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_1_heading'),
                'has_data' => $cohortRows !== [],
                'rows' => $cohortRows,
                'empty_message' => __('curriculum_obe.modal.analisis_lengkap.sec_1_empty'),
            ],
            'graduate_coverage' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_2_heading'),
                'intro' => __('curriculum_obe.modal.analisis_lengkap.sec_2_intro'),
                'rows' => $graduateCoverageRows,
                'empty_message' => __('curriculum_obe.modal.analisis_lengkap.sec_2_empty'),
                'graduate_cpl_note' => __('curriculum_obe.modal.analisis_lengkap.sec_2_note'),
            ],
            'yearly_trend' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_3_heading'),
                'has_data' => $yearlyTrendRows !== [],
                'rows' => $yearlyTrendRows,
                'empty_message' => __('curriculum_obe.modal.analisis_lengkap.sec_3_empty'),
            ],
            'grade_distribution' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_4_heading'),
                'has_data' => $gradeDistBuckets !== [],
                'buckets' => $gradeDistBuckets,
                'empty_message' => __('curriculum_obe.modal.analisis_lengkap.sec_4_empty'),
            ],
            'cpmk_root_cause' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_5_heading'),
                'has_data' => $cpmkRootCauseRows !== [],
                'rows' => $cpmkRootCauseRows,
                'empty_message' => __('curriculum_obe.modal.analisis_lengkap.sec_5_empty'),
            ],
            'remedial_students' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_6_heading'),
                'has_data' => $remedialStudentRows !== [],
                'rows' => $remedialStudentRows,
                'empty_message' => __('curriculum_obe.modal.analisis_lengkap.sec_6_empty'),
            ],
            'benchmark' => $benchmark,
            'indirect_measures' => $indirectData['indirect_measures'],
            'tracer_study' => $indirectData['tracer_study'],
        ];
    }

    /**
     * Compute Section 7 (Benchmark) comparing this curriculum against Faculty and University peers.
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    public function buildBenchmarkAnalysisData(StudyProgramCurriculum $curriculum, array $metrics): array
    {
        $currentProgram = $curriculum->studyProgram;
        $currentFacultyId = $currentProgram?->faculty_id ? (int) $currentProgram->faculty_id : null;
        $facultyName = (string) ($currentProgram?->faculty?->name ?: __('curriculum_obe.table.no_faculty'));
        $currentReadiness = (float) ($metrics['readiness_score'] ?? 0.0);
        $currentCplAvg = $metrics['cpl_attainment_score'] !== null ? (float) $metrics['cpl_attainment_score'] : null;

        $peerCurricula = Schema::hasTable('study_program_curricula')
            ? StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty'])
                ->where('curriculum_year', $curriculum->curriculum_year)
                ->whereHas('studyProgram', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('is_active', true))
                ->get()
            : collect([$curriculum]);

        if (! $peerCurricula->contains('id', $curriculum->getKey())) {
            $peerCurricula->push($curriculum);
        }

        $ptReadinessScores = [];
        $facultyReadinessScores = [];
        $ptCplScores = [];
        $facultyCplScores = [];
        $facultyBars = [];

        foreach ($peerCurricula as $peer) {
            $peerMetrics = $this->buildRowMetrics($peer);
            $peerScore = (float) ($peerMetrics['readiness_score'] ?? 0.0);
            $peerCpl = $peerMetrics['cpl_attainment_score'] !== null ? (float) $peerMetrics['cpl_attainment_score'] : null;
            $peerProgram = $peer->studyProgram;
            $peerFacultyId = $peerProgram?->faculty_id ? (int) $peerProgram->faculty_id : null;
            $isCurrent = (int) $peer->getKey() === (int) $curriculum->getKey();

            $ptReadinessScores[] = $peerScore;
            if ($peerCpl !== null) {
                $ptCplScores[] = $peerCpl;
            }

            if ($currentFacultyId !== null && $peerFacultyId === $currentFacultyId) {
                $facultyReadinessScores[] = $peerScore;
                if ($peerCpl !== null) {
                    $facultyCplScores[] = $peerCpl;
                }

                $headline = $this->formatProgramHeadline($peerProgram);
                $facultyBars[] = [
                    'program_name' => $headline,
                    'display_name' => $isCurrent ? '> '.$headline : $headline,
                    'score' => $peerScore,
                    'score_label' => $this->formatPercent($peerScore),
                    'is_current' => $isCurrent,
                    'bar_width' => max(0, min(100, (int) round($peerScore))),
                ];
            }
        }

        if ($facultyBars === []) {
            $headline = $this->formatProgramHeadline($currentProgram);
            $facultyReadinessScores = [$currentReadiness];
            $facultyBars[] = [
                'program_name' => $headline,
                'display_name' => '> '.$headline,
                'score' => $currentReadiness,
                'score_label' => $this->formatPercent($currentReadiness),
                'is_current' => true,
                'bar_width' => max(0, min(100, (int) round($currentReadiness))),
            ];
        }

        usort($facultyBars, static function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }

            return strcmp((string) $a['program_name'], (string) $b['program_name']);
        });

        $facultyAvgReadiness = $facultyReadinessScores !== []
            ? round(array_sum($facultyReadinessScores) / count($facultyReadinessScores), 1)
            : $currentReadiness;

        $ptAvgReadiness = $ptReadinessScores !== []
            ? round(array_sum($ptReadinessScores) / count($ptReadinessScores), 1)
            : $currentReadiness;

        $facultyRankReadiness = $this->computeRankLabel($currentReadiness, $facultyReadinessScores);
        $ptRankReadiness = $this->computeRankLabel($currentReadiness, $ptReadinessScores);

        $facultyAvgCplLabel = $facultyCplScores !== []
            ? $this->formatPercent(round(array_sum($facultyCplScores) / count($facultyCplScores), 1))
            : '-';
        $ptAvgCplLabel = $ptCplScores !== []
            ? $this->formatPercent(round(array_sum($ptCplScores) / count($ptCplScores), 1))
            : '-';

        $comparisonRows = [
            [
                'indicator' => __('curriculum_obe.modal.analisis_lengkap.sec_7_ind_readiness'),
                'current' => $this->formatPercent($currentReadiness),
                'faculty_avg' => $this->formatPercent($facultyAvgReadiness),
                'faculty_rank' => $facultyRankReadiness,
                'university_avg' => $this->formatPercent($ptAvgReadiness),
                'university_rank' => $ptRankReadiness,
            ],
            [
                'indicator' => __('curriculum_obe.modal.analisis_lengkap.sec_7_ind_avg_cpl'),
                'current' => $currentCplAvg !== null ? $this->formatPercent($currentCplAvg) : '-',
                'faculty_avg' => $facultyAvgCplLabel,
                'faculty_rank' => $currentCplAvg !== null ? $this->computeRankLabel($currentCplAvg, $facultyCplScores) : '-',
                'university_avg' => $ptAvgCplLabel,
                'university_rank' => $currentCplAvg !== null ? $this->computeRankLabel($currentCplAvg, $ptCplScores) : '-',
            ],
            [
                'indicator' => __('curriculum_obe.modal.analisis_lengkap.sec_7_ind_students_passed'),
                'current' => '-',
                'faculty_avg' => '-',
                'faculty_rank' => '-',
                'university_avg' => '-',
                'university_rank' => '-',
            ],
            [
                'indicator' => __('curriculum_obe.modal.analisis_lengkap.sec_7_ind_cpl_achieved'),
                'current' => '-',
                'faculty_avg' => '-',
                'faculty_rank' => '-',
                'university_avg' => '-',
                'university_rank' => '-',
            ],
        ];

        return [
            'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_7_heading'),
            'description' => __('curriculum_obe.modal.analisis_lengkap.sec_7_description'),
            'comparison_rows' => $comparisonRows,
            'faculty_bars_heading' => __('curriculum_obe.modal.analisis_lengkap.sec_7_faculty_bars_heading', ['faculty' => $facultyName]),
            'faculty_bars' => $facultyBars,
        ];
    }

    /**
     * Compute Section 8 (Ukuran Tidak Langsung) including real EDOM check and Tracer Study Lulusan.
     *
     * @return array{indirect_measures: array<string, mixed>, tracer_study: array<string, mixed>}
     */
    public function buildIndirectMeasuresData(StudyProgramCurriculum $curriculum): array
    {
        $studyProgramId = (int) $curriculum->study_program_id;

        // 1. Real EDOM check across lecture_class_questionnaire_answers & academic_evaluation_responses
        $edomCount = 0;
        $edomAvg = null;

        if (Schema::hasTable('lecture_class_questionnaire_answers') && Schema::hasTable('lecture_classes')) {
            $stats = DB::table('lecture_class_questionnaire_answers')
                ->join('lecture_classes', 'lecture_classes.id', '=', 'lecture_class_questionnaire_answers.lecture_class_id')
                ->where('lecture_classes.study_program_id', $studyProgramId)
                ->whereNotNull('lecture_class_questionnaire_answers.score')
                ->selectRaw('COUNT(*) as cnt, AVG(lecture_class_questionnaire_answers.score) as avg_score')
                ->first();

            if ($stats !== null && (int) ($stats->cnt ?? 0) > 0) {
                $edomCount += (int) $stats->cnt;
                $edomAvg = round((float) ($stats->avg_score ?? 0), 2);
            }
        }

        if ($edomCount === 0 && Schema::hasTable('academic_evaluation_responses') && Schema::hasTable('academic_students')) {
            $stats = DB::table('academic_evaluation_responses')
                ->join('academic_students', 'academic_students.id', '=', 'academic_evaluation_responses.student_id')
                ->where('academic_students.study_program_id', $studyProgramId)
                ->selectRaw('COUNT(*) as cnt, AVG(academic_evaluation_responses.average_score) as avg_score')
                ->first();

            if ($stats !== null && (int) ($stats->cnt ?? 0) > 0) {
                $edomCount += (int) $stats->cnt;
                $edomAvg = round((float) ($stats->avg_score ?? 0), 2);
            }
        }

        $edomHasData = $edomCount > 0;
        $edomDetail = $edomHasData
            ? __('curriculum_obe.modal.analisis_lengkap.sec_8_edom_summary', [
                'count' => $edomCount,
                'avg' => number_format((float) ($edomAvg ?? 0), 2, ',', '.'),
            ])
            : __('curriculum_obe.modal.analisis_lengkap.sec_8_edom_empty');

        $indirectRows = [
            [
                'instrument' => __('curriculum_obe.modal.analisis_lengkap.sec_8_edom'),
                'status_label' => $edomHasData
                    ? __('curriculum_obe.modal.analisis_lengkap.sec_8_status_available')
                    : __('curriculum_obe.modal.analisis_lengkap.sec_8_status_empty'),
                'status_color' => $edomHasData ? 'success' : 'gray',
                'detail' => $edomDetail,
            ],
            [
                'instrument' => __('curriculum_obe.modal.analisis_lengkap.sec_8_tracer'),
                'status_label' => __('curriculum_obe.modal.analisis_lengkap.sec_8_status_empty'),
                'status_color' => 'gray',
                'detail' => __('curriculum_obe.modal.analisis_lengkap.sec_8_tracer_empty'),
            ],
            [
                'instrument' => __('curriculum_obe.modal.analisis_lengkap.sec_8_user_survey'),
                'status_label' => __('curriculum_obe.modal.analisis_lengkap.sec_8_status_not_integrated'),
                'status_color' => 'gray',
                'detail' => __('curriculum_obe.modal.analisis_lengkap.sec_8_user_survey_empty'),
            ],
            [
                'instrument' => __('curriculum_obe.modal.analisis_lengkap.sec_8_perception'),
                'status_label' => __('curriculum_obe.modal.analisis_lengkap.sec_8_status_not_integrated'),
                'status_color' => 'gray',
                'detail' => __('curriculum_obe.modal.analisis_lengkap.sec_8_perception_empty'),
            ],
        ];

        $tracerStatuses = [
            'employed' => __('curriculum_obe.modal.analisis_lengkap.tracer_statuses.employed'),
            'entrepreneur' => __('curriculum_obe.modal.analisis_lengkap.tracer_statuses.entrepreneur'),
            'continuing_study' => __('curriculum_obe.modal.analisis_lengkap.tracer_statuses.continuing_study'),
            'not_working' => __('curriculum_obe.modal.analisis_lengkap.tracer_statuses.not_working'),
            'job_seeking' => __('curriculum_obe.modal.analisis_lengkap.tracer_statuses.job_seeking'),
        ];

        $statusBars = [];
        foreach ($tracerStatuses as $key => $label) {
            $statusBars[] = [
                'key' => $key,
                'label' => $label,
                'count' => 0,
                'percentage_label' => '0,0%',
                'bar_width' => 0,
            ];
        }

        $alignmentLabels = [
            'very_close' => __('curriculum_obe.modal.analisis_lengkap.tracer_alignments.very_close'),
            'close' => __('curriculum_obe.modal.analisis_lengkap.tracer_alignments.close'),
            'fairly_close' => __('curriculum_obe.modal.analisis_lengkap.tracer_alignments.fairly_close'),
            'less_close' => __('curriculum_obe.modal.analisis_lengkap.tracer_alignments.less_close'),
            'not_at_all' => __('curriculum_obe.modal.analisis_lengkap.tracer_alignments.not_at_all'),
        ];

        $fieldAlignment = [];
        foreach ($alignmentLabels as $key => $label) {
            $fieldAlignment[] = [
                'key' => $key,
                'label' => $label,
                'count' => 0,
                'percentage_label' => '0,0%',
                'bar_width' => 0,
            ];
        }

        return [
            'indirect_measures' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.sec_8_heading'),
                'rows' => $indirectRows,
            ],
            'tracer_study' => [
                'heading' => __('curriculum_obe.modal.analisis_lengkap.tracer_heading'),
                'description' => __('curriculum_obe.modal.analisis_lengkap.tracer_description'),
                'status_bars' => $statusBars,
                'field_alignment' => $fieldAlignment,
            ],
        ];
    }

    /**
     * Build Tab 7 (Temuan & Tindakan) numbered actionable findings with clickable academic links,
     * ALWAYS starting with "1. Rancang kurikulum OBE" when the curriculum is non-OBE.
     *
     * @param  array<string, mixed>  $metrics
     * @param  list<array<string, mixed>>  $readinessGroups
     * @param  array<string, ?string>  $urls
     * @return list<array<string, mixed>>
     */
    public function buildFindingsTabRows(array $metrics, array $readinessGroups, array $urls = []): array
    {
        $rawFindings = [];

        if (! (bool) ($metrics['is_obe'] ?? false)) {
            $rawFindings[] = [
                'title' => __('curriculum_obe.modal.temuan_tindakan.design_obe_title'),
                'description' => __('curriculum_obe.modal.temuan_tindakan.design_obe_desc'),
                'links' => [
                    ['label' => __('curriculum_obe.modal.readiness.sources.tahun_kurikulum'), 'url' => $urls['tahun_kurikulum'] ?? null],
                ],
            ];
        }

        if ((int) ($metrics['pl_count'] ?? 0) === 0) {
            $rawFindings[] = [
                'title' => __('curriculum_obe.modal.temuan_tindakan.no_pl_title'),
                'description' => __('curriculum_obe.modal.temuan_tindakan.no_pl_desc'),
                'links' => [
                    ['label' => __('curriculum_obe.modal.readiness.sources.manajemen_capaian'), 'url' => $urls['manajemen_capaian'] ?? null],
                ],
            ];
        }

        if ((int) ($metrics['cpl_count'] ?? 0) === 0) {
            $rawFindings[] = [
                'title' => __('curriculum_obe.modal.temuan_tindakan.no_cpl_title'),
                'description' => __('curriculum_obe.modal.temuan_tindakan.no_cpl_desc'),
                'links' => [
                    ['label' => __('curriculum_obe.modal.readiness.sources.manajemen_cpl'), 'url' => $urls['manajemen_cpl'] ?? null],
                ],
            ];
        }

        if ((int) ($metrics['mandatory_mk_count'] ?? 0) === 0) {
            $rawFindings[] = [
                'title' => __('curriculum_obe.modal.temuan_tindakan.no_courses_title'),
                'description' => __('curriculum_obe.modal.temuan_tindakan.no_courses_desc'),
                'links' => [
                    ['label' => __('curriculum_obe.modal.readiness.sources.kurikulum_prodi'), 'url' => $urls['kurikulum_prodi'] ?? null],
                    ['label' => __('curriculum_obe.modal.readiness.sources.mata_kuliah'), 'url' => $urls['mata_kuliah'] ?? null],
                ],
            ];
        }

        foreach ($readinessGroups as $group) {
            if (($group['key'] ?? '') === 'sub_cpmk') {
                continue;
            }

            foreach ((array) ($group['rows'] ?? []) as $row) {
                $total = (int) ($row['total'] ?? 0);
                $rawPct = $row['raw_pct'] ?? null;

                // Skip rows whose denominator is 0 when already covered by missing PL/CPL/MK findings,
                // OR include only actionable indicators below 80%.
                if ($total === 0) {
                    continue;
                }

                if ($rawPct !== null && (float) $rawPct >= 80.0) {
                    continue;
                }

                $rawFindings[] = [
                    'title' => __('curriculum_obe.modal.temuan_tindakan.indicator_title_format', [
                        'indicator' => (string) ($row['indicator'] ?? ''),
                    ]),
                    'description' => __('curriculum_obe.modal.temuan_tindakan.indicator_desc_format', [
                        'fulfilled' => (int) ($row['fulfilled'] ?? 0),
                        'total' => $total,
                        'pct' => (string) ($row['percentage_label'] ?? '-'),
                    ]),
                    'links' => (array) ($row['links'] ?? []),
                ];
            }
        }

        $numbered = [];
        foreach ($rawFindings as $idx => $item) {
            $num = $idx + 1;
            $numbered[] = [
                'number' => $num,
                'numbered_title' => sprintf('%d. %s', $num, $item['title']),
                'title' => $item['title'],
                'description' => $item['description'],
                'links' => $item['links'],
            ];
        }

        return $numbered;
    }

    /**
     * Compute rank label ("1 dari N") for a score against peer scores (higher is better).
     *
     * @param  list<float>  $scores
     */
    public function computeRankLabel(float $value, array $scores): string
    {
        if ($scores === []) {
            return '-';
        }

        $strictlyHigher = 0;
        foreach ($scores as $s) {
            if ($s > $value) {
                $strictlyHigher++;
            }
        }

        return __('curriculum_obe.modal.analisis_lengkap.sec_7_rank_format', [
            'rank' => $strictlyHigher + 1,
            'total' => count($scores),
        ]);
    }

    /**
     * Build a single flat readiness indicator row for Tab 1 (Kesiapan).
     *
     * @param  list<array{label: string, url: ?string}>  $links
     * @return array<string, mixed>
     */
    public function makeIndicatorRow(
        string $indicator,
        int $fulfilled,
        int $total,
        ?float $rawPct,
        array $links,
    ): array {
        return [
            'indicator' => $indicator,
            'fulfilled' => $fulfilled,
            'total' => $total,
            'raw_pct' => $rawPct,
            'percentage_label' => $total === 0 || $rawPct === null ? '-' : $this->formatPercent($rawPct),
            'percentage_color' => $this->resolvePercentageColor($total === 0 ? null : $rawPct),
            'links' => $links,
        ];
    }

    /**
     * Resolve semantic Filament 5 badge color for an indicator percentage chip.
     */
    public function resolvePercentageColor(?float $pct): string
    {
        if ($pct === null) {
            return 'gray';
        }

        return match (true) {
            $pct >= 80.0 => 'success',
            $pct >= 50.0 => 'warning',
            default => 'danger',
        };
    }

    /**
     * Safely compute a 1-decimal percentage or null when denominator is 0.
     */
    public function safePercent(int $numerator, int $denominator): ?float
    {
        if ($denominator <= 0) {
            return null;
        }

        return round(min(100.0, ($numerator / $denominator) * 100.0), 1);
    }

    /**
     * Build prioritized list of recommended next actions from missing OBE indicators.
     *
     * @return list<string>
     */
    public function resolveNextActionsList(
        bool $isObe,
        int $plCount,
        int $cplCount,
        int $mandatoryMkCount,
        ?float $cplToPlPct,
        ?float $cplToMandatoryMkPct,
        ?float $mkWithCplPct,
        ?float $mkWithCpmkPct,
        ?float $cpmkToCplPct,
        ?float $mkWithRpsPct,
        ?float $cplTargetedPct,
        ?float $cpmkTargetedPct,
        ?float $cpmkAssessedPct,
        ?float $evaluatedCoursesPct,
    ): array {
        $actions = [];

        if (! $isObe) {
            $actions[] = $mandatoryMkCount > 0
                ? __('curriculum_obe.next_actions.set_as_obe')
                : __('curriculum_obe.next_actions.design_obe');
        }

        if ($plCount === 0) {
            $actions[] = __('curriculum_obe.next_actions.add_pl');
        }

        if ($cplCount === 0) {
            $actions[] = __('curriculum_obe.next_actions.add_cpl');
        } elseif (($cplToPlPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpl_to_pl');
        }

        if ($cplCount > 0 && ($cplToMandatoryMkPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpl_to_mk');
        }

        if ($mandatoryMkCount > 0 && ($mkWithCplPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpl_to_mk');
        }

        if ($mandatoryMkCount > 0 && ($mkWithCpmkPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.add_cpmk');
        }

        if (($cpmkToCplPct ?? 0.0) < 80.0 && $mandatoryMkCount > 0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpmk_to_cpl');
        }

        if ($mandatoryMkCount > 0 && ($mkWithRpsPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.add_rps');
        }

        if ($cplCount > 0 && ($cplTargetedPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.set_cpl_target');
        }

        if ($mandatoryMkCount > 0 && ($cpmkTargetedPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.set_cpmk_target');
        }

        if ($mandatoryMkCount > 0 && ($cpmkAssessedPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.setup_cpmk_assessment');
        }

        if ($mandatoryMkCount > 0 && ($evaluatedCoursesPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.evaluate_courses');
        }

        return array_values(array_unique($actions));
    }

    /**
     * Render aligned label/value micro-rows cleanly for table columns 3, 4, and 5.
     *
     * @param  list<array{0: string, 1: string}>  $rows
     */
    public function renderMicroRowsHtml(array $rows, string $minWidth): HtmlString
    {
        $items = [];
        foreach ($rows as [$label, $value]) {
            $items[] = '<div style="display: flex; align-items: baseline; justify-content: space-between; gap: 0.5rem; font-size: 0.72rem; line-height: 1.35;">'
                .'<span style="opacity: 0.72;">'.e($label).'</span>'
                .'<span style="font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">'.e($value).'</span>'
                .'</div>';
        }

        return new HtmlString(
            '<div style="display: grid; gap: 0.14rem; min-width: '.$minWidth.';">'
            .implode('', $items)
            .'</div>'
        );
    }
}
