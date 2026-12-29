<?php

namespace Database\Seeders;

use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivityLog;
use App\Models\Academic\SupportingActivityParticipant;
use App\Models\Academic\SupportingActivitySupervisor;
use App\Models\User;
use App\Services\Academic\SupportingActivityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Kegiatan Pendukung.
 *
 * Seeds strictly synthetic dummy data:
 * 1. "PLP-2" (A02 Kerja Praktek/PKL) with study programs, participants, field + academic supervisors,
 *    and ZERO activity logs so empty state ("Data kosong") is immediately verifiable.
 * 2. "KKN Tematik Desa" (A01 Kuliah Kerja Nyata) with study programs, participants, field + academic
 *    supervisors, and 1 sample SupportingActivityLog so detail/edit views are immediately verifiable.
 */
class SupportingActivitySeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('supporting_activities')) {
            return;
        }

        $service = app(SupportingActivityService::class);
        $periodId = $service->resolveDefaultAcademicPeriodId();

        if ($periodId === null) {
            return;
        }

        $unitKey = $service->resolveDefaultUnitKey();
        $unitLabel = $service->resolveUnitLabel($unitKey);
        $programIds = $service->resolveLeafStudyProgramIds($unitKey);

        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->limit(4)
            ->get()
            ->values();

        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->limit(2)
            ->get()
            ->values();

        $author = User::query()->where('username', 'superadmin')->first()
            ?? User::query()->first();

        // 1. PLP-2 (A02 Kerja Praktek/PKL) — intentionally keeps Rincian Kegiatan empty ("Data kosong")
        $plp = SupportingActivity::query()->updateOrCreate(
            [
                'ref_academic_period_id' => $periodId,
                'activity_type_code' => SupportingActivity::TYPE_INTERNSHIP,
                'name' => 'PLP-2',
            ],
            [
                'unit_key' => $unitKey,
                'unit_label' => $unitLabel,
                'name_en' => 'School Field Practice II',
                'group_name' => 'Kelompok PLP-01',
                'institution_name' => 'SMA Negeri 1 Harapan Bangsa',
                'institution_address' => 'Jl. Pendidikan No. 10, Kota Harapan',
                'start_date' => '2026-09-07',
                'end_date' => '2026-11-28',
                'sk_number' => 'SK/PLP/2026/001',
                'sk_date' => '2026-09-01',
            ],
        );

        if ($programIds !== []) {
            $plp->studyPrograms()->sync(array_slice($programIds, 0, min(3, count($programIds))));
        }

        if ($students->has(0)) {
            SupportingActivityParticipant::query()->updateOrCreate(
                [
                    'supporting_activity_id' => (int) $plp->getKey(),
                    'student_id' => (int) $students->get(0)->getKey(),
                ],
                ['is_leader' => true],
            );
        }

        if ($students->has(1)) {
            SupportingActivityParticipant::query()->updateOrCreate(
                [
                    'supporting_activity_id' => (int) $plp->getKey(),
                    'student_id' => (int) $students->get(1)->getKey(),
                ],
                ['is_leader' => false],
            );
        }

        SupportingActivitySupervisor::query()->updateOrCreate(
            [
                'supporting_activity_id' => (int) $plp->getKey(),
                'supervisor_type' => SupportingActivitySupervisor::TYPE_FIELD,
                'sort_order' => 1,
            ],
            [
                'employee_id' => null,
                'name' => 'Drs. Hendra Wijaya, M.Pd.',
                'phone' => '081234560001',
                'email' => 'hendra.wijaya@example.test',
            ],
        );

        if ($lecturers->has(0)) {
            /** @var Lecturer $lecturerOne */
            $lecturerOne = $lecturers->get(0);
            SupportingActivitySupervisor::query()->updateOrCreate(
                [
                    'supporting_activity_id' => (int) $plp->getKey(),
                    'supervisor_type' => SupportingActivitySupervisor::TYPE_ACADEMIC,
                    'sort_order' => 2,
                ],
                [
                    'employee_id' => (int) $lecturerOne->getKey(),
                    'name' => $lecturerOne->full_name_with_titles,
                    'phone' => $lecturerOne->primary_phone,
                    'email' => $lecturerOne->primary_email,
                ],
            );
        }

        // 2. KKN Tematik Desa (A01 Kuliah Kerja Nyata) — includes 1 sample SupportingActivityLog
        $kkn = SupportingActivity::query()->updateOrCreate(
            [
                'ref_academic_period_id' => $periodId,
                'activity_type_code' => SupportingActivity::TYPE_KKN,
                'name' => 'KKN Tematik Desa',
            ],
            [
                'unit_key' => $unitKey,
                'unit_label' => $unitLabel,
                'name_en' => 'Thematic Village Community Service',
                'group_name' => 'Kelompok Desa Sejahtera 01',
                'institution_name' => 'Pemerintah Desa Sejahtera Mandiri',
                'institution_address' => 'Jl. Balai Desa No. 5, Kecamatan Makmur',
                'start_date' => '2026-10-01',
                'end_date' => '2026-12-15',
                'sk_number' => 'SK/KKN/2026/014',
                'sk_date' => '2026-09-25',
            ],
        );

        if ($programIds !== []) {
            $kkn->studyPrograms()->sync($programIds);
        }

        if ($students->has(2)) {
            SupportingActivityParticipant::query()->updateOrCreate(
                [
                    'supporting_activity_id' => (int) $kkn->getKey(),
                    'student_id' => (int) $students->get(2)->getKey(),
                ],
                ['is_leader' => true],
            );
        } elseif ($students->has(0)) {
            SupportingActivityParticipant::query()->updateOrCreate(
                [
                    'supporting_activity_id' => (int) $kkn->getKey(),
                    'student_id' => (int) $students->get(0)->getKey(),
                ],
                ['is_leader' => true],
            );
        }

        if ($students->has(3)) {
            SupportingActivityParticipant::query()->updateOrCreate(
                [
                    'supporting_activity_id' => (int) $kkn->getKey(),
                    'student_id' => (int) $students->get(3)->getKey(),
                ],
                ['is_leader' => false],
            );
        }

        $kknFieldSupervisor = SupportingActivitySupervisor::query()->updateOrCreate(
            [
                'supporting_activity_id' => (int) $kkn->getKey(),
                'supervisor_type' => SupportingActivitySupervisor::TYPE_FIELD,
                'sort_order' => 1,
            ],
            [
                'employee_id' => null,
                'name' => 'Budi Santoso, S.Sos.',
                'phone' => '081234560002',
                'email' => 'budi.santoso@example.test',
            ],
        );

        $kknLecturer = $lecturers->get(1) ?? $lecturers->get(0);
        $kknAcademicSupervisor = null;

        if ($kknLecturer instanceof Lecturer) {
            $kknAcademicSupervisor = SupportingActivitySupervisor::query()->updateOrCreate(
                [
                    'supporting_activity_id' => (int) $kkn->getKey(),
                    'supervisor_type' => SupportingActivitySupervisor::TYPE_ACADEMIC,
                    'sort_order' => 2,
                ],
                [
                    'employee_id' => (int) $kknLecturer->getKey(),
                    'name' => $kknLecturer->full_name_with_titles,
                    'phone' => $kknLecturer->primary_phone,
                    'email' => $kknLecturer->primary_email,
                ],
            );
        }

        $logSupervisor = $kknAcademicSupervisor ?? $kknFieldSupervisor;

        SupportingActivityLog::query()->updateOrCreate(
            [
                'supporting_activity_id' => (int) $kkn->getKey(),
                'activity_date' => '2026-10-10',
                'topic' => 'Koordinasi Awal Program Literasi Digital Desa',
            ],
            [
                'supporting_activity_supervisor_id' => (int) $logSupervisor->getKey(),
                'author_user_id' => $author?->getKey(),
                'author_name' => (string) ($author?->name ?? 'Super Admin'),
                'description' => 'Pertemuan koordinasi bersama perangkat desa untuk menyepakati jadwal pendampingan UMKM dan literasi digital warga.',
                'supporting_links' => ['https://example.test/kkn/laporan-minggu-1'],
                'supporting_attachments' => [],
            ],
        );
    }
}
