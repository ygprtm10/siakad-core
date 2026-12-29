<?php

namespace Database\Seeders;

use App\Models\Academic\EdomCategory;
use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\QuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for:
 * - Perkuliahan > Kuesioner (4 EdomCategory, 14 QuestionnaireQuestion, 5 QuestionnaireAnswer for 2025 Genap / S1)
 * - Perkuliahan > Data Wisuda > Periode Wisuda (WISUDA VI & Wisuda IV with 0 groups & unattached yudisium periods)
 */
class QuestionnaireAndGraduationPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedQuestionnaireMasterData();
        $this->seedGraduationPeriods();
    }

    private function seedQuestionnaireMasterData(): void
    {
        if (
            ! Schema::hasTable('edom_categories')
            || ! Schema::hasTable('questionnaire_questions')
            || ! Schema::hasTable('questionnaire_answers')
            || ! Schema::hasTable('ref_academic_periods')
            || ! Schema::hasTable('ref_university_education_levels')
        ) {
            return;
        }

        // 1. Seed 4 standard EDOM categories
        $categoryDefinitions = [
            1 => 'Capaian Pembelajaran',
            2 => 'Proses Pembelajaran',
            3 => 'Penilaian & Profesionalisme',
            4 => 'Pertanyaan Terbuka (Kritik / Saran)',
        ];

        $categoriesBySort = [];

        foreach ($categoryDefinitions as $sortOrder => $name) {
            $category = EdomCategory::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $sortOrder],
            );

            $categoriesBySort[$sortOrder] = $category;
        }

        $period20252 = AcademicPeriod::query()->where('code', '20252')->first()
            ?? AcademicPeriod::query()->where('name', '2025 Genap')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        $s1Level = RefUniversityEducationLevel::query()->where('degree_code', 'S1')->first()
            ?? RefUniversityEducationLevel::query()->orderBy('id')->first();

        if (! $period20252 instanceof AcademicPeriod || ! $s1Level instanceof RefUniversityEducationLevel) {
            return;
        }

        $periodId = (int) $period20252->getKey();
        $levelId = (int) $s1Level->getKey();

        // 2. Seed 14 standard EDOM questions (12 Likert scale + 2 open-ended essay) for 2025 Genap + S1
        $questions = [
            // Category 1: Capaian Pembelajaran (4 questions)
            [1, 1, 'Dosen menyampaikan Rencana Pembelajaran Semester (RPS) dan capaian pembelajaran mata kuliah pada awal perkuliahan dengan jelas.', false],
            [2, 1, 'Materi perkuliahan yang disampaikan dosen relevan dengan capaian pembelajaran lulusan dan perkembangan keilmuan terkini.', false],
            [3, 1, 'Bahan ajar, referensi, dan sumber belajar yang direkomendasikan dosen membantu pencapaian kompetensi mata kuliah.', false],
            [4, 1, 'Kedalaman dan keluasan materi perkuliahan sesuai dengan beban SKS serta tingkat pendidikan mahasiswa.', false],
            // Category 2: Proses Pembelajaran (4 questions)
            [5, 2, 'Dosen melaksanakan perkuliahan tepat waktu dan sesuai dengan jadwal pertemuan yang telah ditetapkan.', false],
            [6, 2, 'Dosen menggunakan metode dan media pembelajaran yang interaktif sehingga mendorong partisipasi aktif mahasiswa.', false],
            [7, 2, 'Dosen memberikan kesempatan berdiskusi, bertanya, dan menyampaikan pendapat secara terbuka di kelas.', false],
            [8, 2, 'Dosen mampu mengaitkan konsep teoritis dengan studi kasus nyata atau praktik lapangan secara sistematis.', false],
            // Category 3: Penilaian & Profesionalisme (4 questions)
            [9, 3, 'Dosen menjelaskan komponen, bobot, dan kriteria penilaian mata kuliah secara transparan sejak awal semester.', false],
            [10, 3, 'Dosen memberikan umpan balik yang objektif dan membangun terhadap tugas, kuis, maupun ujian mahasiswa.', false],
            [11, 3, 'Dosen bersikap profesional, komunikatif, dan menghargai keberagaman mahasiswa selama proses perkuliahan.', false],
            [12, 3, 'Dosen bersedia meluangkan waktu untuk konsultasi akademik terkait kesulitan belajar mata kuliah.', false],
            // Category 4: Pertanyaan Terbuka (Kritik / Saran) (2 essay questions)
            [13, 4, 'Tuliskan hal-hal positif yang perlu dipertahankan dari pelaksanaan perkuliahan dan metode pengajaran dosen ini.', true],
            [14, 4, 'Tuliskan kritik atau saran perbaikan untuk peningkatan kualitas pembelajaran pada mata kuliah ini di semester mendatang.', true],
        ];

        foreach ($questions as [$sortOrder, $categorySort, $questionText, $isEssay]) {
            /** @var EdomCategory $category */
            $category = $categoriesBySort[$categorySort];

            QuestionnaireQuestion::query()->updateOrCreate(
                [
                    'ref_academic_period_id' => $periodId,
                    'education_level_id' => $levelId,
                    'sort_order' => $sortOrder,
                ],
                [
                    'edom_category_id' => (int) $category->getKey(),
                    'category' => mb_substr((string) $category->name, 0, 60),
                    'question_text' => $questionText,
                    'is_essay' => $isEssay,
                    'question_type' => $isEssay
                        ? QuestionnaireQuestion::TYPE_OPEN
                        : QuestionnaireQuestion::TYPE_SCALE,
                    'is_active' => true,
                ],
            );
        }

        // 3. Seed 5 standard Likert answers (1..5) for 2025 Genap + S1
        $answers = [
            [1, 'Sangat Tidak Setuju', 1],
            [2, 'Tidak Setuju', 2],
            [3, 'Cukup Setuju', 3],
            [4, 'Setuju', 4],
            [5, 'Sangat Setuju', 5],
        ];

        foreach ($answers as [$sortOrder, $label, $score]) {
            QuestionnaireAnswer::query()->updateOrCreate(
                [
                    'ref_academic_period_id' => $periodId,
                    'education_level_id' => $levelId,
                    'sort_order' => $sortOrder,
                ],
                [
                    'label' => $label,
                    'score' => $score,
                ],
            );
        }
    }

    private function seedGraduationPeriods(): void
    {
        if (! Schema::hasTable('graduation_periods') || ! Schema::hasTable('ref_academic_periods')) {
            return;
        }

        $period20252 = AcademicPeriod::query()->where('code', '20252')->first()
            ?? AcademicPeriod::query()->where('name', '2025 Genap')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        $period20232 = AcademicPeriod::query()->where('code', '20232')->first()
            ?? AcademicPeriod::query()->where('name', '2023 Genap')->first()
            ?? $period20252;

        if (! $period20252 instanceof AcademicPeriod) {
            return;
        }

        GraduationPeriod::query()->updateOrCreate(
            ['name' => 'WISUDA VI'],
            ['ref_academic_period_id' => (int) $period20252->getKey()],
        );

        if ($period20232 instanceof AcademicPeriod) {
            GraduationPeriod::query()->updateOrCreate(
                ['name' => 'Wisuda IV'],
                ['ref_academic_period_id' => (int) $period20232->getKey()],
            );
        }
    }
}
