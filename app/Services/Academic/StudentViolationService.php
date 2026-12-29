<?php

namespace App\Services\Academic;

use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEducationLevel;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\StudentAffairs\StudentViolationGroup;
use App\Models\StudentAffairs\StudentViolationSanction;
use App\Models\StudentAffairs\StudentViolationType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Reusable business and cascading lookup service for SIM Akademik Kemahasiswaan > Pelanggaran:
 * - Jenis Pelanggaran (ms-jenispelanggaran)
 * - Kelompok Pelanggaran (ms-kelompokpelanggaran)
 * - Sanksi Pelanggaran (ms-sanksipelanggaran)
 * - Daftar Pelanggaran (list-pelanggaranmhs)
 * - Validasi Pelanggaran (set-validasipelanggaran)
 */
class StudentViolationService
{
    /**
     * Violation type options keyed by ID.
     *
     * @return array<int, string>
     */
    public function getViolationTypeOptions(): array
    {
        return StudentViolationType::query()
            ->orderBy('min_point')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Education level options (Jenjang) sourced from existing ref_education_levels.
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        $levels = RefEducationLevel::query()
            ->where('is_higher_education', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($levels->isEmpty()) {
            $levels = RefEducationLevel::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        return $levels
            ->mapWithKeys(static fn (RefEducationLevel $level): array => [
                (int) $level->getKey() => sprintf('%s - %s', (string) $level->code, (string) $level->name),
            ])
            ->all();
    }

    /**
     * Violation group options optionally scoped to a violation type.
     *
     * @return array<int, string>
     */
    public function getViolationGroupOptions(?int $violationTypeId = null): array
    {
        return StudentViolationGroup::query()
            ->when(
                $violationTypeId !== null && $violationTypeId > 0,
                static fn (Builder $query): Builder => $query->where('student_violation_type_id', $violationTypeId),
            )
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (StudentViolationGroup $group): array => [
                (int) $group->getKey() => sprintf('%s (%d %s)', (string) $group->name, (int) $group->points, __('student_violation.units.points')),
            ])
            ->all();
    }

    /**
     * Violation sanction options optionally scoped to a violation type.
     *
     * @return array<int, string>
     */
    public function getViolationSanctionOptions(?int $violationTypeId = null): array
    {
        return StudentViolationSanction::query()
            ->when(
                $violationTypeId !== null && $violationTypeId > 0,
                static fn (Builder $query): Builder => $query->where('student_violation_type_id', $violationTypeId),
            )
            ->orderBy('name')
            ->orderBy('id')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Authoritatively resolve violation points for a chosen StudentViolationGroup ID.
     */
    public function resolveGroupPoints(mixed $groupId): int
    {
        if (! is_numeric($groupId) || (int) $groupId <= 0) {
            return 0;
        }

        $points = StudentViolationGroup::query()
            ->whereKey((int) $groupId)
            ->value('points');

        return is_numeric($points) ? max(0, (int) $points) : 0;
    }

    /**
     * Academic period options ordered newest first.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Resolve default active academic period ID (preferring active period / '2026 Ganjil').
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        $active = AcademicPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->first();

        if ($active instanceof AcademicPeriod) {
            return (int) $active->getKey();
        }

        $named = AcademicPeriod::query()
            ->where('name', '2026 Ganjil')
            ->orWhere('code', '20261')
            ->orderByDesc('code')
            ->first();

        if ($named instanceof AcademicPeriod) {
            return (int) $named->getKey();
        }

        $latest = AcademicPeriod::query()->orderByDesc('code')->first();

        return $latest instanceof AcademicPeriod ? (int) $latest->getKey() : null;
    }

    /**
     * Search students by NIM or full name.
     *
     * @return array<int, string>
     */
    public function searchStudentOptions(?string $search = null, int $limit = 40): array
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim');

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('nim', 'like', $like)
                    ->orWhere('full_name', 'like', $like);
            });
        }

        return $query
            ->limit(max(1, $limit))
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s - %s', (string) $student->nim, (string) $student->full_name),
            ])
            ->all();
    }

    /**
     * Resolve formatted student option label by ID.
     */
    public function getStudentOptionLabel(mixed $studentId): ?string
    {
        if (! is_numeric($studentId) || (int) $studentId <= 0) {
            return null;
        }

        $student = Student::query()->withoutUnitScope()->find((int) $studentId);

        return $student instanceof Student
            ? sprintf('%s - %s', (string) $student->nim, (string) $student->full_name)
            : null;
    }

    /**
     * Create or update a StudentViolation transactionally, resolving points authoritatively
     * from StudentViolationGroup and stamping/clearing validated_by & validated_at.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveViolation(
        array $data,
        ?StudentViolation $violation = null,
        ?int $userId = null,
    ): StudentViolation {
        $typeId = is_numeric($data['student_violation_type_id'] ?? null)
            ? (int) $data['student_violation_type_id']
            : 0;
        $groupId = is_numeric($data['student_violation_group_id'] ?? null)
            ? (int) $data['student_violation_group_id']
            : 0;
        $sanctionId = is_numeric($data['student_violation_sanction_id'] ?? null)
            ? (int) $data['student_violation_sanction_id']
            : 0;

        /** @var StudentViolationGroup $group */
        $group = StudentViolationGroup::query()->findOrFail($groupId);

        /** @var StudentViolationSanction $sanction */
        $sanction = StudentViolationSanction::query()->findOrFail($sanctionId);

        $errors = [];

        if ((int) $group->student_violation_type_id !== $typeId) {
            $errors['student_violation_group_id'] = __('student_violation.violations.validation.group_type_mismatch');
        }

        if ((int) $sanction->student_violation_type_id !== $typeId) {
            $errors['student_violation_sanction_id'] = __('student_violation.violations.validation.sanction_type_mismatch');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $isValid = (bool) ($data['is_valid'] ?? false);
        $validatedBy = $violation?->validated_by;
        $validatedAt = $violation?->validated_at;

        if ($isValid) {
            $wasValid = $violation instanceof StudentViolation && (bool) $violation->is_valid;
            if (! $wasValid || $validatedAt === null) {
                $validatedBy = $userId;
                $validatedAt = now();
            }
        } else {
            $validatedBy = null;
            $validatedAt = null;
        }

        $payload = [
            'student_id' => (int) ($data['student_id'] ?? 0),
            'ref_academic_period_id' => (int) ($data['ref_academic_period_id'] ?? 0),
            'student_violation_type_id' => $typeId,
            'student_violation_group_id' => (int) $group->getKey(),
            'student_violation_sanction_id' => (int) $sanction->getKey(),
            'name' => trim((string) ($data['name'] ?? '')),
            'location' => trim((string) ($data['location'] ?? '')),
            'violation_date' => $this->normalizeDateString($data['violation_date'] ?? null) ?? now()->toDateString(),
            'points' => max(0, (int) $group->points),
            'supporting_file_path' => filled($data['supporting_file_path'] ?? null)
                ? trim((string) $data['supporting_file_path'])
                : null,
            'is_valid' => $isValid,
            'validated_by' => $validatedBy,
            'validated_at' => $validatedAt,
        ];

        return DB::transaction(static function () use ($payload, $violation): StudentViolation {
            if ($violation instanceof StudentViolation && $violation->exists) {
                $violation->update($payload);
                $saved = $violation;
            } else {
                /** @var StudentViolation $saved */
                $saved = StudentViolation::query()->create($payload);
            }

            return $saved->fresh([
                'student',
                'academicPeriod',
                'violationType',
                'violationGroup',
                'sanction',
                'validator',
            ]) ?? $saved;
        });
    }

    /**
     * Delete a StudentViolation cleanly inside DB::transaction.
     */
    public function deleteViolation(StudentViolation $violation): void
    {
        DB::transaction(static function () use ($violation): void {
            $violation->delete();
        });
    }

    /**
     * Delete a StudentViolationType while blocking deletion if referenced by groups, sanctions, or violations.
     */
    public function deleteViolationType(StudentViolationType $type): void
    {
        if ($type->groups()->exists() || $type->sanctions()->exists() || $type->violations()->exists()) {
            throw ValidationException::withMessages([
                'violation_type' => __('student_violation.types.validation.in_use'),
            ]);
        }

        DB::transaction(static function () use ($type): void {
            $type->delete();
        });
    }

    /**
     * Delete a StudentViolationGroup while blocking deletion if referenced by student violations.
     */
    public function deleteViolationGroup(StudentViolationGroup $group): void
    {
        if ($group->violations()->exists()) {
            throw ValidationException::withMessages([
                'violation_group' => __('student_violation.groups.validation.in_use'),
            ]);
        }

        DB::transaction(static function () use ($group): void {
            $group->delete();
        });
    }

    /**
     * Delete a StudentViolationSanction while blocking deletion if referenced by student violations.
     */
    public function deleteViolationSanction(StudentViolationSanction $sanction): void
    {
        if ($sanction->violations()->exists()) {
            throw ValidationException::withMessages([
                'violation_sanction' => __('student_violation.sanctions.validation.in_use'),
            ]);
        }

        DB::transaction(static function () use ($sanction): void {
            $sanction->delete();
        });
    }

    /**
     * Build an empty placeholder student violation validation summary payload
     * (zero @php logic needed in Blade).
     *
     * @return array<string, mixed>
     */
    public function emptyStudentViolationValidationSummary(): array
    {
        return [
            'has_student' => false,
            'student_id' => null,
            'student_label' => '-',
            'faculty_name' => '-',
            'study_program_name' => '-',
            'entry_period_label' => '-',
            'semester_number' => '-',
            'ipk_formatted' => '-',
            'total_points' => 0,
            'total_valid_points' => 0,
            'summary_items' => [
                ['label' => __('student_violation.validation_page.summary.name'), 'value' => '-'],
                ['label' => __('student_violation.validation_page.summary.faculty'), 'value' => '-'],
                ['label' => __('student_violation.validation_page.summary.study_program'), 'value' => '-'],
                ['label' => __('student_violation.validation_page.summary.entry_period'), 'value' => '-'],
                ['label' => __('student_violation.validation_page.summary.semester'), 'value' => '-'],
                ['label' => __('student_violation.validation_page.summary.ipk'), 'value' => '-'],
                ['label' => __('student_violation.validation_page.summary.total_points'), 'value' => '0', 'badge_color' => 'warning'],
                ['label' => __('student_violation.validation_page.summary.total_valid_points'), 'value' => '0', 'badge_color' => 'danger'],
            ],
            'violations' => [],
        ];
    }

    /**
     * Build view-ready student summary and ordered violation list for Validasi Pelanggaran
     * (zero @php logic needed in Blade).
     *
     * @return array{
     *     has_student: bool,
     *     student_id: int|null,
     *     student_label: string,
     *     faculty_name: string,
     *     study_program_name: string,
     *     entry_period_label: string,
     *     semester_number: int|string,
     *     ipk_formatted: string,
     *     total_points: int,
     *     total_valid_points: int,
     *     summary_items: list<array{label: string, value: string, badge_color?: string}>,
     *     violations: list<array<string, mixed>>,
     * }
     */
    public function buildStudentViolationValidationSummary(int $studentId): array
    {
        $student = Student::query()
            ->withoutUnitScope()
            ->with([
                'studyProgram.faculty',
                'entryPeriod',
                'semesterStatuses.academicPeriod',
            ])
            ->find($studentId);

        if (! $student instanceof Student) {
            return $this->emptyStudentViolationValidationSummary();
        }

        $violations = StudentViolation::query()
            ->where('student_id', $student->getKey())
            ->with([
                'academicPeriod',
                'violationType',
                'violationGroup',
                'sanction',
                'validator',
            ])
            ->orderByDesc('ref_academic_period_id')
            ->orderByDesc('violation_date')
            ->orderByDesc('id')
            ->get();

        $totalPoints = 0;
        $totalValidPoints = 0;
        $rows = [];

        foreach ($violations->values() as $idx => $violation) {
            $points = max(0, (int) $violation->points);
            $isValid = (bool) $violation->is_valid;

            $totalPoints += $points;
            if ($isValid) {
                $totalValidPoints += $points;
            }

            $fileUrl = filled($violation->supporting_file_path)
                ? Storage::disk('public')->url((string) $violation->supporting_file_path)
                : null;
            $fileName = filled($violation->supporting_file_path)
                ? basename((string) $violation->supporting_file_path)
                : null;

            $typeAndGroup = trim(implode(' — ', array_filter([
                (string) ($violation->violationType?->name ?? ''),
                (string) ($violation->violationGroup?->name ?? ''),
            ]))) ?: '-';

            $rows[] = [
                'id' => (int) $violation->getKey(),
                'no' => $idx + 1,
                'period_name' => (string) ($violation->academicPeriod?->name ?? '-'),
                'type_and_group_label' => $typeAndGroup,
                'name' => (string) $violation->name,
                'sanction_name' => (string) ($violation->sanction?->name ?? '-'),
                'date_formatted' => AcademicPeriod::formatLocalizedDate($violation->violation_date) ?? '-',
                'points' => $points,
                'file_url' => $fileUrl,
                'file_name' => $fileName,
                'is_valid' => $isValid,
            ];
        }

        $latestStatus = $student->resolveLatestSemesterStatus();
        $semesterNumber = (int) ($latestStatus?->semester_number ?? $student->current_semester ?? 1);
        $ipkRaw = (float) ($latestStatus?->gpa ?? $student->gpa ?? 0.0);
        $ipkFormatted = number_format($ipkRaw, 2, ',', '.');

        $studentLabel = sprintf('%s - %s', (string) $student->nim, (string) $student->full_name);
        $facultyName = (string) ($student->studyProgram?->faculty?->name ?? '-');
        $studyProgramName = (string) ($student->studyProgram?->name ?? '-');
        $entryPeriodLabel = (string) ($student->entryPeriod?->name ?? ($student->entry_period_code ?: '-'));

        return [
            'has_student' => true,
            'student_id' => (int) $student->getKey(),
            'student_label' => $studentLabel,
            'faculty_name' => $facultyName,
            'study_program_name' => $studyProgramName,
            'entry_period_label' => $entryPeriodLabel,
            'semester_number' => $semesterNumber,
            'ipk_formatted' => $ipkFormatted,
            'total_points' => $totalPoints,
            'total_valid_points' => $totalValidPoints,
            'summary_items' => [
                ['label' => __('student_violation.validation_page.summary.name'), 'value' => $studentLabel],
                ['label' => __('student_violation.validation_page.summary.faculty'), 'value' => $facultyName],
                ['label' => __('student_violation.validation_page.summary.study_program'), 'value' => $studyProgramName],
                ['label' => __('student_violation.validation_page.summary.entry_period'), 'value' => $entryPeriodLabel],
                ['label' => __('student_violation.validation_page.summary.semester'), 'value' => (string) $semesterNumber],
                ['label' => __('student_violation.validation_page.summary.ipk'), 'value' => $ipkFormatted],
                ['label' => __('student_violation.validation_page.summary.total_points'), 'value' => (string) $totalPoints, 'badge_color' => 'warning'],
                ['label' => __('student_violation.validation_page.summary.total_valid_points'), 'value' => (string) $totalValidPoints, 'badge_color' => 'danger'],
            ],
            'violations' => $rows,
        ];
    }

    /**
     * Persist inline violation validation checkboxes transactionally,
     * stamping validated_by/validated_at when checked and clearing when unchecked.
     *
     * @param  array<int|string, mixed>  $rows
     */
    public function saveStudentViolationsValidation(
        int $studentId,
        array $rows,
        ?int $userId,
    ): int {
        if ($studentId <= 0 || $rows === []) {
            return 0;
        }

        return DB::transaction(static function () use ($studentId, $rows, $userId): int {
            $violations = StudentViolation::query()
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($violations->isEmpty()) {
                return 0;
            }

            $updated = 0;

            foreach ($rows as $violationId => $rowData) {
                if (! is_numeric($violationId)) {
                    continue;
                }

                /** @var StudentViolation|null $violation */
                $violation = $violations->get((int) $violationId);
                if (! $violation instanceof StudentViolation) {
                    continue;
                }

                $isValid = is_array($rowData)
                    ? filter_var($rowData['is_valid'] ?? false, FILTER_VALIDATE_BOOLEAN)
                    : filter_var($rowData, FILTER_VALIDATE_BOOLEAN);

                $validatedBy = $violation->validated_by;
                $validatedAt = $violation->validated_at;

                if ($isValid) {
                    if (! (bool) $violation->is_valid || $validatedAt === null) {
                        $validatedBy = $userId;
                        $validatedAt = now();
                    }
                } else {
                    $validatedBy = null;
                    $validatedAt = null;
                }

                $violation->update([
                    'is_valid' => $isValid,
                    'validated_by' => $validatedBy,
                    'validated_at' => $validatedAt,
                ]);

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Normalize a date input into a Y-m-d string or null.
     */
    public function normalizeDateString(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $trimmed);
                if ($parsed !== false) {
                    return $parsed->toDateString();
                }
            } catch (Throwable) {
                // Continue trying supported formats
            }
        }

        try {
            return Carbon::parse($trimmed)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
