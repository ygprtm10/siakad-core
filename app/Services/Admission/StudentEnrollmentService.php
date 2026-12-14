<?php

namespace App\Services\Admission;

use App\Enums\ApplicantStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exceptions\AdmissionException;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Academic\StudyProgramSetting;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\User;
use App\Settings\CampusSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * SEVIMA Stage B service: enrolls an applicant with a generated NIM into Academic and supports safe rollback.
 */
class StudentEnrollmentService
{
    public function __construct(
        private readonly CampusSettings $campusSettings,
    ) {}

    /**
     * Enroll an applicant into academic_students, create their student user account, and link invoices.
     */
    public function enroll(Applicant $applicant): Student
    {
        return DB::transaction(function () use ($applicant): Student {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->with(['wave', 'track.defaultScholarship', 'user'])
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplicant->status !== ApplicantStatus::Passed || $lockedApplicant->accepted_program_id === null) {
                throw new AdmissionException(__('admission.errors.enrollment_requires_passed_applicant'));
            }

            if (blank($lockedApplicant->nim)) {
                throw new AdmissionException(__('admission.errors.enrollment_requires_nim'));
            }

            if ($lockedApplicant->student_id !== null) {
                throw new AdmissionException(__('admission.errors.applicant_already_enrolled'));
            }

            $entryPeriodId = $lockedApplicant->wave->academic_period_id;

            /** @var StudyProgramSetting|null $programSetting */
            $programSetting = StudyProgramSetting::query()
                ->withoutUnitScope()
                ->where('study_program_id', $lockedApplicant->accepted_program_id)
                ->where('academic_period_id', $entryPeriodId)
                ->first();

            $defaultCurriculumId = $programSetting?->default_new_student_curriculum_id;

            /** @var Curriculum|null $curriculum */
            $curriculum = $defaultCurriculumId !== null
                ? Curriculum::query()
                    ->withoutUnitScope()
                    ->whereKey($defaultCurriculumId)
                    ->where('study_program_id', $lockedApplicant->accepted_program_id)
                    ->first()
                : null;

            if ($curriculum === null) {
                throw new AdmissionException(__('admission.errors.default_curriculum_missing'));
            }

            $nim = (string) $lockedApplicant->nim;

            if (User::query()->where('username', $nim)->exists()) {
                throw new AdmissionException(__('admission.errors.duplicate_username', ['nim' => $nim]));
            }

            if (Student::query()->withoutUnitScope()->where('nim', $nim)->exists()) {
                throw new AdmissionException(__('admission.errors.duplicate_student_nim', ['nim' => $nim]));
            }

            $studentEmail = $this->resolveUniqueStudentEmail($lockedApplicant, $nim);
            $initialPassword = $lockedApplicant->birth_date !== null
                ? $lockedApplicant->birth_date->format('Ymd')
                : $nim;

            $studentUser = User::query()->create([
                'name' => $lockedApplicant->full_name,
                'username' => $nim,
                'email' => $studentEmail,
                'password' => $initialPassword,
                'locale' => $lockedApplicant->user?->locale ?? $this->campusSettings->default_locale ?? 'id',
                'is_active' => true,
            ]);

            $studentUser->forceFill(['email_verified_at' => now()])->save();
            $studentUser->assignRole(UserRole::Student->value);

            $financingCode = $lockedApplicant->track?->defaultScholarship?->feeder_financing_code
                ?? ($lockedApplicant->track?->is_fee_waived ? '3' : '1');

            $student = Student::query()->create([
                'user_id' => $studentUser->getKey(),
                'study_program_id' => $lockedApplicant->accepted_program_id,
                'curriculum_id' => $curriculum->getKey(),
                'entry_period_id' => $entryPeriodId,
                'nim' => $nim,
                'full_name' => $lockedApplicant->full_name,
                'national_id_number' => $lockedApplicant->national_id_number,
                'national_student_id' => $lockedApplicant->national_student_id,
                'gender' => $lockedApplicant->gender,
                'birth_place' => $lockedApplicant->birth_place,
                'birth_date' => $lockedApplicant->birth_date,
                'religion_id' => $lockedApplicant->religion_id,
                'mother_name' => $lockedApplicant->mother_name,
                'phone' => $lockedApplicant->phone,
                'email' => $lockedApplicant->email ?? $studentEmail,
                'province_region_id' => $lockedApplicant->province_region_id,
                'regency_region_id' => $lockedApplicant->regency_region_id,
                'district_region_id' => $lockedApplicant->district_region_id,
                'feeder_region_id' => $lockedApplicant->feeder_region_id,
                'village' => $lockedApplicant->village,
                'rt' => $lockedApplicant->rt,
                'rw' => $lockedApplicant->rw,
                'street_address' => $lockedApplicant->street_address,
                'postal_code' => $lockedApplicant->postal_code,
                'registration_type_id' => $lockedApplicant->track?->registration_type_id,
                'feeder_financing_code' => $financingCode,
                'status' => StudentStatus::Active,
            ]);

            Invoice::query()
                ->where('applicant_id', $lockedApplicant->getKey())
                ->update(['student_id' => $student->getKey()]);

            $lockedApplicant->forceFill([
                'student_id' => $student->getKey(),
                'status' => ApplicantStatus::Enrolled,
                'enrolled_at' => now(),
                'is_student_generated' => true,
                'student_generated_at' => now(),
            ])->save();

            return $student->refresh();
        });
    }

    /**
     * Enroll applicants in bulk, returning created students and per-applicant failure messages.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{succeeded: array<int, Student>, failed: array<int, string>}
     */
    public function enrollBulk(Collection $applicants): array
    {
        $succeeded = [];
        $failed = [];

        foreach ($applicants as $applicant) {
            try {
                $succeeded[$applicant->getKey()] = $this->enroll($applicant);
            } catch (AdmissionException $exception) {
                $failed[$applicant->getKey()] = $exception->getMessage();
            }
        }

        return [
            'succeeded' => $succeeded,
            'failed' => $failed,
        ];
    }

    /**
     * Revert Stage B student enrollment only when zero academic transactions exist and feeder_id is null.
     */
    public function cancelEnrollment(Applicant $applicant): Applicant
    {
        return DB::transaction(function () use ($applicant): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplicant->status !== ApplicantStatus::Enrolled || $lockedApplicant->student_id === null) {
                throw new AdmissionException(__('admission.errors.applicant_not_enrolled'));
            }

            /** @var Student $student */
            $student = Student::query()
                ->withoutUnitScope()
                ->whereKey($lockedApplicant->student_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($student->feeder_id !== null || $student->feeder_registration_id !== null) {
                throw new AdmissionException(__('admission.errors.cancel_enrollment_feeder_synced'));
            }

            if ($this->hasAcademicTransactions($student)) {
                throw new AdmissionException(__('admission.errors.cancel_enrollment_has_academic_records'));
            }

            $studentUserId = $student->user_id;

            Invoice::query()
                ->where('student_id', $student->getKey())
                ->update(['student_id' => null]);

            $lockedApplicant->forceFill([
                'student_id' => null,
                'enrolled_at' => null,
                'status' => ApplicantStatus::Passed,
                'is_student_generated' => false,
                'student_generated_at' => null,
            ])->save();

            $student->delete();

            if ($studentUserId !== $lockedApplicant->user_id) {
                $studentUser = User::query()->find($studentUserId);

                if ($studentUser !== null) {
                    $studentUser->syncRoles([]);
                    $studentUser->delete();
                }
            }

            return $lockedApplicant->refresh();
        });
    }

    /**
     * Check whether the enrolled student already has KRS, attendance, grade, or graduation records.
     */
    public function hasAcademicTransactions(Student $student): bool
    {
        $studentTables = [
            'academic_study_plans',
            'academic_attendances',
            'academic_student_activities',
            'academic_evaluation_responses',
            'academic_final_projects',
            'academic_graduations',
        ];

        foreach ($studentTables as $table) {
            if (
                Schema::hasTable($table)
                && Schema::hasColumn($table, 'student_id')
                && DB::table($table)->where('student_id', $student->getKey())->exists()
            ) {
                return true;
            }
        }

        if (
            Schema::hasTable('academic_study_plan_items')
            && Schema::hasTable('academic_study_plans')
            && DB::table('academic_study_plan_items')
                ->join('academic_study_plans', 'academic_study_plans.id', '=', 'academic_study_plan_items.study_plan_id')
                ->where('academic_study_plans.student_id', $student->getKey())
                ->exists()
        ) {
            return true;
        }

        return false;
    }

    /**
     * Resolve a unique email address for the newly created student user account.
     */
    private function resolveUniqueStudentEmail(Applicant $applicant, string $nim): string
    {
        $applicantEmail = trim((string) ($applicant->email ?? ''));

        if ($applicantEmail !== '' && ! User::query()->where('email', $applicantEmail)->exists()) {
            return $applicantEmail;
        }

        $campusEmail = (string) ($this->campusSettings->email ?? '');
        $domain = str_contains($campusEmail, '@')
            ? Str::after($campusEmail, '@')
            : 'siakad.test';

        $baseLocal = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $nim) ?: 'student');
        $candidate = sprintf('%s@student.%s', $baseLocal, $domain);
        $counter = 1;

        while (User::query()->where('email', $candidate)->exists()) {
            $candidate = sprintf('%s.%d@student.%s', $baseLocal, $counter, $domain);
            $counter++;
        }

        return $candidate;
    }
}
