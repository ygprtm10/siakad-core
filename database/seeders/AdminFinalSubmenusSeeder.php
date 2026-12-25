<?php

namespace Database\Seeders;

use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Models\Academic\Student;
use App\Models\Academic\StudentExit;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudentStudyLeave;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for the final 4 SIM Akademik Perkuliahan > Administrasi submenus:
 * - Cekal (ensures student_semester_statuses hold flags default cleanly)
 * - Berhenti Studi (1 pending Cuti request on a semester-2+ dummy student)
 * - Konversi Nilai (verifies seeded StudentGradeConversion rows link to 2026 Ganjil)
 * - Mahasiswa Keluar (1 synthetic StudentExit on a dedicated non-primary dummy student)
 */
class AdminFinalSubmenusSeeder extends Seeder
{
    /**
     * Run the seeder safely and idempotently.
     */
    public function run(): void
    {
        if (! Schema::hasTable('academic_students')) {
            return;
        }

        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $primaryStudent = Student::query()
            ->withoutUnitScope()
            ->where('nim', '202601001')
            ->first();

        $adminUserId = User::query()->where('username', 'superadmin')->value('id');

        $this->seedPendingStudyLeave($period, $primaryStudent);
        $this->seedSampleStudentExit($period, $primaryStudent, $adminUserId !== null ? (int) $adminUserId : null);
        $this->ensureGradeConversionsLinkedToPeriod($period);
    }

    /**
     * Seed 1 pending Cuti StudentStudyLeave on a semester-2+ dummy student (202601018).
     */
    private function seedPendingStudyLeave(AcademicPeriod $period, ?Student $primaryStudent): void
    {
        if (! Schema::hasTable('student_study_leaves')) {
            return;
        }

        $leaveStudent = Student::query()
            ->withoutUnitScope()
            ->where('nim', '202601018')
            ->first()
            ?? Student::query()
                ->withoutUnitScope()
                ->when($primaryStudent instanceof Student, static fn ($q) => $q->whereKeyNot($primaryStudent->getKey()))
                ->whereNull('transfer_type')
                ->where('status', StudentStatus::Active)
                ->orderByDesc('id')
                ->skip(2)
                ->first();

        if (! $leaveStudent instanceof Student) {
            return;
        }

        // Ensure semester >= 2 so student is realistically eligible for Berhenti Studi
        if ((int) $leaveStudent->current_semester < 2) {
            $leaveStudent->forceFill(['current_semester' => 3])->save();
        }

        if (Schema::hasTable('student_semester_statuses')) {
            StudentSemesterStatus::query()->updateOrCreate(
                [
                    'student_id' => $leaveStudent->getKey(),
                    'ref_academic_period_id' => $period->getKey(),
                ],
                [
                    'semester_number' => max(2, (int) $leaveStudent->current_semester),
                    'semester_package' => max(2, (int) $leaveStudent->current_semester),
                    'status' => StudentSemesterStatus::STATUS_ACTIVE,
                    'status_code' => StudentStatusCode::Active,
                ],
            );
        }

        StudentStudyLeave::query()->updateOrCreate(
            [
                'student_id' => $leaveStudent->getKey(),
                'ref_academic_period_id' => $period->getKey(),
            ],
            [
                'requested_status' => StudentStudyLeave::REQUESTED_LEAVE,
                'current_academic_status' => StudentSemesterStatus::STATUS_ACTIVE,
                'requested_at' => '2026-09-05',
                'reason' => 'Pengajuan cuti akademik sementara untuk keperluan keluarga (data simulasi).',
                'approval_status' => StudentStudyLeave::APPROVAL_PENDING,
                'is_cancelled' => false,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ],
        );
    }

    /**
     * Seed 1 synthetic StudentExit on a dedicated non-primary dummy student (202601019)
     * while keeping primary dummy student 202601001 active.
     */
    private function seedSampleStudentExit(AcademicPeriod $period, ?Student $primaryStudent, ?int $adminUserId): void
    {
        if (! Schema::hasTable('student_exits')) {
            return;
        }

        $exitStudent = Student::query()
            ->withoutUnitScope()
            ->where('nim', '202601019')
            ->first()
            ?? Student::query()
                ->withoutUnitScope()
                ->when($primaryStudent instanceof Student, static fn ($q) => $q->whereKeyNot($primaryStudent->getKey()))
                ->whereNull('transfer_type')
                ->where('status', '!=', StudentStatus::Graduated)
                ->orderByDesc('id')
                ->skip(1)
                ->first();

        if (! $exitStudent instanceof Student) {
            return;
        }

        if (Schema::hasTable('student_semester_statuses')) {
            StudentSemesterStatus::query()->updateOrCreate(
                [
                    'student_id' => $exitStudent->getKey(),
                    'ref_academic_period_id' => $period->getKey(),
                ],
                [
                    'semester_number' => max(1, (int) $exitStudent->current_semester),
                    'semester_package' => max(1, (int) $exitStudent->current_semester),
                    'status' => StudentSemesterStatus::STATUS_WITHDRAWN,
                    'status_code' => StudentStatusCode::Withdrawn,
                ],
            );
        }

        $exitStudent->forceFill([
            'status' => StudentStatus::Withdrawn,
            'status_code' => StudentStatusCode::Withdrawn,
        ])->save();

        StudentExit::query()->updateOrCreate(
            ['student_id' => $exitStudent->getKey()],
            [
                'last_academic_period_id' => $period->getKey(),
                'exit_status' => StudentExit::STATUS_WITHDRAWN,
                'sk_number' => '001/SIAKAD/SK/IX/2026',
                'sk_date' => '2026-09-10',
                'exit_date' => '2026-09-15',
                'notes' => 'Mahasiswa mengundurkan diri atas permohonan pribadi (data simulasi).',
                'previous_student_status' => StudentStatus::Active->value,
                'created_by' => $adminUserId,
            ],
        );
    }

    /**
     * Ensure existing seeded StudentGradeConversion rows without a period are linked to 2026 Ganjil.
     */
    private function ensureGradeConversionsLinkedToPeriod(AcademicPeriod $period): void
    {
        if (! Schema::hasTable('student_grade_conversions')) {
            return;
        }

        StudentGradeConversion::query()
            ->whereNull('ref_academic_period_id')
            ->update(['ref_academic_period_id' => $period->getKey()]);
    }
}
