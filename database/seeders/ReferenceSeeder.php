<?php

namespace Database\Seeders;

use App\Enums\SemesterType;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefAcademicCalendar;
use App\Models\Reference\RefBuilding;
use App\Models\Reference\RefCampusLocation;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefDepartment;
use App\Models\Reference\RefExternalUniversity;
use App\Models\Reference\RefInstitution;
use App\Models\Reference\RefInstitutionContact;
use App\Models\Reference\RefStudyConcentration;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Services\Gate\WorkUnitSyncService;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds master reference tables aligned with Neo Feeder PDDikti standards.
 */
class ReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedReligions();
        $this->seedRegistrationTypes();
        $this->seedAcademicPeriods();
        $this->seedUniversityEducationLevels();
        $this->seedFacultiesAndStudyPrograms();
        $this->seedStudyConcentrations();
        $this->seedClassrooms();
        $this->seedAcademicActivities();
        $this->seedAcademicCalendars();
        SpmbEducationReferenceSeeder::seedSevimaEducationLevels();
        $this->seedDepartments();
        $this->seedCampusLocationsAndBuildings();
        $this->seedExternalUniversities();
        $this->seedInstitutionsAndContacts();
        $this->call(LectureReferenceSeeder::class);
    }

    /**
     * Seed religions aligned with Neo Feeder GetAgama.
     */
    private function seedReligions(): void
    {
        $religions = [
            ['feeder_code' => '1', 'name' => 'Islam'],
            ['feeder_code' => '2', 'name' => 'Kristen'],
            ['feeder_code' => '3', 'name' => 'Katolik'],
            ['feeder_code' => '4', 'name' => 'Hindu'],
            ['feeder_code' => '5', 'name' => 'Budha'],
            ['feeder_code' => '6', 'name' => 'Konghucu'],
            ['feeder_code' => '7', 'name' => 'Lain-lain'],
        ];

        foreach ($religions as $religion) {
            Religion::query()->updateOrCreate(
                ['feeder_code' => $religion['feeder_code']],
                ['name' => $religion['name'], 'is_active' => true],
            );
        }
    }

    /**
     * Seed registration types aligned with Neo Feeder GetJenisPendaftaran.
     */
    private function seedRegistrationTypes(): void
    {
        $types = [
            ['feeder_code' => '1', 'name' => 'Peserta didik baru'],
            ['feeder_code' => '2', 'name' => 'Pindahan'],
            ['feeder_code' => '6', 'name' => 'Lanjutan'],
            ['feeder_code' => '8', 'name' => 'Alih Jenjang'],
            ['feeder_code' => '11', 'name' => 'RPL Perolehan SKS'],
            ['feeder_code' => '12', 'name' => 'RPL Transfer SKS'],
        ];

        foreach ($types as $type) {
            RegistrationType::query()->updateOrCreate(
                ['feeder_code' => $type['feeder_code']],
                ['name' => $type['name'], 'is_active' => true],
            );
        }
    }

    /**
     * Seed default university education levels (Tingkat Pendidikan Universitas) with 70% RPL limits.
     */
    private function seedUniversityEducationLevels(): void
    {
        $levels = [
            [
                'degree_code' => 'D3',
                'degree_name' => 'Diploma 3',
                'normal_study_semesters' => 6,
                'max_study_semesters' => 10,
                'max_leave_semesters' => 2,
                'min_graduation_credits' => 108,
                'max_rpl_transfer_credits' => RefUniversityEducationLevel::calculateMaxRplCredits(108),
            ],
            [
                'degree_code' => 'S1',
                'degree_name' => 'Strata 1',
                'normal_study_semesters' => 8,
                'max_study_semesters' => 14,
                'max_leave_semesters' => 4,
                'min_graduation_credits' => 144,
                'max_rpl_transfer_credits' => RefUniversityEducationLevel::calculateMaxRplCredits(144),
            ],
            [
                'degree_code' => 'S2',
                'degree_name' => 'Strata 2',
                'normal_study_semesters' => 4,
                'max_study_semesters' => 8,
                'max_leave_semesters' => 2,
                'min_graduation_credits' => 36,
                'max_rpl_transfer_credits' => RefUniversityEducationLevel::calculateMaxRplCredits(36),
            ],
        ];

        foreach ($levels as $level) {
            RefUniversityEducationLevel::query()->updateOrCreate(
                ['degree_code' => $level['degree_code']],
                [
                    'degree_name' => $level['degree_name'],
                    'normal_study_semesters' => $level['normal_study_semesters'],
                    'max_study_semesters' => $level['max_study_semesters'],
                    'max_leave_semesters' => $level['max_leave_semesters'],
                    'min_graduation_credits' => $level['min_graduation_credits'],
                    'max_rpl_transfer_credits' => $level['max_rpl_transfer_credits'],
                ],
            );
        }
    }

    /**
     * Seed sample faculties and study programs with enriched SEVIMA higher-education metadata.
     */
    private function seedFacultiesAndStudyPrograms(): void
    {
        $establishedPeriodId = AcademicPeriod::query()->orderBy('code')->value('id');

        $engineering = Faculty::query()->updateOrCreate(
            ['code' => 'FTI'],
            [
                'name' => 'Faculty of Engineering and Informatics',
                'name_en' => 'Faculty of Engineering and Informatics',
                'short_name' => 'FTI',
                'address' => 'Gedung B Lt. 2, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0110',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/FTI/2020/001',
                'establishment_permit_date' => '2020-08-17',
                'dean_name' => 'Dr. Ir. Gunawan Pratama, M.Kom.',
                'vice_dean_1_name' => 'Dr. Rina Kusuma, M.T.',
                'vice_dean_2_name' => 'Ahmad Fauzan, M.Kom.',
                'vice_dean_3_name' => 'Siti Nurhaliza, M.Cs.',
                'vice_dean_4_name' => null,
                'vision' => '<p>Menjadi fakultas rekayasa dan informatika unggul yang berdaya saing internasional berbasis inovasi teknologi.</p>',
                'mission' => '<ol><li>Menyelenggarakan pendidikan tinggi bidang teknik dan informatika berstandar mutu nasional dan global.</li><li>Mengembangkan riset terapan dan hilirisasi teknologi digital untuk masyarakat dan industri.</li></ol>',
                'is_active' => true,
            ],
        );

        $economics = Faculty::query()->updateOrCreate(
            ['code' => 'FEB'],
            [
                'name' => 'Faculty of Economics and Business',
                'name_en' => 'Faculty of Economics and Business',
                'short_name' => 'FEB',
                'address' => 'Gedung C Lt. 1, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0120',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/FEB/2020/002',
                'establishment_permit_date' => '2020-08-17',
                'dean_name' => 'Prof. Dr. Suryadi Wibowo, M.M.',
                'vice_dean_1_name' => 'Dr. Lestari Handayani, M.Ak.',
                'vice_dean_2_name' => 'Dedi Kurniawan, M.M.',
                'vice_dean_3_name' => 'Nadia Putri, M.Si.',
                'vice_dean_4_name' => null,
                'vision' => '<p>Menjadi fakultas ekonomi dan bisnis terkemuka dalam mencetak pemimpin bisnis beretika dan adaptif di era digital.</p>',
                'mission' => '<ol><li>Menyelenggarakan pendidikan manajemen dan akuntansi yang relevan dengan praktik bisnis modern.</li><li>Mendorong penelitian ekonomi berkelanjutan serta kemitraan strategis bersama dunia usaha.</li></ol>',
                'is_active' => true,
            ],
        );

        $programs = [
            [
                'faculty_id' => $engineering->id,
                'code' => 'IF',
                'name' => 'Informatics',
                'name_en' => 'Informatics',
                'short_name' => 'S1 IF',
                'slug' => 'informatics-s1',
                'degree_level' => 'S1',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/PRODI/IF/2020/01',
                'establishment_permit_date' => '2020-08-17',
                'degree_title' => 'Sarjana Komputer',
                'degree_short_title' => 'S.Kom.',
                'degree_title_en' => 'Bachelor of Computer Science',
                'degree_short_title_en' => 'B.Comp.Sc.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'min_graduation_credits' => 144,
                'min_graduation_gpa' => 2.00,
                'is_thesis_required' => true,
                'thesis_type' => 'Skripsi',
                'max_thesis_supervisors' => 2,
                'max_thesis_examiners' => 3,
                'previous_ips_period_mode' => 'active_period',
                'has_custom_grading_scale' => false,
                'head_of_program_name' => 'Dr. Andi Wijaya, M.Kom.',
                'secretary_of_program_name' => 'Budi Hartono, M.T.',
                'accreditation' => 'Unggul',
                'accreditation_agency' => 'LAM INFOKOM',
                'accreditation_rank' => 'Unggul',
                'accreditation_score' => '372',
                'accreditation_decree_number' => 'SK/LAM-INFOKOM/2024/101',
                'accreditation_decree_date' => '2024-06-01',
                'accreditation_valid_from' => '2024-06-01',
                'accreditation_valid_until' => '2029-06-01',
                'address' => 'Gedung B Lt. 3, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0111',
                'email' => 'if@siakad.test',
                'website' => 'https://if.siakad.test',
                'learning_system' => 'Regular Full-Time & Blended Learning',
                'short_career_summary' => 'Software Engineer, AI/ML Specialist, Cloud Architect, Full-Stack Developer, Data Engineer.',
                'description' => '<p>The Bachelor of Informatics program equips students with strong foundations in algorithms, software engineering, artificial intelligence, distributed cloud systems, and cybersecurity, combining theoretical rigor with hands-on industry capstone projects.</p>',
                'vision' => '<p>Menjadi program studi informatika unggul dalam rekayasa perangkat lunak dan kecerdasan buatan di tingkat nasional.</p>',
                'mission' => '<ol><li>Menyelenggarakan kurikulum informatika berbasis proyek dan standar industri global.</li><li>Menghasilkan publikasi ilmiah dan produk perangkat lunak inovatif.</li></ol>',
                'competencies' => '<p>Penguasaan rekayasa perangkat lunak, kecerdasan buatan, komputasi awan, dan keamanan siber.</p>',
                'learning_outcomes' => '<p>Lulusan mampu merancang, membangun, menguji, dan mengelola sistem perangkat lunak berskala enterprise secara profesional.</p>',
                'curriculum_overview' => "Year 1: Algorithms & Programming, Discrete Mathematics, Computer Organization, Web Foundations.\nYear 2: Data Structures, Database Systems, Operating Systems, Software Engineering.\nYear 3: Artificial Intelligence, Machine Learning, Cloud Computing, Information Security.\nYear 4: Industrial Internship, Capstone Software Project, and Undergraduate Thesis (144 SKS total).",
                'career_prospects' => "Graduates are prepared for high-impact roles including Software Engineer, Backend/Frontend Architect, Data Scientist, Machine Learning Engineer, DevOps Engineer, and Technology Founder across global tech enterprises and startups.",
                'admission_requirements' => "1. High school / SMK / MA diploma or equivalent (all majors welcome).\n2. Valid 16-digit National ID (NIK) and Family Card (KK).\n3. Recent passport photo and academic transcript / report card.\n4. Completion of online registration form and document verification.",
                'tuition_overview' => "Registration Form Fee: Rp250.000 (Waived for KIP-K Track).\nRe-Registration Fee: Rp1.500.000.\nSemester Tuition (UKT): Rp4.000.000 / semester.\nMerit Scholarship (50% discount) and KIP-Kuliah (100% full waiver) are available for eligible applicants.",
                'is_featured' => true,
            ],
            [
                'faculty_id' => $engineering->id,
                'code' => 'SI',
                'name' => 'Information Systems',
                'name_en' => 'Information Systems',
                'short_name' => 'S1 SI',
                'slug' => 'information-systems-s1',
                'degree_level' => 'S1',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/PRODI/SI/2020/02',
                'establishment_permit_date' => '2020-08-17',
                'degree_title' => 'Sarjana Komputer',
                'degree_short_title' => 'S.Kom.',
                'degree_title_en' => 'Bachelor of Information Systems',
                'degree_short_title_en' => 'B.I.S.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'min_graduation_credits' => 144,
                'min_graduation_gpa' => 2.00,
                'is_thesis_required' => true,
                'thesis_type' => 'Skripsi',
                'max_thesis_supervisors' => 2,
                'max_thesis_examiners' => 3,
                'previous_ips_period_mode' => 'active_period',
                'has_custom_grading_scale' => false,
                'head_of_program_name' => 'Dr. Maya Sari, M.Kom.',
                'secretary_of_program_name' => 'Rizky Ramadhan, M.S.I.',
                'accreditation' => 'Baik Sekali',
                'accreditation_agency' => 'LAM INFOKOM',
                'accreditation_rank' => 'Baik Sekali',
                'accreditation_score' => '352',
                'accreditation_decree_number' => 'SK/LAM-INFOKOM/2024/102',
                'accreditation_decree_date' => '2024-07-01',
                'accreditation_valid_from' => '2024-07-01',
                'accreditation_valid_until' => '2029-07-01',
                'address' => 'Gedung B Lt. 3, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0112',
                'email' => 'si@siakad.test',
                'website' => 'https://si.siakad.test',
                'learning_system' => 'Regular Full-Time & Blended Learning',
                'short_career_summary' => 'Business Analyst, ERP Consultant, Product Manager, UI/UX Designer, IT Governance Auditor.',
                'description' => '<p>The Bachelor of Information Systems bridges modern business strategy and enterprise technology, training students to design digital workflows, ERP integrations, data analytics dashboards, and user-centered digital products.</p>',
                'vision' => '<p>Menjadi program studi sistem informasi unggul dalam transformasi digital dan tata kelola teknologi informasi.</p>',
                'mission' => '<ol><li>Menyelenggarakan pembelajaran analisis bisnis dan sistem informasi enterprise.</li><li>Mengembangkan solusi digital bagi UMKM dan organisasi publik.</li></ol>',
                'competencies' => '<p>Analisis proses bisnis, implementasi ERP, tata kelola TI, dan analitika data bisnis.</p>',
                'learning_outcomes' => '<p>Lulusan mampu mengintegrasikan solusi sistem informasi guna meningkatkan daya saing organisasi.</p>',
                'curriculum_overview' => "Year 1: Introduction to Information Systems, Business Process Modeling, Programming Essentials.\nYear 2: Enterprise Database Design, Systems Analysis & Design, UI/UX Research.\nYear 3: ERP Implementation, Business Intelligence, IT Governance & Risk Management.\nYear 4: Enterprise Internship, Digital Transformation Capstone, and Undergraduate Thesis (144 SKS total).",
                'career_prospects' => "Graduates excel as Systems Analysts, IT Consultants, Product Managers, Business Intelligence Analysts, Enterprise Architects, and Digital Transformation Specialists.",
                'admission_requirements' => "1. High school / SMK / MA diploma or equivalent.\n2. Valid 16-digit National ID (NIK) and Family Card (KK).\n3. Academic report cards or graduation certificate.\n4. Complete online profile and upload required verification documents.",
                'tuition_overview' => "Registration Form Fee: Rp250.000 (Waived for KIP-K Track).\nRe-Registration Fee: Rp1.500.000.\nSemester Tuition (UKT): Rp4.000.000 / semester.\nFlexible split-installment plans and institutional scholarships available.",
                'is_featured' => true,
            ],
            [
                'faculty_id' => $economics->id,
                'code' => 'MN',
                'name' => 'Management',
                'name_en' => 'Management',
                'short_name' => 'S1 MN',
                'slug' => 'management-s1',
                'degree_level' => 'S1',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/PRODI/MN/2020/03',
                'establishment_permit_date' => '2020-08-17',
                'degree_title' => 'Sarjana Manajemen',
                'degree_short_title' => 'S.M.',
                'degree_title_en' => 'Bachelor of Management',
                'degree_short_title_en' => 'B.Mgmt.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'min_graduation_credits' => 144,
                'min_graduation_gpa' => 2.00,
                'is_thesis_required' => true,
                'thesis_type' => 'Skripsi',
                'max_thesis_supervisors' => 2,
                'max_thesis_examiners' => 3,
                'previous_ips_period_mode' => 'active_period',
                'has_custom_grading_scale' => false,
                'head_of_program_name' => 'Dr. Hendra Kusuma, M.M.',
                'secretary_of_program_name' => 'Intan Permata, M.B.A.',
                'accreditation' => 'Unggul',
                'accreditation_agency' => 'LAMEMBA',
                'accreditation_rank' => 'Unggul',
                'accreditation_score' => '368',
                'accreditation_decree_number' => 'SK/LAMEMBA/2024/201',
                'accreditation_decree_date' => '2024-05-15',
                'accreditation_valid_from' => '2024-05-15',
                'accreditation_valid_until' => '2029-05-15',
                'address' => 'Gedung C Lt. 2, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0121',
                'email' => 'mn@siakad.test',
                'website' => 'https://mn.siakad.test',
                'learning_system' => 'Regular Full-Time & Executive Hybrid',
                'short_career_summary' => 'Operations Manager, Digital Marketing Strategist, Financial Analyst, Business Development Lead.',
                'description' => '<p>The Bachelor of Management program cultivates ethical, data-driven business leaders with concentrations in Strategic Marketing, Corporate Finance, Human Capital, and Digital Entrepreneurship.</p>',
                'vision' => '<p>Menjadi program studi manajemen unggul dalam kewirausahaan digital dan tata kelola bisnis berkelanjutan.</p>',
                'mission' => '<ol><li>Menyelenggarakan pendidikan manajemen strategis berbasis studi kasus industri.</li><li>Membina ekosistem inkubasi bisnis mahasiswa dan riset manajemen terapan.</li></ol>',
                'competencies' => '<p>Manajemen pemasaran digital, keuangan korporasi, sumber daya manusia, dan kewirausahaan.</p>',
                'learning_outcomes' => '<p>Lulusan mampu mengambil keputusan manajerial berbasis data serta memimpin organisasi secara etis.</p>',
                'curriculum_overview' => "Year 1: Principles of Management, Microeconomics, Business Mathematics, Accounting Basics.\nYear 2: Financial Management, Marketing Strategy, Organizational Behavior, Operations.\nYear 3: Digital Business Analytics, Investment Portfolio, Strategic Leadership.\nYear 4: Corporate Internship, Business Incubation Project, and Undergraduate Thesis (144 SKS total).",
                'career_prospects' => "Career pathways include Management Trainee, Brand & Growth Manager, Financial Planner, Supply Chain Coordinator, HR Business Partner, and Startup Entrepreneur.",
                'admission_requirements' => "1. High school / SMK / MA graduate.\n2. Valid 16-digit National ID (NIK) and Family Card (KK).\n3. Verified registration documents submitted through the PMB portal.",
                'tuition_overview' => "Registration Form Fee: Rp250.000 (Waived for KIP-K Track).\nRe-Registration Fee: Rp1.500.000.\nSemester Tuition (UKT): Rp4.000.000 / semester.",
                'is_featured' => true,
            ],
            [
                'faculty_id' => $economics->id,
                'code' => 'AK',
                'name' => 'Accounting',
                'name_en' => 'Accounting',
                'short_name' => 'S1 AK',
                'slug' => 'accounting-s1',
                'degree_level' => 'S1',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/PRODI/AK/2020/04',
                'establishment_permit_date' => '2020-08-17',
                'degree_title' => 'Sarjana Akuntansi',
                'degree_short_title' => 'S.Ak.',
                'degree_title_en' => 'Bachelor of Accounting',
                'degree_short_title_en' => 'B.Acc.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'min_graduation_credits' => 144,
                'min_graduation_gpa' => 2.00,
                'is_thesis_required' => true,
                'thesis_type' => 'Skripsi',
                'max_thesis_supervisors' => 2,
                'max_thesis_examiners' => 3,
                'previous_ips_period_mode' => 'active_period',
                'has_custom_grading_scale' => false,
                'head_of_program_name' => 'Dr. Ratna Dewi, M.Ak., Ak.',
                'secretary_of_program_name' => 'Fajar Nugroho, M.Ak.',
                'accreditation' => 'Baik Sekali',
                'accreditation_agency' => 'LAMEMBA',
                'accreditation_rank' => 'Baik Sekali',
                'accreditation_score' => '346',
                'accreditation_decree_number' => 'SK/LAMEMBA/2024/202',
                'accreditation_decree_date' => '2024-06-20',
                'accreditation_valid_from' => '2024-06-20',
                'accreditation_valid_until' => '2029-06-20',
                'address' => 'Gedung C Lt. 2, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0122',
                'email' => 'ak@siakad.test',
                'website' => 'https://ak.siakad.test',
                'learning_system' => 'Regular Full-Time & Blended Learning',
                'short_career_summary' => 'Public Accountant, Tax Consultant, Internal Auditor, Financial Controller, Forensic Accountant.',
                'description' => '<p>The Bachelor of Accounting prepares graduates with deep mastery of IFRS/PSAK financial reporting, taxation compliance, digital auditing, and managerial decision analytics.</p>',
                'vision' => '<p>Menjadi program studi akuntansi unggul dalam pelaporan keuangan digital, perpajakan, dan audit modern.</p>',
                'mission' => '<ol><li>Menyelenggarakan pendidikan akuntansi sesuai standar PSAK/IFRS dan etika profesi.</li><li>Mengembangkan laboratorium akuntansi digital dan perpajakan terapan.</li></ol>',
                'competencies' => '<p>Pelaporan keuangan berbasis PSAK/IFRS, perpajakan, audit berbasis teknologi, dan akuntansi manajemen.</p>',
                'learning_outcomes' => '<p>Lulusan mampu menyusun laporan keuangan, melaksanakan audit, dan memberikan advisori perpajakan secara akuntabel.</p>',
                'curriculum_overview' => "Year 1: Introductory Accounting, Business Law, Statistics, Microeconomics.\nYear 2: Intermediate Financial Accounting, Cost Accounting, Taxation I & II.\nYear 3: Auditing & Assurance, Accounting Information Systems, Public Sector Accounting.\nYear 4: Audit Firm Internship, Financial Reporting Capstone, and Undergraduate Thesis (144 SKS total).",
                'career_prospects' => "Graduates pursue careers as External/Internal Auditors, Corporate Accountants, Tax Specialists, Risk Compliance Officers, and Financial Controllers.",
                'admission_requirements' => "1. High school / SMK / MA diploma or equivalent.\n2. Valid 16-digit National ID (NIK) and Family Card (KK).\n3. Submission of required registration documents online.",
                'tuition_overview' => "Registration Form Fee: Rp250.000 (Waived for KIP-K Track).\nRe-Registration Fee: Rp1.500.000.\nSemester Tuition (UKT): Rp4.000.000 / semester.",
                'is_featured' => true,
            ],
            [
                'faculty_id' => $engineering->id,
                'code' => 'MIF',
                'name' => 'Master of Informatics',
                'name_en' => 'Master of Informatics',
                'short_name' => 'S2 MIF',
                'slug' => 'master-of-informatics-s2',
                'degree_level' => 'S2',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/PRODI/MIF/2021/05',
                'establishment_permit_date' => '2021-09-01',
                'degree_title' => 'Magister Komputer',
                'degree_short_title' => 'M.Kom.',
                'degree_title_en' => 'Master of Computer Science',
                'degree_short_title_en' => 'M.Comp.Sc.',
                'study_duration' => '2 Years (4 Semesters)',
                'total_credits' => 36,
                'min_graduation_credits' => 36,
                'min_graduation_gpa' => 3.00,
                'is_thesis_required' => true,
                'thesis_type' => 'Tesis',
                'max_thesis_supervisors' => 2,
                'max_thesis_examiners' => 3,
                'previous_ips_period_mode' => 'active_period',
                'has_custom_grading_scale' => false,
                'head_of_program_name' => 'Prof. Dr. Ir. Bambang Setiawan, M.Sc.',
                'secretary_of_program_name' => 'Dr. Wahyu Hidayat, M.Kom.',
                'accreditation' => 'Unggul',
                'accreditation_agency' => 'LAM INFOKOM',
                'accreditation_rank' => 'Unggul',
                'accreditation_score' => '375',
                'accreditation_decree_number' => 'SK/LAM-INFOKOM/2024/105',
                'accreditation_decree_date' => '2024-08-01',
                'accreditation_valid_from' => '2024-08-01',
                'accreditation_valid_until' => '2029-08-01',
                'address' => 'Gedung Pascasarjana Lt. 2, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0115',
                'email' => 'mif@siakad.test',
                'website' => 'https://mif.siakad.test',
                'learning_system' => 'Executive Weekend & Hybrid Research',
                'short_career_summary' => 'Principal Engineer, AI Research Lead, Chief Technology Officer, University Lecturer.',
                'description' => '<p>The Master of Informatics program advances applied computing research in enterprise AI, cybersecurity governance, large-scale data engineering, and intelligent systems architecture for working professionals and researchers.</p>',
                'vision' => '<p>Menjadi program magister informatika rujukan dalam riset kecerdasan buatan dan arsitektur sistem cerdas.</p>',
                'mission' => '<ol><li>Menyelenggarakan riset pascasarjana multidisiplin berdampak internasional.</li><li>Menghasilkan pemimpin teknologi dan peneliti unggul.</li></ol>',
                'competencies' => '<p>Riset komputasi lanjut, deep learning terapan, keamanan sistem terdistribusi, dan arsitektur enterprise.</p>',
                'learning_outcomes' => '<p>Lulusan mampu merumuskan pendekatan riset komputasi mutakhir dan mempublikasikan karya ilmiah bereputasi.</p>',
                'curriculum_overview' => "Semester 1: Advanced Algorithms, Research Methodology in Computing, Enterprise Architecture.\nSemester 2: Applied Deep Learning, Distributed Cloud Security, Data Science Seminar.\nSemester 3: Publication Workshop & Thesis Proposal Defense.\nSemester 4: Master Thesis & Peer-Reviewed Publication (36 SKS total).",
                'career_prospects' => "Graduates advance into Principal Architect, Head of Engineering, AI/Data Research Scientist, IT Director, and Academic Faculty roles.",
                'admission_requirements' => "1. Accredited Bachelor (S1/D4) degree in Computing, Engineering, or quantitative fields.\n2. Valid 16-digit National ID (NIK) and undergraduate diploma/transcript (min. GPA 2.75).\n3. Research interest statement and online selection interview.",
                'tuition_overview' => "Registration Form Fee: Rp350.000.\nRe-Registration Fee: Rp2.000.000.\nSemester Tuition (UKT): Rp7.500.000 / semester (installment options available).",
                'is_featured' => true,
            ],
            [
                'faculty_id' => $economics->id,
                'code' => 'MM',
                'name' => 'Master of Management',
                'name_en' => 'Master of Management',
                'short_name' => 'S2 MM',
                'slug' => 'master-of-management-s2',
                'degree_level' => 'S2',
                'established_period_id' => $establishedPeriodId,
                'establishment_permit_number' => 'SK/PRODI/MM/2021/06',
                'establishment_permit_date' => '2021-09-01',
                'degree_title' => 'Magister Manajemen',
                'degree_short_title' => 'M.M.',
                'degree_title_en' => 'Master of Management',
                'degree_short_title_en' => 'M.M.',
                'study_duration' => '2 Years (4 Semesters)',
                'total_credits' => 36,
                'min_graduation_credits' => 36,
                'min_graduation_gpa' => 3.00,
                'is_thesis_required' => true,
                'thesis_type' => 'Tesis',
                'max_thesis_supervisors' => 2,
                'max_thesis_examiners' => 3,
                'previous_ips_period_mode' => 'active_period',
                'has_custom_grading_scale' => false,
                'head_of_program_name' => 'Dr. Agus Santoso, M.M.',
                'secretary_of_program_name' => 'Dr. Dian Kartika, M.M.',
                'accreditation' => 'Baik Sekali',
                'accreditation_agency' => 'LAMEMBA',
                'accreditation_rank' => 'Baik Sekali',
                'accreditation_score' => '355',
                'accreditation_decree_number' => 'SK/LAMEMBA/2024/206',
                'accreditation_decree_date' => '2024-08-15',
                'accreditation_valid_from' => '2024-08-15',
                'accreditation_valid_until' => '2029-08-15',
                'address' => 'Gedung Pascasarjana Lt. 3, Jl. Pendidikan Tinggi No. 1, Jakarta',
                'phone' => '(021) 555-0125',
                'email' => 'mm@siakad.test',
                'website' => 'https://mm.siakad.test',
                'learning_system' => 'Executive Evening & Hybrid Learning',
                'short_career_summary' => 'Executive Director, Strategy Consultant, Corporate Finance VP, Chief Operating Officer.',
                'description' => '<p>The Master of Management program develops executive decision-makers capable of steering corporate transformation, sustainable finance, and global market expansion.</p>',
                'vision' => '<p>Menjadi program magister manajemen terdepan dalam kepemimpinan strategis dan transformasi bisnis.</p>',
                'mission' => '<ol><li>Menyelenggarakan pendidikan eksekutif berbasis analitika dan praktik global.</li><li>Membangun jejaring riset strategis bersama pemimpin industri.</li></ol>',
                'competencies' => '<p>Strategi korporasi, keuangan berkelanjutan, kepemimpinan transformasional, dan pemasaran global.</p>',
                'learning_outcomes' => '<p>Lulusan mampu merancang strategi pertumbuhan jangka panjang dan mengelola perubahan organisasi kompleks.</p>',
                'curriculum_overview' => "Semester 1: Managerial Economics, Strategic Corporate Finance, Leadership & Ethics.\nSemester 2: Digital Transformation Strategy, Global Marketing, Business Research Methods.\nSemester 3: Executive Capstone Consultancy & Thesis Proposal.\nSemester 4: Master Thesis Defense (36 SKS total).",
                'career_prospects' => "Graduates lead organizations as General Managers, Management Consultants, Investment Directors, and C-Suite Executives.",
                'admission_requirements' => "1. Accredited Bachelor (S1/D4) degree from any discipline.\n2. Valid 16-digit National ID (NIK), undergraduate diploma, and academic transcript.\n3. Online selection interview with graduate faculty.",
                'tuition_overview' => "Registration Form Fee: Rp350.000.\nRe-Registration Fee: Rp2.000.000.\nSemester Tuition (UKT): Rp7.500.000 / semester.",
                'is_featured' => true,
            ],
        ];

        foreach ($programs as $program) {
            StudyProgram::query()->withoutUnitScope()->updateOrCreate(
                ['code' => $program['code']],
                [
                    'faculty_id' => $program['faculty_id'],
                    'name' => $program['name'],
                    'name_en' => $program['name_en'],
                    'short_name' => $program['short_name'],
                    'slug' => $program['slug'],
                    'degree_level' => $program['degree_level'],
                    'established_period_id' => $program['established_period_id'],
                    'establishment_permit_number' => $program['establishment_permit_number'],
                    'establishment_permit_date' => $program['establishment_permit_date'],
                    'degree_title' => $program['degree_title'],
                    'degree_short_title' => $program['degree_short_title'],
                    'degree_title_en' => $program['degree_title_en'],
                    'degree_short_title_en' => $program['degree_short_title_en'],
                    'study_duration' => $program['study_duration'],
                    'total_credits' => $program['total_credits'],
                    'min_graduation_credits' => $program['min_graduation_credits'],
                    'min_graduation_gpa' => $program['min_graduation_gpa'],
                    'is_thesis_required' => $program['is_thesis_required'],
                    'thesis_type' => $program['thesis_type'],
                    'max_thesis_supervisors' => $program['max_thesis_supervisors'],
                    'max_thesis_examiners' => $program['max_thesis_examiners'],
                    'previous_ips_period_mode' => $program['previous_ips_period_mode'],
                    'has_custom_grading_scale' => $program['has_custom_grading_scale'],
                    'head_of_program_name' => $program['head_of_program_name'],
                    'secretary_of_program_name' => $program['secretary_of_program_name'],
                    'accreditation' => $program['accreditation'],
                    'accreditation_agency' => $program['accreditation_agency'],
                    'accreditation_rank' => $program['accreditation_rank'],
                    'accreditation_score' => $program['accreditation_score'],
                    'accreditation_decree_number' => $program['accreditation_decree_number'],
                    'accreditation_decree_date' => $program['accreditation_decree_date'],
                    'accreditation_valid_from' => $program['accreditation_valid_from'],
                    'accreditation_valid_until' => $program['accreditation_valid_until'],
                    'address' => $program['address'],
                    'phone' => $program['phone'],
                    'email' => $program['email'],
                    'website' => $program['website'],
                    'learning_system' => $program['learning_system'],
                    'short_career_summary' => $program['short_career_summary'],
                    'description' => $program['description'],
                    'vision' => $program['vision'],
                    'mission' => $program['mission'],
                    'competencies' => $program['competencies'],
                    'learning_outcomes' => $program['learning_outcomes'],
                    'curriculum_overview' => $program['curriculum_overview'],
                    'career_prospects' => $program['career_prospects'],
                    'admission_requirements' => $program['admission_requirements'],
                    'tuition_overview' => $program['tuition_overview'],
                    'is_featured' => $program['is_featured'],
                    'is_active' => true,
                    'is_active_in_spmb' => true,
                    'is_lptk_registered' => false,
                ],
            );
        }
    }

    /**
     * Seed default study program concentrations (Konsentrasi) idempotently.
     */
    private function seedStudyConcentrations(): void
    {
        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->whereIn('code', ['IF', 'MN'])
            ->get()
            ->keyBy('code');

        $concentrations = [
            [
                'program_code' => 'IF',
                'code' => 'AI',
                'name' => 'Kecerdasan Buatan & Sains Data',
                'name_en' => 'Artificial Intelligence & Data Science',
            ],
            [
                'program_code' => 'IF',
                'code' => 'SE',
                'name' => 'Rekayasa Perangkat Lunak',
                'name_en' => 'Software Engineering',
            ],
            [
                'program_code' => 'MN',
                'code' => 'MK',
                'name' => 'Manajemen Pemasaran Digital',
                'name_en' => 'Digital Marketing Management',
            ],
            [
                'program_code' => 'MN',
                'code' => 'FN',
                'name' => 'Manajemen Keuangan Korporasi',
                'name_en' => 'Corporate Financial Management',
            ],
        ];

        foreach ($concentrations as $concentration) {
            $program = $programs->get($concentration['program_code']);

            if (! $program instanceof StudyProgram) {
                continue;
            }

            RefStudyConcentration::query()->updateOrCreate(
                [
                    'ref_study_program_id' => $program->getKey(),
                    'code' => $concentration['code'],
                ],
                [
                    'name' => $concentration['name'],
                    'name_en' => $concentration['name_en'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed sample campus classrooms (Ruang Kuliah / ms-ruang) linked to work units idempotently.
     */
    private function seedClassrooms(): void
    {
        app(WorkUnitSyncService::class)->sync();

        $units = RefWorkUnit::query()->get()->keyBy('code');
        $rootUnitId = RefWorkUnit::query()->orderBy('sort_order')->value('id');

        $classrooms = [
            [
                'code' => 'R101',
                'name' => 'Ruang Kuliah 101',
                'unit_code' => 'FTI',
                'location' => 'Gedung B Lantai 1',
                'capacity' => 40,
                'is_active' => true,
            ],
            [
                'code' => 'R102',
                'name' => 'Ruang Kuliah 102',
                'unit_code' => 'FEB',
                'location' => 'Gedung C Lantai 1',
                'capacity' => 45,
                'is_active' => true,
            ],
            [
                'code' => 'LAB-IF1',
                'name' => 'Laboratorium Komputer Informatika 1',
                'unit_code' => 'IF',
                'location' => 'Gedung B Lantai 3',
                'capacity' => 35,
                'is_active' => true,
            ],
            [
                'code' => 'AUD-01',
                'name' => 'Auditorium Utama',
                'unit_code' => null,
                'location' => 'Gedung Rektorat Lantai 2',
                'capacity' => 250,
                'is_active' => true,
            ],
        ];

        foreach ($classrooms as $classroom) {
            $workUnitId = $classroom['unit_code'] !== null
                ? ($units->get($classroom['unit_code'])?->getKey() ?? $rootUnitId)
                : $rootUnitId;

            RefClassroom::query()->updateOrCreate(
                ['code' => $classroom['code']],
                [
                    'ref_work_unit_id' => $workUnitId,
                    'name' => $classroom['name'],
                    'location' => $classroom['location'],
                    'capacity' => $classroom['capacity'],
                    'is_active' => $classroom['is_active'],
                ],
            );
        }
    }

    /**
     * Seed default SEVIMA academic activities (Kegiatan Akademik / ms-kegiatan) idempotently.
     */
    private function seedAcademicActivities(): void
    {
        $activities = [
            ['code' => '01', 'name' => 'KKN', 'background_color' => '#FF0080'],
            ['code' => '02', 'name' => 'PKL', 'background_color' => '#ACA253'],
            ['code' => '03', 'name' => 'Workshop', 'background_color' => null],
            ['code' => '14', 'name' => 'Perkuliahan', 'background_color' => '#FF8000'],
            ['code' => '16', 'name' => 'Yudisium', 'background_color' => '#AA00AA'],
            ['code' => '17', 'name' => 'Wisuda', 'background_color' => '#8080FF'],
            ['code' => '18', 'name' => 'Libur Akademik', 'background_color' => '#800000'],
        ];

        foreach ($activities as $activity) {
            RefAcademicActivity::query()->updateOrCreate(
                ['code' => $activity['code']],
                [
                    'name' => $activity['name'],
                    'background_color' => $activity['background_color'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed sample academic calendar entries (Kalender Akademik / ms-kalender) idempotently.
     */
    private function seedAcademicCalendars(): void
    {
        $periods = AcademicPeriod::query()->whereIn('code', ['20261', '20252'])->get()->keyBy('code');
        $activities = RefAcademicActivity::query()->whereIn('code', ['01', '14', '16', '17', '18'])->get()->keyBy('code');

        $entries = [
            [
                'period_code' => '20261',
                'activity_code' => '14',
                'start_date' => '2026-09-07',
                'end_date' => '2026-12-18',
                'notes' => 'Perkuliahan efektif Semester Ganjil 2026/2027 (16 pertemuan).',
                'is_active' => true,
            ],
            [
                'period_code' => '20261',
                'activity_code' => '18',
                'start_date' => '2026-12-21',
                'end_date' => '2027-01-03',
                'notes' => 'Libur akhir tahun dan persiapan Ujian Akhir Semester.',
                'is_active' => true,
            ],
            [
                'period_code' => '20261',
                'activity_code' => '16',
                'start_date' => '2027-01-25',
                'end_date' => '2027-01-29',
                'notes' => 'Yudisium kelulusan Semester Ganjil 2026/2027.',
                'is_active' => true,
            ],
            [
                'period_code' => '20252',
                'activity_code' => '01',
                'start_date' => '2026-07-06',
                'end_date' => '2026-08-14',
                'notes' => 'Kuliah Kerja Nyata (KKN) Tematik Semester Genap 2025/2026.',
                'is_active' => true,
            ],
            [
                'period_code' => '20252',
                'activity_code' => '17',
                'start_date' => '2026-08-29',
                'end_date' => '2026-08-30',
                'notes' => 'Wisuda Sarjana dan Pascasarjana periode Genap 2025/2026.',
                'is_active' => true,
            ],
        ];

        foreach ($entries as $entry) {
            $period = $periods->get($entry['period_code']);
            $activity = $activities->get($entry['activity_code']);

            if (! $period instanceof AcademicPeriod || ! $activity instanceof RefAcademicActivity) {
                continue;
            }

            $existing = RefAcademicCalendar::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->where('ref_academic_activity_id', $activity->getKey())
                ->whereDate('start_date', $entry['start_date'])
                ->first();

            $attributes = [
                'ref_academic_period_id' => $period->getKey(),
                'ref_academic_activity_id' => $activity->getKey(),
                'start_date' => $entry['start_date'],
                'end_date' => $entry['end_date'],
                'notes' => $entry['notes'],
                'is_active' => $entry['is_active'],
            ];

            if ($existing instanceof RefAcademicCalendar) {
                $existing->fill($attributes);
                $existing->save();
            } else {
                RefAcademicCalendar::query()->create($attributes);
            }
        }
    }

    /**
     * Seed sample faculty departments (Jurusan / list-jurusan) idempotently.
     */
    private function seedDepartments(): void
    {
        $faculties = Faculty::query()->whereIn('code', ['FTI', 'FEB'])->get()->keyBy('code');
        $periodId = AcademicPeriod::query()->where('code', '20251')->value('id');

        $departments = [
            [
                'faculty_code' => 'FTI',
                'code' => 'JUR-TI',
                'name' => 'Jurusan Teknologi Informasi',
                'name_en' => 'Department of Information Technology',
                'short_name' => 'JTI',
                'address' => 'Gedung B Lantai 2, Kampus Utama',
                'phone' => '(021) 555-0141',
                'establishment_permit_number' => 'SK/FTI/2018/010',
                'establishment_permit_date' => '2018-07-01',
                'head_of_department_name' => 'Dr. Andi Wijaya, M.Kom.',
                'secretary_of_department_name' => 'Rina Kusuma, M.T.',
            ],
            [
                'faculty_code' => 'FEB',
                'code' => 'JUR-MB',
                'name' => 'Jurusan Manajemen dan Bisnis',
                'name_en' => 'Department of Management and Business',
                'short_name' => 'JMB',
                'address' => 'Gedung C Lantai 2, Kampus Timur',
                'phone' => '(021) 555-0151',
                'establishment_permit_number' => 'SK/FEB/2018/012',
                'establishment_permit_date' => '2018-07-15',
                'head_of_department_name' => 'Dr. Siti Rahmawati, M.M.',
                'secretary_of_department_name' => 'Budi Santoso, S.E., M.B.A.',
            ],
        ];

        foreach ($departments as $department) {
            $faculty = $faculties->get($department['faculty_code']);

            if (! $faculty instanceof Faculty) {
                continue;
            }

            RefDepartment::query()->updateOrCreate(
                ['code' => $department['code']],
                [
                    'ref_faculty_id' => $faculty->getKey(),
                    'name' => $department['name'],
                    'name_en' => $department['name_en'],
                    'short_name' => $department['short_name'],
                    'address' => $department['address'],
                    'phone' => $department['phone'],
                    'established_period_id' => $periodId,
                    'establishment_permit_number' => $department['establishment_permit_number'],
                    'establishment_permit_date' => $department['establishment_permit_date'],
                    'head_of_department_name' => $department['head_of_department_name'],
                    'secretary_of_department_name' => $department['secretary_of_department_name'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed default campus locations (Lokasi Kampus / ms-kampus) and campus buildings
     * (Gedung Kampus / list-gedung) idempotently.
     */
    private function seedCampusLocationsAndBuildings(): void
    {
        $locations = [
            [
                'code' => 'KMP-01',
                'name' => 'Kampus Utama',
                'address' => 'Jl. Pendidikan Tinggi No. 1, Kawasan Pusat Akademik',
                'phone' => '(021) 555-0100',
            ],
            [
                'code' => 'KMP-02',
                'name' => 'Kampus Timur',
                'address' => 'Jl. Sains dan Inovasi No. 88, Kawasan Kampus Timur',
                'phone' => '(021) 555-0200',
            ],
        ];

        $seededLocations = [];

        foreach ($locations as $location) {
            $seededLocations[$location['code']] = RefCampusLocation::query()->updateOrCreate(
                ['code' => $location['code']],
                [
                    'name' => $location['name'],
                    'address' => $location['address'],
                    'phone' => $location['phone'],
                    'is_active' => true,
                ],
            );
        }

        $buildings = [
            [
                'location_code' => 'KMP-01',
                'code' => 'GD-A',
                'name' => 'Gedung Rektorat dan Administrasi',
                'address' => 'Blok A, Jl. Pendidikan Tinggi No. 1',
                'phone' => '(021) 555-0101',
                'floors_count' => 4,
                'rooms_count' => 24,
                'latitude' => '-7.257472',
                'longitude' => '112.752088',
            ],
            [
                'location_code' => 'KMP-01',
                'code' => 'GD-B',
                'name' => 'Gedung Fakultas Teknologi Informasi',
                'address' => 'Blok B, Jl. Pendidikan Tinggi No. 1',
                'phone' => '(021) 555-0102',
                'floors_count' => 5,
                'rooms_count' => 32,
                'latitude' => '-7.257810',
                'longitude' => '112.752450',
            ],
            [
                'location_code' => 'KMP-02',
                'code' => 'GD-C',
                'name' => 'Gedung Fakultas Ekonomi dan Bisnis',
                'address' => 'Blok C, Jl. Sains dan Inovasi No. 88',
                'phone' => '(021) 555-0201',
                'floors_count' => 3,
                'rooms_count' => 18,
                'latitude' => '-7.260120',
                'longitude' => '112.758900',
            ],
        ];

        foreach ($buildings as $building) {
            $location = $seededLocations[$building['location_code']] ?? null;

            if (! $location instanceof RefCampusLocation) {
                continue;
            }

            RefBuilding::query()->updateOrCreate(
                ['code' => $building['code']],
                [
                    'ref_campus_location_id' => $location->getKey(),
                    'name' => $building['name'],
                    'address' => $building['address'],
                    'phone' => $building['phone'],
                    'floors_count' => $building['floors_count'],
                    'rooms_count' => $building['rooms_count'],
                    'latitude' => $building['latitude'],
                    'longitude' => $building['longitude'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed sample external universities (Universitas Luar / ms-universitas) idempotently.
     */
    private function seedExternalUniversities(): void
    {
        $universities = [
            [
                'code' => '001001',
                'name' => 'Universitas Gadjah Mada',
                'address' => 'Bulaksumur, Caturtunggal, Depok, Sleman, DI Yogyakarta 55281',
                'phone' => '(0274) 588688',
            ],
            [
                'code' => '001002',
                'name' => 'Universitas Indonesia',
                'address' => 'Kampus Baru UI Depok, Jawa Barat 16424',
                'phone' => '(021) 7867222',
            ],
            [
                'code' => '001003',
                'name' => 'Institut Pertanian Bogor',
                'address' => 'Jl. Raya Dramaga, Kampus IPB Dramaga, Bogor, Jawa Barat 16680',
                'phone' => '(0251) 8622642',
            ],
            [
                'code' => '001004',
                'name' => 'Institut Teknologi Bandung',
                'address' => 'Jl. Ganesa No. 10, Coblong, Bandung, Jawa Barat 40132',
                'phone' => '(022) 2500935',
            ],
            [
                'code' => '001005',
                'name' => 'Universitas Airlangga',
                'address' => 'Jl. Airlangga No. 4-6, Gubeng, Surabaya, Jawa Timur 60286',
                'phone' => '(031) 5914042',
            ],
        ];

        foreach ($universities as $university) {
            RefExternalUniversity::query()->updateOrCreate(
                ['code' => $university['code']],
                [
                    'name' => $university['name'],
                    'address' => $university['address'],
                    'phone' => $university['phone'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed sample partner institutions (Instansi / ms-perusahaan) and shared supervisors/contact persons
     * (Pembimbing & Contact Person / list-cp) idempotently.
     */
    private function seedInstitutionsAndContacts(): void
    {
        $islamId = Religion::query()->where('feeder_code', '1')->value('id');
        $christianId = Religion::query()->where('feeder_code', '2')->value('id');

        $institutions = [
            [
                'name' => 'PT. Sevima',
                'phone' => '(031) 8722719',
                'address' => 'Jl. Medokan Asri Tengah Blok Q No. 16, Rungkut, Surabaya, Jawa Timur',
                'contacts' => [
                    [
                        'employee_name' => 'Bagus Prasetyo',
                        'front_title' => 'Ir.',
                        'back_title' => 'M.Kom.',
                        'gender' => 'L',
                        'ref_religion_id' => $islamId,
                        'phone' => '081234567801',
                        'alt_phone' => '(031) 8722719',
                        'email' => 'bagus.prasetyo@sevima.test',
                        'address' => 'Surabaya, Jawa Timur',
                    ],
                ],
            ],
            [
                'name' => 'PT Sentra Vidya Utama',
                'phone' => '(031) 8722720',
                'address' => 'Jl. Medokan Asri Tengah No. 16, Medokan Ayu, Surabaya, Jawa Timur',
                'contacts' => [
                    [
                        'employee_name' => 'Nadia Rahmawati',
                        'front_title' => null,
                        'back_title' => 'S.Kom., M.T.',
                        'gender' => 'P',
                        'ref_religion_id' => $islamId,
                        'phone' => '081234567802',
                        'alt_phone' => null,
                        'email' => 'nadia.rahmawati@sevima.test',
                        'address' => 'Sidoarjo, Jawa Timur',
                    ],
                ],
            ],
            [
                'name' => 'PT Telkom Indonesia (Persero) Tbk',
                'phone' => '(022) 4521404',
                'address' => 'Jl. Japati No. 1, Sadang Serang, Coblong, Bandung, Jawa Barat',
                'contacts' => [
                    [
                        'employee_name' => 'Daniel Simanjuntak',
                        'front_title' => 'Dr.',
                        'back_title' => 'S.T., M.B.A.',
                        'gender' => 'L',
                        'ref_religion_id' => $christianId,
                        'phone' => '081234567803',
                        'alt_phone' => '(022) 4521405',
                        'email' => 'daniel.simanjuntak@telkom.test',
                        'address' => 'Bandung, Jawa Barat',
                    ],
                ],
            ],
        ];

        foreach ($institutions as $institutionData) {
            $institution = RefInstitution::query()->updateOrCreate(
                ['name' => $institutionData['name']],
                [
                    'phone' => $institutionData['phone'],
                    'address' => $institutionData['address'],
                    'is_active' => true,
                ],
            );

            foreach ($institutionData['contacts'] as $contactData) {
                RefInstitutionContact::query()->updateOrCreate(
                    [
                        'ref_institution_id' => $institution->getKey(),
                        'employee_name' => $contactData['employee_name'],
                    ],
                    [
                        'front_title' => $contactData['front_title'],
                        'back_title' => $contactData['back_title'],
                        'gender' => $contactData['gender'],
                        'ref_religion_id' => $contactData['ref_religion_id'],
                        'phone' => $contactData['phone'],
                        'alt_phone' => $contactData['alt_phone'],
                        'email' => $contactData['email'],
                        'address' => $contactData['address'],
                        'is_supervisor' => true,
                    ],
                );
            }
        }
    }

    /**
     * Seed and enrich SEVIMA academic periods idempotently without removing existing periods,
     * keeping a single active period.
     */
    private function seedAcademicPeriods(): void
    {
        $hasActivePeriod = AcademicPeriod::query()->active()->exists();

        $periods = [
            [
                'code' => '20261',
                'name' => '2026 Ganjil',
                'short_name' => '20261',
                'academic_year' => '2026/2027',
                'semester_type' => SemesterType::Odd,
                'lecture_start_date' => '2026-09-14',
                'lecture_end_date' => '2027-01-01',
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => 15,
                'feeder_id' => '20261',
                'default_active' => true,
            ],
            [
                'code' => '20252',
                'name' => '2025 Genap',
                'short_name' => '20252',
                'academic_year' => '2025/2026',
                'semester_type' => SemesterType::Even,
                'lecture_start_date' => '2026-03-09',
                'lecture_end_date' => '2026-07-04',
                'midterm_start_date' => '2026-05-04',
                'midterm_end_date' => null,
                'final_exam_start_date' => '2026-07-13',
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20252',
                'default_active' => false,
            ],
            [
                'code' => '20251',
                'name' => '2025 Ganjil',
                'short_name' => '20251',
                'academic_year' => '2025/2026',
                'semester_type' => SemesterType::Odd,
                'lecture_start_date' => '2025-09-15',
                'lecture_end_date' => '2026-01-24',
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20251',
                'default_active' => false,
            ],
            [
                'code' => '20242',
                'name' => '2024 Genap',
                'short_name' => '20242',
                'academic_year' => '2024/2025',
                'semester_type' => SemesterType::Even,
                'lecture_start_date' => '2025-03-10',
                'lecture_end_date' => '2025-07-26',
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20242',
                'default_active' => false,
            ],
            [
                'code' => '20241',
                'name' => '2024 Ganjil',
                'short_name' => '20241',
                'academic_year' => '2024/2025',
                'semester_type' => SemesterType::Odd,
                'lecture_start_date' => '2024-09-30',
                'lecture_end_date' => '2025-02-08',
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20241',
                'default_active' => false,
            ],
            [
                'code' => '20232',
                'name' => '2023 Genap',
                'short_name' => '20232',
                'academic_year' => '2023/2024',
                'semester_type' => SemesterType::Even,
                'lecture_start_date' => '2024-03-04',
                'lecture_end_date' => '2024-07-30',
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20232',
                'default_active' => false,
            ],
            [
                'code' => '20231',
                'name' => '2023 Ganjil',
                'short_name' => '20231',
                'academic_year' => '2023/2024',
                'semester_type' => SemesterType::Odd,
                'lecture_start_date' => '2023-09-18',
                'lecture_end_date' => '2024-01-26',
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20231',
                'default_active' => false,
            ],
            [
                'code' => '20223',
                'name' => '2022 Pendek',
                'short_name' => '20223',
                'academic_year' => '2022/2023',
                'semester_type' => SemesterType::Short,
                'lecture_start_date' => null,
                'lecture_end_date' => null,
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20223',
                'default_active' => false,
            ],
            [
                'code' => '20222',
                'name' => '2022 Genap',
                'short_name' => '20222',
                'academic_year' => '2022/2023',
                'semester_type' => SemesterType::Even,
                'lecture_start_date' => '2023-02-27',
                'lecture_end_date' => '2023-07-03',
                'midterm_start_date' => '2023-05-01',
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20222',
                'default_active' => false,
            ],
            [
                'code' => '20221',
                'name' => '2022 Ganjil',
                'short_name' => '20221',
                'academic_year' => '2022/2023',
                'semester_type' => SemesterType::Odd,
                'lecture_start_date' => '2022-09-26',
                'lecture_end_date' => '2023-01-31',
                'midterm_start_date' => null,
                'midterm_end_date' => null,
                'final_exam_start_date' => null,
                'final_exam_end_date' => null,
                'meeting_count' => 16,
                'min_attendance_percent' => null,
                'feeder_id' => '20221',
                'default_active' => false,
            ],
        ];

        foreach ($periods as $period) {
            $attributes = [
                'name' => $period['name'],
                'short_name' => $period['short_name'],
                'academic_year' => $period['academic_year'],
                'semester_type' => $period['semester_type'],
                'start_date' => $period['lecture_start_date'],
                'end_date' => $period['lecture_end_date'],
                'lecture_start_date' => $period['lecture_start_date'],
                'lecture_end_date' => $period['lecture_end_date'],
                'midterm_start_date' => $period['midterm_start_date'],
                'midterm_end_date' => $period['midterm_end_date'],
                'final_exam_start_date' => $period['final_exam_start_date'],
                'final_exam_end_date' => $period['final_exam_end_date'],
                'meeting_count' => $period['meeting_count'],
                'min_attendance_percent' => $period['min_attendance_percent'],
                'feeder_id' => $period['feeder_id'],
            ];

            if (! $hasActivePeriod) {
                $attributes['is_active'] = $period['default_active'];
            }

            AcademicPeriod::query()->updateOrCreate(
                ['code' => $period['code']],
                $attributes,
            );
        }
    }
}
