<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalTheses\Pages\CreateFinalThesisSupervision;
use App\Filament\Academic\Resources\FinalTheses\Pages\EditFinalThesis;
use App\Filament\Academic\Resources\FinalTheses\Pages\EditFinalThesisSupervision;
use App\Filament\Academic\Resources\FinalTheses\Pages\ListFinalTheses;
use App\Filament\Academic\Resources\FinalTheses\Pages\ManageFinalThesisSupervisions;
use App\Filament\Academic\Resources\FinalTheses\Pages\ViewFinalThesis;
use App\Filament\Academic\Resources\FinalTheses\Pages\ViewFinalThesisSupervision;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisConsultationMessage;
use App\Models\Academic\FinalThesisSupervision;
use App\Models\Academic\Lecturer;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\FinalThesisService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\ThesisProposalSeeder;
use Database\Seeders\ThesisProposalSubnavSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test covering strictly the 3 new deliverables:
 * 1. Laporan > Tingkat Akhir > Jumlah Mahasiswa Tugas Akhir (repp-totalmhsskripsi & rep-totalmhsskripsi HTML/Excel)
 * 2. FinalThesisResource Row Actions, Detail (ViewFinalThesis), Edit (EditFinalThesis),
 *    Progres Tahap transition, Daftar Bimbingan Dosen modal data, and Reset Tahap
 * 3. Bimbingan sub-navigation (ManageFinalThesisSupervisions, Create/View/Edit supervision with
 *    Link & Lampiran Repeaters, consultation message posting, and rep-bimbingan-ta empty & populated)
 */
class FinalThesisDetailAndSupervisionSmokeTest extends TestCase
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
            FinalThesisSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Academic Admin',
                'username' => 'test_ft_detail_admin',
                'email' => 'test_ft_detail_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_total_students_report_page_and_html_excel_routes_return_200(): void
    {
        /** @var AcademicPeriod $period */
        $period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();

        $this->get('/academic/repp-totalmhsskripsi')
            ->assertOk()
            ->assertSee('Laporan Jumlah Mahasiswa Tugas Akhir');

        $htmlUrl = '/academic/rep-totalmhsskripsi?'.http_build_query([
            'academic_period_id' => $period->getKey(),
            'format' => 'html',
            'use_kop' => '1',
        ]);

        $this->get($htmlUrl)
            ->assertOk()
            ->assertSee('LAPORAN JUMLAH MAHASISWA TUGAS AKHIR')
            ->assertSee('/academic/repp-totalmhsskripsi');

        $xlsxUrl = '/academic/rep-totalmhsskripsi?'.http_build_query([
            'academic_period_id' => $period->getKey(),
            'format' => 'xlsx',
            'use_kop' => '1',
        ]);

        $excelResponse = $this->get($xlsxUrl);
        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml',
            (string) $excelResponse->headers->get('content-type'),
        );
    }

    public function test_detail_edit_stage_move_advisee_modal_reset_stage_and_supervisors(): void
    {
        /** @var FinalThesis $firstThesis */
        $firstThesis = FinalThesis::query()->orderBy('id')->firstOrFail();
        /** @var FinalThesis $ruleChangedThesis */
        $ruleChangedThesis = FinalThesis::query()->where('is_rule_changed', true)->firstOrFail();

        // 1. List page exposes solid icon-only View and Delete row actions + 7th Cetak dropdown item
        Livewire::test(ListFinalTheses::class)
            ->assertTableActionExists('view')
            ->assertTableActionExists('delete')
            ->assertActionExists('printTotalStudents');

        // 2. Detail and Edit routes return 200
        $this->get("/academic/list-ta/{$firstThesis->getKey()}")
            ->assertOk()
            ->assertSee('Progres Tahap')
            ->assertSee('Data Tugas Akhir')
            ->assertSee('Dosen Pembimbing')
            ->assertSee('Lihat Daftar Bimbingan');

        $this->get("/academic/list-ta/{$firstThesis->getKey()}/edit")
            ->assertOk()
            ->assertSee('Progres Tahap')
            ->assertSee('Dosen Pembimbing');

        // 3. Move stage via ViewFinalThesis confirmation action
        Livewire::test(ViewFinalThesis::class, ['record' => $firstThesis->getKey()])
            ->callAction('moveStage', arguments: ['stage' => 'Revisi Skripsi'])
            ->assertHasNoActionErrors();

        $firstThesis->refresh();
        $this->assertSame('Revisi Skripsi', (string) $firstThesis->current_stage_name);

        // 4. Verify Daftar Bimbingan Dosen modal data
        $firstAdvisorId = (int) $firstThesis->advisors()->orderBy('sort_order')->value('employee_id');
        $this->assertGreaterThan(0, $firstAdvisorId);

        $adviseeData = app(FinalThesisService::class)->getLecturerThesisAdviseeList($firstAdvisorId);
        $this->assertTrue((bool) $adviseeData['has_lecturer']);
        $this->assertGreaterThanOrEqual(1, (int) $adviseeData['used_quota']);
        $this->assertNotEmpty($adviseeData['rows']);

        Livewire::test(ViewFinalThesis::class, ['record' => $firstThesis->getKey()])
            ->mountAction('viewAdvisees', arguments: ['employee_id' => $firstAdvisorId])
            ->assertActionMounted('viewAdvisees')
            ->unmountAction();

        $adviseeModalHtml = view('filament.academic.components.final-thesis-advisee-list-modal', [
            'adviseeData' => $adviseeData,
        ])->render();
        $this->assertStringContainsString('DOSEN PEMBIMBING', $adviseeModalHtml);
        $this->assertStringContainsString('KUOTA BIMBINGAN DOSEN', $adviseeModalHtml);
        $this->assertStringContainsString('Kuota Terpakai', $adviseeModalHtml);

        // 5. Run Reset Tahap on rule-changed thesis and confirm simulation modal + is_rule_changed clears cleanly
        $resetSimulation = app(FinalThesisService::class)->buildResetStageSimulation($ruleChangedThesis);
        $resetModalHtml = view('filament.academic.components.final-thesis-reset-stage-modal', [
            'simulation' => $resetSimulation,
        ])->render();
        $this->assertStringContainsString('Sebelum Reset', $resetModalHtml);
        $this->assertStringContainsString('Sesudah Reset', $resetModalHtml);
        $this->assertStringContainsString('Aksi ini tidak dapat dibatalkan', $resetModalHtml);

        Livewire::test(ViewFinalThesis::class, ['record' => $ruleChangedThesis->getKey()])
            ->callAction('resetStages')
            ->assertHasNoActionErrors();

        $ruleChangedThesis->refresh();
        $this->assertFalse((bool) $ruleChangedThesis->is_rule_changed);
        $this->assertCount(4, (array) $ruleChangedThesis->stage_snapshots);

        // 6. EditFinalThesis updates stage selection and supervisor slots cleanly
        $lecturers = Lecturer::query()->withoutUnitScope()->orderBy('id')->take(3)->pluck('id')->all();
        $this->assertNotEmpty($lecturers);

        Livewire::test(EditFinalThesis::class, ['record' => $firstThesis->getKey()])
            ->call('selectStage', 'Lulus Skripsi')
            ->fillForm([
                'supervisor_1_id' => (int) $lecturers[0],
                'supervisor_2_id' => isset($lecturers[1]) ? (int) $lecturers[1] : null,
                'supervisor_3_id' => isset($lecturers[2]) ? (int) $lecturers[2] : null,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $firstThesis->refresh();
        $this->assertSame('Lulus Skripsi', (string) $firstThesis->current_stage_name);
        $this->assertSame(
            array_map('intval', $lecturers),
            $firstThesis->advisors()->orderBy('sort_order')->pluck('employee_id')->map(static fn ($id): int => (int) $id)->all(),
        );
    }

    public function test_bimbingan_crud_repeaters_messages_and_print_routes(): void
    {
        Storage::fake('public');

        /** @var FinalThesis $firstThesis */
        $firstThesis = FinalThesis::query()->orderBy('id')->firstOrFail();
        /** @var FinalThesis $secondThesis */
        $secondThesis = FinalThesis::query()->orderBy('id')->skip(1)->firstOrFail();

        // 1. First seeded thesis starts with zero supervisions -> empty callout & empty print
        $this->get("/academic/list-ta/{$firstThesis->getKey()}/bimbingan")
            ->assertOk()
            ->assertSee('Bimbingan Tugas Akhir')
            ->assertSee('Tugas akhir ini belum memiliki data bimbingan');

        $this->get("/academic/rep-bimbingan-ta/{$firstThesis->getKey()}")
            ->assertOk()
            ->assertSee('REKAP PERCAKAPAN BIMBINGAN')
            ->assertSee('Tidak ada data percakapan');

        // 2. Second seeded thesis already has seeded supervision + 2 messages -> populated print
        $this->get("/academic/rep-bimbingan-ta/{$secondThesis->getKey()}")
            ->assertOk()
            ->assertSee('REKAP PERCAKAPAN BIMBINGAN')
            ->assertSee('Review Metodologi dan Evaluasi Dataset Awal')
            ->assertDontSee('Tidak ada data percakapan');

        // 3. Create supervision on first thesis with Link & Lampiran Repeaters
        $this->get("/academic/list-ta/{$firstThesis->getKey()}/bimbingan/tambah")
            ->assertOk()
            ->assertSee('Data Bimbingan Tugas Akhir Mahasiswa')
            ->assertSee('Pendukung');

        $advisorId = (int) $firstThesis->advisors()->orderBy('sort_order')->value('employee_id');
        $fakePdf = UploadedFile::fake()->create('draft-bab-1.pdf', 120, 'application/pdf');

        Livewire::test(CreateFinalThesisSupervision::class, ['record' => $firstThesis->getKey()])
            ->fillForm([
                'supervision_number' => 1,
                'supervision_date' => '2026-12-20',
                'employee_id' => $advisorId > 0 ? $advisorId : null,
                'topic' => 'Konsultasi Rumusan Masalah dan Kerangka Teori',
                'stage_name' => 'Sidang Skripsi',
                'is_approved' => true,
                'description' => 'Pembahasan fokus penelitian dan struktur tinjauan pustaka.',
                'supporting_links' => [
                    ['url' => 'https://siakadcloud.com/referensi-bab-1'],
                ],
                'supporting_attachments' => [
                    ['file' => [$fakePdf]],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        /** @var FinalThesisSupervision $created */
        $created = FinalThesisSupervision::query()
            ->where('final_thesis_id', $firstThesis->getKey())
            ->where('supervision_number', 1)
            ->firstOrFail();

        $this->assertSame('Konsultasi Rumusan Masalah dan Kerangka Teori', (string) $created->topic);
        $this->assertTrue((bool) $created->is_approved);
        $this->assertContains('https://siakadcloud.com/referensi-bab-1', (array) $created->supporting_links);
        $this->assertNotEmpty((array) $created->supporting_attachments);

        // 4. Populated Bimbingan list renders native table & row actions
        Livewire::test(ManageFinalThesisSupervisions::class, ['record' => $firstThesis->getKey()])
            ->assertCanSeeTableRecords([$created])
            ->assertTableActionExists('viewSupervision')
            ->assertTableActionExists('editSupervision')
            ->assertTableActionExists('delete');

        // 5. View & Edit supervision pages return 200; posting consultation message populates rep-bimbingan-ta
        $this->get("/academic/list-ta/{$firstThesis->getKey()}/bimbingan/{$created->getKey()}")
            ->assertOk()
            ->assertSee('Konsultasi Rumusan Masalah dan Kerangka Teori');

        $this->get("/academic/list-ta/{$firstThesis->getKey()}/bimbingan/{$created->getKey()}/edit")
            ->assertOk()
            ->assertSee('Data Bimbingan Tugas Akhir Mahasiswa');

        Livewire::test(EditFinalThesisSupervision::class, [
            'record' => $firstThesis->getKey(),
            'supervision' => $created->getKey(),
        ])
            ->fillForm([
                'topic' => 'Konsultasi Rumusan Masalah (Revisi 1)',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $created->refresh();
        $this->assertSame('Konsultasi Rumusan Masalah (Revisi 1)', (string) $created->topic);

        Livewire::test(ViewFinalThesisSupervision::class, [
            'record' => $firstThesis->getKey(),
            'supervision' => $created->getKey(),
        ])
            ->fillForm([
                'sender_role' => FinalThesisConsultationMessage::ROLE_LECTURER,
                'message' => 'Silakan lanjutkan penyusunan instrumen pengujian pada Bab III.',
            ])
            ->call('sendMessage')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('final_thesis_consultation_messages', [
            'final_thesis_supervision_id' => $created->getKey(),
            'sender_role' => FinalThesisConsultationMessage::ROLE_LECTURER,
            'message' => 'Silakan lanjutkan penyusunan instrumen pengujian pada Bab III.',
        ]);

        // 6. Now rep-bimbingan-ta renders the newly posted message
        $this->get("/academic/rep-bimbingan-ta/{$firstThesis->getKey()}")
            ->assertOk()
            ->assertSee('REKAP PERCAKAPAN BIMBINGAN')
            ->assertSee('Silakan lanjutkan penyusunan instrumen pengujian pada Bab III.')
            ->assertDontSee('Tidak ada data percakapan');
    }
}
