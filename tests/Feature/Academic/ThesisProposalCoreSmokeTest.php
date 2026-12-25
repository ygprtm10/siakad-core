<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ApproveThesisProposal;
use App\Filament\Academic\Resources\ThesisProposals\Pages\CreateThesisProposal;
use App\Filament\Academic\Resources\ThesisProposals\Pages\EditThesisProposal;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ListThesisProposals;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ViewThesisProposal;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ListThesisProposalStageRules;
use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use App\Filament\Academic\Resources\ThesisProposalStages\Pages\ManageThesisProposalStages;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalStage;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\ThesisProposalService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik:
 * 1. Perkuliahan > Proposal Tugas Akhir > Daftar Proposal (list-pengajuanta, CRUD, Edit Repeater, Approve, Delete)
 * 2. Perkuliahan > Proposal Tugas Akhir > Tahap Proposal (ms-reftahapajuta CRUD)
 * 3. Perkuliahan > Proposal Tugas Akhir > Aturan Tahap dan Syarat Ujian Proposal (ms-syaratajuta read-only list)
 * 4. Laporan > Tingkat Akhir > Berita Acara Proposal TA & Proposal Tugas Akhir (filter pages + HTML/Excel outputs)
 */
class ThesisProposalCoreSmokeTest extends TestCase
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

    public function test_daftar_proposal_routes_crud_edit_repeater_advisees_approve_and_delete(): void
    {
        /** @var ThesisProposal $seededProposal */
        $seededProposal = ThesisProposal::query()->with(['student', 'supervisors'])->firstOrFail();

        // 1. All 5 Daftar Proposal routes return 200
        $this->get('/academic/list-pengajuanta')
            ->assertOk()
            ->assertSee('Proposal Tugas Akhir')
            ->assertSee('Daftar Proposal Tugas Akhir');

        $this->get('/academic/list-pengajuanta/tambah')
            ->assertOk()
            ->assertSee('Detail Proposal Tugas Akhir');

        $this->get('/academic/list-pengajuanta/'.$seededProposal->getKey())
            ->assertOk()
            ->assertSee('Proposal Skripsi')
            ->assertSee((string) $seededProposal->student->full_name);

        $this->get('/academic/list-pengajuanta/'.$seededProposal->getKey().'/edit')
            ->assertOk()
            ->assertSee('Dosen Pembimbing');

        $this->get('/academic/list-pengajuanta/'.$seededProposal->getKey().'/setujui')
            ->assertOk()
            ->assertSee('Untuk menyetujui Proposal Skripsi wajib mengisi Periode Mulai Skripsi');

        // 2. Create a new proposal via CreateThesisProposal
        /** @var Student $targetStudent */
        $targetStudent = Student::query()->withoutUnitScope()->orderByDesc('id')->firstOrFail();

        Livewire::test(CreateThesisProposal::class)
            ->fillForm([
                'student_id' => $targetStudent->getKey(),
                'thesis_type' => ThesisProposal::TYPE_SKRIPSI,
                'submission_date' => '2026-12-20',
                'topic' => 'Integrasi Layanan Akademik Terdistribusi',
                'topic_en' => 'Distributed Academic Service Integration',
                'title' => 'Rancang Bangun Sinkronisasi Data Proposal Tugas Akhir Berbasis Antrean',
                'title_en' => 'Queue-Based Thesis Proposal Data Synchronization Design',
                'status' => ThesisProposal::STATUS_ACTIVE,
                'abstract' => 'Abstrak uji coba pembuatan proposal tugas akhir baru.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        /** @var ThesisProposal $created */
        $created = ThesisProposal::query()
            ->where('student_id', $targetStudent->getKey())
            ->where('topic', 'Integrasi Layanan Akademik Terdistribusi')
            ->firstOrFail();

        // 3. Edit proposal and assign 2 supervisors via native Filament 5 Repeater
        $lecturers = Lecturer::query()->withoutUnitScope()->orderBy('id')->take(2)->get();
        $this->assertGreaterThanOrEqual(2, $lecturers->count());

        /** @var Lecturer $sup1 */
        $sup1 = $lecturers->get(0);
        /** @var Lecturer $sup2 */
        $sup2 = $lecturers->get(1);

        Livewire::test(EditThesisProposal::class, ['record' => $created->getKey()])
            ->fillForm([
                'topic' => 'Integrasi Layanan Akademik Terdistribusi Revisi',
                'supervisors' => [
                    ['employee_id' => (int) $sup1->getKey()],
                    ['employee_id' => (int) $sup2->getKey()],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame('Integrasi Layanan Akademik Terdistribusi Revisi', (string) $created->topic);
        $this->assertSame(2, $created->supervisors()->count());
        $this->assertSame((int) $sup1->getKey(), (int) $created->supervisors()->orderBy('sort_order')->first()->employee_id);

        // 4. Verify Lihat Daftar Bimbingan service output contains the newly assigned proposal
        $advisees = app(ThesisProposalService::class)->getLecturerAdviseeList((int) $sup1->getKey());
        $this->assertNotEmpty($advisees);
        $this->assertTrue(
            collect($advisees)->contains(static fn (array $row): bool => $row['nim'] === (string) $targetStudent->nim),
        );

        // 5. Approve proposal requiring Periode Mulai*
        /** @var AcademicPeriod $period */
        $period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();

        Livewire::test(ApproveThesisProposal::class, ['record' => $created->getKey()])
            ->fillForm([
                'start_academic_period_id' => null,
            ])
            ->call('approve')
            ->assertHasFormErrors(['start_academic_period_id' => 'required']);

        Livewire::test(ApproveThesisProposal::class, ['record' => $created->getKey()])
            ->fillForm([
                'start_academic_period_id' => (int) $period->getKey(),
            ])
            ->call('approve')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $created->refresh();
        $this->assertSame(ThesisProposal::STATUS_APPROVED, (string) $created->status);
        $this->assertSame((int) $period->getKey(), (int) $created->start_academic_period_id);
        $this->assertNotNull($created->approved_at);

        // 6. Verify ViewThesisProposal hides Setujui once approved and deletes cleanly
        Livewire::test(ViewThesisProposal::class, ['record' => $created->getKey()])
            ->assertActionHidden('approve')
            ->callAction('delete')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('thesis_proposals', ['id' => $created->getKey()]);
        $this->assertDatabaseMissing('thesis_proposal_supervisors', ['thesis_proposal_id' => $created->getKey()]);

        // 7. ListThesisProposals renders seeded active proposals cleanly
        Livewire::test(ListThesisProposals::class)
            ->assertCanSeeTableRecords([$seededProposal]);
    }

    public function test_tahap_proposal_page_renders_and_supports_full_modal_crud(): void
    {
        $this->get('/academic/ms-reftahapajuta')
            ->assertOk()
            ->assertSee('Tahap Proposal')
            ->assertSee('Pengajuan Judul');

        // Create stage
        Livewire::test(ManageThesisProposalStages::class)
            ->callAction('create', data: [
                'name' => 'Uji Kelayakan Proposal',
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        /** @var ThesisProposalStage $stage */
        $stage = ThesisProposalStage::query()->where('name', 'Uji Kelayakan Proposal')->firstOrFail();

        // Update stage
        Livewire::test(ManageThesisProposalStages::class)
            ->callTableAction('edit', $stage, data: [
                'name' => 'Uji Kelayakan Proposal Revisi',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $stage->refresh();
        $this->assertSame('Uji Kelayakan Proposal Revisi', (string) $stage->name);

        // Delete stage
        Livewire::test(ManageThesisProposalStages::class)
            ->callTableAction('delete', $stage)
            ->assertHasNoTableActionErrors()
            ->assertNotified();

        $this->assertDatabaseMissing('thesis_proposal_stages', ['id' => $stage->getKey()]);
    }

    public function test_aturan_tahap_proposal_page_is_strictly_read_only_and_filterable(): void
    {
        $response = $this->get('/academic/ms-syaratajuta');
        $response->assertOk();
        $response->assertSee('Pengaturan Tahap dan Syarat Ujian Proposal');
        $response->assertSee('Terdapat ');

        // Confirm strictly zero create/edit/delete permissions and zero actions
        $this->assertFalse(ThesisProposalStageRuleResource::canCreate());
        $this->assertFalse(ThesisProposalStageRuleResource::canDeleteAny());

        /** @var ThesisProposalStageRule $rule */
        $rule = ThesisProposalStageRule::query()->firstOrFail();
        $this->assertFalse(ThesisProposalStageRuleResource::canEdit($rule));
        $this->assertFalse(ThesisProposalStageRuleResource::canDelete($rule));

        Livewire::test(ListThesisProposalStageRules::class)
            ->assertCanSeeTableRecords([$rule])
            ->assertActionDoesNotExist('create')
            ->assertTableActionDoesNotExist('view')
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionDoesNotExist('delete')
            ->filterTable('thesis_type', ThesisProposal::TYPE_TESIS)
            ->assertCanNotSeeTableRecords([$rule])
            ->filterTable('thesis_type', ThesisProposal::TYPE_SKRIPSI)
            ->assertCanSeeTableRecords([$rule]);
    }

    public function test_laporan_tingkat_akhir_filter_pages_and_html_excel_routes_return_200(): void
    {
        // 1. Report filter pages
        $this->get('/academic/repp-beritaacaraajuta')
            ->assertOk()
            ->assertSee('Berita Acara Proposal TA');

        $this->get('/academic/repp-proposalskripsi')
            ->assertOk()
            ->assertSee('Laporan Proposal Tugas Akhir');

        // 2. Berita Acara Proposal TA HTML & Excel outputs (panel: 'academic' verified!)
        $minutesHtml = $this->get('/academic/rep-beritaacaraajuta?thesis_type=skripsi&format=html&use_kop=1');
        $minutesHtml->assertOk();
        $minutesHtml->assertSee('BERITA ACARA UJIAN PROPOSAL TUGAS AKHIR');
        $minutesHtml->assertSee('/academic/repp-beritaacaraajuta');

        $minutesExcel = $this->get('/academic/rep-beritaacaraajuta?thesis_type=skripsi&format=xlsx');
        $minutesExcel->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml',
            (string) $minutesExcel->headers->get('content-type'),
        );

        // 3. Proposal Tugas Akhir HTML & Excel outputs (panel: 'academic' verified!)
        $listHtml = $this->get('/academic/rep-proposalskripsi?format=html&use_kop=1');
        $listHtml->assertOk();
        $listHtml->assertSee('LAPORAN DAFTAR PROPOSAL TUGAS AKHIR');
        $listHtml->assertSee('/academic/repp-proposalskripsi');

        $listExcel = $this->get('/academic/rep-proposalskripsi?format=xlsx');
        $listExcel->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml',
            (string) $listExcel->headers->get('content-type'),
        );
    }
}
