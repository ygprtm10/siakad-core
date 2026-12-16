<?php

namespace App\Services\Academic;

use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Operational service for SIM Akademik Portal > Mahasiswa actions:
 * user account provisioning, study program transfers, bulk updates, and student duplication.
 */
class StudentManagementService
{
    /**
     * Provision a new active student User account with unique username (NIM) and email.
     *
     * @param  array<string, mixed>  $studentData
     */
    public function provisionUserForStudent(array $studentData): User
    {
        $nim = trim((string) ($studentData['nim'] ?? ''));
        $fullName = trim((string) ($studentData['full_name'] ?? 'Student'));
        $username = $this->resolveUniqueUsername($nim !== '' ? $nim : 'mhs');
        $email = $this->resolveUniqueEmail(
            preferred: $studentData['campus_email'] ?? $studentData['personal_email'] ?? $studentData['email'] ?? null,
            nim: $username,
        );

        $birthDate = $studentData['birth_date'] ?? null;
        $initialPassword = is_string($birthDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate) === 1
            ? str_replace('-', '', $birthDate)
            : ($nim !== '' ? $nim : 'password');

        /** @var User $user */
        $user = User::query()->create([
            'name' => $fullName !== '' ? $fullName : $username,
            'username' => $username,
            'email' => $email,
            'phone' => filled($studentData['mobile_phone'] ?? null)
                ? (string) $studentData['mobile_phone']
                : ($studentData['phone'] ?? null),
            'password' => Hash::make($initialPassword),
            'locale' => 'id',
            'is_active' => true,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        if (! $user->hasRole(UserRole::Student->value)) {
            $user->assignRole(UserRole::Student->value);
        }

        return $user;
    }

    /**
     * Transfer one or more students to a new Study Program and record explicit audit entries via activity().
     *
     * @param  Collection<int, Student>  $students
     */
    public function transferStudyProgram(
        Collection $students,
        StudyProgram $targetProgram,
        ?Curriculum $targetCurriculum = null,
        ?string $reason = null,
    ): int {
        return DB::transaction(function () use ($students, $targetProgram, $targetCurriculum, $reason): int {
            $resolvedCurriculum = $targetCurriculum
                ?? Curriculum::query()
                    ->withoutUnitScope()
                    ->where('study_program_id', $targetProgram->getKey())
                    ->orderByDesc('is_active')
                    ->orderByDesc('id')
                    ->first();

            $count = 0;
            $causer = Auth::user();

            foreach ($students as $student) {
                $previousProgramId = (int) $student->study_program_id;
                $previousProgramName = $student->studyProgram?->name;

                $updatePayload = [
                    'study_program_id' => $targetProgram->getKey(),
                    'ref_study_program_id' => $targetProgram->getKey(),
                ];

                if ($resolvedCurriculum !== null) {
                    $updatePayload['curriculum_id'] = $resolvedCurriculum->getKey();
                    if (preg_match('/(20\d{2}|19\d{2})/', (string) ($resolvedCurriculum->code.' '.$resolvedCurriculum->name), $matches) === 1) {
                        $updatePayload['curriculum_year'] = $matches[1];
                    }
                }

                $student->fill($updatePayload)->save();

                $logger = activity('academic')
                    ->performedOn($student)
                    ->withProperties([
                        'action' => 'transfer_study_program',
                        'from_study_program_id' => $previousProgramId,
                        'from_study_program_name' => $previousProgramName,
                        'to_study_program_id' => $targetProgram->getKey(),
                        'to_study_program_name' => $targetProgram->name,
                        'reason' => $reason,
                    ]);

                if ($causer instanceof User) {
                    $logger->causedBy($causer);
                }

                $logger->log(sprintf(
                    'Transferred student %s (%s) to study program %s',
                    $student->nim,
                    $student->full_name,
                    $targetProgram->name,
                ));

                $count++;
            }

            return $count;
        });
    }

    /**
     * Bulk update selected students on allowed operational fields (status, learning system, curriculum year, class group, wave).
     *
     * @param  Collection<int, Student>  $students
     * @param  array{
     *     status_code?: string|null,
     *     learning_system?: string|null,
     *     curriculum_year?: string|null,
     *     class_group?: string|null,
     *     admission_wave_id?: int|string|null
     * }  $data
     */
    public function bulkUpdateStudents(Collection $students, array $data): int
    {
        $changes = [];

        if (filled($data['status_code'] ?? null)) {
            $statusCode = StudentStatusCode::tryFrom((string) $data['status_code']);
            if ($statusCode !== null) {
                $changes['status_code'] = $statusCode->value;
                $changes['status'] = $statusCode->toLegacyStudentStatus()->value;
            }
        }

        if (filled($data['learning_system'] ?? null)) {
            $changes['learning_system'] = trim((string) $data['learning_system']);
        }

        if (filled($data['curriculum_year'] ?? null)) {
            $changes['curriculum_year'] = trim((string) $data['curriculum_year']);
        }

        if (filled($data['class_group'] ?? null)) {
            $changes['class_group'] = trim((string) $data['class_group']);
        }

        if (filled($data['admission_wave_id'] ?? null)) {
            $changes['admission_wave_id'] = (int) $data['admission_wave_id'];
        }

        if ($changes === []) {
            return 0;
        }

        return DB::transaction(function () use ($students, $changes): int {
            $count = 0;
            $causer = Auth::user();

            foreach ($students as $student) {
                $student->fill($changes)->save();

                $logger = activity('academic')
                    ->performedOn($student)
                    ->withProperties([
                        'action' => 'bulk_update_students',
                        'updated_fields' => $changes,
                    ]);

                if ($causer instanceof User) {
                    $logger->causedBy($causer);
                }

                $logger->log(sprintf('Bulk updated student %s (%s)', $student->nim, $student->full_name));
                $count++;
            }

            return $count;
        });
    }

    /**
     * Duplicate an existing student's full 5-tab biodata into a new NIM and target Study Program.
     */
    public function duplicateStudent(
        Student $source,
        string $newNim,
        int $targetStudyProgramId,
        ?string $newFullName = null,
    ): Student {
        return DB::transaction(function () use ($source, $newNim, $targetStudyProgramId, $newFullName): Student {
            $cleanNim = trim($newNim);
            $resolvedName = filled($newFullName) ? trim((string) $newFullName) : $source->full_name;

            $curriculum = Curriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $targetStudyProgramId)
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->first()
                ?? $source->curriculum;

            $newUser = $this->provisionUserForStudent([
                'nim' => $cleanNim,
                'full_name' => $resolvedName,
                'phone' => $source->phone,
                'mobile_phone' => $source->mobile_phone,
                'birth_date' => $source->birth_date?->toDateString(),
            ]);

            $clone = $source->replicate([
                'user_id',
                'nim',
                'full_name',
                'study_program_id',
                'ref_study_program_id',
                'curriculum_id',
                'campus_email',
                'email',
                'feeder_id',
                'feeder_registration_id',
                'feeder_synced_at',
            ]);

            $clone->fill([
                'user_id' => $newUser->getKey(),
                'nim' => $cleanNim,
                'full_name' => $resolvedName,
                'study_program_id' => $targetStudyProgramId,
                'ref_study_program_id' => $targetStudyProgramId,
                'curriculum_id' => $curriculum?->getKey() ?? $source->curriculum_id,
                'campus_email' => $newUser->email,
                'email' => $newUser->email,
                'feeder_id' => null,
                'feeder_registration_id' => null,
                'feeder_synced_at' => null,
            ]);

            $clone->save();

            $causer = Auth::user();
            $logger = activity('academic')
                ->performedOn($clone)
                ->withProperties([
                    'action' => 'copy_student',
                    'source_student_id' => $source->getKey(),
                    'source_nim' => $source->nim,
                    'new_nim' => $clone->nim,
                    'target_study_program_id' => $targetStudyProgramId,
                ]);

            if ($causer instanceof User) {
                $logger->causedBy($causer);
            }

            $logger->log(sprintf('Duplicated student %s into new NIM %s', $source->nim, $clone->nim));

            return $clone->refresh();
        });
    }

    /**
     * Resolve a unique username derived from the student NIM.
     */
    private function resolveUniqueUsername(string $base): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9._-]/', '', $base) ?: 'student';
        $candidate = $sanitized;
        $counter = 1;

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = sprintf('%s_%d', $sanitized, $counter);
            $counter++;
        }

        return $candidate;
    }

    /**
     * Resolve a unique student email address for user account creation.
     */
    private function resolveUniqueEmail(mixed $preferred, string $nim): string
    {
        $trimmed = is_string($preferred) ? trim($preferred) : '';

        if ($trimmed !== '' && filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false && ! User::query()->where('email', $trimmed)->exists()) {
            return $trimmed;
        }

        $local = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $nim) ?: 'student');
        $candidate = sprintf('%s@student.siakad.test', $local);
        $counter = 1;

        while (User::query()->where('email', $candidate)->exists()) {
            $candidate = sprintf('%s.%d@student.siakad.test', $local, $counter);
            $counter++;
        }

        return $candidate;
    }
}
