<?php

namespace Database\Seeders;

use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisExam;
use App\Models\Academic\FinalThesisExamExaminer;
use App\Models\Academic\FinalThesisExamRequirement;
use App\Models\Academic\FinalThesisStageComposition;
use App\Models\Academic\FinalThesisStageScore;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\FinalThesisExamAndGradeService;
use Illuminate\Database\Seeder;

/**
 * Idempotent sanitized seeder for SIM Akademik Perkuliahan > Data Tugas Akhir:
 * - 16 standard Sidang Skripsi exam requirements (final_thesis_exam_requirements)
 * - Keeps the 1st seeded dummy FinalThesis with unvalidated requirements, zero FinalThesisExam
 *   schedules, and empty Komposisi Nilai (0,00% / Belum ada data) for empty-state verification
 * - Seeds 1 offline FinalThesisExam (with 2 examiners, recap notes, and historical scores) +
 *   configured FinalThesisStageComposition (50% Pembimbing / 50% Penguji + 2 components) on the
 *   2nd seeded dummy FinalThesis so Jadwal Ujian, Nilai per Tahap, Riwayat Nilai, and green
 *   Ujian TA blocks in Monitoring Ruang are immediately verifiable using synthetic data only.
 */
class FinalThesisExamAndGradeSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSidangSkripsiRequirements();
        $this->seedSampleExamAndStageGrades();
    }

    private function seedSidangSkripsiRequirements(): void
    {
        $requirements = [
            1 => ['name' => 'Formulir Pendaftaran Sidang Skripsi', 'description' => 'Telah ditandatangani mahasiswa dan dosen pembimbing'],
            2 => ['name' => 'Naskah Draf Skripsi Lengkap', 'description' => 'Format PDF maksimal 2 MB'],
            3 => ['name' => 'Lembar Persetujuan Pembimbing', 'description' => 'Persetujuan siap mengikuti ujian sidang akhir'],
            4 => ['name' => 'Kartu Bimbingan Skripsi', 'description' => 'Minimal 8 kali bimbingan disetujui pembimbing'],
            5 => ['name' => 'Kartu Rencana Studi (KRS) Semester Berjalan', 'description' => 'Memuat mata kuliah Tugas Akhir / Skripsi'],
            6 => ['name' => 'Kartu Hasil Studi (KHS) Lengkap', 'description' => 'KHS dari semester awal hingga semester terakhir'],
            7 => ['name' => 'Transkrip Nilai Sementara', 'description' => 'Disahkan oleh bagian akademik program studi'],
            8 => ['name' => 'Kartu Tanda Mahasiswa (KTM) Aktif', 'description' => 'Salinan KTM yang masih berlaku'],
            9 => ['name' => 'Bukti Bebas Administrasi Keuangan', 'description' => 'Surat keterangan lunas kewajiban administrasi'],
            10 => ['name' => 'Surat Keterangan Bebas Perpustakaan', 'description' => 'Tidak memiliki tanggungan peminjaman buku'],
            11 => ['name' => 'Surat Keterangan Bebas Laboratorium', 'description' => 'Khusus bagi mahasiswa pengguna fasilitas lab'],
            12 => ['name' => 'Sertifikat Kemampuan Bahasa Asing', 'description' => 'Sesuai ambang skor ketentuan program studi'],
            13 => ['name' => 'Bukti Cek Kemiripan Naskah (Plagiarisme)', 'description' => 'Hasil pemeriksaan indeks kemiripan di bawah batas'],
            14 => ['name' => 'Pas Foto Formal Terbaru', 'description' => 'Latar belakang polos ukuran standar'],
            15 => ['name' => 'Salinan Ijazah Pendidikan Terakhir', 'description' => 'Digunakan untuk verifikasi data kelulusan'],
            16 => ['name' => 'Surat Pernyataan Keaslian Karya Ilmiah', 'description' => 'Ditandatangani di atas meterai'],
        ];

        foreach ($requirements as $sortOrder => $item) {
            FinalThesisExamRequirement::query()->updateOrCreate(
                [
                    'stage_name' => FinalThesisExamAndGradeService::DEFAULT_EXAM_STAGE_NAME,
                    'name' => $item['name'],
                ],
                [
                    'description' => $item['description'],
                    'is_required' => true,
                    'sort_order' => $sortOrder,
                ],
            );
        }
    }

    private function seedSampleExamAndStageGrades(): void
    {
        $theses = FinalThesis::query()
            ->with(['advisors.lecturer'])
            ->orderBy('id')
            ->take(2)
            ->get()
            ->values();

        if ($theses->isEmpty()) {
            return;
        }

        // 1st thesis intentionally retains empty composition (0,00% / no components) and zero exams
        /** @var FinalThesis $firstThesis */
        $firstThesis = $theses->get(0);
        $service = app(FinalThesisExamAndGradeService::class);
        $service->getOrInitComposition($firstThesis, FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM);

        if ($theses->count() < 2) {
            return;
        }

        /** @var FinalThesis $secondThesis */
        $secondThesis = $theses->get(1);

        $lecturers = Lecturer::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->take(5)
            ->get()
            ->values();

        if ($lecturers->isEmpty()) {
            return;
        }

        $advisorIds = $secondThesis->advisors
            ->pluck('employee_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $examinerCandidates = $lecturers
            ->filter(static fn (Lecturer $l): bool => ! in_array((int) $l->getKey(), $advisorIds, true))
            ->values();

        if ($examinerCandidates->count() < 2) {
            $examinerCandidates = $lecturers;
        }

        /** @var Lecturer $examiner1 */
        $examiner1 = $examinerCandidates->get(0);
        /** @var Lecturer $examiner2 */
        $examiner2 = $examinerCandidates->get(1) ?? $examiner1;

        $classroom = RefClassroom::query()->where('is_active', true)->orderBy('code')->first();
        $examDate = now()->toDateString();

        $supervisorNotes = [];
        foreach ($secondThesis->advisors->values() as $idx => $adv) {
            if ($adv->lecturer instanceof Lecturer) {
                $supervisorNotes[] = [
                    'employee_id' => (int) $adv->employee_id,
                    'lecturer_name' => $adv->lecturer->full_name_with_titles,
                    'role_label' => 'Pembimbing '.($idx + 1),
                    'note' => 'Naskah sudah memenuhi kriteria pengujian; pastikan dokumentasi pengujian dilengkapi pada lampiran.',
                ];
                break;
            }
        }

        /** @var FinalThesisExam $exam */
        $exam = FinalThesisExam::query()->updateOrCreate(
            [
                'final_thesis_id' => (int) $secondThesis->getKey(),
                'stage_name' => FinalThesisExamAndGradeService::DEFAULT_EXAM_STAGE_NAME,
                'attempt_number' => 1,
            ],
            [
                'is_retake' => false,
                'room_type' => FinalThesisExam::ROOM_TYPE_OFFLINE,
                'exam_date' => $examDate,
                'start_time' => '10:00',
                'end_time' => '11:30',
                'room_id' => $classroom?->getKey(),
                'meeting_url' => null,
                'examiner_notes' => [
                    [
                        'employee_id' => (int) $examiner1->getKey(),
                        'lecturer_name' => $examiner1->full_name_with_titles,
                        'role_label' => 'Penguji 1',
                        'note' => 'Perjelas analisis komparasi metrik presisi dan recall pada Bab IV.',
                    ],
                    [
                        'employee_id' => (int) $examiner2->getKey(),
                        'lecturer_name' => $examiner2->full_name_with_titles,
                        'role_label' => 'Penguji 2',
                        'note' => 'Rapikan format tabel dan daftar pustaka sesuai pedoman penulisan skripsi.',
                    ],
                ],
                'supervisor_notes' => $supervisorNotes,
            ],
        );

        $examinerIds = array_values(array_unique([
            (int) $examiner1->getKey(),
            (int) $examiner2->getKey(),
        ]));

        foreach ($examinerIds as $idx => $empId) {
            FinalThesisExamExaminer::query()->updateOrCreate(
                [
                    'final_thesis_exam_id' => (int) $exam->getKey(),
                    'employee_id' => $empId,
                ],
                [
                    'sort_order' => $idx + 1,
                ],
            );
        }

        $service->syncThesisSummaryFromLatestExam($secondThesis);

        // Seed 2 assessment components from ThesisProposalGradeElement (40% + 60% = 100%)
        $elements = ThesisProposalGradeElement::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take(2)
            ->get()
            ->values();

        $components = [];
        if ($elements->count() >= 2) {
            $components = [
                [
                    'element_id' => (int) $elements->get(0)->getKey(),
                    'name' => (string) $elements->get(0)->name,
                    'weight' => 40.00,
                ],
                [
                    'element_id' => (int) $elements->get(1)->getKey(),
                    'name' => (string) $elements->get(1)->name,
                    'weight' => 60.00,
                ],
            ];
        }

        $stageKey = FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;

        FinalThesisStageComposition::query()->updateOrCreate(
            [
                'final_thesis_id' => (int) $secondThesis->getKey(),
                'stage_key' => $stageKey,
            ],
            [
                'supervisor_role_weight' => 50.00,
                'examiner_role_weight' => 50.00,
                'supervisor_portions' => $service->computeEqualPortions($advisorIds),
                'examiner_portions' => $service->computeEqualPortions($examinerIds),
                'supervisor_components' => $components,
                'examiner_components' => $components,
            ],
        );

        // Seed synthetic supervisor & examiner scores cleanly
        $compKeys = $components !== []
            ? array_map(static fn (array $c): string => 'elem_'.$c['element_id'], $components)
            : [FinalThesisStageScore::COMPONENT_KEY_DIRECT];

        foreach ($advisorIds as $idx => $empId) {
            foreach ($compKeys as $cIdx => $compKey) {
                $score = 84.00 + ($idx * 2.00) + ($cIdx * 2.00);
                $existing = FinalThesisStageScore::query()
                    ->where('final_thesis_id', (int) $secondThesis->getKey())
                    ->where('stage_key', $stageKey)
                    ->whereNull('final_thesis_exam_id')
                    ->where('scorer_role', FinalThesisStageScore::ROLE_SUPERVISOR)
                    ->where('employee_id', $empId)
                    ->where('component_key', $compKey)
                    ->first();

                if ($existing instanceof FinalThesisStageScore) {
                    $existing->update(['score' => $score]);
                } else {
                    FinalThesisStageScore::query()->create([
                        'final_thesis_id' => (int) $secondThesis->getKey(),
                        'stage_key' => $stageKey,
                        'final_thesis_exam_id' => null,
                        'scorer_role' => FinalThesisStageScore::ROLE_SUPERVISOR,
                        'employee_id' => $empId,
                        'component_key' => $compKey,
                        'score' => $score,
                    ]);
                }
            }
        }

        foreach ($examinerIds as $idx => $empId) {
            foreach ($compKeys as $cIdx => $compKey) {
                $score = 82.00 + ($idx * 3.00) + ($cIdx * 2.00);
                FinalThesisStageScore::query()->updateOrCreate(
                    [
                        'final_thesis_id' => (int) $secondThesis->getKey(),
                        'stage_key' => $stageKey,
                        'final_thesis_exam_id' => (int) $exam->getKey(),
                        'scorer_role' => FinalThesisStageScore::ROLE_EXAMINER,
                        'employee_id' => $empId,
                        'component_key' => $compKey,
                    ],
                    [
                        'score' => $score,
                    ],
                );
            }
        }
    }
}
