<?php

namespace Database\Seeders;

use App\Models\Academic\FinalThesis;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationDocument;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Academic\YudisiumRequirement;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\YudisiumService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Data Yudisium:
 * - 3 YudisiumPeriod records (1 ongoing active + 2 elapsed)
 * - 9 standard YudisiumRequirement document definitions
 * - Synthetic eligibility readiness & 3 sample YudisiumApplication records
 *   (approved participant, pending_verification, draft) across existing dummy students.
 */
class YudisiumEligibilityAndValidationSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! Schema::hasTable('yudisium_periods')
            || ! Schema::hasTable('yudisium_requirements')
            || ! Schema::hasTable('yudisium_applications')
            || ! Schema::hasTable('yudisium_application_documents')
        ) {
            return;
        }

        $activePeriod = AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->where('code', '20261')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $activePeriod instanceof AcademicPeriod) {
            return;
        }

        $period20252 = AcademicPeriod::query()->where('code', '20252')->first() ?? $activePeriod;
        $period20251 = AcademicPeriod::query()->where('code', '20251')->first() ?? $period20252;

        // 1. Seed 3 YudisiumPeriod rows (1 ongoing active + 2 elapsed)
        $currentYudisium = YudisiumPeriod::query()->updateOrCreate(
            ['code' => 'YUDISIUM 20261'],
            [
                'name' => 'YUDISIUM 20261',
                'ref_academic_period_id' => (int) $activePeriod->getKey(),
                'registration_start_date' => now()->subDays(14)->toDateString(),
                'registration_end_date' => now()->addDays(45)->toDateString(),
                'yudisium_date' => now()->addDays(60)->toDateString(),
                'min_passed_credits' => 144,
                'min_ipk' => 3.00,
                'is_active' => true,
            ],
        );

        YudisiumPeriod::query()->updateOrCreate(
            ['code' => 'YUDISIUM 20252'],
            [
                'name' => 'YUDISIUM 20252',
                'ref_academic_period_id' => (int) $period20252->getKey(),
                'registration_start_date' => now()->subMonths(6)->toDateString(),
                'registration_end_date' => now()->subMonths(5)->toDateString(),
                'yudisium_date' => now()->subMonths(4)->toDateString(),
                'min_passed_credits' => 144,
                'min_ipk' => 3.00,
                'is_active' => false,
            ],
        );

        YudisiumPeriod::query()->updateOrCreate(
            ['code' => 'YUDISIUM 20251'],
            [
                'name' => 'YUDISIUM 20251',
                'ref_academic_period_id' => (int) $period20251->getKey(),
                'registration_start_date' => now()->subMonths(12)->toDateString(),
                'registration_end_date' => now()->subMonths(11)->toDateString(),
                'yudisium_date' => now()->subMonths(10)->toDateString(),
                'min_passed_credits' => 144,
                'min_ipk' => 3.00,
                'is_active' => false,
            ],
        );

        // 2. Seed 9 standard YudisiumRequirement rows
        $standardRequirements = [
            'Bukti Unggah / Submit Jurnal',
            'File Skripsi Final',
            'Hasil Cek Plagiasi Skripsi (Maksimal 20%)',
            'Ijazah SMA/MA/SLTA/ Sederajat (Legalisir)',
            'Kartu Hasil Studi (KHS Semester 1 - Akhir)',
            'Kartu Tanda Mahasiswa (KTM)',
            'Scan Kwitansi Pembayaran Wisuda dan Yudisium',
            'Surat Keterangan Bebas Tanggungan',
            'Surat Pernyataan atas Kebenaran Identitas Diri Calon Wisudawan',
        ];

        $requirements = [];
        foreach ($standardRequirements as $index => $reqName) {
            $requirements[] = YudisiumRequirement::query()->updateOrCreate(
                ['name' => $reqName],
                [
                    'description' => null,
                    'is_required' => true,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }

        // 3. Prepare eligible & ineligible synthetic states on existing dummy students
        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->limit(6)
            ->get()
            ->values();

        if ($students->isEmpty()) {
            return;
        }

        $adminId = User::query()->where('username', 'superadmin')->value('id');
        $yudisiumService = app(YudisiumService::class);

        // Make the first 3 dummy students clearly ELIGIBLE (148/146/145 SKS, IPK >= 3.45, completed thesis, zero unpaid bills)
        foreach ($students->take(3) as $eligibleIdx => $student) {
            $credits = match ($eligibleIdx) {
                0 => 148,
                1 => 146,
                default => 145,
            };
            $ipk = match ($eligibleIdx) {
                0 => 3.72,
                1 => 3.58,
                default => 3.45,
            };

            $student->update([
                'current_semester' => 8,
                'total_credits' => $credits,
                'gpa' => $ipk,
            ]);

            if (Schema::hasTable('student_semester_statuses')) {
                StudentSemesterStatus::query()->updateOrCreate(
                    [
                        'student_id' => (int) $student->getKey(),
                        'ref_academic_period_id' => (int) $activePeriod->getKey(),
                    ],
                    [
                        'semester_number' => 8,
                        'semester_package' => 8,
                        'status' => StudentSemesterStatus::STATUS_ACTIVE,
                        'semester_credits' => 6,
                        'ips' => $ipk,
                        'ipk' => $ipk,
                        'total_ipk' => $ipk,
                        'passed_ipk' => $ipk,
                        'attempted_credits' => $credits,
                        'total_credits' => $credits,
                        'passed_credits' => $credits,
                        'is_krs_submitted' => true,
                        'is_krs_approved' => true,
                        'is_taking_thesis' => true,
                    ],
                );
            }

            if (Schema::hasTable('final_theses')) {
                $existingThesis = FinalThesis::query()
                    ->where('student_id', (int) $student->getKey())
                    ->orderByDesc('id')
                    ->first();

                if ($existingThesis instanceof FinalThesis) {
                    $existingThesis->update([
                        'status' => FinalThesis::STATUS_COMPLETED,
                        'current_stage_name' => 'Lulus Skripsi',
                        'final_score' => 88.50,
                        'grade_letter' => 'A',
                    ]);
                } else {
                    FinalThesis::query()->create([
                        'student_id' => (int) $student->getKey(),
                        'thesis_type' => FinalThesis::TYPE_SKRIPSI,
                        'title' => sprintf('Analisis Sistem Informasi Akademik Terintegrasi Berbasis Layanan Modular (%d)', $eligibleIdx + 1),
                        'topic' => 'Rekayasa Perangkat Lunak Akademik',
                        'submission_date' => now()->subMonths(5)->toDateString(),
                        'start_date' => now()->subMonths(4)->toDateString(),
                        'end_date' => now()->subWeeks(2)->toDateString(),
                        'start_academic_period_id' => (int) $activePeriod->getKey(),
                        'end_academic_period_id' => (int) $activePeriod->getKey(),
                        'current_stage_name' => 'Lulus Skripsi',
                        'status' => FinalThesis::STATUS_COMPLETED,
                        'final_score' => 88.50,
                        'grade_letter' => 'A',
                    ]);
                }
            }

            if (Schema::hasTable('student_bills')) {
                StudentBill::query()
                    ->where('student_id', (int) $student->getKey())
                    ->where('is_paid', false)
                    ->update(['is_paid' => true]);
            }
        }

        // 4. Seed 5 sample YudisiumApplication records:
        //    - 3 approved participants (is_participant = true, yudisium_decree_id = null) so Penetapan SK Yudisium
        //      starts with "Data kosong" while Tambah SK Yudisium & Penomoran Dokumen are immediately populated
        //    - 1 pending_verification & 1 draft for Validasi Pengajuan Yudisium
        $sampleConfigs = [
            0 => [
                'verification_status' => YudisiumApplication::STATUS_APPROVED,
                'is_participant' => true,
                'is_eligible_snapshot' => true,
                'approved_at' => now()->subDays(3),
                'approved_by' => $adminId !== null ? (int) $adminId : null,
                'ktp_verification_status' => YudisiumApplication::STATUS_APPROVED,
                'photo_verification_status' => YudisiumApplication::STATUS_APPROVED,
                'doc_status' => YudisiumApplication::STATUS_APPROVED,
            ],
            1 => [
                'verification_status' => YudisiumApplication::STATUS_APPROVED,
                'is_participant' => true,
                'is_eligible_snapshot' => true,
                'approved_at' => now()->subDays(2),
                'approved_by' => $adminId !== null ? (int) $adminId : null,
                'ktp_verification_status' => YudisiumApplication::STATUS_APPROVED,
                'photo_verification_status' => YudisiumApplication::STATUS_APPROVED,
                'doc_status' => YudisiumApplication::STATUS_APPROVED,
            ],
            2 => [
                'verification_status' => YudisiumApplication::STATUS_APPROVED,
                'is_participant' => true,
                'is_eligible_snapshot' => true,
                'approved_at' => now()->subDay(),
                'approved_by' => $adminId !== null ? (int) $adminId : null,
                'ktp_verification_status' => YudisiumApplication::STATUS_APPROVED,
                'photo_verification_status' => YudisiumApplication::STATUS_APPROVED,
                'doc_status' => YudisiumApplication::STATUS_APPROVED,
            ],
            3 => [
                'verification_status' => YudisiumApplication::STATUS_PENDING_VERIFICATION,
                'is_participant' => false,
                'is_eligible_snapshot' => true,
                'approved_at' => null,
                'approved_by' => null,
                'ktp_verification_status' => YudisiumApplication::STATUS_PENDING_VERIFICATION,
                'photo_verification_status' => YudisiumApplication::STATUS_PENDING_VERIFICATION,
                'doc_status' => YudisiumApplication::STATUS_PENDING_VERIFICATION,
            ],
            4 => [
                'verification_status' => YudisiumApplication::STATUS_DRAFT,
                'is_participant' => false,
                'is_eligible_snapshot' => false,
                'approved_at' => null,
                'approved_by' => null,
                'ktp_verification_status' => YudisiumApplication::STATUS_DRAFT,
                'photo_verification_status' => YudisiumApplication::STATUS_DRAFT,
                'doc_status' => YudisiumApplication::STATUS_DRAFT,
            ],
        ];

        foreach ($sampleConfigs as $studentIndex => $config) {
            $student = $students->get($studentIndex);
            if (! $student instanceof Student) {
                continue;
            }

            $application = YudisiumApplication::query()->updateOrCreate(
                [
                    'student_id' => (int) $student->getKey(),
                    'yudisium_period_id' => (int) $currentYudisium->getKey(),
                ],
                [
                    'verification_status' => $config['verification_status'],
                    'is_participant' => $config['is_participant'],
                    'is_eligible_snapshot' => $config['is_eligible_snapshot'],
                    'registered_at' => now()->subDays(5 - $studentIndex),
                    'approved_at' => $config['approved_at'],
                    'approved_by' => $config['approved_by'],
                    'ktp_verification_status' => $config['ktp_verification_status'],
                    'photo_verification_status' => $config['photo_verification_status'],
                ],
            );

            $yudisiumService->ensureApplicationDocumentsSeeded($application);

            YudisiumApplicationDocument::query()
                ->where('yudisium_application_id', (int) $application->getKey())
                ->update([
                    'verification_status' => $config['doc_status'],
                ]);
        }
    }
}
