<?php

namespace Database\Seeders;

use App\Models\Academic\ServiceQuestionnaire;
use App\Models\Academic\ServiceQuestionnaireAnswerOption;
use App\Models\Academic\ServiceQuestionnaireAnswerType;
use App\Models\Academic\ServiceQuestionnaireCategory;
use App\Models\Academic\ServiceQuestionnaireQuestion;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds master categories, answer types, options, and questionnaires
 * for SIM Akademik Setting > Kuesioner Layanan.
 */
class ServiceQuestionnaireSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoryNames = [
            'Sub Bagian Kemahasiswaan',
            'Sub Bagian Akademik',
            'Sub Bagian Keuangan',
            'Sub Bagian Sarana Prasarana',
            'Unit Sistem Informasi',
            'Sub Penunjang Proses Pembelajaran Perpustakaan',
            'Laboratorium Keperawatan',
            'Persiapan Mata Pelajaran',
            'Penilaian Anda Tentang Mata Pelajaran',
            'Evaluasi Mata Pelajaran',
            'Evaluasi Kualitas Pembelajaran Dosen',
        ];

        $categories = [];
        foreach ($categoryNames as $categoryName) {
            $categories[$categoryName] = ServiceQuestionnaireCategory::query()->updateOrCreate(
                ['name' => $categoryName],
                ['name' => $categoryName],
            );
        }

        $answerType = ServiceQuestionnaireAnswerType::query()->updateOrCreate(
            ['name' => 'Skala Penilaian Pembelajaran Dosen'],
            ['name' => 'Skala Penilaian Pembelajaran Dosen'],
        );

        $answerOptions = [
            ['sort_order' => 1, 'label' => 'Sangat Tidak Setuju', 'score' => 1],
            ['sort_order' => 2, 'label' => 'Tidak Setuju', 'score' => 2],
            ['sort_order' => 3, 'label' => 'Cukup', 'score' => 3],
            ['sort_order' => 4, 'label' => 'Setuju', 'score' => 4],
            ['sort_order' => 5, 'label' => 'Sangat Setuju', 'score' => 5],
        ];

        foreach ($answerOptions as $option) {
            ServiceQuestionnaireAnswerOption::query()->updateOrCreate(
                [
                    'answer_type_id' => $answerType->getKey(),
                    'sort_order' => $option['sort_order'],
                ],
                [
                    'label' => $option['label'],
                    'score' => $option['score'],
                ],
            );
        }

        $questionnaire = ServiceQuestionnaire::query()->updateOrCreate(
            ['name' => 'Evaluasi Pembelajaran Dosen'],
            ['answer_type_id' => $answerType->getKey()],
        );

        $lecturerQualityCategory = $categories['Evaluasi Kualitas Pembelajaran Dosen'];

        $questions = [
            [
                'sort_order' => 1,
                'question_text' => 'Dosen menjelaskan Capaian Pembelajaran mata kuliah (CPMK) di awal perkuliahan',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 2,
                'question_text' => 'Materi perkuliahan sesuai dengan CPMK pada Rencana Pembelajaran Semester (RPS)',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 3,
                'question_text' => 'Tugas/ujian mencerminkan kemampuan yang harus dicapai.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 4,
                'question_text' => 'Saya memahami kompetensi yang harus dikuasai setelah mata kuliah ini.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 5,
                'question_text' => 'Perkuliahan berjalan sesuai RPS',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 6,
                'question_text' => 'Metode pembelajaran membantu saya mencapai CPMK.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 7,
                'question_text' => 'Penyampaian materi jelas dan terstruktur.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 8,
                'question_text' => 'Dosen mendorong mahasiswa aktif dalam kelas.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 9,
                'question_text' => 'Kriteria penilaian dijelaskan dengan jelas.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 10,
                'question_text' => 'Umpan balik dosen membantu memperbaiki hasil belajar.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 11,
                'question_text' => 'Dosen bersikap profesional dan adil.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 12,
                'question_text' => 'Saya puas dengan proses pembelajaran mata kuliah ini.',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
            ],
            [
                'sort_order' => 13,
                'question_text' => 'Hal paling membantu dari dosen dalam mata kuliah ini:',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_ESSAY,
            ],
            [
                'sort_order' => 14,
                'question_text' => 'Saran perbaikan untuk dosen/mata kuliah ini:',
                'question_type' => ServiceQuestionnaireQuestion::TYPE_ESSAY,
            ],
        ];

        foreach ($questions as $question) {
            ServiceQuestionnaireQuestion::query()->updateOrCreate(
                [
                    'questionnaire_id' => $questionnaire->getKey(),
                    'sort_order' => $question['sort_order'],
                ],
                [
                    'category_id' => $lecturerQualityCategory->getKey(),
                    'question_text' => $question['question_text'],
                    'question_type' => $question['question_type'],
                ],
            );
        }
    }
}
