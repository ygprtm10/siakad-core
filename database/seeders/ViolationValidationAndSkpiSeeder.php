<?php

namespace Database\Seeders;

use App\Models\Academic\Student;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\StudentAffairs\SkpiProgramSetting;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivityDocumentType;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Models\StudentAffairs\StudentActivityLevel;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\StudentAffairs\StudentViolationGroup;
use App\Models\StudentAffairs\StudentViolationSanction;
use App\Models\StudentAffairs\StudentViolationType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Kemahasiswaan:
 * - Pelanggaran > Validasi Pelanggaran (ensures 1st student has violations & a later student has 0 violations)
 * - SKPI > Setting Informasi Prodi (seeds 1 complete synthetic S1 SkpiProgramSetting)
 * - SKPI > SKPI Mahasiswa (ensures 1st student has valid show_in_skpi activity & Kampus Berdampak activity)
 */
class ViolationValidationAndSkpiSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SkpiProgramSettingSeeder::class);
        $this->ensureStudentViolationAndSkpiReadinessData();
    }

    private function ensureStudentViolationAndSkpiReadinessData(): void
    {
        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->limit(4)
            ->get()
            ->values();

        if ($students->isEmpty()) {
            return;
        }

        $primaryStudent = $students[0];
        $period = AcademicPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();
        $validator = User::query()->where('username', 'superadmin')->first() ?? User::query()->orderBy('id')->first();

        // Ensure primary student has both a valid and a pending violation for Validasi Pelanggaran testing
        if (
            Schema::hasTable('student_violations')
            && $period instanceof AcademicPeriod
        ) {
            $lightType = StudentViolationType::query()->orderBy('min_point')->first();
            $group = $lightType !== null
                ? StudentViolationGroup::query()->where('student_violation_type_id', $lightType->getKey())->orderBy('id')->first()
                : StudentViolationGroup::query()->orderBy('id')->first();
            $sanction = $lightType !== null
                ? StudentViolationSanction::query()->where('student_violation_type_id', $lightType->getKey())->orderBy('id')->first()
                : StudentViolationSanction::query()->orderBy('id')->first();

            if ($lightType !== null && $group !== null && $sanction !== null) {
                StudentViolation::query()->updateOrCreate(
                    [
                        'student_id' => $primaryStudent->getKey(),
                        'ref_academic_period_id' => $period->getKey(),
                        'name' => 'Ketidaksesuaian Atribut Kegiatan Praktikum Laboratorium',
                    ],
                    [
                        'student_violation_type_id' => $lightType->getKey(),
                        'student_violation_group_id' => $group->getKey(),
                        'student_violation_sanction_id' => $sanction->getKey(),
                        'location' => 'Gedung Laboratorium Terpadu Ruang 102',
                        'violation_date' => '2026-11-12',
                        'points' => max(5, (int) $group->points),
                        'supporting_file_path' => null,
                        'is_valid' => false,
                        'validated_by' => null,
                        'validated_at' => null,
                    ],
                );
            }

            // Guarantee at least 1 later dummy student has 0 violations for testing empty '-' state
            if ($students->count() >= 3) {
                $cleanStudent = $students->last();
                if ($cleanStudent instanceof Student && $cleanStudent->getKey() !== $primaryStudent->getKey()) {
                    StudentViolation::query()->where('student_id', $cleanStudent->getKey())->delete();
                }
            }
        }

        // Ensure primary student has at least 1 valid show_in_skpi StudentActivity for SKPI Section 04
        if (
            Schema::hasTable('student_activities')
            && $period instanceof AcademicPeriod
        ) {
            $hasValidSkpiActivity = StudentActivity::query()
                ->where('student_id', $primaryStudent->getKey())
                ->where('validation_status', StudentActivity::VALIDATION_VALID)
                ->where('show_in_skpi', true)
                ->exists();

            if (! $hasValidSkpiActivity) {
                $activityGroup = StudentActivityGroup::query()->orderBy('id')->first();
                $level = StudentActivityLevel::query()->orderBy('id')->first();
                $docType = StudentActivityDocumentType::query()->orderBy('id')->first();

                if ($activityGroup !== null && $level !== null && $docType !== null) {
                    StudentActivity::query()->updateOrCreate(
                        [
                            'student_id' => $primaryStudent->getKey(),
                            'ref_academic_period_id' => $period->getKey(),
                            'name' => 'Sertifikasi Kompetensi Rekayasa Perangkat Lunak',
                        ],
                        [
                            'student_activity_group_id' => $activityGroup->getKey(),
                            'activity_type_code' => $activityGroup->activity_type_code,
                            'name_en' => 'Software Engineering Competency Certification',
                            'student_activity_level_id' => $level->getKey(),
                            'is_academic' => true,
                            'role_title' => 'Peserta Tersertifikasi',
                            'location' => 'Pusat Sertifikasi Kampus',
                            'organizer' => 'Lembaga Sertifikasi Profesi Teknologi',
                            'start_date' => '2026-09-15',
                            'end_date' => '2026-09-16',
                            'student_activity_document_type_id' => $docType->getKey(),
                            'sk_number' => 'SERT/101/LSP/2026',
                            'sk_date' => '2026-09-20',
                            'submitted_at' => '2026-09-22',
                            'points' => 25,
                            'validation_status' => StudentActivity::VALIDATION_VALID,
                            'show_in_skpi' => true,
                            'validator_user_id' => $validator?->getKey(),
                            'validator_name' => $validator?->name ?? 'Super Admin',
                            'validated_at' => now()->subDays(2),
                        ],
                    );
                }
            }
        }

        // Ensure primary student has at least 1 SupportingActivityParticipant for SKPI Section 06
        if (
            Schema::hasTable('supporting_activities')
            && Schema::hasTable('supporting_activity_participants')
        ) {
            $supportingActivity = SupportingActivity::query()->orderBy('id')->first();
            if ($supportingActivity instanceof SupportingActivity) {
                SupportingActivityParticipant::query()->updateOrCreate(
                    [
                        'supporting_activity_id' => $supportingActivity->getKey(),
                        'student_id' => $primaryStudent->getKey(),
                    ],
                    [
                        'is_leader' => true,
                    ],
                );
            }
        }
    }
}
