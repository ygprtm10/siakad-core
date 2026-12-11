<?php

namespace Tests\Feature\Feeder;

use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\Gender;
use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Enums\RegionLevel;
use App\Enums\StudentActivityStatus;
use App\Enums\StudentStatus;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Graduation;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\FeederPushService;
use App\Services\Feeder\Mappers\GraduationMapper;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FeederGraduationSyncTest extends TestCase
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

    public function test_graduation_preflight_blocks_unsynced_akm_missing_sk_and_missing_pisn(): void
    {
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $student = $this->createSyncedStudent($period, '2026GR0001', '3201010101016001', 'Blocked Graduate');

        // Unsynced AKM record must block Stage 8 Graduation push.
        StudentActivity::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'status' => StudentActivityStatus::Active,
            'semester_credits' => 18,
            'total_credits' => 144,
            'semester_gpa' => 3.75,
            'cumulative_gpa' => 3.75,
            'tuition_fee' => 3000000.00,
            'feeder_financing_code' => '1',
            'feeder_synced_at' => null,
        ]);

        // Approved graduation missing SK number, decree date, and PISN.
        $graduation = Graduation::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'exit_type' => GraduationExitType::Graduated,
            'status' => GraduationStatus::Approved,
            'decree_number' => null,
            'decree_date' => null,
            'graduation_date' => '2026-12-05',
            'national_diploma_number' => null,
            'library_cleared' => true,
            'finance_cleared' => true,
            'final_gpa' => 3.75,
            'total_credits' => 144,
        ]);

        $report = app(FeederPreFlightService::class)->checkEntity(
            FeederEntityType::Graduation,
            $period,
            [$graduation->id],
        );

        $this->assertSame(0, $report['ready_count']);
        $this->assertSame(1, $report['blocked_count']);

        $blockerCodes = collect($report['blockers'])->pluck('code')->all();
        $this->assertContains('unsynced_student_activities', $blockerCodes);
        $this->assertContains('missing_decree_number', $blockerCodes);
        $this->assertContains('missing_decree_date', $blockerCodes);
        $this->assertContains('missing_national_diploma_number', $blockerCodes);
    }

    public function test_insert_mahasiswa_lulus_do_mapper_and_queued_push_update_feeder_synced_at(): void
    {
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $period->update(['feeder_id' => '20261']);

        $student = $this->createSyncedStudent($period, '2026GR0002', '3201010101016002', 'Ready Graduate');

        // Mark all prior AKM records as synced.
        StudentActivity::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'status' => StudentActivityStatus::Active,
            'semester_credits' => 18,
            'total_credits' => 144,
            'semester_gpa' => 3.82,
            'cumulative_gpa' => 3.82,
            'tuition_fee' => 3000000.00,
            'feeder_financing_code' => '1',
            'feeder_synced_at' => now(),
        ]);

        $graduation = Graduation::query()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'exit_type' => GraduationExitType::Graduated,
            'status' => GraduationStatus::Approved,
            'decree_number' => 'SK-YUD/2026/099',
            'decree_date' => '2026-12-01',
            'graduation_date' => '2026-12-05',
            'national_diploma_number' => 'PISN-2026-099001',
            'library_cleared' => true,
            'finance_cleared' => true,
            'final_gpa' => 3.82,
            'total_credits' => 144,
            'notes' => 'Cum Laude graduate',
        ]);

        // Assert GraduationMapper produces exact PDDikti InsertMahasiswaLulusDO payload keys.
        $payload = app(GraduationMapper::class)->toFeederPayload($graduation);

        $this->assertSame([
            'id_registrasi_mahasiswa' => $student->feeder_registration_id,
            'id_jenis_keluar' => '1',
            'tanggal_keluar' => '2026-12-05',
            'id_periode_keluar' => '20261',
            'keterangan' => 'Cum Laude graduate',
            'nomor_sk_yudisium' => 'SK-YUD/2026/099',
            'tanggal_sk_yudisium' => '2026-12-01',
            'ipk' => 3.82,
            'nomor_ijazah' => 'PISN-2026-099001',
        ], $payload);

        $capturedRecord = null;

        Http::fake(function (Request $request) use (&$capturedRecord, $student) {
            $body = $request->data();
            $act = (string) ($body['act'] ?? '');

            if ($act === 'GetToken') {
                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => ['token' => 'graduation-sync-token'],
                ]);
            }

            if ($act === 'InsertMahasiswaLulusDO') {
                $capturedRecord = $body['record'] ?? null;

                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => [
                        'id_registrasi_mahasiswa' => $student->feeder_registration_id,
                    ],
                ]);
            }

            return Http::response(['error_code' => '0', 'error_desc' => '', 'data' => []]);
        });

        $batch = app(FeederPushService::class)->dispatchEntityPush(
            FeederEntityType::Graduation,
            $period,
            null,
            [$graduation->id],
        );

        $this->assertSame(FeederBatchStatus::Completed, $batch->status);
        $this->assertSame(1, $batch->success_count);
        $this->assertSame(0, $batch->failed_count);
        $this->assertSame($payload, $capturedRecord);

        $graduation->refresh();
        $this->assertNotNull($graduation->feeder_synced_at);
        $this->assertSame($student->feeder_registration_id, $graduation->feeder_id);

        $log = FeederSyncLog::query()
            ->where('sync_batch_id', $batch->id)
            ->where('entity_type', FeederEntityType::Graduation->value)
            ->where('entity_id', $graduation->id)
            ->firstOrFail();

        $this->assertSame(FeederLogStatus::Success, $log->status);
        $this->assertSame('InsertMahasiswaLulusDO', $log->action);
    }

    private function createSyncedStudent(AcademicPeriod $period, string $nim, string $nik, string $name): Student
    {
        $studyProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $studyProgram->update(['feeder_id' => '11111111-1111-1111-1111-111111111111']);
        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();
        $religion = Religion::query()->firstOrFail();
        $registrationType = RegistrationType::query()->firstOrFail();
        $district = Region::query()->where('level', RegionLevel::District->value)->firstOrFail();

        $user = User::query()->create([
            'name' => $name,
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
            'full_name' => $name,
            'national_id_number' => $nik,
            'gender' => Gender::Female,
            'birth_place' => 'Surabaya',
            'birth_date' => '2003-08-17',
            'religion_id' => $religion->id,
            'mother_name' => 'Sri Rahayu',
            'district_region_id' => $district->id,
            'feeder_region_id' => $district->feeder_region_id,
            'registration_type_id' => $registrationType->id,
            'feeder_financing_code' => '1',
            'status' => StudentStatus::Graduated,
            'feeder_id' => 'aaaa1111-1111-1111-1111-111111111111',
            'feeder_registration_id' => 'bbbb2222-2222-2222-2222-222222222222',
            'feeder_synced_at' => now(),
        ]);
    }
}
