<?php

namespace Database\Seeders;

use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisConsultationMessage;
use App\Models\Academic\FinalThesisSupervision;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\FinalThesisService;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Data Tugas Akhir:
 * - 5 synthetic dummy FinalThesis records across seeded dummy students:
 *   - 2 active theses with 2 supervisors, no examiners yet ("Belum Memiliki Penguji"),
 *     stage "Sidang Skripsi", final_score + grade_letter, and exam_date = today
 *   - 1 active thesis with no advisors/examiners ("Belum Memiliki Pembimbing dan Penguji"),
 *     stage "Pengerjaan Skripsi", and no grade ("Belum Memiliki Nilai")
 *   - 1 active thesis with is_rule_changed = true ("Aturan berubah") and grade_letter = "T"
 *   - 1 completed thesis with 2 supervisors & 2 examiners for completeness/recap verification
 */
class FinalThesisSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim')
            ->take(5)
            ->get()
            ->values();

        if ($students->isEmpty()) {
            return;
        }

        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->take(5)
            ->get()
            ->values();

        $room = RefClassroom::query()->orderBy('id')->first();
        $today = now()->toDateString();
        $service = app(FinalThesisService::class);

        $templates = [
            [
                'topic' => 'Optimasi Arsitektur Layanan Informasi Akademik Kampus',
                'topic_en' => 'Campus Academic Information Service Architecture Optimization',
                'title' => '<p>Implementasi <strong>Arsitektur Modular</strong> untuk Manajemen <em>Tugas Akhir</em> dan Pelaporan Akademik</p>',
                'title_en' => '<p>Implementation of <strong>Modular Architecture</strong> for <em>Final Thesis</em> Management and Academic Reporting</p>',
                'submission_date' => '2026-10-12',
                'start_date' => '2026-10-15',
                'end_date' => null,
                'sk_date' => '2026-10-18',
                'sk_number' => 'SK-TA/2026/001',
                'abstract' => 'Penelitian ini merancang layanan pengelolaan tugas akhir berbasis arsitektur modular untuk meningkatkan ketepatan administrasi akademik.',
                'current_stage_name' => 'Sidang Skripsi',
                'status' => FinalThesis::STATUS_ACTIVE,
                'is_rule_changed' => false,
                'final_score' => 86.50,
                'grade_letter' => 'A',
                'exam_date' => $today,
                'exam_start_time' => '09:00',
                'exam_end_time' => '10:30',
                'supervisor_offsets' => [0, 1],
                'examiner_offsets' => [],
            ],
            [
                'topic' => 'Evaluasi Kinerja Model Prediksi Kehadiran Perkuliahan',
                'topic_en' => 'Performance Evaluation of Lecture Attendance Prediction Models',
                'title' => '<p>Analisis <u>Deteksi Dini</u> Ketidakhadiran Mahasiswa Menggunakan Algoritma Klasifikasi Berbasis Riwayat Semester</p>',
                'title_en' => '<p>Analysis of <u>Early Detection</u> of Student Absenteeism Using Semester-History Classification Algorithms</p>',
                'submission_date' => '2026-10-18',
                'start_date' => '2026-10-20',
                'end_date' => null,
                'sk_date' => '2026-10-22',
                'sk_number' => 'SK-TA/2026/002',
                'abstract' => 'Kajian ini membandingkan metode klasifikasi untuk mendeteksi risiko ketidakhadiran perkuliahan secara terukur.',
                'current_stage_name' => 'Sidang Skripsi',
                'status' => FinalThesis::STATUS_ACTIVE,
                'is_rule_changed' => false,
                'final_score' => 10.00,
                'grade_letter' => 'E',
                'exam_date' => $today,
                'exam_start_time' => '11:00',
                'exam_end_time' => '12:30',
                'supervisor_offsets' => [1, 2],
                'examiner_offsets' => [],
            ],
            [
                'topic' => 'Keamanan Integrasi Data Pendidikan Berbasis API',
                'topic_en' => 'API-Based Educational Data Integration Security',
                'title' => '<p>Perancangan Mekanisme <em>Validasi Pra-Kirim</em> pada Pertukaran Data Akademik Antar Sistem</p>',
                'title_en' => '<p>Design of a <em>Pre-Flight Validation</em> Mechanism for Inter-System Academic Data Exchange</p>',
                'submission_date' => '2026-11-02',
                'start_date' => '2026-11-05',
                'end_date' => null,
                'sk_date' => null,
                'sk_number' => null,
                'abstract' => 'Penelitian ini membangun kerangka validasi pra-kirim guna menekan kegagalan sinkronisasi data akademik.',
                'current_stage_name' => 'Pengerjaan Skripsi',
                'status' => FinalThesis::STATUS_ACTIVE,
                'is_rule_changed' => false,
                'final_score' => null,
                'grade_letter' => null,
                'exam_date' => null,
                'exam_start_time' => null,
                'exam_end_time' => null,
                'supervisor_offsets' => [],
                'examiner_offsets' => [],
            ],
            [
                'topic' => 'Audit Tata Kelola Akses Portal Akademik Multi-Peran',
                'topic_en' => 'Multi-Role Academic Portal Access Governance Audit',
                'title' => '<p>Penerapan <strong>Kontrol Akses Berbasis Unit Kerja</strong> pada Portal Layanan Kemahasiswaan</p>',
                'title_en' => '<p>Implementation of <strong>Work-Unit Scoped Access Control</strong> on Student Service Portals</p>',
                'submission_date' => '2026-11-10',
                'start_date' => '2026-11-12',
                'end_date' => null,
                'sk_date' => '2026-11-15',
                'sk_number' => 'SK-TA/2026/004',
                'abstract' => 'Studi ini mengevaluasi konsistensi isolasi data lintas program studi pada sistem portal akademik.',
                'current_stage_name' => 'Revisi Skripsi',
                'status' => FinalThesis::STATUS_ACTIVE,
                'is_rule_changed' => true,
                'final_score' => null,
                'grade_letter' => 'T',
                'exam_date' => $today,
                'exam_start_time' => '13:30',
                'exam_end_time' => '15:00',
                'supervisor_offsets' => [0, 2],
                'examiner_offsets' => [],
            ],
            [
                'topic' => 'Otomasi Penilaian Capaian Pembelajaran Lulusan',
                'topic_en' => 'Graduate Learning Outcome Assessment Automation',
                'title' => '<p>Pengembangan <strong>Instrumen Pemetaan CPL</strong> Berbasis Evaluasi Kurikulum Perguruan Tinggi</p>',
                'title_en' => '<p>Development of a <strong>CPL Mapping Instrument</strong> Based on Higher Education Curriculum Evaluation</p>',
                'submission_date' => '2026-09-10',
                'start_date' => '2026-09-15',
                'end_date' => '2026-12-15',
                'sk_date' => '2026-09-20',
                'sk_number' => 'SK-TA/2026/005',
                'abstract' => 'Penelitian ini mengotomatisasi pemetaan capaian pembelajaran lulusan berdasarkan komponen nilai kelas kuliah.',
                'current_stage_name' => 'Sidang Skripsi',
                'status' => FinalThesis::STATUS_COMPLETED,
                'is_rule_changed' => false,
                'final_score' => 91.25,
                'grade_letter' => 'A',
                'exam_date' => '2026-12-10',
                'exam_start_time' => '09:00',
                'exam_end_time' => '10:30',
                'supervisor_offsets' => [0, 1],
                'examiner_offsets' => [2, 3],
            ],
        ];

        foreach ($templates as $index => $template) {
            $student = $students->get($index);
            if (! $student instanceof Student) {
                continue;
            }

            $proposal = ThesisProposal::query()
                ->where('student_id', $student->getKey())
                ->first();

            /** @var FinalThesis $thesis */
            $thesis = FinalThesis::query()->updateOrCreate(
                [
                    'student_id' => (int) $student->getKey(),
                    'thesis_type' => FinalThesis::TYPE_SKRIPSI,
                ],
                [
                    'thesis_proposal_id' => $proposal instanceof ThesisProposal ? (int) $proposal->getKey() : null,
                    'title' => $template['title'],
                    'title_en' => $template['title_en'],
                    'topic' => $template['topic'],
                    'topic_en' => $template['topic_en'],
                    'submission_date' => $template['submission_date'],
                    'start_date' => $template['start_date'],
                    'end_date' => $template['end_date'],
                    'sk_date' => $template['sk_date'],
                    'sk_number' => $template['sk_number'],
                    'start_academic_period_id' => (int) $period->getKey(),
                    'end_academic_period_id' => $template['status'] === FinalThesis::STATUS_COMPLETED ? (int) $period->getKey() : null,
                    'abstract' => $template['abstract'],
                    'current_stage_name' => $template['current_stage_name'],
                    'stage_snapshots' => $template['is_rule_changed']
                        ? array_slice(FinalThesisService::defaultStageDefinitions(), 0, 3)
                        : FinalThesisService::defaultStageDefinitions(),
                    'status' => $template['status'],
                    'is_rule_changed' => $template['is_rule_changed'],
                    'final_score' => $template['final_score'],
                    'grade_letter' => $template['grade_letter'],
                    'exam_date' => $template['exam_date'],
                    'exam_start_time' => $template['exam_start_time'],
                    'exam_end_time' => $template['exam_end_time'],
                    'exam_room_id' => $template['exam_date'] !== null && $room instanceof RefClassroom ? (int) $room->getKey() : null,
                ],
            );

            $supervisorIds = [];
            foreach ($template['supervisor_offsets'] as $offset) {
                $lecturer = $lecturers->get($offset);
                if ($lecturer instanceof Lecturer) {
                    $supervisorIds[] = (int) $lecturer->getKey();
                }
            }

            $examinerIds = [];
            foreach ($template['examiner_offsets'] as $offset) {
                $lecturer = $lecturers->get($offset);
                if ($lecturer instanceof Lecturer) {
                    $examinerIds[] = (int) $lecturer->getKey();
                }
            }

            $service->syncMembers($thesis, $supervisorIds, $examinerIds);

            if ($index === 1) {
                $primaryLecturer = $lecturers->get($template['supervisor_offsets'][0] ?? 0);
                $primaryLecturerId = $primaryLecturer instanceof Lecturer ? (int) $primaryLecturer->getKey() : null;

                /** @var FinalThesisSupervision $supervision */
                $supervision = FinalThesisSupervision::query()->updateOrCreate(
                    [
                        'final_thesis_id' => (int) $thesis->getKey(),
                        'supervision_number' => 1,
                    ],
                    [
                        'employee_id' => $primaryLecturerId,
                        'stage_name' => (string) $thesis->current_stage_name,
                        'supervision_date' => '2026-11-05',
                        'topic' => 'Review Metodologi dan Evaluasi Dataset Awal',
                        'description' => 'Pembahasan struktur eksperimen klasifikasi, pembagian data latih dan uji, serta persiapan draft bab metodologi.',
                        'is_approved' => true,
                        'approved_at' => '2026-11-05 15:00:00',
                        'supporting_links' => ['https://docs.example.test/draft-bab-3'],
                        'supporting_attachments' => [],
                    ],
                );

                FinalThesisConsultationMessage::query()->updateOrCreate(
                    [
                        'final_thesis_supervision_id' => (int) $supervision->getKey(),
                        'sender_role' => FinalThesisConsultationMessage::ROLE_STUDENT,
                        'sent_at' => '2026-11-05 10:15:00',
                    ],
                    [
                        'sender_name' => (string) $student->full_name,
                        'user_id' => $student->user_id,
                        'message' => 'Mohon arahan terkait pembagian skenario validasi silang pada Bab III beserta tabel ringkasan atribut.',
                    ],
                );

                FinalThesisConsultationMessage::query()->updateOrCreate(
                    [
                        'final_thesis_supervision_id' => (int) $supervision->getKey(),
                        'sender_role' => FinalThesisConsultationMessage::ROLE_LECTURER,
                        'sent_at' => '2026-11-05 14:40:00',
                    ],
                    [
                        'sender_name' => $primaryLecturer instanceof Lecturer
                            ? $primaryLecturer->full_name_with_titles
                            : 'Dosen Pembimbing',
                        'user_id' => $primaryLecturer?->user_id,
                        'message' => 'Skenario validasi silang sudah tepat. Lengkapi matrik kebingungan dan perbandingan metrik F1 sebelum sidang.',
                    ],
                );
            }
        }
    }
}
