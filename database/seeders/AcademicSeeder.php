<?php

namespace Database\Seeders;

use App\Enums\CourseType;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Models\Academic\Course;
use App\Models\Academic\CoursePrerequisite;
use App\Models\Academic\CreditRule;
use App\Models\Academic\Curriculum;
use App\Models\Academic\CurriculumCourse;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\GradeScale;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Room;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Idempotently seeds Stage 4 baseline academic master data: grade scales, credit rules, rooms,
 * static EDOM evaluation questions, sample lecturers, and sample courses with prerequisites.
 */
class AcademicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedGradeScales();
        $this->seedCreditRules();
        $this->seedRooms();
        $this->seedEvaluationQuestions();
        $this->seedLecturers();
        $this->seedCoursesAndCurriculums();
        $this->seedInitialStudentSemesterStatuses();
    }

    /**
     * Seed institutional default grading scales (A through E) with passing threshold >= C (2.00).
     */
    private function seedGradeScales(): void
    {
        $scales = [
            ['min_score' => 85.00, 'max_score' => 100.00, 'grade_letter' => 'A', 'grade_point' => 4.00, 'is_passing' => true],
            ['min_score' => 80.00, 'max_score' => 84.99, 'grade_letter' => 'A-', 'grade_point' => 3.75, 'is_passing' => true],
            ['min_score' => 75.00, 'max_score' => 79.99, 'grade_letter' => 'B+', 'grade_point' => 3.50, 'is_passing' => true],
            ['min_score' => 70.00, 'max_score' => 74.99, 'grade_letter' => 'B', 'grade_point' => 3.00, 'is_passing' => true],
            ['min_score' => 65.00, 'max_score' => 69.99, 'grade_letter' => 'B-', 'grade_point' => 2.75, 'is_passing' => true],
            ['min_score' => 60.00, 'max_score' => 64.99, 'grade_letter' => 'C+', 'grade_point' => 2.50, 'is_passing' => true],
            ['min_score' => 55.00, 'max_score' => 59.99, 'grade_letter' => 'C', 'grade_point' => 2.00, 'is_passing' => true],
            ['min_score' => 40.00, 'max_score' => 54.99, 'grade_letter' => 'D', 'grade_point' => 1.00, 'is_passing' => false],
            ['min_score' => 0.00, 'max_score' => 39.99, 'grade_letter' => 'E', 'grade_point' => 0.00, 'is_passing' => false],
        ];

        foreach ($scales as $scale) {
            GradeScale::query()->updateOrCreate(
                [
                    'study_program_id' => null,
                    'grade_letter' => $scale['grade_letter'],
                ],
                [
                    'min_score' => $scale['min_score'],
                    'max_score' => $scale['max_score'],
                    'grade_point' => $scale['grade_point'],
                    'is_passing' => $scale['is_passing'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed default SKS credit cap rules based on previous semester IPS.
     */
    private function seedCreditRules(): void
    {
        $rules = [
            ['min_gpa' => 3.00, 'max_gpa' => 4.00, 'max_credits' => 24],
            ['min_gpa' => 2.50, 'max_gpa' => 2.99, 'max_credits' => 21],
            ['min_gpa' => 2.00, 'max_gpa' => 2.49, 'max_credits' => 18],
            ['min_gpa' => 1.50, 'max_gpa' => 1.99, 'max_credits' => 15],
            ['min_gpa' => 0.00, 'max_gpa' => 1.49, 'max_credits' => 12],
        ];

        foreach ($rules as $rule) {
            CreditRule::query()->updateOrCreate(
                [
                    'min_gpa' => $rule['min_gpa'],
                    'max_gpa' => $rule['max_gpa'],
                ],
                [
                    'max_credits' => $rule['max_credits'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed sample campus classrooms and laboratories.
     */
    private function seedRooms(): void
    {
        $rooms = [
            ['code' => 'R-101', 'name' => 'Lecture Room 101', 'building' => 'Building A', 'capacity' => 40],
            ['code' => 'R-102', 'name' => 'Lecture Room 102', 'building' => 'Building A', 'capacity' => 40],
            ['code' => 'LAB-01', 'name' => 'Computer Laboratory 01', 'building' => 'FTI Lab Building', 'capacity' => 30],
        ];

        foreach ($rooms as $room) {
            Room::query()->updateOrCreate(
                ['code' => $room['code']],
                [
                    'name' => $room['name'],
                    'building' => $room['building'],
                    'capacity' => $room['capacity'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed compact static bilingual EDOM evaluation questions (Likert 1-5).
     */
    private function seedEvaluationQuestions(): void
    {
        $questions = [
            [
                'code' => 'EDOM_01',
                'sort_order' => 1,
                'question_id_text' => 'Dosen menyampaikan RPS, tujuan pembelajaran, dan kontrak perkuliahan dengan jelas.',
                'question_en_text' => 'The lecturer clearly communicated the syllabus, learning outcomes, and grading contract.',
            ],
            [
                'code' => 'EDOM_02',
                'sort_order' => 2,
                'question_id_text' => 'Dosen menguasai materi perkuliahan dan mampu menjelaskan konsep secara sistematis.',
                'question_en_text' => 'The lecturer demonstrated strong mastery of the subject and explained concepts systematically.',
            ],
            [
                'code' => 'EDOM_03',
                'sort_order' => 3,
                'question_id_text' => 'Dosen hadir tepat waktu dan melaksanakan perkuliahan sesuai jadwal.',
                'question_en_text' => 'The lecturer attended punctually and conducted sessions according to schedule.',
            ],
            [
                'code' => 'EDOM_04',
                'sort_order' => 4,
                'question_id_text' => 'Dosen mendorong partisipasi aktif mahasiswa dan memberikan umpan balik yang konstruktif.',
                'question_en_text' => 'The lecturer encouraged student participation and provided constructive feedback.',
            ],
            [
                'code' => 'EDOM_05',
                'sort_order' => 5,
                'question_id_text' => 'Penilaian tugas dan ujian dilakukan secara objektif dan transparan.',
                'question_en_text' => 'Assessment of assignments and examinations was objective and transparent.',
            ],
        ];

        foreach ($questions as $question) {
            EvaluationQuestion::query()->updateOrCreate(
                ['code' => $question['code']],
                [
                    'question_id_text' => $question['question_id_text'],
                    'question_en_text' => $question['question_en_text'],
                    'sort_order' => $question['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed baseline sample lecturers linked to lecturer-role user accounts.
     */
    private function seedLecturers(): void
    {
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->first();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->first();

        $lecturers = array_filter([
            $ifProgram !== null ? [
                'nidn' => '0101018501',
                'nuptk' => '1234567890123451',
                'full_name' => 'Budi Santoso',
                'front_title' => 'Dr.',
                'back_title' => 'M.Kom.',
                'email' => 'budi.santoso@siakad.test',
                'phone' => '081200001001',
                'homebase_program_id' => $ifProgram->getKey(),
            ] : null,
            $siProgram !== null ? [
                'nidn' => '0102028602',
                'nuptk' => '1234567890123452',
                'full_name' => 'Siti Rahmawati',
                'front_title' => null,
                'back_title' => 'M.T.',
                'email' => 'siti.rahmawati@siakad.test',
                'phone' => '081200001002',
                'homebase_program_id' => $siProgram->getKey(),
            ] : null,
        ]);

        foreach ($lecturers as $data) {
            $user = User::query()->firstOrCreate(
                ['username' => $data['nidn']],
                [
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'password' => Hash::make('password'),
                    'locale' => 'id',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            if (! $user->hasRole(UserRole::Lecturer->value)) {
                $user->assignRole(UserRole::Lecturer->value);
            }

            Lecturer::query()->withoutUnitScope()->updateOrCreate(
                ['nidn' => $data['nidn']],
                [
                    'user_id' => $user->getKey(),
                    'homebase_program_id' => $data['homebase_program_id'],
                    'nuptk' => $data['nuptk'],
                    'full_name' => $data['full_name'],
                    'front_title' => $data['front_title'],
                    'back_title' => $data['back_title'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed baseline Informatics courses, curriculum mappings, and a prerequisite relationship.
     */
    private function seedCoursesAndCurriculums(): void
    {
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->first();

        if ($ifProgram === null) {
            return;
        }

        $coursesData = [
            [
                'code' => 'IF101',
                'name' => 'Algorithms & Programming',
                'theory_credits' => 2,
                'practice_credits' => 1,
                'course_type' => CourseType::Mandatory,
                'semester_number' => 1,
            ],
            [
                'code' => 'IF102',
                'name' => 'Discrete Mathematics',
                'theory_credits' => 3,
                'practice_credits' => 0,
                'course_type' => CourseType::Mandatory,
                'semester_number' => 1,
            ],
            [
                'code' => 'IF201',
                'name' => 'Data Structures',
                'theory_credits' => 2,
                'practice_credits' => 1,
                'course_type' => CourseType::Mandatory,
                'semester_number' => 2,
            ],
            [
                'code' => 'IF202',
                'name' => 'Database Systems',
                'theory_credits' => 2,
                'practice_credits' => 1,
                'course_type' => CourseType::Mandatory,
                'semester_number' => 2,
            ],
        ];

        $curriculum = Curriculum::query()->withoutUnitScope()->where('code', 'CUR-IF-2026')->first();
        $created = [];

        foreach ($coursesData as $item) {
            $course = Course::query()->withoutUnitScope()->updateOrCreate(
                [
                    'study_program_id' => $ifProgram->getKey(),
                    'code' => $item['code'],
                ],
                [
                    'name' => $item['name'],
                    'theory_credits' => $item['theory_credits'],
                    'practice_credits' => $item['practice_credits'],
                    'total_credits' => $item['theory_credits'] + $item['practice_credits'],
                    'course_type' => $item['course_type'],
                    'is_active' => true,
                ],
            );

            $created[$item['code']] = $course;

            if ($curriculum !== null) {
                CurriculumCourse::query()->updateOrCreate(
                    [
                        'curriculum_id' => $curriculum->getKey(),
                        'course_id' => $course->getKey(),
                    ],
                    [
                        'semester_number' => $item['semester_number'],
                        'is_mandatory' => $item['course_type'] === CourseType::Mandatory,
                    ],
                );
            }
        }

        if (isset($created['IF101'], $created['IF201'])) {
            CoursePrerequisite::query()->updateOrCreate(
                [
                    'course_id' => $created['IF201']->getKey(),
                    'prerequisite_course_id' => $created['IF101']->getKey(),
                ],
                [
                    'min_grade_point' => 2.00,
                ],
            );
        }
    }

    /**
     * Ensure any existing students have an initial StudentSemesterStatus row for their active/entry period.
     */
    private function seedInitialStudentSemesterStatuses(): void
    {
        $activePeriod = AcademicPeriod::query()->where('code', '20261')->first()
            ?? AcademicPeriod::query()->active()->first();

        if ($activePeriod === null) {
            return;
        }

        $students = Student::query()
            ->withoutUnitScope()
            ->with('advisorLecturer')
            ->get();

        foreach ($students as $student) {
            $periodId = $student->entry_period_id ?: $activePeriod->getKey();

            StudentSemesterStatus::query()->firstOrCreate(
                [
                    'student_id' => $student->getKey(),
                    'ref_academic_period_id' => $periodId,
                ],
                [
                    'semester_number' => max(1, (int) ($student->current_semester ?: 1)),
                    'status_code' => $student->status_code instanceof StudentStatusCode
                        ? $student->status_code->value
                        : (string) ($student->status_code ?: StudentStatusCode::Active->value),
                    'academic_advisor_id' => $student->advisorLecturer?->user_id,
                    'semester_credits' => max(20, (int) ($student->total_credits ?: 20)),
                    'ips' => (float) ($student->gpa ?: 0.00),
                    'attempted_credits' => max(20, (int) ($student->total_credits ?: 20)),
                    'total_credits' => max(20, (int) ($student->total_credits ?: 20)),
                    'passed_credits' => (int) ($student->total_credits ?: 0),
                    'total_ipk' => (float) ($student->gpa ?: 0.00),
                    'passed_ipk' => (float) ($student->gpa ?: 0.00),
                    'notes' => $student->advisorLecturer?->display_name,
                ],
            );
        }
    }
}
