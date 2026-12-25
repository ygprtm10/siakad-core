<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\ThesisProposals\Pages\CreateThesisProposalExam;
use App\Filament\Academic\Resources\ThesisProposals\Pages\CreateThesisProposalSupervision;
use App\Filament\Academic\Resources\ThesisProposals\Pages\EditThesisProposalExam;
use App\Filament\Academic\Resources\ThesisProposals\Pages\EditThesisProposalSupervision;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalConsultations;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalExams;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalRequirements;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalSupervisions;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalConsultationMessage;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalExamRequirement;
use App\Models\Academic\ThesisProposalRequirementCheck;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalSupervision;
use App\Models\Reference\RefClassroom;
use App\Models\User;
use App\Services\Academic\RoomMonitoringService;
use App\Services\Academic\ThesisProposalService;
use App\Services\Academic\ThesisProposalWorkflowService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\ThesisProposalSubnavSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for the 4 ThesisProposalResource sub-navigation pages:
 * 1. Bimbingan Proposal (list, add, view, edit, delete)
 * 2. Rekap Percakapan Bimbingan (empty banner, populated thread, post message, A4 print single & all)
 * 3. Syarat Ujian (8 Sidang Proposal requirements, save validation auto-stamping validated_at)
 * 4. Jadwal Ujian (list, add, edit, unmet-requirements banner, Rekap Catatan modal, Monitoring Ruang hook)
 */
class ThesisProposalSubnavSmokeTest extends TestCase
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
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_academic_admin',
                'email' => 'test_academic_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_bimbingan_proposal_routes_and_crud_work_cleanly(): void
    {
        $proposals = ThesisProposal::query()->orderBy('id')->take(2)->get()->values();
        /** @var ThesisProposal $emptyProposal */
        $emptyProposal = $proposals->get(0);
        /** @var ThesisProposal $seededProposal */
        $seededProposal = $proposals->get(1);

        /** @var ThesisProposalSupervision $seededSupervision */
        $seededSupervision = $seededProposal->supervisions()->firstOrFail();

        // 1. All 4 Bimbingan Proposal routes return 200
        $this->get('/academic/list-pengajuanta/'.$emptyProposal->getKey().'/bimbingan-proposal')
            ->assertOk()
            ->assertSee('Bimbingan Proposal')
            ->assertSee('Data bimbingan proposal mahasiswa belum dimasukkan');

        $this->get('/academic/list-pengajuanta/'.$emptyProposal->getKey().'/bimbingan-proposal/tambah')
            ->assertOk()
            ->assertSee('Bimbingan Ke')
            ->assertSee('File Pendukung');

        $this->get('/academic/list-pengajuanta/'.$seededProposal->getKey().'/bimbingan-proposal/'.$seededSupervision->getKey())
            ->assertOk()
            ->assertSee((string) $seededSupervision->topic);

        $this->get('/academic/list-pengajuanta/'.$seededProposal->getKey().'/bimbingan-proposal/'.$seededSupervision->getKey().'/edit')
            ->assertOk()
            ->assertSee('File Pendukung');

        // 2. Create a supervision with supporting link on emptyProposal
        /** @var Lecturer $lecturer */
        $lecturer = Lecturer::query()->withoutUnitScope()->orderBy('id')->firstOrFail();

        Livewire::test(CreateThesisProposalSupervision::class, ['record' => $emptyProposal->getKey()])
            ->fillForm([
                'supervision_number' => 1,
                'employee_id' => (int) $lecturer->getKey(),
                'supervision_date' => '2026-12-20',
                'topic' => 'Diskusi Kerangka Teori Proposal',
                'is_approved' => true,
                'discussion' => 'Pembahasan literatur utama dan batasan penelitian.',
                'supporting_links' => [
                    ['url' => 'https://docs.siakadcloud.test/bab-1'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        /** @var ThesisProposalSupervision $created */
        $created = $emptyProposal->supervisions()->where('topic', 'Diskusi Kerangka Teori Proposal')->firstOrFail();
        $this->assertTrue((bool) $created->is_approved);
        $this->assertNotNull($created->approved_at);
        $this->assertSame(['https://docs.siakadcloud.test/bab-1'], $created->supporting_links);

        // 3. Edit supervision
        Livewire::test(EditThesisProposalSupervision::class, [
            'record' => $emptyProposal->getKey(),
            'supervision' => $created->getKey(),
        ])
            ->fillForm([
                'topic' => 'Diskusi Kerangka Teori Revisi',
                'is_approved' => false,
                'supporting_links' => [
                    ['url' => 'https://docs.siakadcloud.test/bab-1-revisi'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $created->refresh();
        $this->assertSame('Diskusi Kerangka Teori Revisi', (string) $created->topic);
        $this->assertFalse((bool) $created->is_approved);
        $this->assertNull($created->approved_at);
        $this->assertSame(['https://docs.siakadcloud.test/bab-1-revisi'], $created->supporting_links);

        // 4. Delete supervision via table action
        Livewire::test(ManageThesisProposalSupervisions::class, ['record' => $emptyProposal->getKey()])
            ->assertCanSeeTableRecords([$created])
            ->callTableAction('delete', $created)
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $this->assertDatabaseMissing('thesis_proposal_supervisions', ['id' => $created->getKey()]);
    }

    public function test_rekap_percakapan_bimbingan_empty_populated_post_and_print_routes(): void
    {
        $proposals = ThesisProposal::query()->orderBy('id')->take(2)->get()->values();
        /** @var ThesisProposal $emptyProposal */
        $emptyProposal = $proposals->get(0);
        /** @var ThesisProposal $seededProposal */
        $seededProposal = $proposals->get(1);

        /** @var ThesisProposalSupervision $seededSupervision */
        $seededSupervision = $seededProposal->supervisions()->orderBy('supervision_number')->firstOrFail();

        // 1. Empty state banner on 1st proposal
        $this->get('/academic/list-pengajuanta/'.$emptyProposal->getKey().'/rekap-percakapan-bimbingan')
            ->assertOk()
            ->assertSee('Proposal ini belum memiliki data bimbingan');

        // 2. Populated state on 2nd proposal
        $this->get('/academic/list-pengajuanta/'.$seededProposal->getKey().'/rekap-percakapan-bimbingan')
            ->assertOk()
            ->assertSee('Rekap Percakapan Bimbingan')
            ->assertSee((string) $seededSupervision->topic);

        // 3. Post a new consultation message cleanly
        Livewire::test(ManageThesisProposalConsultations::class, ['record' => $seededProposal->getKey()])
            ->fillForm([
                'sender_role' => ThesisProposalConsultationMessage::ROLE_LECTURER,
                'message' => 'Silakan lanjutkan penyusunan instrumen pengujian untuk seminar proposal.',
            ], 'messageForm')
            ->call('sendMessage')
            ->assertHasNoFormErrors([], 'messageForm')
            ->assertNotified();

        $this->assertDatabaseHas('thesis_proposal_consultation_messages', [
            'thesis_proposal_supervision_id' => $seededSupervision->getKey(),
            'sender_role' => ThesisProposalConsultationMessage::ROLE_LECTURER,
            'message' => 'Silakan lanjutkan penyusunan instrumen pengujian untuk seminar proposal.',
        ]);

        // 4. Both printable A4 consultation reports return 200 with panel: 'academic' verified
        $singlePrint = $this->get('/academic/rep-bimbingan-proposal/'.$seededProposal->getKey().'?supervision_id='.$seededSupervision->getKey());
        $singlePrint->assertOk();
        $singlePrint->assertSee('REKAP PERCAKAPAN BIMBINGAN PROPOSAL TUGAS AKHIR');
        $singlePrint->assertSee('Bimbingan Ke-'.$seededSupervision->supervision_number);
        $singlePrint->assertSee('/academic/list-pengajuanta/'.$seededProposal->getKey().'/rekap-percakapan-bimbingan');

        $allPrint = $this->get('/academic/rep-bimbingan-proposal/'.$seededProposal->getKey());
        $allPrint->assertOk();
        $allPrint->assertSee('REKAP PERCAKAPAN BIMBINGAN PROPOSAL TUGAS AKHIR');
        $allPrint->assertSee('Semua Bimbingan');
        $allPrint->assertSee('Tinjauan Pustaka dan Metodologi Pengujian');
    }

    public function test_syarat_ujian_renders_8_items_and_autostamps_validated_at(): void
    {
        /** @var ThesisProposal $proposal */
        $proposal = ThesisProposal::query()->orderBy('id')->firstOrFail();

        $response = $this->get('/academic/list-pengajuanta/'.$proposal->getKey().'/syarat-ujian');
        $response->assertOk();
        $response->assertSee('Syarat Ujian Proposal');
        $response->assertSee('Pengecekan Syarat Ujian Proposal');
        $response->assertSee('Sidang Proposal');
        $response->assertSee('Draf Proposal (yang sudah di setujui dosen Pembimbing)');
        $response->assertSee('Kartu Bimbingan Proposal Skripsi');
        $response->assertSee('minimal 5 kali bimbingan');
        $response->assertSee('Transkrip Nilai Sementara');

        $requirements = ThesisProposalExamRequirement::query()->orderBy('sort_order')->get();
        $this->assertCount(8, $requirements);

        /** @var ThesisProposalExamRequirement $firstReq */
        $firstReq = $requirements->first();

        // Validate first requirement and confirm validated_at is auto-stamped
        Livewire::test(ManageThesisProposalRequirements::class, ['record' => $proposal->getKey()])
            ->set('checks.'.$firstReq->getKey().'.is_validated', true)
            ->call('save')
            ->assertNotified();

        /** @var ThesisProposalRequirementCheck $check */
        $check = ThesisProposalRequirementCheck::query()
            ->where('thesis_proposal_id', $proposal->getKey())
            ->where('thesis_proposal_exam_requirement_id', $firstReq->getKey())
            ->firstOrFail();

        $this->assertTrue((bool) $check->is_validated);
        $this->assertSame(now()->toDateString(), $check->validated_at?->toDateString());

        // Uncheck first requirement and confirm validated_at is cleared
        Livewire::test(ManageThesisProposalRequirements::class, ['record' => $proposal->getKey()])
            ->set('checks.'.$firstReq->getKey().'.is_validated', false)
            ->call('save')
            ->assertNotified();

        $check->refresh();
        $this->assertFalse((bool) $check->is_validated);
        $this->assertNull($check->validated_at);
    }

    public function test_jadwal_ujian_warning_banner_crud_notes_recap_and_room_monitoring(): void
    {
        $proposals = ThesisProposal::query()->orderBy('id')->take(2)->get()->values();
        /** @var ThesisProposal $proposal */
        $proposal = $proposals->get(0);
        /** @var ThesisProposal $seededProposal */
        $seededProposal = $proposals->get(1);

        /** @var ThesisProposalStage $sidangProposal */
        $sidangProposal = ThesisProposalStage::query()->where('name', 'Sidang Proposal')->firstOrFail();

        // Assign 1 supervisor on proposal so supervisor note tab is populated too
        $lecturers = Lecturer::query()->withoutUnitScope()->orderBy('id')->take(3)->get()->values();
        $this->assertGreaterThanOrEqual(2, $lecturers->count());
        /** @var Lecturer $sup1 */
        $sup1 = $lecturers->get(0);
        /** @var Lecturer $examiner1 */
        $examiner1 = $lecturers->get(1);
        /** @var Lecturer $examiner2 */
        $examiner2 = $lecturers->get(2) ?? $sup1;

        app(ThesisProposalService::class)->syncSupervisors($proposal, [
            ['employee_id' => (int) $sup1->getKey()],
        ]);

        // 1. List page returns 200 with empty state & Aksi dropdown
        $this->get('/academic/list-pengajuanta/'.$proposal->getKey().'/jadwal-ujian')
            ->assertOk()
            ->assertSee('Jadwal Ujian Proposal')
            ->assertSee('Data jadwal ujian proposal belum dimasukkan')
            ->assertSee('Lihat Rekap Catatan');

        // 2. Add page shows red unmet-requirements warning banner before validation
        $this->get('/academic/list-pengajuanta/'.$proposal->getKey().'/jadwal-ujian/tambah')
            ->assertOk()
            ->assertSee('Mahasiswa belum memenuhi persyaratan Sidang Proposal')
            ->assertSee('1. Informasi Ujian')
            ->assertSee('2. Jadwal Ujian');

        // 3. Validate all Sidang Proposal requirements and verify banner disappears
        $allReqs = ThesisProposalExamRequirement::query()
            ->where('thesis_proposal_stage_id', $sidangProposal->getKey())
            ->get();

        $checkItems = [];
        foreach ($allReqs as $req) {
            $checkItems[$req->getKey()] = [
                'requirement_id' => (int) $req->getKey(),
                'is_validated' => true,
            ];
        }
        app(ThesisProposalWorkflowService::class)->saveRequirementChecks($proposal, $checkItems, (int) $this->admin->getKey());

        $this->assertFalse(
            app(ThesisProposalWorkflowService::class)->hasUnmetStageRequirements($proposal, (int) $sidangProposal->getKey()),
        );

        $this->get('/academic/list-pengajuanta/'.$proposal->getKey().'/jadwal-ujian/tambah')
            ->assertOk()
            ->assertDontSee('Mahasiswa belum memenuhi persyaratan Sidang Proposal');

        // 4. Create offline proposal exam with examiners & notes
        /** @var RefClassroom $room */
        $room = RefClassroom::query()->where('is_active', true)->orderBy('code')->first()
            ?? RefClassroom::query()->create([
                'code' => 'R-SEMPRO',
                'name' => 'Ruang Seminar Proposal',
                'capacity' => 30,
                'is_active' => true,
            ]);

        $examDate = '2026-12-30';

        Livewire::test(CreateThesisProposalExam::class, ['record' => $proposal->getKey()])
            ->fillForm([
                'thesis_proposal_stage_id' => (int) $sidangProposal->getKey(),
                'is_retake' => false,
                'examiner_1_id' => (int) $examiner1->getKey(),
                'examiner_2_id' => (int) $examiner2->getKey(),
                'room_type' => ThesisProposalExam::ROOM_TYPE_OFFLINE,
                'exam_date' => $examDate,
                'room_id' => (int) $room->getKey(),
                'start_time' => '10:00',
                'end_time' => '11:30',
                'examiner_note_1' => 'Perbaiki rumusan hipotesis pada Bab 2.',
                'supervisor_note_'.$sup1->getKey() => 'Siap lanjut ke tahap penelitian lapangan.',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        /** @var ThesisProposalExam $createdExam */
        $createdExam = $proposal->exams()->whereDate('exam_date', $examDate)->firstOrFail();
        $this->assertSame(2, $createdExam->examExaminers()->count());

        // 5. Edit page returns 200
        $this->get('/academic/list-pengajuanta/'.$proposal->getKey().'/jadwal-ujian/'.$createdExam->getKey().'/edit')
            ->assertOk()
            ->assertSee('Data Jadwal Ujian Proposal');

        // 6. Verify Rekap Catatan Ujian Proposal modal data & Livewire mountAction
        $recap = app(ThesisProposalWorkflowService::class)->buildExamNotesRecap($proposal);
        $this->assertCount(1, $recap['examiners']);
        $this->assertSame('Perbaiki rumusan hipotesis pada Bab 2.', $recap['examiners'][0]['note']);
        $this->assertCount(1, $recap['supervisors']);
        $this->assertSame('Siap lanjut ke tahap penelitian lapangan.', $recap['supervisors'][0]['note']);

        Livewire::test(ManageThesisProposalExams::class, ['record' => $proposal->getKey()])
            ->assertCanSeeTableRecords([$createdExam])
            ->mountAction('viewNotesRecap')
            ->assertActionMounted('viewNotesRecap')
            ->unmountAction();

        $modalHtml = view('filament.academic.components.thesis-proposal-exam-notes-modal', [
            'recap' => $recap,
        ])->render();
        $this->assertStringContainsString('Perbaiki rumusan hipotesis pada Bab 2.', $modalHtml);
        $this->assertStringContainsString('Siap lanjut ke tahap penelitian lapangan.', $modalHtml);
        $this->assertStringContainsString('Penguji', $modalHtml);
        $this->assertStringContainsString('Pembimbing', $modalHtml);

        // 7. Verify EditThesisProposalExam updates cleanly
        Livewire::test(EditThesisProposalExam::class, [
            'record' => $proposal->getKey(),
            'exam' => $createdExam->getKey(),
        ])
            ->fillForm([
                'is_retake' => true,
                'end_time' => '12:00',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $createdExam->refresh();
        $this->assertTrue((bool) $createdExam->is_retake);
        $this->assertSame('12:00', (string) $createdExam->end_time);

        // 8. Verify RoomMonitoringService includes the offline proposal exam as a maroon proposal_exam block
        $timeline = app(RoomMonitoringService::class)->buildMonitoringTimeline([
            'date' => $examDate,
            'activity_types' => [RoomMonitoringService::TYPE_PROPOSAL_EXAM],
        ]);

        $matchingRoom = collect($timeline['rooms'])->firstWhere('id', (int) $room->getKey());
        $this->assertNotNull($matchingRoom);

        $proposalEvent = collect($matchingRoom['events'])
            ->firstWhere('id', 'proposal-exam-'.$createdExam->getKey());

        $this->assertNotNull($proposalEvent);
        $this->assertSame(RoomMonitoringService::TYPE_PROPOSAL_EXAM, $proposalEvent['type']);
        $this->assertSame('#881337', $proposalEvent['color']);
        $this->assertStringContainsString(
            '/academic/list-pengajuanta/'.$proposal->getKey().'/jadwal-ujian/'.$createdExam->getKey().'/edit',
            (string) $proposalEvent['url'],
        );

        // Also confirm seeded 2nd proposal exam edit page returns 200
        /** @var ThesisProposalExam $seededExam */
        $seededExam = $seededProposal->exams()->firstOrFail();
        $this->get('/academic/list-pengajuanta/'.$seededProposal->getKey().'/jadwal-ujian/'.$seededExam->getKey().'/edit')
            ->assertOk();
    }
}
