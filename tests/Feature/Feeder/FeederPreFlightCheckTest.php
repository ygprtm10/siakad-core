<?php

namespace Tests\Feature\Feeder;

use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\StudentActivityStatus;
use App\Enums\StudentStatus;
use App\Enums\StudyPlanStatus;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Finance\Scholarship;
use App\Models\Finance\StudentScholarship;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\FeederPushService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeederPreFlightCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_preflight_blocks_malformed_nik_missing_region_and_prevents_queueing(): void
    {
        Bus::fake();

        $studyProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $studyProgram->update(['feeder_id' => '11111111-1111-1111-1111-111111111111']);
        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $religion = Religion::query()->firstOrFail();
        $registrationType = RegistrationType::query()->firstOrFail();
        $district = Region::query()->where('level', RegionLevel::District->value)->firstOrFail();

        $invalidUser = User::query()->create([
            'name' => 'Invalid Student',
            'username' => '2026990001',
            'email' => 'invalid.student@test.local',
            'password' => Hash::make('password'),
            'locale' => 'id',
            'is_active' => true,
        ]);

        $invalidStudent = Student::query()->withoutUnitScope()->create([
            'user_id' => $invalidUser->id,
            'study_program_id' => $studyProgram->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => '2026990001',
            'full_name' => 'Invalid Student',
            'national_id_number' => '12345', // Malformed NIK (not 16 digits)
            'gender' => Gender::Male,
            'birth_place' => 'Jakarta',
            'birth_date' => '2006-01-10',
            'religion_id' => $religion->id,
            'mother_name' => '', // Missing mother name
            'feeder_region_id' => null, // Missing id_wilayah
            'registration_type_id' => $registrationType->id,
            'feeder_financing_code' => '1',
            'status' => StudentStatus::Active,
        ]);

        $validUser = User::query()->create([
            'name' => 'Valid Student',
            'username' => '2026990002',
            'email' => 'valid.student@test.local',
            'password' => Hash::make('password'),
            'locale' => 'id',
            'is_active' => true,
        ]);

        $validStudent = Student::query()->withoutUnitScope()->create([
            'user_id' => $validUser->id,
            'study_program_id' => $studyProgram->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => '2026990002',
            'full_name' => 'Valid Student',
            'national_id_number' => '3201010101010099',
            'gender' => Gender::Female,
            'birth_place' => 'Bandung',
            'birth_date' => '2006-05-12',
            'religion_id' => $religion->id,
            'mother_name' => 'Dewi Sartika',
            'district_region_id' => $district->id,
            'feeder_region_id' => $district->feeder_region_id,
            'registration_type_id' => $registrationType->id,
            'feeder_financing_code' => '1',
            'status' => StudentStatus::Active,
        ]);

        $service = app(FeederPreFlightService::class);
        $report = $service->checkEntity(
            FeederEntityType::StudentBiodata,
            $period,
            [$invalidStudent->id, $validStudent->id],
        );

        $this->assertSame(1, $report['ready_count']);
        $this->assertSame(1, $report['blocked_count']);
        $this->assertSame([$validStudent->id], $report['ready_ids']);
        $this->assertSame([$invalidStudent->id], $report['blocked_ids']);

        $blockerCodes = collect($report['blockers'])->pluck('code')->all();
        $this->assertContains('invalid_nik', $blockerCodes);
        $this->assertContains('invalid_region', $blockerCodes);
        $this->assertContains('missing_mother_name', $blockerCodes);
        $this->assertNotEmpty($report['blockers'][0]['edit_url']);
        $this->assertStringContainsString('/academic/', (string) $report['blockers'][0]['edit_url']);

        // Attempting to push ONLY the invalid student must fail pre-flight without queueing a Bus::batch.
        $pushBatch = app(FeederPushService::class)->dispatchEntityPush(
            FeederEntityType::StudentBiodata,
            $period,
            null,
            [$invalidStudent->id],
        );

        $this->assertSame(FeederBatchStatus::PreFlightFailed, $pushBatch->status);
        $this->assertSame(0, $pushBatch->total_records);
        $this->assertSame(1, $pushBatch->skipped_count);
        Bus::assertNothingBatched();
    }

    public function test_preflight_blocks_missing_lecturer_assignment_duplicate_nim_invalid_financing_and_akm_inconsistency(): void
    {
        $studyProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $studyProgram->update(['feeder_id' => '11111111-1111-1111-1111-111111111111']);
        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $religion = Religion::query()->firstOrFail();
        $registrationType = RegistrationType::query()->firstOrFail();
        $district = Region::query()->where('level', RegionLevel::District->value)->firstOrFail();

        // 1. Lecturer missing feeder_assignment_id (penugasan dosen)
        $lecturer = Lecturer::query()->withoutUnitScope()->create([
            'homebase_program_id' => $studyProgram->id,
            'nidn' => '0499887766',
            'full_name' => 'Dr. Unassigned Lecturer',
            'is_active' => true,
            'feeder_id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'feeder_assignment_id' => null,
        ]);

        $course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $studyProgram->id,
            'code' => 'IF505',
            'name' => 'Distributed Systems',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'course_type' => CourseType::Mandatory,
            'is_active' => true,
            'feeder_id' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb',
        ]);

        $courseClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $studyProgram->id,
            'course_id' => $course->id,
            'name' => 'Z',
            'capacity' => 35,
            'day_of_week' => DayOfWeek::Tuesday,
            'start_time' => '09:00:00',
            'end_time' => '11:30:00',
            'is_active' => true,
            'feeder_id' => 'cccccccc-cccc-cccc-cccc-cccccccccccc',
        ]);

        $assignment = ClassLecturer::query()->create([
            'course_class_id' => $courseClass->id,
            'lecturer_id' => $lecturer->id,
            'is_primary' => true,
            'credit_allocation' => 3.00,
            'planned_meetings' => 16,
            'actual_meetings' => 0,
        ]);

        $service = app(FeederPreFlightService::class);
        $lecturerReport = $service->checkEntity(FeederEntityType::ClassLecturer, $period, [$assignment->id]);

        $this->assertSame(0, $lecturerReport['ready_count']);
        $this->assertSame(1, $lecturerReport['blocked_count']);
        $this->assertContains('missing_lecturer_assignment', collect($lecturerReport['blockers'])->pluck('code')->all());

        // 2. Duplicate normalized NIM + invalid id_pembiayaan + scholarship financing resolution
        $userA = User::query()->create([
            'name' => 'Student A',
            'username' => 'TI20260001',
            'email' => 'student.a@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userB = User::query()->create([
            'name' => 'Student B',
            'username' => 'ti20260001',
            'email' => 'student.b@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $studentA = Student::query()->withoutUnitScope()->create([
            'user_id' => $userA->id,
            'study_program_id' => $studyProgram->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => 'TI20260001',
            'full_name' => 'Student A',
            'national_id_number' => '3201010101010101',
            'gender' => Gender::Male,
            'birth_date' => '2006-02-02',
            'religion_id' => $religion->id,
            'mother_name' => 'Mother A',
            'feeder_region_id' => $district->feeder_region_id,
            'registration_type_id' => $registrationType->id,
            'feeder_financing_code' => '99', // Invalid financing code
            'feeder_id' => 'dddddddd-dddd-dddd-dddd-dddddddddddd',
            'status' => StudentStatus::Active,
        ]);

        $studentB = Student::query()->withoutUnitScope()->create([
            'user_id' => $userB->id,
            'study_program_id' => $studyProgram->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => 'ti20260001', // Case-insensitive duplicate NIM
            'full_name' => 'Student B',
            'national_id_number' => '3201010101010102',
            'gender' => Gender::Female,
            'birth_date' => '2006-03-03',
            'religion_id' => $religion->id,
            'mother_name' => 'Mother B',
            'feeder_region_id' => $district->feeder_region_id,
            'registration_type_id' => $registrationType->id,
            'feeder_financing_code' => '1',
            'feeder_id' => 'eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee',
            'feeder_registration_id' => 'ffffffff-ffff-ffff-ffff-ffffffffffff',
            'status' => StudentStatus::Active,
        ]);

        $registrationReport = $service->checkEntity(FeederEntityType::StudentRegistration, $period, [$studentA->id]);
        $regBlockerCodes = collect($registrationReport['blockers'])->pluck('code')->all();
        $this->assertContains('duplicate_nim', $regBlockerCodes);
        $this->assertContains('invalid_financing_code', $regBlockerCodes);

        // Verify finance_student_scholarships overrides student's effective financing code cleanly.
        $kipScholarship = Scholarship::query()->where('feeder_financing_code', '3')->firstOrFail();
        StudentScholarship::query()->create([
            'scholarship_id' => $kipScholarship->id,
            'student_id' => $studentB->id,
            'start_period_id' => $period->id,
            'is_active' => true,
        ]);
        $this->assertSame('3', $service->resolveEffectiveFinancingCode($studentB->refresh(), $period));

        // 3. Unapproved KRS & AKM SKS/GPA inconsistency
        $draftStudyPlan = StudyPlan::query()->create([
            'student_id' => $studentB->id,
            'academic_period_id' => $period->id,
            'max_credits_allowed' => 24,
            'total_credits' => 3,
            'status' => StudyPlanStatus::Draft,
        ]);
        $krsItem = StudyPlanItem::query()->create([
            'study_plan_id' => $draftStudyPlan->id,
            'course_class_id' => $courseClass->id,
            'course_id' => $course->id,
            'credits' => 3,
        ]);

        $krsReport = $service->checkEntity(FeederEntityType::StudyPlanItem, $period, [$krsItem->id]);
        $this->assertContains('study_plan_not_approved', collect($krsReport['blockers'])->pluck('code')->all());

        $badAkm = StudentActivity::query()->create([
            'student_id' => $studentB->id,
            'academic_period_id' => $period->id,
            'status' => StudentActivityStatus::Active,
            'semester_credits' => 0,
            'total_credits' => 0,
            'semester_gpa' => 3.50, // Inconsistent: GPA > 0 with 0 SKS
            'cumulative_gpa' => 3.50,
            'tuition_fee' => 2500000.00,
            'feeder_financing_code' => '3',
        ]);

        $akmReport = $service->checkEntity(FeederEntityType::StudentActivity, $period, [$badAkm->id]);
        $this->assertContains('inconsistent_akm_credits_gpa', collect($akmReport['blockers'])->pluck('code')->all());
    }
}
