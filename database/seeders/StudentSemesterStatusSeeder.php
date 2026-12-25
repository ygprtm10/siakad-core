<?php

namespace Database\Seeders;

use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Models\Academic\StudentConsultationNote;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder populating StudentSemesterStatus (AKM) rows across
 * both the chronologically previous period and the active 2026 Ganjil period.
 *
 * Deliberately leaves 3 dummy students without an AKM row in 2026 Ganjil so
 * "Belum Ada" > 0 and "Generate Status Semester" immediately creates real rows.
 */
class StudentSemesterStatusSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('student_semester_statuses') || ! Schema::hasTable('academic_students')) {
            return;
        }

        $activePeriod = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $activePeriod instanceof AcademicPeriod) {
            return;
        }

        $previousPeriod = AcademicPeriod::query()
            ->where('code', '<', (string) $activePeriod->code)
            ->orderByDesc('code')
            ->first();

        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim')
            ->get()
            ->values();

        if ($students->isEmpty()) {
            return;
        }

        $firstWaveId = Schema::hasTable('admission_waves')
            ? AdmissionWave::query()->orderBy('id')->value('id')
            : null;
        $firstTrackId = Schema::hasTable('admission_tracks')
            ? AdmissionTrack::query()->orderBy('id')->value('id')
            : null;
        $advisors = Schema::hasTable('academic_lecturers')
            ? Employee::query()->withoutUnitScope()->where('is_active', true)->orderBy('id')->get()->values()
            : collect();

        $syntheticCities = [
            'Jl. Cendana Selatan No. 12, Kel. Harapan Baru',
            'Jl. Merpati Indah Blok B-04, Kel. Suka Maju',
            'Jl. Anggrek Raya No. 27, Kel. Taman Karya',
            'Jl. Kemuning Timur No. 08, Kel. Mekar Sari',
            'Jl. Flamboyan Barat No. 41, Kel. Karya Mandiri',
        ];

        // Ensure synthetic dummy contact info, address, wave/track, & default advisor links exist
        foreach ($students as $index => $student) {
            $updates = [];
            if (blank($student->phone) && blank($student->mobile_phone)) {
                $updates['phone'] = sprintf('08120000%04d', $index + 1);
            }
            if (blank($student->email) && blank($student->campus_email) && blank($student->personal_email)) {
                $updates['email'] = sprintf('mahasiswa.%03d@demo.siakad.test', $index + 1);
            }
            if (Schema::hasColumn('academic_students', 'address') && blank($student->address)) {
                $updates['address'] = $syntheticCities[$index % count($syntheticCities)];
            }
            if (Schema::hasColumn('academic_students', 'activity_points') && $student->activity_points === null) {
                $updates['activity_points'] = round(15 + (($index % 6) * 5.5), 2);
            }
            if ($student->admission_wave_id === null && $firstWaveId !== null) {
                $updates['admission_wave_id'] = (int) $firstWaveId;
            }
            if ($student->admission_track_id === null && $firstTrackId !== null) {
                $updates['admission_track_id'] = (int) $firstTrackId;
            }

            // Leave 2 students intentionally without PA so "Belum Punya PA" filter has matches
            if ($advisors->isNotEmpty() && ! in_array($index, [9, 11], true)) {
                /** @var Employee $assignedAdvisor */
                $assignedAdvisor = $advisors[$index % $advisors->count()];
                if ($student->advisor_lecturer_id === null) {
                    $updates['advisor_lecturer_id'] = $assignedAdvisor->getKey();
                }
                if (Schema::hasColumn('academic_students', 'academic_advisor_id') && $student->academic_advisor_id === null) {
                    $updates['academic_advisor_id'] = $assignedAdvisor->getKey();
                }
            }

            if ($updates !== []) {
                $student->update($updates);
            }
        }

        // Seed previous-period AKM rows so KPI comparison trends against previous period are realistic
        if ($previousPeriod instanceof AcademicPeriod) {
            foreach ($students->take(14) as $idx => $student) {
                $prevStatus = match ($idx) {
                    10, 11, 12 => StudentSemesterStatus::STATUS_INACTIVE,
                    13 => StudentSemesterStatus::STATUS_LEAVE,
                    default => StudentSemesterStatus::STATUS_ACTIVE,
                };
                $prevIps = $prevStatus === StudentSemesterStatus::STATUS_ACTIVE
                    ? ($idx === 0 ? 3.50 : round(2.90 + (($idx % 5) * 0.22), 2))
                    : 0.00;
                $prevCredits = $prevStatus === StudentSemesterStatus::STATUS_ACTIVE ? 20 : 0;

                $prevPayload = [
                    'semester_number' => 1,
                    'status' => $prevStatus,
                    'status_code' => StudentSemesterStatus::statusSlugToCode($prevStatus),
                    'krs_status' => $prevStatus === StudentSemesterStatus::STATUS_ACTIVE
                        ? StudentSemesterStatus::KRS_APPROVED
                        : StudentSemesterStatus::KRS_NOT_SUBMITTED,
                    'is_taking_thesis' => $idx === 8,
                    'semester_credits' => $prevCredits,
                    'attempted_credits' => $prevCredits,
                    'total_credits' => $prevCredits,
                    'passed_credits' => $prevCredits,
                    'ips' => $prevIps,
                    'ipk' => $prevIps,
                    'total_ipk' => $prevIps,
                    'passed_ipk' => $prevIps,
                    'max_credit_limit' => 24,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ];

                if (Schema::hasColumn('student_semester_statuses', 'semester_package')) {
                    $prevPayload['semester_package'] = 1;
                }

                StudentSemesterStatus::query()->updateOrCreate(
                    [
                        'student_id' => $student->getKey(),
                        'ref_academic_period_id' => $previousPeriod->getKey(),
                    ],
                    $prevPayload,
                );
            }
        }

        // Reserve the last 3 students without AKM in 2026 Ganjil so "Belum Ada" > 0
        // and "Generate Status Semester" immediately creates real rows.
        $leaveUnseededCount = min(3, max(1, $students->count() - 5));
        $seededStudents = $students->slice(0, max(0, $students->count() - $leaveUnseededCount))->values();
        $unseededStudents = $students->slice($seededStudents->count())->values();

        if ($unseededStudents->isNotEmpty()) {
            StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $activePeriod->getKey())
                ->whereIn('student_id', $unseededStudents->pluck('id')->all())
                ->delete();
        }

        // Seed rich varied AKM states for the remaining students in active 2026 Ganjil period
        foreach ($seededStudents as $idx => $student) {
            $profile = match ($idx) {
                0, 1, 2, 3, 4, 5 => [
                    'status' => StudentSemesterStatus::STATUS_ACTIVE,
                    'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                    'is_taking_thesis' => false,
                    'semester_number' => 2,
                    'semester_credits' => 20,
                    'total_credits' => 40,
                    'ips' => round(3.15 + (($idx % 4) * 0.20), 2),
                    'ipk' => round(3.20 + (($idx % 4) * 0.18), 2),
                    'max_credit_limit' => 24,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                6, 7 => [
                    'status' => StudentSemesterStatus::STATUS_ACTIVE,
                    'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                    'is_taking_thesis' => true,
                    'semester_number' => 8,
                    'semester_credits' => 6,
                    'total_credits' => 138,
                    'ips' => 3.65,
                    'ipk' => 3.58,
                    'max_credit_limit' => 24,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                8 => [
                    'status' => StudentSemesterStatus::STATUS_ACTIVE,
                    'krs_status' => StudentSemesterStatus::KRS_PENDING,
                    'is_taking_thesis' => false,
                    'semester_number' => 4,
                    'semester_credits' => 18,
                    'total_credits' => 74,
                    'ips' => 3.10,
                    'ipk' => 3.12,
                    'max_credit_limit' => 22,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                9 => [
                    'status' => StudentSemesterStatus::STATUS_ACTIVE,
                    'krs_status' => StudentSemesterStatus::KRS_NOT_SUBMITTED,
                    'is_taking_thesis' => false,
                    'semester_number' => 15,
                    'semester_credits' => 0,
                    'total_credits' => 132,
                    'ips' => 2.75,
                    'ipk' => 2.84,
                    'max_credit_limit' => 20,
                    'is_akm_mismatched' => true,
                    'is_exceeding_study_limit' => true,
                ],
                10, 11 => [
                    'status' => StudentSemesterStatus::STATUS_INACTIVE,
                    'krs_status' => StudentSemesterStatus::KRS_NOT_SUBMITTED,
                    'is_taking_thesis' => false,
                    'semester_number' => 3,
                    'semester_credits' => 0,
                    'total_credits' => 36,
                    'ips' => 0.00,
                    'ipk' => 2.65,
                    'max_credit_limit' => 20,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                12 => [
                    'status' => StudentSemesterStatus::STATUS_LEAVE,
                    'krs_status' => StudentSemesterStatus::KRS_NOT_SUBMITTED,
                    'is_taking_thesis' => false,
                    'semester_number' => 5,
                    'semester_credits' => 0,
                    'total_credits' => 84,
                    'ips' => 0.00,
                    'ipk' => 3.25,
                    'max_credit_limit' => 22,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                13 => [
                    'status' => StudentSemesterStatus::STATUS_DOUBLE_DEGREE,
                    'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                    'is_taking_thesis' => false,
                    'semester_number' => 6,
                    'semester_credits' => 20,
                    'total_credits' => 116,
                    'ips' => 3.70,
                    'ipk' => 3.68,
                    'max_credit_limit' => 24,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                14 => [
                    'status' => StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS,
                    'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                    'is_taking_thesis' => false,
                    'semester_number' => 6,
                    'semester_credits' => 20,
                    'total_credits' => 110,
                    'ips' => 3.80,
                    'ipk' => 3.62,
                    'max_credit_limit' => 24,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                15 => [
                    'status' => StudentSemesterStatus::STATUS_GRADUATED,
                    'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                    'is_taking_thesis' => false,
                    'semester_number' => 8,
                    'semester_credits' => 6,
                    'total_credits' => 144,
                    'ips' => 3.85,
                    'ipk' => 3.74,
                    'max_credit_limit' => 24,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                16 => [
                    'status' => StudentSemesterStatus::STATUS_WITHDRAWN,
                    'krs_status' => StudentSemesterStatus::KRS_NOT_SUBMITTED,
                    'is_taking_thesis' => false,
                    'semester_number' => 4,
                    'semester_credits' => 0,
                    'total_credits' => 52,
                    'ips' => 0.00,
                    'ipk' => 2.50,
                    'max_credit_limit' => 18,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
                default => [
                    'status' => StudentSemesterStatus::STATUS_ACTIVE,
                    'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                    'is_taking_thesis' => false,
                    'semester_number' => 2,
                    'semester_credits' => 20,
                    'total_credits' => 40,
                    'ips' => 3.30,
                    'ipk' => 3.30,
                    'max_credit_limit' => 24,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => false,
                ],
            };

            $hasAdvisor = $advisors->isNotEmpty() && ! in_array($idx, [9, 11], true);
            /** @var Employee|null $advisor */
            $advisor = $hasAdvisor ? $advisors[$idx % $advisors->count()] : null;
            $isSubmitted = in_array($profile['krs_status'], [
                StudentSemesterStatus::KRS_PENDING,
                StudentSemesterStatus::KRS_APPROVED,
            ], true);
            $isApproved = $profile['krs_status'] === StudentSemesterStatus::KRS_APPROVED;

            $payload = [
                'semester_number' => $profile['semester_number'],
                'status' => $profile['status'],
                'status_code' => StudentSemesterStatus::statusSlugToCode($profile['status']),
                'krs_status' => $profile['krs_status'],
                'is_taking_thesis' => $profile['is_taking_thesis'],
                'semester_credits' => $profile['semester_credits'],
                'attempted_credits' => $profile['semester_credits'],
                'total_credits' => $profile['total_credits'],
                'passed_credits' => $profile['total_credits'],
                'ips' => $profile['ips'],
                'ipk' => $profile['ipk'],
                'total_ipk' => $profile['ipk'],
                'passed_ipk' => $profile['ipk'],
                'max_credit_limit' => $profile['max_credit_limit'],
                'is_akm_mismatched' => $profile['is_akm_mismatched'],
                'is_exceeding_study_limit' => $profile['is_exceeding_study_limit'],
            ];

            if (Schema::hasColumn('student_semester_statuses', 'semester_package')) {
                $payload['semester_package'] = $profile['semester_number'];
            }

            if (Schema::hasColumn('student_semester_statuses', 'advisor_employee_id')) {
                $payload['advisor_employee_id'] = $advisor?->getKey();
                $payload['academic_advisor_id'] = $advisor?->user_id;
                $payload['advisor_sk_number'] = $advisor !== null
                    ? sprintf('SK-PA/20261/%03d', $idx + 1)
                    : null;
                $payload['advisor_sk_date'] = $advisor !== null ? '2026-08-24' : null;
                $payload['student_activity_points'] = round(10 + (($idx % 5) * 4.5), 2);
                $payload['is_krs_submitted'] = $isSubmitted;
                $payload['is_krs_approved'] = $isApproved;
            }

            $statusRecord = StudentSemesterStatus::query()->updateOrCreate(
                [
                    'student_id' => $student->getKey(),
                    'ref_academic_period_id' => $activePeriod->getKey(),
                ],
                $payload,
            );

            // Seed 2 synthetic consultation notes on the first student's active-period AKM row
            if ($idx === 0 && Schema::hasTable('student_consultation_notes')) {
                $sampleNotes = [
                    [
                        'consultation_date' => '2026-09-04',
                        'notes' => 'Konsultasi awal semester mengenai rencana pengambilan 20 SKS mata kuliah wajib dan pilihan prodi.',
                    ],
                    [
                        'consultation_date' => '2026-10-16',
                        'notes' => 'Evaluasi progres kehadiran dan kesiapan ujian tengah semester; mahasiswa direkomendasikan aktif pada kegiatan penalaran.',
                    ],
                ];

                foreach ($sampleNotes as $note) {
                    StudentConsultationNote::query()->firstOrCreate(
                        [
                            'student_semester_status_id' => $statusRecord->getKey(),
                            'consultation_date' => $note['consultation_date'],
                        ],
                        [
                            'student_id' => $student->getKey(),
                            'advisor_employee_id' => $advisor?->getKey(),
                            'notes' => $note['notes'],
                        ],
                    );
                }
            }
        }
    }
}
