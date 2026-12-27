<?php

namespace Tests\Feature\Academic;

use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\UserRole;
use App\Filament\Academic\Pages\YudisiumDocumentNumberingPage;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\CreateYudisiumDecree;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\EditYudisiumDecree;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\ListYudisiumDecrees;
use App\Filament\Academic\Resources\YudisiumDecrees\Pages\ViewYudisiumDecree;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumDecree;
use App\Models\Academic\YudisiumPeriod;
use App\Models\User;
use App\Services\Academic\YudisiumService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\CurriculumYearSeeder;
use Database\Seeders\FinalThesisSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\StudentSeeder;
use Database\Seeders\StudentSemesterStatusSeeder;
use Database\Seeders\UniversityProfileSeeder;
use Database\Seeders\YudisiumEligibilityAndValidationSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Targeted single-file smoke test for SIM Akademik Perkuliahan > Data Yudisium (Submenus 3 & 4):
 * 1. Penetapan Yudisium (list-penetapanyudisium, create, detail, edit, finalize/revert, delete)
 * 2. Penomoran Dokumen (set-noyudisium, filters + all 4 numbering modals with wildcard "*" sequencing by NIM ASC).
 */
class YudisiumDecreeAndNumberingSmokeTest extends TestCase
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
            StudentSemesterStatusSeeder::class,
            FinalThesisSeeder::class,
            YudisiumEligibilityAndValidationSeeder::class,
        ]);

        $this->admin = User::query()->where('username', 'superadmin')->first()
            ?? User::factory()->create([
                'name' => 'Test Yudisium Admin',
                'username' => 'test_yudisium_decree_admin',
                'email' => 'test_yudisium_decree_admin@siakad.test',
                'locale' => 'id',
                'is_active' => true,
            ]);

        if (! $this->admin->hasRole(UserRole::SuperAdmin->value)) {
            $this->admin->assignRole(UserRole::SuperAdmin->value);
        }

        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('academic'));
    }

    public function test_penetapan_yudisium_list_create_edit_view_finalize_revert_and_delete_lifecycle(): void
    {
        // Seeded state: 0 decrees ("Data kosong") and 3 approved participants without SK
        $this->assertSame(0, YudisiumDecree::query()->count());

        $participants = YudisiumApplication::query()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->select('yudisium_applications.*')
            ->with('student')
            ->where('yudisium_applications.is_participant', true)
            ->whereNull('yudisium_applications.yudisium_decree_id')
            ->orderBy('academic_students.nim', 'asc')
            ->get()
            ->values();

        $this->assertGreaterThanOrEqual(3, $participants->count());

        // 1. GET List & Create pages return 200 with expected Indonesian headings & callouts
        $this->get('/academic/list-penetapanyudisium')
            ->assertOk()
            ->assertSee('Penetapan SK Yudisium')
            ->assertSee('Data kosong');

        $this->get('/academic/list-penetapanyudisium/tambah')
            ->assertOk()
            ->assertSee('Tambah SK Yudisium')
            ->assertSee('Daftar ini hanya menampilkan peserta yudisium yang masih Belum memiliki SK');

        // 2. Create a YudisiumDecree selecting first 2 participants
        $firstTwoIds = $participants->take(2)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        Livewire::test(CreateYudisiumDecree::class)
            ->assertOk()
            ->assertActionVisible('backToList')
            ->assertActionVisible('save')
            ->set('data.ceremony_date', '2026-09-25')
            ->set('data.decree_number', 'SK-YUD/001/2026')
            ->set('data.decree_date', '2026-09-20')
            ->call('toggleApplicationSelection', $firstTwoIds[0])
            ->call('toggleApplicationSelection', $firstTwoIds[1])
            ->call('saveDecree')
            ->assertHasNoErrors();

        /** @var YudisiumDecree $decree */
        $decree = YudisiumDecree::query()->where('decree_number', 'SK-YUD/001/2026')->firstOrFail();
        $this->assertSame(YudisiumDecree::STATUS_DRAFT, $decree->status);
        $this->assertSame(2, $decree->participants()->count());

        foreach ($firstTwoIds as $appId) {
            $app = YudisiumApplication::query()->findOrFail($appId);
            $this->assertSame((int) $decree->getKey(), (int) $app->yudisium_decree_id);
            $this->assertSame('SK-YUD/001/2026', $app->sk_number);
            $this->assertSame('2026-09-20', $app->sk_date?->toDateString());
            $this->assertSame('2026-09-25', $app->graduation_date?->toDateString());
        }

        // Verify list page shows the newly created decree
        Livewire::test(ListYudisiumDecrees::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$decree]);

        // 3. Visit Detail & Edit pages (200)
        $this->get("/academic/list-penetapanyudisium/{$decree->getKey()}")
            ->assertOk()
            ->assertSee('Detail SK Yudisium')
            ->assertSee('SK-YUD/001/2026')
            ->assertSee('Tetapkan SK');

        $this->get("/academic/list-penetapanyudisium/{$decree->getKey()}/edit")
            ->assertOk()
            ->assertSee('Ubah SK Yudisium')
            ->assertSee('Daftar ini hanya menampilkan peserta yudisium yang masih Belum memiliki SK');

        // 4. Edit decree: verify hydrated decree number, add 3rd participant and update decree number
        $thirdAppId = (int) $participants[2]->getKey();

        Livewire::test(EditYudisiumDecree::class, ['record' => $decree->getKey()])
            ->assertOk()
            ->assertSet('data.decree_number', 'SK-YUD/001/2026')
            ->set('data.decree_number', 'SK-YUD/001-REV/2026')
            ->call('toggleApplicationSelection', $thirdAppId)
            ->call('saveDecree')
            ->assertHasNoErrors();

        $decree->refresh();
        $this->assertSame('SK-YUD/001-REV/2026', $decree->decree_number);
        $this->assertSame(3, $decree->participants()->count());
        $this->assertSame('SK-YUD/001-REV/2026', YudisiumApplication::query()->findOrFail($thirdAppId)->sk_number);

        // 5. Finalize decree ("Tetapkan SK") -> status finalized & attached students become graduated
        Livewire::test(ViewYudisiumDecree::class, ['record' => $decree->getKey()])
            ->assertOk()
            ->assertActionVisible('finalizeDecree')
            ->assertActionHidden('revertFinalization')
            ->callAction('finalizeDecree')
            ->assertHasNoActionErrors()
            ->assertActionHidden('finalizeDecree')
            ->assertActionVisible('revertFinalization');

        $decree->refresh();
        $this->assertSame(YudisiumDecree::STATUS_FINALIZED, $decree->status);
        $this->assertNotNull($decree->finalized_at);

        foreach ($participants->take(3) as $participant) {
            $freshStudent = $participant->student->fresh();
            $this->assertSame(StudentStatus::Graduated, $freshStudent->status);
            $this->assertSame(StudentStatusCode::Graduated, $freshStudent->status_code);
        }

        // 6. Revert finalization ("Batalkan Penetapan") -> draft & attached students restored to active
        Livewire::test(ViewYudisiumDecree::class, ['record' => $decree->getKey()])
            ->callAction('revertFinalization')
            ->assertHasNoActionErrors()
            ->assertActionVisible('finalizeDecree')
            ->assertActionHidden('revertFinalization');

        $decree->refresh();
        $this->assertSame(YudisiumDecree::STATUS_DRAFT, $decree->status);
        $this->assertNull($decree->finalized_at);

        foreach ($participants->take(3) as $participant) {
            $freshStudent = $participant->student->fresh();
            $this->assertSame(StudentStatus::Active, $freshStudent->status);
            $this->assertSame(StudentStatusCode::Active, $freshStudent->status_code);
        }

        // 7. Delete decree -> participants detached and returned to "Belum memiliki SK"
        Livewire::test(ViewYudisiumDecree::class, ['record' => $decree->getKey()])
            ->callAction('deleteDecree')
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('yudisium_decrees', ['id' => $decree->getKey()]);

        foreach ($participants->take(3) as $participant) {
            $freshApp = $participant->fresh();
            $this->assertNull($freshApp->yudisium_decree_id);
            $this->assertNull($freshApp->sk_number);
            $this->assertNull($freshApp->sk_date);
            $this->assertNull($freshApp->graduation_date);
        }
    }

    public function test_penomoran_dokumen_lists_participants_and_generates_wildcard_sequences_across_all_4_modals(): void
    {
        $activePeriod = YudisiumPeriod::query()->where('code', 'YUDISIUM 20261')->firstOrFail();

        $participants = YudisiumApplication::query()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->select('yudisium_applications.*')
            ->with('student')
            ->where('yudisium_applications.yudisium_period_id', (int) $activePeriod->getKey())
            ->where('yudisium_applications.is_participant', true)
            ->orderBy('academic_students.nim', 'asc')
            ->get()
            ->values();

        $this->assertGreaterThanOrEqual(3, $participants->count());

        $nonParticipant = YudisiumApplication::query()
            ->where('yudisium_period_id', (int) $activePeriod->getKey())
            ->where('is_participant', false)
            ->firstOrFail();

        // 1. GET Penomoran Dokumen page returns 200 with title, subtitle, 4 modal buttons, and 12 columns
        $this->get('/academic/set-noyudisium')
            ->assertOk()
            ->assertSee('Penomoran Dokumen')
            ->assertSee('Penomoran Dokumen Yudisium (SK/Ijasah/Transkrip)')
            ->assertSee('Penomoran SK')
            ->assertSee('Penomoran Ijazah')
            ->assertSee('Penomoran Transkrip')
            ->assertSee('Penomoran SKPI')
            ->assertSee('No. Ijasah Nasional (PISN)')
            ->assertSee('Tgl. Pengambilan Ijazah')
            ->assertSee('No. SKPI');

        // 2. Verify formatPatternNumber handles wildcard "*" zero-padding and literal strings cleanly
        $service = app(YudisiumService::class);
        $this->assertSame('15.001', $service->formatPatternNumber('15.***', 1));
        $this->assertSame('15.012', $service->formatPatternNumber('15.***', 12));
        $this->assertSame('SK-0007/2026', $service->formatPatternNumber('SK-****/2026', 7));
        $this->assertSame('SK-STATIC-2026', $service->formatPatternNumber('SK-STATIC-2026', 5));

        // 3. Trigger all 4 numbering modals with pattern "15.***" starting at 1
        $component = Livewire::test(YudisiumDocumentNumberingPage::class)
            ->assertOk()
            ->assertCanSeeTableRecords($participants)
            ->assertCanNotSeeTableRecords([$nonParticipant]);

        $modalRuns = [
            ['action' => 'numberSk', 'numberCol' => 'sk_number', 'dateCol' => 'sk_date', 'date' => '2026-09-21'],
            ['action' => 'numberDiploma', 'numberCol' => 'diploma_number', 'dateCol' => 'diploma_date', 'date' => '2026-09-22'],
            ['action' => 'numberTranscript', 'numberCol' => 'transcript_number', 'dateCol' => 'transcript_date', 'date' => '2026-09-23'],
            ['action' => 'numberSkpi', 'numberCol' => 'skpi_number', 'dateCol' => 'skpi_date', 'date' => '2026-09-24'],
        ];

        foreach ($modalRuns as $run) {
            $component
                ->callAction($run['action'], data: [
                    'pattern' => '15.***',
                    'start_number' => 1,
                    'document_date' => $run['date'],
                ])
                ->assertHasNoActionErrors();

            foreach ($participants as $index => $participant) {
                $expectedNumber = sprintf('15.%03d', $index + 1);
                $fresh = $participant->fresh();
                $this->assertSame($expectedNumber, $fresh->getAttribute($run['numberCol']));
                $this->assertSame($run['date'], $fresh->getAttribute($run['dateCol'])?->toDateString());
            }

            // Ensure non-participant row remains completely untouched
            $freshNonParticipant = $nonParticipant->fresh();
            $this->assertNull($freshNonParticipant->getAttribute($run['numberCol']));
            $this->assertNull($freshNonParticipant->getAttribute($run['dateCol']));
        }
    }
}
