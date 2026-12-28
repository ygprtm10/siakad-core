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
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Reusable business and cascading lookup service for SIM Akademik Kemahasiswaan > Pelanggaran:
 * - Jenis Pelanggaran (ms-jenispelanggaran)
 * - Kelompok Pelanggaran (ms-kelompokpelanggaran)
 * - Sanksi Pelanggaran (ms-sanksipelanggaran)
 * - Daftar Pelanggaran (list-pelanggaranmhs)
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
