<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalConsultationMessage;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalExamExaminer;
use App\Models\Academic\ThesisProposalExamRequirement;
use App\Models\Academic\ThesisProposalRequirementCheck;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalSupervision;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Reference\RefClassroom;
use App\Models\User;
use App\Settings\AcademicSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Business workflow service for the 4 ThesisProposalResource sub-navigation pages:
 * 1. Bimbingan Proposal (ThesisProposalSupervision)
 * 2. Rekap Percakapan Bimbingan (ThesisProposalConsultationMessage + A4 print)
 * 3. Syarat Ujian (ThesisProposalExamRequirement & ThesisProposalRequirementCheck)
 * 4. Jadwal Ujian (ThesisProposalExam, Examiners & Rekap Catatan)
 */
class ThesisProposalWorkflowService
{
    public const DEFAULT_MIN_GRADUATION_CREDITS = 145;

    public function __construct(
        public readonly ThesisProposalService $proposalService,
        public readonly AcademicClassReportService $classReportService,
        public readonly LectureClassService $lectureClassService,
    ) {}

    /**
     * Sender role options for Rekap Percakapan Bimbingan.
     *
     * @return array<string, string>
     */
    public static function senderRoleOptions(): array
    {
        return [
            ThesisProposalConsultationMessage::ROLE_STUDENT => __('academic.thesis_proposals.consultations.roles.student'),
            ThesisProposalConsultationMessage::ROLE_LECTURER => __('academic.thesis_proposals.consultations.roles.lecturer'),
            ThesisProposalConsultationMessage::ROLE_ADMIN => __('academic.thesis_proposals.consultations.roles.admin'),
        ];
    }

    /**
     * Resolve localized label for a consultation sender role.
     */
    public static function senderRoleLabel(?string $role): string
    {
        $options = self::senderRoleOptions();

        if ($role === null || $role === '') {
            return $options[ThesisProposalConsultationMessage::ROLE_STUDENT];
        }

        return $options[$role] ?? ucfirst($role);
    }

    /**
     * Room type options for Jadwal Ujian Proposal (Luring / Daring).
     *
     * @return array<string, string>
     */
    public static function roomTypeOptions(): array
    {
        return [
            ThesisProposalExam::ROOM_TYPE_OFFLINE => __('academic.thesis_proposals.exams.room_types.offline'),
            ThesisProposalExam::ROOM_TYPE_ONLINE => __('academic.thesis_proposals.exams.room_types.online'),
        ];
    }

    /**
     * Resolve localized label for an exam room type.
     */
    public static function roomTypeLabel(?string $roomType): string
    {
        $options = self::roomTypeOptions();

        if ($roomType === null || $roomType === '') {
            return $options[ThesisProposalExam::ROOM_TYPE_OFFLINE];
        }

        return $options[$roomType] ?? ucfirst($roomType);
    }

    /**
     * Build the shared overflow-safe 2-column light-blue summary strip data
     * displayed across all 4 ThesisProposalResource sub-navigation pages.
     *
     * @return array{
     *     nim: string,
     *     student_name: string,
     *     study_program: string,
     *     thesis_type: string,
     *     passed_sks_count: int,
     *     passed_sks_label: string,
     *     sks_threshold: int,
     *     is_sks_sufficient: bool,
     *     submission_date: string,
     *     title: string
     * }
     */
    public function buildProposalSummaryHeader(ThesisProposal $proposal): array
    {
        $proposal->loadMissing(['student.studyProgram']);
        $student = $proposal->student;

        $passedSks = $student instanceof Student ? (int) ($student->total_credits ?? 0) : 0;
        $threshold = $this->resolveGraduationCreditThreshold();

        return [
            'nim' => (string) ($student?->nim ?? '-'),
            'student_name' => (string) ($student?->full_name ?? '-'),
            'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
            'thesis_type' => ThesisProposalService::thesisTypeLabel((string) $proposal->thesis_type),
            'passed_sks_count' => $passedSks,
            'passed_sks_label' => __('academic.thesis_proposals.summary.sks_value', ['count' => $passedSks]),
            'sks_threshold' => $threshold,
            'is_sks_sufficient' => $passedSks >= $threshold,
            'submission_date' => $this->proposalService->formatDateLong($proposal->submission_date),
            'title' => (string) ($proposal->title ?: '-'),
        ];
    }

    /**
     * Resolve the minimum graduation credit threshold from AcademicSettings (fallback 145).
     */
    public function resolveGraduationCreditThreshold(): int
    {
        try {
            $configured = (int) (app(AcademicSettings::class)->min_graduation_credits ?? 0);

            if ($configured > 0) {
                return $configured;
            }
        } catch (Throwable) {
            // Fall back cleanly if settings table is not yet seeded.
        }

        return self::DEFAULT_MIN_GRADUATION_CREDITS;
    }

    /**
     * Supervisor dropdown options for Bimbingan Proposal:
     * prefers proposal's assigned supervisors, falling back to all active lecturers.
     *
     * @return array<int, string>
     */
    public function getSupervisionLecturerOptions(ThesisProposal $proposal, ?int $includeEmployeeId = null): array
    {
        $proposal->loadMissing('supervisors.lecturer');

        $options = [];

        foreach ($proposal->supervisors as $supervisor) {
            /** @var ThesisProposalSupervisor $supervisor */
            $lecturer = $supervisor->lecturer;
            if (! $lecturer instanceof Lecturer) {
                continue;
            }

            $options[(int) $lecturer->getKey()] = $this->formatLecturerOptionLabel($lecturer);
        }

        if ($options === []) {
            $options = $this->proposalService->getLecturerOptions();
        }

        if ($includeEmployeeId !== null && $includeEmployeeId > 0 && ! array_key_exists($includeEmployeeId, $options)) {
            $lecturer = Lecturer::query()->withoutUnitScope()->find($includeEmployeeId);
            if ($lecturer instanceof Lecturer) {
                $options[(int) $lecturer->getKey()] = $this->formatLecturerOptionLabel($lecturer);
            }
        }

        return $options;
    }

    /**
     * Compute next sequential Bimbingan Ke number (1..999).
     */
    public function nextSupervisionNumber(ThesisProposal $proposal): int
    {
        $max = (int) $proposal->supervisions()->max('supervision_number');

        return min(999, max(1, $max + 1));
    }

    /**
     * Create or update a ThesisProposalSupervision session inside DB::transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSupervision(
        ThesisProposal $proposal,
        array $data,
        ?ThesisProposalSupervision $supervision = null,
    ): ThesisProposalSupervision {
        $links = $this->normalizeLinks($data['supporting_links'] ?? []);
        $attachments = $this->normalizeAttachments($data['supporting_attachments'] ?? []);
        $isApproved = (bool) ($data['is_approved'] ?? false);

        $approvedAt = null;
        if ($isApproved) {
            $approvedAt = $supervision instanceof ThesisProposalSupervision && $supervision->approved_at !== null
                ? $supervision->approved_at
                : now();
        }

        $payload = [
            'thesis_proposal_id' => (int) $proposal->getKey(),
            'employee_id' => filled($data['employee_id'] ?? null) ? (int) $data['employee_id'] : null,
            'supervision_number' => max(1, min(999, (int) ($data['supervision_number'] ?? 1))),
            'supervision_date' => $data['supervision_date'],
            'topic' => trim((string) ($data['topic'] ?? '')),
            'discussion' => filled($data['discussion'] ?? null) ? trim((string) $data['discussion']) : null,
            'is_approved' => $isApproved,
            'approved_at' => $approvedAt,
            'supporting_links' => $links,
            'supporting_attachments' => $attachments,
        ];

        return DB::transaction(static function () use ($payload, $supervision): ThesisProposalSupervision {
            if ($supervision instanceof ThesisProposalSupervision) {
                $supervision->update($payload);

                return $supervision->fresh(['lecturer', 'messages']) ?? $supervision;
            }

            /** @var ThesisProposalSupervision $created */
            $created = ThesisProposalSupervision::query()->create($payload);

            return $created->fresh(['lecturer', 'messages']) ?? $created;
        });
    }

    /**
     * Append a new consultation conversation message under a ThesisProposalSupervision.
     */
    public function postConsultationMessage(
        ThesisProposalSupervision $supervision,
        string $senderRole,
        string $message,
        ?User $user = null,
        ?string $senderName = null,
    ): ThesisProposalConsultationMessage {
        $trimmedMessage = trim($message);

        if ($trimmedMessage === '') {
            throw ValidationException::withMessages([
                'message' => __('academic.thesis_proposals.consultations.validation.message_required'),
            ]);
        }

        $normalizedRole = array_key_exists($senderRole, self::senderRoleOptions())
            ? $senderRole
            : ThesisProposalConsultationMessage::ROLE_ADMIN;

        $supervision->loadMissing(['proposal.student', 'lecturer']);

        $resolvedName = trim((string) ($senderName ?? ''));
        if ($resolvedName === '') {
            $resolvedName = match ($normalizedRole) {
                ThesisProposalConsultationMessage::ROLE_STUDENT => (string) ($supervision->proposal?->student?->full_name ?? __('academic.thesis_proposals.consultations.roles.student')),
                ThesisProposalConsultationMessage::ROLE_LECTURER => (string) ($supervision->lecturer?->full_name_with_titles ?? __('academic.thesis_proposals.consultations.roles.lecturer')),
                default => (string) ($user?->name ?? __('academic.thesis_proposals.consultations.roles.admin')),
            };
        }

        return DB::transaction(static function () use ($supervision, $normalizedRole, $resolvedName, $user, $trimmedMessage): ThesisProposalConsultationMessage {
            /** @var ThesisProposalConsultationMessage $created */
            $created = ThesisProposalConsultationMessage::query()->create([
                'thesis_proposal_supervision_id' => (int) $supervision->getKey(),
                'sender_role' => $normalizedRole,
                'sender_name' => mb_substr($resolvedName, 0, 150),
                'user_id' => $user?->getKey(),
                'message' => $trimmedMessage,
                'sent_at' => now(),
            ]);

            return $created;
        });
    }

    /**
     * Build grouped Syarat Ujian checklist rows per ThesisProposalStage for zero-@php Blade rendering.
     *
     * @return list<array{
     *     stage_id: int,
     *     stage_name: string,
     *     all_validated: bool,
     *     items: list<array{
     *         requirement_id: int,
     *         no: int,
     *         name: string,
     *         description: string,
     *         is_required: bool,
     *         file_path: ?string,
     *         file_url: ?string,
     *         file_name: ?string,
     *         link_url: ?string,
     *         is_validated: bool,
     *         validated_at: ?string,
     *         validated_at_formatted: string
     *     }>
     * }>
     */
    public function buildRequirementGroups(ThesisProposal $proposal): array
    {
        $stages = ThesisProposalStage::query()
            ->whereHas('examRequirements')
            ->with(['examRequirements' => static fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $checksByReqId = ThesisProposalRequirementCheck::query()
            ->where('thesis_proposal_id', $proposal->getKey())
            ->get()
            ->keyBy('thesis_proposal_exam_requirement_id');

        $groups = [];

        foreach ($stages as $stage) {
            $items = [];
            $no = 1;
            $allValidated = $stage->examRequirements->isNotEmpty();

            foreach ($stage->examRequirements as $req) {
                /** @var ThesisProposalExamRequirement $req */
                /** @var ThesisProposalRequirementCheck|null $check */
                $check = $checksByReqId->get($req->getKey());

                $isValidated = (bool) ($check?->is_validated ?? false);
                if (! $isValidated) {
                    $allValidated = false;
                }

                $filePath = filled($check?->file_path) ? (string) $check->file_path : null;
                $fileUrl = $filePath !== null ? Storage::disk('public')->url($filePath) : null;
                $fileName = $filePath !== null ? basename($filePath) : null;
                $linkUrl = filled($check?->link_url) ? (string) $check->link_url : null;

                $items[] = [
                    'requirement_id' => (int) $req->getKey(),
                    'no' => $no++,
                    'name' => (string) $req->name,
                    'description' => (string) ($req->description ?? ''),
                    'is_required' => (bool) $req->is_required,
                    'file_path' => $filePath,
                    'file_url' => $fileUrl,
                    'file_name' => $fileName,
                    'link_url' => $linkUrl,
                    'is_validated' => $isValidated,
                    'validated_at' => $check?->validated_at?->toDateString(),
                    'validated_at_formatted' => $check?->validated_at !== null
                        ? $this->proposalService->formatDateLong($check->validated_at)
                        : '',
                ];
            }

            $groups[] = [
                'stage_id' => (int) $stage->getKey(),
                'stage_name' => (string) $stage->name,
                'all_validated' => $allValidated,
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * Upsert ThesisProposalRequirementCheck rows transactionally, auto-stamping validated_at
     * when transitioning to validated and clearing validated_at when unchecked.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     */
    public function saveRequirementChecks(ThesisProposal $proposal, array $items, ?int $userId): int
    {
        $validRequirementIds = ThesisProposalExamRequirement::query()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $validLookup = array_flip($validRequirementIds);
        $today = Carbon::today();

        return DB::transaction(static function () use ($proposal, $items, $userId, $validLookup, $today): int {
            $savedCount = 0;

            foreach ($items as $key => $item) {
                $requirementId = is_numeric($item['requirement_id'] ?? null)
                    ? (int) $item['requirement_id']
                    : (is_numeric($key) ? (int) $key : 0);

                if ($requirementId <= 0 || ! isset($validLookup[$requirementId])) {
                    continue;
                }

                /** @var ThesisProposalRequirementCheck|null $existing */
                $existing = ThesisProposalRequirementCheck::query()
                    ->where('thesis_proposal_id', $proposal->getKey())
                    ->where('thesis_proposal_exam_requirement_id', $requirementId)
                    ->first();

                $filePath = array_key_exists('file_path', $item)
                    ? (filled($item['file_path']) ? trim((string) $item['file_path']) : null)
                    : $existing?->file_path;

                $linkUrl = array_key_exists('link_url', $item)
                    ? (filled($item['link_url']) ? trim((string) $item['link_url']) : null)
                    : $existing?->link_url;

                $isValidated = (bool) ($item['is_validated'] ?? false);

                if ($isValidated) {
                    $wasAlreadyValidated = $existing instanceof ThesisProposalRequirementCheck && (bool) $existing->is_validated;
                    $validatedAt = ($wasAlreadyValidated && $existing->validated_at !== null)
                        ? $existing->validated_at
                        : $today;
                    $validatedBy = ($wasAlreadyValidated && $existing->validated_by !== null)
                        ? $existing->validated_by
                        : $userId;
                } else {
                    $validatedAt = null;
                    $validatedBy = null;
                }

                ThesisProposalRequirementCheck::query()->updateOrCreate(
                    [
                        'thesis_proposal_id' => (int) $proposal->getKey(),
                        'thesis_proposal_exam_requirement_id' => $requirementId,
                    ],
                    [
                        'file_path' => $filePath,
                        'link_url' => $linkUrl,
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
     * Determine whether any required exam requirement for $stageId is not yet validated for $proposal.
     */
    public function hasUnmetStageRequirements(ThesisProposal $proposal, int $stageId): bool
    {
        if ($stageId <= 0) {
            return false;
        }

        $requiredIds = ThesisProposalExamRequirement::query()
            ->where('thesis_proposal_stage_id', $stageId)
            ->where('is_required', true)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($requiredIds === []) {
            return false;
        }

        $validatedCount = ThesisProposalRequirementCheck::query()
            ->where('thesis_proposal_id', $proposal->getKey())
            ->whereIn('thesis_proposal_exam_requirement_id', $requiredIds)
            ->where('is_validated', true)
            ->count();

        return $validatedCount < count($requiredIds);
    }

    /**
     * Return ThesisProposalStage dropdown options ordered by sort_order.
     *
     * @return array<int, string>
     */
    public function getStageOptions(): array
    {
        return ThesisProposalStage::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve default exam stage ID (prefers 'Sidang Proposal', else first stage).
     */
    public function resolveDefaultExamStageId(): ?int
    {
        $sidangProposal = ThesisProposalStage::query()
            ->where('name', 'Sidang Proposal')
            ->first();

        if ($sidangProposal instanceof ThesisProposalStage) {
            return (int) $sidangProposal->getKey();
        }

        $first = ThesisProposalStage::query()->orderBy('sort_order')->orderBy('id')->first();

        return $first instanceof ThesisProposalStage ? (int) $first->getKey() : null;
    }

    /**
     * Return active classroom dropdown options from ref_classrooms.
     *
     * @return array<int, string>
     */
    public function getRoomOptions(): array
    {
        return $this->lectureClassService->getRoomOptions();
    }

    /**
     * Validate and persist a ThesisProposalExam along with examiners (1..3) and examiner/supervisor notes.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveProposalExam(
        ThesisProposal $proposal,
        array $data,
        ?ThesisProposalExam $exam = null,
    ): ThesisProposalExam {
        $startTime = substr(trim((string) ($data['start_time'] ?? '')), 0, 5);
        $endTime = substr(trim((string) ($data['end_time'] ?? '')), 0, 5);
        $roomType = (string) ($data['room_type'] ?? ThesisProposalExam::ROOM_TYPE_OFFLINE);
        $roomId = filled($data['room_id'] ?? null) ? (int) $data['room_id'] : null;
        $meetingUrl = filled($data['meeting_url'] ?? null) ? trim((string) $data['meeting_url']) : null;

        if ($startTime === '' || $endTime === '' || strcmp($endTime, $startTime) <= 0) {
            throw ValidationException::withMessages([
                'end_time' => __('academic.thesis_proposals.exams.validation.end_time_after_start'),
            ]);
        }

        if ($roomType === ThesisProposalExam::ROOM_TYPE_OFFLINE && $roomId === null) {
            throw ValidationException::withMessages([
                'room_id' => __('academic.thesis_proposals.exams.validation.room_required_offline'),
            ]);
        }

        $examinerIds = $this->extractOrderedExaminerIds($data);
        $examinerNotes = $this->buildStructuredExaminerNotes($data, $examinerIds);
        $supervisorNotes = $this->buildStructuredSupervisorNotes($proposal, $data);

        $payload = [
            'thesis_proposal_id' => (int) $proposal->getKey(),
            'thesis_proposal_stage_id' => (int) $data['thesis_proposal_stage_id'],
            'is_retake' => (bool) ($data['is_retake'] ?? false),
            'room_type' => $roomType === ThesisProposalExam::ROOM_TYPE_ONLINE
                ? ThesisProposalExam::ROOM_TYPE_ONLINE
                : ThesisProposalExam::ROOM_TYPE_OFFLINE,
            'exam_date' => $data['exam_date'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'room_id' => $roomType === ThesisProposalExam::ROOM_TYPE_OFFLINE ? $roomId : null,
            'meeting_url' => $roomType === ThesisProposalExam::ROOM_TYPE_ONLINE ? $meetingUrl : null,
            'examiner_notes' => $examinerNotes,
            'supervisor_notes' => $supervisorNotes,
        ];

        return DB::transaction(static function () use ($proposal, $payload, $examinerIds, $exam): ThesisProposalExam {
            if ($exam instanceof ThesisProposalExam) {
                $exam->update($payload);
                $saved = $exam;
            } else {
                /** @var ThesisProposalExam $saved */
                $saved = ThesisProposalExam::query()->create($payload);
            }

            ThesisProposalExamExaminer::query()
                ->where('thesis_proposal_exam_id', $saved->getKey())
                ->delete();

            $order = 1;
            foreach ($examinerIds as $employeeId) {
                ThesisProposalExamExaminer::query()->create([
                    'thesis_proposal_exam_id' => (int) $saved->getKey(),
                    'employee_id' => $employeeId,
                    'sort_order' => $order++,
                ]);
            }

            // Keep parent proposal.exam_date synchronized with latest exam date when blank.
            if ($proposal->exam_date === null && filled($payload['exam_date'])) {
                $proposal->update(['exam_date' => $payload['exam_date']]);
            }

            return $saved->fresh(['stage', 'room', 'examiners']) ?? $saved;
        });
    }

    /**
     * Collect all non-empty examiner and supervisor notes across a proposal's exams
     * for the "Rekap Catatan Ujian Proposal" modal.
     *
     * @return array{
     *     examiners: list<array{
     *         stage_name: string,
     *         exam_date: string,
     *         role_label: string,
     *         lecturer_name: string,
     *         note: string
     *     }>,
     *     supervisors: list<array{
     *         stage_name: string,
     *         exam_date: string,
     *         role_label: string,
     *         lecturer_name: string,
     *         note: string
     *     }>
     * }
     */
    public function buildExamNotesRecap(ThesisProposal $proposal): array
    {
        $exams = $proposal->exams()
            ->with('stage')
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $examiners = [];
        $supervisors = [];

        foreach ($exams as $exam) {
            $stageName = (string) ($exam->stage?->name ?? '-');
            $examDate = $this->proposalService->formatDateLong($exam->exam_date);

            foreach ((array) ($exam->examiner_notes ?? []) as $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                $note = trim((string) ($entry['note'] ?? ''));
                if ($note === '') {
                    continue;
                }

                $examiners[] = [
                    'stage_name' => $stageName,
                    'exam_date' => $examDate,
                    'role_label' => (string) ($entry['role_label'] ?? __('academic.thesis_proposals.exams.tabs.examiners')),
                    'lecturer_name' => (string) ($entry['lecturer_name'] ?? '-'),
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

                $supervisors[] = [
                    'stage_name' => $stageName,
                    'exam_date' => $examDate,
                    'role_label' => (string) ($entry['role_label'] ?? __('academic.thesis_proposals.exams.tabs.supervisors')),
                    'lecturer_name' => (string) ($entry['lecturer_name'] ?? '-'),
                    'note' => $note,
                ];
            }
        }

        return [
            'examiners' => $examiners,
            'supervisors' => $supervisors,
        ];
    }

    /**
     * Build complete logic-free view data for the A4 printable Rekap Percakapan Bimbingan report
     * (single supervision when $supervisionId is provided, else all supervisions).
     *
     * @return array<string, mixed>
     */
    public function buildConsultationPrintData(ThesisProposal $proposal, ?int $supervisionId = null): array
    {
        $proposal->loadMissing(['student.studyProgram.faculty', 'supervisors.lecturer']);
        $student = $proposal->student;

        $query = $proposal->supervisions()
            ->with(['lecturer', 'messages'])
            ->orderBy('supervision_number')
            ->orderBy('id');

        if ($supervisionId !== null && $supervisionId > 0) {
            $query->whereKey($supervisionId);
        }

        $supervisions = $query->get();

        $formattedSupervisions = [];
        foreach ($supervisions as $supervision) {
            /** @var ThesisProposalSupervision $supervision */
            $messages = [];
            foreach ($supervision->messages as $msg) {
                /** @var ThesisProposalConsultationMessage $msg */
                $messages[] = [
                    'sender_role' => (string) $msg->sender_role,
                    'sender_role_label' => self::senderRoleLabel((string) $msg->sender_role),
                    'sender_name' => (string) $msg->sender_name,
                    'sent_at' => $msg->sent_at !== null
                        ? $msg->sent_at->copy()->locale(app()->getLocale())->translatedFormat('d M Y H:i')
                        : '-',
                    'message' => (string) $msg->message,
                ];
            }

            $formattedSupervisions[] = [
                'id' => (int) $supervision->getKey(),
                'number' => (int) $supervision->supervision_number,
                'date' => $this->proposalService->formatDateLong($supervision->supervision_date),
                'lecturer_name' => (string) ($supervision->lecturer?->full_name_with_titles ?? '-'),
                'topic' => (string) $supervision->topic,
                'discussion' => (string) ($supervision->discussion ?? ''),
                'is_approved' => (bool) $supervision->is_approved,
                'approval_label' => $supervision->is_approved
                    ? __('academic.thesis_proposals.supervisions.approved_yes')
                    : __('academic.thesis_proposals.supervisions.approved_no'),
                'supporting_links' => array_values(array_filter((array) ($supervision->supporting_links ?? []), 'is_string')),
                'supporting_attachments' => array_values(array_map(
                    static fn (mixed $path): string => basename((string) $path),
                    array_filter((array) ($supervision->supporting_attachments ?? []), 'filled'),
                )),
                'messages' => $messages,
            ];
        }

        $firstSupervision = $formattedSupervisions[0] ?? null;
        $scopeLabel = ($supervisionId !== null && $firstSupervision !== null)
            ? __('academic.thesis_proposals.consultations.print.scope_single', ['number' => $firstSupervision['number']])
            : __('academic.thesis_proposals.consultations.print.scope_all');

        $supervisorNames = [];
        foreach ($proposal->supervisors as $idx => $sup) {
            /** @var ThesisProposalSupervisor $sup */
            $supervisorNames[] = ($idx + 1).'. '.($sup->lecturer?->full_name_with_titles ?? '-');
        }

        return [
            'title' => __('academic.thesis_proposals.consultations.print.title'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => ThesisProposalResource::getUrl('consultations', ['record' => $proposal], panel: 'academic'),
            'scope_label' => $scopeLabel,
            'printed_at' => Carbon::now()->locale(app()->getLocale())->translatedFormat('d F Y H:i'),
            'proposal' => [
                'nim' => (string) ($student?->nim ?? '-'),
                'student_name' => (string) ($student?->full_name ?? '-'),
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'thesis_type' => ThesisProposalService::thesisTypeLabel((string) $proposal->thesis_type),
                'submission_date' => $this->proposalService->formatDateLong($proposal->submission_date),
                'title' => (string) $proposal->title,
                'supervisors' => $supervisorNames !== [] ? implode(' | ', $supervisorNames) : '-',
            ],
            'supervisions' => $formattedSupervisions,
        ];
    }

    /**
     * Format a lecturer option label consistently as "NIP/NIDN - Full Name with Titles".
     */
    public function formatLecturerOptionLabel(Lecturer $lecturer): string
    {
        $identifier = filled($lecturer->nip)
            ? (string) $lecturer->nip
            : (filled($lecturer->nidn) ? (string) $lecturer->nidn : (string) $lecturer->getKey());

        return sprintf('%s - %s', $identifier, $lecturer->full_name_with_titles);
    }

    /**
     * Format room label from RefClassroom.
     */
    public function formatRoomLabel(?RefClassroom $room): string
    {
        if (! $room instanceof RefClassroom) {
            return '-';
        }

        return sprintf('%s - %s', (string) $room->code, (string) $room->name);
    }

    /**
     * Normalize supporting_links repeater payload into a clean list of non-empty URL strings.
     *
     * @param  mixed  $rawLinks
     * @return list<string>
     */
    public function normalizeLinks(mixed $rawLinks): array
    {
        if (! is_array($rawLinks)) {
            return [];
        }

        $links = [];
        foreach ($rawLinks as $item) {
            $value = is_array($item) ? ($item['url'] ?? reset($item)) : $item;
            $trimmed = is_string($value) ? trim($value) : '';

            if ($trimmed !== '') {
                $links[] = $trimmed;
            }
        }

        return array_values(array_unique($links));
    }

    /**
     * Normalize supporting_attachments file upload state into a clean list of paths.
     *
     * @param  mixed  $rawAttachments
     * @return list<string>
     */
    public function normalizeAttachments(mixed $rawAttachments): array
    {
        if (! is_array($rawAttachments)) {
            return is_string($rawAttachments) && trim($rawAttachments) !== ''
                ? [trim($rawAttachments)]
                : [];
        }

        $paths = [];
        foreach ($rawAttachments as $item) {
            $trimmed = is_string($item) ? trim($item) : '';
            if ($trimmed !== '') {
                $paths[] = $trimmed;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Extract ordered deduplicated examiner IDs from either examiner_1..3 fields or examiners array.
     *
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    private function extractOrderedExaminerIds(array $data): array
    {
        $candidates = [];

        if (is_array($data['examiners'] ?? null)) {
            foreach ($data['examiners'] as $entry) {
                $candidates[] = is_array($entry) ? ($entry['employee_id'] ?? null) : $entry;
            }
        } else {
            $candidates = [
                $data['examiner_1_id'] ?? null,
                $data['examiner_2_id'] ?? null,
                $data['examiner_3_id'] ?? null,
            ];
        }

        $ordered = [];
        foreach ($candidates as $candidate) {
            if (! is_numeric($candidate) || (int) $candidate <= 0) {
                continue;
            }

            $id = (int) $candidate;
            if (! in_array($id, $ordered, true)) {
                $ordered[] = $id;
            }
        }

        return array_slice($ordered, 0, 3);
    }

    /**
     * Build structured examiner_notes JSON array from form state.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $examinerIds
     * @return list<array{employee_id: ?int, lecturer_name: string, role_label: string, note: string}>
     */
    private function buildStructuredExaminerNotes(array $data, array $examinerIds): array
    {
        if (is_array($data['examiner_notes'] ?? null)) {
            $normalized = [];
            foreach ($data['examiner_notes'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $note = trim((string) ($row['note'] ?? ''));
                if ($note === '') {
                    continue;
                }
                $normalized[] = [
                    'employee_id' => filled($row['employee_id'] ?? null) ? (int) $row['employee_id'] : null,
                    'lecturer_name' => (string) ($row['lecturer_name'] ?? '-'),
                    'role_label' => (string) ($row['role_label'] ?? __('academic.thesis_proposals.exams.tabs.examiners')),
                    'note' => $note,
                ];
            }

            return $normalized;
        }

        $lecturers = $examinerIds !== []
            ? Lecturer::query()->withoutUnitScope()->whereIn('id', $examinerIds)->get()->keyBy('id')
            : collect();

        $notes = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $note = trim((string) ($data["examiner_note_{$slot}"] ?? ''));
            if ($note === '') {
                continue;
            }

            $rawEmpId = $data["examiner_{$slot}_id"] ?? null;
            $empId = is_numeric($rawEmpId) && (int) $rawEmpId > 0 ? (int) $rawEmpId : null;
            /** @var Lecturer|null $lecturer */
            $lecturer = $empId !== null ? $lecturers->get($empId) : null;

            $notes[] = [
                'employee_id' => $empId,
                'lecturer_name' => $lecturer instanceof Lecturer
                    ? $lecturer->full_name_with_titles
                    : __('academic.thesis_proposals.exams.fields.examiner_slot', ['number' => $slot]),
                'role_label' => __('academic.thesis_proposals.exams.fields.examiner_slot', ['number' => $slot]),
                'note' => $note,
            ];
        }

        return $notes;
    }

    /**
     * Build structured supervisor_notes JSON array from form state.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{employee_id: ?int, lecturer_name: string, role_label: string, note: string}>
     */
    private function buildStructuredSupervisorNotes(ThesisProposal $proposal, array $data): array
    {
        if (is_array($data['supervisor_notes'] ?? null)) {
            $normalized = [];
            foreach ($data['supervisor_notes'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $note = trim((string) ($row['note'] ?? ''));
                if ($note === '') {
                    continue;
                }
                $normalized[] = [
                    'employee_id' => filled($row['employee_id'] ?? null) ? (int) $row['employee_id'] : null,
                    'lecturer_name' => (string) ($row['lecturer_name'] ?? '-'),
                    'role_label' => (string) ($row['role_label'] ?? __('academic.thesis_proposals.exams.tabs.supervisors')),
                    'note' => $note,
                ];
            }

            return $normalized;
        }

        $proposal->loadMissing('supervisors.lecturer');
        $notes = [];

        foreach ($proposal->supervisors as $index => $supervisor) {
            /** @var ThesisProposalSupervisor $supervisor */
            $slot = $index + 1;
            $note = trim((string) ($data["supervisor_note_{$supervisor->employee_id}"] ?? ($data["supervisor_note_{$slot}"] ?? '')));

            if ($note === '') {
                continue;
            }

            $notes[] = [
                'employee_id' => (int) $supervisor->employee_id,
                'lecturer_name' => (string) ($supervisor->lecturer?->full_name_with_titles ?? '-'),
                'role_label' => __('academic.thesis_proposals.supervisor_role', ['number' => $slot]),
                'note' => $note,
            ];
        }

        return $notes;
    }
}
