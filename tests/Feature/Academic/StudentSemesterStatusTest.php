<?php

namespace Tests\Feature\Academic;

use App\Enums\DayOfWeek;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\CreateStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\EditStudentSemesterStatus;
use App\Filament\Academic\Resources\StudentResource\Pages\ManageStudentSemesters;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudent;
use App\Filament\Academic\Resources\StudentResource\Pages\ViewStudentSemesterStatus;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudentStudyStopRequest;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\StudentSemesterRecalculationService;
use App\Services\Gate\SystemSettingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UatDemoSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Pages\Enums\SubNavigationPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StudentSemesterStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        App::setLocale('id');
    }

    public function test_student_detail_uses_two_level_left_sub_navigation_and_five_horizontal_biodata_tabs(): void
    {
        $superAdmin = $this->authenticateSuperAdminOnAcademic();
        $student = $this->createStudentWithAdvisor('2026IF6001', 'Nabila Putri');
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        StudentSemesterStatus::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $period->getKey(),
            'semester_number' => 1,
            'status_code' => StudentStatusCode::Active->value,
            'semester_credits' => 20,
            'ips' => 3.75,
            'attempted_credits' => 20,
            'total_credits' => 20,
            'passed_credits' => 18,
            'total_ipk' => 3.75,
            'passed_ipk' => 3.85,
            'notes' => 'Dr. Budi Santoso, M.Kom.',
        ]);

        // Verify SubNavigationPosition::Start on StudentResource.
        $this->assertSame(SubNavigationPosition::Start, StudentResource::getSubNavigationPosition());

        // ViewStudent renders left sub-navigation (Biodata & Status Semester) + summary header + ONLY the 5 horizontal Biodata tabs.
        $viewResponse = $this->actingAs($superAdmin)->get('/academic/students/'.$student->getKey());
        $viewResponse->assertOk();
        $viewResponse->assertSee('Biodata');
        $viewResponse->assertSee('Status Semester');
        $viewResponse->assertSee('/academic/students/'.$student->getKey().'/semesters');
        $viewResponse->assertSee('Informasi Umum');
        $viewResponse->assertSee('Domisili');
        $viewResponse->assertSee('Orang Tua');
        $viewResponse->assertSee('Wali');
        $viewResponse->assertSee('Sekolah');
        $viewResponse->assertSee('Pembimbing Akademik');
        $viewResponse->assertSee('SKS Lulus / IPK Lulus');
        $viewResponse->assertSee('Total SKS / IPK');
        $viewResponse->assertSee('18 / 3.85');
        $viewResponse->assertSee('20 / 3.75');
        $viewResponse->assertSee('data:image/svg+xml;base64,', false);
        $viewResponse->assertSee('Kemajuan Belajar');
        $viewResponse->assertDontSee('Data per Semester Mahasiswa');

        // EditStudent also renders left sub-navigation and ONLY the 5 horizontal Biodata tabs.
        $editResponse = $this->actingAs($superAdmin)->get('/academic/students/'.$student->getKey().'/edit');
        $editResponse->assertOk();
        $editResponse->assertSee('Biodata');
        $editResponse->assertSee('Status Semester');
        $editResponse->assertSee('Informasi Umum');
        $editResponse->assertSee('Sekolah');
        $editResponse->assertDontSee('Data per Semester Mahasiswa');

        // ManageStudentSemesters renders left sub-navigation + pinned 3-column summary header + Data per Semester Mahasiswa table.
        $semestersResponse = $this->actingAs($superAdmin)->get('/academic/students/'.$student->getKey().'/semesters');
        $semestersResponse->assertOk();
        $semestersResponse->assertSee('Biodata');
        $semestersResponse->assertSee('Status Semester');
        $semestersResponse->assertSee('Nabila Putri');
        $semestersResponse->assertSee('2026IF6001');
        $semestersResponse->assertSee('Pembimbing Akademik');
        $semestersResponse->assertSee('18 / 3.85');
        $semestersResponse->assertSee('20 / 3.75');
        $semestersResponse->assertSee('Data per Semester Mahasiswa');
        $semestersResponse->assertSee('Hitung Ulang');
        $semestersResponse->assertSee('Cetak Surat Aktif');
        $semestersResponse->assertSee('Pengajuan Berhenti Studi');
        $semestersResponse->assertSee('Kemajuan Belajar');

        // CreateStudent does not render semester table.
        Livewire::test(CreateStudent::class)
            ->assertOk()
            ->assertDontSee('Data per Semester Mahasiswa');
    }

    public function test_student_photo_upload_stores_on_public_disk_and_renders_public_storage_url(): void
    {
        Storage::fake('public');

        $superAdmin = $this->authenticateSuperAdminOnAcademic();
        $student = $this->createStudentWithAdvisor('2026IF6099', 'Salsabila Foto');

        // 1. Upload via ViewStudent quick-change photo modal.
        $fakeAvatar = UploadedFile::fake()->image('avatar.jpg', 300, 300);

        Livewire::test(ViewStudent::class, ['record' => $student->getRouteKey()])
            ->callAction('change_photo', [
                'photo_path' => $fakeAvatar,
            ])
            ->assertHasNoActionErrors();

        $student->refresh();
        $this->assertNotNull($student->photo_path);
        $this->assertStringStartsWith('students/photos/', (string) $student->photo_path);
        Storage::disk('public')->assertExists((string) $student->photo_path);

        $expectedPublicUrl = Storage::disk('public')->url((string) $student->photo_path);

        // Both ViewStudent and ManageStudentSemesters must render the public storage URL immediately.
        $this->actingAs($superAdmin)
            ->get('/academic/students/'.$student->getKey())
            ->assertOk()
            ->assertSee($expectedPublicUrl, false);

        $this->actingAs($superAdmin)
            ->get('/academic/students/'.$student->getKey().'/semesters')
            ->assertOk()
            ->assertSee($expectedPublicUrl, false);

        // 2. Upload via EditStudent form FileUpload on a student without a photo.
        $editStudent = $this->createStudentWithAdvisor('2026IF6100', 'Budi Edit Foto');
        $replacementAvatar = UploadedFile::fake()->image('avatar-updated.jpg', 300, 300);

        Livewire::test(EditStudent::class, ['record' => $editStudent->getRouteKey()])
            ->fillForm([
                'photo_path' => $replacementAvatar,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $editStudent->refresh();
        $this->assertNotNull($editStudent->photo_path);
        $this->assertStringStartsWith('students/photos/', (string) $editStudent->photo_path);
        Storage::disk('public')->assertExists((string) $editStudent->photo_path);

        $editPublicUrl = Storage::disk('public')->url((string) $editStudent->photo_path);
        $this->actingAs($superAdmin)
            ->get('/academic/students/'.$editStudent->getKey())
            ->assertOk()
            ->assertSee($editPublicUrl, false);
    }

    public function test_can_create_view_edit_and_delete_semester_status_via_manage_student_semesters_page(): void
    {
        $this->authenticateSuperAdminOnAcademic();
        $student = $this->createStudentWithAdvisor('2026IF6002', 'Rizky Ramadhan');
        $period20252 = AcademicPeriod::query()->where('code', '20252')->firstOrFail();
        $period20261 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $existing = StudentSemesterStatus::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $period20252->getKey(),
            'semester_number' => 1,
            'status_code' => StudentStatusCode::Active->value,
            'semester_credits' => 20,
            'ips' => 3.60,
            'attempted_credits' => 20,
            'total_credits' => 20,
            'passed_credits' => 20,
            'total_ipk' => 3.60,
            'passed_ipk' => 3.60,
        ]);

        // 1. Mount ManageStudentSemesters page and verify table renders existing row + SEVIMA columns.
        $component = Livewire::test(ManageStudentSemesters::class, [
            'record' => $student->getRouteKey(),
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$existing])
            ->assertSee('Data per Semester Mahasiswa')
            ->assertSee('Hitung Ulang')
            ->assertSee('20252');

        // 2. Create a new semester status via dedicated CreateStudentSemesterStatus page.
        Livewire::test(CreateStudentSemesterStatus::class, [
            'record' => $student->getRouteKey(),
        ])
            ->assertOk()
            ->fillForm([
                'ref_academic_period_id' => $period20261->getKey(),
                'status' => StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS,
                'semester_package' => 2,
                'advisor_sk_number' => 'SK-KM/2026/002',
                'advisor_sk_date' => '2026-09-05',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created = StudentSemesterStatus::query()
            ->where('student_id', $student->getKey())
            ->where('ref_academic_period_id', $period20261->getKey())
            ->first();

        $this->assertNotNull($created);
        $this->assertSame(2, (int) $created->semester_number);
        $this->assertSame(StudentStatusCode::KampusMerdeka, $created->status_code);
        $this->assertSame('SK-KM/2026/002', $created->sk_number);

        // Duplicate period for the same student is rejected cleanly with notification (no duplicate created).
        $countBeforeDuplicate = StudentSemesterStatus::query()
            ->where('student_id', $student->getKey())
            ->where('ref_academic_period_id', $period20261->getKey())
            ->count();

        Livewire::test(CreateStudentSemesterStatus::class, [
            'record' => $student->getRouteKey(),
        ])
            ->fillForm([
                'ref_academic_period_id' => $period20261->getKey(),
                'status' => StudentSemesterStatus::STATUS_ACTIVE,
                'semester_package' => 3,
            ])
            ->call('save')
            ->assertNotified();

        $this->assertSame(
            $countBeforeDuplicate,
            StudentSemesterStatus::query()
                ->where('student_id', $student->getKey())
                ->where('ref_academic_period_id', $period20261->getKey())
                ->count(),
        );

        // 3. View Detail page and edit via dedicated EditStudentSemesterStatus page.
        Livewire::test(ViewStudentSemesterStatus::class, [
            'record' => $student->getRouteKey(),
            'semesterStatus' => $created->getKey(),
        ])
            ->assertOk()
            ->assertSee('SK-KM/2026/002');

        Livewire::test(EditStudentSemesterStatus::class, [
            'record' => $student->getRouteKey(),
            'semesterStatus' => $created->getKey(),
        ])
            ->assertOk()
            ->fillForm([
                'status' => StudentSemesterStatus::STATUS_LEAVE,
                'semester_package' => 2,
                'advisor_sk_number' => 'SK-CUTI/2026/099',
                'advisor_sk_date' => '2026-09-10',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame(StudentStatusCode::Leave, $created->status_code);
        $this->assertSame('SK-CUTI/2026/099', $created->sk_number);

        // 4. Delete row via Hapus row action.
        $component
            ->callTableAction('delete', $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('student_semester_statuses', [
            'id' => $created->getKey(),
        ]);
    }

    public function test_recalculate_action_computes_ips_ipk_sks_from_krs_grades_and_preserves_manual_rows(): void
    {
        $this->authenticateSuperAdminOnAcademic();
        $student = $this->createStudentWithAdvisor('2026IF6003', 'Fajar Santoso');
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period1 = AcademicPeriod::query()->where('code', '20252')->firstOrFail();
        $period2 = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $course1 = Course::query()->withoutUnitScope()->where('code', 'IF101')->firstOrFail(); // 3 SKS
        $course2 = Course::query()->withoutUnitScope()->where('code', 'IF102')->firstOrFail(); // 3 SKS
        $course3 = Course::query()->withoutUnitScope()->where('code', 'IF201')->firstOrFail(); // 3 SKS
        $course4 = Course::query()->withoutUnitScope()->where('code', 'IF202')->firstOrFail(); // 3 SKS

        $status1 = StudentSemesterStatus::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $period1->getKey(),
            'semester_number' => 1,
            'status_code' => StudentStatusCode::Active->value,
        ]);

        $status2 = StudentSemesterStatus::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $period2->getKey(),
            'semester_number' => 2,
            'status_code' => StudentStatusCode::KampusMerdeka->value,
        ]);

        // Semester 1 KRS: IF101 (3 SKS, A=4.00, pass) + IF102 (3 SKS, B=3.00, pass) => IPS = 3.50
        $plan1 = StudyPlan::query()->create([
            'student_id' => $student->getKey(),
            'academic_period_id' => $period1->getKey(),
            'max_credits_allowed' => 24,
            'total_credits' => 6,
            'status' => StudyPlanStatus::Approved,
        ]);
        $class1 = $this->createClass($period1, $program, $course1, 'R1');
        $class2 = $this->createClass($period1, $program, $course2, 'R1');
        StudyPlanItem::query()->create([
            'study_plan_id' => $plan1->getKey(),
            'course_class_id' => $class1->getKey(),
            'course_id' => $course1->getKey(),
            'credits' => 3,
            'numeric_score' => 90,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passing' => true,
        ]);
        StudyPlanItem::query()->create([
            'study_plan_id' => $plan1->getKey(),
            'course_class_id' => $class2->getKey(),
            'course_id' => $course2->getKey(),
            'credits' => 3,
            'numeric_score' => 72,
            'grade_letter' => 'B',
            'grade_point' => 3.00,
            'is_passing' => true,
        ]);

        // Semester 2 KRS: IF201 (3 SKS, A=4.00, pass) + IF202 (3 SKS, D=1.00, fail) => IPS = 2.50
        // Cumulative: attempted=12, total=12, passed=9, total_ipk=(12+9+12+3)/12=3.00, passed_ipk=(12+9+12)/9=3.67
        $plan2 = StudyPlan::query()->create([
            'student_id' => $student->getKey(),
            'academic_period_id' => $period2->getKey(),
            'max_credits_allowed' => 24,
            'total_credits' => 6,
            'status' => StudyPlanStatus::Approved,
        ]);
        $class3 = $this->createClass($period2, $program, $course3, 'R2');
        $class4 = $this->createClass($period2, $program, $course4, 'R2');
        StudyPlanItem::query()->create([
            'study_plan_id' => $plan2->getKey(),
            'course_class_id' => $class3->getKey(),
            'course_id' => $course3->getKey(),
            'credits' => 3,
            'numeric_score' => 88,
            'grade_letter' => 'A',
            'grade_point' => 4.00,
            'is_passing' => true,
        ]);
        StudyPlanItem::query()->create([
            'study_plan_id' => $plan2->getKey(),
            'course_class_id' => $class4->getKey(),
            'course_id' => $course4->getKey(),
            'credits' => 3,
            'numeric_score' => 45,
            'grade_letter' => 'D',
            'grade_point' => 1.00,
            'is_passing' => false,
        ]);

        // Trigger Hitung Ulang header action on ManageStudentSemesters via Livewire.
        Livewire::test(ManageStudentSemesters::class, [
            'record' => $student->getRouteKey(),
        ])
            ->callTableAction('recalculate')
            ->assertHasNoTableActionErrors()
            ->assertNotified('Status semester, SKS, IPS, dan IPK mahasiswa berhasil dihitung ulang.');

        $status1->refresh();
        $status2->refresh();
        $student->refresh();

        $this->assertSame(6, (int) $status1->semester_credits);
        $this->assertEquals(3.50, (float) $status1->ips);
        $this->assertSame(6, (int) $status1->attempted_credits);
        $this->assertSame(6, (int) $status1->total_credits);
        $this->assertSame(6, (int) $status1->passed_credits);
        $this->assertEquals(3.50, (float) $status1->total_ipk);
        $this->assertEquals(3.50, (float) $status1->passed_ipk);

        $this->assertSame(6, (int) $status2->semester_credits);
        $this->assertEquals(2.50, (float) $status2->ips);
        $this->assertSame(12, (int) $status2->attempted_credits);
        $this->assertSame(12, (int) $status2->total_credits);
        $this->assertSame(9, (int) $status2->passed_credits);
        $this->assertEquals(3.00, (float) $status2->total_ipk);
        $this->assertEquals(3.67, (float) $status2->passed_ipk);

        // Parent Student synced from latest semester status.
        $this->assertSame(2, (int) $student->current_semester);
        $this->assertSame(12, (int) $student->total_credits);
        $this->assertEquals(3.00, (float) $student->gpa);
        $this->assertSame(StudentStatusCode::KampusMerdeka, $student->status_code);
        $this->assertSame(StudentStatus::Active, $student->status);

        // Verify manually seeded values are preserved when no KRS grade rows exist yet.
        $manualStudent = $this->createStudentWithAdvisor('2026IF6004', 'Sinta Manual');
        $manualStatus = StudentSemesterStatus::query()->create([
            'student_id' => $manualStudent->getKey(),
            'ref_academic_period_id' => $period2->getKey(),
            'semester_number' => 1,
            'status_code' => StudentStatusCode::Active->value,
            'semester_credits' => 20,
            'ips' => 3.80,
            'attempted_credits' => 20,
            'total_credits' => 20,
            'passed_credits' => 20,
            'total_ipk' => 3.80,
            'passed_ipk' => 3.80,
        ]);

        app(StudentSemesterRecalculationService::class)->recalculateForStudent($manualStudent);

        $manualStatus->refresh();
        $manualStudent->refresh();
        $this->assertSame(20, (int) $manualStatus->semester_credits);
        $this->assertEquals(3.80, (float) $manualStatus->ips);
        $this->assertSame(20, (int) $manualStatus->total_credits);
        $this->assertEquals(3.80, (float) $manualStudent->gpa);
    }

    public function test_study_stop_requests_modal_opens_and_displays_requests(): void
    {
        $this->authenticateSuperAdminOnAcademic();
        $student = $this->createStudentWithAdvisor('2026IF6005', 'Dina Permata');
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $semester = StudentSemesterStatus::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $period->getKey(),
            'semester_number' => 1,
            'status_code' => StudentStatusCode::Active->value,
        ]);

        StudentStudyStopRequest::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $period->getKey(),
            'request_type' => 'Cuti',
            'requested_at' => '2026-09-12',
            'is_advisor_approved' => true,
            'is_dean_approved' => false,
            'reason' => 'Keperluan medis',
        ]);

        $modalTest = Livewire::test(ManageStudentSemesters::class, [
            'record' => $student->getRouteKey(),
        ])
            ->mountTableAction('viewStopRequests', $semester);

        $modalHtml = $modalTest->getMountedActionModalHtml();
        $this->assertStringContainsString('Daftar Pengajuan Berhenti Studi', $modalHtml);
        $this->assertStringContainsString('Jenis Pengajuan', $modalHtml);
        $this->assertStringContainsString('Tgl Pengajuan', $modalHtml);
        $this->assertStringContainsString('Valid Dosen', $modalHtml);
        $this->assertStringContainsString('Valid Dekan', $modalHtml);
        $this->assertStringContainsString('Cuti', $modalHtml);
        $this->assertStringContainsString('Tutup', $modalHtml);
    }

    public function test_active_student_certificate_route_renders_biodata_and_enforces_access(): void
    {
        $superAdmin = $this->authenticateSuperAdminOnAcademic();
        $occupation = RefOccupation::query()->first();

        $student = $this->createStudentWithAdvisor('2026IF6006', 'Bagus Pratama', [
            'birth_place' => 'Pontianak',
            'birth_date' => '2007-05-14',
            'ktp_address' => 'Jl. Merdeka Barat No. 17',
            'domicile_same_as_ktp' => true,
            'father_name' => 'Sutrisno Pratama',
            'father_ref_occupation_id' => $occupation?->getKey(),
            'father_address' => 'Jl. Merdeka Barat No. 17, Pontianak',
            'mother_name' => 'Siti Aminah',
            'mother_ref_occupation_id' => $occupation?->getKey(),
            'mother_address' => 'Jl. Merdeka Barat No. 17, Pontianak',
        ]);

        $otherStudent = $this->createStudentWithAdvisor('2026IF6007', 'Mahasiswa Lain');
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();

        $semester = StudentSemesterStatus::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $period->getKey(),
            'semester_number' => 3,
            'status_code' => StudentStatusCode::Active->value,
            'sk_number' => 'SK-AKTIF/20261/0099',
            'sk_date' => '2026-09-15',
        ]);

        app(SystemSettingService::class)->set('report_header', '<div class="kop-resmi">UNIVERSITAS PENGUJIAN SIAKAD</div>');

        $url = route('academic.students.semesters.active-certificate', [
            'student' => $student->getKey(),
            'semester' => $semester->getKey(),
        ]);

        $response = $this->actingAs($superAdmin)->get($url);
        $response->assertOk();
        $response->assertSee('UNIVERSITAS PENGUJIAN SIAKAD');
        $response->assertSee('Surat Keterangan Aktif');
        $response->assertSee('SURAT KETERANGAN AKTIF KULIAH');
        $response->assertSee('SK-AKTIF/20261/0099');
        $response->assertSee('Bagus Pratama');
        $response->assertSee('2026IF6006');
        $response->assertSee('Jl. Merdeka Barat No. 17');
        $response->assertSee('Pontianak');
        $response->assertSee('III (Tiga)');
        $response->assertSee('20261');
        $response->assertSee('Sutrisno Pratama');
        $response->assertSee('Siti Aminah');
        $response->assertSee('BAAK');
        $response->assertSee('window.print()', false);

        // Mismatched student + semester returns 404.
        $this->actingAs($superAdmin)
            ->get(route('academic.students.semesters.active-certificate', [
                'student' => $otherStudent->getKey(),
                'semester' => $semester->getKey(),
            ]))
            ->assertNotFound();

        // Unauthorized student user receives 403.
        $this->actingAs($student->user)
            ->get($url)
            ->assertForbidden();
    }

    public function test_uat_demo_seeder_populates_semester_statuses_and_stop_requests(): void
    {
        $this->seed(UatDemoSeeder::class);

        $unpaid = Student::query()->withoutUnitScope()->where('nim', '2026IF0001')->firstOrFail();
        $paid = Student::query()->withoutUnitScope()->where('nim', '2025IF0002')->firstOrFail();
        $final = Student::query()->withoutUnitScope()->where('nim', '2022IF0004')->firstOrFail();

        $unpaidStatus = $unpaid->semesterStatuses()->with('academicPeriod')->first();
        $this->assertNotNull($unpaidStatus);
        $this->assertSame('20261', $unpaidStatus->academicPeriod?->code);
        $this->assertSame(1, (int) $unpaidStatus->semester_number);
        $this->assertSame(StudentStatusCode::Active, $unpaidStatus->status_code);
        $this->assertSame(20, (int) $unpaidStatus->semester_credits);

        $this->assertGreaterThanOrEqual(1, $unpaid->studyStopRequests()->count());
        $this->assertSame(2, $paid->semesterStatuses()->count());
        $this->assertSame(8, $final->semesterStatuses()->count());
        $this->assertSame(147, (int) $final->total_credits);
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
    private function createStudentWithAdvisor(string $nim, string $fullName, array $overrides = []): Student
    {
        $user = User::factory()->create([
            'username' => $nim,
            'name' => $fullName,
            'email' => strtolower($nim).'@student.siakad.test',
        ]);
        $user->assignRole(UserRole::Student->value);

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $period = AcademicPeriod::query()->where('code', '20261')->firstOrFail();
        $curriculum = Curriculum::query()->withoutUnitScope()->where('study_program_id', $program->getKey())->firstOrFail();
        $advisor = Lecturer::query()->withoutUnitScope()->first();

        return Student::query()->withoutUnitScope()->create(array_merge([
            'user_id' => $user->getKey(),
            'study_program_id' => $program->getKey(),
            'ref_study_program_id' => $program->getKey(),
            'curriculum_id' => $curriculum->getKey(),
            'entry_period_id' => $period->getKey(),
            'entry_period_code' => $period->code,
            'advisor_lecturer_id' => $advisor?->getKey(),
            'cohort_year' => 2026,
            'curriculum_year' => '2026',
            'nim' => $nim,
            'full_name' => $fullName,
            'status_code' => StudentStatusCode::Active->value,
            'current_semester' => 1,
            'total_credits' => 0,
            'gpa' => 0.00,
        ], $overrides));
    }

    private function createClass(AcademicPeriod $period, StudyProgram $program, Course $course, string $className): CourseClass
    {
        return CourseClass::query()->withoutUnitScope()->create([
            'academic_period_id' => $period->getKey(),
            'study_program_id' => $program->getKey(),
            'course_id' => $course->getKey(),
            'name' => $className,
            'capacity' => 40,
            'day_of_week' => DayOfWeek::Monday,
            'start_time' => '08:00:00',
            'end_time' => '10:30:00',
        ]);
    }
}
