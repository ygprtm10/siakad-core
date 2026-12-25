<?php

namespace Database\Seeders;

use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalConsultationMessage;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalExamExaminer;
use App\Models\Academic\ThesisProposalExamRequirement;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalSupervision;
use App\Models\Reference\RefClassroom;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder for the 4 ThesisProposalResource sub-navigation pages:
 * - 8 standard Sidang Proposal exam requirements (thesis_proposal_exam_requirements)
 * - Keeps the 1st seeded ThesisProposal empty on supervisions & exams (verifies empty states)
 * - Seeds 2 supervisions, 2 consultation messages, and 1 offline exam (with notes & examiners)
 *   on the 2nd seeded ThesisProposal (verifies populated flows, printouts & Monitoring Ruang)
 */
class ThesisProposalSubnavSeeder extends Seeder
{
    public function run(): void
    {
        $sidangProposalStage = $this->seedExamRequirements();
        $this->seedSampleSubnavData($sidangProposalStage);
    }

    private function seedExamRequirements(): ThesisProposalStage
    {
        /** @var ThesisProposalStage $stage */
        $stage = ThesisProposalStage::query()->firstOrCreate(
            ['name' => 'Sidang Proposal'],
            ['sort_order' => 4],
        );

        $requirements = [
            1 => [
                'name' => 'Draf Proposal (yang sudah di setujui dosen Pembimbing)',
                'description' => null,
            ],
            2 => [
                'name' => 'Formulir Pendaftaran Seminar Proposal Skripsi',
                'description' => null,
            ],
            3 => [
                'name' => 'Kartu Bimbingan Proposal Skripsi',
                'description' => 'minimal 5 kali bimbingan',
            ],
            4 => [
                'name' => 'KHS Semester 1- Akhir',
                'description' => null,
            ],
            5 => [
                'name' => 'KRS Semester 1- Akhir',
                'description' => null,
            ],
            6 => [
                'name' => 'KTM - Kartu Tanda Mahasiswa Aktif',
                'description' => null,
            ],
            7 => [
                'name' => 'Surat Keterangan Bebas Tanggungan (Bebas Administrasi BAUK)',
                'description' => null,
            ],
            8 => [
                'name' => 'Transkrip Nilai Sementara',
                'description' => null,
            ],
        ];

        foreach ($requirements as $sortOrder => $item) {
            ThesisProposalExamRequirement::query()->updateOrCreate(
                [
                    'thesis_proposal_stage_id' => (int) $stage->getKey(),
                    'name' => $item['name'],
                ],
                [
                    'description' => $item['description'],
                    'is_required' => true,
                    'sort_order' => $sortOrder,
                ],
            );
        }

        return $stage;
    }

    private function seedSampleSubnavData(ThesisProposalStage $sidangProposalStage): void
    {
        $proposals = ThesisProposal::query()
            ->with(['student', 'supervisors.lecturer'])
            ->orderBy('id')
            ->take(2)
            ->get()
            ->values();

        if ($proposals->count() < 2) {
            return;
        }

        // 1st proposal intentionally stays empty on supervisions & exams for empty-state verification.
        /** @var ThesisProposal $secondProposal */
        $secondProposal = $proposals->get(1);

        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->take(4)
            ->get()
            ->values();

        if ($lecturers->isEmpty()) {
            return;
        }

        /** @var Lecturer $primaryLecturer */
        $primaryLecturer = $secondProposal->supervisors->first()?->lecturer ?? $lecturers->get(0);
        /** @var Lecturer $examiner1 */
        $examiner1 = $lecturers->get(1) ?? $primaryLecturer;
        /** @var Lecturer $examiner2 */
        $examiner2 = $lecturers->get(2) ?? $examiner1;

        /** @var ThesisProposalSupervision $sup1 */
        $sup1 = ThesisProposalSupervision::query()->updateOrCreate(
            [
                'thesis_proposal_id' => (int) $secondProposal->getKey(),
                'supervision_number' => 1,
            ],
            [
                'employee_id' => (int) $primaryLecturer->getKey(),
                'supervision_date' => '2026-12-15',
                'topic' => 'Penyusunan Rumusan Masalah dan Batasan Penelitian',
                'discussion' => 'Mahasiswa memaparkan latar belakang dan rumusan masalah. Disarankan mempersempit ruang lingkup evaluasi data semester aktif.',
                'is_approved' => true,
                'approved_at' => '2026-12-15 11:30:00',
                'supporting_links' => ['https://docs.siakad-demo.test/proposal-bab-1'],
                'supporting_attachments' => [],
            ],
        );

        ThesisProposalSupervision::query()->updateOrCreate(
            [
                'thesis_proposal_id' => (int) $secondProposal->getKey(),
                'supervision_number' => 2,
            ],
            [
                'employee_id' => (int) $primaryLecturer->getKey(),
                'supervision_date' => '2026-12-19',
                'topic' => 'Tinjauan Pustaka dan Metodologi Pengujian',
                'discussion' => 'Review referensi jurnal 5 tahun terakhir dan penyesuaian diagram alur metodologi penelitian.',
                'is_approved' => false,
                'approved_at' => null,
                'supporting_links' => ['https://docs.siakad-demo.test/proposal-bab-2-3'],
                'supporting_attachments' => [],
            ],
        );

        // Seed 2 chronological consultation messages on session 1 idempotently.
        ThesisProposalConsultationMessage::query()->updateOrCreate(
            [
                'thesis_proposal_supervision_id' => (int) $sup1->getKey(),
                'sender_role' => ThesisProposalConsultationMessage::ROLE_STUDENT,
                'sent_at' => '2026-12-15 09:15:00',
            ],
            [
                'sender_name' => (string) ($secondProposal->student?->full_name ?? 'Mahasiswa Contoh'),
                'message' => 'Selamat pagi Bapak/Ibu, berikut saya lampirkan draf Bab 1 dan rumusan masalah proposal untuk ditinjau.',
            ],
        );

        ThesisProposalConsultationMessage::query()->updateOrCreate(
            [
                'thesis_proposal_supervision_id' => (int) $sup1->getKey(),
                'sender_role' => ThesisProposalConsultationMessage::ROLE_LECTURER,
                'sent_at' => '2026-12-15 10:45:00',
            ],
            [
                'sender_name' => $primaryLecturer->full_name_with_titles,
                'message' => 'Rumusan masalah sudah terarah. Mohon perjelas indikator keberhasilan pengujian pada Bab 3 sebelum seminar proposal.',
            ],
        );

        // Seed 1 offline ThesisProposalExam on the 2nd proposal (integrates live with Monitoring Ruang).
        $classroom = RefClassroom::query()->where('is_active', true)->orderBy('code')->first();

        /** @var ThesisProposalExam $exam */
        $exam = ThesisProposalExam::query()->updateOrCreate(
            [
                'thesis_proposal_id' => (int) $secondProposal->getKey(),
                'thesis_proposal_stage_id' => (int) $sidangProposalStage->getKey(),
            ],
            [
                'is_retake' => false,
                'room_type' => ThesisProposalExam::ROOM_TYPE_OFFLINE,
                'exam_date' => '2026-12-29',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'room_id' => $classroom?->getKey(),
                'meeting_url' => null,
                'examiner_notes' => [
                    [
                        'employee_id' => (int) $examiner1->getKey(),
                        'lecturer_name' => $examiner1->full_name_with_titles,
                        'role_label' => 'Dosen Penguji 1',
                        'note' => 'Lengkapi tabel perbandingan studi terdahulu dan perbaiki konsistensi notasi evaluasi.',
                    ],
                ],
                'supervisor_notes' => [
                    [
                        'employee_id' => (int) $primaryLecturer->getKey(),
                        'lecturer_name' => $primaryLecturer->full_name_with_titles,
                        'role_label' => 'Pembimbing 1',
                        'note' => 'Draf proposal siap diujikan dengan revisi minor pada sistematika penulisan.',
                    ],
                ],
            ],
        );

        $examinerIds = array_values(array_unique([
            (int) $examiner1->getKey(),
            (int) $examiner2->getKey(),
        ]));

        $order = 1;
        foreach ($examinerIds as $empId) {
            ThesisProposalExamExaminer::query()->updateOrCreate(
                [
                    'thesis_proposal_exam_id' => (int) $exam->getKey(),
                    'employee_id' => $empId,
                ],
                [
                    'sort_order' => $order++,
                ],
            );
        }
    }
}
