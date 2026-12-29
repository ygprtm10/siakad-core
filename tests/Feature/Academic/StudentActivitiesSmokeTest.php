<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentActivities\Pages\CreateStudentActivity;
use App\Filament\Academic\Resources\StudentActivities\Pages\EditStudentActivity;
use App\Filament\Academic\Resources\StudentActivities\Pages\ListStudentActivities;
use App\Filament\Academic\Resources\StudentActivities\Pages\ViewStudentActivity;
use App\Filament\Academic\Resources\StudentActivityGroups\Pages\CreateStudentActivityGroup;
use App\Filament\Academic\Resources\StudentActivityGroups\Pages\ListStudentActivityGroups;
use App\Filament\Academic\Resources\StudentActivityTypes\StudentActivityTypeResource;
use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivityDocumentType;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Models\StudentAffairs\StudentActivityLevel;
use App\Models\StudentAffairs\StudentActivityRank;
use App\Models\StudentAffairs\StudentActivityType;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentActivitySeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY SIM Akademik Kemahasiswaan > Aktivitas:
 * 1. Jenis Aktivitas dan Prestasi (ms-jenisaktivitasmhs — strictly read-only)
 * 2. Kelompok Aktivitas (list-kelompokaktivitasmhs — CRUD, pre-filled sub-group, move up/down, delete guards)
 * 3. Aktivitas dan Prestasi (list-aktivitasmhs — filters, create/view/edit with Penanggung Jawab Repeater
 *    & conditional K validation, 4 toolbar Aksi bulk actions, 7-sheet template download + Excel import)
 */
class StudentActivitiesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
            StudentSeeder::class,
            StudentActivitySeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Kemahasiswaan Admin',
                'username' => 'test_kmhs_admin',
                'email' => 'test_kmhs_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_jenis_aktivitas_is_strictly_read_only_and_renders_system_codes(): void
    {
        $this->get('/academic/ms-jenisaktivitasmhs')
            ->assertOk()
            ->assertSee('Jenis Aktivitas')
            ->assertSee('AK')
            ->assertSee('Aktivitas Kemahasiswaan')
            ->assertSee('Kompetisi')
            ->assertSee('PKM')
            ->assertSee('Program Kreativitas Mahasiswa');

        $type = StudentActivityType::query()->findOrFail(StudentActivityType::CODE_STUDENT_ACTIVITY);

        $this->assertFalse(StudentActivityTypeResource::canCreate());
        $this->assertFalse(StudentActivityTypeResource::canEdit($type));
        $this->assertFalse(StudentActivityTypeResource::canDelete($type));
        $this->assertFalse(StudentActivityTypeResource::canDeleteAny());
    }

    public function test_kelompok_aktivitas_crud_subgroup_prefill_reordering_and_delete_guards(): void
    {
        $existingGroup = StudentActivityGroup::query()
            ->where('name', 'OLAHRAGA MAHASISWA INDONESIA')
            ->firstOrFail();

        // All 4 routes return HTTP 200
        $this->get('/academic/list-kelompokaktivitasmhs')
            ->assertOk()
            ->assertSee('Kelompok Aktivitas')
            ->assertSee('OLAHRAGA MAHASISWA INDONESIA');

        $this->get('/academic/list-kelompokaktivitasmhs/tambah')
            ->assertOk()
            ->assertSee('Detail Kelompok Aktivitas');

        $this->get('/academic/list-kelompokaktivitasmhs/'.$existingGroup->getKey())
            ->assertOk()
            ->assertSee('OLAHRAGA MAHASISWA INDONESIA');

        $this->get('/academic/list-kelompokaktivitasmhs/'.$existingGroup->getKey().'/edit')
            ->assertOk()
            ->assertSee('Detail Kelompok Aktivitas');

        $service = app(StudentActivityService::class);

        // Create two sibling root groups under AK
        $parentA = $service->saveGroup([
            'activity_type_code' => StudentActivityType::CODE_STUDENT_ACTIVITY,
            'parent_id' => null,
            'name' => 'SENI DAN BUDAYA KAMPUS',
            'name_en' => 'Campus Arts and Culture',
            'points' => 15,
            'is_active' => true,
        ]);

        $parentB = $service->saveGroup([
            'activity_type_code' => StudentActivityType::CODE_STUDENT_ACTIVITY,
            'parent_id' => null,
            'name' => 'KEWIRAUSAHAAN MAHASISWA',
            'name_en' => 'Student Entrepreneurship',
            'points' => 20,
            'is_active' => true,
        ]);

        // Pre-filled ?parent_id & ?activity_type_code on CreateStudentActivityGroup
        $this->get('/academic/list-kelompokaktivitasmhs/tambah?parent_id='.$parentA->getKey().'&activity_type_code=AK')
            ->assertOk();

        Livewire::withQueryParams([
            'parent_id' => (string) $parentA->getKey(),
            'activity_type_code' => StudentActivityType::CODE_STUDENT_ACTIVITY,
        ])
            ->test(CreateStudentActivityGroup::class)
            ->assertFormSet([
                'parent_id' => (int) $parentA->getKey(),
                'activity_type_code' => StudentActivityType::CODE_STUDENT_ACTIVITY,
            ])
            ->fillForm([
                'name' => 'Festival Paduan Suara Mahasiswa',
                'name_en' => 'Student Choir Festival',
                'points' => 25,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $childGroup = StudentActivityGroup::query()
            ->where('name', 'Festival Paduan Suara Mahasiswa')
            ->firstOrFail();

        $this->assertSame((int) $parentA->getKey(), (int) $childGroup->parent_id);
        $this->assertSame(1, (int) $childGroup->depth);

        // Move parentB UP above parentA (and parentA's child subtree follows parentA cleanly)
        $parentA->refresh();
        $parentB->refresh();
        $this->assertLessThan((int) $parentB->sort_order, (int) $parentA->sort_order);

        $movedUp = $service->moveGroupSibling($parentB, 'up');
        $this->assertTrue($movedUp);

        $parentA->refresh();
        $parentB->refresh();
        $childGroup->refresh();
        $this->assertLessThan((int) $parentA->sort_order, (int) $parentB->sort_order);
        $this->assertSame((int) $parentA->sort_order + 1, (int) $childGroup->sort_order);

        // Move parentB back DOWN
        $movedDown = $service->moveGroupSibling($parentB, 'down');
        $this->assertTrue($movedDown);

        $parentA->refresh();
        $parentB->refresh();
        $this->assertLessThan((int) $parentB->sort_order, (int) $parentA->sort_order);

        // Delete guard: parent with child sub-group must be blocked
        $blockedByChild = false;
        try {
            $service->deleteGroup($parentA);
        } catch (ValidationException) {
            $blockedByChild = true;
        }
        $this->assertTrue($blockedByChild, 'Group with child sub-groups must be blocked from deletion.');

        // Delete guard: group linked to StudentActivity must be blocked
        $linkedGroup = StudentActivityGroup::query()
            ->where('name', 'Kejuaraan Olahraga Tingkat Provinsi')
            ->firstOrFail();

        $blockedByActivity = false;
        try {
            $service->deleteGroup($linkedGroup);
        } catch (ValidationException) {
            $blockedByActivity = true;
        }
        $this->assertTrue($blockedByActivity, 'Group referenced by student activities must be blocked from deletion.');

        // Clean leaf delete succeeds
        $service->deleteGroup($childGroup);
        $this->assertDatabaseMissing('student_activity_groups', ['id' => $childGroup->getKey()]);

        // List filter check
        Livewire::test(ListStudentActivityGroups::class)
            ->filterTable('activity_type_code', StudentActivityType::CODE_COMPETITION)
            ->assertCanSeeTableRecords(
                StudentActivityGroup::query()->where('activity_type_code', StudentActivityType::CODE_COMPETITION)->get(),
            )
            ->assertCanNotSeeTableRecords([$parentA]);
    }

    public function test_aktivitas_dan_prestasi_crud_repeater_bulk_actions_and_seven_sheet_excel_import(): void
    {
        $seededActivity = StudentActivity::query()->orderBy('id')->firstOrFail();

        // All 4 routes return HTTP 200
        $this->get('/academic/list-aktivitasmhs')
            ->assertOk()
            ->assertSee('Aktivitas dan Prestasi')
            ->assertSee('Daftar Aktivitas dan Prestasi');

        $this->get('/academic/list-aktivitasmhs/tambah')
            ->assertOk()
            ->assertSee('Detail Aktivitas dan Prestasi');

        $this->get('/academic/list-aktivitasmhs/'.$seededActivity->getKey())
            ->assertOk()
            ->assertSee($seededActivity->name);

        $this->get('/academic/list-aktivitasmhs/'.$seededActivity->getKey().'/edit')
            ->assertOk()
            ->assertSee('Detail Aktivitas dan Prestasi');

        // Filter verification on ListStudentActivities
        Livewire::test(ListStudentActivities::class)
            ->filterTable('validation_status', (string) StudentActivity::VALIDATION_VALID)
            ->assertCanSeeTableRecords(
                StudentActivity::query()->where('validation_status', StudentActivity::VALIDATION_VALID)->get(),
            )
            ->assertCanNotSeeTableRecords(
                StudentActivity::query()->where('validation_status', StudentActivity::VALIDATION_PENDING)->get(),
            );

        // Conditional validation: Competition ('K') requires rank & organizer
        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $period = AcademicPeriod::query()->where('is_active', true)->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $competitionGroup = StudentActivityGroup::query()
            ->where('activity_type_code', StudentActivityType::CODE_COMPETITION)
            ->where('name', 'Olimpiade Sains Nasional')
            ->firstOrFail();
        $level = StudentActivityLevel::query()->where('code', '5')->firstOrFail();
        $rank = StudentActivityRank::query()->where('code', '1')->firstOrFail();
        $docType = StudentActivityDocumentType::query()->where('code', 'SRT')->firstOrFail();
        $lecturers = Employee::query()->withoutUnitScope()->where('is_active', true)->orderBy('id')->limit(2)->get();

        // Missing rank/organizer for 'K' must fail form validation
        Livewire::test(CreateStudentActivity::class)
            ->fillForm([
                'student_id' => $student->getKey(),
                'student_activity_group_id' => $competitionGroup->getKey(),
                'ref_academic_period_id' => $period->getKey(),
                'name' => 'Kompetisi Pemrograman Nasional Uji Validasi',
                'student_activity_level_id' => $level->getKey(),
                'student_activity_rank_id' => null,
                'is_academic' => 1,
                'organizer' => null,
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-03',
                'student_activity_document_type_id' => $docType->getKey(),
                'validation_status' => StudentActivity::VALIDATION_PENDING,
                'show_in_skpi' => false,
            ])
            ->call('create')
            ->assertHasFormErrors(['student_activity_rank_id', 'organizer']);

        // Valid creation with Penanggung Jawab Repeater
        $supervisorsPayload = $lecturers
            ->map(static fn (Employee $emp): array => ['employee_id' => (int) $emp->getKey()])
            ->values()
            ->all();

        Livewire::test(CreateStudentActivity::class)
            ->fillForm([
                'student_id' => $student->getKey(),
                'student_activity_group_id' => $competitionGroup->getKey(),
                'ref_academic_period_id' => $period->getKey(),
                'name' => 'Kompetisi Pemrograman Nasional 2026',
                'name_en' => 'National Programming Competition 2026',
                'student_activity_level_id' => $level->getKey(),
                'student_activity_rank_id' => $rank->getKey(),
                'is_academic' => 1,
                'role_title' => 'Ketua Tim',
                'location' => 'Jakarta',
                'organizer' => 'Asosiasi Perguruan Tinggi Informatika',
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-03',
                'student_activity_document_type_id' => $docType->getKey(),
                'sk_number' => 'SK/999/KMHS/2026',
                'sk_date' => '2026-11-05',
                'validation_status' => StudentActivity::VALIDATION_PENDING,
                'show_in_skpi' => false,
                'supervisors' => $supervisorsPayload,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = StudentActivity::query()
            ->where('name', 'Kompetisi Pemrograman Nasional 2026')
            ->firstOrFail();

        $this->assertSame(StudentActivityType::CODE_COMPETITION, $created->activity_type_code);
        $this->assertSame(35, (int) $created->points);
        $this->assertCount($lecturers->count(), $created->supervisors);

        // View & Edit Livewire mount cleanly
        Livewire::test(ViewStudentActivity::class, ['record' => $created->getKey()])
            ->assertOk()
            ->assertSee('Kompetisi Pemrograman Nasional 2026');

        Livewire::test(EditStudentActivity::class, ['record' => $created->getKey()])
            ->assertOk()
            ->fillForm([
                'role_title' => 'Kapten Tim Utama',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Kapten Tim Utama', $created->fresh()?->role_title);

        // Execute all 4 toolbar Aksi BulkActions
        // 1. Set Valid
        Livewire::test(ListStudentActivities::class)
            ->callTableBulkAction('setValid', [$created])
            ->assertHasNoTableBulkActionErrors();

        $created->refresh();
        $this->assertSame(StudentActivity::VALIDATION_VALID, (int) $created->validation_status);
        $this->assertSame((int) $this->admin->getKey(), (int) $created->validator_user_id);
        $this->assertSame((string) $this->admin->name, (string) $created->validator_name);
        $this->assertNotNull($created->validated_at);

        // 2. Set Belum Divalidasi
        Livewire::test(ListStudentActivities::class)
            ->callTableBulkAction('setUnvalidated', [$created])
            ->assertHasNoTableBulkActionErrors();

        $created->refresh();
        $this->assertSame(StudentActivity::VALIDATION_PENDING, (int) $created->validation_status);
        $this->assertNull($created->validator_user_id);
        $this->assertNull($created->validator_name);
        $this->assertNull($created->validated_at);

        // 3. Set Tampil di SKPI
        Livewire::test(ListStudentActivities::class)
            ->callTableBulkAction('setShowInSkpi', [$created])
            ->assertHasNoTableBulkActionErrors();

        $this->assertTrue((bool) $created->fresh()?->show_in_skpi);

        // 4. Set Tidak Tampil di SKPI
        Livewire::test(ListStudentActivities::class)
            ->callTableBulkAction('setHideInSkpi', [$created])
            ->assertHasNoTableBulkActionErrors();

        $this->assertFalse((bool) $created->fresh()?->show_in_skpi);

        // Download 7-sheet Excel template & verify all 7 exact sheet names + 21 headers
        $response = $this->get('/academic/kemahasiswaan/template-aktivitas-prestasi');
        $response->assertOk();
        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tempPath = tempnam(sys_get_temp_dir(), 'student_act_tpl_').'.xlsx';
        file_put_contents($tempPath, $binary);

        try {
            $spreadsheet = IOFactory::load($tempPath);
            $sheetNames = $spreadsheet->getSheetNames();

            $this->assertSame([
                'Format Isian',
                'Daftar Periode',
                'Daftar Jenis',
                'Daftar Kelompok',
                'Daftar Dokumen Pendukung',
                'Daftar Tingkat Prestasi',
                'Daftar Peringkat',
            ], $sheetNames);

            $formatSheet = $spreadsheet->getSheetByName('Format Isian');
            $this->assertNotNull($formatSheet);
            $this->assertSame(21, \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($formatSheet->getHighestColumn()));

            // Populate 1 synthetic row and run importFromExcel()
            $formatSheet->fromArray([
                [
                    (string) $student->nim,
                    (string) $period->code,
                    StudentActivityType::CODE_COMPETITION,
                    (string) $competitionGroup->getKey(),
                    'Lomba Karya Tulis Ilmiah Impor Excel',
                    'Excel Imported Scientific Writing Contest',
                    '5',
                    '2',
                    '1',
                    'Penulis Pertama',
                    'Bandung',
                    'Forum Ilmiah Mahasiswa Nasional',
                    '2026-11-10',
                    '2026-11-12',
                    'PGM',
                    'SK/IMP/2026',
                    '2026-11-15',
                    '1',
                    '1',
                    'Diimpor melalui template 7 lembar.',
                    'https://example.test/documents/lkti-import',
                ],
            ], null, 'A2');

            $importPath = tempnam(sys_get_temp_dir(), 'student_act_imp_').'.xlsx';
            (new Xlsx($spreadsheet))->save($importPath);
            $spreadsheet->disconnectWorksheets();

            try {
                $importResult = app(StudentActivityService::class)->importFromExcel(
                    $importPath,
                    (int) $this->admin->getKey(),
                    (string) $this->admin->name,
                );

                $this->assertSame(1, $importResult['imported']);
                $this->assertSame(0, $importResult['skipped']);
                $this->assertSame([], $importResult['errors']);

                $this->assertDatabaseHas('student_activities', [
                    'student_id' => $student->getKey(),
                    'name' => 'Lomba Karya Tulis Ilmiah Impor Excel',
                    'activity_type_code' => StudentActivityType::CODE_COMPETITION,
                    'points' => 35,
                    'validation_status' => StudentActivity::VALIDATION_VALID,
                    'show_in_skpi' => 1,
                    'validator_name' => (string) $this->admin->name,
                ]);
            } finally {
                @unlink($importPath);
            }
        } finally {
            @unlink($tempPath);
        }
    }
}
