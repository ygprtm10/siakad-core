<?php

namespace Tests\Feature\Academic;

use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\ListStudents;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudent;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlan;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\RefSchool;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\StudentReportService;
use App\Services\Gate\SystemSettingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class StudentResourcePortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_academic_panel_keeps_sidebar_navigation_and_registers_sevima_groups_in_order(): void
    {
        $panel = Filament::getPanel('academic');

        $this->assertFalse($panel->hasTopNavigation());

        $groupLabels = array_values(array_map(
            static fn (NavigationGroup|string $group): string => $group instanceof NavigationGroup
                ? (string) $group->getLabel()
                : (string) $group,
            $panel->getNavigationGroups(),
        ));

        $this->assertSame([
            'Portal',
            'Perkuliahan',
            'Kemahasiswaan',
            'Kampus Berdampak',
            'Data Pelengkap',
            'Laporan',
            'Setting',
            'Monitoring',
        ], $groupLabels);

        $this->assertSame('Portal', StudentResource::getNavigationGroup());
        $this->assertSame(1, StudentResource::getNavigationSort());
        $this->assertSame('Mahasiswa', StudentResource::getNavigationLabel());
        $this->assertSame('students', StudentResource::getSlug($panel));

        // Verify all 17 SEVIMA status codes are supported.
        $this->assertSame(
            ['A', 'C', 'D', 'F', 'G', 'H', 'K', 'KM', 'L', 'LL', 'M', 'N', 'P', 'PN', 'T', 'U', 'W'],
            StudentStatusCode::values(),
        );
    }

    public function test_student_list_renders_and_supports_all_eight_filters(): void
    {
        $superAdmin = $this->authenticateSuperAdminOnAcademic();

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $period2026 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $period2025 = AcademicPeriod::query()->where('code', '20251')->first() ?? $period2026;
        $regNew = RegistrationType::query()->where('feeder_code', '1')->firstOrFail();
        $regTransfer = RegistrationType::query()->where('feeder_code', '2')->first()
            ?? RegistrationType::query()->create(['feeder_code' => '2', 'name' => 'Pindahan', 'is_active' => true]);
        $trackRegular = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $trackScholarship = AdmissionTrack::query()->where('code', 'SCHOLARSHIP')->firstOrFail();
        $wave1 = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $wave2 = AdmissionWave::query()->where('code', 'WAVE-2026-RPL-1')->firstOrFail();

        $studentA = $this->createRichStudent('2026IF1001', 'Nadia Kusuma', $ifProgram, [
            'entry_period_id' => $period2026->getKey(),
            'entry_period_code' => '20261',
            'cohort_year' => 2026,
            'curriculum_year' => '2026',
            'status_code' => StudentStatusCode::Active->value,
            'learning_system' => 'Reguler',
            'ref_registration_type_id' => $regNew->getKey(),
            'admission_track_id' => $trackRegular->getKey(),
            'admission_wave_id' => $wave1->getKey(),
            'current_semester' => 2,
            'total_credits' => 38,
            'gpa' => 3.78,
        ]);

        $studentB = $this->createRichStudent('2025SI2002', 'Bagas Mahendra', $siProgram, [
            'entry_period_id' => $period2025->getKey(),
            'entry_period_code' => '20251',
            'cohort_year' => 2025,
            'curriculum_year' => '2025',
            'status_code' => StudentStatusCode::KampusMerdeka->value,
            'learning_system' => 'Kelas Karyawan',
            'ref_registration_type_id' => $regTransfer->getKey(),
            'admission_track_id' => $trackScholarship->getKey(),
            'admission_wave_id' => $wave2->getKey(),
            'current_semester' => 4,
            'total_credits' => 72,
            'gpa' => 3.45,
        ]);

        $this->actingAs($superAdmin)->get('/academic/students')->assertOk();

        Livewire::test(ListStudents::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$studentA, $studentB])
            ->filterTable('study_program_id', $ifProgram->getKey())
            ->assertCanSeeTableRecords([$studentA])
            ->assertCanNotSeeTableRecords([$studentB])
            ->resetTableFilters()
            ->filterTable('cohort_year', 2025)
            ->assertCanSeeTableRecords([$studentB])
            ->assertCanNotSeeTableRecords([$studentA])
            ->resetTableFilters()
            ->filterTable('status_code', StudentStatusCode::KampusMerdeka->value)
            ->assertCanSeeTableRecords([$studentB])
            ->assertCanNotSeeTableRecords([$studentA])
            ->resetTableFilters()
            ->filterTable('learning_system', 'Kelas Karyawan')
            ->assertCanSeeTableRecords([$studentB])
            ->assertCanNotSeeTableRecords([$studentA])
            ->resetTableFilters()
            ->filterTable('ref_registration_type_id', $regTransfer->getKey())
            ->assertCanSeeTableRecords([$studentB])
            ->assertCanNotSeeTableRecords([$studentA])
            ->resetTableFilters()
            ->filterTable('admission_track_id', $trackScholarship->getKey())
            ->assertCanSeeTableRecords([$studentB])
            ->assertCanNotSeeTableRecords([$studentA])
            ->resetTableFilters()
            ->filterTable('admission_wave_id', $wave2->getKey())
            ->assertCanSeeTableRecords([$studentB])
            ->assertCanNotSeeTableRecords([$studentA])
            ->resetTableFilters()
            ->filterTable('curriculum_year', '2026')
            ->assertCanSeeTableRecords([$studentA])
            ->assertCanNotSeeTableRecords([$studentB]);
    }

    public function test_aksi_transfer_study_program_bulk_update_and_copy_student(): void
    {
        $this->authenticateSuperAdminOnAcademic();

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $wave2 = AdmissionWave::query()->where('code', 'WAVE-2026-RPL-1')->firstOrFail();

        $student1 = $this->createRichStudent('2026IF3001', 'Rina Puspita', $ifProgram);
        $student2 = $this->createRichStudent('2026IF3002', 'Dimas Prakoso', $ifProgram);

        // 1. Pindah Program Studi via header action + audit activity log check.
        Livewire::test(ListStudents::class)
            ->callAction('transfer_study_program', [
                'student_ids' => [$student1->getKey()],
                'target_study_program_id' => $siProgram->getKey(),
                'reason' => 'Permintaan pindah prodi disetujui Dekan',
            ])
            ->assertHasNoActionErrors();

        $student1->refresh();
        $this->assertSame($siProgram->getKey(), (int) $student1->study_program_id);
        $this->assertSame($siProgram->getKey(), (int) $student1->ref_study_program_id);

        $transferActivity = Activity::query()
            ->where('subject_type', Student::class)
            ->where('subject_id', $student1->getKey())
            ->where('description', 'like', '%Transferred student%')
            ->latest('id')
            ->first();

        $this->assertNotNull($transferActivity);
        $this->assertSame('transfer_study_program', $transferActivity->properties->get('action'));
        $this->assertSame($siProgram->getKey(), $transferActivity->properties->get('to_study_program_id'));

        // 2. Ubah Data Mahasiswa via table BulkAction.
        Livewire::test(ListStudents::class)
            ->callTableBulkAction('bulk_update_selected_students', [$student1, $student2], [
                'status_code' => StudentStatusCode::Leave->value,
                'learning_system' => 'Kelas Karyawan',
                'curriculum_year' => '2025',
                'class_group' => 'B-Malam',
                'admission_wave_id' => $wave2->getKey(),
            ])
            ->assertHasNoTableActionErrors();

        $student1->refresh();
        $student2->refresh();

        foreach ([$student1, $student2] as $updated) {
            $this->assertSame(StudentStatusCode::Leave, $updated->status_code);
            $this->assertSame(StudentStatus::Leave, $updated->status);
            $this->assertSame('Kelas Karyawan', $updated->learning_system);
            $this->assertSame('2025', $updated->curriculum_year);
            $this->assertSame('B-Malam', $updated->class_group);
            $this->assertSame($wave2->getKey(), (int) $updated->admission_wave_id);
        }

        // 3. Salin Mahasiswa via header Action.
        Livewire::test(ListStudents::class)
            ->callAction('copy_student', [
                'source_student_id' => $student2->getKey(),
                'new_nim' => '2026SI9999',
                'target_study_program_id' => $siProgram->getKey(),
                'new_full_name' => 'Dimas Prakoso (Salinan)',
            ])
            ->assertHasNoActionErrors();

        $copied = Student::query()->withoutUnitScope()->where('nim', '2026SI9999')->first();
        $this->assertNotNull($copied);
        $this->assertSame('Dimas Prakoso (Salinan)', $copied->full_name);
        $this->assertSame($siProgram->getKey(), (int) $copied->study_program_id);
        $this->assertNotSame($student2->user_id, $copied->user_id);
        $this->assertSame($student2->father_name, $copied->father_name);
        $this->assertSame($student2->mother_name, $copied->mother_name);
        $this->assertSame($student2->guardian_name, $copied->guardian_name);
        $this->assertSame($student2->diploma_number, $copied->diploma_number);
    }

    public function test_cetak_endpoints_render_html_with_report_header_and_csv(): void
    {
        $superAdmin = $this->authenticateSuperAdminOnAcademic();

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $activeStudent = $this->createRichStudent('2026IF4001', 'Farhan Hakim', $ifProgram, [
            'status_code' => StudentStatusCode::Active->value,
        ]);

        $transferStudent = $this->createRichStudent('2026IF4002', 'Salsa Pindahan', $ifProgram, [
            'status_code' => StudentStatusCode::TransferStudent->value,
        ]);

        StudyPlan::query()->create([
            'student_id' => $activeStudent->getKey(),
            'academic_period_id' => $period->getKey(),
            'max_credits_allowed' => 24,
            'total_credits' => 20,
            'status' => StudyPlanStatus::Approved,
        ]);

        StudentActivity::query()->create([
            'student_id' => $activeStudent->getKey(),
            'academic_period_id' => $period->getKey(),
            'status' => 'active',
            'semester_credits' => 20,
            'semester_gpa' => 3.85,
            'total_credits' => 40,
            'cumulative_gpa' => 3.79,
        ]);

        $customLetterhead = '<div class="kop-resmi">UNIVERSITAS UJI COBA SIAKAD CORE</div>';
        app(SystemSettingService::class)->set('report_header', $customLetterhead);

        foreach (StudentReportService::supportedTypes() as $reportType) {
            $htmlResponse = $this->actingAs($superAdmin)
                ->get(route('academic.reports.students', ['reportType' => $reportType]));

            $htmlResponse->assertOk();
            $htmlResponse->assertSee('UNIVERSITAS UJI COBA SIAKAD CORE');

            if ($reportType === StudentReportService::TYPE_TRANSFER_STUDENTS) {
                $htmlResponse->assertSee('Salsa Pindahan');
                $htmlResponse->assertDontSee('Farhan Hakim');
            } else {
                $htmlResponse->assertSee('Farhan Hakim');
            }

            $csvResponse = $this->actingAs($superAdmin)
                ->get(route('academic.reports.students', ['reportType' => $reportType, 'format' => 'csv']));

            $csvResponse->assertOk();
            $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        }

        // Unauthorized student user must receive 403.
        $this->actingAs($activeStudent->user)
            ->get(route('academic.reports.students', ['reportType' => StudentReportService::TYPE_STUDENT_LIST]))
            ->assertForbidden();
    }

    public function test_view_student_displays_three_column_header_and_all_five_tabs(): void
    {
        $superAdmin = $this->authenticateSuperAdminOnAcademic();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        $student = $this->createRichStudent('2026IF5001', 'Aulia Rahmadani', $ifProgram, [
            'concentration' => 'Kecerdasan Buatan',
            'campus_name' => 'Kampus Utama Pontianak',
            'father_name' => 'Hendra Rahmadani',
            'mother_name' => 'Kartini Sari',
            'guardian_name' => 'Ahmad Wali',
            'diploma_number' => 'DN-2026-889900',
        ]);

        $response = $this->actingAs($superAdmin)->get('/academic/students/'.$student->getKey());
        $response->assertOk();

        // Confirm left sub-navigation renders Biodata and Status Semester while future SEVIMA tabs remain omitted.
        $response->assertSee('Biodata');
        $response->assertSee('Status Semester');
        $response->assertDontSee('Data per Semester Mahasiswa');
        $response->assertDontSee('Kemajuan Belajar');

        Livewire::test(ViewStudent::class, ['record' => $student->getRouteKey()])
            ->assertOk()
            ->assertSee('Aulia Rahmadani')
            ->assertSee('2026IF5001')
            ->assertSee('Kecerdasan Buatan')
            ->assertSee('Kampus Utama Pontianak')
            ->assertSee('Informasi Umum')
            ->assertSee('Domisili')
            ->assertSee('Orang Tua')
            ->assertSee('Wali')
            ->assertSee('Sekolah')
            ->assertSee('Hendra Rahmadani')
            ->assertSee('Kartini Sari')
            ->assertSee('Ahmad Wali')
            ->assertSee('DN-2026-889900')
            ->assertSee('Ganti Foto (1 MB)');
    }

    public function test_create_and_edit_student_crud_across_all_five_tabs(): void
    {
        $this->authenticateSuperAdminOnAcademic();

        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $religion = Religion::query()->firstOrFail();
        $regType = RegistrationType::query()->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $almamater = RefAlmamaterSize::query()->firstOrFail();
        $occupation = RefOccupation::query()->firstOrFail();
        $income = RefIncomeBracket::query()->firstOrFail();
        $school = RefSchool::query()->firstOrFail();
        $schoolProvince = Region::query()->where('feeder_region_id', $school->province_id)->first()
            ?? Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $schoolRegency = Region::query()->where('feeder_region_id', $school->regency_id)->first()
            ?? Region::query()->ofLevel(RegionLevel::Regency)->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->first()
            ?? Region::query()->ofLevel(RegionLevel::Regency)->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->where('parent_id', $regency->getKey())->first()
            ?? Region::query()->ofLevel(RegionLevel::District)->firstOrFail();

        Livewire::test(CreateStudent::class)
            ->fillForm([
                'nim' => '2026IF7701',
                'full_name' => 'Zaky Maulana',
                'study_program_id' => $ifProgram->getKey(),
                'concentration' => 'Keamanan Siber',
                'entry_period_id' => $period->getKey(),
                'curriculum_year' => '2026',
                'learning_system' => 'Reguler',
                'class_group' => 'IF-A',
                'ref_registration_type_id' => $regType->getKey(),
                'admission_track_id' => $track->getKey(),
                'admission_wave_id' => $wave->getKey(),
                'entry_date' => '2026-09-01',
                'reregistration_date' => '2026-08-20',
                'special_needs' => 'Tidak Ada',
                'status_code' => StudentStatusCode::Active->value,
                'is_biodata_valid' => true,
                'campus_name' => 'Kampus Pusat',
                'current_semester' => 1,
                'total_credits' => 20,
                'gpa' => 3.90,
                'gender' => Gender::Male->value,
                'birth_place' => 'Pontianak',
                'birth_date' => '2008-02-14',
                'ref_religion_id' => $religion->getKey(),
                'ethnicity' => 'Melayu',
                'weight_kg' => 65.5,
                'height_cm' => 172.0,
                'blood_type' => 'A',
                'transportation' => 'Sepeda Motor',
                'phone' => '0561700100',
                'mobile_phone' => '081255550001',
                'phone_ownership' => 'Milik Sendiri',
                'campus_email' => 'zaky.maulana@student.siakad.test',
                'personal_email' => 'zaky.maulana@gmail.com',
                'citizenship' => 'Indonesia',
                'nik' => '6171011402080001',
                'family_card_number' => '6171011402089999',
                'marital_status' => 'Belum Menikah',
                'ref_almamater_size_id' => $almamater->getKey(),
                'ref_occupation_id' => $occupation->getKey(),
                'employer_name' => 'Mandiri',
                'ref_income_bracket_id' => $income->getKey(),
                'bank_account_number' => '1122334455',
                'bank_account_name' => 'Zaky Maulana',
                'bank_name' => 'BRI',
                'ktp_address' => 'Jl. Ahmad Yani No. 88',
                'ktp_rt' => '003',
                'ktp_rw' => '005',
                'ktp_hamlet' => 'Dusun Tengah',
                'ktp_village' => 'Benua Melayu Darat',
                'ktp_province_id' => $province->getKey(),
                'ktp_regency_id' => $regency->getKey(),
                'ktp_district_id' => $district->getKey(),
                'ktp_postal_code' => '78122',
                'domicile_same_as_ktp' => true,
                'residence_status' => 'Bersama Orang Tua',
                'father_name' => 'Ridwan Maulana',
                'father_nik' => '6171010101750001',
                'father_life_status' => 'Hidup',
                'father_kinship_status' => 'Kandung',
                'father_education_level' => 'S1',
                'father_ref_occupation_id' => $occupation->getKey(),
                'father_ref_income_bracket_id' => $income->getKey(),
                'father_phone' => '081255550002',
                'father_can_login' => true,
                'mother_name' => 'Halimah Sari',
                'mother_nik' => '6171010101780002',
                'mother_life_status' => 'Hidup',
                'mother_kinship_status' => 'Kandung',
                'mother_education_level' => 'SMA',
                'mother_ref_occupation_id' => $occupation->getKey(),
                'mother_ref_income_bracket_id' => $income->getKey(),
                'mother_phone' => '081255550003',
                'mother_can_login' => false,
                'guardian_name' => 'Yusuf Hakim',
                'guardian_nik' => '6171010101700003',
                'guardian_life_status' => 'Hidup',
                'guardian_kinship_status' => 'Kandung',
                'guardian_education_level' => 'S1',
                'guardian_occupation_id' => $occupation->getKey(),
                'guardian_income_bracket_id' => $income->getKey(),
                'guardian_phone' => '081255550004',
                'guardian_can_login' => false,
                'origin_education_level' => 'SMA',
                'school_province_id' => $schoolProvince->getKey(),
                'school_regency_id' => $schoolRegency->getKey(),
                'ref_school_id' => $school->getKey(),
                'school_address' => 'Jl. Gusti Johan Idrus',
                'school_phone' => '0561734224',
                'diploma_number' => 'DN-Ma/2026/001122',
                'nisn' => '0089911223',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = Student::query()->withoutUnitScope()->where('nim', '2026IF7701')->firstOrFail();
        $this->assertNotNull($created->user);
        $this->assertSame('2026IF7701', $created->user->username);
        $this->assertSame($ifProgram->getKey(), (int) $created->ref_study_program_id);
        $this->assertSame('20261', $created->entry_period_code);
        $this->assertSame(2026, $created->cohort_year);
        $this->assertSame('Jl. Ahmad Yani No. 88', $created->domicile_address);
        $this->assertSame('Ridwan Maulana', $created->father_name);
        $this->assertSame('Halimah Sari', $created->mother_name);
        $this->assertSame('Yusuf Hakim', $created->guardian_name);
        $this->assertSame('DN-Ma/2026/001122', $created->diploma_number);
        $this->assertSame('0089911223', $created->national_student_id);

        // Edit across tabs, including turning off domicile_same_as_ktp.
        Livewire::test(EditStudent::class, ['record' => $created->getRouteKey()])
            ->fillForm([
                'concentration' => 'Komputasi Awan',
                'status_code' => StudentStatusCode::KampusMerdeka->value,
                'domicile_same_as_ktp' => false,
                'domicile_address' => 'Jl. Kost Mahasiswa No. 12',
                'residence_status' => 'Kost',
                'guardian_name' => 'Yusuf Hakim Updated',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame('Komputasi Awan', $created->concentration);
        $this->assertSame(StudentStatusCode::KampusMerdeka, $created->status_code);
        $this->assertFalse($created->domicile_same_as_ktp);
        $this->assertSame('Jl. Kost Mahasiswa No. 12', $created->domicile_address);
        $this->assertSame('Kost', $created->residence_status);
        $this->assertSame('Yusuf Hakim Updated', $created->guardian_name);
    }

    public function test_uat_demo_seeder_populates_rich_five_tab_student_biodata(): void
    {
        $this->seed(UatDemoSeeder::class);

        $student = Student::query()->withoutUnitScope()->where('nim', '2026IF0001')->firstOrFail();

        $this->assertNotNull($student->ref_study_program_id);
        $this->assertSame('20261', $student->entry_period_code);
        $this->assertSame(2026, $student->cohort_year);
        $this->assertSame(StudentStatusCode::Active, $student->status_code);
        $this->assertTrue($student->is_biodata_valid);
        $this->assertNotEmpty($student->bank_account_number);
        $this->assertNotEmpty($student->ktp_address);
        $this->assertNotEmpty($student->father_name);
        $this->assertNotEmpty($student->mother_name);
        $this->assertNotEmpty($student->guardian_name);
        $this->assertNotEmpty($student->diploma_number);
        $this->assertNotNull($student->ref_school_id);
    }

    private function authenticateSuperAdminOnAcademic(): User
    {
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        return $superAdmin;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createRichStudent(string $nim, string $fullName, StudyProgram $program, array $overrides = []): Student
    {
        $user = User::factory()->create([
            'username' => $nim,
            'name' => $fullName,
            'email' => strtolower($nim).'@student.siakad.test',
        ]);
        $user->assignRole(UserRole::Student->value);

        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->getKey())->firstOrFail();
        $religion = Religion::query()->first();
        $regType = RegistrationType::query()->first();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->first();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->first();

        return Student::query()->withoutUnitScope()->create(array_merge([
            'user_id' => $user->getKey(),
            'study_program_id' => $program->getKey(),
            'ref_study_program_id' => $program->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $period->getKey(),
            'entry_period_code' => $period->code,
            'cohort_year' => 2026,
            'curriculum_year' => '2026',
            'learning_system' => 'Reguler',
            'class_group' => 'A',
            'ref_registration_type_id' => $regType?->getKey(),
            'admission_track_id' => $track?->getKey(),
            'admission_wave_id' => $wave?->getKey(),
            'nim' => $nim,
            'full_name' => $fullName,
            'status_code' => StudentStatusCode::Active->value,
            'is_biodata_valid' => true,
            'campus_name' => 'Kampus Utama',
            'current_semester' => 1,
            'total_credits' => 20,
            'gpa' => 3.50,
            'gender' => 'L',
            'birth_place' => 'Jakarta',
            'birth_date' => '2008-01-10',
            'ref_religion_id' => $religion?->getKey(),
            'nik' => '3171011001080001',
            'nisn' => '0080000111',
            'ktp_address' => 'Jl. Merdeka No. 1',
            'domicile_same_as_ktp' => true,
            'father_name' => 'Bapak '.$fullName,
            'mother_name' => 'Ibu '.$fullName,
            'guardian_name' => 'Wali '.$fullName,
            'origin_education_level' => 'SMA',
            'diploma_number' => 'DN-2026-'.$nim,
        ], $overrides));
    }
}
