<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisExam;
use App\Models\Academic\FinalThesisExamExaminer;
use App\Models\Academic\FinalThesisExamRequirement;
use App\Models\Academic\FinalThesisGradeElement;
use App\Models\Academic\FinalThesisMember;
use App\Models\Academic\FinalThesisRequirementCheck;
use App\Models\Academic\FinalThesisStageComposition;
use App\Models\Academic\FinalThesisStageScore;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\Reference\RefClassroom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Data Tugas Akhir:
 * - Syarat & Jadwal Ujian (requirements checklist, uploads, validation dates, exam schedules, recap notes)
 * - Nilai per Tahap (supervisor & examiner score matrices, Nilai Tahap calculation & Rincian Perhitungan)
 * - Komposisi Nilai (role weights, lecturer portions, native Repeater component weights, Reset/Kosongkan Komposisi)
 * - Riwayat Nilai (chronological exam attempt selector and read-only score & notes snapshot)
 *
 * All helper methods are public and cross-panel URLs always pass panel: 'academic'.
 */
class FinalThesisExamAndGradeService
{
    public const DEFAULT_EXAM_STAGE_NAME = 'Sidang Skripsi';

    public function __construct(
        public readonly FinalThesisService $finalThesisService,
    ) {}

    /**
     * Localized room type options for Jadwal Ujian Tugas Akhir.
     *
     * @return array<string, string>
     */
    public static function roomTypeOptions(): array
    {
        return [
            FinalThesisExam::ROOM_TYPE_OFFLINE => __('academic.final_theses.exams.room_types.offline'),
            FinalThesisExam::ROOM_TYPE_ONLINE => __('academic.final_theses.exams.room_types.online'),
        ];
    }

    /**
     * Active campus classroom options keyed by ref_classrooms.id.
     *
     * @return array<int, string>
     */
    public function getRoomOptions(): array
    {
        if (! Schema::hasTable('ref_classrooms')) {
            return [];
        }

        return RefClassroom::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (RefClassroom $room): array => [
                (int) $room->getKey() => sprintf('%s - %s', (string) $room->code, (string) $room->name),
            ])
            ->all();
    }

    /**
     * Active grade element options pulling from FinalThesisGradeElement first,
     * falling back to ThesisProposalGradeElement when empty.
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
                        (int) $element->getKey() => (string) $element->name,
                    ])
                    ->all();
            }
        }

        if (! Schema::hasTable('thesis_proposal_grade_elements')) {
            return [];
        }

        return ThesisProposalGradeElement::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (ThesisProposalGradeElement $element): array => [
                (int) $element->getKey() => (string) $element->name,
            ])
            ->all();
    }

    /**
     * Format a percentage value with Indonesian comma decimal separator (e.g. "100,00%").
     */
    public function formatPercent(float $value): string
    {
        return number_format($value, 2, ',', '.').'%';
    }

    /**
     * Format a nullable numeric score with Indonesian comma decimal separator (e.g. "85,50") or fallback.
     */
    public function formatScore(?float $value, string $fallback = '-'): string
    {
        if ($value === null) {
            return $fallback;
        }

        return number_format($value, 2, ',', '.');
    }

    /**
     * Resolve exam-bearing stages from stage_snapshots (falling back to defaultStageDefinitions).
     *
     * @return list<array{order: int, name: string, has_exam: bool, weight_pct: float, weight_label: string}>
     */
    public function resolveExamStages(FinalThesis $thesis): array
    {
        $allStages = $this->finalThesisService->resolveActiveStageDefinitions($thesis);
        $examStages = array_values(array_filter(
            $allStages,
            static fn (array $stage): bool => (bool) ($stage['has_exam'] ?? false),
        ));

        if ($examStages === []) {
            $examStages = [
                [
                    'order' => 2,
                    'name' => self::DEFAULT_EXAM_STAGE_NAME,
                    'has_exam' => true,
                    'weight_pct' => 0.00,
                ],
            ];
        }

        return array_map(fn (array $stage): array => [
            'order' => (int) $stage['order'],
            'name' => (string) $stage['name'],
            'has_exam' => true,
            'weight_pct' => (float) $stage['weight_pct'],
            'weight_label' => $this->formatPercent((float) $stage['weight_pct']),
        ], $examStages);
    }

    /**
     * Build complete logic-free payload for Syarat & Jadwal Ujian page.
     *
     * @return array<string, mixed>
     */
    public function buildRequirementsAndExamsData(FinalThesis $thesis, ?string $activeStageName = null): array
    {
        $stages = $this->resolveExamStages($thesis);
        $resolvedStage = $stages[0]['name'];

        if (filled($activeStageName)) {
            $needle = trim((string) $activeStageName);
            foreach ($stages as $stage) {
                if (strcasecmp($stage['name'], $needle) === 0) {
                    $resolvedStage = $stage['name'];
                    break;
                }
            }
        }

        $allChecks = Schema::hasTable('final_thesis_requirement_checks')
            ? $thesis->requirementChecks()->get()->keyBy('final_thesis_exam_requirement_id')
            : collect();

        $allRequirements = Schema::hasTable('final_thesis_exam_requirements')
            ? FinalThesisExamRequirement::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('stage_name')
            : collect();

        $stageTabs = [];
        $activeItems = [];
        $activeAllMet = true;
        $activeAllValidated = false;

        foreach ($stages as $stage) {
            $stageName = $stage['name'];
            /** @var Collection<int, FinalThesisExamRequirement> $stageReqs */
            $stageReqs = $allRequirements->get($stageName, collect());

            $stageMet = true;
            $stageValidatedCount = 0;
            $stageItems = [];

            foreach ($stageReqs->values() as $idx => $req) {
                /** @var FinalThesisRequirementCheck|null $check */
                $check = $allChecks->get((int) $req->getKey());
                $isValidated = (bool) ($check?->is_validated ?? false);

                if ($req->is_required && ! $isValidated) {
                    $stageMet = false;
                }

                if ($isValidated) {
                    $stageValidatedCount++;
                }

                $filePath = filled($check?->file_path) ? trim((string) $check->file_path) : null;
                $fileName = $filePath !== null
                    ? (filled($check?->original_filename) ? (string) $check->original_filename : basename($filePath))
                    : null;
                $fileUrl = $filePath !== null ? Storage::disk('public')->url($filePath) : null;

                $stageItems[] = [
                    'no' => $idx + 1,
                    'requirement_id' => (int) $req->getKey(),
                    'stage_name' => $stageName,
                    'name' => (string) $req->name,
                    'description' => trim((string) ($req->description ?? '')),
                    'is_required' => (bool) $req->is_required,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'file_url' => $fileUrl,
                    'is_validated' => $isValidated,
                    'validated_at' => $check?->validated_at?->toDateString(),
                    'validated_at_formatted' => $check?->validated_at instanceof Carbon
                        ? $this->finalThesisService->formatDateShort($check->validated_at)
                        : '-',
                ];
            }

            $stageAllValidated = $stageItems !== [] && $stageValidatedCount === count($stageItems);

            $stageTabs[] = [
                'order' => $stage['order'],
                'name' => $stageName,
                'tab_label' => sprintf('%d. %s', $stage['order'], $stageName),
                'weight_pct' => $stage['weight_pct'],
                'weight_label' => $stage['weight_label'],
                'all_requirements_met' => $stageMet,
                'requirements_count' => count($stageItems),
                'validated_count' => $stageValidatedCount,
                'is_active' => strcasecmp($stageName, $resolvedStage) === 0,
            ];

            if (strcasecmp($stageName, $resolvedStage) === 0) {
                $activeItems = $stageItems;
                $activeAllMet = $stageMet;
                $activeAllValidated = $stageAllValidated;
            }
        }

        $recap = $this->buildExamNotesRecap($thesis, $resolvedStage);

        return [
            'active_stage_name' => $resolvedStage,
            'stages' => $stageTabs,
            'requirements' => $activeItems,
            'all_requirements_met' => $activeAllMet,
            'all_validated' => $activeAllValidated,
            'recap' => $recap,
        ];
    }

    /**
     * Transactionally persist uploaded requirement files and validation checkboxes,
     * auto-stamping validated_at = today() on validation and clearing when unchecked.
     *
     * @param  array<int|string, array{requirement_id?: int, file_path?: ?string, original_filename?: ?string, is_validated?: bool}>  $items
     */
    public function saveRequirementChecks(FinalThesis $thesis, array $items, ?int $userId): int
    {
        if ($items === []) {
            return 0;
        }

        return DB::transaction(static function () use ($thesis, $items, $userId): int {
            $savedCount = 0;

            foreach ($items as $key => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $requirementId = is_numeric($row['requirement_id'] ?? null)
                    ? (int) $row['requirement_id']
                    : (is_numeric($key) ? (int) $key : 0);

                if ($requirementId <= 0) {
                    continue;
                }

                /** @var FinalThesisRequirementCheck|null $existing */
                $existing = FinalThesisRequirementCheck::query()
                    ->where('final_thesis_id', (int) $thesis->getKey())
                    ->where('final_thesis_exam_requirement_id', $requirementId)
                    ->first();

                $isValidated = (bool) ($row['is_validated'] ?? false);
                $filePath = array_key_exists('file_path', $row)
                    ? (filled($row['file_path']) ? trim((string) $row['file_path']) : null)
                    : $existing?->file_path;

                $originalFilename = array_key_exists('original_filename', $row)
                    ? (filled($row['original_filename']) ? trim((string) $row['original_filename']) : ($filePath !== null ? basename($filePath) : null))
                    : ($filePath !== null ? ($existing?->original_filename ?: basename($filePath)) : null);

                $validatedAt = null;
                $validatedBy = null;

                if ($isValidated) {
                    $validatedAt = $existing?->is_validated && $existing->validated_at !== null
                        ? $existing->validated_at
                        : today();
                    $validatedBy = $existing?->is_validated && $existing->validated_by !== null
                        ? $existing->validated_by
                        : $userId;
                }

                FinalThesisRequirementCheck::query()->updateOrCreate(
                    [
                        'final_thesis_id' => (int) $thesis->getKey(),
                        'final_thesis_exam_requirement_id' => $requirementId,
                    ],
                    [
                        'file_path' => $filePath,
                        'original_filename' => $originalFilename,
                        'is_validated' => $isValidated,
                        'validated_at' => $validatedAt,
                        'validated_by' => $validatedBy,
                    ],
                );

                $savedCount++;
            }

            return $savedCount;
        });
    }

    /**
     * Save (create or update) a FinalThesisExam schedule, sync examiners, and keep
     * final_thesis_members (examiners) and final_theses.exam_* synced for TA reports & Monitoring Ruang.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function saveThesisExam(
        FinalThesis $thesis,
        array $data,
        ?FinalThesisExam $exam = null,
    ): FinalThesisExam {
        $stageName = trim((string) ($data['stage_name'] ?? self::DEFAULT_EXAM_STAGE_NAME));
        if ($stageName === '') {
            $stageName = self::DEFAULT_EXAM_STAGE_NAME;
        }

        $roomType = (string) ($data['room_type'] ?? FinalThesisExam::ROOM_TYPE_OFFLINE);
        if (! in_array($roomType, [FinalThesisExam::ROOM_TYPE_OFFLINE, FinalThesisExam::ROOM_TYPE_ONLINE], true)) {
            $roomType = FinalThesisExam::ROOM_TYPE_OFFLINE;
        }

        $examDate = trim((string) ($data['exam_date'] ?? ''));
        $startTime = substr(trim((string) ($data['start_time'] ?? '')), 0, 5);
        $endTime = substr(trim((string) ($data['end_time'] ?? '')), 0, 5);
        $roomId = is_numeric($data['room_id'] ?? null) && (int) $data['room_id'] > 0
            ? (int) $data['room_id']
            : null;
        $meetingUrl = filled($data['meeting_url'] ?? null) ? trim((string) $data['meeting_url']) : null;

        $errors = [];

        if ($examDate === '') {
            $errors['exam_date'] = __('academic.final_theses.exams.validation.exam_date_required');
        }

        if ($startTime === '' || $endTime === '' || strcmp($endTime, $startTime) <= 0) {
            $errors['end_time'] = __('academic.final_theses.exams.validation.end_time_after_start');
        }

        if ($roomType === FinalThesisExam::ROOM_TYPE_OFFLINE && $roomId === null) {
            $errors['room_id'] = __('academic.final_theses.exams.validation.room_required_offline');
        }

        $examinerIds = $this->extractOrderedExaminerIds($data);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $examinerNotes = $this->buildExaminerNotesPayload($data, $examinerIds);
        $supervisorNotes = $this->buildSupervisorNotesPayload($thesis, $data);

        return DB::transaction(function () use (
            $thesis,
            $exam,
            $stageName,
            $data,
            $roomType,
            $examDate,
            $startTime,
            $endTime,
            $roomId,
            $meetingUrl,
            $examinerIds,
            $examinerNotes,
            $supervisorNotes,
        ): FinalThesisExam {
            $attemptNumber = $exam instanceof FinalThesisExam
                ? (int) $exam->attempt_number
                : ((int) FinalThesisExam::query()
                    ->where('final_thesis_id', (int) $thesis->getKey())
                    ->where('stage_name', $stageName)
                    ->max('attempt_number') + 1);

            $payload = [
                'final_thesis_id' => (int) $thesis->getKey(),
                'stage_name' => $stageName,
                'attempt_number' => max(1, $attemptNumber),
                'is_retake' => (bool) ($data['is_retake'] ?? false),
                'room_type' => $roomType,
                'exam_date' => $examDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room_id' => $roomType === FinalThesisExam::ROOM_TYPE_OFFLINE ? $roomId : null,
                'meeting_url' => $roomType === FinalThesisExam::ROOM_TYPE_ONLINE ? $meetingUrl : null,
                'examiner_notes' => $examinerNotes,
                'supervisor_notes' => $supervisorNotes,
            ];

            if ($exam instanceof FinalThesisExam) {
                $exam->update($payload);
                $savedExam = $exam;
            } else {
                /** @var FinalThesisExam $savedExam */
                $savedExam = FinalThesisExam::query()->create($payload);
            }

            FinalThesisExamExaminer::query()
                ->where('final_thesis_exam_id', (int) $savedExam->getKey())
                ->delete();

            foreach ($examinerIds as $idx => $employeeId) {
                FinalThesisExamExaminer::query()->create([
                    'final_thesis_exam_id' => (int) $savedExam->getKey(),
                    'employee_id' => $employeeId,
                    'sort_order' => $idx + 1,
                ]);
            }

            $this->syncThesisSummaryFromLatestExam($thesis);

            return $savedExam->fresh(['room', 'examExaminers.lecturer', 'examiners']) ?? $savedExam;
        });
    }

    /**
     * Delete a FinalThesisExam attempt and resync parent FinalThesis exam metadata & examiners.
     */
    public function deleteThesisExam(FinalThesisExam $exam): void
    {
        $thesis = $exam->finalThesis;

        DB::transaction(function () use ($exam, $thesis): void {
            $exam->delete();

            if ($thesis instanceof FinalThesis) {
                $this->syncThesisSummaryFromLatestExam($thesis);
            }
        });
    }

    /**
     * Synchronize final_theses.exam_* and final_thesis_members (role = examiner) from the latest exam.
     */
    public function syncThesisSummaryFromLatestExam(FinalThesis $thesis): void
    {
        /** @var FinalThesisExam|null $latestExam */
        $latestExam = FinalThesisExam::query()
            ->where('final_thesis_id', (int) $thesis->getKey())
            ->with('examExaminers')
            ->orderByDesc('exam_date')
            ->orderByDesc('attempt_number')
            ->orderByDesc('id')
            ->first();

        if (! $latestExam instanceof FinalThesisExam) {
            return;
        }

        $thesis->forceFill([
            'exam_date' => $latestExam->exam_date,
            'exam_start_time' => $latestExam->start_time,
            'exam_end_time' => $latestExam->end_time,
            'exam_room_id' => $latestExam->room_type === FinalThesisExam::ROOM_TYPE_OFFLINE
                ? $latestExam->room_id
                : null,
        ])->saveQuietly();

        $examinerIds = $latestExam->examExaminers
            ->sortBy('sort_order')
            ->pluck('employee_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        FinalThesisMember::query()
            ->where('final_thesis_id', (int) $thesis->getKey())
            ->where('role', FinalThesisMember::ROLE_EXAMINER)
            ->delete();

        foreach ($examinerIds as $idx => $employeeId) {
            FinalThesisMember::query()->create([
                'final_thesis_id' => (int) $thesis->getKey(),
                'employee_id' => $employeeId,
                'role' => FinalThesisMember::ROLE_EXAMINER,
                'sort_order' => $idx + 1,
            ]);
        }
    }

    /**
     * Build Rekap Catatan Ujian Tugas Akhir payload (Penguji | Pembimbing tabs).
     *
     * @return array{examiners: list<array<string, string>>, supervisors: list<array<string, string>>}
     */
    public function buildExamNotesRecap(FinalThesis $thesis, ?string $stageName = null): array
    {
        if (! Schema::hasTable('final_thesis_exams')) {
            return ['examiners' => [], 'supervisors' => []];
        }

        $query = FinalThesisExam::query()
            ->where('final_thesis_id', (int) $thesis->getKey())
            ->orderBy('exam_date')
            ->orderBy('attempt_number')
            ->orderBy('id');

        if (filled($stageName)) {
            $query->where('stage_name', trim((string) $stageName));
        }

        $exams = $query->get();
        $examinerRecap = [];
        $supervisorRecap = [];

        foreach ($exams as $exam) {
            $dateLabel = $this->finalThesisService->formatDateShort($exam->exam_date);
            $stageLabel = sprintf(
                '%s (%s)',
                (string) $exam->stage_name,
                __('academic.final_theses.exams.attempt_label', ['number' => (int) $exam->attempt_number]),
            );

            foreach ((array) ($exam->examiner_notes ?? []) as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $note = trim((string) ($entry['note'] ?? ''));
                if ($note === '') {
                    continue;
                }

                $examinerRecap[] = [
                    'lecturer_name' => (string) ($entry['lecturer_name'] ?? '-'),
                    'role_label' => (string) ($entry['role_label'] ?? __('academic.final_theses.examiners_heading')),
                    'stage_name' => $stageLabel,
                    'exam_date' => $dateLabel,
                    'note' => $note,
                ];
            }

            foreach ((array) ($exam->supervisor_notes ?? []) as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $note = trim((string) ($entry['note'] ?? ''));
                if ($note === '') {
                    continue;
                }

                $supervisorRecap[] = [
                    'lecturer_name' => (string) ($entry['lecturer_name'] ?? '-'),
                    'role_label' => (string) ($entry['role_label'] ?? __('academic.final_theses.advisors_heading')),
                    'stage_name' => $stageLabel,
                    'exam_date' => $dateLabel,
                    'note' => $note,
                ];
            }
        }

        return [
            'examiners' => $examinerRecap,
            'supervisors' => $supervisorRecap,
        ];
    }

    /**
     * Extract form defaults for editing an existing FinalThesisExam inside modal.
     *
     * @return array<string, mixed>
     */
    public function extractExamFormData(FinalThesisExam $exam): array
    {
        $exam->loadMissing('examExaminers');

        $data = [
            'stage_name' => (string) $exam->stage_name,
            'is_retake' => (bool) $exam->is_retake,
            'room_type' => (string) $exam->room_type,
            'exam_date' => $exam->exam_date?->toDateString(),
            'start_time' => substr((string) $exam->start_time, 0, 5),
            'end_time' => substr((string) $exam->end_time, 0, 5),
            'room_id' => $exam->room_id,
            'meeting_url' => $exam->meeting_url,
            'examiner_1_id' => null,
            'examiner_2_id' => null,
            'examiner_3_id' => null,
            'examiner_note_1' => null,
            'examiner_note_2' => null,
            'examiner_note_3' => null,
        ];

        $notesByEmp = [];
        foreach ((array) ($exam->examiner_notes ?? []) as $item) {
            if (is_array($item) && is_numeric($item['employee_id'] ?? null)) {
                $notesByEmp[(int) $item['employee_id']] = (string) ($item['note'] ?? '');
            }
        }

        foreach ($exam->examExaminers->values() as $idx => $examiner) {
            $slot = $idx + 1;
            if ($slot > 3) {
                break;
            }
            $empId = (int) $examiner->employee_id;
            $data["examiner_{$slot}_id"] = $empId;
            $data["examiner_note_{$slot}"] = $notesByEmp[$empId] ?? null;
        }

        foreach ((array) ($exam->supervisor_notes ?? []) as $item) {
            if (is_array($item) && is_numeric($item['employee_id'] ?? null)) {
                $data['supervisor_note_'.(int) $item['employee_id']] = (string) ($item['note'] ?? '');
            }
        }

        return $data;
    }

    /**
     * Resolve grading stage tabs for Nilai per Tahap, Komposisi Nilai, and Riwayat Nilai.
     * Falls back to a single "Ujian Terakhir" (100,00%) tab when stage weights sum to < 100.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     stage_name: ?string,
     *     weight_pct: float,
     *     weight_label: string,
     *     is_fallback_scheme: bool
     * }>
     */
    public function resolveGradingTabs(FinalThesis $thesis): array
    {
        $stages = $this->finalThesisService->resolveActiveStageDefinitions($thesis);
        $weightedStages = array_values(array_filter(
            $stages,
            static fn (array $stage): bool => (float) ($stage['weight_pct'] ?? 0) > 0.0,
        ));

        $totalWeight = array_reduce(
            $weightedStages,
            static fn (float $carry, array $item): float => $carry + (float) $item['weight_pct'],
            0.0,
        );

        if ($totalWeight < 99.99 || $weightedStages === []) {
            return [
                [
                    'key' => FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM,
                    'label' => __('academic.final_theses.stage_grades.fallback_tab_label'),
                    'stage_name' => null,
                    'weight_pct' => 100.00,
                    'weight_label' => $this->formatPercent(100.00),
                    'is_fallback_scheme' => true,
                ],
            ];
        }

        return array_map(fn (array $stage): array => [
            'key' => (string) $stage['name'],
            'label' => sprintf('%d. %s', (int) $stage['order'], (string) $stage['name']),
            'stage_name' => (string) $stage['name'],
            'weight_pct' => (float) $stage['weight_pct'],
            'weight_label' => $this->formatPercent((float) $stage['weight_pct']),
            'is_fallback_scheme' => false,
        ], $weightedStages);
    }

    /**
     * Compute equal portions summing to strictly 100.00 across ordered lecturer IDs.
     *
     * @param  list<int>  $employeeIds
     * @return array<int, float>
     */
    public function computeEqualPortions(array $employeeIds): array
    {
        $ids = array_values(array_unique(array_filter($employeeIds, static fn (int $id): bool => $id > 0)));
        $count = count($ids);

        if ($count === 0) {
            return [];
        }

        $base = floor((10000 / $count)) / 100;
        $remainder = round(100.00 - ($base * $count), 2);
        $portions = [];

        foreach ($ids as $idx => $id) {
            $portions[$id] = round($base + ($idx === 0 ? $remainder : 0.0), 2);
        }

        return $portions;
    }

    /**
     * Return persisted FinalThesisStageComposition or initialize clean default composition
     * (0% role weights, equal lecturer portions, empty components).
     */
    public function getOrInitComposition(FinalThesis $thesis, string $stageKey): FinalThesisStageComposition
    {
        $normalizedKey = trim($stageKey) !== '' ? trim($stageKey) : FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;

        /** @var FinalThesisStageComposition|null $existing */
        $existing = FinalThesisStageComposition::query()
            ->where('final_thesis_id', (int) $thesis->getKey())
            ->where('stage_key', $normalizedKey)
            ->first();

        if ($existing instanceof FinalThesisStageComposition) {
            return $existing;
        }

        $supervisors = $this->resolveSupervisorsList($thesis);
        $latestExam = $this->resolveLatestExamForStage($thesis, $normalizedKey);
        $examiners = $this->resolveExaminersListFromExam($latestExam);

        $supPortions = $this->computeEqualPortions(array_column($supervisors, 'employee_id'));
        $exmPortions = $this->computeEqualPortions(array_column($examiners, 'employee_id'));

        /** @var FinalThesisStageComposition $created */
        $created = FinalThesisStageComposition::query()->create([
            'final_thesis_id' => (int) $thesis->getKey(),
            'stage_key' => $normalizedKey,
            'supervisor_role_weight' => 0.00,
            'examiner_role_weight' => 0.00,
            'supervisor_portions' => $supPortions,
            'examiner_portions' => $exmPortions,
            'supervisor_components' => [],
            'examiner_components' => [],
        ]);

        return $created;
    }

    /**
     * Resolve the latest FinalThesisExam applicable for a given stage key.
     */
    public function resolveLatestExamForStage(FinalThesis $thesis, string $stageKey): ?FinalThesisExam
    {
        if (! Schema::hasTable('final_thesis_exams')) {
            return null;
        }

        $query = FinalThesisExam::query()
            ->where('final_thesis_id', (int) $thesis->getKey())
            ->with(['room', 'examExaminers.lecturer']);

        if ($stageKey !== FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM && $stageKey !== '') {
            $query->where('stage_name', $stageKey);
        }

        return $query
            ->orderByDesc('exam_date')
            ->orderByDesc('attempt_number')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Build complete logic-free view payload for Nilai per Tahap (View & Edit modes + Rincian Perhitungan).
     *
     * @return array<string, mixed>
     */
    public function buildStageGradesViewData(FinalThesis $thesis, string $stageKey): array
    {
        $tabs = $this->resolveGradingTabs($thesis);
        $activeTab = $tabs[0];

        foreach ($tabs as $tab) {
            if ($tab['key'] === $stageKey) {
                $activeTab = $tab;
                break;
            }
        }

        $resolvedStageKey = (string) $activeTab['key'];
        $composition = $this->getOrInitComposition($thesis, $resolvedStageKey);

        $supervisors = $this->resolveSupervisorsList($thesis);
        $latestExam = $this->resolveLatestExamForStage($thesis, $resolvedStageKey);
        $examiners = $this->resolveExaminersListFromExam($latestExam);

        $supComponents = $this->normalizeComponentsList($composition->supervisor_components);
        $exmComponents = $this->normalizeComponentsList($composition->examiner_components);

        $supPortions = $this->resolveEffectivePortions($supervisors, $composition->supervisor_portions);
        $exmPortions = $this->resolveEffectivePortions($examiners, $composition->examiner_portions);

        // Load persisted scores for supervisors (final_thesis_exam_id IS NULL)
        $supScoresMap = $this->loadScoreMap(
            thesisId: (int) $thesis->getKey(),
            stageKey: $resolvedStageKey,
            examId: null,
            role: FinalThesisStageScore::ROLE_SUPERVISOR,
        );

        // Load persisted scores for examiners on latest exam
        $exmScoresMap = $latestExam instanceof FinalThesisExam
            ? $this->loadScoreMap(
                thesisId: (int) $thesis->getKey(),
                stageKey: $resolvedStageKey,
                examId: (int) $latestExam->getKey(),
                role: FinalThesisStageScore::ROLE_EXAMINER,
            )
            : [];

        $supervisorMatrix = $this->buildRoleScoreMatrix(
            role: FinalThesisStageScore::ROLE_SUPERVISOR,
            roleLabel: __('academic.final_theses.advisors_heading'),
            lecturers: $supervisors,
            components: $supComponents,
            portions: $supPortions,
            roleWeight: (float) $composition->supervisor_role_weight,
            scoresMap: $supScoresMap,
        );

        $examinerMatrix = $this->buildRoleScoreMatrix(
            role: FinalThesisStageScore::ROLE_EXAMINER,
            roleLabel: __('academic.final_theses.examiners_heading'),
            lecturers: $examiners,
            components: $exmComponents,
            portions: $exmPortions,
            roleWeight: (float) $composition->examiner_role_weight,
            scoresMap: $exmScoresMap,
        );

        $stageTotal = round(
            (float) $supervisorMatrix['contribution'] + (float) $examinerMatrix['contribution'],
            2,
        );

        $stageWeightPct = (float) $activeTab['weight_pct'];
        $stageWeightedContribution = round($stageTotal * ($stageWeightPct / 100.0), 2);

        $calculationSteps = [
            'stage_label' => (string) $activeTab['label'],
            'stage_weight_label' => (string) $activeTab['weight_label'],
            'roles' => [
                [
                    'role_label' => __('academic.final_theses.advisors_heading'),
                    'role_weight_label' => $this->formatPercent((float) $composition->supervisor_role_weight),
                    'lecturers' => $supervisorMatrix['breakdown_rows'],
                    'role_score_formatted' => $supervisorMatrix['role_score_formatted'],
                    'contribution_formatted' => $supervisorMatrix['contribution_formatted'],
                    'has_lecturers' => $supervisors !== [],
                ],
                [
                    'role_label' => __('academic.final_theses.examiners_heading'),
                    'role_weight_label' => $this->formatPercent((float) $composition->examiner_role_weight),
                    'lecturers' => $examinerMatrix['breakdown_rows'],
                    'role_score_formatted' => $examinerMatrix['role_score_formatted'],
                    'contribution_formatted' => $examinerMatrix['contribution_formatted'],
                    'has_lecturers' => $latestExam instanceof FinalThesisExam && $examiners !== [],
                ],
            ],
            'stage_score' => $stageTotal,
            'stage_score_formatted' => $this->formatScore($stageTotal, '0,00'),
            'stage_weighted_contribution_formatted' => $this->formatScore($stageWeightedContribution, '0,00'),
        ];

        return [
            'stage_key' => $resolvedStageKey,
            'tabs' => $tabs,
            'active_tab' => $activeTab,
            'is_fallback_scheme' => (bool) $activeTab['is_fallback_scheme'],
            'has_exam' => $latestExam instanceof FinalThesisExam,
            'latest_exam_id' => $latestExam?->getKey(),
            'latest_exam_summary' => $latestExam instanceof FinalThesisExam
                ? $this->formatExamSummaryLine($latestExam)
                : null,
            'exam_requirements_url' => FinalThesisResource::getUrl(
                'exam-requirements',
                ['record' => $thesis],
                panel: 'academic',
            ),
            'supervisor_matrix' => $supervisorMatrix,
            'examiner_matrix' => $examinerMatrix,
            'stage_total' => $stageTotal,
            'stage_total_formatted' => $this->formatScore($stageTotal, '0,00'),
            'calculation_steps' => $calculationSteps,
        ];
    }

    /**
     * Validate and save supervisor & examiner stage scores inside DB::transaction
     * WITHOUT modifying any KRS grades.
     *
     * @param  array<int|string, array<string, mixed>>  $supervisorMatrix
     * @param  array<int|string, array<string, mixed>>  $examinerMatrix
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function saveStageScores(
        FinalThesis $thesis,
        string $stageKey,
        array $supervisorMatrix,
        array $examinerMatrix,
    ): array {
        $normalizedKey = trim($stageKey) !== '' ? trim($stageKey) : FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;
        $latestExam = $this->resolveLatestExamForStage($thesis, $normalizedKey);

        $errors = [];
        $parsedSupervisor = $this->validateScoreMatrix($supervisorMatrix, 'supervisorInputs', $errors);
        $parsedExaminer = $latestExam instanceof FinalThesisExam
            ? $this->validateScoreMatrix($examinerMatrix, 'examinerInputs', $errors)
            : [];

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(static function () use (
            $thesis,
            $normalizedKey,
            $latestExam,
            $parsedSupervisor,
            $parsedExaminer,
        ): void {
            foreach ($parsedSupervisor as $employeeId => $components) {
                foreach ($components as $componentKey => $score) {
                    $existing = FinalThesisStageScore::query()
                        ->where('final_thesis_id', (int) $thesis->getKey())
                        ->where('stage_key', $normalizedKey)
                        ->whereNull('final_thesis_exam_id')
                        ->where('scorer_role', FinalThesisStageScore::ROLE_SUPERVISOR)
                        ->where('employee_id', $employeeId)
                        ->where('component_key', $componentKey)
                        ->first();

                    if ($existing instanceof FinalThesisStageScore) {
                        $existing->update(['score' => $score]);
                    } else {
                        FinalThesisStageScore::query()->create([
                            'final_thesis_id' => (int) $thesis->getKey(),
                            'stage_key' => $normalizedKey,
                            'final_thesis_exam_id' => null,
                            'scorer_role' => FinalThesisStageScore::ROLE_SUPERVISOR,
                            'employee_id' => $employeeId,
                            'component_key' => $componentKey,
                            'score' => $score,
                        ]);
                    }
                }
            }

            if ($latestExam instanceof FinalThesisExam) {
                foreach ($parsedExaminer as $employeeId => $components) {
                    foreach ($components as $componentKey => $score) {
                        FinalThesisStageScore::query()->updateOrCreate(
                            [
                                'final_thesis_id' => (int) $thesis->getKey(),
                                'stage_key' => $normalizedKey,
                                'final_thesis_exam_id' => (int) $latestExam->getKey(),
                                'scorer_role' => FinalThesisStageScore::ROLE_EXAMINER,
                                'employee_id' => $employeeId,
                                'component_key' => $componentKey,
                            ],
                            [
                                'score' => $score,
                            ],
                        );
                    }
                }
            }
        });

        return $this->buildStageGradesViewData($thesis, $normalizedKey);
    }

    /**
     * Build logic-free view payload for Komposisi Nilai (View & Edit modes).
     *
     * @return array<string, mixed>
     */
    public function buildCompositionViewData(FinalThesis $thesis, string $stageKey): array
    {
        $tabs = $this->resolveGradingTabs($thesis);
        $activeTab = $tabs[0];

        foreach ($tabs as $tab) {
            if ($tab['key'] === $stageKey) {
                $activeTab = $tab;
                break;
            }
        }

        $resolvedStageKey = (string) $activeTab['key'];
        $composition = $this->getOrInitComposition($thesis, $resolvedStageKey);

        $supervisors = $this->resolveSupervisorsList($thesis);
        $latestExam = $this->resolveLatestExamForStage($thesis, $resolvedStageKey);
        $examiners = $this->resolveExaminersListFromExam($latestExam);

        $supWeight = round((float) $composition->supervisor_role_weight, 2);
        $exmWeight = round((float) $composition->examiner_role_weight, 2);

        $supPortions = $this->resolveEffectivePortions($supervisors, $composition->supervisor_portions);
        $exmPortions = $this->resolveEffectivePortions($examiners, $composition->examiner_portions);

        $supRows = $this->buildEvaluatorPortionRows($supervisors, $supPortions, $supWeight);
        $exmRows = $this->buildEvaluatorPortionRows($examiners, $exmPortions, $exmWeight);

        $supPortionSum = round(array_sum(array_column($supRows, 'portion')), 2);
        $exmPortionSum = round(array_sum(array_column($exmRows, 'portion')), 2);
        $totalRoleWeight = round($supWeight + ($examiners !== [] ? $exmWeight : 0.0), 2);

        $supComponents = $this->normalizeComponentsList($composition->supervisor_components);
        $exmComponents = $this->normalizeComponentsList($composition->examiner_components);

        $supCompSum = round(array_sum(array_column($supComponents, 'weight')), 2);
        $exmCompSum = round(array_sum(array_column($exmComponents, 'weight')), 2);

        return [
            'stage_key' => $resolvedStageKey,
            'tabs' => $tabs,
            'active_tab' => $activeTab,
            'supervisor_role_weight' => $supWeight,
            'supervisor_role_weight_formatted' => $this->formatPercent($supWeight),
            'examiner_role_weight' => $exmWeight,
            'examiner_role_weight_formatted' => $this->formatPercent($exmWeight),
            'has_supervisors' => $supervisors !== [],
            'has_examiners' => $examiners !== [],
            'supervisor_rows' => $supRows,
            'examiner_rows' => $exmRows,
            'supervisor_portion_sum' => $supPortionSum,
            'supervisor_portion_sum_formatted' => $this->formatPercent($supPortionSum),
            'supervisor_portion_valid' => $supervisors === [] || abs($supPortionSum - 100.0) <= 0.01,
            'examiner_portion_sum' => $exmPortionSum,
            'examiner_portion_sum_formatted' => $this->formatPercent($exmPortionSum),
            'examiner_portion_valid' => $examiners === [] || abs($exmPortionSum - 100.0) <= 0.01,
            'total_role_weight' => $totalRoleWeight,
            'total_role_weight_formatted' => $this->formatPercent($totalRoleWeight),
            'total_role_weight_valid' => abs($totalRoleWeight - 100.0) <= 0.01,
            'supervisor_components' => $supComponents,
            'supervisor_components_sum' => $supCompSum,
            'supervisor_components_sum_formatted' => $supComponents !== []
                ? $this->formatPercent($supCompSum)
                : __('academic.final_theses.composition.unfilled'),
            'supervisor_components_valid' => $supComponents === [] || abs($supCompSum - 100.0) <= 0.01,
            'examiner_components' => $exmComponents,
            'examiner_components_sum' => $exmCompSum,
            'examiner_components_sum_formatted' => $exmComponents !== []
                ? $this->formatPercent($exmCompSum)
                : __('academic.final_theses.composition.unfilled'),
            'examiner_components_valid' => $exmComponents === [] || abs($exmCompSum - 100.0) <= 0.01,
        ];
    }

    /**
     * Validate and save stage composition (role weights, lecturer portions, and Repeater components)
     * inside DB::transaction without mutating KRS grades.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function saveStageComposition(
        FinalThesis $thesis,
        string $stageKey,
        array $payload,
    ): FinalThesisStageComposition {
        $normalizedKey = trim($stageKey) !== '' ? trim($stageKey) : FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;
        $supervisors = $this->resolveSupervisorsList($thesis);
        $latestExam = $this->resolveLatestExamForStage($thesis, $normalizedKey);
        $examiners = $this->resolveExaminersListFromExam($latestExam);

        $errors = [];

        $supWeight = $this->parseNumericPercentage($payload['supervisor_role_weight'] ?? 0);
        $exmWeight = $examiners !== []
            ? $this->parseNumericPercentage($payload['examiner_role_weight'] ?? 0)
            : 0.0;

        if ($supWeight < 0 || $supWeight > 100) {
            $errors['supervisorRoleWeight'] = __('academic.final_theses.composition.validation.weight_range');
        }

        if ($exmWeight < 0 || $exmWeight > 100) {
            $errors['examinerRoleWeight'] = __('academic.final_theses.composition.validation.weight_range');
        }

        if (($supWeight + $exmWeight) > 100.01) {
            $errors['supervisorRoleWeight'] = __('academic.final_theses.composition.validation.total_role_weight_exceeds');
        }

        $supPortions = $this->validatePortions(
            lecturers: $supervisors,
            rawPortions: is_array($payload['supervisor_portions'] ?? null) ? $payload['supervisor_portions'] : [],
            errorKey: 'supervisorPortions',
            errors: $errors,
        );

        $exmPortions = $this->validatePortions(
            lecturers: $examiners,
            rawPortions: is_array($payload['examiner_portions'] ?? null) ? $payload['examiner_portions'] : [],
            errorKey: 'examinerPortions',
            errors: $errors,
        );

        $elementMap = $this->getGradeElementOptions();

        $supComponents = $this->validateComponentsPayload(
            rawComponents: is_array($payload['supervisor_components'] ?? null) ? $payload['supervisor_components'] : [],
            elementMap: $elementMap,
            errorKey: 'supervisor_components',
            errors: $errors,
        );

        $exmComponents = $examiners !== []
            ? $this->validateComponentsPayload(
                rawComponents: is_array($payload['examiner_components'] ?? null) ? $payload['examiner_components'] : [],
                elementMap: $elementMap,
                errorKey: 'examiner_components',
                errors: $errors,
            )
            : [];

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(static function () use (
            $thesis,
            $normalizedKey,
            $supWeight,
            $exmWeight,
            $supPortions,
            $exmPortions,
            $supComponents,
            $exmComponents,
        ): FinalThesisStageComposition {
            return FinalThesisStageComposition::query()->updateOrCreate(
                [
                    'final_thesis_id' => (int) $thesis->getKey(),
                    'stage_key' => $normalizedKey,
                ],
                [
                    'supervisor_role_weight' => round($supWeight, 2),
                    'examiner_role_weight' => round($exmWeight, 2),
                    'supervisor_portions' => $supPortions,
                    'examiner_portions' => $exmPortions,
                    'supervisor_components' => $supComponents,
                    'examiner_components' => $exmComponents,
                ],
            );
        });
    }

    /**
     * Reset composition to default grading rules (50/50 when examiners exist, else 100/0,
     * equal lecturer portions summing to 100%, and default active grade components summing to 100%)
     * without modifying KRS grades.
     */
    public function resetStageComposition(FinalThesis $thesis, string $stageKey): FinalThesisStageComposition
    {
        $normalizedKey = trim($stageKey) !== '' ? trim($stageKey) : FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;
        $supervisors = $this->resolveSupervisorsList($thesis);
        $latestExam = $this->resolveLatestExamForStage($thesis, $normalizedKey);
        $examiners = $this->resolveExaminersListFromExam($latestExam);

        $hasExaminers = $examiners !== [];
        $supRoleWeight = $hasExaminers ? 50.00 : 100.00;
        $exmRoleWeight = $hasExaminers ? 50.00 : 0.00;

        $supPortions = $this->computeEqualPortions(array_column($supervisors, 'employee_id'));
        $exmPortions = $this->computeEqualPortions(array_column($examiners, 'employee_id'));
        $defaultComponents = $this->resolveDefaultRuleComponents();

        return DB::transaction(static function () use (
            $thesis,
            $normalizedKey,
            $supRoleWeight,
            $exmRoleWeight,
            $supPortions,
            $exmPortions,
            $defaultComponents,
            $hasExaminers,
        ): FinalThesisStageComposition {
            return FinalThesisStageComposition::query()->updateOrCreate(
                [
                    'final_thesis_id' => (int) $thesis->getKey(),
                    'stage_key' => $normalizedKey,
                ],
                [
                    'supervisor_role_weight' => $supRoleWeight,
                    'examiner_role_weight' => $exmRoleWeight,
                    'supervisor_portions' => $supPortions,
                    'examiner_portions' => $exmPortions,
                    'supervisor_components' => $defaultComponents,
                    'examiner_components' => $hasExaminers ? $defaultComponents : [],
                ],
            );
        });
    }

    /**
     * Clear stage composition (role weights = 0%, components = [], equal portions retained)
     * without modifying KRS grades.
     */
    public function clearStageComposition(FinalThesis $thesis, string $stageKey): FinalThesisStageComposition
    {
        $normalizedKey = trim($stageKey) !== '' ? trim($stageKey) : FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;
        $supervisors = $this->resolveSupervisorsList($thesis);
        $latestExam = $this->resolveLatestExamForStage($thesis, $normalizedKey);
        $examiners = $this->resolveExaminersListFromExam($latestExam);

        $supPortions = $this->computeEqualPortions(array_column($supervisors, 'employee_id'));
        $exmPortions = $this->computeEqualPortions(array_column($examiners, 'employee_id'));

        return DB::transaction(static function () use (
            $thesis,
            $normalizedKey,
            $supPortions,
            $exmPortions,
        ): FinalThesisStageComposition {
            return FinalThesisStageComposition::query()->updateOrCreate(
                [
                    'final_thesis_id' => (int) $thesis->getKey(),
                    'stage_key' => $normalizedKey,
                ],
                [
                    'supervisor_role_weight' => 0.00,
                    'examiner_role_weight' => 0.00,
                    'supervisor_portions' => $supPortions,
                    'examiner_portions' => $exmPortions,
                    'supervisor_components' => [],
                    'examiner_components' => [],
                ],
            );
        });
    }

    /**
     * Build complete logic-free payload for Riwayat Nilai child page.
     *
     * @return array<string, mixed>
     */
    public function buildScoreHistoryData(
        FinalThesis $thesis,
        string $stageKey,
        ?int $selectedExamId = null,
    ): array {
        $tabs = $this->resolveGradingTabs($thesis);
        $activeTab = $tabs[0];

        foreach ($tabs as $tab) {
            if ($tab['key'] === $stageKey) {
                $activeTab = $tab;
                break;
            }
        }

        $resolvedStageKey = (string) $activeTab['key'];

        $examsQuery = FinalThesisExam::query()
            ->where('final_thesis_id', (int) $thesis->getKey())
            ->with(['room', 'examExaminers.lecturer'])
            ->orderBy('exam_date')
            ->orderBy('attempt_number')
            ->orderBy('id');

        if ($resolvedStageKey !== FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM && $resolvedStageKey !== '') {
            $examsQuery->where('stage_name', $resolvedStageKey);
        }

        $exams = Schema::hasTable('final_thesis_exams') ? $examsQuery->get() : collect();
        $examOptions = [];

        foreach ($exams as $exam) {
            $examOptions[(int) $exam->getKey()] = $this->formatExamAttemptOption($exam);
        }

        $selectedExam = null;
        if ($selectedExamId !== null && $selectedExamId > 0) {
            $selectedExam = $exams->firstWhere('id', $selectedExamId);
        }

        $snapshot = null;
        if ($selectedExam instanceof FinalThesisExam) {
            $composition = $this->getOrInitComposition($thesis, $resolvedStageKey);
            $examiners = $this->resolveExaminersListFromExam($selectedExam);
            $exmComponents = $this->normalizeComponentsList($composition->examiner_components);
            $exmPortions = $this->resolveEffectivePortions($examiners, $composition->examiner_portions);

            $scoresMap = $this->loadScoreMap(
                thesisId: (int) $thesis->getKey(),
                stageKey: $resolvedStageKey,
                examId: (int) $selectedExam->getKey(),
                role: FinalThesisStageScore::ROLE_EXAMINER,
            );

            // If exam scores were recorded under components that were later cleared, inspect historical keys gracefully
            if ($exmComponents === [] && $scoresMap !== []) {
                $exmComponents = $this->inferHistoricalComponents($scoresMap);
            }

            $matrix = $this->buildRoleScoreMatrix(
                role: FinalThesisStageScore::ROLE_EXAMINER,
                roleLabel: __('academic.final_theses.examiners_heading'),
                lecturers: $examiners,
                components: $exmComponents,
                portions: $exmPortions,
                roleWeight: (float) $composition->examiner_role_weight,
                scoresMap: $scoresMap,
            );

            $scoredValues = array_values(array_filter(
                array_map(static fn (array $row): ?float => $row['total_score'], $matrix['breakdown_rows']),
                static fn (?float $v): bool => $v !== null,
            ));

            $overallAverage = $scoredValues !== []
                ? round(array_sum($scoredValues) / count($scoredValues), 2)
                : null;

            $roomLabel = $selectedExam->room_type === FinalThesisExam::ROOM_TYPE_ONLINE
                ? __('academic.final_theses.exams.room_types.online')
                : ($selectedExam->room instanceof RefClassroom
                    ? sprintf('%s - %s', (string) $selectedExam->room->code, (string) $selectedExam->room->name)
                    : '-');

            $notes = [];
            foreach ((array) ($selectedExam->examiner_notes ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $noteText = trim((string) ($item['note'] ?? ''));
                if ($noteText === '') {
                    continue;
                }
                $notes[] = [
                    'lecturer_name' => (string) ($item['lecturer_name'] ?? '-'),
                    'role_label' => (string) ($item['role_label'] ?? __('academic.final_theses.examiners_heading')),
                    'note' => $noteText,
                ];
            }

            $snapshot = [
                'exam_id' => (int) $selectedExam->getKey(),
                'stage_name' => (string) $selectedExam->stage_name,
                'attempt_number' => (int) $selectedExam->attempt_number,
                'attempt_type_label' => $selectedExam->is_retake
                    ? __('academic.final_theses.score_history.attempt_retake')
                    : __('academic.final_theses.score_history.attempt_primary'),
                'exam_date_formatted' => $this->finalThesisService->formatDateLong($selectedExam->exam_date),
                'time_range' => $selectedExam->time_range,
                'room_type_label' => self::roomTypeOptions()[(string) $selectedExam->room_type] ?? (string) $selectedExam->room_type,
                'room_label' => $roomLabel,
                'meeting_url' => filled($selectedExam->meeting_url) ? (string) $selectedExam->meeting_url : null,
                'matrix' => $matrix,
                'overall_average' => $overallAverage,
                'overall_average_formatted' => $this->formatScore($overallAverage, '-'),
                'examiner_notes' => $notes,
            ];
        }

        return [
            'stage_key' => $resolvedStageKey,
            'tabs' => $tabs,
            'active_tab' => $activeTab,
            'has_exams' => $exams->isNotEmpty(),
            'exam_options' => $examOptions,
            'selected_exam_id' => $selectedExam?->getKey(),
            'snapshot' => $snapshot,
        ];
    }

    /**
     * Resolve default active grade components summing to 100.00% from ThesisProposalGradeComponent
     * or ThesisProposalGradeElement for Reset Komposisi.
     *
     * @return list<array{element_id: int, name: string, weight: float, component_key: string, weight_formatted: string}>
     */
    public function resolveDefaultRuleComponents(): array
    {
        $items = [];

        if (Schema::hasTable('thesis_proposal_grade_components')) {
            $dbComponents = ThesisProposalGradeComponent::query()
                ->where('is_active', true)
                ->whereNotNull('thesis_proposal_grade_element_id')
                ->where('thesis_type', ThesisProposal::TYPE_SKRIPSI)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $seen = [];
            foreach ($dbComponents as $comp) {
                $elId = (int) $comp->thesis_proposal_grade_element_id;
                if ($elId <= 0 || isset($seen[$elId])) {
                    continue;
                }
                $seen[$elId] = true;
                $weight = round((float) $comp->weight, 2);
                $items[] = [
                    'element_id' => $elId,
                    'name' => (string) $comp->name,
                    'weight' => $weight,
                    'component_key' => 'elem_'.$elId,
                    'weight_formatted' => $this->formatPercent($weight),
                ];
            }
        }

        if ($items === [] && Schema::hasTable('thesis_proposal_grade_elements')) {
            $elements = ThesisProposalGradeElement::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $count = $elements->count();
            if ($count > 0) {
                $base = floor((10000 / $count)) / 100;
                $remainder = round(100.00 - ($base * $count), 2);

                foreach ($elements->values() as $idx => $el) {
                    $weight = round($base + ($idx === 0 ? $remainder : 0.0), 2);
                    $elId = (int) $el->getKey();
                    $items[] = [
                        'element_id' => $elId,
                        'name' => (string) $el->name,
                        'weight' => $weight,
                        'component_key' => 'elem_'.$elId,
                        'weight_formatted' => $this->formatPercent($weight),
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * Resolve ordered supervisors list for a thesis.
     *
     * @return list<array{employee_id: int, slot: int, role_label: string, name: string, nip: string}>
     */
    public function resolveSupervisorsList(FinalThesis $thesis): array
    {
        $thesis->loadMissing('advisors.lecturer');
        $rows = [];

        foreach ($thesis->advisors->values() as $idx => $member) {
            /** @var FinalThesisMember $member */
            $lecturer = $member->lecturer;
            if (! $lecturer instanceof Lecturer) {
                continue;
            }

            $nip = filled($lecturer->nip)
                ? (string) $lecturer->nip
                : (filled($lecturer->nidn) ? (string) $lecturer->nidn : '-');

            $rows[] = [
                'employee_id' => (int) $lecturer->getKey(),
                'slot' => $idx + 1,
                'role_label' => __('academic.final_theses.supervisor_role', ['number' => $idx + 1]),
                'name' => $lecturer->full_name_with_titles,
                'nip' => $nip,
            ];
        }

        return $rows;
    }

    /**
     * Resolve ordered examiners list from a FinalThesisExam attempt.
     *
     * @return list<array{employee_id: int, slot: int, role_label: string, name: string, nip: string}>
     */
    public function resolveExaminersListFromExam(?FinalThesisExam $exam): array
    {
        if (! $exam instanceof FinalThesisExam) {
            return [];
        }

        $exam->loadMissing('examExaminers.lecturer');
        $rows = [];

        foreach ($exam->examExaminers->values() as $idx => $examiner) {
            $lecturer = $examiner->lecturer;
            if (! $lecturer instanceof Lecturer) {
                continue;
            }

            $nip = filled($lecturer->nip)
                ? (string) $lecturer->nip
                : (filled($lecturer->nidn) ? (string) $lecturer->nidn : '-');

            $rows[] = [
                'employee_id' => (int) $lecturer->getKey(),
                'slot' => $idx + 1,
                'role_label' => __('academic.final_theses.examiner_role', ['number' => $idx + 1]),
                'name' => $lecturer->full_name_with_titles,
                'nip' => $nip,
            ];
        }

        return $rows;
    }

    /**
     * Normalize stored component definitions into a canonical ordered list.
     *
     * @return list<array{no: int, element_id: int, name: string, weight: float, component_key: string, weight_formatted: string}>
     */
    public function normalizeComponentsList(mixed $raw): array
    {
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $elementMap = $this->getGradeElementOptions();
        $list = [];

        foreach (array_values($raw) as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }

            $elId = is_numeric($item['element_id'] ?? null) ? (int) $item['element_id'] : 0;
            $weight = round((float) ($item['weight'] ?? 0), 2);
            $name = filled($item['name'] ?? null)
                ? trim((string) $item['name'])
                : ($elementMap[$elId] ?? '-');

            if ($elId <= 0 && $name === '-') {
                continue;
            }

            $list[] = [
                'no' => count($list) + 1,
                'element_id' => $elId,
                'name' => $name,
                'weight' => $weight,
                'component_key' => $elId > 0 ? 'elem_'.$elId : 'comp_'.($idx + 1),
                'weight_formatted' => $this->formatPercent($weight),
            ];
        }

        return $list;
    }

    /**
     * Resolve effective per-lecturer portions map (falls back to equal portions summing to 100%).
     *
     * @param  list<array{employee_id: int, slot: int, role_label: string, name: string, nip: string}>  $lecturers
     * @return array<int, float>
     */
    public function resolveEffectivePortions(array $lecturers, mixed $savedPortions): array
    {
        $ids = array_column($lecturers, 'employee_id');
        if ($ids === []) {
            return [];
        }

        if (is_array($savedPortions) && $savedPortions !== []) {
            $mapped = [];
            $allFound = true;
            foreach ($ids as $id) {
                $val = $savedPortions[$id] ?? $savedPortions[(string) $id] ?? null;
                if ($val === null || ! is_numeric($val)) {
                    $allFound = false;
                    break;
                }
                $mapped[$id] = round((float) $val, 2);
            }

            if ($allFound) {
                return $mapped;
            }
        }

        return $this->computeEqualPortions($ids);
    }

    /**
     * Format dropdown option label for Riwayat Nilai attempt selector.
     */
    public function formatExamAttemptOption(FinalThesisExam $exam): string
    {
        $attemptType = $exam->is_retake
            ? __('academic.final_theses.score_history.attempt_retake')
            : __('academic.final_theses.score_history.attempt_primary');

        return sprintf(
            '%s — %s (%s) [%s]',
            __('academic.final_theses.exams.attempt_label', ['number' => (int) $exam->attempt_number]),
            $this->finalThesisService->formatDateShort($exam->exam_date),
            $exam->time_range,
            $attemptType,
        );
    }

    /**
     * Format concise exam summary line shown above the Dosen Penguji score matrix.
     */
    public function formatExamSummaryLine(FinalThesisExam $exam): string
    {
        $roomPart = $exam->room_type === FinalThesisExam::ROOM_TYPE_ONLINE
            ? __('academic.final_theses.exams.room_types.online')
            : ($exam->room instanceof RefClassroom
                ? sprintf('%s - %s', (string) $exam->room->code, (string) $exam->room->name)
                : '-');

        return sprintf(
            '%s • %s (%s) • %s',
            (string) $exam->stage_name,
            $this->finalThesisService->formatDateShort($exam->exam_date),
            $exam->time_range,
            $roomPart,
        );
    }

    /**
     * Load persisted scores as [employee_id => [component_key => ?float]].
     *
     * @return array<int, array<string, ?float>>
     */
    public function loadScoreMap(int $thesisId, string $stageKey, ?int $examId, string $role): array
    {
        if (! Schema::hasTable('final_thesis_stage_scores')) {
            return [];
        }

        $query = FinalThesisStageScore::query()
            ->where('final_thesis_id', $thesisId)
            ->where('stage_key', $stageKey)
            ->where('scorer_role', $role);

        if ($examId === null) {
            $query->whereNull('final_thesis_exam_id');
        } else {
            $query->where('final_thesis_exam_id', $examId);
        }

        $map = [];
        foreach ($query->get() as $row) {
            $map[(int) $row->employee_id][(string) $row->component_key] = $row->score !== null
                ? round((float) $row->score, 2)
                : null;
        }

        return $map;
    }

    /**
     * Build role score matrix + Nilai Tahap breakdown rows for either Pembimbing or Penguji.
     *
     * @param  list<array{employee_id: int, slot: int, role_label: string, name: string, nip: string}>  $lecturers
     * @param  list<array{no: int, element_id: int, name: string, weight: float, component_key: string, weight_formatted: string}>  $components
     * @param  array<int, float>  $portions
     * @param  array<int, array<string, ?float>>  $scoresMap
     * @return array<string, mixed>
     */
    public function buildRoleScoreMatrix(
        string $role,
        string $roleLabel,
        array $lecturers,
        array $components,
        array $portions,
        float $roleWeight,
        array $scoresMap,
    ): array {
        $hasComponents = $components !== [];

        $rows = [];
        if (! $hasComponents) {
            $rowScores = [];
            $rowScoresFormatted = [];

            foreach ($lecturers as $lecturer) {
                $empId = (int) $lecturer['employee_id'];
                $val = $scoresMap[$empId][FinalThesisStageScore::COMPONENT_KEY_DIRECT] ?? null;
                $rowScores[$empId] = $val;
                $rowScoresFormatted[$empId] = $val !== null
                    ? $this->formatScore($val)
                    : __('academic.final_theses.stage_grades.not_graded');
            }

            $rows[] = [
                'component_key' => FinalThesisStageScore::COMPONENT_KEY_DIRECT,
                'label' => __('academic.final_theses.stage_grades.direct_score_label'),
                'weight' => null,
                'weight_formatted' => '-',
                'scores' => $rowScores,
                'scores_formatted' => $rowScoresFormatted,
            ];
        } else {
            foreach ($components as $comp) {
                $compKey = (string) $comp['component_key'];
                $rowScores = [];
                $rowScoresFormatted = [];

                foreach ($lecturers as $lecturer) {
                    $empId = (int) $lecturer['employee_id'];
                    $val = $scoresMap[$empId][$compKey] ?? null;
                    $rowScores[$empId] = $val;
                    $rowScoresFormatted[$empId] = $val !== null
                        ? $this->formatScore($val)
                        : __('academic.final_theses.stage_grades.not_graded');
                }

                $rows[] = [
                    'component_key' => $compKey,
                    'label' => (string) $comp['name'],
                    'weight' => (float) $comp['weight'],
                    'weight_formatted' => (string) $comp['weight_formatted'],
                    'scores' => $rowScores,
                    'scores_formatted' => $rowScoresFormatted,
                ];
            }
        }

        $lecturerTotals = [];
        $lecturerTotalsFormatted = [];
        $breakdownRows = [];
        $roleScoreSum = 0.0;
        $anyLecturerScored = false;

        foreach ($lecturers as $lecturer) {
            $empId = (int) $lecturer['employee_id'];
            $portion = round((float) ($portions[$empId] ?? 0.0), 2);

            if (! $hasComponents) {
                $val = $scoresMap[$empId][FinalThesisStageScore::COMPONENT_KEY_DIRECT] ?? null;
                $totalScore = $val !== null ? round($val, 2) : null;
                $isComplete = $val !== null;
            } else {
                $weightedSum = 0.0;
                $filledCount = 0;

                foreach ($components as $comp) {
                    $compKey = (string) $comp['component_key'];
                    $val = $scoresMap[$empId][$compKey] ?? null;
                    if ($val !== null) {
                        $weightedSum += ($val * ((float) $comp['weight'] / 100.0));
                        $filledCount++;
                    }
                }

                $totalScore = $filledCount > 0 ? round($weightedSum, 2) : null;
                $isComplete = $filledCount === count($components) && count($components) > 0;
            }

            if ($totalScore !== null) {
                $anyLecturerScored = true;
                $roleScoreSum += ($totalScore * ($portion / 100.0));
            }

            $lecturerTotals[$empId] = $totalScore;
            $lecturerTotalsFormatted[$empId] = $totalScore !== null
                ? $this->formatScore($totalScore)
                : __('academic.final_theses.stage_grades.not_graded');

            $breakdownRows[] = [
                'employee_id' => $empId,
                'role_label' => (string) $lecturer['role_label'],
                'name' => (string) $lecturer['name'],
                'total_score' => $totalScore,
                'total_score_formatted' => $totalScore !== null ? $this->formatScore($totalScore) : '-',
                'is_complete' => $isComplete,
                'completeness_label' => $isComplete
                    ? __('academic.final_theses.stage_grades.status_complete')
                    : __('academic.final_theses.stage_grades.status_incomplete'),
                'completeness_color' => $isComplete ? 'success' : 'warning',
                'portion' => $portion,
                'portion_formatted' => $this->formatPercent($portion),
                'weighted_portion_value' => $totalScore !== null ? round($totalScore * ($portion / 100.0), 2) : 0.0,
                'weighted_portion_formatted' => $totalScore !== null
                    ? $this->formatScore(round($totalScore * ($portion / 100.0), 2))
                    : '0,00',
            ];
        }

        $roleScore = $anyLecturerScored ? round($roleScoreSum, 2) : 0.00;
        $contribution = round($roleScore * ($roleWeight / 100.0), 2);

        return [
            'role' => $role,
            'role_label' => $roleLabel,
            'role_weight' => round($roleWeight, 2),
            'role_weight_formatted' => $this->formatPercent($roleWeight),
            'has_lecturers' => $lecturers !== [],
            'has_components' => $hasComponents,
            'lecturers' => $lecturers,
            'rows' => $rows,
            'lecturer_totals' => $lecturerTotals,
            'lecturer_totals_formatted' => $lecturerTotalsFormatted,
            'breakdown_rows' => $breakdownRows,
            'role_score' => $roleScore,
            'role_score_formatted' => $this->formatScore($roleScore, '0,00'),
            'contribution' => $contribution,
            'contribution_formatted' => $this->formatScore($contribution, '0,00'),
        ];
    }

    /**
     * Build indented lecturer rows with live Sumbangan ke Nilai Tahap for Komposisi & Bobot Penilai.
     *
     * @param  list<array{employee_id: int, slot: int, role_label: string, name: string, nip: string}>  $lecturers
     * @param  array<int, float>  $portions
     * @return list<array<string, mixed>>
     */
    public function buildEvaluatorPortionRows(array $lecturers, array $portions, float $roleWeight): array
    {
        $rows = [];

        foreach ($lecturers as $lecturer) {
            $empId = (int) $lecturer['employee_id'];
            $portion = round((float) ($portions[$empId] ?? 0.0), 2);
            $stageContribution = round(($roleWeight * $portion) / 100.0, 2);

            $rows[] = [
                'employee_id' => $empId,
                'role_label' => (string) $lecturer['role_label'],
                'name' => (string) $lecturer['name'],
                'portion' => $portion,
                'portion_formatted' => $this->formatPercent($portion),
                'stage_contribution' => $stageContribution,
                'stage_contribution_formatted' => $this->formatPercent($stageContribution),
            ];
        }

        return $rows;
    }

    /**
     * Extract ordered unique examiner IDs from form slots (examiner_1_id..3) or examiners array.
     *
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    private function extractOrderedExaminerIds(array $data): array
    {
        $ids = [];

        if (is_array($data['examiner_ids'] ?? null)) {
            foreach ($data['examiner_ids'] as $id) {
                if (is_numeric($id) && (int) $id > 0) {
                    $ids[] = (int) $id;
                }
            }
        } else {
            for ($slot = 1; $slot <= 3; $slot++) {
                $val = $data["examiner_{$slot}_id"] ?? null;
                if (is_numeric($val) && (int) $val > 0) {
                    $ids[] = (int) $val;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Build structured examiner_notes JSON array from exam form payload.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $examinerIds
     * @return list<array{employee_id: int, lecturer_name: string, role_label: string, note: string}>
     */
    private function buildExaminerNotesPayload(array $data, array $examinerIds): array
    {
        if (is_array($data['examiner_notes'] ?? null)) {
            return array_values($data['examiner_notes']);
        }

        if ($examinerIds === []) {
            return [];
        }

        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->whereIn('id', $examinerIds)
            ->get()
            ->keyBy('id');

        $notes = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $empId = is_numeric($data["examiner_{$slot}_id"] ?? null)
                ? (int) $data["examiner_{$slot}_id"]
                : 0;
            $note = trim((string) ($data["examiner_note_{$slot}"] ?? ''));

            if ($empId <= 0 || $note === '') {
                continue;
            }

            /** @var Lecturer|null $lecturer */
            $lecturer = $lecturers->get($empId);
            $notes[] = [
                'employee_id' => $empId,
                'lecturer_name' => $lecturer instanceof Lecturer
                    ? $lecturer->full_name_with_titles
                    : __('academic.final_theses.examiner_role', ['number' => $slot]),
                'role_label' => __('academic.final_theses.examiner_role', ['number' => $slot]),
                'note' => $note,
            ];
        }

        return $notes;
    }

    /**
     * Build structured supervisor_notes JSON array from exam form payload.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{employee_id: int, lecturer_name: string, role_label: string, note: string}>
     */
    private function buildSupervisorNotesPayload(FinalThesis $thesis, array $data): array
    {
        if (is_array($data['supervisor_notes'] ?? null)) {
            return array_values($data['supervisor_notes']);
        }

        $supervisors = $this->resolveSupervisorsList($thesis);
        $notes = [];

        foreach ($supervisors as $sup) {
            $empId = (int) $sup['employee_id'];
            $note = trim((string) ($data['supervisor_note_'.$empId] ?? ''));
            if ($note === '') {
                continue;
            }

            $notes[] = [
                'employee_id' => $empId,
                'lecturer_name' => (string) $sup['name'],
                'role_label' => (string) $sup['role_label'],
                'note' => $note,
            ];
        }

        return $notes;
    }

    /**
     * Validate numeric 0..100 score matrix inputs.
     *
     * @param  array<int|string, array<string, mixed>>  $matrix
     * @param  array<string, string>  $errors
     * @return array<int, array<string, ?float>>
     */
    private function validateScoreMatrix(array $matrix, string $prefix, array &$errors): array
    {
        $parsed = [];

        foreach ($matrix as $empKey => $components) {
            if (! is_numeric($empKey) || ! is_array($components)) {
                continue;
            }

            $empId = (int) $empKey;
            if ($empId <= 0) {
                continue;
            }

            foreach ($components as $compKey => $rawVal) {
                $cleanKey = trim((string) $compKey);
                if ($cleanKey === '') {
                    continue;
                }

                if ($rawVal === null || trim((string) $rawVal) === '') {
                    $parsed[$empId][$cleanKey] = null;

                    continue;
                }

                $normalized = str_replace(',', '.', trim((string) $rawVal));
                if (! is_numeric($normalized)) {
                    $errors["{$prefix}.{$empId}.{$cleanKey}"] = __('academic.final_theses.stage_grades.validation.score_numeric');

                    continue;
                }

                $floatVal = round((float) $normalized, 2);
                if ($floatVal < 0.0 || $floatVal > 100.0) {
                    $errors["{$prefix}.{$empId}.{$cleanKey}"] = __('academic.final_theses.stage_grades.validation.score_range');

                    continue;
                }

                $parsed[$empId][$cleanKey] = $floatVal;
            }
        }

        return $parsed;
    }

    /**
     * Parse numeric percentage accepting dot or comma decimals.
     */
    private function parseNumericPercentage(mixed $value): float
    {
        if ($value === null || trim((string) $value) === '') {
            return 0.0;
        }

        $normalized = str_replace(',', '.', trim((string) $value));

        return is_numeric($normalized) ? round((float) $normalized, 2) : -1.0;
    }

    /**
     * Validate per-lecturer portions summing to 100.00% when lecturers exist.
     *
     * @param  list<array{employee_id: int, slot: int, role_label: string, name: string, nip: string}>  $lecturers
     * @param  array<int|string, mixed>  $rawPortions
     * @param  array<string, string>  $errors
     * @return array<int, float>
     */
    private function validatePortions(
        array $lecturers,
        array $rawPortions,
        string $errorKey,
        array &$errors,
    ): array {
        if ($lecturers === []) {
            return [];
        }

        $ids = array_column($lecturers, 'employee_id');
        if ($rawPortions === []) {
            return $this->computeEqualPortions($ids);
        }

        $portions = [];
        $sum = 0.0;

        foreach ($ids as $empId) {
            $rawVal = $rawPortions[$empId] ?? $rawPortions[(string) $empId] ?? 0;
            $val = $this->parseNumericPercentage($rawVal);

            if ($val < 0 || $val > 100) {
                $errors["{$errorKey}.{$empId}"] = __('academic.final_theses.composition.validation.weight_range');
            } else {
                $portions[$empId] = $val;
                $sum += $val;
            }
        }

        if ($errors === [] && abs(round($sum, 2) - 100.0) > 0.01) {
            $errors[$errorKey] = __('academic.final_theses.composition.validation.portions_must_equal_100');
        }

        return $portions;
    }

    /**
     * Validate Repeater components payload ensuring distinct elements, positive weights, and sum <= 100%.
     *
     * @param  array<int|string, mixed>  $rawComponents
     * @param  array<int, string>  $elementMap
     * @param  array<string, string>  $errors
     * @return list<array{element_id: int, name: string, weight: float}>
     */
    private function validateComponentsPayload(
        array $rawComponents,
        array $elementMap,
        string $errorKey,
        array &$errors,
    ): array {
        $cleaned = [];
        $seenIds = [];
        $totalWeight = 0.0;

        foreach (array_values($rawComponents) as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }

            $elementId = is_numeric($row['element_id'] ?? null) ? (int) $row['element_id'] : 0;
            $weight = $this->parseNumericPercentage($row['weight'] ?? null);

            if ($elementId <= 0) {
                $errors["{$errorKey}.{$idx}.element_id"] = __('academic.final_theses.composition.validation.element_required');

                continue;
            }

            if (isset($seenIds[$elementId])) {
                $errors["{$errorKey}.{$idx}.element_id"] = __('academic.final_theses.composition.validation.element_distinct');

                continue;
            }

            if ($weight <= 0 || $weight > 100) {
                $errors["{$errorKey}.{$idx}.weight"] = __('academic.final_theses.composition.validation.component_weight_range');

                continue;
            }

            $seenIds[$elementId] = true;
            $totalWeight += $weight;

            $cleaned[] = [
                'element_id' => $elementId,
                'name' => $elementMap[$elementId] ?? (string) ($row['name'] ?? '-'),
                'weight' => round($weight, 2),
            ];
        }

        if ($totalWeight > 100.01) {
            $errors[$errorKey] = __('academic.final_theses.composition.validation.components_exceed_100');
        }

        return $cleaned;
    }

    /**
     * Infer historical component definitions when an exam has elem_* scores after composition was cleared.
     *
     * @param  array<int, array<string, ?float>>  $scoresMap
     * @return list<array{no: int, element_id: int, name: string, weight: float, component_key: string, weight_formatted: string}>
     */
    private function inferHistoricalComponents(array $scoresMap): array
    {
        $keys = [];
        foreach ($scoresMap as $compScores) {
            foreach (array_keys($compScores) as $k) {
                if (str_starts_with($k, 'elem_')) {
                    $keys[$k] = (int) substr($k, 5);
                }
            }
        }

        if ($keys === []) {
            return [];
        }

        $elementMap = $this->getGradeElementOptions();
        $count = count($keys);
        $base = floor((10000 / $count)) / 100;
        $remainder = round(100.00 - ($base * $count), 2);
        $list = [];
        $idx = 0;

        foreach ($keys as $compKey => $elId) {
            $weight = round($base + ($idx === 0 ? $remainder : 0.0), 2);
            $list[] = [
                'no' => $idx + 1,
                'element_id' => $elId,
                'name' => $elementMap[$elId] ?? $compKey,
                'weight' => $weight,
                'component_key' => $compKey,
                'weight_formatted' => $this->formatPercent($weight),
            ];
            $idx++;
        }

        return $list;
    }
}
