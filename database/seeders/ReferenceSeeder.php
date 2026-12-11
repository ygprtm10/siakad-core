<?php

namespace Database\Seeders;

use App\Enums\SemesterType;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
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
        $this->seedFacultiesAndStudyPrograms();
        $this->seedAcademicPeriods();
    }

    /**
     * Seed religions aligned with Neo Feeder GetAgama.
     */
    private function seedReligions(): void
    {
        $religions = [
            ['feeder_code' => '1', 'name' => 'Islam'],
            ['feeder_code' => '2', 'name' => 'Kristen'],
            ['feeder_code' => '3', 'name' => 'Katholik'],
            ['feeder_code' => '4', 'name' => 'Hindu'],
            ['feeder_code' => '5', 'name' => 'Budha'],
            ['feeder_code' => '6', 'name' => 'Konghucu'],
            ['feeder_code' => '99', 'name' => 'Lainnya'],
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
     * Seed sample faculties and study programs.
     */
    private function seedFacultiesAndStudyPrograms(): void
    {
        $engineering = Faculty::query()->updateOrCreate(
            ['code' => 'FTI'],
            [
                'name' => 'Faculty of Engineering and Informatics',
                'short_name' => 'FTI',
                'is_active' => true,
            ],
        );

        $economics = Faculty::query()->updateOrCreate(
            ['code' => 'FEB'],
            [
                'name' => 'Faculty of Economics and Business',
                'short_name' => 'FEB',
                'is_active' => true,
            ],
        );

        $programs = [
            [
                'faculty_id' => $engineering->id,
                'code' => 'IF',
                'name' => 'Informatics',
                'slug' => 'informatics-s1',
                'degree_level' => 'S1',
                'degree_title' => 'S.Kom.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'accreditation' => 'Unggul',
                'learning_system' => 'Regular Full-Time & Blended Learning',
                'short_career_summary' => 'Software Engineer, AI/ML Specialist, Cloud Architect, Full-Stack Developer, Data Engineer.',
                'description' => 'The Bachelor of Informatics program equips students with strong foundations in algorithms, software engineering, artificial intelligence, distributed cloud systems, and cybersecurity, combining theoretical rigor with hands-on industry capstone projects.',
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
                'slug' => 'information-systems-s1',
                'degree_level' => 'S1',
                'degree_title' => 'S.Kom.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'accreditation' => 'Baik Sekali',
                'learning_system' => 'Regular Full-Time & Blended Learning',
                'short_career_summary' => 'Business Analyst, ERP Consultant, Product Manager, UI/UX Designer, IT Governance Auditor.',
                'description' => 'The Bachelor of Information Systems bridges modern business strategy and enterprise technology, training students to design digital workflows, ERP integrations, data analytics dashboards, and user-centered digital products.',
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
                'slug' => 'management-s1',
                'degree_level' => 'S1',
                'degree_title' => 'S.M.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'accreditation' => 'Unggul',
                'learning_system' => 'Regular Full-Time & Executive Hybrid',
                'short_career_summary' => 'Operations Manager, Digital Marketing Strategist, Financial Analyst, Business Development Lead.',
                'description' => 'The Bachelor of Management program cultivates ethical, data-driven business leaders with concentrations in Strategic Marketing, Corporate Finance, Human Capital, and Digital Entrepreneurship.',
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
                'slug' => 'accounting-s1',
                'degree_level' => 'S1',
                'degree_title' => 'S.Ak.',
                'study_duration' => '4 Years (8 Semesters)',
                'total_credits' => 144,
                'accreditation' => 'Baik Sekali',
                'learning_system' => 'Regular Full-Time & Blended Learning',
                'short_career_summary' => 'Public Accountant, Tax Consultant, Internal Auditor, Financial Controller, Forensic Accountant.',
                'description' => 'The Bachelor of Accounting prepares graduates with deep mastery of IFRS/PSAK financial reporting, taxation compliance, digital auditing, and managerial decision analytics.',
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
                'slug' => 'master-of-informatics-s2',
                'degree_level' => 'S2',
                'degree_title' => 'M.Kom.',
                'study_duration' => '2 Years (4 Semesters)',
                'total_credits' => 36,
                'accreditation' => 'Unggul',
                'learning_system' => 'Executive Weekend & Hybrid Research',
                'short_career_summary' => 'Principal Engineer, AI Research Lead, Chief Technology Officer, University Lecturer.',
                'description' => 'The Master of Informatics program advances applied computing research in enterprise AI, cybersecurity governance, large-scale data engineering, and intelligent systems architecture for working professionals and researchers.',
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
                'slug' => 'master-of-management-s2',
                'degree_level' => 'S2',
                'degree_title' => 'M.M.',
                'study_duration' => '2 Years (4 Semesters)',
                'total_credits' => 36,
                'accreditation' => 'Baik Sekali',
                'learning_system' => 'Executive Evening & Hybrid Learning',
                'short_career_summary' => 'Executive Director, Strategy Consultant, Corporate Finance VP, Chief Operating Officer.',
                'description' => 'The Master of Management program develops executive decision-makers capable of steering corporate transformation, sustainable finance, and global market expansion.',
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
                    'slug' => $program['slug'],
                    'degree_level' => $program['degree_level'],
                    'degree_title' => $program['degree_title'],
                    'study_duration' => $program['study_duration'],
                    'total_credits' => $program['total_credits'],
                    'accreditation' => $program['accreditation'],
                    'learning_system' => $program['learning_system'],
                    'short_career_summary' => $program['short_career_summary'],
                    'description' => $program['description'],
                    'curriculum_overview' => $program['curriculum_overview'],
                    'career_prospects' => $program['career_prospects'],
                    'admission_requirements' => $program['admission_requirements'],
                    'tuition_overview' => $program['tuition_overview'],
                    'is_featured' => $program['is_featured'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed sample academic periods, keeping a single active period.
     */
    private function seedAcademicPeriods(): void
    {
        $hasActivePeriod = AcademicPeriod::query()->active()->exists();

        $periods = [
            [
                'code' => '20251',
                'name' => '2025/2026 Odd Semester',
                'academic_year' => '2025/2026',
                'semester_type' => SemesterType::Odd,
                'start_date' => '2025-09-01',
                'end_date' => '2026-01-31',
                'feeder_id' => '20251',
                'default_active' => false,
            ],
            [
                'code' => '20252',
                'name' => '2025/2026 Even Semester',
                'academic_year' => '2025/2026',
                'semester_type' => SemesterType::Even,
                'start_date' => '2026-02-01',
                'end_date' => '2026-06-30',
                'feeder_id' => '20252',
                'default_active' => false,
            ],
            [
                'code' => '20261',
                'name' => '2026/2027 Odd Semester',
                'academic_year' => '2026/2027',
                'semester_type' => SemesterType::Odd,
                'start_date' => '2026-09-01',
                'end_date' => '2027-01-31',
                'feeder_id' => '20261',
                'default_active' => true,
            ],
        ];

        foreach ($periods as $period) {
            $attributes = [
                'name' => $period['name'],
                'academic_year' => $period['academic_year'],
                'semester_type' => $period['semester_type'],
                'start_date' => $period['start_date'],
                'end_date' => $period['end_date'],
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
