<?php

namespace Tests\Feature\Feeder;

use App\Enums\CourseType;
use App\Enums\DayOfWeek;
use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\StudentActivityStatus;
use App\Enums\StudentStatus;
use App\Enums\StudyPlanStatus;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\CurriculumCourse;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Feeder\FeederSyncBatch;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Feeder\FeederPushService;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FeederPushBatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Cache::flush();

        $settings = app(IntegrationSettings::class);
        $settings->feeder_sandbox_mode = true;
        $settings->feeder_base_url = 'http://feeder.test:3003/ws/sandbox2.php';
        $settings->feeder_username = 'feeder_admin';
        $settings->feeder_password = 'feeder_secret_password';
        $settings->feeder_batch_chunk_size = 50;
        $settings->save();
    }

    public function test_bus_batch_push_saves_uuids_continues_on_single_row_failure_and_supports_retry(): void
    {
        $studyProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $studyProgram->update(['feeder_id' => '11111111-1111-1111-1111-111111111111']);
        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $religion = Religion::query()->firstOrFail();
        $registrationType = RegistrationType::query()->firstOrFail();
        $district = Region::query()->where('level', RegionLevel::District->value)->firstOrFail();

        $student1 = $this->createReadyStudent($studyProgram, $curriculum, $period, $religion, $registrationType, $district, '2026100001', '3201010101010001', 'First Student');
        $student2 = $this->createReadyStudent($studyProgram, $curriculum, $period, $religion, $registrationType, $district, '2026100002', '3201010101010002', 'Failing Student');
        $student3 = $this->createReadyStudent($studyProgram, $curriculum, $period, $religion, $registrationType, $district, '2026100003', '3201010101010003', 'Third Student');

        $shouldFailSecondStudent = true;

        Http::fake(function (Request $request) use (&$shouldFailSecondStudent) {
            $body = $request->data();
            $act = $body['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => ['token' => 'fake-batch-token'],
                ]);
            }

            if ($act === 'InsertBiodataMahasiswa') {
                $nik = (string) ($body['record']['nik'] ?? '');

                if ($nik === '3201010101010002' && $shouldFailSecondStudent) {
                    return Http::response([
                        'error_code' => '212',
                        'error_desc' => 'id_wilayah tidak ditemukan di referensi',
                        'data' => null,
                    ]);
                }

                $uuidMap = [
                    '3201010101010001' => '10000000-0000-0000-0000-000000000001',
                    '3201010101010002' => '10000000-0000-0000-0000-000000000002',
                    '3201010101010003' => '10000000-0000-0000-0000-000000000003',
                ];

                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => ['id_mahasiswa' => $uuidMap[$nik]],
                ]);
            }

            return Http::response(['error_code' => '0', 'error_desc' => '', 'data' => []]);
        });

        $pushService = app(FeederPushService::class);
        $batch = $pushService->dispatchEntityPush(
            FeederEntityType::StudentBiodata,
            $period,
            null,
            [$student1->id, $student2->id, $student3->id],
        );

        $this->assertNotNull($batch->laravel_batch_id);
        $this->assertSame(FeederBatchStatus::CompletedWithErrors, $batch->status);
        $this->assertSame(2, $batch->success_count);
        $this->assertSame(1, $batch->failed_count);

        // Student 1 and Student 3 succeeded despite Student 2 failing in the middle of the batch.
        $this->assertSame('10000000-0000-0000-0000-000000000001', $student1->refresh()->feeder_id);
        $this->assertNotNull($student1->feeder_synced_at);
        $this->assertNull($student2->refresh()->feeder_id);
        $this->assertSame('10000000-0000-0000-0000-000000000003', $student3->refresh()->feeder_id);

        // Failed row logged translated error and raw payloads to feeder_sync_logs.
        $failedLog = FeederSyncLog::query()
            ->where('sync_batch_id', $batch->id)
            ->where('entity_id', $student2->id)
            ->firstOrFail();

        $this->assertSame(FeederLogStatus::Failed, $failedLog->status);
        $this->assertSame('212', $failedLog->error_code);
        $this->assertSame('feeder_errors.codes.invalid_region', $failedLog->translated_message_key);
        $this->assertNotEmpty($failedLog->translated_message);
        $this->assertNotNull($failedLog->batch_id);
        $this->assertIsArray($failedLog->raw_payload);
        $this->assertIsArray($failedLog->raw_response);

        // Retry only the failed item after issue is resolved.
        $shouldFailSecondStudent = false;
        $retryBatch = $pushService->retryFailedBatch($batch);

        $this->assertSame(FeederBatchStatus::Completed, $retryBatch->status);
        $this->assertSame(1, $retryBatch->total_records);
        $this->assertSame(1, $retryBatch->success_count);
        $this->assertSame(0, $retryBatch->failed_count);
        $this->assertSame('10000000-0000-0000-0000-000000000002', $student2->refresh()->feeder_id);
    }

    public function test_full_semester_cycle_push_runs_sequentially_across_stages_1_to_7(): void
    {
        $studyProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $studyProgram->update(['feeder_id' => '11111111-1111-1111-1111-111111111111']);
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $period->update(['feeder_id' => '20261']);
        $religion = Religion::query()->firstOrFail();
        $registrationType = RegistrationType::query()->firstOrFail();
        $district = Region::query()->where('level', RegionLevel::District->value)->firstOrFail();

        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();
        $curriculum->update(['feeder_id' => null]);

        $course = Course::query()->withoutUnitScope()->create([
            'study_program_id' => $studyProgram->id,
            'code' => 'IF888',
            'name' => 'Cloud Architecture',
            'theory_credits' => 3,
            'practice_credits' => 0,
            'total_credits' => 3,
            'course_type' => CourseType::Mandatory,
            'is_active' => true,
        ]);

        $curriculumCourse = CurriculumCourse::query()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $course->id,
            'semester_number' => 1,
            'is_mandatory' => true,
        ]);

        $lecturer = Lecturer::query()->withoutUnitScope()->create([
            'homebase_program_id' => $studyProgram->id,
            'nidn' => '0411223344',
            'full_name' => 'Dr. Cloud Expert',
            'is_active' => true,
            'feeder_id' => '99999999-9999-9999-9999-999999999991',
            'feeder_assignment_id' => '99999999-9999-9999-9999-999999999992',
        ]);

        $courseClass = CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->id,
            'study_program_id' => $studyProgram->id,
            'course_id' => $course->id,
            'name' => 'A',
            'capacity' => 30,
            'day_of_week' => DayOfWeek::Wednesday,
            'start_time' => '10:00:00',
            'end_time' => '12:30:00',
            'is_active' => true,
        ]);

        $classLecturer = ClassLecturer::query()->create([
            'course_class_id' => $courseClass->id,
            'lecturer_id' => $lecturer->id,
            'is_primary' => true,
            'credit_allocation' => 3.00,
            'planned_meetings' => 16,
            'actual_meetings' => 16,
        ]);

        $student = $this->createReadyStudent($studyProgram, $curriculum, $period, $religion, $registrationType, $district, '2026880001', '3201010101018888', 'Cycle Student');

        $studyPlan = StudyPlan::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'max_credits_allowed' => 24,
            'total_credits' => 3,
            'status' => StudyPlanStatus::Approved,
            'approved_at' => now(),
        ]);

        $studyPlanItem = StudyPlanItem::query()->create([
            'study_plan_id' => $studyPlan->id,
            'course_class_id' => $courseClass->id,
            'course_id' => $course->id,
            'credits' => 3,
            'numeric_score' => 90.00,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passing' => true,
            'is_grade_locked' => true,
        ]);

        $activity = StudentActivity::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'status' => StudentActivityStatus::Active,
            'semester_credits' => 3,
            'total_credits' => 3,
            'semester_gpa' => 4.00,
            'cumulative_gpa' => 4.00,
            'tuition_fee' => 3000000.00,
            'feeder_financing_code' => '1',
        ]);

        $executedActions = [];
        $sequence = 0;

        Http::fake(function (Request $request) use (&$executedActions, &$sequence) {
            $body = $request->data();
            $act = (string) ($body['act'] ?? '');

            if ($act === 'GetToken') {
                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => ['token' => 'cycle-token'],
                ]);
            }

            $executedActions[] = $act;
            $sequence++;
            $uuid = sprintf('20000000-0000-0000-0000-%012d', $sequence);

            return match ($act) {
                'InsertBiodataMahasiswa' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_mahasiswa' => $uuid]]),
                'InsertRiwayatPendidikanMahasiswa' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_registrasi_mahasiswa' => $uuid]]),
                'InsertKurikulum' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_kurikulum' => $uuid]]),
                'InsertMataKuliah' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_matkul' => $uuid]]),
                'InsertMatkulKurikulum' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_matkul_kurikulum' => $uuid]]),
                'InsertKelasKuliah' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_kelas_kuliah' => $uuid]]),
                'InsertDosenPengajarKelasKuliah' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_aktivitas_mengajar' => $uuid]]),
                'InsertPesertaKelasKuliah' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_peserta_kelas_kuliah' => $uuid]]),
                'UpdateNilaiPerkuliahanKelas' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => []]),
                'InsertPerkuliahanMahasiswa' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['id_perkuliahan_mahasiswa' => $uuid]]),
                default => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => []]),
            };
        });

        $batch = app(FeederPushService::class)->dispatchSemesterCyclePush($period);

        $this->assertSame(FeederBatchStatus::Completed, $batch->status);
        $this->assertSame(0, $batch->failed_count);
        $this->assertGreaterThanOrEqual(10, $batch->success_count);

        // Verify strict dependency ordering across the 1-semester cycle.
        $expectedSequence = [
            'InsertBiodataMahasiswa',
            'InsertRiwayatPendidikanMahasiswa',
            'InsertKurikulum',
            'InsertMataKuliah',
            'InsertMatkulKurikulum',
            'InsertKelasKuliah',
            'InsertDosenPengajarKelasKuliah',
            'InsertPesertaKelasKuliah',
            'UpdateNilaiPerkuliahanKelas',
            'InsertPerkuliahanMahasiswa',
        ];

        $lastIndex = -1;
        foreach ($expectedSequence as $actionName) {
            $pos = array_search($actionName, $executedActions, true);
            $this->assertNotFalse($pos, sprintf('Expected action %s to be called.', $actionName));
            $this->assertGreaterThan($lastIndex, $pos, sprintf('Action %s ran out of dependency order.', $actionName));
            $lastIndex = (int) $pos;
        }

        // Verify persisted Neo Feeder UUIDs and timestamps across every reportable model.
        $this->assertNotNull($student->refresh()->feeder_id);
        $this->assertNotNull($student->feeder_registration_id);
        $this->assertNotNull($curriculum->refresh()->feeder_id);
        $this->assertNotNull($course->refresh()->feeder_id);
        $this->assertNotNull($curriculumCourse->refresh()->feeder_synced_at);
        $this->assertNotNull($courseClass->refresh()->feeder_id);
        $this->assertNotNull($classLecturer->refresh()->feeder_id);
        $this->assertNotNull($studyPlanItem->refresh()->feeder_enrollment_synced_at);
        $this->assertNotNull($studyPlanItem->feeder_grade_synced_at);
        $this->assertNotNull($activity->refresh()->feeder_id);
        $this->assertNotNull($activity->feeder_synced_at);
    }

    private function createReadyStudent(
        StudyProgram $studyProgram,
        Curriculum $curriculum,
        AcademicPeriod $period,
        Religion $religion,
        RegistrationType $registrationType,
        Region $district,
        string $nim,
        string $nik,
        string $fullName,
    ): Student {
        $user = User::query()->create([
            'name' => $fullName,
            'username' => $nim,
            'email' => strtolower($nim).'@student.test',
            'password' => Hash::make('password'),
            'locale' => 'id',
            'is_active' => true,
        ]);

        return Student::query()->withoutUnitScope()->create([
            'user_id' => $user->id,
            'study_program_id' => $studyProgram->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => $nim,
            'full_name' => $fullName,
            'national_id_number' => $nik,
            'gender' => Gender::Male,
            'birth_place' => 'Surabaya',
            'birth_date' => '2006-08-17',
            'religion_id' => $religion->id,
            'mother_name' => 'Rina Kusuma',
            'district_region_id' => $district->id,
            'feeder_region_id' => $district->feeder_region_id,
            'registration_type_id' => $registrationType->id,
            'feeder_financing_code' => '1',
            'status' => StudentStatus::Active,
        ]);
    }
}
