<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisFinalGrades;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\CreateFinalThesisStageRule;
use App\Filament\Academic\Resources\FinalThesisStageRules\Pages\ViewFinalThesisStageRule;
use App\Filament\Academic\Resources\FinalThesisStages\Pages\ManageFinalThesisStages;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisStage;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Models\Academic\FinalThesisStageRuleRequirement;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\FinalThesisService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisExamAndGradeSeeder;
use Database\Seeders\FinalThesisFinalGradeAndRulesSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalClosureSeeder;
use Database\Seeders\ThesisProposalGradesAndRulesSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\ThesisProposalSubnavSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering strictly the 3 deliverables:
 * 1. Nilai Akhir (ManageFinalThesisFinalGrades + class-lock guard + TA-lock audit trail + rep-nilaita)
 * 2. Tahap Tugas Akhir (FinalThesisStageResource CRUD at /academic/ms-reftahapskripsi)
 * 3. Aturan Tahap dan Syarat Ujian TA (FinalThesisStageRuleResource list/create/edit Table Repeater,
 *    Detail Tahap, and Tambah Syarat modal supporting all 4 Tipe Syarat).
 */
class FinalThesisFinalGradesAndRulesSmokeTest extends TestCase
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
            StudentSeeder::class,
            ThesisProposalSeeder::class,
            ThesisProposalSubnavSeeder::class,
            ThesisProposalGradesAndRulesSeeder::class,
            ThesisProposalClosureSeeder::class,
            FinalThesisSeeder::class,
            FinalThesisExamAndGradeSeeder::class,
            FinalThesisFinalGradeAndRulesSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_ft_final_rules_admin',
                'email' => 'test_ft_final_rules_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_nilai_akhir_page_enforces_class_lock_syncs_unlocked_score_and_renders_rep_nilaita(): void
    {
        /** @var FinalThesis $thesis */
        $thesis = FinalThesis::query()->with('student')->orderBy('id')->firstOrFail();

        $this->get("/academic/list-ta/{$thesis->getKey()}/nilai-akhir")
            ->assertOk()
            ->assertSee('Nilai Akhir')
            ->assertSee('Nilai Komponen')
            ->assertSee('Nilai Mata Kuliah')
            ->assertSee('Dikunci dari kelas oleh : Staf Akademik Contoh')
            ->assertSee('Mata kuliah yang ditampilkan pada tabel di atas adalah mata kuliah berjenis Skripsi.');

        $classLockedEnrollment = LectureClassEnrollment::query()
            ->where('student_id', $thesis->student_id)
            ->where('grade_lock_source', LectureClassEnrollment::LOCK_SOURCE_CLASS)
            ->firstOrFail();

        $unlockedEnrollment = LectureClassEnrollment::query()
            ->where('student_id', $thesis->student_id)
            ->whereNull('grade_lock_source')
            ->firstOrFail();

        Livewire::test(ManageFinalThesisFinalGrades::class, ['record' => $thesis->getKey()])
            ->assertOk()
            ->callAction('editData')
            ->assertSet('isEditing', true)
            // Attempt to tamper with class-locked row AND update unlocked row
            ->set("courseInputs.{$classLockedEnrollment->getKey()}.score", '99.00')
            ->set("courseInputs.{$classLockedEnrollment->getKey()}.is_locked", false)
            ->set("courseInputs.{$unlockedEnrollment->getKey()}.score", '88.50')
            ->set("courseInputs.{$unlockedEnrollment->getKey()}.is_locked", true)
            ->call('saveFinalGrades')
            ->assertHasNoErrors()
            ->assertSet('isEditing', false);

        // Class-locked row MUST remain strictly untouched
        $classLockedEnrollment->refresh();
        $this->assertEquals('10.00', number_format((float) $classLockedEnrollment->final_score, 2, '.', ''));
        $this->assertSame(LectureClassEnrollment::LOCK_SOURCE_CLASS, $classLockedEnrollment->grade_lock_source);
        $this->assertSame('Staf Akademik Contoh', $classLockedEnrollment->grade_locked_by_name);

        // Unlocked row MUST update score, grade_letter, passed flag, and TA-lock audit trail
        $unlockedEnrollment->refresh();
        $this->assertEquals('88.50', number_format((float) $unlockedEnrollment->final_score, 2, '.', ''));
        $this->assertSame('A', $unlockedEnrollment->grade_letter);
        $this->assertTrue((bool) $unlockedEnrollment->is_passed);
        $this->assertTrue((bool) $unlockedEnrollment->is_grade_locked_override);
        $this->assertSame(LectureClassEnrollment::LOCK_SOURCE_FINAL_THESIS, $unlockedEnrollment->grade_lock_source);
        $this->assertSame((int) $this->admin->getKey(), (int) $unlockedEnrollment->grade_locked_by);
        $this->assertSame((string) $this->admin->name, (string) $unlockedEnrollment->grade_locked_by_name);

        // FinalThesis summary score & grade_letter MUST sync
        $thesis->refresh();
        $this->assertEquals('88.50', number_format((float) $thesis->final_score, 2, '.', ''));
        $this->assertSame('A', $thesis->grade_letter);

        // Printable A4 rep-nilaita MUST return 200 with valid panel: 'academic' back link
        $this->get("/academic/rep-nilaita/{$thesis->getKey()}")
            ->assertOk()
            ->assertSee('LAPORAN NILAI TUGAS AKHIR')
            ->assertSee('Dikunci dari kelas oleh : Staf Akademik Contoh')
            ->assertSee('Dikunci dari tugas akhir oleh : '.$this->admin->name)
            ->assertSee("/academic/list-ta/{$thesis->getKey()}/nilai-akhir");
    }

    public function test_tahap_tugas_akhir_resource_crud_works_cleanly(): void
    {
        $this->get('/academic/ms-reftahapskripsi')
            ->assertOk()
            ->assertSee('Tahap Skripsi')
            ->assertSee('Pengerjaan Skripsi')
            ->assertSee('Sidang Skripsi');

        Livewire::test(ManageFinalThesisStages::class)
            ->assertOk()
            ->callAction('create', [
                'name' => 'Seminar Hasil Khusus',
            ])
            ->assertHasNoActionErrors();

        /** @var FinalThesisStage $created */
        $created = FinalThesisStage::query()->where('name', 'Seminar Hasil Khusus')->firstOrFail();

        Livewire::test(ManageFinalThesisStages::class)
            ->callTableAction('edit', $created, [
                'name' => 'Seminar Hasil Diperbarui',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('final_thesis_stages', [
            'id' => $created->getKey(),
            'name' => 'Seminar Hasil Diperbarui',
        ]);

        Livewire::test(ManageFinalThesisStages::class)
            ->callTableAction('delete', $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('final_thesis_stages', [
            'id' => $created->getKey(),
        ]);
    }

    public function test_aturan_tahap_dan_syarat_ujian_ta_crud_table_repeater_and_four_requirement_types(): void
    {
        /** @var FinalThesisStageRule $seededRule */
        $seededRule = FinalThesisStageRule::query()->orderBy('id')->firstOrFail();

        $this->get('/academic/ms-syaratskripsi')
            ->assertOk()
            ->assertSee('Pengaturan Tahap dan Syarat Ujian');

        $this->get('/academic/ms-syaratskripsi/tambah')
            ->assertOk()
            ->assertSee('Data Syarat Skripsi')
            ->assertSee('Daftar Tahapan');

        $this->get("/academic/ms-syaratskripsi/{$seededRule->getKey()}")
            ->assertOk()
            ->assertSee('Detail Tahap')
            ->assertSee('Total Persentase Belum 100%');

        $this->get("/academic/ms-syaratskripsi/{$seededRule->getKey()}/edit")
            ->assertOk()
            ->assertSee('Daftar Tahapan');

        // Create a new rule via CreateFinalThesisStageRule with Filament 5 Table Repeater stages
        $pengerjaan = FinalThesisStage::query()->where('name', 'Pengerjaan Skripsi')->firstOrFail();
        $sidang = FinalThesisStage::query()->where('name', 'Sidang Skripsi')->firstOrFail();
        $period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        $universityKey = app(FinalThesisService::class)->resolveDefaultUnitKey();

        Livewire::test(CreateFinalThesisStageRule::class)
            ->fillForm([
                'unit_key' => $universityKey,
                'effective_period_id' => (int) $period->getKey(),
                'thesis_type' => FinalThesis::TYPE_TESIS,
                'stages' => [
                    [
                        'final_thesis_stage_id' => (int) $pengerjaan->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITHOUT_EXAM,
                        'weight' => 25,
                    ],
                    [
                        'final_thesis_stage_id' => (int) $sidang->getKey(),
                        'stage_type' => FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM,
                        'weight' => 60,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        /** @var FinalThesisStageRule $createdRule */
        $createdRule = FinalThesisStageRule::query()
            ->where('unit_key', $universityKey)
            ->where('thesis_type', FinalThesis::TYPE_TESIS)
            ->where('effective_period_id', (int) $period->getKey())
            ->firstOrFail();

        $this->assertSame(2, (int) $createdRule->stage_count);
        $this->assertEquals('60.00', number_format((float) $createdRule->total_weight, 2, '.', ''));

        /** @var FinalThesisStageRuleItem $withoutExamItem */
        $withoutExamItem = $createdRule->items()
            ->where('final_thesis_stage_id', (int) $pengerjaan->getKey())
            ->firstOrFail();
        $this->assertNull($withoutExamItem->weight);

        /** @var FinalThesisStageRuleItem $withExamItem */
        $withExamItem = $createdRule->items()
            ->where('final_thesis_stage_id', (int) $sidang->getKey())
            ->firstOrFail();
        $this->assertEquals('60.00', number_format((float) $withExamItem->weight, 2, '.', ''));

        // Open Detail Tahap and save Tambah Syarat modal testing all 4 Tipe Syarat
        Livewire::test(ViewFinalThesisStageRule::class, ['record' => $createdRule->getKey()])
            ->assertOk()
            ->assertSee('Total Persentase Belum 100%')
            ->callAction('manageRequirements', [
                'requirements' => [
                    [
                        'name' => 'Hardcopy Naskah',
                        'description' => 'Diserahkan ke prodi',
                        'requirement_type' => FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD,
                        'required_quantity' => 2,
                        'is_active' => 1,
                    ],
                    [
                        'name' => 'Frekuensi Bimbingan Minimal',
                        'description' => 'Disetujui pembimbing',
                        'requirement_type' => FinalThesisStageRuleRequirement::TYPE_SUPERVISION,
                        'required_quantity' => 8,
                        'is_active' => 1,
                    ],
                    [
                        'name' => 'Draf PDF',
                        'description' => 'Unggah berkas PDF',
                        'requirement_type' => FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE,
                        'required_quantity' => 5,
                        'is_active' => 1,
                    ],
                    [
                        'name' => 'Tautan Video Presentasi',
                        'description' => 'Link presentasi daring',
                        'requirement_type' => FinalThesisStageRuleRequirement::TYPE_LINK,
                        'required_quantity' => 3,
                        'is_active' => 1,
                    ],
                ],
            ], ['itemId' => (int) $withExamItem->getKey()])
            ->assertHasNoActionErrors();

        $savedReqs = $withExamItem->requirements()->get()->keyBy('requirement_type');
        $this->assertCount(4, $savedReqs);
        $this->assertSame(2, $savedReqs->get(FinalThesisStageRuleRequirement::TYPE_NO_UPLOAD)?->required_quantity);
        $this->assertSame(8, $savedReqs->get(FinalThesisStageRuleRequirement::TYPE_SUPERVISION)?->required_quantity);
        $this->assertNull($savedReqs->get(FinalThesisStageRuleRequirement::TYPE_UPLOAD_FILE)?->required_quantity);
        $this->assertNull($savedReqs->get(FinalThesisStageRuleRequirement::TYPE_LINK)?->required_quantity);
    }
}
