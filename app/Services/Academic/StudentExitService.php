<?php

namespace App\Services\Academic;

use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Models\Academic\Student;
use App\Models\Academic\StudentExit;
use App\Models\Academic\StudentExitBatch;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use BackedEnum;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Reusable business service powering SIM Akademik Perkuliahan > Administrasi > Mahasiswa Keluar:
 * single exit recording, editing, cancellation (restoring active status), collective NIM/name
 * token parsing, and collective batch persistence inside DB transactions.
 */
class StudentExitService
{
    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
    ) {}

    /**
     * Canonical exit status options (Status Keluar Mahasiswa).
     *
     * @return array<string, string>
     */
    public static function exitStatusOptions(): array
    {
        return [
            StudentExit::STATUS_WITHDRAWN => __('academic.administrasi.student_exit.statuses.withdrawn'),
            StudentExit::STATUS_DROPOUT => __('academic.administrasi.student_exit.statuses.dropout'),
            StudentExit::STATUS_TRANSFER => __('academic.administrasi.student_exit.statuses.transfer'),
            StudentExit::STATUS_DECEASED => __('academic.administrasi.student_exit.statuses.deceased'),
            StudentExit::STATUS_MISSING => __('academic.administrasi.student_exit.statuses.missing'),
            StudentExit::STATUS_OTHER => __('academic.administrasi.student_exit.statuses.other'),
        ];
    }

    /**
     * Resolve localized label for an exit_status key.
     */
    public static function exitStatusLabel(?string $status): string
    {
        if (blank($status)) {
            return '-';
        }

        $options = self::exitStatusOptions();

        return $options[(string) $status] ?? (string) $status;
    }

    /**
     * Resolve Filament badge color for an exit_status key.
     */
    public static function exitStatusColor(?string $status): string
    {
        return match ((string) $status) {
            StudentExit::STATUS_DROPOUT, StudentExit::STATUS_DECEASED => 'danger',
            StudentExit::STATUS_TRANSFER => 'info',
            StudentExit::STATUS_MISSING, StudentExit::STATUS_WITHDRAWN => 'warning',
            default => 'gray',
        };
    }

    /**
     * Safely unwrap a BackedEnum, UnitEnum, or scalar into a string.
     */
    public function unwrapStatusString(mixed $value, string $default = 'active'): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        $str = trim((string) $value);

        return $str !== '' ? $str : $default;
    }

    /**
     * Map an exit_status slug to StudentStatus, StudentStatusCode, and AKM status slug.
     *
     * @return array{student_status: StudentStatus, status_code: StudentStatusCode, akm_status: string}
     */
    public function mapExitStatusTargets(string $exitStatus): array
    {
        if ($exitStatus === StudentExit::STATUS_DROPOUT) {
            return [
                'student_status' => StudentStatus::DroppedOut,
                'status_code' => StudentStatusCode::DroppedOut,
                'akm_status' => StudentSemesterStatus::STATUS_DROPOUT,
            ];
        }

        $statusCode = match ($exitStatus) {
            StudentExit::STATUS_TRANSFER => StudentStatusCode::Transferred,
            StudentExit::STATUS_DECEASED => StudentStatusCode::Deceased,
            StudentExit::STATUS_MISSING => StudentStatusCode::Missing,
            default => StudentStatusCode::Withdrawn,
        };

        return [
            'student_status' => StudentStatus::Withdrawn,
            'status_code' => $statusCode,
            'akm_status' => StudentSemesterStatus::STATUS_WITHDRAWN,
        ];
    }

    /**
     * Searchable student options excluding students who already have an active exit record.
     *
     * @return array<int, string>
     */
    public function getEligibleStudentOptions(?int $includeStudentId = null): array
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim');

        if (Schema::hasTable('student_exits')) {
            $query->where(static function ($q) use ($includeStudentId): void {
                $q->whereDoesntHave('exitRecord');

                if ($includeStudentId !== null) {
                    $q->orWhere('id', $includeStudentId);
                }
            });
        }

        return $query
            ->get(['id', 'nim', 'full_name'])
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s - %s', (string) $student->nim, (string) $student->full_name),
            ])
            ->all();
    }

    /**
     * Resolve reactive display metadata (study program & last AKM period) for a selected student.
     *
     * @return array{study_program: string, last_period_id: ?int, last_period_name: string}
     */
    public function resolveStudentSummary(int $studentId): array
    {
        $student = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'entryPeriod', 'semesterStatuses.academicPeriod'])
            ->find($studentId);

        if (! $student instanceof Student) {
            return [
                'study_program' => '-',
                'last_period_id' => null,
                'last_period_name' => '-',
            ];
        }

        $latestAkm = $student->resolveLatestSemesterStatus();
        $period = $latestAkm?->academicPeriod ?? $student->entryPeriod;

        return [
            'study_program' => $this->formatStudyProgramLabel($student),
            'last_period_id' => $period !== null ? (int) $period->getKey() : null,
            'last_period_name' => (string) ($period?->name ?: $period?->code ?: '-'),
        ];
    }

    /**
     * Format "{degree_level} - {name}" study program display label for a student.
     */
    public function formatStudyProgramLabel(?Student $student): string
    {
        $program = $student?->studyProgram;

        if ($program === null) {
            return '-';
        }

        $degree = trim((string) ($program->degree_level ?? ''));
        $name = trim((string) ($program->name ?? ''));

        if ($degree !== '' && $name !== '') {
            return sprintf('%s - %s', $degree, $name);
        }

        return $name !== '' ? $name : '-';
    }

    /**
     * Record a single student exit inside a DB transaction and sync academic_students + latest AKM.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function recordSingleExit(int $studentId, array $data, ?int $userId, ?int $batchId = null): StudentExit
    {
        $exitStatus = trim((string) ($data['exit_status'] ?? ''));

        if (! array_key_exists($exitStatus, self::exitStatusOptions())) {
            throw ValidationException::withMessages([
                'exit_status' => __('academic.administrasi.student_exit.validation.invalid_status'),
            ]);
        }

        if (blank($data['exit_date'] ?? null)) {
            throw ValidationException::withMessages([
                'exit_date' => __('academic.administrasi.student_exit.validation.exit_date_required'),
            ]);
        }

        return DB::transaction(function () use ($studentId, $data, $exitStatus, $userId, $batchId): StudentExit {
            $student = Student::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->find($studentId);

            if (! $student instanceof Student) {
                throw ValidationException::withMessages([
                    'student_id' => __('academic.administrasi.student_exit.validation.student_not_found'),
                ]);
            }

            if (StudentExit::query()->where('student_id', $student->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'student_id' => __('academic.administrasi.student_exit.validation.already_exited', [
                        'nim' => (string) $student->nim,
                    ]),
                ]);
            }

            $latestAkm = $student->resolveLatestSemesterStatus();
            $lastPeriodId = $latestAkm?->ref_academic_period_id
                ?: ($student->entry_period_id ?: $this->semesterStatusService->resolveDefaultAcademicPeriodId());

            $previousStatus = $this->unwrapStatusString($student->status, 'active');

            $exit = StudentExit::query()->create([
                'student_id' => $student->getKey(),
                'last_academic_period_id' => $lastPeriodId !== null ? (int) $lastPeriodId : null,
                'exit_status' => $exitStatus,
                'sk_number' => filled($data['sk_number'] ?? null) ? trim((string) $data['sk_number']) : null,
                'sk_date' => filled($data['sk_date'] ?? null) ? (string) $data['sk_date'] : null,
                'exit_date' => (string) $data['exit_date'],
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'attachment_path' => filled($data['attachment_path'] ?? null) ? (string) $data['attachment_path'] : null,
                'student_exit_batch_id' => $batchId,
                'previous_student_status' => $previousStatus,
                'created_by' => $userId,
            ]);

            $this->syncStudentAndLatestAkmStatus($student, $latestAkm, $exitStatus);

            return $exit->fresh(['student.studyProgram', 'lastAcademicPeriod', 'batch', 'createdByUser']);
        });
    }

    /**
     * Update an existing student exit record and resynchronize student & latest AKM statuses.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateExit(StudentExit $exit, array $data): StudentExit
    {
        $exitStatus = trim((string) ($data['exit_status'] ?? $exit->exit_status));

        if (! array_key_exists($exitStatus, self::exitStatusOptions())) {
            throw ValidationException::withMessages([
                'exit_status' => __('academic.administrasi.student_exit.validation.invalid_status'),
            ]);
        }

        if (blank($data['exit_date'] ?? null)) {
            throw ValidationException::withMessages([
                'exit_date' => __('academic.administrasi.student_exit.validation.exit_date_required'),
            ]);
        }

        return DB::transaction(function () use ($exit, $data, $exitStatus): StudentExit {
            /** @var StudentExit $locked */
            $locked = StudentExit::query()
                ->whereKey($exit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->forceFill([
                'exit_status' => $exitStatus,
                'sk_number' => filled($data['sk_number'] ?? null) ? trim((string) $data['sk_number']) : null,
                'sk_date' => filled($data['sk_date'] ?? null) ? (string) $data['sk_date'] : null,
                'exit_date' => (string) $data['exit_date'],
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'attachment_path' => array_key_exists('attachment_path', $data)
                    ? (filled($data['attachment_path']) ? (string) $data['attachment_path'] : null)
                    : $locked->attachment_path,
            ])->save();

            $student = Student::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->find($locked->student_id);

            if ($student instanceof Student) {
                $latestAkm = $student->resolveLatestSemesterStatus();
                $this->syncStudentAndLatestAkmStatus($student, $latestAkm, $exitStatus);
            }

            return $locked->fresh(['student.studyProgram', 'lastAcademicPeriod', 'batch', 'createdByUser']);
        });
    }

    /**
     * Cancel a student exit record inside a DB transaction and restore the student back to active.
     */
    public function cancelExit(StudentExit $exit): void
    {
        DB::transaction(function () use ($exit): void {
            /** @var StudentExit|null $locked */
            $locked = StudentExit::query()
                ->whereKey($exit->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked instanceof StudentExit) {
                return;
            }

            $student = Student::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->find($locked->student_id);

            if ($student instanceof Student) {
                $student->forceFill([
                    'status' => StudentStatus::Active,
                    'status_code' => StudentStatusCode::Active,
                ])->save();

                $latestAkm = $student->resolveLatestSemesterStatus();

                if ($latestAkm instanceof StudentSemesterStatus) {
                    $latestAkm->forceFill([
                        'status' => StudentSemesterStatus::STATUS_ACTIVE,
                        'status_code' => StudentStatusCode::Active,
                    ])->save();
                }
            }

            $locked->delete();
        });
    }

    /**
     * Parse pasted NIMs or student names (Excel column, newline, comma, tab, semicolon,
     * or space-separated NIM tokens) into matched, ambiguous, and invalid buckets.
     *
     * @return array{
     *     matched: list<array<string, mixed>>,
     *     ambiguous: list<array<string, mixed>>,
     *     invalid: list<array<string, mixed>>
     * }
     */
    public function parseCollectiveTokens(string $rawInput): array
    {
        $tokens = $this->tokenizeCollectiveInput($rawInput);

        if ($tokens === []) {
            return [
                'matched' => [],
                'ambiguous' => [],
                'invalid' => [],
            ];
        }

        /** @var Collection<int, Student> $allStudents */
        $allStudents = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'exitRecord', 'entryPeriod', 'semesterStatuses.academicPeriod'])
            ->get();

        $byLowerNim = [];
        foreach ($allStudents as $student) {
            $nimKey = mb_strtolower(trim((string) $student->nim));
            if ($nimKey !== '') {
                $byLowerNim[$nimKey] = $student;
            }
        }

        $matched = [];
        $ambiguous = [];
        $invalid = [];
        $seenStudentIds = [];

        foreach ($tokens as $token) {
            $lowerToken = mb_strtolower($token);

            // 1. Exact NIM match
            if (isset($byLowerNim[$lowerToken])) {
                /** @var Student $student */
                $student = $byLowerNim[$lowerToken];
                $sid = (int) $student->getKey();

                if ($student->exitRecord !== null) {
                    $invalid[] = [
                        'token' => $token,
                        'status' => 'invalid',
                        'reason' => __('academic.administrasi.student_exit.collective.reasons.already_exited', [
                            'nim' => (string) $student->nim,
                            'name' => (string) $student->full_name,
                        ]),
                    ];

                    continue;
                }

                if (isset($seenStudentIds[$sid])) {
                    continue;
                }

                $seenStudentIds[$sid] = true;
                $matched[] = $this->formatMatchedCandidate($token, $student);

                continue;
            }

            // 2. Partial name match
            $nameMatches = $allStudents
                ->filter(static fn (Student $s): bool => str_contains(mb_strtolower((string) $s->full_name), $lowerToken))
                ->values();

            if ($nameMatches->isEmpty()) {
                $invalid[] = [
                    'token' => $token,
                    'status' => 'invalid',
                    'reason' => __('academic.administrasi.student_exit.collective.reasons.not_found'),
                ];

                continue;
            }

            $activeMatches = $nameMatches->filter(static fn (Student $s): bool => $s->exitRecord === null)->values();

            if ($activeMatches->isEmpty()) {
                /** @var Student $firstExited */
                $firstExited = $nameMatches->first();
                $invalid[] = [
                    'token' => $token,
                    'status' => 'invalid',
                    'reason' => __('academic.administrasi.student_exit.collective.reasons.already_exited', [
                        'nim' => (string) $firstExited->nim,
                        'name' => (string) $firstExited->full_name,
                    ]),
                ];

                continue;
            }

            if ($activeMatches->count() === 1) {
                /** @var Student $only */
                $only = $activeMatches->first();
                $sid = (int) $only->getKey();

                if (! isset($seenStudentIds[$sid])) {
                    $seenStudentIds[$sid] = true;
                    $matched[] = $this->formatMatchedCandidate($token, $only);
                }

                continue;
            }

            $ambiguous[] = [
                'token' => $token,
                'status' => 'ambiguous',
                'candidates' => $activeMatches
                    ->take(10)
                    ->map(fn (Student $c): array => $this->formatMatchedCandidate($token, $c))
                    ->values()
                    ->all(),
            ];
        }

        return [
            'matched' => $matched,
            'ambiguous' => $ambiguous,
            'invalid' => $invalid,
        ];
    }

    /**
     * Persist a collective exit batch and all staged student exit rows inside a single DB transaction.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $defaults
     *
     * @throws ValidationException
     */
    public function saveCollectiveExit(array $rows, array $defaults, ?int $userId): StudentExitBatch
    {
        $normalizedRows = [];
        $seenIds = [];

        foreach ($rows as $index => $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            if ($studentId <= 0 || isset($seenIds[$studentId])) {
                continue;
            }

            $exitStatus = trim((string) ($row['exit_status'] ?? $defaults['exit_status'] ?? ''));
            $exitDate = filled($row['exit_date'] ?? null)
                ? (string) $row['exit_date']
                : (filled($defaults['exit_date'] ?? null) ? (string) $defaults['exit_date'] : '');

            if (! array_key_exists($exitStatus, self::exitStatusOptions())) {
                throw ValidationException::withMessages([
                    "rows.{$index}.exit_status" => __('academic.administrasi.student_exit.validation.invalid_status'),
                ]);
            }

            if ($exitDate === '') {
                throw ValidationException::withMessages([
                    "rows.{$index}.exit_date" => __('academic.administrasi.student_exit.validation.exit_date_required'),
                ]);
            }

            $seenIds[$studentId] = true;
            $normalizedRows[] = [
                'student_id' => $studentId,
                'exit_status' => $exitStatus,
                'sk_number' => filled($row['sk_number'] ?? null) ? trim((string) $row['sk_number']) : (filled($defaults['sk_number'] ?? null) ? trim((string) $defaults['sk_number']) : null),
                'sk_date' => filled($row['sk_date'] ?? null) ? (string) $row['sk_date'] : (filled($defaults['sk_date'] ?? null) ? (string) $defaults['sk_date'] : null),
                'exit_date' => $exitDate,
                'notes' => filled($row['notes'] ?? null) ? trim((string) $row['notes']) : (filled($defaults['notes'] ?? null) ? trim((string) $defaults['notes']) : null),
            ];
        }

        if ($normalizedRows === []) {
            throw ValidationException::withMessages([
                'rows' => __('academic.administrasi.student_exit.validation.collective_rows_required'),
            ]);
        }

        return DB::transaction(function () use ($normalizedRows, $defaults, $userId): StudentExitBatch {
            $batchStatus = trim((string) ($defaults['exit_status'] ?? $normalizedRows[0]['exit_status']));
            if (! array_key_exists($batchStatus, self::exitStatusOptions())) {
                $batchStatus = (string) $normalizedRows[0]['exit_status'];
            }

            $batchExitDate = filled($defaults['exit_date'] ?? null)
                ? (string) $defaults['exit_date']
                : (string) $normalizedRows[0]['exit_date'];

            $batch = StudentExitBatch::query()->create([
                'batch_code' => $this->generateNextBatchCode(),
                'exit_status' => $batchStatus,
                'sk_number' => filled($defaults['sk_number'] ?? null) ? trim((string) $defaults['sk_number']) : null,
                'sk_date' => filled($defaults['sk_date'] ?? null) ? (string) $defaults['sk_date'] : null,
                'exit_date' => $batchExitDate,
                'notes' => filled($defaults['notes'] ?? null) ? trim((string) $defaults['notes']) : null,
                'total_students' => 0,
                'created_by' => $userId,
            ]);

            $savedCount = 0;

            foreach ($normalizedRows as $rowData) {
                $this->recordSingleExit(
                    studentId: (int) $rowData['student_id'],
                    data: $rowData,
                    userId: $userId,
                    batchId: (int) $batch->getKey(),
                );
                $savedCount++;
            }

            $batch->forceFill(['total_students' => $savedCount])->save();

            return $batch->fresh(['exits.student', 'createdByUser']);
        });
    }

    /**
     * Generate the next unique batch code such as EXIT-20261-001.
     */
    public function generateNextBatchCode(): string
    {
        $periodId = $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        $periodCode = $periodId !== null
            ? (string) (AcademicPeriod::query()->whereKey($periodId)->value('code') ?: now()->format('Y').'1')
            : now()->format('Y').'1';

        $prefix = 'EXIT-'.$periodCode.'-';

        $latestCode = StudentExitBatch::query()
            ->where('batch_code', 'like', $prefix.'%')
            ->orderByDesc('batch_code')
            ->value('batch_code');

        $nextSeq = 1;
        if (is_string($latestCode) && str_starts_with($latestCode, $prefix)) {
            $suffix = substr($latestCode, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextSeq = ((int) $suffix) + 1;
            }
        }

        return sprintf('%s%03d', $prefix, $nextSeq);
    }

    /**
     * Build view-ready rows for the Riwayat Kolektif modal (zero @php in Blade).
     *
     * @return list<array<string, mixed>>
     */
    public function getCollectiveHistoryRows(): array
    {
        if (! Schema::hasTable('student_exit_batches')) {
            return [];
        }

        return StudentExitBatch::query()
            ->with('createdByUser')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(static fn (StudentExitBatch $batch): array => [
                'batch_code' => (string) $batch->batch_code,
                'created_at_display' => $batch->created_at !== null
                    ? $batch->created_at->locale(app()->getLocale())->translatedFormat('d M Y H:i')
                    : '-',
                'exit_status_label' => self::exitStatusLabel($batch->exit_status),
                'exit_status_color' => self::exitStatusColor($batch->exit_status),
                'sk_number' => filled($batch->sk_number) ? (string) $batch->sk_number : '-',
                'exit_date_display' => $batch->exit_date !== null
                    ? $batch->exit_date->locale(app()->getLocale())->translatedFormat('d M Y')
                    : '-',
                'total_students' => (int) $batch->total_students,
                'operator' => (string) ($batch->createdByUser?->name ?: '-'),
            ])
            ->values()
            ->all();
    }

    /**
     * Synchronize student master status and latest StudentSemesterStatus (AKM) with exit_status.
     */
    public function syncStudentAndLatestAkmStatus(
        Student $student,
        ?StudentSemesterStatus $latestAkm,
        string $exitStatus,
    ): void {
        $targets = $this->mapExitStatusTargets($exitStatus);

        $student->forceFill([
            'status' => $targets['student_status'],
            'status_code' => $targets['status_code'],
        ])->save();

        if ($latestAkm instanceof StudentSemesterStatus) {
            $latestAkm->forceFill([
                'status' => $targets['akm_status'],
                'status_code' => StudentSemesterStatus::statusSlugToCode($targets['akm_status']),
            ])->save();
        }
    }

    /**
     * Split raw collective input into deduplicated non-empty tokens while preserving multi-word names.
     *
     * @return list<string>
     */
    public function tokenizeCollectiveInput(string $rawInput): array
    {
        $segments = preg_split('/[\r\n,;\t]+/', $rawInput) ?: [];
        $tokens = [];
        $seen = [];

        foreach ($segments as $segment) {
            $trimmed = trim((string) $segment);
            if ($trimmed === '') {
                continue;
            }

            $parts = preg_split('/\s+/', $trimmed) ?: [];
            $allCodeLike = count($parts) > 1 && collect($parts)->every(
                static fn (string $part): bool => preg_match('/\d/', $part) === 1,
            );

            $candidates = $allCodeLike ? $parts : [$trimmed];

            foreach ($candidates as $candidate) {
                $clean = trim($candidate);
                if ($clean === '') {
                    continue;
                }

                $key = mb_strtolower($clean);
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $tokens[] = $clean;
                }
            }
        }

        return $tokens;
    }

    /**
     * Build a standardized matched student payload for collective staging.
     *
     * @return array<string, mixed>
     */
    public function formatMatchedCandidate(string $token, Student $student): array
    {
        $latestAkm = $student->resolveLatestSemesterStatus();
        $period = $latestAkm?->academicPeriod ?? $student->entryPeriod;

        return [
            'token' => $token,
            'status' => 'matched',
            'student_id' => (int) $student->getKey(),
            'nim' => (string) $student->nim,
            'full_name' => (string) $student->full_name,
            'student_label' => sprintf('%s - %s', (string) $student->nim, (string) $student->full_name),
            'study_program_label' => $this->formatStudyProgramLabel($student),
            'last_period_name' => (string) ($period?->name ?: $period?->code ?: '-'),
        ];
    }
}
