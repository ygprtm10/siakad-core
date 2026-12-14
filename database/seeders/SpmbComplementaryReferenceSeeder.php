<?php

namespace Database\Seeders;

use App\Enums\QuestionnaireAnswerType;
use App\Models\Reference\RefAdmissionReferrer;
use App\Models\Reference\RefExamRoom;
use App\Models\Reference\RefQuestionnaireAnswer;
use App\Models\Reference\RefQuestionnaireQuestion;
use App\Models\Reference\RefReferralWebsite;
use App\Models\Reference\RefSchool;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA-aligned SPMB Complementary master reference tables:
 * Exam Rooms (ref_exam_rooms), Admission Referrers (ref_admission_referrers),
 * and Referral Websites (ref_referral_websites).
 */
class SpmbComplementaryReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedExamRooms();
        $this->seedAdmissionReferrers();
        $this->seedReferralWebsites();
        $this->seedQuestionnaireQuestions();
    }

    /**
     * Seed default sequential exam rooms 01..10 (Ruang 01..Ruang 10, capacity 20).
     */
    private function seedExamRooms(): void
    {
        for ($number = 1; $number <= 10; $number++) {
            $code = str_pad((string) $number, 2, '0', STR_PAD_LEFT);

            RefExamRoom::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => sprintf('Ruang %s', $code),
                    'capacity' => 20,
                ],
            );
        }
    }

    /**
     * Seed 3 sample admission referrers with unique referral codes (LUQMAN, REDHA, MAULANA).
     */
    private function seedAdmissionReferrers(): void
    {
        $schools = RefSchool::query()
            ->whereIn('npsn', ['30105210', '30105232', '30105245'])
            ->get()
            ->keyBy('npsn');

        $referrers = [
            [
                'referral_code' => 'LUQMAN',
                'name' => 'Luqman Hakim, S.Pd.',
                'phone' => '081256001001',
                'school_npsn' => '30105210',
            ],
            [
                'referral_code' => 'REDHA',
                'name' => 'Redha Pratama, M.Pd.',
                'phone' => '081256001002',
                'school_npsn' => '30105232',
            ],
            [
                'referral_code' => 'MAULANA',
                'name' => 'Maulana Yusuf, S.Kom.',
                'phone' => '081256001003',
                'school_npsn' => '30105245',
            ],
        ];

        foreach ($referrers as $item) {
            /** @var RefSchool|null $school */
            $school = $schools->get($item['school_npsn']);

            RefAdmissionReferrer::query()->updateOrCreate(
                ['referral_code' => $item['referral_code']],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'ref_school_id' => $school?->getKey(),
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed default referral websites (maukuliah and siakad_v2).
     */
    private function seedReferralWebsites(): void
    {
        $websites = [
            [
                'code' => 'maukuliah',
                'name' => 'Maukuliah',
                'website_url' => 'maukuliah.id',
            ],
            [
                'code' => 'siakad_v2',
                'name' => 'Siakad V2',
                'website_url' => null,
            ],
        ];

        foreach ($websites as $website) {
            RefReferralWebsite::query()->updateOrCreate(
                ['code' => $website['code']],
                [
                    'name' => $website['name'],
                    'website_url' => $website['website_url'],
                ],
            );
        }
    }

    /**
     * Seed realistic master SPMB questionnaire questions and answer choices (Pertanyaan Kuesioner).
     */
    private function seedQuestionnaireQuestions(): void
    {
        $questions = [
            [
                'code' => '1',
                'question' => 'Darimana anda mengetahui PMB UNU Kalbar?',
                'points' => 10.00,
                'answer_type' => QuestionnaireAnswerType::SingleChoice->value,
                'is_required' => true,
                'answers' => [
                    ['code' => 'A', 'answer_text' => 'Website Resmi Kampus', 'points' => 2.00, 'sort_order' => 1],
                    ['code' => 'B', 'answer_text' => 'Media Sosial (Instagram / TikTok / Facebook)', 'points' => 2.00, 'sort_order' => 2],
                    ['code' => 'C', 'answer_text' => 'Teman / Keluarga / Alumni', 'points' => 3.00, 'sort_order' => 3],
                    ['code' => 'D', 'answer_text' => 'Guru / Sosialisasi Sekolah', 'points' => 3.00, 'sort_order' => 4],
                    ['code' => 'E', 'answer_text' => 'Brosur / Spanduk', 'points' => 1.00, 'sort_order' => 5],
                ],
            ],
            [
                'code' => '2',
                'question' => 'Seberapa mudah pelayanan Sistem Penerimaan Mahasiswa Baru?',
                'points' => 10.00,
                'answer_type' => QuestionnaireAnswerType::SingleChoice->value,
                'is_required' => true,
                'answers' => [
                    ['code' => 'A', 'answer_text' => 'Sangat Mudah', 'points' => 4.00, 'sort_order' => 1],
                    ['code' => 'B', 'answer_text' => 'Mudah', 'points' => 3.00, 'sort_order' => 2],
                    ['code' => 'C', 'answer_text' => 'Cukup Mudah', 'points' => 2.00, 'sort_order' => 3],
                    ['code' => 'D', 'answer_text' => 'Perlu Peningkatan', 'points' => 1.00, 'sort_order' => 4],
                ],
            ],
            [
                'code' => '8',
                'question' => 'Siapa yang merekomendasikan masuk kampus ini?',
                'points' => 5.00,
                'answer_type' => QuestionnaireAnswerType::SingleChoice->value,
                'is_required' => true,
                'answers' => [
                    ['code' => 'A', 'answer_text' => 'Orang Tua / Keluarga', 'points' => 2.00, 'sort_order' => 1],
                    ['code' => 'B', 'answer_text' => 'Guru BK / Sekolah Asal', 'points' => 3.00, 'sort_order' => 2],
                    ['code' => 'C', 'answer_text' => 'Dosen / Pegawai Kampus', 'points' => 3.00, 'sort_order' => 3],
                    ['code' => 'D', 'answer_text' => 'Mahasiswa / Alumni', 'points' => 2.00, 'sort_order' => 4],
                    ['code' => 'E', 'answer_text' => 'Keinginan Sendiri', 'points' => 1.00, 'sort_order' => 5],
                ],
            ],
            [
                'code' => '10',
                'question' => 'Asal pondok pesantren?',
                'points' => 0.00,
                'answer_type' => QuestionnaireAnswerType::Essay->value,
                'is_required' => false,
                'answers' => [],
            ],
        ];

        foreach ($questions as $item) {
            /** @var RefQuestionnaireQuestion $question */
            $question = RefQuestionnaireQuestion::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'question' => $item['question'],
                    'points' => $item['points'],
                    'answer_type' => $item['answer_type'],
                    'is_required' => $item['is_required'],
                ],
            );

            foreach ($item['answers'] as $answer) {
                RefQuestionnaireAnswer::query()->updateOrCreate(
                    [
                        'ref_questionnaire_question_id' => $question->getKey(),
                        'code' => $answer['code'],
                    ],
                    [
                        'answer_text' => $answer['answer_text'],
                        'points' => $answer['points'],
                        'sort_order' => $answer['sort_order'],
                    ],
                );
            }
        }
    }
}
