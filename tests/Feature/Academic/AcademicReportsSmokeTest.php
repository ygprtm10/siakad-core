<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\CourseReportPage;
use App\Filament\Academic\Pages\Reports\AcademicCalendarReportPage;
use App\Filament\Academic\Pages\Reports\AdvisingJournalReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorDistributionReportPage;
use App\Filament\Academic\Pages\Reports\AdvisorStudentsReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceFillReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\AttendancePercentageReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceRecapReportPage;
use App\Filament\Academic\Pages\Reports\AttendanceSheetReportPage;
use App\Filament\Academic\Pages\Reports\ClassCapacityReportPage;
use App\Filament\Academic\Pages\Reports\ClassJournalReportPage;
use App\Filament\Academic\Pages\Reports\ClassMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\CollectiveKhsReportPage;
use App\Filament\Academic\Pages\Reports\CoursePeriodGradesReportPage;
use App\Filament\Academic\Pages\Reports\CourseSyllabusReportPage;
use App\Filament\Academic\Pages\Reports\DropoutRiskReportPage;
use App\Filament\Academic\Pages\Reports\EdomRecapReportPage;
use App\Filament\Academic\Pages\Reports\EmployeeListReportPage;
use App\Filament\Academic\Pages\Reports\ExamBlockedStudentsReportPage;
use App\Filament\Academic\Pages\Reports\ExamCardReportPage;
use App\Filament\Academic\Pages\Reports\ExamMinutesReportPage;
use App\Filament\Academic\Pages\Reports\GpaRankingReportPage;
use App\Filament\Academic\Pages\Reports\GpaRecapReportPage;
use App\Filament\Academic\Pages\Reports\GradeConversionReportPage;
use App\Filament\Academic\Pages\Reports\GradeDistributionReportPage;
use App\Filament\Academic\Pages\Reports\GradeLockReportPage;
use App\Filament\Academic\Pages\Reports\GraduationBookReportPage;
use App\Filament\Academic\Pages\Reports\GraduationYudisiumListReportPage;
use App\Filament\Academic\Pages\Reports\KhsReportPage;
use App\Filament\Academic\Pages\Reports\KknGradeReportPage;
use App\Filament\Academic\Pages\Reports\KrsDistributionReportPage;
use App\Filament\Academic\Pages\Reports\KrsRecapReportPage;
use App\Filament\Academic\Pages\Reports\KrsReportPage;
use App\Filament\Academic\Pages\Reports\KrsStatusReportPage;
use App\Filament\Academic\Pages\Reports\LectureGradesReportPage;
use App\Filament\Academic\Pages\Reports\LecturerAttendanceFillReportPage;
use App\Filament\Academic\Pages\Reports\LecturerAttendanceRecapReportPage;
use App\Filament\Academic\Pages\Reports\LecturerBiodataCompletenessReportPage;
use App\Filament\Academic\Pages\Reports\LecturerEdomReportPage;
use App\Filament\Academic\Pages\Reports\LecturerHonorariumReportPage;
use App\Filament\Academic\Pages\Reports\LecturerListReportPage;
use App\Filament\Academic\Pages\Reports\LecturerRatioReportPage;
use App\Filament\Academic\Pages\Reports\LecturerScheduleRecapReportPage;
use App\Filament\Academic\Pages\Reports\LecturerSemesterScheduleReportPage;
use App\Filament\Academic\Pages\Reports\LecturerTeachingSkReportPage;
use App\Filament\Academic\Pages\Reports\LecturerTeachingSksRecapReportPage;
use App\Filament\Academic\Pages\Reports\ProposalExamScoresReportPage;
use App\Filament\Academic\Pages\Reports\ProposalRequirementMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnairePerQuestionReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnaireRecapReportPage;
use App\Filament\Academic\Pages\Reports\QuestionnaireReportPage;
use App\Filament\Academic\Pages\Reports\RepeatingCoursesReportPage;
use App\Filament\Academic\Pages\Reports\SemesterScheduleReportPage;
use App\Filament\Academic\Pages\Reports\ServiceQuestionnaireRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentAcademicStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentBiodataRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentBlocksReportPage;
use App\Filament\Academic\Pages\Reports\StudentCardReportPage;
use App\Filament\Academic\Pages\Reports\StudentCertificateReportPage;
use App\Filament\Academic\Pages\Reports\StudentCountByStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentCurriculumReportPage;
use App\Filament\Academic\Pages\Reports\StudentDiplomaReportPage;
use App\Filament\Academic\Pages\Reports\StudentGpaReportPage;
use App\Filament\Academic\Pages\Reports\StudentGradesReportPage;
use App\Filament\Academic\Pages\Reports\StudentListReportPage;
use App\Filament\Academic\Pages\Reports\StudentProgramRecapReportPage;
use App\Filament\Academic\Pages\Reports\StudentSemesterStatusReportPage;
use App\Filament\Academic\Pages\Reports\StudentTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\StudyDurationReportPage;
use App\Filament\Academic\Pages\Reports\StudyProgramCurriculumReportPage;
use App\Filament\Academic\Pages\Reports\TemporaryTranscriptReportPage;
use App\Filament\Academic\Pages\Reports\ThesisAdvisorRecapReportPage;
use App\Filament\Academic\Pages\Reports\ThesisAdvisorSkReportPage;
use App\Filament\Academic\Pages\Reports\ThesisExaminerSkReportPage;
use App\Filament\Academic\Pages\Reports\ThesisLecturerDistributionReportPage;
use App\Filament\Academic\Pages\Reports\ThesisRequirementMonitoringReportPage;
use App\Filament\Academic\Pages\Reports\TransferStudentsReportPage;
use App\Filament\Academic\Pages\Reports\WeeklyProgramScheduleReportPage;
use App\Models\Academic\AcademicAppSetting;
use App\Models\Academic\Course;
use App\Models\Academic\Curriculum;
use App\Models\Academic\EdomCategory;
use App\Models\Academic\Employee;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisExam;
use App\Models\Academic\FinalThesisExamExaminer;
use App\Models\Academic\FinalThesisExamRequirement;
use App\Models\Academic\FinalThesisMember;
use App\Models\Academic\FinalThesisRequirementCheck;
use App\Models\Academic\FinalThesisStage;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Models\Academic\FinalThesisStageScore;
use App\Models\Academic\GraduationParticipant;
use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassGradeLog;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Models\Academic\LectureClassSessionStudentAttendance;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Academic\QuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Academic\ServiceQuestionnaire;
use App\Models\Academic\ServiceQuestionnaireAnswerOption;
use App\Models\Academic\ServiceQuestionnaireAnswerType;
use App\Models\Academic\ServiceQuestionnaireCategory;
use App\Models\Academic\ServiceQuestionnaireQuestion;
use App\Models\Academic\Student;
use App\Models\Academic\StudentConsultationNote;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalExamExaminer;
use App\Models\Academic\ThesisProposalExamRequirement;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalRequirementCheck;
use App\Models\Academic\ThesisProposalScore;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Academic\ThesisProposalStageRuleItem;
use App\Models\Academic\ThesisProposalStageRuleRequirement;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefAcademicCalendar;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\RefGradeComponent;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\TransferStudentService;
use App\Settings\CampusSettings;
use Illuminate\Support\Facades\Storage;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering SIM Akademik Laporan > Laporan Manual
 * and ALL 9 Laporan > Mahasiswa submenus (Daftar Hadir, KHS, KRS, Daftar Mahasiswa,
 * Mahasiswa Terancam DO, Transkrip Mahasiswa, Mahasiswa Transfer, Daftar Cekal,
 * and Transkrip Sementara). Uses strictly synthetic records with zero real PII.
 */
class AcademicReportsSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private AcademicPeriod $period;

    private StudyProgram $studyProgram;

    private Employee $advisor;

    private Course $course;

    private Course $failedCourse;

    private LectureClass $lectureClass;

    private LectureClass $failedLectureClass;

    private Student $student;

    private Student $studentTwo;

    private Student $studentNoKrs;

    private LectureClassSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndPermissionSeeder::class,
            ReferenceSeeder::class,
            UniversityProfileSeeder::class,
            CurriculumYearSeeder::class,
            AcademicSeeder::class,
            EmployeeSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Synthetic Academic Report Tester',
                'username' => 'test_academic_reports_admin',
                'email' => 'test_academic_reports_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $this->period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $this->studyProgram = StudyProgram::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        $this->advisor = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '199001012020011099',
            'nidn' => '0101909901',
            'full_name' => 'Synthetic Advisor Lecturer',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $this->course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN101',
            'name' => 'Synthetic Software Engineering',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'default_semester' => 3,
            'is_active' => true,
        ]);

        $this->failedCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN102',
            'name' => 'Synthetic Discrete Mathematics',
            'theory_credits' => 2,
            'practice_credits' => 0,
            'total_credits' => 2,
            'credits' => 2.00,
            'default_semester' => 3,
            'is_active' => true,
        ]);

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create([
                'code' => 'REG',
                'name' => 'Reguler',
            ]);

        $this->lectureClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'name' => 'SYN-A',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 2,
            'meeting_count' => 16,
            'start_date' => '2026-09-07',
            'is_grade_locked' => true,
            'is_grade_published' => true,
        ]);

        $this->failedLectureClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->failedCourse->getKey(),
            'name' => 'SYN-B',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'start_date' => '2026-09-08',
            'is_grade_locked' => true,
            'is_grade_published' => true,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'sort_order' => 1,
        ]);

        $this->session = LectureClassSession::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'session_number' => 1,
            'session_date' => '2026-09-07',
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'status' => LectureClassSession::STATUS_SCHEDULED,
        ]);

        $curriculum = Curriculum::query()->withoutUnitScope()->first()
            ?? Curriculum::query()->withoutUnitScope()->create([
                'study_program_id' => $this->studyProgram->getKey(),
                'academic_period_id' => $this->period->getKey(),
                'code' => 'KUR-SYN-2026',
                'name' => 'Kurikulum Sintetik 2026',
                'total_credits_required' => 144,
                'mandatory_credits' => 120,
                'elective_credits' => 24,
                'is_active' => true,
            ]);

        $studentUser = User::factory()->create([
            'name' => 'Synthetic Student One',
            'username' => '2026990001',
            'email' => 'synthetic.student.01@campus.test',
            'locale' => 'id',
            'is_active' => true,
        ]);

        $this->student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $this->period->getKey(),
            'advisor_lecturer_id' => $this->advisor->getKey(),
            'academic_advisor_id' => $this->advisor->getKey(),
            'nim' => '2026990001',
            'full_name' => 'Synthetic Student One',
            'nik' => '3171010101010001',
            'gender' => 'L',
            'mother_name' => 'Synthetic Mother One',
            'mother_address' => 'Jl. Synthetic Family No. 1',
            'father_name' => 'Synthetic Father One',
            'father_address' => 'Jl. Synthetic Family No. 1',
            'entry_date' => '2024-09-01',
            'birth_place' => 'Synthetic City',
            'birth_date' => '2005-04-15',
            'address' => 'Jl. Synthetic Campus No. 10',
            'phone' => '081200000001',
            'campus_email' => 'synthetic.student.01@campus.test',
            'personal_email' => 'synthetic.personal.01@mail.test',
            'concentration' => 'Synthetic Track',
            'class_group' => 'REG-A',
            'special_needs' => 'Tidak Ada',
            'cohort_year' => 2026,
            'current_semester' => 3,
            'gpa' => 3.75,
            'status' => 'active',
            'status_code' => 'A',
        ]);

        $studentTwoUser = User::factory()->create([
            'name' => 'Synthetic Student Two',
            'username' => '2026990002',
            'email' => 'synthetic.student.02@campus.test',
            'locale' => 'id',
            'is_active' => true,
        ]);

        $this->studentTwo = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentTwoUser->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $this->period->getKey(),
            'advisor_lecturer_id' => $this->advisor->getKey(),
            'academic_advisor_id' => $this->advisor->getKey(),
            'nim' => '2026990002',
            'full_name' => 'Synthetic Student Two',
            'nik' => '3171010101010002',
            'gender' => 'P',
            'mother_name' => 'Synthetic Mother Two',
            'birth_place' => 'Synthetic Town',
            'birth_date' => '2004-08-20',
            'address' => 'Jl. Synthetic Campus No. 20',
            'phone' => '081200000002',
            'campus_email' => 'synthetic.student.02@campus.test',
            'personal_email' => 'synthetic.personal.02@mail.test',
            'transfer_type' => TransferStudentService::TYPE_EXTERNAL_TRANSFER,
            'origin_university' => 'Synthetic Origin Institute',
            'origin_study_program' => 'Synthetic Computing',
            'origin_ipk' => 3.65,
            'recognized_transfer_credits' => 24,
            'cohort_year' => 2026,
            'current_semester' => 15,
            'total_credits' => 110,
            'gpa' => 3.50,
            'status' => 'active',
            'status_code' => 'A',
        ]);

        $studentThreeUser = User::factory()->create([
            'name' => 'Synthetic Student NoKrs',
            'username' => '2026990003',
            'email' => 'synthetic.student.03@campus.test',
            'locale' => 'id',
            'is_active' => true,
        ]);

        $this->studentNoKrs = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentThreeUser->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $this->period->getKey(),
            'advisor_lecturer_id' => $this->advisor->getKey(),
            'academic_advisor_id' => $this->advisor->getKey(),
            'nim' => '2026990003',
            'full_name' => 'Synthetic Student NoKrs',
            'cohort_year' => 2026,
            'current_semester' => 1,
            'status' => 'active',
            'status_code' => 'A',
        ]);

        // Student One: 2nd chronological semester enrollment for KHS Kolektif testing
        $priorPeriod = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20252'],
            [
                'name' => '2025 Genap',
                'academic_year' => '2025/2026',
                'semester_type' => 2,
                'is_active' => false,
            ],
        );

        $priorClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $priorPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'name' => 'SYN-PREV',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'is_grade_locked' => true,
            'is_grade_published' => true,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->student->getKey(),
            'ref_academic_period_id' => $priorPeriod->getKey(),
            'semester_number' => 2,
            'status_code' => 'A',
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'semester_credits' => 3,
            'ips' => 3.50,
            'ipk' => 3.50,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $priorClass->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 81.00,
            'grade_letter' => 'B+',
            'grade_point' => 3.50,
            'is_passed' => true,
        ]);

        // Valid & invalid attendance records for Rekap Absensi Mahasiswa
        LectureClassSessionStudentAttendance::query()->create([
            'lecture_class_session_id' => $this->session->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'status' => LectureClassSessionStudentAttendance::STATUS_PRESENT,
            'is_valid' => true,
        ]);

        LectureClassSessionStudentAttendance::query()->create([
            'lecture_class_session_id' => $this->session->getKey(),
            'student_id' => $this->studentTwo->getKey(),
            'student_nim' => $this->studentTwo->nim,
            'student_name' => $this->studentTwo->full_name,
            'status' => LectureClassSessionStudentAttendance::STATUS_ABSENT,
            'is_valid' => false,
        ]);

        FinalThesis::query()->create([
            'student_id' => $this->student->getKey(),
            'title' => 'Synthetic Adaptive Architecture Study',
            'topic' => 'Synthetic Software Architecture',
            'submission_date' => '2026-09-01',
            'start_date' => '2026-09-05',
            'start_academic_period_id' => $this->period->getKey(),
            'status' => FinalThesis::STATUS_COMPLETED,
        ]);

        StudentSemesterStatus::query()->create([
            'student_id' => $this->student->getKey(),
            'ref_academic_period_id' => $this->period->getKey(),
            'semester_number' => 3,
            'status_code' => 'A',
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'academic_advisor_id' => $this->advisor->getKey(),
            'advisor_employee_id' => $this->advisor->getKey(),
            'semester_credits' => 5,
            'ips' => 3.75,
            'ipk' => 3.75,
            'max_credit_limit' => 24,
        ]);

        // Student Two: exceeds study limit (15 > 14), has active holds, and > max leave semesters
        StudentSemesterStatus::query()->create([
            'student_id' => $this->studentTwo->getKey(),
            'ref_academic_period_id' => $this->period->getKey(),
            'semester_number' => 15,
            'status_code' => 'A',
            'status' => StudentSemesterStatus::STATUS_ACTIVE,
            'academic_advisor_id' => $this->advisor->getKey(),
            'advisor_employee_id' => $this->advisor->getKey(),
            'semester_credits' => 3,
            'passed_credits' => 110,
            'ips' => 3.50,
            'ipk' => 3.50,
            'max_credit_limit' => 24,
            'is_exceeding_study_limit' => true,
            'is_held_academic' => true,
            'is_held_finance' => true,
        ]);

        foreach (['20211', '20212', '20221', '20222', '20231'] as $idx => $leaveCode) {
            $leavePeriod = AcademicPeriod::query()->firstOrCreate(
                ['code' => $leaveCode],
                [
                    'name' => substr($leaveCode, 0, 4).' '.(str_ends_with($leaveCode, '1') ? 'Ganjil' : 'Genap'),
                    'academic_year' => substr($leaveCode, 0, 4).'/'.((int) substr($leaveCode, 0, 4) + 1),
                    'semester_type' => str_ends_with($leaveCode, '1') ? 1 : 2,
                    'is_active' => false,
                ],
            );

            StudentSemesterStatus::query()->create([
                'student_id' => $this->studentTwo->getKey(),
                'ref_academic_period_id' => $leavePeriod->getKey(),
                'semester_number' => $idx + 1,
                'status_code' => 'C',
                'status' => StudentSemesterStatus::STATUS_LEAVE,
            ]);
        }

        // Student One: passed SYN101 (A) + failed SYN102 (E)
        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 88.00,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->failedLectureClass->getKey(),
            'student_id' => $this->student->getKey(),
            'student_nim' => $this->student->nim,
            'student_name' => $this->student->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 30.00,
            'grade_letter' => 'E',
            'grade_point' => 0.00,
            'is_passed' => false,
        ]);

        // Student Two: passed SYN101 (B+)
        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'student_id' => $this->studentTwo->getKey(),
            'student_nim' => $this->studentTwo->nim,
            'student_name' => $this->studentTwo->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
            'final_score' => 82.00,
            'grade_letter' => 'B+',
            'grade_point' => 3.50,
            'is_passed' => true,
        ]);
    }

    public function test_academic_sidebar_renders_laporan_manual_and_all_mahasiswa_report_menus(): void
    {
        $response = $this->get('/academic');

        $response
            ->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Laporan Manual')
            ->assertSee('Cetak Laporan Manual')
            ->assertSee('/academic/repp-laporan')
            ->assertSee('Mahasiswa')
            ->assertSee('Daftar Hadir')
            ->assertSee('/academic/repp-absensi')
            ->assertSee('KHS')
            ->assertSee('/academic/repp-khsmahasiswa')
            ->assertSee('KRS')
            ->assertSee('/academic/repp-krsmahasiswa')
            ->assertSee('Daftar Mahasiswa')
            ->assertSee('/academic/repp-daftarmhs')
            ->assertSee('Mahasiswa Terancam DO')
            ->assertSee('/academic/repp-terancamdo')
            ->assertSee('Transkrip Mahasiswa')
            ->assertSee('/academic/repp-transkrip')
            ->assertSee('Mahasiswa Transfer')
            ->assertSee('/academic/repp-daftarmhstransfer')
            ->assertSee('Daftar Cekal')
            ->assertSee('/academic/repp-cekalmhs')
            ->assertSee('Transkrip Sementara')
            ->assertSee('/academic/repp-transkripsmt')
            ->assertSee('Ijazah Mahasiswa')
            ->assertSee('/academic/repp-ijazah')
            ->assertSee('Status KRS Mahasiswa')
            ->assertSee('/academic/repp-krsmhs')
            ->assertSee('KTM Per Mahasiswa')
            ->assertSee('/academic/repp-ktm')
            ->assertSee('Rekap Absensi Mahasiswa')
            ->assertSee('/academic/repp-rekapabsenmhs')
            ->assertSee('KHS Mahasiswa Kolektif')
            ->assertSee('/academic/repp-khsmhskolektif')
            ->assertSee('Monitoring Absensi Mahasiswa')
            ->assertSee('/academic/repp-absensimhs')
            ->assertSee('Masa Studi')
            ->assertSee('/academic/repp-masastudi')
            ->assertSee('Nilai Konversi')
            ->assertSee('/academic/repp-nilaikonversi')
            ->assertSee('Kurikulum Mahasiswa')
            ->assertSee('/academic/repp-kurikulummhs')
            ->assertSee('Surat Keterangan Mahasiswa')
            ->assertSee('/academic/repp-suratketerangan');
    }

    public function test_all_initial_five_filter_pages_return_200_and_student_list_enforces_max_two_entry_periods(): void
    {
        $this->get('/academic/repp-laporan')
            ->assertOk()
            ->assertSee('Cetak Laporan Manual')
            ->assertSee('Nama Laporan')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-absensi')
            ->assertOk()
            ->assertSee('Laporan Presensi Mahasiswa')
            ->assertSee('Jumlah Mahasiswa per Halaman')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-khsmahasiswa')
            ->assertOk()
            ->assertSee('Kartu Hasil Studi (KHS)')
            ->assertSee('Periode Akademik')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-krsmahasiswa')
            ->assertOk()
            ->assertSee('Kartu Rencana Studi (KRS)')
            ->assertSee('Periode Akademik')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-daftarmhs')
            ->assertOk()
            ->assertSee('Laporan Daftar Mahasiswa')
            ->assertSee('Maksimal memilih 2 periode')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(AttendanceSheetReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        Livewire::test(KhsReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        Livewire::test(KrsReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $extraPeriodA = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20251'],
            ['name' => '2025 Ganjil', 'academic_year' => '2025/2026', 'semester_type' => 1, 'is_active' => false],
        );
        $extraPeriodB = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20241'],
            ['name' => '2024 Ganjil', 'academic_year' => '2024/2025', 'semester_type' => 1, 'is_active' => false],
        );
        $extraPeriodC = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20232'],
            ['name' => '2023 Genap', 'academic_year' => '2023/2024', 'semester_type' => 2, 'is_active' => false],
        );

        Livewire::test(StudentListReportPage::class)
            ->fillForm([
                'entry_period_ids' => [
                    $extraPeriodA->getKey(),
                    $extraPeriodB->getKey(),
                    $extraPeriodC->getKey(),
                ],
            ])
            ->call('showReport')
            ->assertHasFormErrors(['entry_period_ids' => 'max'])
            ->fillForm([
                'entry_period_ids' => [
                    $this->period->getKey(),
                    $extraPeriodA->getKey(),
                ],
            ])
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');
    }

    public function test_all_five_additional_filter_pages_return_200_and_dispatch_new_tab_actions(): void
    {
        $this->get('/academic/repp-terancamdo')
            ->assertOk()
            ->assertSee('Mahasiswa Rekomendasi DO')
            ->assertSee('Pengecekan Cuti ?')
            ->assertSee('Pengecekan Masa Studi ?')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-transkrip')
            ->assertOk()
            ->assertSee('Transkrip Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-daftarmhstransfer')
            ->assertOk()
            ->assertSee('Laporan Daftar Mahasiswa Pindahan')
            ->assertSee('Jenis Pendaftaran')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-cekalmhs')
            ->assertOk()
            ->assertSee('Laporan Cekal Mahasiswa')
            ->assertSee('Periode Akademik')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-transkripsmt')
            ->assertOk()
            ->assertSee('Transkrip Sementara')
            ->assertSee('MK Tidak Lulus')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        foreach ([
            DropoutRiskReportPage::class,
            StudentTranscriptReportPage::class,
            TransferStudentsReportPage::class,
            StudentBlocksReportPage::class,
            TemporaryTranscriptReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }
    }

    public function test_all_four_initial_printable_report_endpoints_return_200_with_expected_headers_and_synthetic_data(): void
    {
        // 1. Daftar Hadir (GET /academic/rep-absensi)
        $attendanceResponse = $this->get('/academic/rep-absensi?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'students_per_page' => '5',
            'use_kop' => '1',
        ]));

        $attendanceResponse
            ->assertOk()
            ->assertSee('DAFTAR HADIR MAHASISWA')
            ->assertSee('Halaman 1/1')
            ->assertSee('Pertemuan')
            ->assertSee('16')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Software Engineering')
            ->assertSee('2026990001')
            ->assertSee('Synthetic Student One')
            ->assertSee('kop-table');

        // 2. KHS (GET /academic/rep-khsmahasiswa)
        $khsResponse = $this->get('/academic/rep-khsmahasiswa?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'student_id' => $this->student->getKey(),
            'use_kop' => '1',
        ]));

        $khsResponse
            ->assertOk()
            ->assertSee('KARTU HASIL STUDI (KHS)')
            ->assertSee('HM')
            ->assertSee('NM')
            ->assertSee('KN')
            ->assertSee('Indeks Prestasi Semester (IPS)')
            ->assertSee('Indeks Prestasi Komulatif (IPK)')
            ->assertSee('Beban SKS Maks Sem. yang akan Datang')
            ->assertSee('LULUS')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Software Engineering')
            ->assertSee('kop-table');

        // 3. KRS (GET /academic/rep-krsmahasiswa)
        $krsResponse = $this->get('/academic/rep-krsmahasiswa?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'student_id' => $this->student->getKey(),
            'use_kop' => '1',
        ]));

        $krsResponse
            ->assertOk()
            ->assertSee('KARTU RENCANA STUDI')
            ->assertSee('DOSEN PEMBINA')
            ->assertSee('Dosen Wali')
            ->assertSee('Synthetic Student One')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('kop-table');

        // 4. Daftar Mahasiswa (GET /academic/rep-daftarmhs)
        $studentListResponse = $this->get('/academic/rep-daftarmhs?'.http_build_query([
            'entry_period_ids' => [$this->period->getKey()],
            'use_kop' => '1',
        ]));

        $studentListResponse
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR MAHASISWA')
            ->assertSee('No.')
            ->assertSee('NIM')
            ->assertSee('Nama')
            ->assertSee('NIK')
            ->assertSee('JK')
            ->assertSee('Nama Ibu')
            ->assertSee('Agama')
            ->assertSee('Kelas Perkuliahan')
            ->assertSee('Konsentrasi')
            ->assertSee('Tempat Lahir')
            ->assertSee('Tanggal Lahir')
            ->assertSee('Alamat')
            ->assertSee('HP')
            ->assertSee('Email Kampus')
            ->assertSee('Email Pribadi')
            ->assertSee('Berkebutuhan Khusus')
            ->assertSee('Tanggal Lahir Ijazah Elektronik')
            ->assertSee('2026990001')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Mother One')
            ->assertSee('synthetic.student.01@campus.test')
            ->assertSee('kop-table');
    }

    public function test_all_five_additional_report_endpoints_return_200_in_html_and_pdf_with_multi_student_support(): void
    {
        // 1. Mahasiswa Terancam DO (GET /academic/rep-terancamdo) — leave & study-duration filters + PDF
        $this->get('/academic/rep-terancamdo?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'check_leave' => '1',
            'check_study_duration' => '1',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN MAHASISWA REKOMENDASI DO')
            ->assertSee('2026990002')
            ->assertSee('Synthetic Student Two')
            ->assertDontSee('Synthetic Student One');

        $doPdf = $this->get('/academic/rep-terancamdo?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'check_study_duration' => '1',
            'format' => 'pdf',
        ]));
        $doPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $doPdf->headers->get('content-type'));

        // 2. Transkrip Mahasiswa (GET /academic/rep-transkrip) — MULTI-STUDENT HTML + PDF
        $transcriptHtml = $this->get('/academic/rep-transkrip?'.http_build_query([
            'entry_year' => '2026',
            'format' => 'html',
            'use_kop' => '0',
        ]));

        $transcriptHtml
            ->assertOk()
            ->assertSee('TRANSKRIP AKADEMIK')
            ->assertSee('HM')
            ->assertSee('AM')
            ->assertSee('M')
            ->assertSee('Wakil Rektor 1 Bidang Akademik')
            ->assertSee('Rektor')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Student Two')
            ->assertSee('SYNTHETIC ADAPTIVE ARCHITECTURE STUDY')
            ->assertSee('page-break');

        $transcriptPdf = $this->get('/academic/rep-transkrip?'.http_build_query([
            'entry_year' => '2026',
            'format' => 'pdf',
            'use_kop' => '0',
        ]));
        $transcriptPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $transcriptPdf->headers->get('content-type'));

        // 3. Mahasiswa Transfer (GET /academic/rep-daftarmhstransfer) — 11 headers + PDF
        $this->get('/academic/rep-daftarmhstransfer?'.http_build_query([
            'entry_year' => '2026',
            'registration_type' => TransferStudentService::TYPE_EXTERNAL_TRANSFER,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR MAHASISWA PINDAHAN')
            ->assertSee('NO')
            ->assertSee('NIM')
            ->assertSee('NAMA')
            ->assertSee('PERIODE MASUK')
            ->assertSee('JENJANG')
            ->assertSee('PRODI')
            ->assertSee('JENIS PENDAFTARAN')
            ->assertSee('PERGURUAN TINGGI ASAL')
            ->assertSee('PRODI ASAL')
            ->assertSee('IPK ASAL')
            ->assertSee('SKS DIAKUI')
            ->assertSee('Synthetic Student Two')
            ->assertSee('Synthetic Origin Institute')
            ->assertSee('3.65');

        $transferPdf = $this->get('/academic/rep-daftarmhstransfer?'.http_build_query([
            'entry_year' => '2026',
            'registration_type' => TransferStudentService::TYPE_EXTERNAL_TRANSFER,
            'format' => 'pdf',
        ]));
        $transferPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $transferPdf->headers->get('content-type'));

        // 4. Daftar Cekal (GET /academic/rep-cekalmhs) — grouped CEKAL headers + PDF
        $this->get('/academic/rep-cekalmhs?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN CEKAL MAHASISWA')
            ->assertSee('CEKAL')
            ->assertSee('AKADEMIK')
            ->assertSee('KEMAHASISWAAN')
            ->assertSee('KEUANGAN')
            ->assertSee('PERPUSTAKAAN')
            ->assertSee('Synthetic Student Two')
            ->assertSee('Cekal')
            ->assertDontSee('Synthetic Student One');

        $blocksPdf = $this->get('/academic/rep-cekalmhs?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'format' => 'pdf',
        ]));
        $blocksPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $blocksPdf->headers->get('content-type'));

        // 5. Transkrip Sementara (GET /academic/rep-transkripsmt) — multi-student + failed course hide/show + PDF
        $tempHidden = $this->get('/academic/rep-transkripsmt?'.http_build_query([
            'entry_year' => '2026',
            'failed_courses_mode' => 'hide',
            'format' => 'html',
            'use_kop' => '1',
        ]));

        $tempHidden
            ->assertOk()
            ->assertSee('TRANSKRIP SEMENTARA')
            ->assertSee('NILAI')
            ->assertSee('A.M')
            ->assertSee('SKS')
            ->assertSee('BOBOT')
            ->assertSee('Dekan')
            ->assertSee('Ketua Prodi')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Student Two')
            ->assertSee('SYN101')
            ->assertDontSee('SYN102')
            ->assertSee('page-break');

        $this->get('/academic/rep-transkripsmt?'.http_build_query([
            'student_id' => $this->student->getKey(),
            'failed_courses_mode' => 'show',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('SYN101')
            ->assertSee('SYN102');

        $tempPdf = $this->get('/academic/rep-transkripsmt?'.http_build_query([
            'entry_year' => '2026',
            'failed_courses_mode' => 'hide',
            'format' => 'pdf',
        ]));
        $tempPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $tempPdf->headers->get('content-type'));
    }

    public function test_batch_three_five_filter_pages_and_pdf_print_endpoints_work_end_to_end(): void
    {
        // Configure synthetic city so we verify dynamic issue_city (NOT hardcoded Jakarta)
        $campus = app(CampusSettings::class);
        $campus->address = 'Jl. Sintetik Raya No. 1, Syntheticopolis';
        $campus->save();

        // 1. All 5 filter pages return HTTP 200
        $this->get('/academic/repp-ijazah')
            ->assertOk()
            ->assertSee('Ijazah Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-krsmhs')
            ->assertOk()
            ->assertSee('Laporan Status KRS')
            ->assertSee('Belum KRS')
            ->assertSee('Sudah KRS');

        $this->get('/academic/repp-ktm')
            ->assertOk()
            ->assertSee('KTM Mahasiswa')
            ->assertSee('Berlaku Sampai');

        $this->get('/academic/repp-rekapabsenmhs')
            ->assertOk()
            ->assertSee('Rekap Presensi Mahasiswa')
            ->assertSee('Program Studi');

        $this->get('/academic/repp-khsmhskolektif')
            ->assertOk()
            ->assertSee('KHS Mahasiswa Kolektif')
            ->assertSee('Tanda Tangan');

        foreach ([
            StudentDiplomaReportPage::class,
            KrsStatusReportPage::class,
            StudentCardReportPage::class,
            AttendanceRecapReportPage::class,
            CollectiveKhsReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        // 2. GET /academic/rep-ijazah: default PDF stream + HTML verification with dynamic city
        $diplomaPdf = $this->get('/academic/rep-ijazah?'.http_build_query([
            'entry_year' => '2026',
        ]));
        $diplomaPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $diplomaPdf->headers->get('content-type'));

        $this->get('/academic/rep-ijazah?'.http_build_query([
            'entry_year' => '2026',
            'format' => 'html',
        ]))
            ->assertOk()
            ->assertSee('IJAZAH')
            ->assertSee('TERAKREDITASI')
            ->assertSee('Dekan,')
            ->assertSee('Rektor,')
            ->assertSee('Syntheticopolis')
            ->assertDontSee('Jakarta')
            ->assertSee('Synthetic Student One');

        // 3. GET /academic/rep-krsmhs: 9 headers + Belum KRS vs Sudah KRS filtering
        $this->get('/academic/rep-krsmhs?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'krs_status' => 'not_taken',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR STATUS KRS MAHASISWA - BELUM KRS')
            ->assertSee('NIM')
            ->assertSee('NAMA')
            ->assertSee('PRODI')
            ->assertSee('Dosen Wali')
            ->assertSee('STATUS MHS')
            ->assertSee('STATUS SMT')
            ->assertSee('JUMLAH SKS')
            ->assertSee('BATAS SKS')
            ->assertSee('Synthetic Student NoKrs')
            ->assertDontSee('Synthetic Student One');

        $this->get('/academic/rep-krsmhs?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'krs_status' => 'taken',
            'krs_validation' => 'unvalidated',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR STATUS KRS MAHASISWA - SUDAH KRS')
            ->assertSee('Synthetic Student One')
            ->assertDontSee('Synthetic Student NoKrs');

        // 4. GET /academic/rep-ktm: default PDF stream + graceful fallback + uploaded background test
        $ktmPdf = $this->get('/academic/rep-ktm?'.http_build_query([
            'entry_period_id' => $this->period->getKey(),
        ]));
        $ktmPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ktmPdf->headers->get('content-type'));

        // Graceful fallback when KTM background is unset
        $this->get('/academic/rep-ktm?'.http_build_query([
            'entry_period_id' => $this->period->getKey(),
            'format' => 'html',
        ]))
            ->assertOk()
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Student Two')
            ->assertSee('Berlaku selama menjadi Mahasiswa')
            ->assertDontSee('alt="KTM Background"', false);

        // Uploaded KTM background rendered as base64 data URI when configured in academic_app_settings
        Storage::fake('public');
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('ktm-backgrounds/synthetic-bg.png', $tinyPng);
        AcademicAppSetting::current()->update([
            'ktm_front_bg_path' => 'ktm-backgrounds/synthetic-bg.png',
        ]);

        $this->get('/academic/rep-ktm?'.http_build_query([
            'entry_period_id' => $this->period->getKey(),
            'valid_until' => '2029-12-31',
            'format' => 'html',
        ]))
            ->assertOk()
            ->assertSee('alt="KTM Background"', false)
            ->assertSee('data:image/png;base64,', false)
            ->assertSee('Berlaku sampai');

        // 5. GET /academic/rep-rekapabsenmhs: grouped Valid/Tidak Valid A/H/I/S + Persentase Kehadiran (%)
        $this->get('/academic/rep-rekapabsenmhs?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP PRESENSI MAHASISWA')
            ->assertSee('Valid')
            ->assertSee('Tidak Valid')
            ->assertSee('Persentase Kehadiran (%)')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Student One');

        // 6. GET /academic/rep-khsmhskolektif: multi-semester KHS Kolektif HTML + PDF
        $this->get('/academic/rep-khsmhskolektif?'.http_build_query([
            'student_id' => $this->student->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('KARTU HASIL STUDI (KHS) Kolektif')
            ->assertSee('2025 Genap')
            ->assertSee((string) $this->period->name)
            ->assertSee('Indeks Prestasi Semester (IPS)')
            ->assertSee('Indeks Prestasi Komulatif (IPK)')
            ->assertSee('Ketua Prodi')
            ->assertSee('Synthetic Student One');

        $collectivePdf = $this->get('/academic/rep-khsmhskolektif?'.http_build_query([
            'student_id' => $this->student->getKey(),
            'format' => 'pdf',
        ]));
        $collectivePdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $collectivePdf->headers->get('content-type'));
    }

    public function test_batch_four_five_filter_pages_and_print_pdf_endpoints_work_end_to_end(): void
    {
        // Mark failedLectureClass unlocked so Kurikulum Mahasiswa shows "Belum Dikunci" badge cleanly
        $this->failedLectureClass->update(['is_grade_locked' => false]);

        // 1. All 5 filter pages return HTTP 200
        $this->get('/academic/repp-absensimhs')
            ->assertOk()
            ->assertSee('Mon. Presensi Mahasiswa')
            ->assertSee('s/d Pertemuan Ke')
            ->assertSee('Jumlah Tidak Masuk');

        $this->get('/academic/repp-masastudi')
            ->assertOk()
            ->assertSee('Masa Studi')
            ->assertSee('Status Semester');

        $this->get('/academic/repp-nilaikonversi')
            ->assertOk()
            ->assertSee('Laporan Nilai Konversi')
            ->assertSee('Angkatan');

        $this->get('/academic/repp-kurikulummhs')
            ->assertOk()
            ->assertSee('Kurikulum Mahasiswa')
            ->assertSee('Program Studi');

        $this->get('/academic/repp-suratketerangan')
            ->assertOk()
            ->assertSee('Surat Keterangan Mahasiswa')
            ->assertSee('Surat Keterangan Aktif');

        foreach ([
            AttendanceMonitoringReportPage::class,
            StudyDurationReportPage::class,
            GradeConversionReportPage::class,
            StudentCurriculumReportPage::class,
            StudentCertificateReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        // 2. GET /academic/rep-absensimhs: all 10 headers
        $this->get('/academic/rep-absensimhs?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'up_to_meeting' => '5',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Laporan Monitoring Presensi Mahasiswa')
            ->assertSee('No.')
            ->assertSee('NIM')
            ->assertSee('Nama')
            ->assertSee('Email')
            ->assertSee('No HP')
            ->assertSee('Semester')
            ->assertSee('Alfa')
            ->assertSee('Hadir')
            ->assertSee('Ijin')
            ->assertSee('Sakit')
            ->assertSee('Synthetic Student One');

        // 3. GET /academic/rep-masastudi: all 12 headers + Tahun/Bulan/Hari study duration
        $this->get('/academic/rep-masastudi?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'entry_year' => '2026',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN MASA STUDI')
            ->assertSee('Status Mahasiswa')
            ->assertSee('Status Semester')
            ->assertSee('Periode Masuk')
            ->assertSee('Periode Terakhir')
            ->assertSee('Tanggal Masuk')
            ->assertSee('Tanggal Keluar')
            ->assertSee('Masa Studi')
            ->assertSee('Tahun')
            ->assertSee('Bulan')
            ->assertSee('Hari')
            ->assertSee('Synthetic Student One');

        // 4. GET /academic/rep-nilaikonversi: grouped headers + clean empty state when 0 conversions
        $this->get('/academic/rep-nilaikonversi?'.http_build_query([
            'entry_year' => '2026',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN NILAI KONVERSI')
            ->assertSee('Mata Kuliah Asal')
            ->assertSee('Mata Kuliah Konversi')
            ->assertSee('Belum ada data nilai konversi mahasiswa');

        // 5. GET /academic/rep-kurikulummhs: multi-student, Belum Dikunci, Total SKS, summary box
        $this->get('/academic/rep-kurikulummhs?'.http_build_query([
            'entry_year' => '2026',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('KURIKULUM MAHASISWA')
            ->assertSee('Riwayat Nilai Mahasiswa')
            ->assertSee('Kurikulum Prodi Mahasiswa')
            ->assertSee('Belum Dikunci')
            ->assertSee('Total SKS')
            ->assertSee('Ringkasan SKS Kuliah Sesuai Kurikulum Prodi Mahasiswa')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Student Two')
            ->assertSee('page-break');

        // 6. GET /academic/rep-surataktif: 1..13, Roman numeral semester, BAAK signatory + PDF stream
        $this->get('/academic/rep-surataktif?'.http_build_query([
            'certificate_type' => 'active',
            'period_id' => $this->period->getKey(),
            'student_id' => $this->student->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('1.')
            ->assertSee('13.')
            ->assertSee('Tingkat / Semester')
            ->assertSee('III (Tiga)')
            ->assertSee('Pada Semester / Tahun')
            ->assertSee('Synthetic Father One')
            ->assertSee('Synthetic Mother One')
            ->assertSee('Kepala Biro Administrasi Akademik dan Kemahasiswaan')
            ->assertSee('NIP.');

        $certPdf = $this->get('/academic/rep-surataktif?'.http_build_query([
            'certificate_type' => 'active',
            'period_id' => $this->period->getKey(),
            'student_id' => $this->student->getKey(),
            'format' => 'pdf',
        ]));
        $certPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $certPdf->headers->get('content-type'));
    }

    public function test_disabling_use_kop_cleanly_omits_kop_header_across_reports(): void
    {
        $urls = [
            '/academic/rep-absensi?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'lecture_class_id' => $this->lectureClass->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-khsmahasiswa?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'student_id' => $this->student->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-krsmahasiswa?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'student_id' => $this->student->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-daftarmhs?'.http_build_query([
                'entry_period_ids' => [$this->period->getKey()],
                'use_kop' => '0',
            ]),
            '/academic/rep-terancamdo?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-transkrip?'.http_build_query([
                'entry_year' => '2026',
                'use_kop' => '0',
            ]),
            '/academic/rep-daftarmhstransfer?'.http_build_query([
                'entry_year' => '2026',
                'use_kop' => '0',
            ]),
            '/academic/rep-cekalmhs?'.http_build_query([
                'period_id' => $this->period->getKey(),
                'use_kop' => '0',
            ]),
            '/academic/rep-transkripsmt?'.http_build_query([
                'entry_year' => '2026',
                'use_kop' => '0',
            ]),
        ];

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('<table class="kop-table">', false);
        }
    }

    public function test_laporan_perkuliahan_five_submenus_sidebar_filter_pages_and_print_pdf_outputs(): void
    {
        // Populate synthetic planned & realized topics on the existing session for rep-perkuliahan verification.
        $this->session->update([
            'planned_topic' => 'Synthetic Planned Architecture Overview',
            'actual_topic' => 'Synthetic Realized Architecture Walkthrough',
            'status' => LectureClassSession::STATUS_COMPLETED,
        ]);

        // 1. Sidebar /academic renders Laporan > Perkuliahan containing all 5 submenus
        $this->get('/academic')
            ->assertOk()
            ->assertSee('Perkuliahan')
            ->assertSee('Jadwal Kuliah Semester Ini')
            ->assertSee('/academic/repp-jadwalkuliah')
            ->assertSee('Presentase Kehadiran Mahasiswa')
            ->assertSee('/academic/repp-prosentaseabs')
            ->assertSee('Isi Absensi Mahasiswa')
            ->assertSee('/academic/repp-isiabsensi')
            ->assertSee('Pelaksanaan Perkuliahan')
            ->assertSee('/academic/repp-perkuliahan')
            ->assertSee('MK Mengulang')
            ->assertSee('/academic/repp-mkmengulang');

        // 2. All 5 filter pages return 200 and dispatch open-report-tab cleanly
        $this->get('/academic/repp-jadwalkuliah')
            ->assertOk()
            ->assertSee('Jadwal Perkuliahan Semester Ini (Mahasiswa)')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-prosentaseabs')
            ->assertOk()
            ->assertSee('Persentase Presensi Mhs.')
            ->assertSee('Tampilkan Kontak?')
            ->assertSee('Ulang KOP');

        $this->get('/academic/repp-isiabsensi')
            ->assertOk()
            ->assertSee('Isi Presensi Mahasiswa')
            ->assertSee('Sebaran Prodi Kelas');

        $this->get('/academic/repp-perkuliahan')
            ->assertOk()
            ->assertSee('Jurnal/Pelaksanaan Kuliah')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-mkmengulang')
            ->assertOk()
            ->assertSee('Mata Kuliah Mengulang')
            ->assertSee('Unit Kerja');

        foreach ([
            SemesterScheduleReportPage::class,
            AttendancePercentageReportPage::class,
            AttendanceFillReportPage::class,
            ClassJournalReportPage::class,
            RepeatingCoursesReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        // 3. GET /academic/rep-jadwalkuliah returns 200 with heading + all 10 column headers
        $this->get('/academic/rep-jadwalkuliah?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('JADWAL PERKULIAHAN SEMESTER INI (MAHASISWA)')
            ->assertSee('No')
            ->assertSee('Hari')
            ->assertSee('Tanggal')
            ->assertSee('Jam Mulai')
            ->assertSee('Jam Selesai')
            ->assertSee('Jenis Pertemuan')
            ->assertSee('Metode Pembelajaran')
            ->assertSee('Kuliah')
            ->assertSee('Ruang')
            ->assertSee('Dosen Pengajar')
            ->assertSee('Synthetic Student One')
            ->assertSee('SYN101 - Synthetic Software Engineering (SYN-A)')
            ->assertSee('Senin');

        // 4. GET /academic/rep-prosentaseabs returns 200 with grouped Valid/Tidak Valid + contact toggle
        $this->get('/academic/rep-prosentaseabs?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'show_contact' => '0',
            'format' => 'html',
            'use_kop' => '1',
            'repeat_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN PERSENTASE PRESENSI MAHASISWA')
            ->assertSee('Valid')
            ->assertSee('Tidak Valid')
            ->assertSee('Alfa')
            ->assertSee('Hadir')
            ->assertSee('Ijin')
            ->assertSee('Sakit')
            ->assertSee('Persentase')
            ->assertSee('Peserta Reguler')
            ->assertSee('Ketua Prodi')
            ->assertDontSee('No HP')
            ->assertSee('Synthetic Student One');

        $this->get('/academic/rep-prosentaseabs?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'show_contact' => '1',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Email')
            ->assertSee('No HP')
            ->assertSee('synthetic.student.01@campus.test')
            ->assertSee('081200000001');

        // 5. GET /academic/rep-isiabsensi returns 200 with TATAP MUKA, Paraf rows, and att-h / att-abs styling
        $this->get('/academic/rep-isiabsensi?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('ISI PRESENSI MAHASISWA')
            ->assertSee('TATAP MUKA')
            ->assertSee('Peserta Reguler')
            ->assertSee('Paraf Ketua Kelas')
            ->assertSee('Paraf Dosen')
            ->assertSee('att-h', false)
            ->assertSee('att-abs', false)
            ->assertSee('Synthetic Student One');

        // 6. GET /academic/rep-perkuliahan returns 200 with JURNAL PERKULIAHAN + all 11 headers + PDF stream
        $this->get('/academic/rep-perkuliahan?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('JURNAL PERKULIAHAN')
            ->assertSee('TATAP MUKA KE')
            ->assertSee('HARI/TANGGAL')
            ->assertSee('MULAI')
            ->assertSee('SELESAI')
            ->assertSee('RUANG')
            ->assertSee('STATUS')
            ->assertSee('RENCANA MATERI')
            ->assertSee('REALISASI MATERI')
            ->assertSee('KEHADIRAN MHS')
            ->assertSee('PENGAJAR')
            ->assertSee('TANDA TANGAN')
            ->assertSee('Synthetic Planned Architecture Overview')
            ->assertSee('Synthetic Realized Architecture Walkthrough')
            ->assertSee('(1 / 2)');

        $journalPdf = $this->get('/academic/rep-perkuliahan?'.http_build_query([
            'period_id' => $this->period->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $journalPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $journalPdf->headers->get('content-type'));

        // 7. GET /academic/rep-mkmengulang returns 200 with 6 headers + disabled Detail button + detected repeating course
        $this->get('/academic/rep-mkmengulang?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR MATA KULIAH MENGULANG')
            ->assertSee('NO')
            ->assertSee('KURIKULUM')
            ->assertSee('KODE')
            ->assertSee('NAMA MATA KULIAH')
            ->assertSee('JUMLAH MHS')
            ->assertSee('LINK')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Software Engineering')
            ->assertSee('Detail')
            ->assertSee('/academic/rep-mhsmkmengulang', false)
            ->assertSee('target="_blank"', false);
    }

    public function test_laporan_sidebar_sevima_ordering_and_perkuliahan_items_six_to_ten_end_to_end(): void
    {
        // 1. Verify exact SEVIMA ordering: Laporan Manual -> Mahasiswa -> Perkuliahan,
        // and all 10 items inside Laporan > Perkuliahan in exact order 1..10.
        $dashboardResponse = $this->get('/academic')->assertOk();
        $html = (string) $dashboardResponse->getContent();

        $laporanSectionPos = strpos($html, 'Laporan Manual');
        $this->assertNotFalse($laporanSectionPos, 'Laporan Manual group must appear in /academic sidebar.');
        $laporanHtml = substr($html, $laporanSectionPos);

        $posManual = strpos($laporanHtml, 'Laporan Manual');
        $posMahasiswa = strpos($laporanHtml, '/academic/repp-absensi');
        $posPerkuliahan = strpos($laporanHtml, '/academic/repp-jadwalkuliah');

        $this->assertNotFalse($posManual);
        $this->assertNotFalse($posMahasiswa);
        $this->assertNotFalse($posPerkuliahan);
        $this->assertTrue($posManual < $posMahasiswa && $posMahasiswa < $posPerkuliahan, 'Expected Laporan Manual < Mahasiswa < Perkuliahan.');

        $dashboardResponse->assertSeeInOrder([
            'Jadwal Kuliah Semester Ini',
            'Presentase Kehadiran Mahasiswa',
            'Isi Absensi Mahasiswa',
            'Pelaksanaan Perkuliahan',
            'MK Mengulang',
            'Laporan Kuesioner',
            'Berita Acara Ujian',
            'Kartu Ujian',
            'Kurikulum Prodi',
            'Silabus Mata Kuliah',
        ]);

        // 2. All 5 new filter pages return HTTP 200 and dispatch open-report-tab
        $this->get('/academic/repp-angket')
            ->assertOk()
            ->assertSee('Laporan Kuesioner')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-absensiujian')
            ->assertOk()
            ->assertSee('Berita Acara Ujian')
            ->assertSee('Semua Peserta Kelas')
            ->assertSee('Kelompok Peserta Ujian')
            ->assertSee('Halaman Berita Acara Ujian');

        $this->get('/academic/repp-kartuujian')
            ->assertOk()
            ->assertSee('Kartu Ujian')
            ->assertSee('Tampilkan');

        $this->get('/academic/repp-kurikulumprodi')
            ->assertOk()
            ->assertSee('Laporan Daftar Kurikulum Prodi')
            ->assertSee('Tahun Kurikulum');

        $this->get('/academic/repp-silabus')
            ->assertOk()
            ->assertSee('Silabus Mata Kuliah')
            ->assertSee('Pilih Jika hanya ingin menampilkan 1 Mata Kuliah');

        foreach ([
            QuestionnaireReportPage::class,
            ExamMinutesReportPage::class,
            ExamCardReportPage::class,
            StudyProgramCurriculumReportPage::class,
            CourseSyllabusReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        // 3. GET /academic/rep-angket returns 200 with empty-questions notice & formula legend
        $this->get('/academic/rep-angket?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN KUESIONER')
            ->assertSee('Jumlah Responden: 0/2')
            ->assertSee('Pertanyaan kuesioner pada periode ini belum dimasukkan')
            ->assertSee('Skala Nilai')
            ->assertSee('Rerata Per Kategori');

        // 4. GET /academic/rep-absensiujian returns 200 with DAFTAR HADIR UAS, TANDA TANGAN, red legend, and BERITA ACARA UJIAN page
        $this->get('/academic/rep-absensiujian?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'exam_type' => 'UAS',
            'show_minutes_page' => '1',
            'show_signature' => '1',
            'per_page' => '30',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('DAFTAR HADIR UAS')
            ->assertSee('TANDA TANGAN')
            ->assertSee('flag-red', false)
            ->assertSee('* Mahasiswa masih memiliki tunggakan')
            ->assertSee('** Kehadiran mahasiswa kurang dari batas minimal')
            ->assertSee('*** Mahasiswa memiliki tunggakan keuangan dan kehadiran kurang dari batas minimal.')
            ->assertSee('BERITA ACARA UJIAN')
            ->assertSee('Synthetic Student One')
            ->assertSee('Synthetic Student Two');

        // 5. GET /academic/rep-kartuujian returns 200 with KARTU UAS, Memenuhi/Tidak Memenuhi, PARAF DOSEN, Ketua Prodi, 5-point Catatan + PDF
        $this->get('/academic/rep-kartuujian?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'exam_type' => 'UAS',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('KARTU UAS')
            ->assertSee('Memenuhi')
            ->assertSee('Tidak Memenuhi')
            ->assertSee('PARAF DOSEN')
            ->assertSee('Ketua Prodi')
            ->assertSee('Catatan :')
            ->assertSee('Kartu ujian harus tetap dibawa selama ujian')
            ->assertSee('Bagi mahasiswa yang melanggar ketentuan di atas, tidak diperkenankan mengikuti ujian.');

        $examCardPdf = $this->get('/academic/rep-kartuujian?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'exam_type' => 'UAS',
            'student_id' => $this->student->getKey(),
            'format' => 'pdf',
        ]));
        $examCardPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $examCardPdf->headers->get('content-type'));

        // 6. GET /academic/rep-kurikulumprodi returns 200 with all 9 headers + yellow empty banner when 0 courses in selected year
        $this->get('/academic/rep-kurikulumprodi?'.http_build_query([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '1999',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR KURIKULUM PROGRAM STUDI')
            ->assertSee('Tidak ada data yang ditemukan')
            ->assertSee('No.')
            ->assertSee('Kode')
            ->assertSee('Matakuliah')
            ->assertSee('Konsentrasi')
            ->assertSee('SKS')
            ->assertSee('Nilai Minimal')
            ->assertSee('Semester')
            ->assertSee('Wajib/Pilihan')
            ->assertSee('Paket?')
            ->assertSee('Data tidak ditemukan.');

        // 7. GET /academic/rep-silabus returns 200 with RPS sections, (1)..(8), Rencana Evaluasi + PDF stream
        $this->get('/academic/rep-silabus?'.http_build_query([
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('RENCANA PEMBELAJARAN SEMESTER')
            ->assertSee('OTORISASI')
            ->assertSee('CPL-PRODI')
            ->assertSee('Rencana Pembelajaran')
            ->assertSee('(1)')
            ->assertSee('(2)')
            ->assertSee('(3)')
            ->assertSee('(4)')
            ->assertSee('(5)')
            ->assertSee('(6)')
            ->assertSee('(7)')
            ->assertSee('(8)')
            ->assertSee('Rencana Evaluasi')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Software Engineering');

        $syllabusPdf = $this->get('/academic/rep-silabus?'.http_build_query([
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'format' => 'pdf',
        ]));
        $syllabusPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $syllabusPdf->headers->get('content-type'));
    }

    public function test_repeating_course_detail_and_perkuliahan_items_eleven_to_fourteen_end_to_end(): void
    {
        // 1. Sidebar ordering on GET /academic under Laporan > Perkuliahan contains items 1..14 in exact order
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Jadwal Kuliah Semester Ini',
                'Presentase Kehadiran Mahasiswa',
                'Isi Absensi Mahasiswa',
                'Pelaksanaan Perkuliahan',
                'MK Mengulang',
                'Laporan Kuesioner',
                'Berita Acara Ujian',
                'Kartu Ujian',
                'Kurikulum Prodi',
                'Silabus Mata Kuliah',
                'Distribusi KRS Mahasiswa',
                'Daftar Matakuliah',
                'Mahasiswa Tercekal Ujian',
                'Rekap Edom Mahasiswa',
            ]);

        // 2. rep-mkmengulang renders active Detail link -> rep-mhsmkmengulang returns 200 with repeating student
        $this->get('/academic/rep-mkmengulang?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
        ]))
            ->assertOk()
            ->assertSee('/academic/rep-mhsmkmengulang', false)
            ->assertSee('target="_blank"', false);

        $this->get('/academic/rep-mhsmkmengulang?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'course_id' => $this->course->getKey(),
            'curriculum_year' => '2026',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN MAHASISWA MENGULANG MATA KULIAH')
            ->assertSee('SYN101 - SYNTHETIC SOFTWARE ENGINEERING (TAHUN KURIKULUM 2026)')
            ->assertSee('NO')
            ->assertSee('MAHASISWA')
            ->assertSee('PERIODE MENGULANG')
            ->assertSee('2026990001 - Synthetic Student One');

        // 3. All 4 filter pages return 200 and dispatch open-report-tab
        $this->get('/academic/repp-distribusikrsmhs')
            ->assertOk()
            ->assertSee('Laporan Distribusi KRS Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-matakuliah')
            ->assertOk()
            ->assertSee('Daftar matakuliah')
            ->assertSee('Koordinator Mata Kuliah');

        $this->get('/academic/repp-cekalujian')
            ->assertOk()
            ->assertSee('Mahasiswa Tercekal Ujian')
            ->assertSee('Unit Akademik');

        $this->get('/academic/repp-rekapedommhs')
            ->assertOk()
            ->assertSee('Laporan Rekap Angket Mahasiswa')
            ->assertSee('Status Angket');

        foreach ([
            KrsDistributionReportPage::class,
            CourseReportPage::class,
            ExamBlockedStudentsReportPage::class,
            EdomRecapReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        // 4. GET /academic/rep-distribusikrsmhs returns 200 + dynamic study system column(s) + PDF stream
        $this->get('/academic/rep-distribusikrsmhs?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DISTRIBUSI KRS MAHASISWA')
            ->assertSee('NIM')
            ->assertSee('NAMA')
            ->assertSee('ANGKATAN')
            ->assertSee('Reguler')
            ->assertSee('Total')
            ->assertSee('Synthetic Student One');

        $distPdf = $this->get('/academic/rep-distribusikrsmhs?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'format' => 'pdf',
        ]));
        $distPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $distPdf->headers->get('content-type'));

        // 5. GET /academic/rep-matakuliah returns 200 with all 15 headers + yellow empty banner on unmatched year
        $this->get('/academic/rep-matakuliah?'.http_build_query([
            'curriculum_year' => '2026',
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR MATA KULIAH')
            ->assertSee('No.')
            ->assertSee('Kode')
            ->assertSee('Nama Matakuliah')
            ->assertSee('Jumlah SKS')
            ->assertSee('SKS Tatap Muka')
            ->assertSee('SKS Praktikum')
            ->assertSee('SKS Praktek Lapangan')
            ->assertSee('SKS Simulasi')
            ->assertSee('Unit/Prodi Pengampu')
            ->assertSee('Koordinator Matakuliah')
            ->assertSee('MKU')
            ->assertSee('SAP')
            ->assertSee('Silabus')
            ->assertSee('Bahan Ajar')
            ->assertSee('Diktat')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Software Engineering');

        $this->get('/academic/rep-matakuliah?'.http_build_query([
            'curriculum_year' => '1999',
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Tidak ada data yang ditemukan')
            ->assertSee('Data tidak ditemukan.');

        // 6. GET /academic/rep-cekalujian returns 200 with Cekal UTS, Cekal UAS, Kehadiran kurang for low-attendance student
        $this->get('/academic/rep-cekalujian?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('MAHASISWA TERCEKAL UJIAN')
            ->assertSee('Cekal UTS')
            ->assertSee('Cekal UAS')
            ->assertSee('Kehadiran kurang')
            ->assertSee('Synthetic Student Two');

        // 7. GET /academic/rep-rekapedommhs returns 200 with all 9 headers
        $this->get('/academic/rep-rekapedommhs?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'questionnaire_status' => 'all',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN REKAP ANGKET MAHASISWA')
            ->assertSee('No.')
            ->assertSee('NIM')
            ->assertSee('Nama')
            ->assertSee('Program Studi')
            ->assertSee('Kelas')
            ->assertSee('Jumlah Dosen')
            ->assertSee('Mengisi')
            ->assertSee('Valid')
            ->assertSee('Belum Valid')
            ->assertSee('Synthetic Student One');
    }

    public function test_laporan_dosen_sidebar_ordering_filter_pages_and_all_five_reports_end_to_end(): void
    {
        // Populate synthetic demographic details & completed lecture session for Laporan > Dosen assertions.
        $this->advisor->update([
            'gender' => 'L',
            'birth_place' => 'Synthetic City',
            'birth_date' => '1980-01-15',
            'home_address' => 'Jl. Synthetic Lecturer No. 7',
            'campus_email' => 'synthetic.advisor@campus.test',
            'phone' => '081200009999',
        ]);

        $this->session->update([
            'status' => LectureClassSession::STATUS_COMPLETED,
        ]);

        // 1. Sidebar ordering on GET /academic under Laporan:
        // Laporan Manual -> Mahasiswa -> Perkuliahan -> Dosen (items 1..5 in exact order)
        $dashboardResponse = $this->get('/academic')->assertOk();
        $html = (string) $dashboardResponse->getContent();

        $laporanSectionPos = strpos($html, 'Laporan Manual');
        $this->assertNotFalse($laporanSectionPos, 'Laporan Manual group must appear in /academic sidebar.');
        $laporanHtml = substr($html, $laporanSectionPos);

        $posManual = strpos($laporanHtml, 'Laporan Manual');
        $posMahasiswa = strpos($laporanHtml, '/academic/repp-absensi');
        $posPerkuliahan = strpos($laporanHtml, '/academic/repp-jadwalkuliah');
        $posDosen = strpos($laporanHtml, '/academic/repp-jadwalajar');

        $this->assertNotFalse($posManual);
        $this->assertNotFalse($posMahasiswa);
        $this->assertNotFalse($posPerkuliahan);
        $this->assertNotFalse($posDosen);
        $this->assertTrue(
            $posManual < $posMahasiswa && $posMahasiswa < $posPerkuliahan && $posPerkuliahan < $posDosen,
            'Expected Laporan Manual < Mahasiswa < Perkuliahan < Dosen in /academic sidebar.',
        );

        $dashboardResponse->assertSeeInOrder([
            'Jadwal Mengajar Semester Dosen',
            'Daftar Dosen',
            'Rasio Dosen',
            'Rekap Presensi Dosen',
            'SK Jadwal Mengajar Dosen',
        ]);

        // 2. All 5 new filter pages return 200 and dispatch open-report-tab cleanly
        $this->get('/academic/repp-jadwalajar')
            ->assertOk()
            ->assertSee('Jadwal Semester Dosen')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-daftardosen')
            ->assertOk()
            ->assertSee('Daftar Dosen')
            ->assertSee('Tampilkan Home Base?')
            ->assertSee('Tampilkan Jabatan Fungsional?');

        $this->get('/academic/repp-rasiodosenins')
            ->assertOk()
            ->assertSee('Rasio Dosen')
            ->assertSee('Unit Kerja');

        $this->get('/academic/repp-rekapabsendosen')
            ->assertOk()
            ->assertSee('Rekap Presensi Dosen')
            ->assertSee('Ulang KOP');

        $this->get('/academic/repp-jadwalmengajar')
            ->assertOk()
            ->assertSee('Jadwal Mengajar Dosen')
            ->assertSee('Tampilkan Peserta');

        foreach ([
            LecturerSemesterScheduleReportPage::class,
            LecturerListReportPage::class,
            LecturerRatioReportPage::class,
            LecturerAttendanceRecapReportPage::class,
            LecturerTeachingSkReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        // 3. GET /academic/rep-jadwalajar returns 200 with heading + all 7 headers + synthetic schedule row
        $this->get('/academic/rep-jadwalajar?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'lecturer_id' => $this->advisor->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('JADWAL PERKULIAHAN PERIODE')
            ->assertSee('No')
            ->assertSee('Tanggal')
            ->assertSee('Hari')
            ->assertSee('Jam Mulai')
            ->assertSee('Jam Selesai')
            ->assertSee('Kuliah')
            ->assertSee('Ruang')
            ->assertSee('199001012020011099')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('SYN101 - Synthetic Software Engineering (SYN-A)')
            ->assertSee('07 Sep 2026');

        // 4. GET /academic/rep-daftardosen returns 200 with 11 base headers + toggled extra columns
        $this->get('/academic/rep-daftardosen?'.http_build_query([
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR DOSEN')
            ->assertSee('SEMUA GOLONGAN')
            ->assertSee('SEMUA JENJANG')
            ->assertSee('SEMUA JABATAN FUNGSIONAL')
            ->assertSee('SEMUA JABATAN STRUKTURAL')
            ->assertSee('SEMUA STATUS AKTIF')
            ->assertSee('No')
            ->assertSee('NIP')
            ->assertSee('NIDN')
            ->assertSee('Nama Pegawai')
            ->assertSee('JK')
            ->assertSee('Tempat Lahir')
            ->assertSee('Tgl. Lahir')
            ->assertSee('Agama')
            ->assertSee('Alamat')
            ->assertSee('Email')
            ->assertSee('No. HP')
            ->assertDontSee('<th class="text-left">Home Base</th>', false)
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('15 Januari 1980');

        $this->get('/academic/rep-daftardosen?'.http_build_query([
            'show_homebase' => '1',
            'show_functional_position' => '1',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Home Base')
            ->assertSee('Jabatan Fungsional');

        // 5. GET /academic/rep-rasiodosenins returns 200 with grouped Jumlah -> Dosen / MHS, Persentase, Rasio Dosen, Total, 1 :
        $this->get('/academic/rep-rasiodosenins?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Rasio Dosen Periode')
            ->assertSee('Jumlah')
            ->assertSee('Dosen')
            ->assertSee('MHS')
            ->assertSee('Persentase')
            ->assertSee('Rasio Dosen')
            ->assertSee('Total')
            ->assertSee('1 : ');

        // 6. GET /academic/rep-rekapabsendosen returns 200 with REKAP PRESENSI DOSEN, NIP, Alfa, Hadir, %, Keterangan, Ketua Prodi
        $this->get('/academic/rep-rekapabsendosen?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'format' => 'html',
            'use_kop' => '1',
            'repeat_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP PRESENSI DOSEN')
            ->assertSee('NIP')
            ->assertSee('Alfa')
            ->assertSee('Hadir')
            ->assertSee('%')
            ->assertSee('Keterangan')
            ->assertSee('A : Alfa')
            ->assertSee('H : Hadir')
            ->assertSee('Ketua Prodi')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('100.00 %');

        // 7. GET /academic/rep-jadwalmengajar returns 200 with all 10 headers, Total SKS, Ketua Prodi, Peserta toggle, and PDF stream
        $this->get('/academic/rep-jadwalmengajar?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'lecturer_id' => $this->advisor->getKey(),
            'show_participants' => '0',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('JADWAL PERKULIAHAN PERIODE')
            ->assertSee('No')
            ->assertSee('Kode')
            ->assertSee('Mata Kuliah')
            ->assertSee('SKS Ajar')
            ->assertSee('Smt')
            ->assertSee('Kelas')
            ->assertSee('Program Studi')
            ->assertSee('Hari')
            ->assertSee('Waktu')
            ->assertSee('Ruang')
            ->assertSee('Total SKS')
            ->assertSee('Ketua Prodi')
            ->assertDontSee('<th>Peserta</th>', false)
            ->assertSee('3.00')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Software Engineering');

        $this->get('/academic/rep-jadwalmengajar?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'lecturer_id' => $this->advisor->getKey(),
            'show_participants' => '1',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Peserta');

        $teachingSkPdf = $this->get('/academic/rep-jadwalmengajar?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'lecturer_id' => $this->advisor->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $teachingSkPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $teachingSkPdf->headers->get('content-type'));
    }

    public function test_laporan_dosen_items_six_to_ten_sidebar_ordering_filter_pages_and_outputs(): void
    {
        // Mark session 1 completed and add a 2nd completed session in Sep 2026 so REALISASI = 3 SKS x 2 sessions = 6.
        $this->session->update([
            'session_date' => '2026-09-07',
            'status' => LectureClassSession::STATUS_COMPLETED,
        ]);

        LectureClassSession::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'session_number' => 2,
            'session_date' => '2026-09-14',
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'status' => LectureClassSession::STATUS_COMPLETED,
        ]);

        // Add a synthetic advising consultation note for Jurnal Perwalian verification.
        $akm = StudentSemesterStatus::query()
            ->where('student_id', $this->student->getKey())
            ->where('ref_academic_period_id', $this->period->getKey())
            ->firstOrFail();

        StudentConsultationNote::query()->create([
            'student_semester_status_id' => $akm->getKey(),
            'student_id' => $this->student->getKey(),
            'advisor_employee_id' => $this->advisor->getKey(),
            'consultation_date' => '2026-09-02',
            'notes' => 'Synthetic KRS study plan consultation topic',
        ]);

        // 1. Sidebar ordering on GET /academic under Laporan > Dosen includes items 1..10 in exact order
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Jadwal Mengajar Semester Dosen',
                'Daftar Dosen',
                'Rasio Dosen',
                'Rekap Presensi Dosen',
                'SK Jadwal Mengajar Dosen',
                'Rekap Jadwal Mengajar Dosen',
                'Distribusi Dosen Wali',
                'Jurnal Perwalian',
                'Dosen Pembimbing',
                'Honorarium Dosen',
            ]);

        // 2. All 5 filter pages return 200 and dispatch open-report-tab cleanly
        $this->get('/academic/repp-rekapmengajar')
            ->assertOk()
            ->assertSee('Rekap Jadwal Mengajar Dosen')
            ->assertSee('Tampilkan Total SKS');

        $this->get('/academic/repp-distribusidosenwali')
            ->assertOk()
            ->assertSee('Distribusi Dosen Wali')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-jurnalperwalian')
            ->assertOk()
            ->assertSee('Jurnal Perwalian')
            ->assertSee('Unit Kerja');

        $this->get('/academic/repp-dpa')
            ->assertOk()
            ->assertSee('Mahasiswa Bimbingan')
            ->assertSee('Jenis Bimbingan');

        $this->get('/academic/repp-honordosen')
            ->assertOk()
            ->assertSee('Honorarium Dosen')
            ->assertSee('Jenis Pegawai');

        foreach ([
            LecturerScheduleRecapReportPage::class,
            AdvisorDistributionReportPage::class,
            AdvisingJournalReportPage::class,
            AdvisorStudentsReportPage::class,
            LecturerHonorariumReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        // 3. GET /academic/rep-rekapmengajar returns 200 with all 11 headers + Total SKS when enabled
        $this->get('/academic/rep-rekapmengajar?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'show_total_sks' => '1',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP JADWAL MENGAJAR PERIODE')
            ->assertSee('No')
            ->assertSee('Kode')
            ->assertSee('Mata Kuliah')
            ->assertSee('SKS')
            ->assertSee('Smt')
            ->assertSee('Kelas')
            ->assertSee('NIP')
            ->assertSee('Dosen Pengajar')
            ->assertSee('Jadwal')
            ->assertSee('Kuota')
            ->assertSee('Peserta')
            ->assertSee('Total SKS')
            ->assertSee('SYN101')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('Senin, 08:00 s.d 10:30')
            ->assertSee('Ketua Prodi');

        // 4. GET /academic/rep-distribusidosenwali returns 200 with grouped Angkatan + dynamic cohort year + Total
        $this->get('/academic/rep-distribusidosenwali?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DISTRIBUSI DOSEN WALI')
            ->assertSee('Angkatan')
            ->assertSee('2026')
            ->assertSee('Total')
            ->assertSee('199001012020011099-Dr. Synthetic Advisor Lecturer, M.Kom.');

        // 5. GET /academic/rep-jurnalperwalian returns 200 with all 7 headers + synthetic consultation row
        $this->get('/academic/rep-jurnalperwalian?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('JURNAL PERWALIAN')
            ->assertSee('No')
            ->assertSee('NIM')
            ->assertSee('Nama')
            ->assertSee('Nama Dosen')
            ->assertSee('Angkatan')
            ->assertSee('Tanggal Konsultasi')
            ->assertSee('Topik Konsultasi')
            ->assertSee('2 September 2026')
            ->assertSee('Synthetic KRS study plan consultation topic');

        // 6. GET /academic/rep-dpa returns 200 for academic, proposal, and thesis guidance types
        $this->get('/academic/rep-dpa?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'guidance_type' => 'academic',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DOSEN PEMBIMBING AKADEMIK')
            ->assertSee('No.')
            ->assertSee('NIM')
            ->assertSee('Nama')
            ->assertSee('No. HP')
            ->assertSee('Email')
            ->assertSee('Semester')
            ->assertSee('2026990001')
            ->assertSee('Synthetic Student One');

        $this->get('/academic/rep-dpa?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'guidance_type' => 'proposal',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DOSEN PEMBIMBING PROPOSAL');

        $this->get('/academic/rep-dpa?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'guidance_type' => 'thesis',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DOSEN PEMBIMBING TUGAS AKHIR');

        // 7. GET /academic/rep-honordosen returns 200 verifying REALISASI = SKS x KEHADIRAN (3 x 2 = 6) + PDF stream
        $honorResponse = $this->get('/academic/rep-honordosen?'.http_build_query([
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]));

        $honorResponse
            ->assertOk()
            ->assertSee('HONORARIUM DOSEN')
            ->assertSee('SKS')
            ->assertSee('KEHADIRAN')
            ->assertSee('REALISASI')
            ->assertSee('PPH 5%')
            ->assertSee('TOTAL DITERIMA KESELURUHAN')
            ->assertSee('SYN101 - Synthetic Software Engineering')
            ->assertSee('Synthetic Advisor Lecturer');

        // Verify exact REALISASI = SKS (3) x KEHADIRAN (2) = 6 via service calculation as well as rendered row.
        $honorData = app(\App\Services\Academic\AcademicReportService::class)->buildLecturerHonorariumReportData([
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
        ]);
        $this->assertNotEmpty($honorData['rows']);
        $this->assertSame(3.0, (float) $honorData['rows'][0]['sks_t']);
        $this->assertSame(2, (int) $honorData['rows'][0]['att_t']);
        $this->assertSame(6.0, (float) $honorData['rows'][0]['real_t']);

        $honorPdf = $this->get('/academic/rep-honordosen?'.http_build_query([
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $honorPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $honorPdf->headers->get('content-type'));
    }

    public function test_laporan_dosen_items_eleven_to_fourteen_sidebar_ordering_filter_pages_and_outputs(): void
    {
        // Partially fill synthetic advisor biodata (campus_email + birth_place filled; personal_email + alma_mater_university blank)
        $this->advisor->update([
            'birth_place' => 'Synthetic City',
            'campus_email' => 'advisor.synthetic@campus.test',
            'personal_email' => null,
            'alma_mater_university' => null,
        ]);

        // Add explicit lecturer attendance records: session 1 = present (H -> att-h), session 2 = absent (A -> att-abs)
        $this->session->update([
            'session_date' => '2026-09-07',
            'status' => LectureClassSession::STATUS_COMPLETED,
        ]);

        $secondSession = LectureClassSession::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'session_number' => 2,
            'session_date' => '2026-09-14',
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'status' => LectureClassSession::STATUS_COMPLETED,
        ]);

        LectureClassSessionLecturer::query()->create([
            'lecture_class_session_id' => $this->session->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'attendance_status' => LectureClassSessionLecturer::STATUS_PRESENT,
        ]);

        LectureClassSessionLecturer::query()->create([
            'lecture_class_session_id' => $secondSession->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'attendance_status' => LectureClassSessionLecturer::STATUS_ABSENT,
        ]);

        // Create synthetic EDOM category, scale question, and 1 student response to verify real average + predicate calculation
        $category = EdomCategory::query()->firstOrCreate(
            ['name' => 'Capaian Pembelajaran'],
            ['sort_order' => 1],
        );

        $question = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $this->period->getKey(),
            'edom_category_id' => $category->getKey(),
            'category' => $category->name,
            'question_type' => QuestionnaireQuestion::TYPE_SCALE,
            'question_text' => 'Synthetic EDOM question text',
            'sort_order' => 1,
            'is_essay' => false,
            'is_active' => true,
        ]);

        $enrollment = LectureClassEnrollment::query()
            ->where('lecture_class_id', $this->lectureClass->getKey())
            ->where('student_id', $this->student->getKey())
            ->firstOrFail();

        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $this->lectureClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'lecture_class_enrollment_id' => $enrollment->getKey(),
            'questionnaire_question_id' => $question->getKey(),
            'score' => 4,
            'submitted_at' => now(),
        ]);

        // 1. Sidebar ordering on GET /academic under Laporan > Dosen includes items 1..14 in exact order
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Jadwal Mengajar Semester Dosen',
                'Daftar Dosen',
                'Rasio Dosen',
                'Rekap Presensi Dosen',
                'SK Jadwal Mengajar Dosen',
                'Rekap Jadwal Mengajar Dosen',
                'Distribusi Dosen Wali',
                'Jurnal Perwalian',
                'Dosen Pembimbing',
                'Honorarium Dosen',
                'Kelengkapan Biodata Dosen',
                'Detail Presensi Dosen',
                'Laporan EDOM Per Dosen',
                'Rekap Beban SKS Ajar',
            ]);

        // 2. All 4 new filter pages return 200 and dispatch open-report-tab cleanly
        $this->get('/academic/repp-kelengkapanbiodosen')
            ->assertOk()
            ->assertSee('Kelengkapan Biodata Dosen')
            ->assertSee('Unit Kerja')
            ->assertSee('Status Aktif')
            ->assertSee('Jenis Pegawai')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        $this->get('/academic/repp-isiabsensidosen')
            ->assertOk()
            ->assertSee('Isi Presensi Dosen')
            ->assertSee('Periode Akademik')
            ->assertSee('Program Studi')
            ->assertSee('Kelas Perkuliahan');

        $this->get('/academic/repp-rekapedomdosen')
            ->assertOk()
            ->assertSee('Laporan EDOM')
            ->assertSee('Homebase Dosen')
            ->assertSee('Template');

        $this->get('/academic/repp-bebansksajar')
            ->assertOk()
            ->assertSee('Rekapitulasi')
            ->assertSee('Beban SKS Ajar Dosen')
            ->assertSee('Periode Akademik')
            ->assertSee('Unit Kerja');

        foreach ([
            LecturerBiodataCompletenessReportPage::class,
            LecturerAttendanceFillReportPage::class,
            LecturerTeachingSksRecapReportPage::class,
        ] as $pageClass) {
            Livewire::test($pageClass)
                ->call('openInNewTab')
                ->assertHasNoFormErrors()
                ->assertDispatched('open-report-tab');
        }

        Livewire::test(LecturerEdomReportPage::class)
            ->fillForm(['template' => 'detail'])
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3. GET /academic/rep-kelengkapanbiodosen returns 200 with all 15 headers, completeness indicators, and valid PDF
        $this->get('/academic/rep-kelengkapanbiodosen?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('KELENGKAPAN BIODATA DOSEN')
            ->assertSee('No.')
            ->assertSee('NIP')
            ->assertSee('Nama')
            ->assertSee('NIDN')
            ->assertSee('Tempat Lahir')
            ->assertSee('Tanggal Lahir')
            ->assertSee('Agama')
            ->assertSee('Alamat Rumah')
            ->assertSee('No. Telepon')
            ->assertSee('Email Kampus')
            ->assertSee('Email Pribadi')
            ->assertSee('Jab. Fungsional')
            ->assertSee('Jab. Struktural')
            ->assertSee('Pend. Terakhir')
            ->assertSee('Universitas Asal')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('sym-ok', false)
            ->assertSee('sym-no', false);

        $biodataPdf = $this->get('/academic/rep-kelengkapanbiodosen?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $biodataPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $biodataPdf->headers->get('content-type'));

        // 4. GET /academic/rep-isiabsensidosen returns 200 with ISI PRESENSI DOSEN, TATAP MUKA, att-h & att-abs styling
        $this->get('/academic/rep-isiabsensidosen?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'lecture_class_id' => $this->lectureClass->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('ISI PRESENSI DOSEN')
            ->assertSee('TATAP MUKA')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee('att-h', false)
            ->assertSee('att-abs', false);

        // 5. GET /academic/rep-rekapedomdosen returns 200 for BOTH templates + PDF stream + pure predicate helper check
        $service = app(\App\Services\Academic\AcademicReportService::class);
        $this->assertSame('-', $service->resolveEdomPredicate(null, 1));
        $this->assertSame('-', $service->resolveEdomPredicate(4.0, 0));
        $this->assertSame('Sangat Baik', $service->resolveEdomPredicate(4.0, 2));
        $this->assertSame('Baik', $service->resolveEdomPredicate(75.0, 2));
        $this->assertSame('Cukup', $service->resolveEdomPredicate(60.0, 2));
        $this->assertSame('Kurang', $service->resolveEdomPredicate(40.0, 2));

        $this->get('/academic/rep-rekapedomdosen?'.http_build_query([
            'homebase_unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'academic_period_id' => $this->period->getKey(),
            'template' => 'recap',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Rekapitulasi EDOM Dosen')
            ->assertSee('No')
            ->assertSee('Periode')
            ->assertSee('NIP')
            ->assertSee('Dosen')
            ->assertSee('Homebase Dosen')
            ->assertSee('Kurikulum')
            ->assertSee('Kode Mata Kuliah')
            ->assertSee('Mata Kuliah')
            ->assertSee('Kelas')
            ->assertSee('Kategori Edom')
            ->assertSee('Rerata per Kategori')
            ->assertSee('Predikat Kategori')
            ->assertSee('Capaian Pembelajaran')
            ->assertSee('4,00')
            ->assertSee('Sangat Baik');

        $this->get('/academic/rep-rekapedomdosen?'.http_build_query([
            'homebase_unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'academic_period_id' => $this->period->getKey(),
            'template' => 'detail',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Laporan EDOM')
            ->assertSee('Kategori')
            ->assertSee('Predikat')
            ->assertSee('Responden')
            ->assertSee('Prosentase Pengisian')
            ->assertSee('Rerata per Kelas')
            ->assertSee('Total Rerata Semua Kelas')
            ->assertSee('Keterangan :')
            ->assertSee('Rerata Perkategori = Nilai Perkategori / Jumlah Responden / Jumlah Pertanyaan Perkategori')
            ->assertSee('Rerata Perkelas = Total Nilai / Responden / Jumlah Pertanyaan')
            ->assertSee('1 dari 2')
            ->assertSee('50,00')
            ->assertSee('4,00');

        $edomPdf = $this->get('/academic/rep-rekapedomdosen?'.http_build_query([
            'homebase_unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'academic_period_id' => $this->period->getKey(),
            'template' => 'detail',
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $edomPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $edomPdf->headers->get('content-type'));

        // 6. GET /academic/rep-bebansksajar returns 200 with all 5 headers, comma decimal formatting, and PDF stream
        $this->get('/academic/rep-bebansksajar?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAPITULASI BEBAN SKS AJAR DOSEN')
            ->assertSee('No')
            ->assertSee('NIP')
            ->assertSee('NIDN')
            ->assertSee('Nama')
            ->assertSee('Total SKS Ajar')
            ->assertSee('Synthetic Advisor Lecturer')
            ->assertSee(',00');

        $sksRecapPdf = $this->get('/academic/rep-bebansksajar?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $sksRecapPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $sksRecapPdf->headers->get('content-type'));
    }

    public function test_laporan_tingkat_akhir_sidebar_ordering_filter_pages_and_eight_report_outputs(): void
    {
        // Create strictly synthetic final-level data (zero real PII)
        $examinerOne = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198802022019011001',
            'nidn' => '0202880001',
            'full_name' => 'Synthetic Examiner Alpha',
            'front_title' => 'Dr.',
            'back_title' => 'M.T.',
            'is_active' => true,
        ]);

        $examinerTwo = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198903032019011002',
            'nidn' => '0303890002',
            'full_name' => 'Synthetic Examiner Beta',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $secondSupervisor = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '199104042020011003',
            'nidn' => '0404910003',
            'full_name' => 'Synthetic Co-Supervisor Gamma',
            'back_title' => 'M.Sc.',
            'is_active' => true,
        ]);

        // Ensure study program head name is populated synthetically for Kaprodi signature check
        $this->studyProgram->update([
            'head_of_program_name' => 'Synthetic Program Head',
        ]);

        $proposal = ThesisProposal::query()->create([
            'student_id' => $this->student->getKey(),
            'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            'submission_date' => '2026-10-14',
            'topic' => 'Synthetic Distributed Architecture',
            'title' => 'Synthetic Study on Resilient Microservice Patterns',
            'status' => ThesisProposal::STATUS_APPROVED,
            'start_academic_period_id' => $this->period->getKey(),
        ]);

        ThesisProposalSupervisor::query()->create([
            'thesis_proposal_id' => $proposal->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        $thesis = FinalThesis::query()->create([
            'student_id' => $this->student->getKey(),
            'thesis_proposal_id' => $proposal->getKey(),
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'title' => 'Synthetic Final Thesis on Resilient Microservice Patterns',
            'topic' => 'Synthetic Distributed Architecture',
            'submission_date' => '2026-10-15',
            'start_date' => '2026-10-15',
            'start_academic_period_id' => $this->period->getKey(),
            'current_stage_name' => 'Sidang Skripsi',
            'status' => FinalThesis::STATUS_COMPLETED,
            'final_score' => 81.00,
            'grade_letter' => 'A',
            'exam_date' => '2026-10-20',
            'exam_start_time' => '09:00',
            'exam_end_time' => '11:00',
        ]);

        FinalThesisMember::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'role' => FinalThesisMember::ROLE_SUPERVISOR,
            'sort_order' => 1,
        ]);

        FinalThesisMember::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'employee_id' => $secondSupervisor->getKey(),
            'role' => FinalThesisMember::ROLE_SUPERVISOR,
            'sort_order' => 2,
        ]);

        FinalThesisMember::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'employee_id' => $examinerOne->getKey(),
            'role' => FinalThesisMember::ROLE_EXAMINER,
            'sort_order' => 1,
        ]);

        FinalThesisMember::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'employee_id' => $examinerTwo->getKey(),
            'role' => FinalThesisMember::ROLE_EXAMINER,
            'sort_order' => 2,
        ]);

        $exam = FinalThesisExam::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'stage_name' => 'Sidang Skripsi',
            'attempt_number' => 1,
            'exam_date' => '2026-10-20',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        FinalThesisExamExaminer::query()->create([
            'final_thesis_exam_id' => $exam->getKey(),
            'employee_id' => $examinerOne->getKey(),
            'sort_order' => 1,
        ]);

        FinalThesisExamExaminer::query()->create([
            'final_thesis_exam_id' => $exam->getKey(),
            'employee_id' => $examinerTwo->getKey(),
            'sort_order' => 2,
        ]);

        FinalThesisStageScore::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'stage_key' => 'sidang_skripsi',
            'final_thesis_exam_id' => $exam->getKey(),
            'scorer_role' => FinalThesisStageScore::ROLE_EXAMINER,
            'employee_id' => $examinerOne->getKey(),
            'component_key' => FinalThesisStageScore::COMPONENT_KEY_DIRECT,
            'score' => 82.00,
        ]);

        FinalThesisStageScore::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'stage_key' => 'sidang_skripsi',
            'final_thesis_exam_id' => $exam->getKey(),
            'scorer_role' => FinalThesisStageScore::ROLE_SUPERVISOR,
            'employee_id' => $this->advisor->getKey(),
            'component_key' => FinalThesisStageScore::COMPONENT_KEY_DIRECT,
            'score' => 80.00,
        ]);

        $yudisiumPeriod = YudisiumPeriod::query()->create([
            'code' => 'YUD-SYN-2026',
            'name' => 'Yudisium Sintetik 2026',
            'ref_academic_period_id' => $this->period->getKey(),
            'registration_start_date' => '2026-10-01',
            'registration_end_date' => '2026-11-05',
            'yudisium_date' => '2026-11-10',
            'is_active' => true,
        ]);

        $yudisiumApp = YudisiumApplication::query()->create([
            'student_id' => $this->student->getKey(),
            'yudisium_period_id' => $yudisiumPeriod->getKey(),
            'verification_status' => YudisiumApplication::STATUS_APPROVED,
            'is_participant' => true,
            'sk_number' => 'SK-SYN/001/2026',
            'sk_date' => '2026-11-10',
            'graduation_date' => '2026-11-12',
            'diploma_number' => 'IJZ-SYN/001/2026',
            'diploma_date' => '2026-11-15',
            'transcript_number' => 'TRN-SYN/001/2026',
            'transcript_date' => '2026-11-15',
            'pisn_number' => '9999992026000001',
            'is_diploma_collected' => true,
            'diploma_collected_at' => '2026-11-20',
            'graduation_predicate' => 'Dengan Pujian',
        ]);

        $graduationPeriod = GraduationPeriod::query()->create([
            'name' => 'Wisuda Sintetik 2026',
            'ref_academic_period_id' => $this->period->getKey(),
        ]);

        GraduationParticipant::query()->create([
            'graduation_period_id' => $graduationPeriod->getKey(),
            'yudisium_application_id' => $yudisiumApp->getKey(),
            'student_id' => $this->student->getKey(),
            'agrees_to_attend' => true,
            'is_validated' => true,
        ]);

        // 1. Exact sidebar ordering on GET /academic: Level-2 Laporan groups AND all 10 Tingkat Akhir menus
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Laporan Manual',
                'Mahasiswa',
                'Perkuliahan',
                'Dosen',
                'Tingkat Akhir',
            ])
            ->assertSeeInOrder([
                'Proposal Tugas Akhir',
                'Daftar Tugas Akhir',
                'Jadwal Ujian Tugas Akhir',
                'Jumlah Mahasiswa Tugas Akhir',
                'Bimbingan TA',
                'Rekap Mahasiswa Tugas Akhir',
                'Nilai Ujian Tugas Akhir',
                'Daftar Wisuda / Yudisium',
                'Daftar Yudisium',
                'Rekap Bimbingan TA',
            ]);

        // 2. Both new filter pages return 200; repp-daftarwisuda dispatches open-report-tab; repp-rekappembimbingta shows disabled buttons
        $this->get('/academic/repp-daftarwisuda')
            ->assertOk()
            ->assertSee('Daftar Wisuda / Yudisium')
            ->assertSee('Periode Yudisium')
            ->assertSee('Unit Kerja')
            ->assertSee('Peserta Wisuda');

        Livewire::test(GraduationYudisiumListReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-rekappembimbingta')
            ->assertOk()
            ->assertSee('Laporan Rekap Pembimbing TA')
            ->assertSee('Unit Kerja')
            ->assertSee('Mahasiswa')
            ->assertDontSee('Tampilan laporan akan diaktifkan pada tahap berikutnya');

        Livewire::test(ThesisAdvisorRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3a. rep-proposalskripsi
        $this->get('/academic/rep-proposalskripsi?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('DAFTAR PROPOSAL TUGAS AKHIR')
            ->assertSee('No')
            ->assertSee('NIM')
            ->assertSee('Nama Mahasiswa')
            ->assertSee('SKS Lulus')
            ->assertSee('Semester')
            ->assertSee('Judul Proposal')
            ->assertSee('Tanggal Pengajuan')
            ->assertSee('Pembimbing Proposal')
            ->assertSee('14 Oktober 2026')
            ->assertSee('Synthetic Study on Resilient Microservice Patterns');

        // 3b. rep-jadwalujita
        $this->get('/academic/rep-jadwalujita?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN JADWAL UJIAN TUGAS AKHIR')
            ->assertSee('TANGGAL UJIAN')
            ->assertSee('WAKTU')
            ->assertSee('MAHASISWA')
            ->assertSee('TAHAP UJIAN')
            ->assertSee('JUDUL')
            ->assertSee('PEMBIMBING')
            ->assertSee('PENGUJI')
            ->assertSee('2026990001 - Synthetic Student One')
            ->assertSee('Synthetic Examiner Alpha');

        // 3c. rep-totalmhsskripsi
        $this->get('/academic/rep-totalmhsskripsi?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN JUMLAH MAHASISWA TUGAS AKHIR')
            ->assertSee('Program Studi')
            ->assertSee('Angkatan')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Jumlah Mahasiswa')
            ->assertSee('TOTAL');

        // 3d. rep-bimbinganta (0 consultation logs -> Data tidak ditemukan + Kaprodi signature)
        $this->get('/academic/rep-bimbinganta?'.http_build_query([
            'report_type' => 'proposal',
            'study_program_id' => $this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN BIMBINGAN PROPOSAL')
            ->assertSee('Pembimbing')
            ->assertSee('Tanggal')
            ->assertSee('Topik')
            ->assertSee('Bahasan')
            ->assertSee('Data tidak ditemukan')
            ->assertSee('Kaprodi');

        // 3e. rep-mhsskripsi
        $this->get('/academic/rep-mhsskripsi?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR MAHASISWA TUGAS AKHIR')
            ->assertSee('NIM')
            ->assertSee('NAMA')
            ->assertSee('PROGRAM STUDI')
            ->assertSee('ANGKATAN')
            ->assertSee('TAHAP')
            ->assertSee('Sidang Skripsi');

        // 3f. rep-nilaiujiskripsi (16 leaf columns, grouped Penguji & Pembimbing, multi-row rowspan="2")
        $this->get('/academic/rep-nilaiujiskripsi?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'start_academic_period_id' => $this->period->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Daftar Laporan Nilai Uji Tugas Akhir')
            ->assertSee('Penguji')
            ->assertSee('Pembimbing')
            ->assertSee('Nilai Akhir')
            ->assertSee('Periode Perwalian Tugas Akhir')
            ->assertSee('Tunda')
            ->assertSee('Ujian Ke-1')
            ->assertSee('81,00')
            ->assertSee('rowspan="2"', false);

        // 3g. rep-daftarwisuda (HTML + fixed-width proportional Foto CSS + Daftar Wisuda mode + PDF stream)
        $this->get('/academic/rep-daftarwisuda?'.http_build_query([
            'yudisium_period_id' => $yudisiumPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'is_graduation_only' => '0',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('DAFTAR YUDISIUM')
            ->assertSee('Tanda Tangan')
            ->assertSee('Wisuda')
            ->assertSee('Pengambilan Transkrip Akademik')
            ->assertSee('Foto')
            ->assertSee('max-width: 17mm', false)
            ->assertSee('height: auto', false)
            ->assertSee('3.75');

        $this->get('/academic/rep-daftarwisuda?'.http_build_query([
            'yudisium_period_id' => $yudisiumPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'is_graduation_only' => '1',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('DAFTAR WISUDA');

        $wisudaPdf = $this->get('/academic/rep-daftarwisuda?'.http_build_query([
            'yudisium_period_id' => $yudisiumPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'is_graduation_only' => '0',
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $wisudaPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $wisudaPdf->headers->get('content-type'));

        // 3h. rep-yudisium (all 14 headers + PDF stream)
        $this->get('/academic/rep-yudisium?'.http_build_query([
            'yudisium_period_id' => $yudisiumPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR PESERTA YUDISIUM')
            ->assertSee('Tanggal SK Yudisium')
            ->assertSee('Nomor SK Yudisium')
            ->assertSee('Tanggal Ijazah')
            ->assertSee('Nomor Ijazah')
            ->assertSee('Tanggal Transkrip')
            ->assertSee('Nomor Transkrip')
            ->assertSee('Tanggal Keluar')
            ->assertSee('IPK')
            ->assertSee('PISN')
            ->assertSee('Tanggal Pengambilan Ijazah')
            ->assertSee('Predikat Kelulusan')
            ->assertSee('9999992026000001')
            ->assertSee('Dengan Pujian');

        $yudisiumPdf = $this->get('/academic/rep-yudisium?'.http_build_query([
            'yudisium_period_id' => $yudisiumPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $yudisiumPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $yudisiumPdf->headers->get('content-type'));
    }

    public function test_laporan_tingkat_akhir_items_10_to_15_sidebar_pages_and_six_reports(): void
    {
        // Strictly synthetic final-level data (zero real PII)
        $coSupervisor = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '199005052019011005',
            'nidn' => '0505900005',
            'full_name' => 'Synthetic Advisor Delta',
            'back_title' => 'M.T.',
            'is_active' => true,
        ]);

        $examinerOne = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198806062019011006',
            'nidn' => '0606880006',
            'full_name' => 'Synthetic Examiner Epsilon',
            'front_title' => 'Dr.',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $examinerTwo = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198907072019011007',
            'nidn' => '0707890007',
            'full_name' => 'Synthetic Examiner Zeta',
            'back_title' => 'M.Sc.',
            'is_active' => true,
        ]);

        $proposalStage = ThesisProposalStage::query()->create([
            'name' => 'Seminar Proposal Sintetik',
            'sort_order' => 1,
        ]);

        $proposalComp = ThesisProposalGradeComponent::query()->create([
            'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            'code' => 'PROP-SYN-01',
            'name' => 'Komponen Sintetik Proposal',
            'weight' => 100.00,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $proposal = ThesisProposal::query()->create([
            'student_id' => $this->student->getKey(),
            'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            'submission_date' => '2026-10-10',
            'topic' => 'Synthetic Cloud Architecture',
            'title' => 'Synthetic Proposal on Fault Tolerant Event Streams',
            'status' => ThesisProposal::STATUS_APPROVED,
            'start_academic_period_id' => $this->period->getKey(),
            'exam_date' => '2026-10-18',
        ]);

        ThesisProposalSupervisor::query()->create([
            'thesis_proposal_id' => $proposal->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        $proposalExam = ThesisProposalExam::query()->create([
            'thesis_proposal_id' => $proposal->getKey(),
            'thesis_proposal_stage_id' => $proposalStage->getKey(),
            'exam_date' => '2026-10-18',
            'start_time' => '10:00',
            'end_time' => '11:30',
        ]);

        ThesisProposalExamExaminer::query()->create([
            'thesis_proposal_exam_id' => $proposalExam->getKey(),
            'employee_id' => $examinerOne->getKey(),
            'sort_order' => 1,
        ]);

        ThesisProposalExamExaminer::query()->create([
            'thesis_proposal_exam_id' => $proposalExam->getKey(),
            'employee_id' => $examinerTwo->getKey(),
            'sort_order' => 2,
        ]);

        ThesisProposalScore::query()->create([
            'thesis_proposal_id' => $proposal->getKey(),
            'thesis_proposal_exam_id' => $proposalExam->getKey(),
            'scorer_role' => ThesisProposalScore::ROLE_EXAMINER,
            'employee_id' => $examinerOne->getKey(),
            'thesis_proposal_grade_component_id' => $proposalComp->getKey(),
            'score' => 84.50,
        ]);

        ThesisProposalScore::query()->create([
            'thesis_proposal_id' => $proposal->getKey(),
            'thesis_proposal_exam_id' => null,
            'scorer_role' => ThesisProposalScore::ROLE_SUPERVISOR,
            'employee_id' => $this->advisor->getKey(),
            'thesis_proposal_grade_component_id' => $proposalComp->getKey(),
            'score' => 86.00,
        ]);

        $thesis = FinalThesis::query()->create([
            'student_id' => $this->student->getKey(),
            'thesis_proposal_id' => $proposal->getKey(),
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'title' => 'Synthetic Thesis on Fault Tolerant Event Streams',
            'topic' => 'Synthetic Cloud Architecture',
            'submission_date' => '2026-10-12',
            'start_date' => '2026-10-12',
            'start_academic_period_id' => $this->period->getKey(),
            'current_stage_name' => 'Sidang Skripsi',
            'status' => FinalThesis::STATUS_COMPLETED,
            'exam_date' => '2026-10-25',
            'exam_start_time' => '08:30',
            'exam_end_time' => '10:30',
        ]);

        FinalThesisMember::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'role' => FinalThesisMember::ROLE_SUPERVISOR,
            'sort_order' => 1,
        ]);

        FinalThesisMember::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'employee_id' => $coSupervisor->getKey(),
            'role' => FinalThesisMember::ROLE_SUPERVISOR,
            'sort_order' => 2,
        ]);

        $thesisExam = FinalThesisExam::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'stage_name' => 'Sidang Skripsi',
            'attempt_number' => 1,
            'exam_date' => '2026-10-25',
            'start_time' => '08:30',
            'end_time' => '10:30',
        ]);

        FinalThesisExamExaminer::query()->create([
            'final_thesis_exam_id' => $thesisExam->getKey(),
            'employee_id' => $examinerOne->getKey(),
            'sort_order' => 1,
        ]);

        FinalThesisExamExaminer::query()->create([
            'final_thesis_exam_id' => $thesisExam->getKey(),
            'employee_id' => $examinerTwo->getKey(),
            'sort_order' => 2,
        ]);

        FinalThesisStageScore::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'stage_key' => 'Sidang Skripsi',
            'final_thesis_exam_id' => $thesisExam->getKey(),
            'scorer_role' => FinalThesisStageScore::ROLE_SUPERVISOR,
            'employee_id' => $this->advisor->getKey(),
            'component_key' => FinalThesisStageScore::COMPONENT_KEY_DIRECT,
            'score' => 75.00,
        ]);

        FinalThesisStageScore::query()->create([
            'final_thesis_id' => $thesis->getKey(),
            'stage_key' => 'Sidang Skripsi',
            'final_thesis_exam_id' => $thesisExam->getKey(),
            'scorer_role' => FinalThesisStageScore::ROLE_EXAMINER,
            'employee_id' => $examinerOne->getKey(),
            'component_key' => FinalThesisStageScore::COMPONENT_KEY_DIRECT,
            'score' => 74.00,
        ]);

        $yudisiumPeriod = YudisiumPeriod::query()->create([
            'code' => 'YUD-SYN-2026B',
            'name' => 'Yudisium Sintetik II 2026',
            'ref_academic_period_id' => $this->period->getKey(),
            'registration_start_date' => '2026-10-01',
            'registration_end_date' => '2026-11-05',
            'yudisium_date' => '2026-11-12',
            'is_active' => true,
        ]);

        $yudisiumApp = YudisiumApplication::query()->create([
            'student_id' => $this->student->getKey(),
            'yudisium_period_id' => $yudisiumPeriod->getKey(),
            'verification_status' => YudisiumApplication::STATUS_APPROVED,
            'is_participant' => true,
            'graduation_date' => '2026-11-12',
            'graduation_predicate' => 'Dengan Pujian',
        ]);

        $graduationPeriod = GraduationPeriod::query()->create([
            'name' => 'WISUDA SINTETIK VI',
            'ref_academic_period_id' => $this->period->getKey(),
        ]);

        $emptyGraduationPeriod = GraduationPeriod::query()->create([
            'name' => 'WISUDA SINTETIK KOSONG',
            'ref_academic_period_id' => $this->period->getKey(),
        ]);

        GraduationParticipant::query()->create([
            'graduation_period_id' => $graduationPeriod->getKey(),
            'yudisium_application_id' => $yudisiumApp->getKey(),
            'student_id' => $this->student->getKey(),
            'agrees_to_attend' => true,
            'is_validated' => true,
        ]);

        // 1. Sidebar ordering on GET /academic under Laporan > Tingkat Akhir includes items 1..15 in exact order
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Proposal Tugas Akhir',
                'Daftar Tugas Akhir',
                'Jadwal Ujian Tugas Akhir',
                'Jumlah Mahasiswa Tugas Akhir',
                'Bimbingan TA',
                'Rekap Mahasiswa Tugas Akhir',
                'Nilai Ujian Tugas Akhir',
                'Daftar Wisuda / Yudisium',
                'Daftar Yudisium',
                'Rekap Bimbingan TA',
                'Berita Acara TA',
                'Berita Acara Proposal TA',
                'Buku Wisuda',
                'Distribusi Dosen Tugas Akhir',
                'Nilai Uji Proposal Tugas Akhir',
            ]);

        // 2. repp-rekappembimbingta buttons enabled + all 3 new filter pages return 200 and dispatch open-report-tab
        $this->get('/academic/repp-rekappembimbingta')
            ->assertOk()
            ->assertSee('Laporan Rekap Pembimbing TA')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru')
            ->assertDontSee('disabled="disabled"', false);

        Livewire::test(ThesisAdvisorRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-bukuwisuda')
            ->assertOk()
            ->assertSee('Buku Wisuda')
            ->assertSee('Program Studi')
            ->assertSee('Periode Wisuda')
            ->assertSee('Jenis Laporan')
            ->assertSee('Jumlah Mahasiswa per Halaman');

        Livewire::test(GraduationBookReportPage::class)
            ->set('data.graduation_period_id', $graduationPeriod->getKey())
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-distgsakhir')
            ->assertOk()
            ->assertSee('Distribusi Dosen Tugas Akhir')
            ->assertSee('Nama Dosen')
            ->assertSee('Status Tugas Akhir')
            ->assertSee('Tanggal Awal')
            ->assertSee('Tanggal Selesai');

        Livewire::test(ThesisLecturerDistributionReportPage::class)
            ->set('data.start_date', '2026-10-01')
            ->set('data.end_date', '2026-10-31')
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-nilaiproposalta')
            ->assertOk()
            ->assertSee('Nilai Uji Proposal Tugas Akhir')
            ->assertSee('Unit Kerja')
            ->assertSee('Angkatan');

        Livewire::test(ProposalExamScoresReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3a. rep-rekappembimbingta (LAPORAN REKAP PEMBIMBING TA, 5 headers including Jumlah Mahasiswa Bimbingan)
        $this->get('/academic/rep-rekappembimbingta?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN REKAP PEMBIMBING TA')
            ->assertSee('No.')
            ->assertSee('NIP')
            ->assertSee('Nama')
            ->assertSee('Program Studi')
            ->assertSee('Jumlah Mahasiswa Bimbingan')
            ->assertSee('Synthetic Advisor Delta');

        // 3b. rep-beritaacarata (BERITA ACARA SIDANG, items 1..6, Nilai Sidang:, Porsi (%), Nilai Tahap, Tanda Tangan, PDF)
        $this->get('/academic/rep-beritaacarata?'.http_build_query([
            'unit' => 'prodi:'.$this->studyProgram->getKey(),
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('BERITA ACARA SIDANG')
            ->assertSee('Kami pengawas Sidang')
            ->assertSee('Hari / Tanggal')
            ->assertSee('Waktu')
            ->assertSee('NIM / Nama Mahasiswa')
            ->assertSee('Program Studi / Angkatan')
            ->assertSee('Judul')
            ->assertSee('Tahap Ujian')
            ->assertSee('Hal-hal yang perlu dilaporkan selama Sidang berlangsung:')
            ->assertSee('Nilai Sidang:')
            ->assertSee('Peran')
            ->assertSee('Dosen')
            ->assertSee('Porsi (%)')
            ->assertSee('Nilai Tahap')
            ->assertSee('74,50')
            ->assertSee('Tanda Tangan')
            ->assertSee('Dosen Pembimbing 1')
            ->assertSee('Dosen Penguji 1');

        $thesisMinutesPdf = $this->get('/academic/rep-beritaacarata?'.http_build_query([
            'unit' => 'prodi:'.$this->studyProgram->getKey(),
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $thesisMinutesPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $thesisMinutesPdf->headers->get('content-type'));

        // 3c. rep-beritaacaraajuta (BERITA ACARA SIDANG PROPOSAL, items 1..5, Dosen Penguji, no Nilai Sidang)
        $this->get('/academic/rep-beritaacaraajuta?'.http_build_query([
            'unit' => 'prodi:'.$this->studyProgram->getKey(),
            'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('BERITA ACARA SIDANG PROPOSAL')
            ->assertSee('Kami pengawas Sidang Proposal')
            ->assertSee('Hari / Tanggal')
            ->assertSee('Waktu')
            ->assertSee('NIM / Nama Mahasiswa')
            ->assertSee('Program Studi / Angkatan')
            ->assertSee('Judul')
            ->assertSee('Hal-hal yang perlu dilaporkan selama Sidang Proposal berlangsung:')
            ->assertSee('Dosen Penguji 1')
            ->assertSee('Synthetic Examiner Epsilon')
            ->assertDontSee('Nilai Sidang:');

        // 3d. rep-bukuwisuda (report_type=book, report_type=photo, empty banner, proportional photo CSS, PDF)
        $this->get('/academic/rep-bukuwisuda?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'graduation_period_id' => $graduationPeriod->getKey(),
            'report_type' => 'book',
            'per_page' => 6,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('BUKU WISUDA')
            ->assertSee('WISUDA SINTETIK VI')
            ->assertSee('Synthetic Student One')
            ->assertSee('max-width: 22mm', false)
            ->assertSee('height: auto', false);

        $this->get('/academic/rep-bukuwisuda?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'graduation_period_id' => $graduationPeriod->getKey(),
            'report_type' => 'photo',
            'per_page' => 6,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('FOTO PESERTA WISUDA')
            ->assertSee('Synthetic Student One')
            ->assertSee('max-width: 22mm', false);

        $this->get('/academic/rep-bukuwisuda?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'graduation_period_id' => $emptyGraduationPeriod->getKey(),
            'report_type' => 'book',
            'per_page' => 6,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Tidak ada data yang ditemukan');

        $gradBookPdf = $this->get('/academic/rep-bukuwisuda?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'graduation_period_id' => $graduationPeriod->getKey(),
            'report_type' => 'book',
            'per_page' => 6,
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $gradBookPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $gradBookPdf->headers->get('content-type'));

        // 3e. rep-distgsakhir (LAPORAN DISTRIBUSI DOSEN TUGAS AKHIR, grouped Dosen Pembimbing 1/2/3 & Dosen Penguji 1/2/3)
        $this->get('/academic/rep-distgsakhir?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DISTRIBUSI DOSEN TUGAS AKHIR')
            ->assertSee('Nama Dosen')
            ->assertSee('Dosen Pembimbing')
            ->assertSee('Dosen Penguji')
            ->assertSee('Synthetic Advisor Delta')
            ->assertSee('Synthetic Examiner Epsilon');

        // 3f. rep-nilaiproposalta (Laporan Nilai Uji Proposal Tugas Akhir, grouped Penguji & Pembimbing Nama/Nilai, rowspan, empty banner)
        $this->get('/academic/rep-nilaiproposalta?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Laporan Nilai Uji Proposal Tugas Akhir')
            ->assertSee('Penguji')
            ->assertSee('Pembimbing')
            ->assertSee('Nama')
            ->assertSee('Nilai')
            ->assertSee('Synthetic Proposal on Fault Tolerant Event Streams')
            ->assertSee('84,50')
            ->assertSee('86,00')
            ->assertSee('rowspan="2"', false);

        $this->get('/academic/rep-nilaiproposalta?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'entry_year' => '1999',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Tidak ada data yang ditemukan');
    }

    public function test_laporan_tingkat_akhir_items_16_to_19_sidebar_pages_and_four_reports(): void
    {
        // Strictly synthetic final-level SK & requirement monitoring records (zero real PII)
        $periodTwo = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20262'],
            [
                'name' => '2026 Genap',
                'short_name' => '2026/2027 Genap',
                'academic_year' => '2026/2027',
                'semester_type' => 2,
                'is_active' => false,
            ],
        );

        $periodThree = AcademicPeriod::query()->firstOrCreate(
            ['code' => '20251'],
            [
                'name' => '2025 Ganjil',
                'short_name' => '2025/2026 Ganjil',
                'academic_year' => '2025/2026',
                'semester_type' => 1,
                'is_active' => false,
            ],
        );

        $coAdvisor = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '199108082020011008',
            'nidn' => '0808910008',
            'full_name' => 'Synthetic Supervisor Eta',
            'back_title' => 'M.Kom.',
            'is_active' => true,
        ]);

        $examinerAlpha = Employee::query()->withoutUnitScope()->create([
            'homebase_program_id' => $this->studyProgram->getKey(),
            'nip' => '198709092018011009',
            'nidn' => '0909870009',
            'full_name' => 'Synthetic Examiner Theta',
            'front_title' => 'Dr.',
            'back_title' => 'M.T.',
            'is_active' => true,
        ]);

        // Proposal stage, rule, exam requirements & checks (student 1 complete -> Ya, student 2 incomplete -> Tidak)
        $proposalStage = ThesisProposalStage::query()->create([
            'name' => 'Sidang Proposal Sintetik',
            'sort_order' => 1,
        ]);

        $proposalRule = ThesisProposalStageRule::query()->create([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'unit_label' => (string) $this->studyProgram->name,
            'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            'stage_count' => 1,
        ]);

        $proposalRuleItem = ThesisProposalStageRuleItem::query()->create([
            'thesis_proposal_stage_rule_id' => $proposalRule->getKey(),
            'thesis_proposal_stage_id' => $proposalStage->getKey(),
            'sort_order' => 1,
            'stage_type' => ThesisProposalStageRuleItem::STAGE_TYPE_WITH_EXAM,
        ]);

        ThesisProposalStageRuleRequirement::query()->create([
            'thesis_proposal_stage_rule_item_id' => $proposalRuleItem->getKey(),
            'name' => 'Naskah Proposal PDF',
            'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_UPLOAD_FILE,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        ThesisProposalStageRuleRequirement::query()->create([
            'thesis_proposal_stage_rule_item_id' => $proposalRuleItem->getKey(),
            'name' => 'Persetujuan Pembimbing',
            'requirement_type' => ThesisProposalStageRuleRequirement::TYPE_NO_UPLOAD,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $propReqUpload = ThesisProposalExamRequirement::query()->create([
            'thesis_proposal_stage_id' => $proposalStage->getKey(),
            'name' => 'Naskah Proposal PDF',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $propReqNonUpload = ThesisProposalExamRequirement::query()->create([
            'thesis_proposal_stage_id' => $proposalStage->getKey(),
            'name' => 'Persetujuan Pembimbing',
            'is_required' => true,
            'sort_order' => 2,
        ]);

        $proposalComplete = ThesisProposal::query()->create([
            'student_id' => $this->student->getKey(),
            'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            'submission_date' => '2026-10-05',
            'topic' => 'Synthetic Distributed Consensus',
            'title' => 'Synthetic Proposal Complete Validation',
            'status' => ThesisProposal::STATUS_ACTIVE,
            'start_academic_period_id' => $this->period->getKey(),
            'exam_date' => '2026-10-20',
        ]);

        ThesisProposalSupervisor::query()->create([
            'thesis_proposal_id' => $proposalComplete->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        ThesisProposalSupervisor::query()->create([
            'thesis_proposal_id' => $proposalComplete->getKey(),
            'employee_id' => $coAdvisor->getKey(),
            'sort_order' => 2,
        ]);

        $proposalExam = ThesisProposalExam::query()->create([
            'thesis_proposal_id' => $proposalComplete->getKey(),
            'thesis_proposal_stage_id' => $proposalStage->getKey(),
            'exam_date' => '2026-10-20',
            'start_time' => '09:00',
            'end_time' => '10:30',
            'examiner_notes' => [
                [
                    'employee_id' => $examinerAlpha->getKey(),
                    'lecturer_name' => $examinerAlpha->full_name_with_titles,
                    'role_label' => 'Penguji 1',
                    'note' => 'Synthetic revision note on methodology.',
                ],
            ],
        ]);

        ThesisProposalExamExaminer::query()->create([
            'thesis_proposal_exam_id' => $proposalExam->getKey(),
            'employee_id' => $examinerAlpha->getKey(),
            'sort_order' => 1,
        ]);

        ThesisProposalRequirementCheck::query()->create([
            'thesis_proposal_id' => $proposalComplete->getKey(),
            'thesis_proposal_exam_requirement_id' => $propReqUpload->getKey(),
            'file_path' => 'proposals/synthetic-doc.pdf',
            'is_validated' => true,
            'validated_at' => '2026-10-12',
        ]);

        ThesisProposalRequirementCheck::query()->create([
            'thesis_proposal_id' => $proposalComplete->getKey(),
            'thesis_proposal_exam_requirement_id' => $propReqNonUpload->getKey(),
            'is_validated' => true,
            'validated_at' => '2026-10-12',
        ]);

        // Second student proposal: NO examiners (tests 'Tidak ada data' on SK Penguji) & only 1/2 validated (red 'Tidak')
        $proposalIncomplete = ThesisProposal::query()->create([
            'student_id' => $this->studentTwo->getKey(),
            'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
            'submission_date' => '2026-10-08',
            'topic' => 'Synthetic Edge Analytics',
            'title' => 'Synthetic Proposal Incomplete Validation',
            'status' => ThesisProposal::STATUS_ACTIVE,
            'start_academic_period_id' => $this->period->getKey(),
        ]);

        ThesisProposalRequirementCheck::query()->create([
            'thesis_proposal_id' => $proposalIncomplete->getKey(),
            'thesis_proposal_exam_requirement_id' => $propReqUpload->getKey(),
            'file_path' => 'proposals/synthetic-doc-2.pdf',
            'is_validated' => true,
            'validated_at' => '2026-10-14',
        ]);

        // Final Thesis stage, rule, exam requirements & checks
        $thesisStage = FinalThesisStage::query()->firstOrCreate(
            ['name' => 'Sidang Skripsi'],
            ['sort_order' => 2],
        );

        $thesisRule = FinalThesisStageRule::query()->create([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'unit_label' => (string) $this->studyProgram->name,
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'effective_period_id' => $this->period->getKey(),
            'stage_count' => 1,
            'total_weight' => 100.00,
        ]);

        $thesisRuleItem = FinalThesisStageRuleItem::query()->create([
            'final_thesis_stage_rule_id' => $thesisRule->getKey(),
            'final_thesis_stage_id' => $thesisStage->getKey(),
            'sort_order' => 1,
            'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM,
            'weight' => 100.00,
        ]);

        FinalThesisStageRuleRequirement::query()->create([
            'final_thesis_stage_rule_item_id' => $thesisRuleItem->getKey(),
            'name' => 'Draft Skripsi Lengkap',
            'requirement_type' => FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        FinalThesisStageRuleRequirement::query()->create([
            'final_thesis_stage_rule_item_id' => $thesisRuleItem->getKey(),
            'name' => 'Bebas Pustaka Fisik',
            'requirement_type' => FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $thesisReqUpload = FinalThesisExamRequirement::query()->create([
            'stage_name' => 'Sidang Skripsi',
            'name' => 'Draft Skripsi Lengkap',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $thesisReqNonUpload = FinalThesisExamRequirement::query()->create([
            'stage_name' => 'Sidang Skripsi',
            'name' => 'Bebas Pustaka Fisik',
            'is_required' => true,
            'sort_order' => 2,
        ]);

        $finalThesis = FinalThesis::query()->create([
            'student_id' => $this->student->getKey(),
            'thesis_proposal_id' => $proposalComplete->getKey(),
            'thesis_type' => FinalThesis::TYPE_SKRIPSI,
            'title' => 'Synthetic Thesis Requirement Monitoring Study',
            'topic' => 'Synthetic Distributed Consensus',
            'submission_date' => '2026-10-15',
            'start_date' => '2026-10-15',
            'start_academic_period_id' => $this->period->getKey(),
            'end_academic_period_id' => $periodTwo->getKey(),
            'current_stage_name' => 'Sidang Skripsi',
            'status' => FinalThesis::STATUS_ACTIVE,
        ]);

        FinalThesisMember::query()->create([
            'final_thesis_id' => $finalThesis->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'role' => FinalThesisMember::ROLE_SUPERVISOR,
            'sort_order' => 1,
        ]);

        $thesisExam = FinalThesisExam::query()->create([
            'final_thesis_id' => $finalThesis->getKey(),
            'stage_name' => 'Sidang Skripsi',
            'attempt_number' => 1,
            'exam_date' => '2026-11-02',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        FinalThesisExamExaminer::query()->create([
            'final_thesis_exam_id' => $thesisExam->getKey(),
            'employee_id' => $examinerAlpha->getKey(),
            'sort_order' => 1,
        ]);

        FinalThesisRequirementCheck::query()->create([
            'final_thesis_id' => $finalThesis->getKey(),
            'final_thesis_exam_requirement_id' => $thesisReqUpload->getKey(),
            'file_path' => 'theses/synthetic-draft.pdf',
            'is_validated' => true,
            'validated_at' => '2026-10-25',
        ]);

        FinalThesisRequirementCheck::query()->create([
            'final_thesis_id' => $finalThesis->getKey(),
            'final_thesis_exam_requirement_id' => $thesisReqNonUpload->getKey(),
            'is_validated' => true,
            'validated_at' => '2026-10-25',
        ]);

        // 1. Sidebar ordering on GET /academic under Laporan > Tingkat Akhir includes items 1..19 in exact order
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Proposal Tugas Akhir',
                'Daftar Tugas Akhir',
                'Jadwal Ujian Tugas Akhir',
                'Jumlah Mahasiswa Tugas Akhir',
                'Bimbingan TA',
                'Rekap Mahasiswa Tugas Akhir',
                'Nilai Ujian Tugas Akhir',
                'Daftar Wisuda / Yudisium',
                'Daftar Yudisium',
                'Rekap Bimbingan TA',
                'Berita Acara TA',
                'Berita Acara Proposal TA',
                'Buku Wisuda',
                'Distribusi Dosen Tugas Akhir',
                'Nilai Uji Proposal Tugas Akhir',
                'SK Penetapan Pembimbing',
                'SK Penguji Tugas Akhir',
                'Monitoring Syarat dan Validasi Syarat TA',
                'Monitoring Syarat Validasi Proposal Tugas Akhir',
            ]);

        // 2. All 4 new filter pages return 200 & repp-monitoringsyaratta validates Periode Awal* max 2 items
        $this->get('/academic/repp-skpembimbingta')
            ->assertOk()
            ->assertSee('SK Penetapan Pembimbing')
            ->assertSee('Isi Jika hanya ingin menampilkan 1 mahasiswa yang dipilih')
            ->assertSee('Jenis SK')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(ThesisAdvisorSkReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-skpengujita')
            ->assertOk()
            ->assertSee('SK Penetapan Penguji')
            ->assertSee('Jenis SK');

        Livewire::test(ThesisExaminerSkReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-monitoringsyaratta')
            ->assertOk()
            ->assertSee('Monitoring Syarat dan Validasi Syarat Tugas Akhir')
            ->assertSee('Maksimal memilih 2 periode')
            ->assertSee('Kelengkapan Syarat');

        Livewire::test(ThesisRequirementMonitoringReportPage::class)
            ->set('data.start_period_ids', [
                $this->period->getKey(),
                $periodTwo->getKey(),
                $periodThree->getKey(),
            ])
            ->set('data.thesis_status', FinalThesis::STATUS_ACTIVE)
            ->call('openInNewTab')
            ->assertHasFormErrors(['start_period_ids']);

        Livewire::test(ThesisRequirementMonitoringReportPage::class)
            ->set('data.start_period_ids', [
                $this->period->getKey(),
                $periodTwo->getKey(),
            ])
            ->set('data.thesis_status', FinalThesis::STATUS_ACTIVE)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-monitoringproposalta')
            ->assertOk()
            ->assertSee('Monitoring Syarat dan Validasi Proposal Tugas Akhir')
            ->assertSee('Kelengkapan Syarat');

        Livewire::test(ProposalRequirementMonitoringReportPage::class)
            ->set('data.thesis_status', ThesisProposal::STATUS_ACTIVE)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3. GET /academic/rep-skpembimbingta (HTML + PDF)
        $this->get('/academic/rep-skpembimbingta?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'sk_type' => 'proposal',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('PEMBIMBING PROPOSAL')
            ->assertSee('No')
            ->assertSee('NIP')
            ->assertSee('Nama Dosen')
            ->assertSee('Urutan Pembimbing')
            ->assertSee('Synthetic Supervisor Eta');

        $advisorSkPdf = $this->get('/academic/rep-skpembimbingta?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'sk_type' => 'proposal',
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $advisorSkPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $advisorSkPdf->headers->get('content-type'));

        // 4. GET /academic/rep-skpengujita (6 headers + 'Tidak ada data' for student without examiners)
        $this->get('/academic/rep-skpengujita?'.http_build_query([
            'academic_period_id' => $this->period->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'sk_type' => 'proposal',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('PENGUJI')
            ->assertSee('No')
            ->assertSee('NIP')
            ->assertSee('Nama Dosen')
            ->assertSee('Urutan Penguji')
            ->assertSee('Tgl Ujian')
            ->assertSee('Catatan')
            ->assertSee('Synthetic Examiner Theta')
            ->assertSee('Synthetic revision note on methodology.')
            ->assertSee('Tidak ada data');

        // 5. GET /academic/rep-monitoringsyaratta (17 headers, Kembali ke Daftar, PDF)
        $this->get('/academic/rep-monitoringsyaratta?'.http_build_query([
            'start_period_ids' => [$this->period->getKey()],
            'thesis_status' => FinalThesis::STATUS_ACTIVE,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN MONITORING SYARAT DAN VALIDASI SYARAT TA')
            ->assertSee('Kembali ke Daftar')
            ->assertSeeInOrder([
                'No',
                'Angkatan',
                'Periode Awal',
                'Periode Akhir',
                'NIM',
                'Nama',
                'Jenjang - Prodi',
                'Jenis Tugas Akhir',
                'Status TA',
                'Tahapan',
                'Total Semua Syarat',
                'Jumlah Syarat Upload File',
                'Jumlah Syarat Tanpa Upload File',
                'Jumlah Syarat Tervalidasi',
                'Sudah Tervalidasi Semua?',
                'Dosen Penguji',
                'Dosen Pembimbing TA',
            ])
            ->assertSee('2 / 2')
            ->assertSee('status-badge-yes', false)
            ->assertSee('Synthetic Examiner Theta');

        $monitoringTaPdf = $this->get('/academic/rep-monitoringsyaratta?'.http_build_query([
            'start_period_ids' => [$this->period->getKey()],
            'thesis_status' => FinalThesis::STATUS_ACTIVE,
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $monitoringTaPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $monitoringTaPdf->headers->get('content-type'));

        // 6. GET /academic/rep-monitoringproposalta (17 headers, green Ya & red Tidak)
        $this->get('/academic/rep-monitoringproposalta?'.http_build_query([
            'thesis_status' => ThesisProposal::STATUS_ACTIVE,
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN MONITORING SYARAT DAN VALIDASI PROPOSAL TUGAS AKHIR')
            ->assertSee('Kembali ke Daftar')
            ->assertSeeInOrder([
                'No',
                'Angkatan',
                'Periode Awal',
                'Periode Akhir',
                'NIM',
                'Nama',
                'Jenjang - Prodi',
                'Jenis Tugas Akhir',
                'Status TA',
                'Tahapan',
                'Total Semua Syarat',
                'Jumlah Syarat Upload File',
                'Jumlah Syarat Tanpa Upload File',
                'Jumlah Syarat Tervalidasi',
                'Sudah Tervalidasi Semua?',
                'Dosen Penguji',
                'Dosen Pembimbing TA',
            ])
            ->assertSee('2 / 2')
            ->assertSee('1 / 2')
            ->assertSee('status-badge-yes', false)
            ->assertSee('status-badge-no', false)
            ->assertSee('>Ya<', false)
            ->assertSee('>Tidak<', false);
    }

    public function test_laporan_nilai_sidebar_ordering_filter_pages_and_all_five_reports_end_to_end(): void
    {
        // Strictly synthetic records for Laporan > Nilai (zero real PII)
        $nilaiPeriod = AcademicPeriod::query()->create([
            'code' => '20268',
            'name' => '2026 Nilai Sintetik',
            'academic_year' => '2026/2027',
            'semester_type' => 1,
            'is_active' => false,
        ]);

        $emptyPeriod = AcademicPeriod::query()->create([
            'code' => '20269',
            'name' => '2026 Kosong Sintetik',
            'academic_year' => '2026/2027',
            'semester_type' => 2,
            'is_active' => false,
        ]);

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler']);

        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();

        // Create 4 synthetic students spanning all 4 GPA buckets (b1<=2.00, b2<=3.00, b3<=3.50, b4<=4.00)
        $bucketSpecs = [
            ['nim' => '2026980001', 'name' => 'Synthetic Nilai Student B1', 'ipk' => 1.85, 'ips' => 1.80, 'passed_ipk' => 1.85],
            ['nim' => '2026980002', 'name' => 'Synthetic Nilai Student B2', 'ipk' => 2.75, 'ips' => 2.70, 'passed_ipk' => 2.75],
            ['nim' => '2026980003', 'name' => 'Synthetic Nilai Student B3', 'ipk' => 3.25, 'ips' => 3.20, 'passed_ipk' => 3.25],
            ['nim' => '2026980004', 'name' => 'Synthetic Nilai Student B4', 'ipk' => 3.85, 'ips' => 3.90, 'passed_ipk' => 3.85],
        ];

        $nilaiStudents = [];
        foreach ($bucketSpecs as $idx => $spec) {
            $u = User::factory()->create([
                'name' => $spec['name'],
                'username' => $spec['nim'],
                'email' => "synthetic.nilai.{$idx}@campus.test",
                'locale' => 'id',
                'is_active' => true,
            ]);

            $stu = Student::query()->withoutUnitScope()->create([
                'user_id' => $u->getKey(),
                'study_program_id' => $this->studyProgram->getKey(),
                'curriculum_id' => $curriculum->getKey(),
                'entry_period_id' => $nilaiPeriod->getKey(),
                'lecture_system_id' => $learningSystem->getKey(),
                'nim' => $spec['nim'],
                'full_name' => $spec['name'],
                'gender' => 'L',
                'cohort_year' => 2026,
                'curriculum_year' => '2026',
                'gpa' => $spec['ipk'],
                'status' => 'active',
                'status_code' => 'A',
            ]);

            StudentSemesterStatus::query()->create([
                'student_id' => $stu->getKey(),
                'ref_academic_period_id' => $nilaiPeriod->getKey(),
                'semester_number' => 3,
                'status' => StudentSemesterStatus::STATUS_ACTIVE,
                'status_code' => 'A',
                'ips' => $spec['ips'],
                'ipk' => $spec['ipk'],
                'total_ipk' => $spec['ipk'],
                'passed_ipk' => $spec['passed_ipk'],
            ]);

            $nilaiStudents[] = $stu;
        }

        // Dynamic grade components for Cetak Nilai Perkuliahan + Distribusi Nilai
        $compTugas = RefGradeComponent::query()->firstOrCreate(['code' => 'TGS'], ['name' => 'TUGAS INDIVIDU']);
        $compUts = RefGradeComponent::query()->firstOrCreate(['code' => 'UTS'], ['name' => 'UTS']);
        $compUas = RefGradeComponent::query()->firstOrCreate(['code' => 'UAS'], ['name' => 'UAS']);
        $compHadir = RefGradeComponent::query()->firstOrCreate(['code' => 'KHD'], ['name' => 'KEHADIRAN']);

        $gradedClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $nilaiPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->course->getKey(),
            'name' => 'NILAI-1A',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 2,
            'meeting_count' => 16,
            'is_grade_locked' => true,
            'is_grade_published' => true,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $gradedClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        $ecTugas = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $gradedClass->getKey(),
            'grade_element_id' => $compTugas->getKey(),
            'weight' => 20.00,
            'sort_order' => 1,
        ]);
        $ecUts = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $gradedClass->getKey(),
            'grade_element_id' => $compUts->getKey(),
            'weight' => 30.00,
            'sort_order' => 2,
        ]);
        $ecUas = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $gradedClass->getKey(),
            'grade_element_id' => $compUas->getKey(),
            'weight' => 40.00,
            'sort_order' => 3,
        ]);
        $ecHadir = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $gradedClass->getKey(),
            'grade_element_id' => $compHadir->getKey(),
            'weight' => 10.00,
            'sort_order' => 4,
        ]);

        $enrollmentGraded = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $gradedClass->getKey(),
            'student_id' => $nilaiStudents[3]->getKey(),
            'student_nim' => $nilaiStudents[3]->nim,
            'student_name' => $nilaiStudents[3]->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'final_score' => 88.50,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
            'is_krs_edited' => true,
        ]);

        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $enrollmentGraded->getKey(),
            'lecture_class_evaluation_component_id' => $ecTugas->getKey(),
            'score' => 90.00,
        ]);
        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $enrollmentGraded->getKey(),
            'lecture_class_evaluation_component_id' => $ecUts->getKey(),
            'score' => 85.00,
        ]);
        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $enrollmentGraded->getKey(),
            'lecture_class_evaluation_component_id' => $ecUas->getKey(),
            'score' => 90.00,
        ]);
        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $enrollmentGraded->getKey(),
            'lecture_class_evaluation_component_id' => $ecHadir->getKey(),
            'score' => 90.00,
        ]);

        // Second ungraded unlocked class for Distribusi Nilai filter verification
        $ungradedClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $nilaiPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $this->failedCourse->getKey(),
            'name' => 'NILAI-1B',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'is_grade_locked' => false,
            'is_grade_published' => false,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $ungradedClass->getKey(),
            'student_id' => $nilaiStudents[0]->getKey(),
            'student_nim' => $nilaiStudents[0]->nim,
            'student_name' => $nilaiStudents[0]->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'final_score' => null,
            'grade_letter' => null,
            'grade_point' => null,
        ]);

        // Synthetic KKN course & enrollment
        $kknCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'KKN401',
            'name' => 'Kuliah Kerja Nyata Tematik Sintetik',
            'theory_credits' => 0,
            'practice_credits' => 4,
            'total_credits' => 4,
            'credits' => 4.00,
            'is_active' => true,
        ]);

        $kknClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $nilaiPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $kknCourse->getKey(),
            'name' => 'KKN-A',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 50,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'is_grade_locked' => true,
        ]);

        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $kknClass->getKey(),
            'student_id' => $nilaiStudents[2]->getKey(),
            'student_nim' => $nilaiStudents[2]->nim,
            'student_name' => $nilaiStudents[2]->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2026',
            'final_score' => 91.25,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
        ]);

        // 1. Sidebar ordering on GET /academic: level-2 Laporan groups AND exact 1..5 under Nilai
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Laporan Manual',
                'Mahasiswa',
                'Perkuliahan',
                'Dosen',
                'Tingkat Akhir',
                'Nilai',
            ])
            ->assertSeeInOrder([
                'IPK Mahasiswa',
                'Rekap Laporan IPK',
                'Distribusi Nilai',
                'Nilai KKN',
                'Cetak Nilai Perkuliahan',
            ]);

        // 2. All 3 new filter pages + 2 upgraded pages return 200 and dispatch open-report-tab
        $this->get('/academic/repp-ipk')
            ->assertOk()
            ->assertSee('Laporan IPK')
            ->assertSee('IPK Terendah')
            ->assertSee('IPK Tertinggi')
            ->assertSee('IPK ditampilkan')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(StudentGpaReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-rekapipk')
            ->assertOk()
            ->assertSee('Laporan IPK')
            ->assertSee('Unit Kerja')
            ->assertSee('Kurikulum')
            ->assertSee('Jenjang');

        Livewire::test(GpaRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-nilaikkn')
            ->assertOk()
            ->assertSee('Laporan Nilai KKN')
            ->assertSee('Program Studi')
            ->assertSee('Periode Akademik');

        Livewire::test(KknGradeReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-distribusinilai')
            ->assertOk()
            ->assertSee('Laporan Distribusi Nilai');

        Livewire::test(GradeDistributionReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-nilaikuliah')
            ->assertOk()
            ->assertSee('Laporan Nilai Perkuliahan');

        Livewire::test(LectureGradesReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3. GET /academic/rep-ipk (7 headers, min_gpa/max_gpa filter, and PDF)
        $this->get('/academic/rep-ipk?'.http_build_query([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'min_gpa' => '3.00',
            'max_gpa' => '3.60',
            'gpa_type' => 'ipk_lulus',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('IPK MAHASISWA PERIODE')
            ->assertSeeInOrder(['No', 'NIM', 'Nama', 'Jalur', 'Gelombang', 'Sistem Kuliah', 'IPK Lulus'])
            ->assertSee('2026980003')
            ->assertSee('3.25')
            ->assertDontSee('2026980001')
            ->assertDontSee('2026980004');

        $ipkPdf = $this->get('/academic/rep-ipk?'.http_build_query([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'gpa_type' => 'ipk_lulus',
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $ipkPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ipkPdf->headers->get('content-type'));

        // 4. GET /academic/rep-rekapipk (2-row grouped headers, exact bucket counts, and empty banner)
        $this->get('/academic/rep-rekapipk?'.http_build_query([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('IPK MAHASISWA PERIODE')
            ->assertSee('Range IPK')
            ->assertSee('0.00 - 2.00')
            ->assertSee('2.01 - 3.00')
            ->assertSee('3.01 - 3.50')
            ->assertSee('3.51 - 4.00')
            ->assertSee('Total Mahasiswa')
            ->assertSee('Rata-Rata IPK')
            ->assertSee('2.93')
            ->assertDontSee('Tidak ada data yang ditemukan');

        $this->get('/academic/rep-rekapipk?'.http_build_query([
            'academic_period_id' => $emptyPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Tidak ada data yang ditemukan');

        // 5. GET /academic/rep-distribusinilai (8 headers, filled/locked checks & filters)
        $this->get('/academic/rep-distribusinilai?'.http_build_query([
            'period_id' => $nilaiPeriod->getKey(),
            'unit' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DISTRIBUSI NILAI')
            ->assertSeeInOrder(['No', 'Kur.', 'Mata Kuliah', 'Nama Kelas', 'Pengajar', 'Isi Nilai', 'Presentase', 'Kunci Nilai'])
            ->assertSee('NILAI-1A')
            ->assertSee('100%')
            ->assertSee('NILAI-1B')
            ->assertSee('0%');

        $this->get('/academic/rep-distribusinilai?'.http_build_query([
            'period_id' => $nilaiPeriod->getKey(),
            'unit' => 'prodi:'.$this->studyProgram->getKey(),
            'is_filled' => 'filled',
            'is_locked' => 'locked',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('NILAI-1A')
            ->assertDontSee('NILAI-1B');

        // 6. GET /academic/rep-nilaikkn (7 headers + synthetic KKN enrollment match)
        $this->get('/academic/rep-nilaikkn?'.http_build_query([
            'study_program_id' => $this->studyProgram->getKey(),
            'academic_period_id' => $nilaiPeriod->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Laporan Nilai KKN')
            ->assertSeeInOrder(['No', 'NIM', 'Nama', 'SKS', 'Nilai Numerik', 'Nilai Huruf', 'Nilai Angka'])
            ->assertSee('2026980003')
            ->assertSee('Synthetic Nilai Student B3')
            ->assertSee('91.25')
            ->assertSee('4.00');

        // 7. GET /academic/rep-nilaikuliah (dynamic grade components, Sunting KRS?, Tanggal Cetak, Paraf Dosen :, PDF)
        $this->get('/academic/rep-nilaikuliah?'.http_build_query([
            'period_id' => $nilaiPeriod->getKey(),
            'lecture_class_id' => $gradedClass->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN NILAI PERKULIAHAN MAHASISWA')
            ->assertSee('TUGAS INDIVIDU')
            ->assertSee('(20,00%)')
            ->assertSee('UTS')
            ->assertSee('(30,00%)')
            ->assertSee('UAS')
            ->assertSee('(40,00%)')
            ->assertSee('KEHADIRAN')
            ->assertSee('(10,00%)')
            ->assertSee('Sunting KRS?')
            ->assertSee('Tanggal Cetak')
            ->assertSee('Paraf Dosen :')
            ->assertSee('2026980004')
            ->assertSee('88.50')
            ->assertSee('Synthetic Advisor Lecturer');

        $lectureGradesPdf = $this->get('/academic/rep-nilaikuliah?'.http_build_query([
            'period_id' => $nilaiPeriod->getKey(),
            'lecture_class_id' => $gradedClass->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $lectureGradesPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $lectureGradesPdf->headers->get('content-type'));
    }

    public function test_laporan_nilai_items_six_to_nine_sidebar_ordering_filter_pages_and_outputs(): void
    {
        // Strictly synthetic records for Laporan > Nilai items 6..9 (zero real PII)
        $nilaiPeriod = AcademicPeriod::query()->create([
            'code' => '20271',
            'name' => '2027 Nilai Lanjutan Sintetik',
            'academic_year' => '2027/2028',
            'semester_type' => 1,
            'is_active' => false,
        ]);

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler']);

        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();

        // 3 synthetic students with distinct IPK/IPS & genders for GPA Ranking order + limit tests
        $rankSpecs = [
            ['nim' => '2027970001', 'name' => 'Synthetic Rank Student Low', 'gender' => 'L', 'ipk' => 2.95, 'ips' => 3.00],
            ['nim' => '2027970002', 'name' => 'Synthetic Rank Student Top', 'gender' => 'P', 'ipk' => 3.92, 'ips' => 3.95],
            ['nim' => '2027970003', 'name' => 'Synthetic Rank Student Mid', 'gender' => 'L', 'ipk' => 3.55, 'ips' => 3.60],
        ];

        $rankStudents = [];
        foreach ($rankSpecs as $idx => $spec) {
            $u = User::factory()->create([
                'name' => $spec['name'],
                'username' => $spec['nim'],
                'email' => "synthetic.rank.{$idx}@campus.test",
                'locale' => 'id',
                'is_active' => true,
            ]);

            $stu = Student::query()->withoutUnitScope()->create([
                'user_id' => $u->getKey(),
                'study_program_id' => $this->studyProgram->getKey(),
                'curriculum_id' => $curriculum->getKey(),
                'entry_period_id' => $nilaiPeriod->getKey(),
                'lecture_system_id' => $learningSystem->getKey(),
                'nim' => $spec['nim'],
                'full_name' => $spec['name'],
                'gender' => $spec['gender'],
                'cohort_year' => 2027,
                'curriculum_year' => '2026',
                'gpa' => $spec['ipk'],
                'status' => 'active',
                'status_code' => 'A',
            ]);

            StudentSemesterStatus::query()->create([
                'student_id' => $stu->getKey(),
                'ref_academic_period_id' => $nilaiPeriod->getKey(),
                'semester_number' => 2,
                'status' => StudentSemesterStatus::STATUS_ACTIVE,
                'status_code' => 'A',
                'ips' => $spec['ips'],
                'ipk' => $spec['ipk'],
                'total_ipk' => $spec['ipk'],
                'passed_ipk' => $spec['ipk'],
            ]);

            $rankStudents[] = $stu;
        }

        // Dynamic grade components + class + scores for rep-nilaimhs, rep-nilaimk, and rep-kuncinilai
        $compTugas = RefGradeComponent::query()->firstOrCreate(['code' => 'TGS'], ['name' => 'TUGAS INDIVIDU']);
        $compUts = RefGradeComponent::query()->firstOrCreate(['code' => 'UTS'], ['name' => 'UTS']);
        $compUas = RefGradeComponent::query()->firstOrCreate(['code' => 'UAS'], ['name' => 'UAS']);

        $populatedCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN701',
            'name' => 'Synthetic Grade Analytics',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'is_active' => true,
        ]);

        $unpopulatedCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN702',
            'name' => 'Synthetic Unenrolled Course',
            'theory_credits' => 2,
            'practice_credits' => 0,
            'total_credits' => 2,
            'credits' => 2.00,
            'is_active' => true,
        ]);

        $gradeClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $nilaiPeriod->getKey(),
            'study_program_id' => $this->studyProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $populatedCourse->getKey(),
            'name' => 'NILAI-6A',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 1,
            'meeting_count' => 16,
            'is_grade_locked' => true,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        $ecTugas = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'grade_element_id' => $compTugas->getKey(),
            'weight' => 25.00,
            'sort_order' => 1,
        ]);
        $ecUts = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'grade_element_id' => $compUts->getKey(),
            'weight' => 35.00,
            'sort_order' => 2,
        ]);
        $ecUas = LectureClassEvaluationComponent::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'grade_element_id' => $compUas->getKey(),
            'weight' => 40.00,
            'sort_order' => 3,
        ]);

        $enrollment = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'student_id' => $rankStudents[1]->getKey(),
            'student_nim' => $rankStudents[1]->nim,
            'student_name' => $rankStudents[1]->full_name,
            'study_program_id' => $this->studyProgram->getKey(),
            'entry_year' => '2027',
            'final_score' => 91.50,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passed' => true,
        ]);

        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $enrollment->getKey(),
            'lecture_class_evaluation_component_id' => $ecTugas->getKey(),
            'score' => 90.00,
        ]);
        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $enrollment->getKey(),
            'lecture_class_evaluation_component_id' => $ecUts->getKey(),
            'score' => 92.00,
        ]);
        LectureClassStudentScore::query()->create([
            'lecture_class_enrollment_id' => $enrollment->getKey(),
            'lecture_class_evaluation_component_id' => $ecUas->getKey(),
            'score' => 92.00,
        ]);

        // Synthetic grade-lock audit log events (2 distinct executors, 2 locks, 1 unlock)
        $secondExecutor = User::factory()->create([
            'name' => 'Synthetic Lock Executor',
            'username' => 'syn_lock_exec',
            'email' => 'synthetic.lock.exec@campus.test',
            'locale' => 'id',
            'is_active' => true,
        ]);

        LectureClassGradeLog::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'user_id' => $this->admin->getKey(),
            'action_type' => LectureClassGradeLog::ACTION_LOCK,
            'description' => 'Synthetic lock #1',
            'affected_count' => 1,
        ]);
        LectureClassGradeLog::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'user_id' => $secondExecutor->getKey(),
            'action_type' => LectureClassGradeLog::ACTION_UNLOCK,
            'description' => 'Synthetic unlock #1',
            'affected_count' => 1,
        ]);
        LectureClassGradeLog::query()->create([
            'lecture_class_id' => $gradeClass->getKey(),
            'user_id' => $this->admin->getKey(),
            'action_type' => LectureClassGradeLog::ACTION_LOCK,
            'description' => 'Synthetic lock #2',
            'affected_count' => 1,
        ]);

        // 1. Sidebar ordering on GET /academic under Laporan > Nilai includes items 1..9 in exact order
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'IPK Mahasiswa',
                'Rekap Laporan IPK',
                'Distribusi Nilai',
                'Nilai KKN',
                'Cetak Nilai Perkuliahan',
                'Nilai Mahasiswa',
                'Ranking IPK',
                'Nilai MK per Periode',
                'Laporan Kunci Nilai Perkuliahan',
            ]);

        // 2. All 4 new filter pages return 200 and dispatch open-report-tab cleanly
        $this->get('/academic/repp-nilaimhs')
            ->assertOk()
            ->assertSee('Laporan Nilai Mahasiswa')
            ->assertSee('Periode Akademik')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Kelas Perkuliahan')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(StudentGradesReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-ipktertinggi')
            ->assertOk()
            ->assertSee('Rangking IPK')
            ->assertSee('Unit Kerja')
            ->assertSee('Angkatan')
            ->assertSee('Jumlah Mahasiswa');

        Livewire::test(GpaRankingReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-nilaimk')
            ->assertOk()
            ->assertSee('Nilai MK per Periode')
            ->assertSee('Mata Kuliah')
            ->assertSee('Dosen Pengajar');

        Livewire::test(CoursePeriodGradesReportPage::class)
            ->fillForm(['course_id' => $populatedCourse->getKey()])
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-kuncinilai')
            ->assertOk()
            ->assertSee('Kunci Nilai Perkuliahan')
            ->assertSee('Periode Akademik')
            ->assertSee('Unit Kerja');

        Livewire::test(GradeLockReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3. GET /academic/rep-nilaimhs returns 200 (dynamic components + NILAI ANGKA/HURUF/KET. + PDF)
        $this->get('/academic/rep-nilaimhs?'.http_build_query([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'lecture_class_id' => $gradeClass->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR NILAI MAHASISWA')
            ->assertSee('TUGAS INDIVIDU')
            ->assertSee('(25,00%)')
            ->assertSee('UTS')
            ->assertSee('(35,00%)')
            ->assertSee('UAS')
            ->assertSee('(40,00%)')
            ->assertSee('NILAI')
            ->assertSee('NILAI ANGKA')
            ->assertSee('NILAI HURUF')
            ->assertSee('KET.')
            ->assertSee('2027970002')
            ->assertSee('Synthetic Rank Student Top')
            ->assertSee('91.50')
            ->assertSee('4.00');

        $studentGradeListPdf = $this->get('/academic/rep-nilaimhs?'.http_build_query([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'lecture_class_id' => $gradeClass->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $studentGradeListPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $studentGradeListPdf->headers->get('content-type'));

        // 4. GET /academic/rep-ipktertinggi returns 200 (8 headers, highest GPA first, respects limit)
        $this->get('/academic/rep-ipktertinggi?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'academic_period_id' => $nilaiPeriod->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('DAFTAR IPK PER PRODI')
            ->assertSeeInOrder(['No', 'NIM', 'Nama', 'Jenis Kelamin', 'Jurusan', 'Angkatan', 'Nilai IPK', 'Nilai IPS'])
            ->assertSeeInOrder(['2027970002', '2027970003', '2027970001'])
            ->assertSee('3.92')
            ->assertSee('3.95');

        $this->get('/academic/rep-ipktertinggi?'.http_build_query([
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'academic_period_id' => $nilaiPeriod->getKey(),
            'limit' => '2',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Top 2 Mahasiswa')
            ->assertSee('2027970002')
            ->assertSee('2027970003')
            ->assertDontSee('2027970001');

        // 5. GET /academic/rep-nilaimk returns 200 (4 headers + populated row + yellow empty banner when unpopulated)
        $this->get('/academic/rep-nilaimk?'.http_build_query([
            'course_id' => $populatedCourse->getKey(),
            'academic_period_id' => $nilaiPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('NILAI MATA KULIAH PER PERIODE')
            ->assertSeeInOrder(['NIM', 'Nama Mahasiswa', 'Nilai', 'Lulus'])
            ->assertSee('2027970002')
            ->assertSee('Synthetic Rank Student Top')
            ->assertSee('A (91.50)')
            ->assertSee('Lulus')
            ->assertDontSee('Tidak ada data yang ditemukan');

        $this->get('/academic/rep-nilaimk?'.http_build_query([
            'course_id' => $unpopulatedCourse->getKey(),
            'academic_period_id' => $nilaiPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('Tidak ada data yang ditemukan')
            ->assertSee('Data tidak ditemukan');

        // 6. GET /academic/rep-kuncinilai returns 200 (6 headers, exact audit counts, TOTAL row, PDF)
        $this->get('/academic/rep-kuncinilai?'.http_build_query([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN KUNCI NILAI PERKULIAHAN')
            ->assertSeeInOrder(['No.', 'Program Studi', 'Mata Kuliah', 'Eksekutor', 'Kunci Nilai', 'Buka Kunci Nilai'])
            ->assertSee('SYN701 - Synthetic Grade Analytics (NILAI-6A)')
            ->assertSee('TOTAL');

        $gradeLockData = app(\App\Services\Academic\AcademicReportService::class)->buildGradeLockReportData([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
        ]);
        $this->assertCount(1, $gradeLockData['rows']);
        $this->assertSame(2, $gradeLockData['rows'][0]['executor_count']);
        $this->assertSame(2, $gradeLockData['rows'][0]['lock_count']);
        $this->assertSame(1, $gradeLockData['rows'][0]['unlock_count']);
        $this->assertSame(2, $gradeLockData['totals']['total_lock_count']);
        $this->assertSame(1, $gradeLockData['totals']['total_unlock_count']);

        $gradeLockPdf = $this->get('/academic/rep-kuncinilai?'.http_build_query([
            'academic_period_id' => $nilaiPeriod->getKey(),
            'unit_key' => 'prodi:'.$this->studyProgram->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $gradeLockPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $gradeLockPdf->headers->get('content-type'));
    }

    public function test_laporan_administrasi_sidebar_ordering_filter_pages_and_all_four_reports_end_to_end(): void
    {
        // Strictly synthetic records for Laporan > Administrasi items 1..4 (zero real PII)
        $adminPeriod = AcademicPeriod::query()->create([
            'code' => '20281',
            'name' => '2028 Administrasi Sintetik',
            'academic_year' => '2028/2029',
            'semester_type' => 1,
            'is_active' => false,
        ]);

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler']);

        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();

        // Create an isolated synthetic study program under the existing faculty for exact KRS & status counts
        $isolatedProgram = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $this->studyProgram->faculty_id,
            'code' => 'SYN-ADM',
            'name' => 'Synthetic Administration Engineering',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $adminCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $isolatedProgram->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN801',
            'name' => 'Synthetic Administration Seminar',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'is_active' => true,
        ]);

        $adminClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $adminPeriod->getKey(),
            'study_program_id' => $isolatedProgram->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $adminCourse->getKey(),
            'name' => 'ADM-A',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 3,
            'meeting_count' => 16,
        ]);

        $this->advisor->update([
            'homebase_program_id' => $isolatedProgram->getKey(),
            'homebase_type' => Employee::HOMEBASE_TYPE_STUDY_PROGRAM,
            'homebase_id' => $isolatedProgram->getKey(),
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $adminClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        // 4 synthetic students in isolatedProgram:
        // - 2 taken + valid (cohort 2026, 2027)
        // - 1 taken + unvalid (cohort 2027)
        // - 1 not taken (cohort 2028)
        $studentSpecs = [
            ['nim' => '2028810001', 'name' => 'Synthetic Admin Valid One', 'cohort' => 2026, 'krs' => StudentSemesterStatus::KRS_APPROVED, 'enroll' => true, 'ips' => 3.75, 'sks' => 20, 'passed' => 40],
            ['nim' => '2028810002', 'name' => 'Synthetic Admin Valid Two', 'cohort' => 2027, 'krs' => StudentSemesterStatus::KRS_APPROVED, 'enroll' => true, 'ips' => 3.50, 'sks' => 18, 'passed' => 36],
            ['nim' => '2028810003', 'name' => 'Synthetic Admin Pending One', 'cohort' => 2027, 'krs' => StudentSemesterStatus::KRS_PENDING, 'enroll' => true, 'ips' => 3.10, 'sks' => 15, 'passed' => 30],
            ['nim' => '2028810004', 'name' => 'Synthetic Admin Empty One', 'cohort' => 2028, 'krs' => StudentSemesterStatus::KRS_NOT_SUBMITTED, 'enroll' => false, 'ips' => 0.00, 'sks' => 0, 'passed' => 0],
        ];

        $firstEnrollment = null;

        foreach ($studentSpecs as $idx => $spec) {
            $u = User::factory()->create([
                'name' => $spec['name'],
                'username' => $spec['nim'],
                'email' => "synthetic.adm.{$idx}@campus.test",
                'locale' => 'id',
                'is_active' => true,
            ]);

            $stu = Student::query()->withoutUnitScope()->create([
                'user_id' => $u->getKey(),
                'study_program_id' => $isolatedProgram->getKey(),
                'curriculum_id' => $curriculum->getKey(),
                'entry_period_id' => $adminPeriod->getKey(),
                'advisor_lecturer_id' => $this->advisor->getKey(),
                'academic_advisor_id' => $this->advisor->getKey(),
                'lecture_system_id' => $learningSystem->getKey(),
                'nim' => $spec['nim'],
                'full_name' => $spec['name'],
                'gender' => 'L',
                'cohort_year' => $spec['cohort'],
                'curriculum_year' => '2026',
                'status' => 'active',
                'status_code' => 'A',
            ]);

            StudentSemesterStatus::query()->create([
                'student_id' => $stu->getKey(),
                'ref_academic_period_id' => $adminPeriod->getKey(),
                'advisor_employee_id' => $this->advisor->getKey(),
                'semester_number' => 3,
                'status' => StudentSemesterStatus::STATUS_ACTIVE,
                'status_code' => 'A',
                'krs_status' => $spec['krs'],
                'semester_credits' => $spec['sks'],
                'max_credit_limit' => 24,
                'total_credits' => $spec['passed'] + $spec['sks'],
                'passed_credits' => $spec['passed'],
                'ips' => $spec['ips'],
                'ipk' => $spec['ips'],
            ]);

            if ($spec['enroll']) {
                $enrollment = LectureClassEnrollment::query()->create([
                    'lecture_class_id' => $adminClass->getKey(),
                    'student_id' => $stu->getKey(),
                    'student_nim' => $stu->nim,
                    'student_name' => $stu->full_name,
                    'study_program_id' => $isolatedProgram->getKey(),
                    'entry_year' => (string) $spec['cohort'],
                ]);
                $firstEnrollment ??= $enrollment;
            }
        }

        // Questionnaire scale options, 1 scale question, 1 open question, and synthetic responses + feedback
        $category = EdomCategory::query()->firstOrCreate(
            ['name' => 'Synthetic Evaluation Category'],
            ['sort_order' => 1],
        );

        $educationLevel = RefUniversityEducationLevel::query()->first()
            ?? RefUniversityEducationLevel::query()->create([
                'degree_code' => 'S1',
                'degree_name' => 'Strata 1',
            ]);

        foreach ([1 => 'Kurang', 2 => 'Cukup', 3 => 'Baik', 4 => 'Sangat Baik'] as $score => $label) {
            QuestionnaireAnswer::query()->create([
                'ref_academic_period_id' => $adminPeriod->getKey(),
                'education_level_id' => $educationLevel->getKey(),
                'sort_order' => $score,
                'label' => $label,
                'score' => $score,
            ]);
        }

        $scaleQuestion = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $adminPeriod->getKey(),
            'edom_category_id' => $category->getKey(),
            'category' => $category->name,
            'question_type' => QuestionnaireQuestion::TYPE_SCALE,
            'is_essay' => false,
            'question_text' => 'Synthetic evaluation clarity question',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $openQuestion = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $adminPeriod->getKey(),
            'edom_category_id' => $category->getKey(),
            'category' => $category->name,
            'question_type' => QuestionnaireQuestion::TYPE_OPEN,
            'is_essay' => true,
            'question_text' => 'Synthetic open feedback prompt',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->assertNotNull($firstEnrollment);

        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $adminClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'lecture_class_enrollment_id' => $firstEnrollment->getKey(),
            'questionnaire_question_id' => $scaleQuestion->getKey(),
            'score' => 4,
            'submitted_at' => now(),
        ]);

        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $adminClass->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'lecture_class_enrollment_id' => $firstEnrollment->getKey(),
            'questionnaire_question_id' => $openQuestion->getKey(),
            'score' => null,
            'answer_text' => 'Synthetic constructive lecture feedback sample.',
            'submitted_at' => now(),
        ]);

        // 1. Sidebar ordering on GET /academic: all 7 top-level Laporan groups + Administrasi items 1..4
        $sidebarResponse = $this->get('/academic')->assertOk();
        $sidebarHtml = (string) $sidebarResponse->getContent();
        $laporanPos = strpos($sidebarHtml, 'Laporan Manual');
        $this->assertNotFalse($laporanPos, 'Laporan Manual must appear in /academic sidebar.');
        $laporanHtml = substr($sidebarHtml, $laporanPos);

        $expectedTopGroups = [
            'Laporan Manual',
            'Mahasiswa',
            'Perkuliahan',
            'Dosen',
            'Tingkat Akhir',
            'Nilai',
            'Administrasi',
        ];
        $prevPos = -1;
        foreach ($expectedTopGroups as $groupLabel) {
            $pos = strpos($laporanHtml, $groupLabel, max(0, $prevPos + 1));
            $this->assertNotFalse($pos, "Expected top-level Laporan group [{$groupLabel}] in exact order.");
            $this->assertGreaterThan($prevPos, $pos, "Expected [{$groupLabel}] after previous Laporan group.");
            $prevPos = $pos;
        }

        $sidebarResponse->assertSeeInOrder([
            'Rekap Kuesioner',
            'Rekap KRS',
            'Status Semester Mahasiswa',
            'Jumlah Mahasiswa Per Status',
        ]);

        // 2. All 3 new filter pages + upgraded Status Semester Mahasiswa return 200 & validate cohort_end >= cohort_start
        $this->get('/academic/repp-rekapangket')
            ->assertOk()
            ->assertSee('Rekap Kuesioner')
            ->assertSee('Homebase Dosen')
            ->assertSee('Periode Akademik')
            ->assertSee('Dosen')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(QuestionnaireRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-rekapkrs')
            ->assertOk()
            ->assertSee('Rekap KRS')
            ->assertSee('Periode Akademik')
            ->assertSee('Program Studi');

        Livewire::test(KrsRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-statussemester')
            ->assertOk()
            ->assertSee('Status Semester Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(StudentSemesterStatusReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-statusmhs5thn')
            ->assertOk()
            ->assertSee('Jumlah Mahasiswa Per Status')
            ->assertSee('Unit Kerja')
            ->assertSee('Status Mahasiswa')
            ->assertSee('Angkatan Mulai')
            ->assertSee('Angkatan Sampai');

        // Reject cohort_end < cohort_start on repp-statusmhs5thn
        Livewire::test(StudentCountByStatusReportPage::class)
            ->fillForm([
                'cohort_start' => '2028',
                'cohort_end' => '2026',
            ])
            ->call('openInNewTab')
            ->assertHasFormErrors(['cohort_end']);

        Livewire::test(StudentCountByStatusReportPage::class)
            ->fillForm([
                'cohort_start' => '2026',
                'cohort_end' => '2028',
            ])
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3. GET /academic/rep-rekapangket returns 200 (HTML + PDF)
        $this->get('/academic/rep-rekapangket?'.http_build_query([
            'homebase_unit_key' => 'prodi:'.$isolatedProgram->getKey(),
            'academic_period_id' => $adminPeriod->getKey(),
            'lecturer_id' => $this->advisor->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN REKAP KUESIONER')
            ->assertSee('Synthetic Administration Seminar (ADM-A)')
            ->assertSee('Total Jawaban')
            ->assertSee('Total Skor')
            ->assertSee('Nilai Total')
            ->assertSee('Rata-Rata Total')
            ->assertSee('Predikat')
            ->assertSee('Kritik &amp; Saran', false)
            ->assertSee('Synthetic constructive lecture feedback sample.');

        $rekapAngketPdf = $this->get('/academic/rep-rekapangket?'.http_build_query([
            'homebase_unit_key' => 'prodi:'.$isolatedProgram->getKey(),
            'academic_period_id' => $adminPeriod->getKey(),
            'lecturer_id' => $this->advisor->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $rekapAngketPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $rekapAngketPdf->headers->get('content-type'));

        // 4. GET /academic/rep-rekapkrs returns 200 (grouped headers + verified synthetic counts & percentages)
        $this->get('/academic/rep-rekapkrs?'.http_build_query([
            'academic_period_id' => $adminPeriod->getKey(),
            'study_program_id' => 'prodi:'.$isolatedProgram->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN REKAP KRS')
            ->assertSee('SUDAH KRS')
            ->assertSee('SUDAH VALID')
            ->assertSee('BELUM VALID')
            ->assertSee('BELUM KRS')
            ->assertSee('TOTAL KESELURUHAN')
            ->assertSee('PERSENTASE (%)')
            ->assertSee('S1 - Synthetic Administration Engineering')
            ->assertSee('50%')
            ->assertSee('25%')
            ->assertSee('100%');

        $krsRecapData = app(\App\Services\Academic\AcademicReportService::class)->buildKrsRecapReportData([
            'academic_period_id' => $adminPeriod->getKey(),
            'study_program_id' => 'prodi:'.$isolatedProgram->getKey(),
        ]);
        $this->assertSame(2, $krsRecapData['totals']['sum_taken_valid']);
        $this->assertSame(1, $krsRecapData['totals']['sum_taken_unvalid']);
        $this->assertSame(1, $krsRecapData['totals']['sum_not_taken']);
        $this->assertSame(4, $krsRecapData['totals']['grand_total']);
        $this->assertSame('50%', $krsRecapData['percentages']['pct_taken_valid']);
        $this->assertSame('25%', $krsRecapData['percentages']['pct_taken_unvalid']);
        $this->assertSame('25%', $krsRecapData['percentages']['pct_not_taken']);
        $this->assertSame('100%', $krsRecapData['percentages']['pct_total']);

        // 5. GET /academic/rep-statussemester returns 200 (all 14 headers + HTML + PDF)
        $this->get('/academic/rep-statussemester?'.http_build_query([
            'unit_key' => 'prodi:'.$isolatedProgram->getKey(),
            'academic_period_id' => $adminPeriod->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN STATUS SEMESTER MAHASISWA')
            ->assertSeeInOrder([
                'No.',
                'NIM',
                'Nama',
                'Angkatan',
                'Sistem Kuliah',
                'Dosen Wali',
                'Semester',
                'Status Semester',
                'Status KRS',
                'SKS',
                'Batas SKS',
                'SKS Tempuh',
                'SKS Lulus',
                'IPS',
            ])
            ->assertSee('2028810001')
            ->assertSee('Synthetic Admin Valid One')
            ->assertSee('Terisi dan Disetujui')
            ->assertSee('Terisi Belum Disetujui')
            ->assertSee('Belum Terisi')
            ->assertSee('3.75');

        $statusSemPdf = $this->get('/academic/rep-statussemester?'.http_build_query([
            'unit_key' => 'prodi:'.$isolatedProgram->getKey(),
            'academic_period_id' => $adminPeriod->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $statusSemPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $statusSemPdf->headers->get('content-type'));

        // 6. GET /academic/rep-statusmhs5thn returns 200 (multi-year ANGKATAN headers + Jumlah Total + PDF)
        $this->get('/academic/rep-statusmhs5thn?'.http_build_query([
            'unit_key' => 'prodi:'.$isolatedProgram->getKey(),
            'academic_period_id' => $adminPeriod->getKey(),
            'student_status' => 'A',
            'cohort_start' => '2026',
            'cohort_end' => '2028',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP MAHASISWA BERDASARKAN STATUS')
            ->assertSee('FAKULTAS-JURUSAN')
            ->assertSee('ANGKATAN')
            ->assertSeeInOrder(['2026', '2027', '2028'])
            ->assertSee('Synthetic Administration Engineering')
            ->assertSee('Jumlah Total');

        $countData = app(\App\Services\Academic\AcademicReportService::class)->buildStudentCountByStatusReportData([
            'unit_key' => 'prodi:'.$isolatedProgram->getKey(),
            'academic_period_id' => $adminPeriod->getKey(),
            'student_status' => 'A',
            'cohort_start' => '2026',
            'cohort_end' => '2028',
        ]);
        $this->assertSame([2026, 2027, 2028], $countData['cohort_years']);
        $this->assertCount(1, $countData['rows']);
        $this->assertSame([1, 2, 1], $countData['rows'][0]['year_counts']);
        $this->assertSame(4, $countData['rows'][0]['row_total']);
        $this->assertSame(4, $countData['grand_total']);

        $statusCountPdf = $this->get('/academic/rep-statusmhs5thn?'.http_build_query([
            'unit_key' => 'prodi:'.$isolatedProgram->getKey(),
            'academic_period_id' => $adminPeriod->getKey(),
            'student_status' => 'A',
            'cohort_start' => '2026',
            'cohort_end' => '2028',
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $statusCountPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $statusCountPdf->headers->get('content-type'));
    }

    public function test_laporan_administrasi_items_5_to_10_sidebar_order_filter_pages_reports_and_ms_kalender_integrity(): void
    {
        // Strictly synthetic records for Laporan > Administrasi items 5..10 (zero real PII)
        $reportPeriod = AcademicPeriod::query()->create([
            'code' => '20291',
            'name' => '2029 Ganjil Sintetik',
            'academic_year' => '2029/2030',
            'semester_type' => 1,
            'is_active' => false,
        ]);

        $emptyCalendarPeriod = AcademicPeriod::query()->create([
            'code' => '20292',
            'name' => '2029 Genap Kosong Sintetik',
            'academic_year' => '2029/2030',
            'semester_type' => 2,
            'is_active' => false,
        ]);

        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler']);
        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();

        $program = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $this->studyProgram->faculty_id,
            'code' => 'SYN-AD2',
            'name' => 'Synthetic Systems Management',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        // Synthetic students for rep-statusmhs
        foreach ([
            ['nim' => '2029910001', 'name' => 'Synthetic Status Alpha', 'cohort' => 2027, 'status' => StudentSemesterStatus::STATUS_ACTIVE, 'code' => 'A'],
            ['nim' => '2029910002', 'name' => 'Synthetic Status Beta', 'cohort' => 2027, 'status' => StudentSemesterStatus::STATUS_ACTIVE, 'code' => 'A'],
            ['nim' => '2029910003', 'name' => 'Synthetic Status Gamma', 'cohort' => 2028, 'status' => StudentSemesterStatus::STATUS_LEAVE, 'code' => 'C'],
        ] as $idx => $spec) {
            $u = User::factory()->create([
                'name' => $spec['name'],
                'username' => $spec['nim'],
                'email' => "synthetic.adm2.{$idx}@campus.test",
                'locale' => 'id',
                'is_active' => true,
            ]);

            $stu = Student::query()->withoutUnitScope()->create([
                'user_id' => $u->getKey(),
                'study_program_id' => $program->getKey(),
                'curriculum_id' => $curriculum->getKey(),
                'entry_period_id' => $reportPeriod->getKey(),
                'advisor_lecturer_id' => $this->advisor->getKey(),
                'academic_advisor_id' => $this->advisor->getKey(),
                'lecture_system_id' => $learningSystem->getKey(),
                'nim' => $spec['nim'],
                'full_name' => $spec['name'],
                'gender' => 'L',
                'cohort_year' => $spec['cohort'],
                'curriculum_year' => '2026',
                'status' => $spec['status'],
                'status_code' => $spec['code'],
            ]);

            StudentSemesterStatus::query()->create([
                'student_id' => $stu->getKey(),
                'ref_academic_period_id' => $reportPeriod->getKey(),
                'advisor_employee_id' => $this->advisor->getKey(),
                'semester_number' => 2,
                'status' => $spec['status'],
                'status_code' => $spec['code'],
                'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                'semester_credits' => 18,
                'max_credit_limit' => 24,
                'total_credits' => 36,
                'passed_credits' => 18,
                'ips' => 3.60,
                'ipk' => 3.60,
            ]);
        }

        // Synthetic calendar event for rep-kalender
        $activity = RefAcademicActivity::query()->firstOrCreate(
            ['code' => 'SYN-KAL'],
            [
                'name' => 'Synthetic Orientation Week',
                'background_color' => '#2563EB',
                'is_active' => true,
            ],
        );

        RefAcademicCalendar::query()->create([
            'ref_academic_period_id' => $reportPeriod->getKey(),
            'ref_academic_activity_id' => $activity->getKey(),
            'start_date' => '2029-09-01',
            'end_date' => '2029-09-05',
            'description' => 'Synthetic campus orientation schedule.',
            'notes' => 'Synthetic campus orientation schedule.',
            'is_holiday' => false,
            'is_active' => true,
        ]);

        // Synthetic classroom, courses, lecture classes, schedules & enrollments for rep-kapasitaskelas, rep-monitoringkelas & rep-jadwalmingguanprodi
        $room = RefClassroom::query()->firstOrCreate(
            ['code' => 'SYN-R101'],
            [
                'name' => 'Synthetic Room 101',
                'location' => 'Synthetic Building A',
                'capacity' => 45,
                'is_active' => true,
            ],
        );

        $courseMon = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $program->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN901',
            'name' => 'Synthetic Data Modeling',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'default_semester' => 3,
            'is_active' => true,
        ]);

        $courseWed = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $program->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN902',
            'name' => 'Synthetic Software Architecture',
            'theory_credits' => 2,
            'practice_credits' => 0,
            'total_credits' => 2,
            'credits' => 2.00,
            'default_semester' => 5,
            'is_active' => true,
        ]);

        $classMon = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $reportPeriod->getKey(),
            'study_program_id' => $program->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseMon->getKey(),
            'name' => 'MON-A',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 2,
            'meeting_count' => 16,
        ]);

        $classWed = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $reportPeriod->getKey(),
            'study_program_id' => $program->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $courseWed->getKey(),
            'name' => 'WED-B',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 35,
            'enrolled_count' => 1,
            'meeting_count' => 16,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $classMon->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);
        LectureClassLecturer::query()->create([
            'lecture_class_id' => $classWed->getKey(),
            'employee_id' => $this->advisor->getKey(),
            'sort_order' => 1,
        ]);

        // Insert Wednesday first, Monday second to verify strict weekday chronological sorting (Senin before Rabu)
        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $classWed->getKey(),
            'day_of_week' => 3,
            'start_time' => '10:00:00',
            'end_time' => '11:40:00',
            'room_id' => $room->getKey(),
            'sort_order' => 1,
        ]);
        LectureClassWeeklySchedule::query()->create([
            'lecture_class_id' => $classMon->getKey(),
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
            'room_id' => $room->getKey(),
            'sort_order' => 1,
        ]);

        $enrolledStudent = Student::query()->withoutUnitScope()->where('nim', '2029910001')->firstOrFail();
        LectureClassEnrollment::query()->create([
            'lecture_class_id' => $classMon->getKey(),
            'student_id' => $enrolledStudent->getKey(),
            'student_nim' => $enrolledStudent->nim,
            'student_name' => $enrolledStudent->full_name,
            'study_program_id' => $program->getKey(),
            'entry_year' => '2027',
        ]);

        // Non-lecturer synthetic staff record for rep-daftarpeg
        $staffType = RefEmployeeType::query()->firstOrCreate(
            ['code' => 'SYN-TENDIK'],
            [
                'position_type' => RefEmployeeType::POSITION_TYPE_STAFF,
                'name' => 'Tenaga Kependidikan Sintetik',
            ],
        );

        Employee::query()->withoutUnitScope()->create([
            'homebase_type' => Employee::HOMEBASE_TYPE_UNIVERSITY,
            'homebase_id' => 1,
            'homebase_program_id' => null,
            'nip' => '199901012029011001',
            'nidn' => null,
            'full_name' => 'Synthetic Staff Operator',
            'gender' => Employee::GENDER_MALE,
            'birth_place' => 'Synthetic City',
            'birth_date' => '1990-03-03',
            'phone' => '080000000123',
            'campus_email' => 'synthetic.staff@campus.test',
            'employee_type_id' => $staffType->getKey(),
            'is_active' => true,
        ]);

        // 1. Sidebar ordering on GET /academic under Laporan > Administrasi includes items 1..10 in exact order
        $sidebarResponse = $this->get('/academic')->assertOk();
        $sidebarResponse->assertSeeInOrder([
            'Rekap Kuesioner',
            'Rekap KRS',
            'Status Semester Mahasiswa',
            'Jumlah Mahasiswa Per Status',
            'Status Mahasiswa',
            'Kalender Akademik',
            'Kapasitas Kelas',
            'Monitoring Kelas',
            'Daftar Pegawai',
            'Jadwal Mingguan Prodi',
        ]);

        // 2. All 5 new filter pages + upgraded Status Mahasiswa return 200
        $this->get('/academic/repp-statusmhs')
            ->assertOk()
            ->assertSee('Rekap Status Akademik')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(StudentAcademicStatusReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-kalender')
            ->assertOk()
            ->assertSee('Laporan Kalender Akademik')
            ->assertSee('Periode Akademik');

        Livewire::test(AcademicCalendarReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-kapasitaskelas')
            ->assertOk()
            ->assertSee('Laporan Kapasitas Kelas')
            ->assertSee('Unit Kerja')
            ->assertSee('Dosen Pengajar');

        Livewire::test(ClassCapacityReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-monitoringkelas')
            ->assertOk()
            ->assertSee('Monitoring Kelas')
            ->assertSee('Tahun Kurikulum')
            ->assertSee('Program Studi')
            ->assertSee('Kelas Mahasiswa')
            ->assertSee('Nama Dosen');

        Livewire::test(ClassMonitoringReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-daftarpeg')
            ->assertOk()
            ->assertSee('Daftar Pegawai')
            ->assertSee('Home base')
            ->assertSee('Jenis Pegawai')
            ->assertSee('Jenis Kelamin')
            ->assertSee('Status Aktif');

        Livewire::test(EmployeeListReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-jadwalmingguanprodi')
            ->assertOk()
            ->assertSee('Jadwal Mingguan Prodi')
            ->assertSee('Periode Akademik')
            ->assertSee('Program Studi')
            ->assertSee('Dosen')
            ->assertSee('Tahun Kurikulum')
            ->assertSee('Semester');

        Livewire::test(WeeklyProgramScheduleReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3. GET /academic/rep-statusmhs returns 200 (5 headers, TOTAL, synthetic counts)
        $this->get('/academic/rep-statusmhs?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'unit_key' => 'study_program:'.$program->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAPITULASI MAHASISWA BERDASARKAN STATUS AKADEMIK PERIODE')
            ->assertSeeInOrder(['No.', 'Program Studi', 'Angkatan', 'Status Mahasiswa', 'Jumlah'])
            ->assertSee('Synthetic Systems Management')
            ->assertSee('TOTAL');

        $statusMhsPdf = $this->get('/academic/rep-statusmhs?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'unit_key' => 'study_program:'.$program->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $statusMhsPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $statusMhsPdf->headers->get('content-type'));

        // 4. GET /academic/rep-kalender returns 200 (populated event + empty banner + PDF)
        $this->get('/academic/rep-kalender?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN KALENDER AKADEMIK')
            ->assertSeeInOrder(['No.', 'Kode', 'Kegiatan Akademik', 'Tanggal Mulai', 'Tanggal Selesai', 'Keterangan', 'Status'])
            ->assertSee('SYN-KAL')
            ->assertSee('Synthetic Orientation Week')
            ->assertSee('01 September 2029')
            ->assertSee('Aktif')
            ->assertDontSee('Tidak ada data yang ditemukan');

        $this->get('/academic/rep-kalender?'.http_build_query([
            'academic_period_id' => $emptyCalendarPeriod->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN KALENDER AKADEMIK')
            ->assertSee('Tidak ada data yang ditemukan');

        $kalenderPdf = $this->get('/academic/rep-kalender?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $kalenderPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $kalenderPdf->headers->get('content-type'));

        // 5. GET /academic/rep-kapasitaskelas returns 200 (8 headers, neutral header, counts)
        $this->get('/academic/rep-kapasitaskelas?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'unit_key' => 'study_program:'.$program->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN KAPASITAS KELAS')
            ->assertSeeInOrder(['No', 'Tahun Kurikulum', 'Kode Matakuliah', 'Nama Matakuliah', 'Kelas', 'Ruang', 'Daya Tampung', 'Jumlah Peserta'])
            ->assertSee('SYN901')
            ->assertSee('Synthetic Data Modeling')
            ->assertSee('SYN-R101 - Synthetic Room 101');

        // 6. GET /academic/rep-monitoringkelas returns 200 (9 headers including Pengajar & Jadwal)
        $this->get('/academic/rep-monitoringkelas?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'unit_key' => 'study_program:'.$program->getKey(),
            'curriculum_year' => '2026',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN MONITORING KELAS')
            ->assertSeeInOrder(['No', 'Tahun Kurikulum', 'Kode Matakuliah', 'Nama Matakuliah', 'Kelas', 'Pengajar', 'Jadwal', 'Daya Tampung', 'Jumlah Peserta'])
            ->assertSee('SYN901')
            ->assertSee('Senin, 08:00 s.d 10:30 @ Synthetic Room 101');

        // 7. GET /academic/rep-daftarpeg returns 200 (9 headers + includes non-lecturer synthetic staff)
        $this->get('/academic/rep-daftarpeg?'.http_build_query([
            'homebase_unit_key' => app(\App\Services\Academic\AcademicReportService::class)->resolveDefaultUnitKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN DAFTAR PEGAWAI')
            ->assertSeeInOrder(['NO.', 'NIP', 'NIDN', 'NAMA', 'HOME BASE', 'TEMPAT LAHIR', 'TGL LAHIR', 'TELEPON', 'EMAIL'])
            ->assertSee('199901012029011001')
            ->assertSee('Synthetic Staff Operator')
            ->assertSee('03 Maret 1990')
            ->assertSee('synthetic.staff@campus.test');

        // 8. GET /academic/rep-jadwalmingguanprodi returns 200 (11 headers, chronological weekday order, dynamic today footer, PDF)
        $expectedTodayLabel = app(\App\Services\Academic\AcademicReportService::class)
            ->formatIndonesianLongDatePadded(\Illuminate\Support\Carbon::now('Asia/Jakarta'));

        $this->get('/academic/rep-jadwalmingguanprodi?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'study_program_id' => $program->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('LAPORAN JADWAL MINGGUAN PRODI PERIODE')
            ->assertSeeInOrder(['No', 'Hari', 'Nama MK', 'Nama Kelas', 'Kurikulum', 'SKS MK', 'SEM MK', 'Jam Mulai', 'Jam Akhir', 'Nama Ruangan', 'Dosen'])
            ->assertSeeInOrder(['Senin', 'SYN901 - Synthetic Data Modeling', 'Rabu', 'SYN902 - Synthetic Software Architecture'])
            ->assertSee('08:00')
            ->assertSee('10:30')
            ->assertSee('Synthetic Room 101')
            ->assertSee($expectedTodayLabel);

        $weeklySchedulePdf = $this->get('/academic/rep-jadwalmingguanprodi?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'study_program_id' => $program->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $weeklySchedulePdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $weeklySchedulePdf->headers->get('content-type'));

        // 9. Confirm Portal > Kegiatan > Kalender Akademik (ms-kalender) remains untouched & reachable
        $this->get('/academic/activities/ms-kalender')
            ->assertOk()
            ->assertSee('Kalender Akademik');
    }

    public function test_laporan_administrasi_items_11_to_14_sidebar_order_filter_pages_reports_and_rollups(): void
    {
        // Strictly synthetic test data (zero real student names, feedback, or PII)
        $reportPeriod = AcademicPeriod::query()->create([
            'code' => '20301',
            'name' => '2030 Ganjil Sintetik',
            'academic_year' => '2030/2031',
            'semester_type' => 1,
            'is_active' => false,
        ]);

        $emptyServicePeriod = AcademicPeriod::query()->create([
            'code' => '20302',
            'name' => '2030 Genap Tanpa Layanan Sintetik',
            'academic_year' => '2030/2031',
            'semester_type' => 2,
            'is_active' => false,
            'service_questionnaire_id' => null,
        ]);

        $faculty = \App\Models\Reference\Faculty::query()->create([
            'code' => 'SYN-FK14',
            'name' => 'Synthetic Faculty Fourteen',
            'is_active' => true,
        ]);

        $programA = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => 'SYN-P14A',
            'name' => 'Synthetic Informatics Alpha',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $programB = StudyProgram::query()->withoutUnitScope()->create([
            'faculty_id' => $faculty->getKey(),
            'code' => 'SYN-P14B',
            'name' => 'Synthetic Nursing Beta',
            'degree_level' => 'S1',
            'is_active' => true,
        ]);

        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();
        $learningSystem = RefLearningSystem::query()->first()
            ?? RefLearningSystem::query()->create(['code' => 'REG', 'name' => 'Reguler']);

        $yudisiumPeriod = YudisiumPeriod::query()->create([
            'code' => 'SYN-YUD-20301',
            'name' => 'Yudisium Sintetik 20301',
            'ref_academic_period_id' => $reportPeriod->getKey(),
            'registration_start_date' => '2030-10-01',
            'registration_end_date' => '2030-11-05',
            'yudisium_date' => '2030-11-10',
            'is_active' => true,
        ]);

        // Program A: 2 new students (1 L, 1 P), 1 graduated (P), 2 current AKM (1 L, 1 P), full biodata on 1 student
        $studentSpecs = [
            [
                'program' => $programA,
                'nim' => '2030140001',
                'name' => 'Synthetic Student One',
                'gender' => 'L',
                'entry_period_id' => $reportPeriod->getKey(),
                'is_grad' => false,
                'address' => 'Synthetic Street 10',
                'campus_email' => 'syn.one@campus.test',
                'phone' => '08110000001',
                'nik' => '3201010101010001',
                'is_biodata_valid' => true,
            ],
            [
                'program' => $programA,
                'nim' => '2030140002',
                'name' => 'Synthetic Student Two',
                'gender' => 'P',
                'entry_period_id' => $reportPeriod->getKey(),
                'is_grad' => true,
                'address' => 'Synthetic Street 20',
                'campus_email' => '',
                'phone' => '',
                'nik' => '3201010101010002',
                'is_biodata_valid' => false,
            ],
            // Program B: 1 new student (1 L), 0 graduated, 1 current AKM (1 L), partial biodata
            [
                'program' => $programB,
                'nim' => '2030140003',
                'name' => 'Synthetic Student Three',
                'gender' => 'L',
                'entry_period_id' => $reportPeriod->getKey(),
                'is_grad' => false,
                'address' => '',
                'campus_email' => 'syn.three@campus.test',
                'phone' => '08110000003',
                'nik' => '',
                'is_biodata_valid' => true,
            ],
        ];

        $createdStudents = [];
        foreach ($studentSpecs as $idx => $spec) {
            $u = User::factory()->create([
                'name' => $spec['name'],
                'username' => $spec['nim'],
                'email' => "synthetic.adm14.{$idx}@campus.test",
                'locale' => 'id',
                'is_active' => true,
            ]);

            $stu = Student::query()->withoutUnitScope()->create([
                'user_id' => $u->getKey(),
                'study_program_id' => $spec['program']->getKey(),
                'curriculum_id' => $curriculum->getKey(),
                'entry_period_id' => $spec['entry_period_id'],
                'advisor_lecturer_id' => $this->advisor->getKey(),
                'academic_advisor_id' => $this->advisor->getKey(),
                'lecture_system_id' => $learningSystem->getKey(),
                'nim' => $spec['nim'],
                'full_name' => $spec['name'],
                'gender' => $spec['gender'],
                'cohort_year' => 2030,
                'address' => $spec['address'],
                'campus_email' => $spec['campus_email'],
                'personal_email' => null,
                'email' => $spec['campus_email'] !== '' ? $spec['campus_email'] : null,
                'phone' => $spec['phone'],
                'nik' => $spec['nik'],
                'is_biodata_valid' => $spec['is_biodata_valid'],
                'status' => 'active',
                'status_code' => 'A',
            ]);

            StudentSemesterStatus::query()->create([
                'student_id' => $stu->getKey(),
                'ref_academic_period_id' => $reportPeriod->getKey(),
                'advisor_employee_id' => $this->advisor->getKey(),
                'semester_number' => 1,
                'status' => StudentSemesterStatus::STATUS_ACTIVE,
                'status_code' => 'A',
                'krs_status' => StudentSemesterStatus::KRS_APPROVED,
                'semester_credits' => 18,
                'max_credit_limit' => 24,
                'total_credits' => 18,
                'passed_credits' => 18,
                'ips' => 3.50,
                'ipk' => 3.50,
            ]);

            if ($spec['is_grad']) {
                YudisiumApplication::query()->create([
                    'student_id' => $stu->getKey(),
                    'yudisium_period_id' => $yudisiumPeriod->getKey(),
                    'verification_status' => YudisiumApplication::STATUS_APPROVED,
                    'is_participant' => true,
                ]);
            }

            $createdStudents[] = $stu;
        }

        // Synthetic EDOM questions (1 scale + 1 open) & answers for rep-rekapangketperpertanyaan
        $s1UniLevel = RefUniversityEducationLevel::query()->where('degree_code', 'S1')->first()
            ?? RefUniversityEducationLevel::query()->create([
                'degree_code' => 'S1',
                'degree_name' => 'Strata 1',
            ]);

        $scaleQuestion = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $reportPeriod->getKey(),
            'education_level_id' => $s1UniLevel->getKey(),
            'question_type' => QuestionnaireQuestion::TYPE_SCALE,
            'is_essay' => false,
            'sort_order' => 1,
            'question_text' => 'Synthetic scale item one',
            'is_active' => true,
        ]);

        $openQuestion = QuestionnaireQuestion::query()->create([
            'ref_academic_period_id' => $reportPeriod->getKey(),
            'education_level_id' => $s1UniLevel->getKey(),
            'question_type' => QuestionnaireQuestion::TYPE_OPEN,
            'is_essay' => true,
            'sort_order' => 2,
            'question_text' => 'Synthetic open item one',
            'is_active' => true,
        ]);

        $synLecturer = Employee::query()->withoutUnitScope()->create([
            'homebase_type' => Employee::HOMEBASE_TYPE_STUDY_PROGRAM,
            'homebase_id' => $programA->getKey(),
            'homebase_program_id' => $programA->getKey(),
            'nip' => '198801012030011001',
            'nidn' => '0430018801',
            'full_name' => 'Synthetic Lecturer Fourteen',
            'gender' => Employee::GENDER_MALE,
            'is_active' => true,
        ]);

        $synCourse = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $programA->getKey(),
            'curriculum_year' => '2026',
            'code' => 'SYN1401',
            'name' => 'Synthetic Evaluation Course',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'credits' => 3.00,
            'is_active' => true,
        ]);

        $synClass = LectureClass::query()->withoutUnitScope()->create([
            'ref_academic_period_id' => $reportPeriod->getKey(),
            'study_program_id' => $programA->getKey(),
            'curriculum_year' => '2026',
            'course_id' => $synCourse->getKey(),
            'name' => 'A14',
            'lecture_system_id' => $learningSystem->getKey(),
            'capacity' => 40,
            'enrolled_count' => 2,
            'meeting_count' => 16,
        ]);

        LectureClassLecturer::query()->create([
            'lecture_class_id' => $synClass->getKey(),
            'employee_id' => $synLecturer->getKey(),
            'sort_order' => 1,
        ]);

        $enroll1 = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $synClass->getKey(),
            'student_id' => $createdStudents[0]->getKey(),
            'student_nim' => $createdStudents[0]->nim,
            'student_name' => $createdStudents[0]->full_name,
            'study_program_id' => $programA->getKey(),
            'entry_year' => '2030',
        ]);

        $enroll2 = LectureClassEnrollment::query()->create([
            'lecture_class_id' => $synClass->getKey(),
            'student_id' => $createdStudents[1]->getKey(),
            'student_nim' => $createdStudents[1]->nim,
            'student_name' => $createdStudents[1]->full_name,
            'study_program_id' => $programA->getKey(),
            'entry_year' => '2030',
        ]);

        // Two scale answers (score 5 and score 1) + two identical synthetic open answers
        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $synClass->getKey(),
            'employee_id' => $synLecturer->getKey(),
            'lecture_class_enrollment_id' => $enroll1->getKey(),
            'questionnaire_question_id' => $scaleQuestion->getKey(),
            'score' => 5,
        ]);
        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $synClass->getKey(),
            'employee_id' => $synLecturer->getKey(),
            'lecture_class_enrollment_id' => $enroll2->getKey(),
            'questionnaire_question_id' => $scaleQuestion->getKey(),
            'score' => 1,
        ]);
        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $synClass->getKey(),
            'employee_id' => $synLecturer->getKey(),
            'lecture_class_enrollment_id' => $enroll1->getKey(),
            'questionnaire_question_id' => $openQuestion->getKey(),
            'answer_text' => 'Synthetic dummy feedback alpha',
        ]);
        LectureClassQuestionnaireAnswer::query()->create([
            'lecture_class_id' => $synClass->getKey(),
            'employee_id' => $synLecturer->getKey(),
            'lecture_class_enrollment_id' => $enroll2->getKey(),
            'questionnaire_question_id' => $openQuestion->getKey(),
            'answer_text' => 'Synthetic dummy feedback alpha',
        ]);

        // Synthetic Service Questionnaire attached to $reportPeriod (while $emptyServicePeriod remains unpopulated)
        $svcCategory = ServiceQuestionnaireCategory::query()->firstOrCreate(['name' => 'Synthetic Service Category']);
        $svcAnswerType = ServiceQuestionnaireAnswerType::query()->firstOrCreate(['name' => 'Synthetic Service Scale']);
        ServiceQuestionnaireAnswerOption::query()->updateOrCreate(
            ['answer_type_id' => $svcAnswerType->getKey(), 'sort_order' => 1],
            ['label' => 'Kurang', 'score' => 1],
        );
        ServiceQuestionnaireAnswerOption::query()->updateOrCreate(
            ['answer_type_id' => $svcAnswerType->getKey(), 'sort_order' => 2],
            ['label' => 'Baik', 'score' => 4],
        );
        $svcQuestionnaire = ServiceQuestionnaire::query()->create([
            'name' => 'Synthetic Campus Service Survey',
            'answer_type_id' => $svcAnswerType->getKey(),
        ]);
        ServiceQuestionnaireQuestion::query()->create([
            'questionnaire_id' => $svcQuestionnaire->getKey(),
            'category_id' => $svcCategory->getKey(),
            'sort_order' => 1,
            'question_text' => 'Synthetic service scale question one',
            'question_type' => ServiceQuestionnaireQuestion::TYPE_CHOICE,
        ]);
        ServiceQuestionnaireQuestion::query()->create([
            'questionnaire_id' => $svcQuestionnaire->getKey(),
            'category_id' => $svcCategory->getKey(),
            'sort_order' => 2,
            'question_text' => 'Synthetic service essay question one',
            'question_type' => ServiceQuestionnaireQuestion::TYPE_ESSAY,
        ]);
        $reportPeriod->update(['service_questionnaire_id' => $svcQuestionnaire->getKey()]);

        // 1. Sidebar ordering on GET /academic under Laporan > Administrasi includes items 1..14 in exact order
        $this->get('/academic')
            ->assertOk()
            ->assertSeeInOrder([
                'Rekap Kuesioner',
                'Rekap KRS',
                'Status Semester Mahasiswa',
                'Jumlah Mahasiswa Per Status',
                'Status Mahasiswa',
                'Kalender Akademik',
                'Kapasitas Kelas',
                'Monitoring Kelas',
                'Daftar Pegawai',
                'Jadwal Mingguan Prodi',
                'Rekap Mahasiswa',
                'Rekap Kuesioner Per Pertanyaan',
                'Rekap Biodata Mahasiswa',
                'Rekap Kuesioner Layanan',
            ]);

        // 2. All 3 new filter pages + upgraded Rekap Mahasiswa return 200 and dispatch open-report-tab
        $this->get('/academic/repp-rekapmhsprodi')
            ->assertOk()
            ->assertSee('Rekap Mahasiswa')
            ->assertSee('Tampilkan')
            ->assertSee('Lihat di Tab Baru');

        Livewire::test(StudentProgramRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-rekapangketperpertanyaan')
            ->assertOk()
            ->assertSee('Rekap Kuesioner Per Pertanyaan')
            ->assertSee('Unit (Homebase Dosen)')
            ->assertSee('Jenjang Pendidikan Kuesioner')
            ->assertSee('Periode Akademik');

        Livewire::test(QuestionnairePerQuestionReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-rekapbiodata')
            ->assertOk()
            ->assertSee('Rekap Biodata Mahasiswa')
            ->assertSee('Unit Kerja')
            ->assertSee('Periode Masuk')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Status Mahasiswa')
            ->assertSee('Status Semester');

        Livewire::test(StudentBiodataRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        $this->get('/academic/repp-kuesionerlayanan')
            ->assertOk()
            ->assertSee('Rekap Kuesioner Layanan')
            ->assertSee('Unit Kerja')
            ->assertSee('Periode Akademik')
            ->assertSee('Jenis Jawaban')
            ->assertSee('Skala')
            ->assertSee('Uraian/Essay');

        Livewire::test(ServiceQuestionnaireRecapReportPage::class)
            ->call('openInNewTab')
            ->assertHasNoFormErrors()
            ->assertDispatched('open-report-tab');

        // 3. rep-rekapmhsprodi returns 200 and rolls up synthetic male/female counts accurately
        $reportService = app(\App\Services\Academic\AcademicReportService::class);
        $recapData = $reportService->buildStudentRecapByProgramData([
            'academic_period_id' => $reportPeriod->getKey(),
            'unit_key' => 'faculty:'.$faculty->getKey(),
        ]);

        $this->assertSame(2, $recapData['totals']['new_l']);
        $this->assertSame(1, $recapData['totals']['new_p']);
        $this->assertSame(3, $recapData['totals']['new_total']);
        $this->assertSame(0, $recapData['totals']['grad_l']);
        $this->assertSame(1, $recapData['totals']['grad_p']);
        $this->assertSame(1, $recapData['totals']['grad_total']);
        $this->assertSame(2, $recapData['totals']['cur_l']);
        $this->assertSame(1, $recapData['totals']['cur_p']);
        $this->assertSame(3, $recapData['totals']['cur_total']);

        $this->get('/academic/rep-rekapmhsprodi?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'unit_key' => 'faculty:'.$faculty->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP MAHASISWA PERIODE')
            ->assertSee('Mahasiswa Baru')
            ->assertSee('Lulusan')
            ->assertSee('Jumlah Mahasiswa')
            ->assertSeeInOrder(['L', 'P', 'Total'])
            ->assertSee('Synthetic Informatics Alpha')
            ->assertSee('Synthetic Nursing Beta');

        $rekapMhsPdf = $this->get('/academic/rep-rekapmhsprodi?'.http_build_query([
            'academic_period_id' => $reportPeriod->getKey(),
            'unit_key' => 'faculty:'.$faculty->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $rekapMhsPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $rekapMhsPdf->headers->get('content-type'));

        // 4. GET /academic/rep-rekapangketperpertanyaan returns 200 (default 5 scale headers, TOTAL, Open Question, PDF)
        $this->get('/academic/rep-rekapangketperpertanyaan?'.http_build_query([
            'homebase_unit_key' => 'study_program:'.$programA->getKey(),
            'education_level_id' => $s1UniLevel->getKey(),
            'academic_period_id' => $reportPeriod->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP KUESIONER PERIODE')
            ->assertSee('Sangat Tidak Setuju')
            ->assertSee('Sangat Setuju')
            ->assertSee('TOTAL')
            ->assertSee('Open Question')
            ->assertSee('Synthetic scale item one')
            ->assertSee('(2) Synthetic dummy feedback alpha');

        $perQuestionPdf = $this->get('/academic/rep-rekapangketperpertanyaan?'.http_build_query([
            'homebase_unit_key' => 'study_program:'.$programA->getKey(),
            'education_level_id' => $s1UniLevel->getKey(),
            'academic_period_id' => $reportPeriod->getKey(),
            'format' => 'pdf',
            'use_kop' => '1',
        ]));
        $perQuestionPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $perQuestionPdf->headers->get('content-type'));

        // 5. GET /academic/rep-rekapbiodata returns 200 and rolls up bottom-up to Faculty & University rows
        $biodataData = $reportService->buildStudentBiodataRecapData([
            'unit_key' => $reportService->resolveDefaultUnitKey(),
            'entry_period_id' => $reportPeriod->getKey(),
        ]);

        $universityRow = collect($biodataData['rows'])->firstWhere('level', 0);
        $facultyRow = collect($biodataData['rows'])->firstWhere('name', 'Synthetic Faculty Fourteen');
        $prodiARow = collect($biodataData['rows'])->firstWhere('name', 'S1 Synthetic Informatics Alpha');

        $this->assertNotNull($universityRow);
        $this->assertNotNull($facultyRow);
        $this->assertNotNull($prodiARow);
        $this->assertSame(3, $universityRow['total_students']);
        $this->assertSame(3, $facultyRow['total_students']);
        $this->assertSame(2, $facultyRow['address_count']);
        $this->assertSame(2, $facultyRow['email_count']);
        $this->assertSame(2, $facultyRow['phone_count']);
        $this->assertSame(2, $facultyRow['nik_count']);
        $this->assertSame(2, $facultyRow['biodata_update_count']);
        $this->assertSame(2, $prodiARow['total_students']);
        $this->assertSame('100%', $prodiARow['address_pct_label']);
        $this->assertSame('50%', $prodiARow['biodata_update_pct_label']);

        $this->get('/academic/rep-rekapbiodata?'.http_build_query([
            'unit_key' => $reportService->resolveDefaultUnitKey(),
            'entry_period_id' => $reportPeriod->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP BIODATA MAHASISWA')
            ->assertSee('Alamat')
            ->assertSee('Email')
            ->assertSee('No. HP')
            ->assertSee('NIK')
            ->assertSee('Proses Pemutakhiran Data')
            ->assertSeeInOrder(['Jumlah', 'Persen'])
            ->assertSee('Synthetic Faculty Fourteen')
            ->assertSee('S1 Synthetic Informatics Alpha');

        // 6. GET /academic/rep-kuesionerlayanan returns 200 (populated scale, essay, and unpopulated empty banner)
        $this->get('/academic/rep-kuesionerlayanan?'.http_build_query([
            'unit_key' => 'faculty:'.$faculty->getKey(),
            'academic_period_id' => $emptyServicePeriod->getKey(),
            'answer_type' => 'scale',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP KUESIONER LAYANAN')
            ->assertSee('Tidak ada data yang ditemukan')
            ->assertSee('Data tidak ditemukan')
            ->assertSee('Jumlah Responden')
            ->assertSee('Prosentase Pengisian')
            ->assertSee('Skala Nilai (Responden)')
            ->assertSee('Keterangan')
            ->assertSee('Prosentase Pengisian = (Jumlah Responden / Jumlah Mahasiswa Aktif) x 100%')
            ->assertSee('Nilai Per Pertanyaan = Jumlah (Skor Jawaban x Jumlah Responden) / Jumlah Responden')
            ->assertSee('Rata-rata Nilai = Jumlah Nilai Per Pertanyaan / Jumlah Pertanyaan');

        $this->get('/academic/rep-kuesionerlayanan?'.http_build_query([
            'unit_key' => 'faculty:'.$faculty->getKey(),
            'academic_period_id' => $reportPeriod->getKey(),
            'answer_type' => 'scale',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP KUESIONER LAYANAN')
            ->assertSee('Synthetic Campus Service Survey')
            ->assertSee('Synthetic service scale question one')
            ->assertSee('0 dari 3 Responden')
            ->assertSee('0,00%')
            ->assertDontSee('Tidak ada data yang ditemukan');

        $this->get('/academic/rep-kuesionerlayanan?'.http_build_query([
            'unit_key' => 'faculty:'.$faculty->getKey(),
            'academic_period_id' => $reportPeriod->getKey(),
            'answer_type' => 'essay',
            'format' => 'html',
            'use_kop' => '1',
        ]))
            ->assertOk()
            ->assertSee('REKAP KUESIONER LAYANAN')
            ->assertSee('Uraian/Essay')
            ->assertSee('Synthetic service essay question one')
            ->assertDontSee('Tidak ada data yang ditemukan');
    }
}
