<?php

namespace Database\Seeders;

use App\Enums\AdmissionDocumentStage;
use App\Enums\AdmissionTrackType;
use App\Enums\DiscountType;
use App\Enums\FeeBlockingStage;
use App\Models\Academic\Curriculum;
use App\Models\Academic\StudyProgramSetting;
use App\Models\Admission\AdmissionAnnouncement;
use App\Models\Admission\AdmissionFaq;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\DocumentType;
use App\Models\Finance\FeeType;
use App\Models\Finance\Scholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds Stage 2 admission waves, tracks, document types, fee types, scholarships, and default curriculums.
 */
class AdmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedFeeTypes();
        $this->seedScholarships();
        $this->seedTracks();
        $this->seedDocumentTypes();
        $this->seedWavesAndCurriculums();
        $this->seedAnnouncements();
        $this->seedFaqs();
    }

    /**
     * Seed baseline finance fee types used during Admission.
     */
    private function seedFeeTypes(): void
    {
        $feeTypes = [
            [
                'code' => 'ADM_FORM',
                'name' => 'Admission Registration Form Fee',
                'blocking_stage' => FeeBlockingStage::AdmissionForm,
            ],
            [
                'code' => 'ADM_REREG',
                'name' => 'Admission Re-Registration Fee',
                'blocking_stage' => FeeBlockingStage::Reregistration,
            ],
        ];

        foreach ($feeTypes as $feeType) {
            FeeType::query()->updateOrCreate(
                ['code' => $feeType['code']],
                [
                    'name' => $feeType['name'],
                    'blocking_stage' => $feeType['blocking_stage'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed structured scholarships and KIP-K schemes aligned with Neo Feeder financing codes.
     */
    private function seedScholarships(): void
    {
        $scholarships = [
            [
                'code' => 'MERIT_50',
                'name' => 'Merit Scholarship 50%',
                'discount_type' => DiscountType::Percentage,
                'discount_value' => 50.00,
                'feeder_financing_code' => '2',
            ],
            [
                'code' => 'KIPK_100',
                'name' => 'KIP-Kuliah (Full Waiver)',
                'discount_type' => DiscountType::Percentage,
                'discount_value' => 100.00,
                'feeder_financing_code' => '3',
            ],
        ];

        foreach ($scholarships as $scholarship) {
            Scholarship::query()->updateOrCreate(
                ['code' => $scholarship['code']],
                [
                    'name' => $scholarship['name'],
                    'discount_type' => $scholarship['discount_type'],
                    'discount_value' => $scholarship['discount_value'],
                    'feeder_financing_code' => $scholarship['feeder_financing_code'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed admission tracks: Regular, Scholarship, and KIP-K.
     */
    private function seedTracks(): void
    {
        $newStudentRegType = RegistrationType::query()->where('feeder_code', '1')->first();
        $meritScholarship = Scholarship::query()->where('code', 'MERIT_50')->first();
        $kipkScholarship = Scholarship::query()->where('code', 'KIPK_100')->first();

        $tracks = [
            [
                'code' => 'REGULAR_WAVE_1',
                'name' => 'Jalur Reguler Gelombang 1',
                'type' => AdmissionTrackType::Regular,
                'degree_level' => 'S1',
                'learning_system' => 'Reguler Pagi & Sore',
                'short_summary' => 'Jalur penerimaan reguler gelombang pertama untuk lulusan SMA/SMK/MA dengan verifikasi berkas cepat secara daring.',
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'is_promo' => false,
                'is_kipk' => false,
                'promo_label' => null,
                'form_fee_override' => 250000.00,
                'brochure_url' => 'https://siakad.test/brochure/s1-reguler-gelombang-1.pdf',
                'description' => 'Jalur Reguler Gelombang 1 dibuka bagi calon mahasiswa sarjana (S1) lulusan SMA/SMK/MA atau sederajat dengan proses pendaftaran 100% online dan pengumuman kelulusan berkala.',
                'benefits' => "- Tersedia skema cicilan UKT semester pertama.\n- Aktivasi akun Portal Pendaftar instan setelah pembayaran formulir.\n- Bebas memilih hingga 2 program studi terakreditasi.",
                'requirements' => "- Lulusan SMA/SMK/MA/Paket C atau siswa kelas XII.\n- Memiliki NIK 16 digit valid (KTP/KK) dan email aktif.\n- Mengunggah rapor/ijazah serta berkas persyaratan administrasi.",
                'selection_schedule' => "Pendaftaran Online & Pembayaran Formulir\nVerifikasi Berkas Administrasi (1–3 hari kerja)\nSeleksi Akademik & Pengumuman Kelulusan\nDaftar Ulang & Penerbitan NIM Resmi",
            ],
            [
                'code' => 'ACHIEVEMENT_RAPORT',
                'name' => 'Jalur Prestasi & Nilai Rapor',
                'type' => AdmissionTrackType::Scholarship,
                'degree_level' => 'S1',
                'learning_system' => 'Reguler Penuh Waktu',
                'short_summary' => 'Jalur seleksi tanpa tes tulis berbasis rata-rata nilai rapor atau sertifikat prestasi akademik/non-akademik dengan potongan biaya kuliah.',
                'default_scholarship_id' => $meritScholarship?->getKey(),
                'is_fee_waived' => false,
                'is_promo' => true,
                'is_kipk' => false,
                'promo_label' => 'Promo Prestasi & Rapor',
                'form_fee_override' => 150000.00,
                'brochure_url' => 'https://siakad.test/brochure/s1-prestasi-rapor.pdf',
                'description' => 'Jalur Prestasi & Nilai Rapor memberikan kesempatan masuk tanpa ujian tulis bagi siswa berprestasi dengan evaluasi nilai rapor semester 1–5 atau piagam kejuaraan tingkat kabupaten/provinsi/nasional.',
                'benefits' => "- Seleksi langsung berbasis nilai rapor & portofolio prestasi tanpa tes tulis.\n- Berkesempatan memperoleh potongan UKT hingga 50% melalui skema Beasiswa Prestasi.\n- Prioritas pendampingan akademik dan program akselerasi karier.",
                'requirements' => "- Rata-rata nilai rapor minimal 80.0 pada semester 1–5 atau memiliki piagam prestasi.\n- Memiliki NIK 16 digit valid (KTP/KK) dan email aktif.\n- Mengunggah scan rapor legalisir dan sertifikat prestasi pendukung.",
                'selection_schedule' => "Pendaftaran Online & Unggah Nilai Rapor\nEvaluasi Rapor & Validasi Sertifikat Prestasi\nPengumuman Kelulusan & Penetapan Beasiswa\nDaftar Ulang & Penerbitan NIM Resmi",
            ],
            [
                'code' => 'REGULAR',
                'name' => 'Regular Track',
                'type' => AdmissionTrackType::Regular,
                'degree_level' => 'S1',
                'learning_system' => 'Full-Time / Regular & Evening Class',
                'short_summary' => 'Open admission pathway for high school graduates with fast online verification.',
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'is_promo' => false,
                'is_kipk' => false,
                'promo_label' => null,
                'form_fee_override' => null,
                'brochure_url' => 'https://siakad.test/brochure/s1-regular-2026.pdf',
                'description' => 'Standard undergraduate admission track with online document review and rapid decision turnaround.',
                'benefits' => "- Flexible installment scheme for first-semester tuition (UKT).\n- Instant digital registration number & online document verification.\n- Eligible for campus academic orientation and career mentoring.",
                'requirements' => "- High school / vocational / MA graduate (or final-year student).\n- Valid 16-digit National ID (NIK) & Family Card (KK).\n- Digital scan of academic report / graduation certificate.",
                'selection_schedule' => "1. Online Registration & Form Payment\n2. Biodata & Document Verification (1–3 business days)\n3. Selection Assessment & Acceptance Announcement\n4. Re-Registration & Official NIM Generation",
            ],
            [
                'code' => 'SCHOLARSHIP',
                'name' => 'Institutional Scholarship Track',
                'type' => AdmissionTrackType::Scholarship,
                'degree_level' => 'S1',
                'learning_system' => 'Full-Time / Regular Class',
                'short_summary' => 'Merit-based 50% scholarship pathway for top academic and non-academic achievers.',
                'default_scholarship_id' => $meritScholarship?->getKey(),
                'is_fee_waived' => false,
                'is_promo' => true,
                'is_kipk' => false,
                'promo_label' => '50% Tuition Discount',
                'form_fee_override' => null,
                'brochure_url' => 'https://siakad.test/brochure/s1-scholarship-2026.pdf',
                'description' => 'Merit-based scholarship track with 50% discount on admission and semester tuition fees.',
                'benefits' => "- Automatic 50% discount on admission re-registration and semester tuition (UKT).\n- Priority academic mentoring and research assistant opportunities.\n- Renewable every semester with GPA >= 3.25.",
                'requirements' => "- High school report card average >= 82.0 or national/provincial competition certificate.\n- Valid 16-digit National ID (NIK) & Family Card (KK).\n- Recommendation letter or achievement portfolio.",
                'selection_schedule' => "1. Online Registration & Achievement Document Upload\n2. Portfolio Screening & Merit Evaluation\n3. Scholarship Award Announcement\n4. Re-Registration with 50% Automatic Tuition Waiver",
            ],
            [
                'code' => 'KIPK',
                'name' => 'KIP-Kuliah Track',
                'type' => AdmissionTrackType::KipK,
                'degree_level' => 'S1',
                'learning_system' => 'Full-Time / Regular Class',
                'short_summary' => '100% free registration and full tuition coverage under the national KIP-Kuliah program.',
                'default_scholarship_id' => $kipkScholarship?->getKey(),
                'is_fee_waived' => true,
                'is_promo' => true,
                'is_kipk' => true,
                'promo_label' => '100% Free KIP-K',
                'form_fee_override' => 0.00,
                'brochure_url' => 'https://siakad.test/brochure/s1-kipk-2026.pdf',
                'description' => 'Government KIP-K track with 100% automatic fee waiver for eligible prospective students.',
                'benefits' => "- Rp 0 (Free) registration form fee — instant Applicant Portal activation.\n- 100% tuition fee waiver through Neo Feeder financing code 3 (Full Scholarship).\n- Living cost stipend subject to Ministry KIP-Kuliah quota verification.",
                'requirements' => "- Registered in the national KIP-Kuliah portal (DTKS / P3KE / SKTM eligible).\n- High school graduate within the last 2 academic years.\n- Complete KTP, KK, and KIP-Kuliah registration card.",
                'selection_schedule' => "1. Online Registration (Form Fee Automatically Waived)\n2. KIP-K Socioeconomic & Document Verification\n3. Academic Selection & Quota Confirmation\n4. Re-Registration & Official NIM Generation",
            ],
            [
                'code' => 'RPL_TRANSFER',
                'name' => 'RPL & Credit Transfer Track',
                'type' => AdmissionTrackType::Regular,
                'degree_level' => 'RPL',
                'learning_system' => 'Hybrid / Executive Evening & Weekend',
                'short_summary' => 'Recognize prior diploma credits or verified work experience to accelerate your Bachelor degree.',
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'is_promo' => true,
                'is_kipk' => false,
                'promo_label' => 'Fast-Track RPL',
                'form_fee_override' => 200000.00,
                'brochure_url' => 'https://siakad.test/brochure/rpl-2026.pdf',
                'description' => 'Recognition of Prior Learning (RPL) pathway allowing diploma holders and working professionals to convert prior coursework or work competencies into academic credits.',
                'benefits' => "- Accelerated study completion via official SKS credit recognition.\n- Flexible hybrid evening and Saturday classes tailored for professionals.\n- Personalized curriculum mapping by Study Program Head.",
                'requirements' => "- Prior D1/D2/D3 academic transcript or minimum 2 years of verified professional work experience.\n- Curriculum Vitae & portfolio of competencies.\n- Valid 16-digit National ID (NIK) & Family Card (KK).",
                'selection_schedule' => "1. Online Registration & Prior Transcript / Portfolio Upload\n2. RPL Competency Assessment by Study Program\n3. Credit Conversion & Acceptance Announcement\n4. Re-Registration & Course Enrollment",
            ],
            [
                'code' => 'POSTGRAD_REGULAR',
                'name' => 'Postgraduate Regular Track',
                'type' => AdmissionTrackType::Regular,
                'degree_level' => 'S2',
                'learning_system' => 'Hybrid / Executive Weekend Class',
                'short_summary' => 'Flexible hybrid Master admission for professionals, researchers, and fresh S1 graduates.',
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'is_promo' => false,
                'is_kipk' => false,
                'promo_label' => null,
                'form_fee_override' => 350000.00,
                'brochure_url' => 'https://siakad.test/brochure/s2-postgraduate-2026.pdf',
                'description' => 'Master degree admission track featuring executive evening and weekend schedules.',
                'benefits' => "- Hybrid lectures designed for executives and researchers.\n- Guided publication and thesis supervision by doctoral faculty.\n- Flexible semester tuition installment options.",
                'requirements' => "- Accredited Bachelor (S1/D4) degree with minimum GPA 2.75.\n- Certified copy of Bachelor diploma and official transcript.\n- Research interest statement & two academic/professional references.",
                'selection_schedule' => "1. Online Registration & Academic Portfolio Submission\n2. Document Verification & Graduate Interview\n3. Admission Decision Notification\n4. Re-Registration & Graduate Orientation",
            ],
            [
                'code' => 'EARLY_BIRD_CLOSED',
                'name' => 'Jalur Early Bird Gelombang Awal',
                'type' => AdmissionTrackType::Regular,
                'degree_level' => 'D3',
                'learning_system' => 'Reguler Pagi',
                'short_summary' => 'Jalur gelombang awal dengan potongan biaya pendaftaran yang periodenya telah ditutup. Tinggalkan data peminat untuk gelombang berikutnya.',
                'default_scholarship_id' => null,
                'is_fee_waived' => false,
                'is_promo' => true,
                'is_kipk' => false,
                'promo_label' => 'Early Bird',
                'form_fee_override' => 200000.00,
                'brochure_url' => 'https://siakad.test/brochure/d3-early-bird-2026.pdf',
                'description' => 'Jalur Early Bird Gelombang Awal untuk program Diploma 3 (D3). Periode pendaftaran jalur ini telah berakhir, namun calon pendaftar tetap dapat mendaftar sebagai peminat.',
                'benefits' => "- Prioritas informasi saat gelombang berikutnya dibuka.\n- Konsultasi pemilihan program studi gratis bersama tim PMB.\n- Informasi promo dan beasiswa lebih awal via WhatsApp/email.",
                'requirements' => "- Lulusan SMA/SMK/MA atau sederajat.\n- Memiliki NIK 16 digit valid (KTP/KK).\n- Menunggu pembukaan periode pendaftaran berikutnya.",
                'selection_schedule' => "Pendaftaran Peminat Online\nNotifikasi Pembukaan Gelombang Berikutnya\nPengisian Formulir & Verifikasi Berkas\nPengumuman Kelulusan & Daftar Ulang",
            ],
        ];

        foreach ($tracks as $track) {
            AdmissionTrack::query()->updateOrCreate(
                ['code' => $track['code']],
                [
                    'name' => $track['name'],
                    'type' => $track['type'],
                    'degree_level' => $track['degree_level'],
                    'learning_system' => $track['learning_system'],
                    'short_summary' => $track['short_summary'],
                    'default_scholarship_id' => $track['default_scholarship_id'],
                    'registration_type_id' => $newStudentRegType?->getKey(),
                    'is_fee_waived' => $track['is_fee_waived'],
                    'is_promo' => $track['is_promo'],
                    'is_kipk' => $track['is_kipk'],
                    'promo_label' => $track['promo_label'],
                    'form_fee_override' => $track['form_fee_override'],
                    'brochure_url' => $track['brochure_url'],
                    'description' => $track['description'],
                    'benefits' => $track['benefits'],
                    'requirements' => $track['requirements'],
                    'selection_schedule' => $track['selection_schedule'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed required registration and re-registration document types.
     */
    private function seedDocumentTypes(): void
    {
        $documentTypes = [
            [
                'code' => 'ID_CARD',
                'name' => 'National ID Card (KTP)',
                'stage' => AdmissionDocumentStage::Registration,
                'is_required' => true,
            ],
            [
                'code' => 'FAMILY_CARD',
                'name' => 'Family Card (KK)',
                'stage' => AdmissionDocumentStage::Registration,
                'is_required' => true,
            ],
            [
                'code' => 'DIPLOMA',
                'name' => 'High School Diploma / Graduation Certificate',
                'stage' => AdmissionDocumentStage::Reregistration,
                'is_required' => true,
            ],
            [
                'code' => 'STATEMENT_LETTER',
                'name' => 'Signed Student Integrity Statement Letter',
                'stage' => AdmissionDocumentStage::Reregistration,
                'is_required' => true,
            ],
        ];

        foreach ($documentTypes as $type) {
            DocumentType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'stage' => $type['stage'],
                    'is_required' => $type['is_required'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed default admission waves and default study program curriculums for the active period.
     */
    private function seedWavesAndCurriculums(): void
    {
        $activePeriod = AcademicPeriod::query()->active()->first()
            ?? AcademicPeriod::query()->latest('code')->first();

        if ($activePeriod === null) {
            return;
        }

        $openStart = now()->subDays(10)->toDateString();
        $openEnd = now()->addDays(45)->toDateString();
        $lectureStart = now()->addMonths(4)->startOfMonth()->toDateString();

        AdmissionWave::query()->updateOrCreate(
            ['code' => 'WAVE-2026-1'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'name' => 'Wave 1 — Undergraduate 2026/2027',
                'wave_number' => 1,
                'degree_level' => 'S1',
                'short_summary' => 'Early undergraduate intake with Regular, Institutional Scholarship (50%), and free KIP-Kuliah pathways.',
                'selection_schedule' => 'Rolling document verification every Monday & Thursday; official admission results published weekly.',
                'brochure_url' => 'https://siakad.test/brochure/pmb-s1-2026-wave1.pdf',
                'start_date' => $openStart,
                'end_date' => $openEnd,
                'start_lecture_date' => $lectureStart,
                'registration_fee' => 250000.00,
                'reregistration_fee' => 1500000.00,
                'nim_prefix' => '{YYYY}{PROGRAM_CODE}',
                'nim_sequence_length' => 4,
                'is_active' => true,
            ],
        );

        AdmissionWave::query()->updateOrCreate(
            ['code' => 'WAVE-2026-RPL-1'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'name' => 'Wave 1 — RPL & Transfer 2026/2027',
                'wave_number' => 2,
                'degree_level' => 'RPL',
                'short_summary' => 'Recognition of Prior Learning (RPL) intake for diploma holders and experienced professionals.',
                'selection_schedule' => 'Portfolio assessment and credit transfer review completed within 5 business days of submission.',
                'brochure_url' => 'https://siakad.test/brochure/pmb-rpl-2026-wave1.pdf',
                'start_date' => $openStart,
                'end_date' => $openEnd,
                'start_lecture_date' => $lectureStart,
                'registration_fee' => 200000.00,
                'reregistration_fee' => 1500000.00,
                'nim_prefix' => '{YYYY}{PROGRAM_CODE}',
                'nim_sequence_length' => 4,
                'is_active' => true,
            ],
        );

        AdmissionWave::query()->updateOrCreate(
            ['code' => 'WAVE-2026-S2-1'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'name' => 'Wave 1 — Postgraduate 2026/2027',
                'wave_number' => 3,
                'degree_level' => 'S2',
                'short_summary' => 'Master degree intake tailored for working professionals and academic researchers with hybrid classes.',
                'selection_schedule' => 'Online academic interview scheduled within 7 days after document verification.',
                'brochure_url' => 'https://siakad.test/brochure/pmb-s2-2026-wave1.pdf',
                'start_date' => $openStart,
                'end_date' => $openEnd,
                'start_lecture_date' => $lectureStart,
                'registration_fee' => 350000.00,
                'reregistration_fee' => 2000000.00,
                'nim_prefix' => '{YYYY}{PROGRAM_CODE}',
                'nim_sequence_length' => 4,
                'is_active' => true,
            ],
        );

        AdmissionWave::query()->updateOrCreate(
            ['code' => 'WAVE-2026-EARLY-CLOSED'],
            [
                'academic_period_id' => $activePeriod->getKey(),
                'name' => 'Gelombang Awal — Early Bird (Tutup)',
                'wave_number' => 4,
                'degree_level' => 'D3',
                'short_summary' => 'Periode Early Bird gelombang awal telah ditutup. Calon mahasiswa dapat meninggalkan data sebagai peminat.',
                'selection_schedule' => 'Pendaftaran telah ditutup; tim PMB akan menghubungi peminat saat gelombang baru dibuka.',
                'brochure_url' => 'https://siakad.test/brochure/pmb-early-bird-2026.pdf',
                'start_date' => now()->subDays(60)->toDateString(),
                'end_date' => now()->subDays(15)->toDateString(),
                'start_lecture_date' => $lectureStart,
                'registration_fee' => 200000.00,
                'reregistration_fee' => 1500000.00,
                'nim_prefix' => '{YYYY}{PROGRAM_CODE}',
                'nim_sequence_length' => 4,
                'is_active' => true,
            ],
        );

        $studyPrograms = StudyProgram::query()->withoutUnitScope()->where('is_active', true)->get();

        foreach ($studyPrograms as $program) {
            $requiredCredits = $program->degree_level === 'S2' ? 36 : 144;
            $mandatoryCredits = $program->degree_level === 'S2' ? 27 : 120;
            $electiveCredits = $program->degree_level === 'S2' ? 9 : 24;

            $curriculum = Curriculum::query()->withoutUnitScope()->updateOrCreate(
                ['code' => sprintf('CUR-%s-2026', $program->code)],
                [
                    'study_program_id' => $program->getKey(),
                    'academic_period_id' => $activePeriod->getKey(),
                    'name' => sprintf('%s Curriculum 2026', $program->name),
                    'total_credits_required' => $requiredCredits,
                    'mandatory_credits' => $mandatoryCredits,
                    'elective_credits' => $electiveCredits,
                    'is_active' => true,
                ],
            );

            StudyProgramSetting::query()->withoutUnitScope()->updateOrCreate(
                [
                    'study_program_id' => $program->getKey(),
                    'academic_period_id' => $activePeriod->getKey(),
                ],
                [
                    'default_new_student_curriculum_id' => $curriculum->getKey(),
                ],
            );
        }
    }

    /**
     * Seed 3 realistic bilingual-friendly dynamic Information & News records managed in /admission.
     */
    private function seedAnnouncements(): void
    {
        $announcements = [
            [
                'slug' => 'wave-1-gelombang-1-registration-open',
                'title' => 'Pendaftaran Mahasiswa Baru Wave 1 / Gelombang 1 Resmi Dibuka',
                'category' => 'Schedule',
                'excerpt' => 'Pendaftaran online untuk Jalur Reguler Gelombang 1 dan Jalur Prestasi & Nilai Rapor kini resmi dibuka secara daring.',
                'content' => '<p>Penerimaan Mahasiswa Baru (PMB) <strong>Wave 1 / Gelombang 1</strong> untuk jenjang Sarjana (S1), RPL, dan Magister (S2) kini resmi dibuka secara online.</p><h3>Jalur yang Dibuka</h3><ul><li><strong>Jalur Reguler Gelombang 1</strong> — verifikasi berkas cepat dan opsi cicilan UKT.</li><li><strong>Jalur Prestasi &amp; Nilai Rapor</strong> — seleksi tanpa tes tulis dengan peluang potongan beasiswa.</li><li><strong>Jalur KIP-Kuliah</strong> — bebas biaya formulir Rp 0 dan cakupan UKT 100%.</li></ul><p>Calon mahasiswa dapat memilih program studi melalui menu <em>Jalur Pendaftaran</em> dan menyelesaikan formulir dalam beberapa menit.</p>',
                'published_at' => now()->subDays(3),
            ],
            [
                'slug' => 'kip-kuliah-and-merit-scholarship-announcement',
                'title' => 'Program Beasiswa Prestasi 50% & Jalur KIP-Kuliah Tahun Akademik 2026/2027',
                'category' => 'Scholarship',
                'excerpt' => 'Tersedia potongan biaya kuliah 50% bagi pendaftar berprestasi serta pembebasan biaya 100% melalui jalur KIP-Kuliah.',
                'content' => '<p>Kampus membuka kesempatan luas bagi calon mahasiswa berprestasi akademik maupun non-akademik serta penerima bantuan pendidikan <strong>KIP-Kuliah</strong>.</p><p>Pendaftar pada jalur <strong>KIP-Kuliah</strong> otomatis mendapatkan pembebasan biaya formulir pendaftaran (Rp 0) dan dapat langsung masuk ke Portal Pendaftar untuk melengkapi biodata dan berkas verifikasi.</p><ul><li>Potongan 50% UKT melalui Jalur Beasiswa Prestasi &amp; Nilai Rapor.</li><li>Pembebasan 100% UKT sesuai kuota KIP-Kuliah (kode pembiayaan Neo Feeder 3).</li></ul>',
                'published_at' => now()->subDays(2),
            ],
            [
                'slug' => 'applicant-portal-activation-id-pendaftar-pin-guide',
                'title' => 'Panduan Aktivasi Portal Pendaftar Menggunakan ID Pendaftar & PIN Tanggal Lahir',
                'category' => 'Information',
                'excerpt' => 'Simak langkah login Portal Pendaftar (/spmbfront/login) memakai ID Pendaftar dan PIN format ddmmyyyy setelah mengisi formulir.',
                'content' => '<p>Setelah menyelesaikan <strong>Formulir Pendaftaran</strong> online, sistem akan mengirimkan <strong>ID Pendaftar</strong> dan <strong>PIN Awal</strong> (format tanggal lahir <code>ddmmyyyy</code>) ke alamat email aktif Anda.</p><ol><li>Selesaikan pembayaran tagihan formulir melalui Midtrans Snap atau transfer bank manual (jalur gratis/KIP-K aktif otomatis).</li><li>Masuk ke Portal Pendaftar di <code>/spmbfront/login</code> memakai ID Pendaftar dan PIN.</li><li>Lengkapi biodata standar PDDikti, unggah berkas wajib, dan klik Finalisasi Data.</li></ol>',
                'published_at' => now()->subDay(),
            ],
        ];

        foreach ($announcements as $item) {
            AdmissionAnnouncement::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'is_published' => true,
                    'published_at' => $item['published_at'],
                ],
            );
        }
    }

    /**
     * Seed 5 realistic dynamic PMB FAQ entries managed in /admission.
     */
    private function seedFaqs(): void
    {
        $faqs = [
            [
                'sort_order' => 1,
                'category' => 'Registration',
                'question' => 'Bagaimana alur pendaftaran mahasiswa baru secara online?',
                'answer' => 'Buka halaman Jalur Pendaftaran, pilih jalur yang sedang dibuka, pilih program studi tujuan pada halaman detail jalur, lalu lengkapi Formulir Pendaftaran (Informasi Pribadi, Asal Sekolah, dan Pilihan Program Studi). Setelah dikirim, ID Pendaftar dan PIN awal langsung dikirim ke email Anda.',
            ],
            [
                'sort_order' => 2,
                'category' => 'Credentials',
                'question' => 'Bagaimana cara pembayaran formulir dan aktivasi login ID Pendaftar & PIN (ddmmyyyy)?',
                'answer' => 'Setelah mendaftar, Anda akan diarahkan ke halaman tagihan formulir. Lunasi biaya formulir via Midtrans Snap atau transfer manual agar login Portal Pendaftar (/spmbfront/login) terbuka otomatis. Gunakan ID Pendaftar sebagai username dan Tanggal Lahir format ddmmyyyy (contoh: 15082007) sebagai PIN awal.',
            ],
            [
                'sort_order' => 3,
                'category' => 'Payment',
                'question' => 'Apakah tersedia jalur Beasiswa Prestasi dan KIP-Kuliah gratis?',
                'answer' => 'Ya. Jalur KIP-Kuliah otomatis membebaskan biaya formulir pendaftaran (Rp 0) sehingga akun langsung aktif dan mencakup beasiswa UKT 100% setelah verifikasi. Tersedia pula Jalur Prestasi & Nilai Rapor dengan potongan UKT hingga 50%.',
            ],
            [
                'sort_order' => 4,
                'category' => 'Registration',
                'question' => 'Berkas persyaratan apa saja yang diverifikasi oleh panitia PMB?',
                'answer' => 'Pendaftar wajib mengunggah scan KTP/Kartu Pelajar (NIK 16 digit), Kartu Keluarga (KK), rapor/ijazah atau surat keterangan lulus, serta pas foto resmi pada Portal Pendaftar. Panitia PMB memverifikasi setiap berkas dan menampilkan statusnya secara real-time.',
            ],
            [
                'sort_order' => 5,
                'category' => 'Selection',
                'question' => 'Bagaimana tahapan kelulusan, daftar ulang, dan penerbitan NIM resmi?',
                'answer' => 'Setelah data difinalisasi dan diverifikasi, hasil seleksi diumumkan pada Portal Pendaftar. Pendaftar yang dinyatakan lulus menyelesaikan pembayaran dan berkas daftar ulang untuk menerima Nomor Induk Mahasiswa (NIM) resmi serta aktivasi Portal Mahasiswa.',
            ],
        ];

        foreach ($faqs as $faq) {
            AdmissionFaq::query()->updateOrCreate(
                ['sort_order' => $faq['sort_order'], 'category' => $faq['category']],
                [
                    'question' => $faq['question'],
                    'answer' => $faq['answer'],
                    'is_published' => true,
                ],
            );
        }
    }
}
