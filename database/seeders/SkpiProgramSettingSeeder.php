<?php

namespace Database\Seeders;

use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\StudentAffairs\SkpiProgramSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder for SIM Akademik Kemahasiswaan > SKPI > Setting Informasi Prodi.
 * Seeds 1 complete synthetic SkpiProgramSetting for the first S1 study program.
 */
class SkpiProgramSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('skpi_program_settings')) {
            return;
        }

        $s1Program = StudyProgram::query()
            ->withoutUnitScope()
            ->whereRaw('UPPER(degree_level) = ?', ['S1'])
            ->orderBy('id')
            ->first()
            ?? StudyProgram::query()->withoutUnitScope()->orderBy('id')->first();

        if (! $s1Program instanceof StudyProgram) {
            return;
        }

        $furtherLevel = RefEducationLevel::query()
            ->whereRaw('UPPER(code) = ?', ['S2'])
            ->first()
            ?? RefEducationLevel::query()
                ->where('is_higher_education', true)
                ->orderByDesc('sort_order')
                ->first()
            ?? RefEducationLevel::query()->orderBy('id')->first();

        SkpiProgramSetting::query()->updateOrCreate(
            ['study_program_id' => $s1Program->getKey()],
            [
                'further_education_level_id' => $furtherLevel?->getKey(),
                'admission_requirements' => 'Lulus Pendidikan Menengah Atas (SMA/MA/SMK) atau sederajat dan lulus seleksi penerimaan mahasiswa baru.',
                'admission_requirements_en' => 'Graduated from Senior High School (SMA/MA/SMK) or equivalent and passed the university entrance selection.',
                'study_duration' => '8 Semester',
                'education_type' => 'Akademik',
                'education_type_en' => 'Academic',
                'further_education_type' => 'Program Magister',
                'further_education_type_en' => 'Master Program',
                'kkni_level' => 'Level 6',
                'professional_status' => null,
                'instruction_language' => 'Bahasa Indonesia',
                'instruction_language_en' => 'Indonesian',
                'skpi_number_format' => 'SKPI/{{nomor}}/FT/{{bulan_romawi}}/{{tahun}}',
                'kkni_introduction' => '<p>Surat Keterangan Pendamping Ijazah (SKPI) merupakan dokumen resmi pendamping ijazah yang menerangkan capaian pembelajaran, kualifikasi akademik, serta rekam jejak prestasi dan kegiatan mahasiswa selama menempuh pendidikan tinggi.</p>',
                'kkni_introduction_en' => '<p>The Diploma Supplement is an official companion document to the academic degree certificate describing learning outcomes, academic qualification level, and verified student achievements throughout higher education.</p>',
                'kkni_info' => '<p>Kerangka Kualifikasi Nasional Indonesia (KKNI) adalah kerangka penjenjangan kualifikasi kompetensi yang dapat menyandingkan, menyetarakan, dan mengintegrasikan antara bidang pendidikan dan bidang pelatihan kerja serta pengalaman kerja.</p><ul><li>Jenjang Sarjana (S1) setara dengan <strong>KKNI Level 6</strong>.</li><li>Lulusan mampu mengaplikasikan bidang keahlian serta memanfaatkan ilmu pengetahuan dan teknologi dalam penyelesaian masalah.</li></ul>',
                'kkni_info_en' => '<p>The Indonesian Qualification Framework (IQF / KKNI) is a national qualification tiering framework aligning and integrating formal education, vocational training, and professional work experience.</p><ul><li>Bachelor degree (S1) corresponds to <strong>KKNI Level 6</strong>.</li><li>Graduates are able to apply domain expertise and utilize science and technology to solve complex problems.</li></ul>',
                'working_capability' => '<ul><li>Mampu merancang, mengembangkan, dan mengevaluasi solusi berbasis teknologi informasi secara sistematis dan terukur.</li><li>Mampu bekerja sama secara efektif dalam tim multidisiplin serta berkomunikasi secara profesional.</li></ul>',
                'working_capability_en' => '<ul><li>Able to design, develop, and evaluate information technology solutions systematically and measurably.</li><li>Able to collaborate effectively in multidisciplinary teams and communicate professionally.</li></ul>',
                'knowledge_competency' => '<ul><li>Menguasai konsep teoretis bidang keilmuan inti, metodologi rekayasa, serta tata kelola sistem secara mendalam.</li><li>Memahami prinsip etika profesi, keamanan informasi, dan perkembangan teknologi terkini.</li></ul>',
                'knowledge_competency_en' => '<ul><li>Master core theoretical concepts, engineering methodologies, and system governance thoroughly.</li><li>Understand professional ethics principles, information security, and contemporary technological developments.</li></ul>',
                'special_attitude' => '<ul><li>Menjunjung tinggi integritas akademik, kejujuran ilmiah, serta tanggung jawab sosial di lingkungan kerja dan masyarakat.</li><li>Memiliki semangat pembelajaran sepanjang hayat dan adaptif terhadap perubahan global.</li></ul>',
                'special_attitude_en' => '<ul><li>Uphold academic integrity, scientific honesty, and social responsibility in professional and community settings.</li><li>Demonstrate lifelong learning commitment and adaptability to global change.</li></ul>',
            ],
        );
    }
}
