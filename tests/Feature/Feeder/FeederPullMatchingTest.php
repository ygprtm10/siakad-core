<?php

namespace Tests\Feature\Feeder;

use App\Enums\FeederBatchStatus;
use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\BridgeFeeder\Pages\BridgefeederDashboardPage;
use App\Filament\BridgeFeeder\Resources\SyncLogs\Pages\ListSyncLogs;
use App\Filament\BridgeFeeder\Resources\SyncLogs\SyncLogResource;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Feeder\FeederPullService;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FeederPullMatchingTest extends TestCase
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
        $settings->save();
    }

    public function test_get_wilayah_pull_sync_upserts_ref_regions_hierarchy_idempotently(): void
    {
        // Deliberately send District BEFORE Regency BEFORE Province to verify level sorting.
        Http::fake(function (Request $request) {
            $act = (string) ($request->data()['act'] ?? '');

            if ($act === 'GetToken') {
                return Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['token' => 'pull-token']]);
            }

            if ($act === 'GetWilayah') {
                return Http::response([
                    'error_code' => '0',
                    'error_desc' => '',
                    'data' => [
                        [
                            'id_wilayah' => '990101  ',
                            'id_induk_wilayah' => '990100  ',
                            'nama_wilayah' => 'Kec. Nusantara Jaya',
                            'id_level_wilayah' => '3',
                        ],
                        [
                            'id_wilayah' => '990100  ',
                            'id_induk_wilayah' => '990000  ',
                            'nama_wilayah' => 'Kota Nusantara',
                            'id_level_wilayah' => '2',
                        ],
                        [
                            'id_wilayah' => '990000  ',
                            'id_induk_wilayah' => '000000  ',
                            'nama_wilayah' => 'Prov. Nusantara',
                            'id_level_wilayah' => '1',
                        ],
                        [
                            'id_wilayah' => '000000  ',
                            'id_induk_wilayah' => null,
                            'nama_wilayah' => 'Indonesia',
                            'id_level_wilayah' => '0',
                        ],
                    ],
                ]);
            }

            return Http::response(['error_code' => '0', 'error_desc' => '', 'data' => []]);
        });

        $pullService = app(FeederPullService::class);
        $firstBatch = $pullService->pullRegions();

        $this->assertSame(FeederBatchStatus::Completed, $firstBatch->status);
        $this->assertSame(3, $firstBatch->success_count);

        $province = Region::query()->where('feeder_region_id', '990000')->firstOrFail();
        $regency = Region::query()->where('feeder_region_id', '990100')->firstOrFail();
        $district = Region::query()->where('feeder_region_id', '990101')->firstOrFail();

        $this->assertSame(RegionLevel::Province, $province->level);
        $this->assertNull($province->parent_id);
        $this->assertSame($province->id, $regency->parent_id);
        $this->assertSame($regency->id, $district->parent_id);
        $this->assertNotNull($district->feeder_synced_at);

        // Running pullRegions again must upsert cleanly without creating duplicates.
        $countBefore = Region::query()->count();
        $secondBatch = $pullService->pullRegions();
        $this->assertSame(FeederBatchStatus::Completed, $secondBatch->status);
        $this->assertSame($countBefore, Region::query()->count());
    }

    public function test_pull_references_and_initial_uuid_matching_link_existing_records_without_duplication(): void
    {
        $studyProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $religion = Religion::query()->firstOrFail();
        $registrationType = RegistrationType::query()->firstOrFail();

        $studentUser = User::query()->create([
            'name' => 'Existing Student',
            'username' => '2026770001',
            'email' => 'existing.student@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $student = Student::query()->withoutUnitScope()->create([
            'user_id' => $studentUser->id,
            'study_program_id' => $studyProgram->id,
            'curriculum_id' => $curriculum->id,
            'entry_period_id' => $period->id,
            'nim' => '2026770001',
            'full_name' => 'Existing Student',
            'national_id_number' => '3201010101017777',
            'gender' => Gender::Male,
            'religion_id' => $religion->id,
            'registration_type_id' => $registrationType->id,
            'status' => StudentStatus::Active,
        ]);

        $lecturer = Lecturer::query()->withoutUnitScope()->create([
            'homebase_program_id' => $studyProgram->id,
            'nidn' => '0477889900',
            'full_name' => 'Existing Lecturer',
            'is_active' => true,
        ]);

        Http::fake(function (Request $request) {
            $act = (string) ($request->data()['act'] ?? '');

            return match ($act) {
                'GetToken' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => ['token' => 'ref-token']]),
                'GetAgama' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => [
                    ['id_agama' => '9', 'nama_agama' => 'Kepercayaan'],
                ]]),
                'GetJenisPendaftaran' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => [
                    ['id_jenis_daftar' => '13', 'nama_jenis_daftar' => 'Rekognisi Pembelajaran Lampau'],
                ]]),
                'GetProdi' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => [
                    [
                        'id_prodi' => '33333333-4444-5555-6666-777777777777',
                        'kode_program_studi' => 'IF',
                        'nama_program_studi' => 'Teknik Informatika',
                        'nama_jenjang_pendidikan' => 'S1',
                        'status' => 'A',
                    ],
                ]]),
                'GetSemester' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => [
                    [
                        'id_semester' => '20271',
                        'nama_semester' => '2027/2028 Ganjil',
                        'id_tahun_ajaran' => '2027',
                        'semester' => '1',
                        'tanggal_mulai' => '2027-09-01',
                        'tanggal_selesai' => '2028-01-31',
                    ],
                ]]),
                'GetListMahasiswa' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => [
                    [
                        'id_mahasiswa' => 'aaaa1111-1111-1111-1111-111111111111',
                        'id_registrasi_mahasiswa' => 'bbbb2222-2222-2222-2222-222222222222',
                        'nim' => '2026770001',
                        'nama_mahasiswa' => 'Existing Student',
                    ],
                    [
                        'id_mahasiswa' => 'cccc3333-3333-3333-3333-333333333333',
                        'id_registrasi_mahasiswa' => 'dddd4444-4444-4444-4444-444444444444',
                        'nim' => '9999999999', // Unknown remote student — must not duplicate/create locally
                        'nama_mahasiswa' => 'Remote Only Student',
                    ],
                ]]),
                'GetListDosen' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => [
                    [
                        'id_dosen' => 'eeee5555-5555-5555-5555-555555555555',
                        'nidn' => '0477889900',
                        'nama_dosen' => 'Existing Lecturer',
                    ],
                ]]),
                'GetListPenugasanDosen' => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => [
                    [
                        'id_dosen' => 'eeee5555-5555-5555-5555-555555555555',
                        'id_registrasi_dosen' => 'ffff6666-6666-6666-6666-666666666666',
                        'nidn' => '0477889900',
                        'nama_dosen' => 'Existing Lecturer',
                    ],
                ]]),
                default => Http::response(['error_code' => '0', 'error_desc' => '', 'data' => []]),
            };
        });

        $pullService = app(FeederPullService::class);
        $pullService->pullReligions();
        $pullService->pullRegistrationTypes();
        $pullService->pullStudyPrograms();
        $pullService->pullAcademicPeriods();

        $this->assertDatabaseHas('ref_religions', ['feeder_code' => '9', 'name' => 'Kepercayaan']);
        $this->assertDatabaseHas('ref_registration_types', ['feeder_code' => '13']);
        $this->assertSame('33333333-4444-5555-6666-777777777777', $studyProgram->refresh()->feeder_id);
        $this->assertDatabaseHas('ref_academic_periods', ['code' => '20271', 'feeder_id' => '20271']);

        $studentCountBefore = Student::query()->withoutUnitScope()->count();
        $lecturerCountBefore = Lecturer::query()->withoutUnitScope()->count();

        $studentMatchBatch = $pullService->matchInitialStudents();
        $lecturerMatchBatch = $pullService->matchInitialLecturers();

        $this->assertSame(1, $studentMatchBatch->success_count);
        $this->assertSame(1, $studentMatchBatch->skipped_count);
        $this->assertSame($studentCountBefore, Student::query()->withoutUnitScope()->count());
        $this->assertSame('aaaa1111-1111-1111-1111-111111111111', $student->refresh()->feeder_id);
        $this->assertSame('bbbb2222-2222-2222-2222-222222222222', $student->feeder_registration_id);

        $this->assertSame($lecturerCountBefore, Lecturer::query()->withoutUnitScope()->count());
        $this->assertSame('eeee5555-5555-5555-5555-555555555555', $lecturer->refresh()->feeder_id);
        $this->assertSame('ffff6666-6666-6666-6666-666666666666', $lecturer->feeder_assignment_id);
        $this->assertSame(2, $lecturerMatchBatch->success_count);
    }

    public function test_profeeder_removed_from_academic_and_sync_logs_render_in_bridgefeeder(): void
    {
        $academicPanel = Filament::getPanel('academic');

        foreach ($academicPanel->getPages() as $pageClass) {
            $this->assertStringNotContainsString('FeederBridgePage', $pageClass);
        }

        foreach ($academicPanel->getResources() as $resourceClass) {
            $this->assertStringNotContainsString('FeederSyncLogResource', $resourceClass);
        }

        $superAdmin = User::query()->where('email', 'superadmin@siakad.test')->firstOrFail();
        $this->actingAs($superAdmin);

        $this->get('/academic/feeder-bridge-page')->assertNotFound();
        $this->get('/bridgefeeder/pengaturan/log-sinkronisasi')->assertOk();

        Filament::setCurrentPanel(Filament::getPanel('bridgefeeder'));

        Livewire::test(BridgefeederDashboardPage::class)
            ->assertSuccessful();

        Livewire::test(ListSyncLogs::class)
            ->assertSuccessful();

        // Unauthorized FinanceAdmin should not access BridgeFeeder SyncLogResource.
        $financeUser = User::query()->create([
            'name' => 'Finance Only',
            'username' => 'finance_only_feeder_test',
            'email' => 'finance.only@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $financeUser->assignRole(UserRole::FinanceAdmin->value);

        $this->flushSession();
        $this->actingAs($financeUser);
        $this->assertFalse(SyncLogResource::canAccess());
        $this->get('/bridgefeeder/pengaturan/log-sinkronisasi')->assertForbidden();
    }
}
