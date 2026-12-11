<?php

namespace Tests\Feature\Academic;

use App\Enums\AttendanceStatus;
use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Gate\UserUnitScope;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\CourseEvaluationGateService;
use App\Services\Documents\AcademicDocumentService;
use App\Settings\AcademicSettings;
use App\Settings\CampusSettings;
use App\Settings\FinanceSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PdfDocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $campus = app(CampusSettings::class);
        $campus->institution_name = 'Universitas Nusantara Digital';
        $campus->letterhead_title = 'UNIVERSITAS NUSANTARA DIGITAL';
        $campus->signatory_name = 'Prof. Dr. Budi Santoso, M.T.';
        $campus->signatory_title = 'Rector';
        $campus->signatory_id_number = '0401017501';
        $campus->save();
    }

    public function test_all_four_pdf_endpoints_enforce_authorization_and_gating_rules_and_return_pdf(): void
    {
        $academicSettings = app(AcademicSettings::class);
        $academicSettings->require_evaluation_for_grade_report = true;
        $academicSettings->min_attendance_percentage = 75.00;
        $academicSettings->save();

        $financeSettings = app(FinanceSettings::class);
        $financeSettings->block_exam_on_unpaid_invoice = true;
        $financeSettings->save();

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $lecturer = Lecturer::query()->withoutUnitScope()->firstOrFail();

        $student = $this->createStudent($ifProgram, $period, '2026PDF001', 'PDF Test Student', $lecturer->id);
        $otherStudent = $this->createStudent($ifProgram, $period, '2026PDF002', 'Other Student');

        $siScopedAdmin = User::factory()->create(['username' => 'admin_si_pdf']);
        $siScopedAdmin->assignRole(UserRole::AcademicAdmin->value);
        UserUnitScope::query()->create([
            'user_id' => $siScopedAdmin->id,
            'study_program_id' => $siProgram->id,
        ]);

        $course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $ifProgram->id,
            'code' => 'IF901',
            'name' => 'Software Architecture',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'course_type' => CourseType::Mandatory,
            'is_active' => true,
        ]);

        $courseClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $ifProgram->id,
            'course_id' => $course->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Tuesday,
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'is_active' => true,
        ]);

        $studyPlan = StudyPlan::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'max_credits_allowed' => 24,
            'total_credits' => 3,
            'status' => StudyPlanStatus::Submitted,
        ]);

        StudyPlanItem::query()->create([
            'study_plan_id' => $studyPlan->id,
            'course_class_id' => $courseClass->id,
            'course_id' => $course->id,
            'credits' => 3,
            'numeric_score' => 87.00,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passing' => true,
            'is_grade_locked' => true,
        ]);

        // ---------------------------------------------------------------------
        // 1. KRS PDF: rejected if not approved, unauthorized for other student/scoped admin, 200 PDF when approved.
        // ---------------------------------------------------------------------
        $this->actingAs($student->user)
            ->get(route('documents.krs.pdf', ['studyPlan' => $studyPlan->id]))
            ->assertForbidden();

        $studyPlan->forceFill([
            'status' => StudyPlanStatus::Approved,
            'approved_at' => now(),
        ])->save();

        // Another student is denied.
        $this->actingAs($otherStudent->user)
            ->get(route('documents.krs.pdf', ['studyPlan' => $studyPlan->id]))
            ->assertForbidden();

        // Scoped admin from SI cannot access IF student's KRS PDF.
        $this->actingAs($siScopedAdmin)
            ->get(route('documents.krs.pdf', ['studyPlan' => $studyPlan->id]))
            ->assertForbidden();

        // Owning student receives 200 OK with application/pdf.
        $krsResponse = $this->actingAs($student->user)
            ->get(route('documents.krs.pdf', ['studyPlan' => $studyPlan->id]));

        $krsResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $krsResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $krsResponse->getContent());

        // ---------------------------------------------------------------------
        // 2. KHS PDF: blocked for student before EDOM completion, 200 PDF after EDOM submission.
        // ---------------------------------------------------------------------
        $this->actingAs($student->user)
            ->get(route('documents.khs.pdf', ['student' => $student->id, 'period' => $period->id]))
            ->assertForbidden();

        // Submit all active EDOM questions for the enrolled class.
        $answers = EvaluationQuestion::query()
            ->activeOrdered()
            ->pluck('id')
            ->mapWithKeys(static fn (int $id): array => [$id => 5])
            ->all();

        app(CourseEvaluationGateService::class)->submitEvaluation($student, $courseClass, $answers, 'Great lecturer');

        $khsResponse = $this->actingAs($student->user)
            ->get(route('documents.khs.pdf', ['student' => $student->id, 'period' => $period->id]));

        $khsResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $khsResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $khsResponse->getContent());

        // ---------------------------------------------------------------------
        // 3. Academic Transcript PDF: enforces authorization and returns 200 PDF.
        // ---------------------------------------------------------------------
        $this->actingAs($otherStudent->user)
            ->get(route('documents.transcript.pdf', ['student' => $student->id]))
            ->assertForbidden();

        $transcriptResponse = $this->actingAs($student->user)
            ->get(route('documents.transcript.pdf', ['student' => $student->id]));

        $transcriptResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $transcriptResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $transcriptResponse->getContent());

        // ---------------------------------------------------------------------
        // 4. Exam Card PDF: enforces AcademicBlockingService AND minimum attendance threshold.
        // ---------------------------------------------------------------------
        $examFeeType = FeeType::query()->firstOrCreate(
            ['code' => 'UAS_FEE'],
            [
                'name' => 'Final Exam Fee',
                'blocking_stage' => FeeBlockingStage::FinalExam,
                'is_active' => true,
            ],
        );

        $examInvoice = Invoice::query()->create([
            'invoice_number' => 'INV-EXAM-2026-0001',
            'academic_period_id' => $period->id,
            'fee_type_id' => $examFeeType->id,
            'blocking_stage' => FeeBlockingStage::FinalExam,
            'student_id' => $student->id,
            'gross_amount' => 500000.00,
            'discount_amount' => 0.00,
            'net_amount' => 500000.00,
            'admin_fee' => 0.00,
            'total_payable' => 500000.00,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => InvoiceStatus::Unpaid,
        ]);

        // Blocked by unpaid final_exam invoice via AcademicBlockingService.
        $this->actingAs($student->user)
            ->get(route('documents.exam-card.pdf', ['student' => $student->id, 'period' => $period->id]))
            ->assertForbidden();

        // Settle invoice, but record attendance below 75% (1 present out of 4 = 25%).
        $examInvoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();

        $attendanceService = app(AttendanceService::class);
        $meeting1 = $attendanceService->createMeetingWithAttendances(
            $courseClass,
            $lecturer,
            ['meeting_number' => 1, 'meeting_date' => '2026-09-01', 'topic' => 'Week 1'],
            [$student->id => AttendanceStatus::Present],
        );
        $meeting2 = $attendanceService->createMeetingWithAttendances(
            $courseClass,
            $lecturer,
            ['meeting_number' => 2, 'meeting_date' => '2026-09-08', 'topic' => 'Week 2'],
            [$student->id => AttendanceStatus::Absent],
        );
        $meeting3 = $attendanceService->createMeetingWithAttendances(
            $courseClass,
            $lecturer,
            ['meeting_number' => 3, 'meeting_date' => '2026-09-15', 'topic' => 'Week 3'],
            [$student->id => AttendanceStatus::Absent],
        );
        $meeting4 = $attendanceService->createMeetingWithAttendances(
            $courseClass,
            $lecturer,
            ['meeting_number' => 4, 'meeting_date' => '2026-09-22', 'topic' => 'Week 4'],
            [$student->id => AttendanceStatus::Absent],
        );

        // Blocked by attendance below minimum threshold (25% < 75%).
        $this->actingAs($student->user)
            ->get(route('documents.exam-card.pdf', ['student' => $student->id, 'period' => $period->id]))
            ->assertForbidden();

        // Update meetings 2 and 3 to Present -> 3 / 4 = 75% >= 75% threshold -> Exam Card unlocked!
        $attendanceService->recordBulkAttendance($meeting2, [$student->id => AttendanceStatus::Present]);
        $attendanceService->recordBulkAttendance($meeting3, [$student->id => AttendanceStatus::Present]);

        $examCardResponse = $this->actingAs($student->user)
            ->get(route('documents.exam-card.pdf', ['student' => $student->id, 'period' => $period->id]));

        $examCardResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $examCardResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $examCardResponse->getContent());

        // Verify dynamic CampusSettings letterhead and signatory data render cleanly in the Blade HTML.
        $transcriptViewHtml = view('pdf.transcript', [
            'document' => app(AcademicDocumentService::class)->buildTranscriptDocument($student),
        ])->render();

        $this->assertStringContainsString('UNIVERSITAS NUSANTARA DIGITAL', $transcriptViewHtml);
        $this->assertStringContainsString('Prof. Dr. Budi Santoso, M.T.', $transcriptViewHtml);
        $this->assertStringContainsString('0401017501', $transcriptViewHtml);
    }

    public function test_zero_php_directives_exist_in_any_blade_view_including_pdf_templates(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));
        $this->assertNotEmpty($bladeFiles);

        foreach ($bladeFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = File::get($file->getPathname());
            $this->assertStringNotContainsString(
                '@php',
                $contents,
                sprintf('Forbidden @php directive found in %s', $file->getRelativePathname()),
            );
            $this->assertStringNotContainsString(
                '<?php',
                $contents,
                sprintf('Forbidden raw PHP open tag found in %s', $file->getRelativePathname()),
            );
        }
    }

    private function createStudent(
        StudyProgram $program,
        AcademicPeriod $period,
        string $nim,
        string $name,
        ?int $advisorId = null,
    ): Student {
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->id)->first()
            ?? Curriculum::query()->withoutUnitScope()->firstOrFail();

        $user = User::factory()->create(['username' => $nim, 'name' => $name]);
        $user->assignRole(UserRole::Student->value);

        return Student::query()->withoutUnitScope()->create([
            'user_id' => $user->id,
            'study_program_id' => $program->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'advisor_lecturer_id' => $advisorId,
            'nim' => $nim,
            'full_name' => $name,
            'status' => StudentStatus::Active,
        ]);
    }
}
