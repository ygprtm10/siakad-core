<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisExamRequirementsAndSchedules;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisStageComposition;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisStageGrades;
use App\Filament\Academic\Resources\FinalTheses\Pages\ViewFinalThesisScoreHistory;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisExam;
use App\Models\Academic\FinalThesisExamRequirement;
use App\Models\Academic\FinalThesisRequirementCheck;
use App\Models\Academic\FinalThesisStageComposition;
use App\Models\Academic\FinalThesisStageScore;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\Reference\RefClassroom;
use App\Models\User;
use App\Services\Academic\FinalThesisExamAndGradeService;
use App\Services\Academic\RoomMonitoringService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisExamAndGradeSeeder;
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
 * Targeted single-file smoke test covering strictly:
 * 1. Syarat & Jadwal Ujian (16 requirements, checkbox validation auto-stamping validated_at,
 *    creating a FinalThesisExam schedule, and RoomMonitoringService Ujian TA timeline integration)
 * 2. Nilai per Tahap (view/edit direct & component scores, Reset Komposisi & Kosongkan Komposisi
 *    confirmation modals without modifying KRS grades)
 * 3. Riwayat Nilai (empty state '-- Belum ada ujian --' & populated exam attempt snapshot)
 * 4. Komposisi Nilai (view/edit role weights, portions, and native Filament 5 Repeater components)
 */
class FinalThesisExamAndStageGradesSmokeTest extends TestCase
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
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_ft_exam_grade_admin',
                'email' => 'test_ft_exam_grade_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_syarat_jadwal_ujian_validates_requirements_creates_exam_and_feeds_monitoring_ruang(): void
    {
        /** @var FinalThesis $firstThesis */
        $firstThesis = FinalThesis::query()->orderBy('id')->firstOrFail();

        $requirements = FinalThesisExamRequirement::query()
            ->where('stage_name', FinalThesisExamAndGradeService::DEFAULT_EXAM_STAGE_NAME)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(16, $requirements);

        // 1. Page returns 200, renders all 16 requirements & unmet requirements warning
        $response = $this->get("/academic/list-ta/{$firstThesis->getKey()}/syarat-jadwal-ujian")
            ->assertOk()
            ->assertSee('Syarat &amp; Jadwal Ujian', false)
            ->assertSee('Sidang Skripsi')
            ->assertSee('Tugas akhir ini belum memenuhi semua syarat yang ditentukan. Silakan lengkapi syarat tahap sebelumnya.');

        foreach ($requirements as $req) {
            $response->assertSee($req->name);
        }

        // 2. Validate first requirement via Livewire and confirm validated_at is auto-stamped today
        /** @var FinalThesisExamRequirement $firstReq */
        $firstReq = $requirements->first();
        $today = today()->toDateString();

        Livewire::test(ManageFinalThesisExamRequirementsAndSchedules::class, ['record' => $firstThesis->getKey()])
            ->set("checks.{$firstReq->getKey()}.is_validated", true)
            ->call('saveRequirements')
            ->assertHasNoErrors();

        /** @var FinalThesisRequirementCheck $savedCheck */
        $savedCheck = FinalThesisRequirementCheck::query()
            ->where('final_thesis_id', $firstThesis->getKey())
            ->where('final_thesis_exam_requirement_id', $firstReq->getKey())
            ->firstOrFail();

        $this->assertTrue((bool) $savedCheck->is_validated);
        $this->assertSame($today, $savedCheck->validated_at?->toDateString());

        // 3. Create an offline FinalThesisExam via + Tambah Jadwal modal
        $examiners = Lecturer::query()->withoutUnitScope()->orderBy('id')->take(2)->pluck('id')->all();
        /** @var RefClassroom $room */
        $room = RefClassroom::query()->where('is_active', true)->orderBy('code')->firstOrFail();
        $examDate = now()->addDay()->toDateString();

        Livewire::test(ManageFinalThesisExamRequirementsAndSchedules::class, ['record' => $firstThesis->getKey()])
            ->callTableAction('createExam', data: [
                'stage_name' => FinalThesisExamAndGradeService::DEFAULT_EXAM_STAGE_NAME,
                'is_retake' => false,
                'examiner_1_id' => (int) $examiners[0],
                'examiner_2_id' => isset($examiners[1]) ? (int) $examiners[1] : null,
                'room_type' => FinalThesisExam::ROOM_TYPE_OFFLINE,
                'exam_date' => $examDate,
                'room_id' => (int) $room->getKey(),
                'start_time' => '13:00',
                'end_time' => '14:30',
                'examiner_note_1' => 'Lengkapi evaluasi hasil pengujian pada Bab IV.',
            ])
            ->assertHasNoTableActionErrors();

        /** @var FinalThesisExam $createdExam */
        $createdExam = FinalThesisExam::query()
            ->where('final_thesis_id', $firstThesis->getKey())
            ->whereDate('exam_date', $examDate)
            ->firstOrFail();

        $this->assertSame('13:00', (string) $createdExam->start_time);
        $this->assertSame((int) $room->getKey(), (int) $createdExam->room_id);

        // 4. Confirm RoomMonitoringService includes the offline TA exam as a green thesis_exam (Ujian TA) block
        $timeline = app(RoomMonitoringService::class)->buildMonitoringTimeline([
            'date' => $examDate,
            'activity_types' => [RoomMonitoringService::TYPE_THESIS_EXAM],
        ]);

        $matchingEvent = null;
        foreach ($timeline['rooms'] as $roomRow) {
            foreach ($roomRow['events'] as $event) {
                if (($event['id'] ?? '') === 'final-thesis-exam-'.$createdExam->getKey()) {
                    $matchingEvent = $event;
                    break 2;
                }
            }
        }

        $this->assertNotNull($matchingEvent, 'Expected offline FinalThesisExam to appear in Monitoring Ruang timeline.');
        $this->assertSame(RoomMonitoringService::TYPE_THESIS_EXAM, $matchingEvent['type']);
        $this->assertSame(RoomMonitoringService::COLOR_THESIS_EXAM, $matchingEvent['color']);
        $this->assertStringContainsString("/academic/list-ta/{$firstThesis->getKey()}/syarat-jadwal-ujian", (string) $matchingEvent['url']);
    }

    public function test_nilai_per_tahap_edit_scores_reset_and_clear_composition(): void
    {
        /** @var FinalThesis $firstThesis */
        $firstThesis = FinalThesis::query()->orderBy('id')->firstOrFail();
        $firstAdvisorId = (int) $firstThesis->advisors()->orderBy('sort_order')->value('employee_id');
        $this->assertGreaterThan(0, $firstAdvisorId);

        // 1. View mode renders cleanly with fallback notice & empty exam callout
        $this->get("/academic/list-ta/{$firstThesis->getKey()}/nilai-per-tahap")
            ->assertOk()
            ->assertSee('Nilai per Tahap')
            ->assertSee('Ujian Terakhir')
            ->assertSee('Dosen Pembimbing')
            ->assertSee('Dosen Penguji')
            ->assertSee('Belum terdapat jadwal ujian pada tahap ini.')
            ->assertSee('Rincian Perhitungan');

        // 2. Edit direct score (no components yet) and save
        Livewire::test(ManageFinalThesisStageGrades::class, ['record' => $firstThesis->getKey()])
            ->call('startEditing')
            ->set("supervisorInputs.{$firstAdvisorId}.direct", '88.50')
            ->call('saveScores')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('final_thesis_stage_scores', [
            'final_thesis_id' => $firstThesis->getKey(),
            'stage_key' => FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM,
            'scorer_role' => FinalThesisStageScore::ROLE_SUPERVISOR,
            'employee_id' => $firstAdvisorId,
            'component_key' => FinalThesisStageScore::COMPONENT_KEY_DIRECT,
            'score' => 88.50,
        ]);

        // 3. Execute Reset Komposisi -> populates default role weights & components cleanly
        Livewire::test(ManageFinalThesisStageGrades::class, ['record' => $firstThesis->getKey()])
            ->callAction('resetComposition')
            ->assertHasNoActionErrors();

        /** @var FinalThesisStageComposition $resetComp */
        $resetComp = FinalThesisStageComposition::query()
            ->where('final_thesis_id', $firstThesis->getKey())
            ->where('stage_key', FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM)
            ->firstOrFail();

        $this->assertSame(100.00, (float) $resetComp->supervisor_role_weight);
        $this->assertNotEmpty((array) $resetComp->supervisor_components);

        // Save component scores after reset
        $firstCompKey = 'elem_'.(int) $resetComp->supervisor_components[0]['element_id'];
        Livewire::test(ManageFinalThesisStageGrades::class, ['record' => $firstThesis->getKey()])
            ->call('startEditing')
            ->set("supervisorInputs.{$firstAdvisorId}.{$firstCompKey}", '90.00')
            ->call('saveScores')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('final_thesis_stage_scores', [
            'final_thesis_id' => $firstThesis->getKey(),
            'scorer_role' => FinalThesisStageScore::ROLE_SUPERVISOR,
            'employee_id' => $firstAdvisorId,
            'component_key' => $firstCompKey,
            'score' => 90.00,
        ]);

        // 4. Execute Kosongkan Komposisi -> zeroes role weights & empties components
        Livewire::test(ManageFinalThesisStageGrades::class, ['record' => $firstThesis->getKey()])
            ->callAction('clearComposition')
            ->assertHasNoActionErrors();

        $resetComp->refresh();
        $this->assertSame(0.00, (float) $resetComp->supervisor_role_weight);
        $this->assertSame(0.00, (float) $resetComp->examiner_role_weight);
        $this->assertSame([], (array) $resetComp->supervisor_components);
    }

    public function test_riwayat_nilai_handles_empty_and_populated_exam_history(): void
    {
        /** @var FinalThesis $firstThesis */
        $firstThesis = FinalThesis::query()->orderBy('id')->firstOrFail();
        /** @var FinalThesis $secondThesis */
        $secondThesis = FinalThesis::query()->orderBy('id')->skip(1)->firstOrFail();

        // 1. Empty thesis shows -- Belum ada ujian -- and warning callouts
        $this->get("/academic/list-ta/{$firstThesis->getKey()}/nilai-per-tahap/riwayat-nilai")
            ->assertOk()
            ->assertSee('Riwayat Nilai')
            ->assertSee('Belum terdapat jadwal ujian pada tahap ini')
            ->assertSee('Untuk melihat riwayat nilai yang sudah ada, pilih riwayat melalui dropdown di atas.');

        // 2. Populated 2nd thesis allows selecting seeded exam attempt and renders score snapshot & notes
        /** @var FinalThesisExam $seededExam */
        $seededExam = FinalThesisExam::query()
            ->where('final_thesis_id', $secondThesis->getKey())
            ->firstOrFail();

        $this->get("/academic/list-ta/{$secondThesis->getKey()}/nilai-per-tahap/riwayat-nilai")
            ->assertOk()
            ->assertSee('Riwayat Nilai');

        Livewire::test(ViewFinalThesisScoreHistory::class, ['record' => $secondThesis->getKey()])
            ->fillForm([
                'selected_exam_id' => (int) $seededExam->getKey(),
            ])
            ->assertSee('Snapshot Nilai Penguji')
            ->assertSee('Perjelas analisis komparasi metrik presisi dan recall pada Bab IV.');
    }

    public function test_komposisi_nilai_edits_role_weights_and_native_repeater_components(): void
    {
        /** @var FinalThesis $firstThesis */
        $firstThesis = FinalThesis::query()->orderBy('id')->firstOrFail();

        $elements = ThesisProposalGradeElement::query()
            ->orderBy('sort_order')
            ->take(2)
            ->get()
            ->values();

        $this->assertCount(2, $elements);

        // 1. View mode renders 200 with empty component state ("Belum ada data" / "Belum diisi")
        $this->get("/academic/list-ta/{$firstThesis->getKey()}/nilai-per-tahap/komposisi-nilai")
            ->assertOk()
            ->assertSee('Komposisi Nilai')
            ->assertSee('Komposisi &amp; Bobot Penilai', false)
            ->assertSee('Komposisi &amp; Bobot Komponen Penilaian Pembimbing', false)
            ->assertSee('Belum ada data');

        // 2. Enter Ubah Data, update role weight & Repeater components, and save cleanly
        Livewire::test(ManageFinalThesisStageComposition::class, ['record' => $firstThesis->getKey()])
            ->call('startEditing')
            ->set('supervisorRoleWeight', '100.00')
            ->fillForm([
                'supervisor_components' => [
                    [
                        'element_id' => (int) $elements->get(0)->getKey(),
                        'weight' => '45.00',
                    ],
                    [
                        'element_id' => (int) $elements->get(1)->getKey(),
                        'weight' => '55.00',
                    ],
                ],
            ])
            ->call('saveComposition')
            ->assertHasNoErrors();

        /** @var FinalThesisStageComposition $saved */
        $saved = FinalThesisStageComposition::query()
            ->where('final_thesis_id', $firstThesis->getKey())
            ->where('stage_key', FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM)
            ->firstOrFail();

        $this->assertSame(100.00, (float) $saved->supervisor_role_weight);
        $this->assertCount(2, (array) $saved->supervisor_components);
        $this->assertSame(45.00, (float) $saved->supervisor_components[0]['weight']);
        $this->assertSame(55.00, (float) $saved->supervisor_components[1]['weight']);
    }
}
