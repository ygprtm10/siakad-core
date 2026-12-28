<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\StudentActivityValidationPage;
use App\Filament\Academic\Resources\StudentAchievementTypes\StudentAchievementTypeResource;
use App\Filament\Academic\Resources\StudentActivityDocumentTypes\Pages\ListStudentActivityDocumentTypes;
use App\Filament\Academic\Resources\StudentActivityLevels\StudentActivityLevelResource;
use App\Filament\Academic\Resources\StudentActivityRanks\Pages\ListStudentActivityRanks;
use App\Filament\Academic\Resources\StudentActivityRanks\StudentActivityRankResource;
use App\Filament\Academic\Resources\StudentViolationGroups\Pages\ListStudentViolationGroups;
use App\Filament\Academic\Resources\StudentViolations\Pages\CreateStudentViolation;
use App\Filament\Academic\Resources\StudentViolations\Pages\EditStudentViolation;
use App\Filament\Academic\Resources\StudentViolations\Pages\ListStudentViolations;
use App\Filament\Academic\Resources\StudentViolations\Pages\ViewStudentViolation;
use App\Filament\Academic\Resources\StudentViolationSanctions\Pages\ListStudentViolationSanctions;
use App\Filament\Academic\Resources\StudentViolationTypes\Pages\ListStudentViolationTypes;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEducationLevel;
use App\Models\StudentAffairs\StudentAchievementType;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivityDocumentType;
use App\Models\StudentAffairs\StudentActivityLevel;
use App\Models\StudentAffairs\StudentActivityRank;
use App\Models\StudentAffairs\StudentViolation;
use App\Models\StudentAffairs\StudentViolationGroup;
use App\Models\StudentAffairs\StudentViolationSanction;
use App\Models\StudentAffairs\StudentViolationType;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use App\Services\Academic\StudentViolationService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\ActivityValidationAndViolationsSeeder;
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
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering ONLY the 9 new Kemahasiswaan submenus:
 * - Aktivitas (4..8): Validasi Aktivitas, Tingkat Prestasi, Jenis Prestasi,
 *   Peringkat Aktivitas, Jenis Dokumen Pendukung
 * - Pelanggaran (1..4): Jenis Pelanggaran, Kelompok Pelanggaran,
 *   Sanksi Pelanggaran, Daftar Pelanggaran
 */
class ActivityValidationAndViolationsSmokeTest extends TestCase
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
            ActivityValidationAndViolationsSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Kemahasiswaan Validator',
                'username' => 'test_kmhs_validator',
                'email' => 'test_kmhs_validator@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_validasi_aktivitas_loads_student_saves_inline_updates_and_recalculates_points_live(): void
    {
        $this->get('/academic/set-validasiaktivitas')
            ->assertOk()
            ->assertSee('Validasi Aktivitas Mahasiswa')
            ->assertSee('Cari Mahasiswa');

        $studentWithActivities = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $activities = StudentActivity::query()
            ->where('student_id', $studentWithActivities->getKey())
            ->get();

        $this->assertGreaterThanOrEqual(3, $activities->count());

        $pendingActivity = $activities->firstWhere('validation_status', StudentActivity::VALIDATION_PENDING);
        $this->assertInstanceOf(StudentActivity::class, $pendingActivity);

        $initialValidPoints = (int) $activities
            ->where('validation_status', StudentActivity::VALIDATION_VALID)
            ->sum('points');
        $totalPoints = (int) $activities->sum('points');

        // Load student via Livewire search and validate pending activity
        $component = Livewire::test(StudentActivityValidationPage::class)
            ->fillForm(['student_id' => $studentWithActivities->getKey()])
            ->call('searchStudent')
            ->assertSet('selectedStudentId', (int) $studentWithActivities->getKey())
            ->assertSet('validationSummary.total_points', $totalPoints)
            ->assertSet('validationSummary.total_valid_points', $initialValidPoints)
            ->set("rowForms.{$pendingActivity->getKey()}.validation_status", StudentActivity::VALIDATION_VALID)
            ->set("rowForms.{$pendingActivity->getKey()}.show_in_skpi", true)
            ->set("rowForms.{$pendingActivity->getKey()}.notes", 'Divalidasi via halaman Validasi Aktivitas.')
            ->call('saveValidation');

        $expectedNewValidPoints = $initialValidPoints + (int) $pendingActivity->points;

        $component
            ->assertSet('validationSummary.total_points', $totalPoints)
            ->assertSet('validationSummary.total_valid_points', $expectedNewValidPoints);

        $pendingActivity->refresh();
        $this->assertSame(StudentActivity::VALIDATION_VALID, (int) $pendingActivity->validation_status);
        $this->assertTrue((bool) $pendingActivity->show_in_skpi);
        $this->assertSame('Divalidasi via halaman Validasi Aktivitas.', (string) $pendingActivity->notes);
        $this->assertSame((int) $this->admin->getKey(), (int) $pendingActivity->validator_user_id);
        $this->assertSame((string) $this->admin->name, (string) $pendingActivity->validator_name);
        $this->assertNotNull($pendingActivity->validated_at);

        // Also test student with 0 activities renders clean empty state
        $studentWithoutActivities = Student::query()
            ->withoutUnitScope()
            ->whereNotIn('id', StudentActivity::query()->pluck('student_id'))
            ->orderBy('id')
            ->first();

        if ($studentWithoutActivities instanceof Student) {
            Livewire::test(StudentActivityValidationPage::class)
                ->fillForm(['student_id' => $studentWithoutActivities->getKey()])
                ->call('searchStudent')
                ->assertSet('validationSummary.total_points', 0)
                ->assertSet('validationSummary.total_valid_points', 0)
                ->assertSee('-');
        }
    }

    public function test_read_only_neo_feeder_references_tingkat_and_jenis_prestasi(): void
    {
        $this->get('/academic/ms-tingkatprestasimhs')
            ->assertOk()
            ->assertSee('Tingkat Prestasi')
            ->assertSee('Nasional')
            ->assertSee('Internasional');

        $level = StudentActivityLevel::query()->where('code', '5')->firstOrFail();

        $this->assertFalse(StudentActivityLevelResource::canCreate());
        $this->assertFalse(StudentActivityLevelResource::canEdit($level));
        $this->assertFalse(StudentActivityLevelResource::canDelete($level));
        $this->assertFalse(StudentActivityLevelResource::canDeleteAny());

        $this->get('/academic/ms-jenisprestasimhs')
            ->assertOk()
            ->assertSee('Jenis Prestasi')
            ->assertSee('Sains')
            ->assertSee('Seni')
            ->assertSee('Olahraga')
            ->assertSee('Lain-lain');

        $achievementType = StudentAchievementType::query()->findOrFail('1');

        $this->assertFalse(StudentAchievementTypeResource::canCreate());
        $this->assertFalse(StudentAchievementTypeResource::canEdit($achievementType));
        $this->assertFalse(StudentAchievementTypeResource::canDelete($achievementType));
        $this->assertFalse(StudentAchievementTypeResource::canDeleteAny());
    }

    public function test_peringkat_aktivitas_system_default_protection_and_jenis_dokumen_crud(): void
    {
        $this->get('/academic/ms-peringkatmhs')
            ->assertOk()
            ->assertSee('Peringkat')
            ->assertSee('Juara 1')
            ->assertSee('Harapan 1');

        // System default ranks (1, 2, 3) are strictly protected
        foreach (['1', '2', '3'] as $protectedCode) {
            $rank = StudentActivityRank::query()->where('code', $protectedCode)->firstOrFail();
            $this->assertTrue((bool) $rank->is_system_default);
            $this->assertFalse(StudentActivityRankResource::canEdit($rank));
            $this->assertFalse(StudentActivityRankResource::canDelete($rank));

            $blocked = false;
            try {
                app(StudentActivityService::class)->deleteRank($rank);
            } catch (ValidationException) {
                $blocked = true;
            }
            $this->assertTrue($blocked, "Rank {$protectedCode} must be protected from deletion.");
        }

        // Custom rank CRUD via ListStudentActivityRanks modals
        Livewire::test(ListStudentActivityRanks::class)
            ->callAction('create', [
                'code' => '5',
                'name' => 'Harapan 2',
            ])
            ->assertHasNoActionErrors();

        $customRank = StudentActivityRank::query()->where('code', '5')->firstOrFail();
        $this->assertFalse((bool) $customRank->is_system_default);
        $this->assertTrue(StudentActivityRankResource::canEdit($customRank));
        $this->assertTrue(StudentActivityRankResource::canDelete($customRank));

        Livewire::test(ListStudentActivityRanks::class)
            ->callTableAction('edit', $customRank, [
                'code' => '5',
                'name' => 'Harapan 2 Nasional',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Harapan 2 Nasional', $customRank->fresh()?->name);

        Livewire::test(ListStudentActivityRanks::class)
            ->callTableAction('delete', $customRank)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('student_activity_ranks', ['id' => $customRank->getKey()]);

        // Jenis Dokumen Pendukung (ms-jenisdokumenaktivitasmhs) CRUD + delete guard
        $this->get('/academic/ms-jenisdokumenaktivitasmhs')
            ->assertOk()
            ->assertSee('Jenis Dokumen')
            ->assertSee('Daftar Jenis Dokumen Pendukung')
            ->assertSee('Sertifikat');

        // Referenced document type cannot be deleted
        $referencedDocType = StudentActivityDocumentType::query()->where('code', 'SRT')->firstOrFail();
        $blockedDocDelete = false;
        try {
            app(StudentActivityService::class)->deleteDocumentType($referencedDocType);
        } catch (ValidationException) {
            $blockedDocDelete = true;
        }
        $this->assertTrue($blockedDocDelete, 'Document type referenced by activities must be blocked from deletion.');

        // Create, edit, and delete a custom document type (auto-generating code)
        Livewire::test(ListStudentActivityDocumentTypes::class)
            ->callAction('create', [
                'name' => 'Surat Keterangan Panitia',
            ])
            ->assertHasNoActionErrors();

        $customDocType = StudentActivityDocumentType::query()
            ->where('name', 'Surat Keterangan Panitia')
            ->firstOrFail();
        $this->assertNotEmpty($customDocType->code);

        Livewire::test(ListStudentActivityDocumentTypes::class)
            ->callTableAction('edit', $customDocType, [
                'name' => 'Surat Keterangan Resmi Panitia',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Surat Keterangan Resmi Panitia', $customDocType->fresh()?->name);

        Livewire::test(ListStudentActivityDocumentTypes::class)
            ->callTableAction('delete', $customDocType)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('student_activity_document_types', ['id' => $customDocType->getKey()]);
    }

    public function test_pelanggaran_all_four_submenus_routes_cascading_points_and_crud(): void
    {
        $seededViolation = StudentViolation::query()->orderBy('id')->firstOrFail();

        // All 7 routes across all 4 Pelanggaran submenus return HTTP 200
        $this->get('/academic/ms-jenispelanggaran')
            ->assertOk()
            ->assertSee('Jenis Pelanggaran')
            ->assertSee('Pelanggaran Ringan');

        $this->get('/academic/ms-kelompokpelanggaran')
            ->assertOk()
            ->assertSee('Kelompok Pelanggaran')
            ->assertSee('Plagiasi Tugas Kuliah');

        $this->get('/academic/ms-sanksipelanggaran')
            ->assertOk()
            ->assertSee('Sanksi Pelanggaran')
            ->assertSee('Teguran Lisan');

        $this->get('/academic/list-pelanggaranmhs')
            ->assertOk()
            ->assertSee('Pelanggaran Mahasiswa')
            ->assertSee($seededViolation->name);

        $this->get('/academic/list-pelanggaranmhs/tambah')
            ->assertOk()
            ->assertSee('Pelanggaran Mahasiswa');

        $this->get('/academic/list-pelanggaranmhs/'.$seededViolation->getKey())
            ->assertOk()
            ->assertSee($seededViolation->name);

        $this->get('/academic/list-pelanggaranmhs/'.$seededViolation->getKey().'/edit')
            ->assertOk()
            ->assertSee('Pelanggaran Mahasiswa');

        // 1. Create Jenis Pelanggaran via modal
        Livewire::test(ListStudentViolationTypes::class)
            ->callAction('create', [
                'name' => 'Pelanggaran Khusus Akademik',
                'min_point' => 101,
                'max_point' => 150,
            ])
            ->assertHasNoActionErrors();

        $type = StudentViolationType::query()
            ->where('name', 'Pelanggaran Khusus Akademik')
            ->firstOrFail();

        // 2. Create Kelompok Pelanggaran via modal
        $s1Level = RefEducationLevel::query()->where('code', 'S1')->firstOrFail();

        Livewire::test(ListStudentViolationGroups::class)
            ->callAction('create', [
                'student_violation_type_id' => $type->getKey(),
                'education_level_id' => $s1Level->getKey(),
                'name' => 'Manipulasi Presensi Ujian Akhir',
                'points' => 120,
            ])
            ->assertHasNoActionErrors();

        $group = StudentViolationGroup::query()
            ->where('name', 'Manipulasi Presensi Ujian Akhir')
            ->firstOrFail();

        // 3. Create Sanksi Pelanggaran via modal
        Livewire::test(ListStudentViolationSanctions::class)
            ->callAction('create', [
                'student_violation_type_id' => $type->getKey(),
                'name' => 'Pembatalan Mata Kuliah & Skorsing 2 Semester',
            ])
            ->assertHasNoActionErrors();

        $sanction = StudentViolationSanction::query()
            ->where('name', 'Pembatalan Mata Kuliah & Skorsing 2 Semester')
            ->firstOrFail();

        // 4. Create StudentViolation via CreateStudentViolation (reactive points + Valid timestamp)
        $student = Student::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $period = AcademicPeriod::query()->where('is_active', true)->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->firstOrFail();

        Livewire::test(CreateStudentViolation::class)
            ->fillForm([
                'student_id' => $student->getKey(),
                'student_violation_type_id' => $type->getKey(),
                'ref_academic_period_id' => $period->getKey(),
                'name' => 'Titip Absen Ujian Akhir Semester',
                'location' => 'Ruang Ujian 302',
                'violation_date' => '2026-12-01',
                'student_violation_group_id' => $group->getKey(),
                'student_violation_sanction_id' => $sanction->getKey(),
                'is_valid' => true,
            ])
            ->assertFormSet([
                'points' => 120,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = StudentViolation::query()
            ->where('name', 'Titip Absen Ujian Akhir Semester')
            ->firstOrFail();

        $this->assertSame(120, (int) $created->points);
        $this->assertTrue((bool) $created->is_valid);
        $this->assertSame((int) $this->admin->getKey(), (int) $created->validated_by);
        $this->assertNotNull($created->validated_at);

        // Delete guards on referenced Type, Group, and Sanction
        $violationService = app(StudentViolationService::class);
        $this->assertThrows(fn () => $violationService->deleteViolationType($type), ValidationException::class);
        $this->assertThrows(fn () => $violationService->deleteViolationGroup($group), ValidationException::class);
        $this->assertThrows(fn () => $violationService->deleteViolationSanction($sanction), ValidationException::class);

        // View, Edit, and List filter check
        Livewire::test(ViewStudentViolation::class, ['record' => $created->getKey()])
            ->assertOk()
            ->assertSee('Titip Absen Ujian Akhir Semester');

        Livewire::test(EditStudentViolation::class, ['record' => $created->getKey()])
            ->fillForm([
                'location' => 'Ruang Ujian 305 Gedung B',
                'is_valid' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame('Ruang Ujian 305 Gedung B', $created->location);
        $this->assertFalse((bool) $created->is_valid);
        $this->assertNull($created->validated_by);
        $this->assertNull($created->validated_at);

        Livewire::test(ListStudentViolations::class)
            ->filterTable('student_violation_type_id', (string) $type->getKey())
            ->assertCanSeeTableRecords([$created])
            ->assertCanNotSeeTableRecords([$seededViolation]);

        // Clean delete cascade in reverse order
        $violationService->deleteViolation($created);
        $this->assertDatabaseMissing('student_violations', ['id' => $created->getKey()]);

        $violationService->deleteViolationSanction($sanction);
        $violationService->deleteViolationGroup($group);
        $violationService->deleteViolationType($type);

        $this->assertDatabaseMissing('student_violation_types', ['id' => $type->getKey()]);
    }
}
