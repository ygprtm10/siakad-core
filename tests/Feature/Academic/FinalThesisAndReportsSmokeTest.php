<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Filament\Academic\Resources\FinalTheses\Pages\CreateFinalThesis;
use App\Filament\Academic\Resources\FinalTheses\Pages\ListFinalTheses;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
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
use Filament\Actions\DeleteBulkAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik:
 * 1. Perkuliahan > Data Tugas Akhir > Daftar Tugas Akhir (list-ta, tambah, zero row actions,
 *    filters, create with initial stage auto-assignment, bulk delete)
 * 2. All 6 new Laporan > Tingkat Akhir filter pages (repp-skripsi, repp-bimbinganta,
 *    repp-jadwalujita, repp-mhsskripsi, repp-beritaacarata, repp-nilaiujiskripsi)
 * 3. All 6 authenticated rep-* printable HTML & Excel (.xlsx) routes verifying panel: 'academic'
 */
class FinalThesisAndReportsSmokeTest extends TestCase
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
                'username' => 'test_final_thesis_admin',
                'email' => 'test_final_thesis_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_daftar_tugas_akhir_list_filters_zero_row_actions_create_and_bulk_delete(): void
    {
        /** @var FinalThesis $seededActive */
        $seededActive = FinalThesis::query()
            ->where('status', FinalThesis::STATUS_ACTIVE)
            ->firstOrFail();

        // 1. List and Create routes return 200
        $this->get('/academic/list-ta')
            ->assertOk()
            ->assertSee('Tugas Akhir')
            ->assertSee('Daftar Tugas Akhir');

        $this->get('/academic/list-ta/tambah')
            ->assertOk()
            ->assertSee('Detail Tugas Akhir')
            ->assertSee('Progres tahapan ditampilkan setelah data tugas akhir disimpan. Status awal otomatis berada di tahap pertama.');

        // 2. Verify zero row action buttons and filters on ListFinalTheses
        $this->assertFalse(FinalThesisResource::canEdit($seededActive));

        Livewire::test(ListFinalTheses::class)
            ->assertCanSeeTableRecords([$seededActive])
            ->assertTableActionDoesNotExist('view')
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionDoesNotExist('delete')
            ->filterTable('stage_rule_status', 'changed')
            ->assertCanSeeTableRecords(FinalThesis::query()->where('is_rule_changed', true)->where('status', FinalThesis::STATUS_ACTIVE)->get())
            ->resetTableFilters()
            ->filterTable('completeness', 'missing_both')
            ->assertCanSeeTableRecords(
                FinalThesis::query()
                    ->where('status', FinalThesis::STATUS_ACTIVE)
                    ->doesntHave('advisors')
                    ->doesntHave('examiners')
                    ->get(),
            );

        // 3. Create a new FinalThesis via CreateFinalThesis and verify auto-assigned initial stage
        /** @var Student $targetStudent */
        $targetStudent = Student::query()->withoutUnitScope()->orderByDesc('id')->firstOrFail();
        /** @var AcademicPeriod $period */
        $period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();

        Livewire::test(CreateFinalThesis::class)
            ->fillForm([
                'student_id' => (int) $targetStudent->getKey(),
                'title' => '<p>Pengembangan <strong>Sistem Rekomendasi</strong> Bimbingan Tugas Akhir Terpadu</p>',
                'title_en' => '<p>Development of an <strong>Integrated Final Thesis</strong> Supervision Recommendation System</p>',
                'topic' => 'Sistem Rekomendasi Bimbingan Akademik',
                'topic_en' => 'Academic Supervision Recommendation Systems',
                'submission_date' => '2026-12-20',
                'status' => FinalThesis::STATUS_ACTIVE,
                'start_date' => '2026-12-21',
                'end_date' => null,
                'sk_date' => '2026-12-22',
                'sk_number' => 'SK-TA/2026/SMOKE-01',
                'start_academic_period_id' => (int) $period->getKey(),
                'end_academic_period_id' => null,
                'abstract' => 'Abstrak uji coba pembuatan data tugas akhir melalui formulir native Filament 5.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        /** @var FinalThesis $created */
        $created = FinalThesis::query()
            ->where('student_id', $targetStudent->getKey())
            ->where('sk_number', 'SK-TA/2026/SMOKE-01')
            ->firstOrFail();

        $this->assertSame(FinalThesis::TYPE_SKRIPSI, (string) $created->thesis_type);
        $this->assertSame(FinalThesisService::INITIAL_STAGE_NAME, (string) $created->current_stage_name);

        // 4. Bulk delete removes the newly created record cleanly
        Livewire::test(ListFinalTheses::class)
            ->selectTableRecords([(string) $created->getKey()])
            ->callTableBulkAction(DeleteBulkAction::class, [$created])
            ->assertHasNoTableBulkActionErrors();

        $this->assertDatabaseMissing('final_theses', ['id' => $created->getKey()]);
    }

    public function test_all_six_final_thesis_report_filter_pages_return_200(): void
    {
        $pages = [
            '/academic/repp-skripsi' => 'Laporan Tugas Akhir',
            '/academic/repp-bimbinganta' => 'Bimbingan Tugas Akhir Mhs',
            '/academic/repp-jadwalujita' => 'Jadwal Ujian Tugas Akhir',
            '/academic/repp-mhsskripsi' => 'Laporan Rekap Mahasiswa Tugas Akhir',
            '/academic/repp-beritaacarata' => 'Berita Acara TA',
            '/academic/repp-nilaiujiskripsi' => 'Laporan Nilai Uji Tugas Akhir',
        ];

        foreach ($pages as $url => $expectedHeading) {
            $this->get($url)
                ->assertOk()
                ->assertSee($expectedHeading);
        }
    }

    public function test_all_six_final_thesis_report_html_and_excel_routes_return_200(): void
    {
        /** @var AcademicPeriod $period */
        $period = AcademicPeriod::query()->orderByDesc('code')->firstOrFail();
        /** @var StudyProgram $program */
        $program = StudyProgram::query()->withoutUnitScope()->orderBy('id')->firstOrFail();
        $today = now()->toDateString();

        $endpoints = [
            [
                'path' => '/academic/rep-skripsi',
                'query' => ['start_academic_period_id' => $period->getKey(), 'use_kop' => '1'],
                'title' => 'LAPORAN DAFTAR TUGAS AKHIR',
                'back_path' => '/academic/repp-skripsi',
            ],
            [
                'path' => '/academic/rep-bimbinganta',
                'query' => ['study_program_id' => $program->getKey(), 'report_type' => 'proposal', 'use_kop' => '1'],
                'title' => 'LAPORAN BIMBINGAN TUGAS AKHIR MAHASISWA',
                'back_path' => '/academic/repp-bimbinganta',
            ],
            [
                'path' => '/academic/rep-bimbinganta',
                'query' => ['study_program_id' => $program->getKey(), 'report_type' => 'thesis', 'use_kop' => '1'],
                'title' => 'LAPORAN BIMBINGAN TUGAS AKHIR MAHASISWA',
                'back_path' => '/academic/repp-bimbinganta',
            ],
            [
                'path' => '/academic/rep-jadwalujita',
                'query' => ['start_date' => $today, 'end_date' => $today, 'use_kop' => '1'],
                'title' => 'LAPORAN JADWAL UJIAN TUGAS AKHIR',
                'back_path' => '/academic/repp-jadwalujita',
            ],
            [
                'path' => '/academic/rep-mhsskripsi',
                'query' => ['academic_period_id' => $period->getKey(), 'thesis_type' => 'skripsi', 'use_kop' => '1'],
                'title' => 'LAPORAN REKAP MAHASISWA TUGAS AKHIR',
                'back_path' => '/academic/repp-mhsskripsi',
            ],
            [
                'path' => '/academic/rep-beritaacarata',
                'query' => ['thesis_type' => 'skripsi', 'use_kop' => '1'],
                'title' => 'BERITA ACARA UJIAN TUGAS AKHIR',
                'back_path' => '/academic/repp-beritaacarata',
            ],
            [
                'path' => '/academic/rep-nilaiujiskripsi',
                'query' => ['start_academic_period_id' => $period->getKey(), 'use_kop' => '1'],
                'title' => 'LAPORAN NILAI UJI TUGAS AKHIR',
                'back_path' => '/academic/repp-nilaiujiskripsi',
            ],
        ];

        foreach ($endpoints as $endpoint) {
            $htmlUrl = $endpoint['path'].'?'.http_build_query([...$endpoint['query'], 'format' => 'html']);
            $this->get($htmlUrl)
                ->assertOk()
                ->assertSee($endpoint['title'])
                ->assertSee($endpoint['back_path']);

            $xlsxUrl = $endpoint['path'].'?'.http_build_query([...$endpoint['query'], 'format' => 'xlsx']);
            $excelResponse = $this->get($xlsxUrl);
            $excelResponse->assertOk();
            $this->assertStringContainsString(
                'spreadsheetml',
                (string) $excelResponse->headers->get('content-type'),
            );
        }
    }
}
