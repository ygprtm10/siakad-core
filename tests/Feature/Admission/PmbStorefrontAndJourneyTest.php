<?php

namespace Tests\Feature\Admission;

use App\Enums\ApplicantStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Filament\Resources\Admission\AdmissionAnnouncements\Pages\CreateAdmissionAnnouncement;
use App\Filament\Resources\Admission\AdmissionFaqs\Pages\CreateAdmissionFaq;
use App\Filament\Resources\Admission\AdmissionInterests\Pages\ListAdmissionInterests;
use App\Filament\Spmbfront\Pages\ApplicantJourneyPage;
use App\Livewire\Pmb\ApplicantInvoicePage;
use App\Livewire\Pmb\PmbHome;
use App\Livewire\Pmb\PmbSearchModal;
use App\Livewire\Pmb\ProgramCatalog;
use App\Livewire\Pmb\RegistrationWizard;
use App\Livewire\Pmb\TrackDetail;
use App\Livewire\Pmb\TrackInterestForm;
use App\Livewire\Pmb\TracksDirectory;
use App\Mail\ApplicantCredentialsMail;
use App\Models\Admission\AdmissionAnnouncement;
use App\Models\Admission\AdmissionFaq;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Finance\MidtransSnapService;
use App\Settings\IntegrationSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests covering Stage 7B:
 * Public PMB Storefront, 3-Step Registration Wizard, Applicant Journey Custom Page,
 * and zero @php directives enforcement across all Blade templates.
 */
class PmbStorefrontAndJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_root_redirects_to_gate_and_all_public_pmb_pages_return_200_for_guests(): void
    {
        $this->get('/')->assertRedirect('/gate');

        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $this->assertNotNull($informatics->slug);

        // PMB Home (/pmb) in Indonesian locale
        $homeResponse = $this->get('/pmb');
        $homeResponse->assertOk();
        $homeResponse->assertSee('fonts.googleapis.com/css2?family=Inter', false);
        $homeResponse->assertSee('data-pmb-theme-toggle', false);
        $homeResponse->assertSee('localStorage.theme', false);
        $homeResponse->assertSee('bg-primary-600 text-white dark:bg-primary-900 dark:text-white', false);
        $homeResponse->assertDontSee('bg-gradient-', false);
        $homeResponse->assertDontSee('amber-', false);
        $homeResponse->assertDontSee('FUTURE');
        $homeResponse->assertDontSee('PROFESSIONAL');
        $homeResponse->assertDontSee('ADAPTIVE');
        $homeResponse->assertSee('Daftar Sekarang');
        $homeResponse->assertSee('Download Brosur');
        $homeResponse->assertSee('Pilih prodi');
        $homeResponse->assertSee('Masih bingung memilih program studi?');
        $homeResponse->assertSee('Diskusikan rencana studimu sekarang');
        $homeResponse->assertSee('Konsultasi Gratis');
        $homeResponse->assertSee('Tes Minat dan Bakat');
        // Verify seeded closed track ("Jalur Early Bird Gelombang Awal") remains visible on /pmb Home alongside open tracks
        $homeResponse->assertSee('Jalur Reguler Gelombang 1');
        $homeResponse->assertSee('Jalur Early Bird Gelombang Awal');
        $homeResponse->assertSee('Tutup');
        $homeResponse->assertSee('Daftar sebagai peminat');
        $homeResponse->assertSee('Pertanyaan yang Sering Diajukan (FAQ)');
        $homeResponse->assertSee('Informasi dan Berita');
        $homeResponse->assertSee('pmb-search-modal', false);
        $homeResponse->assertSee(url('/gate/login'));
        $homeResponse->assertSee('Informatics');
        $homeResponse->assertSee('wa.me/');

        // Study Program Catalog (/pmb/programs) with solid-primary hero & SEVIMA horizontal row cards
        $catalogResponse = $this->get('/pmb/programs');
        $catalogResponse->assertOk();
        $catalogResponse->assertSee('bg-primary-600 py-14 text-white dark:bg-primary-900 dark:text-white', false);
        $catalogResponse->assertDontSee('bg-gradient-', false);
        $catalogResponse->assertSee('Informatics');
        $catalogResponse->assertSee('Master of Informatics');
        $catalogResponse->assertSee('Pilih prodi');
        $catalogResponse->assertSee(route('pmb.programs.show', ['slug' => $informatics->slug]), false);

        // Study Program Detail (/pmb/programs/{slug})
        $detailResponse = $this->get('/pmb/programs/'.$informatics->slug);
        $detailResponse->assertOk();
        $detailResponse->assertSee('Informatics');
        $detailResponse->assertSee('S.Kom.');
        $detailResponse->assertSee('144');
        $detailResponse->assertSee('/pmb/register?program='.$informatics->slug);

        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();

        // Admission Tracks Directory (/pmb/tracks) shows both open ("Dibuka") and closed ("Tutup") seeded tracks
        $tracksResponse = $this->get('/pmb/tracks');
        $tracksResponse->assertOk();
        $tracksResponse->assertSee('Jalur Reguler Gelombang 1');
        $tracksResponse->assertSee('Jalur Prestasi &amp; Nilai Rapor', false);
        $tracksResponse->assertSee('Jalur Early Bird Gelombang Awal');
        $tracksResponse->assertSee('Dibuka');
        $tracksResponse->assertSee('Tutup');
        $tracksResponse->assertSee('Daftar sekarang');
        $tracksResponse->assertSee('Daftar sebagai peminat');
        $tracksResponse->assertSee('Mulai kuliah');
        $tracksResponse->assertSee('Formulir');
        $tracksResponse->assertSee('Sistem Kuliah');
        $tracksResponse->assertSee('Regular Track');
        $tracksResponse->assertSee('KIP-Kuliah Track');

        // Track Detail (/pmb/tracks/{track}) with 3 summary cards & right-side Program Selector
        $trackDetailResponse = $this->get('/pmb/tracks/'.$regularTrack->getKey());
        $trackDetailResponse->assertOk();
        $trackDetailResponse->assertSee('Regular Track');
        $trackDetailResponse->assertSee('Pilih Program Studi');
        $trackDetailResponse->assertSee('Lanjutkan mendaftar');
        $trackDetailResponse->assertDontSee('bg-gradient-', false);

        // Promo & Tuition (/pmb/promo), FAQ (/pmb/faq), and News (/pmb/news)
        $this->get('/pmb/promo')->assertOk()->assertSee('KIP-Kuliah Track')->assertDontSee('bg-gradient-', false);
        $this->get('/pmb/faq')->assertOk()->assertSee('ID Pendaftar')->assertDontSee('bg-gradient-', false);
        $this->get('/pmb/news')->assertOk()->assertSee('Wave 1')->assertDontSee('bg-gradient-', false);

        // Visiting /pmb/register without ?track= cleanly redirects to /pmb/tracks
        $this->get('/pmb/register')->assertRedirect(route('pmb.tracks'));

        // Visiting /pmb/register with a valid open track renders the structured SEVIMA registration form
        $registerResponse = $this->get(route('pmb.register', [
            'track' => $regularTrack->getKey(),
            'program' => $informatics->getKey(),
        ]));
        $registerResponse->assertOk();
        $registerResponse->assertSee('Formulir Pendaftaran');
        $registerResponse->assertSee('Kamu Memilih Jalur Pendaftaran');
        $registerResponse->assertSee('Informasi Pribadi');
        $registerResponse->assertSee('Asal Sekolah');
        $registerResponse->assertSee('Pilihan Program Studi');
        $registerResponse->assertDontSee('bg-gradient-', false);
    }

    public function test_closed_track_flow_renders_interest_cta_and_saves_prospective_lead_visible_in_admission_panel(): void
    {
        app()->setLocale('id');

        $period = AcademicPeriod::query()->active()->firstOrFail();
        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $systems = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();

        $closedWave = AdmissionWave::query()->create([
            'academic_period_id' => $period->getKey(),
            'code' => 'WAVE-CLOSED-TEST',
            'name' => 'Gelombang Tutup 2025',
            'wave_number' => 9,
            'degree_level' => 'S1',
            'start_date' => now()->subMonths(4)->toDateString(),
            'end_date' => now()->subMonths(2)->toDateString(),
            'start_lecture_date' => now()->addMonths(2)->toDateString(),
            'registration_fee' => 250000,
            'reregistration_fee' => 1500000,
            'nim_prefix' => '202501',
            'nim_sequence_length' => 4,
            'nim_last_sequence' => 0,
            'is_active' => true,
        ]);

        $closedTrack = AdmissionTrack::query()->create([
            'code' => 'CLOSED_EARLY',
            'name' => 'Jalur Early Bird Tutup',
            'type' => \App\Enums\AdmissionTrackType::Regular,
            'degree_level' => 'S1',
            'learning_system' => 'Reguler',
            'short_summary' => 'Jalur gelombang awal yang sudah ditutup.',
            'is_active' => true,
        ]);

        // /pmb/tracks displays "Daftar sebagai peminat" linking to /pmb/tracks/{track}/interest for closed track
        $this->get('/pmb/tracks?status=closed')
            ->assertOk()
            ->assertSee('Jalur Early Bird Tutup')
            ->assertSee('Daftar sebagai peminat')
            ->assertSee(route('pmb.tracks.interest', ['track' => $closedTrack->getKey(), 'wave' => $closedWave->getKey()]), false);

        // Attempting to access /pmb/register with a closed track redirects cleanly to /pmb/tracks
        $this->get(route('pmb.register', ['track' => $closedTrack->getKey(), 'wave' => $closedWave->getKey()]))
            ->assertRedirect(route('pmb.tracks'));

        // Loading /pmb/tracks/{track}/interest displays closed notice, solid-primary hero, and form
        $this->get(route('pmb.tracks.interest', ['track' => $closedTrack->getKey(), 'wave' => $closedWave->getKey()]))
            ->assertOk()
            ->assertSee('Periode ini sudah tutup, tinggalkan datamu dulu.')
            ->assertSee('Daftar sebagai peminat')
            ->assertSee('Data peminat')
            ->assertDontSee('bg-gradient-', false);

        // Submitting TrackInterestForm persists lead into admission_interests and renders confirmation
        Livewire::withQueryParams(['wave' => $closedWave->getKey()])
            ->test(TrackInterestForm::class, ['track' => $closedTrack])
            ->set('fullName', 'Sinta Permata')
            ->set('whatsappNumber', '081299887766')
            ->set('email', 'sinta.permata@example.test')
            ->set('birthDate', '2007-06-18')
            ->set('schoolOrigin', 'SMA Negeri 1 Bandung')
            ->set('degreeLevel', 'S1')
            ->set('plannedEntryYear', '2027/2028')
            ->set('firstStudyProgramId', (string) $informatics->getKey())
            ->set('secondStudyProgramId', (string) $systems->getKey())
            ->set('consentGiven', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true)
            ->assertSee('Data Peminat Berhasil Dikirim');

        $interest = AdmissionInterest::query()->where('whatsapp_number', '081299887766')->first();
        $this->assertNotNull($interest);
        $this->assertSame($closedTrack->getKey(), $interest->admission_track_id);
        $this->assertSame('Sinta Permata', $interest->full_name);
        $this->assertSame('SMA Negeri 1 Bandung', $interest->school_origin);
        $this->assertSame($informatics->getKey(), $interest->first_study_program_id);
        $this->assertSame($systems->getKey(), $interest->second_study_program_id);
        $this->assertTrue($interest->consent_given);

        // Read-only AdmissionInterestResource is accessible to admission_admin inside /admission
        $admissionAdmin = User::factory()->create(['is_active' => true]);
        $admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
        $this->actingAs($admissionAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admission'));

        Livewire::test(ListAdmissionInterests::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$interest]);
    }

    public function test_open_track_detail_program_selector_redirects_to_register_with_track_and_program(): void
    {
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        Livewire::withQueryParams(['wave' => $wave->getKey()])
            ->test(TrackDetail::class, ['track' => $regularTrack])
            ->assertSet('canProceed', false)
            ->set('selectedProgramId', (string) $informatics->getKey())
            ->assertSet('canProceed', true)
            ->call('proceedToRegistration')
            ->assertRedirect(route('pmb.register', [
                'track' => $regularTrack->getKey(),
                'program' => $informatics->getKey(),
                'wave' => $wave->getKey(),
            ]));
    }

    public function test_dynamic_announcements_and_faqs_managed_in_admission_panel_render_on_public_pmb_pages(): void
    {
        $admissionAdmin = User::factory()->create(['is_active' => true]);
        $admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
        $this->actingAs($admissionAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admission'));

        // Create a published Information & News announcement via AdmissionAnnouncementResource
        Livewire::test(CreateAdmissionAnnouncement::class)
            ->fillForm([
                'title' => 'Pengumuman Jadwal Ujian Mandiri 2026',
                'slug' => 'pengumuman-jadwal-ujian-mandiri-2026',
                'category' => 'Announcement',
                'excerpt' => 'Jadwal resmi pelaksanaan seleksi mandiri tersedia di sini.',
                'content' => '<p>Peserta wajib hadir <strong>30 menit sebelum ujian</strong> dimulai.</p>',
                'is_published' => true,
                'published_at' => now()->subMinute()->toDateTimeString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        // Create an unpublished draft announcement that must remain hidden publicly
        AdmissionAnnouncement::query()->create([
            'title' => 'Draft Rahasia Belum Terbit',
            'slug' => 'draft-rahasia-belum-terbit',
            'category' => 'Information',
            'content' => '<p>Belum dipublikasikan.</p>',
            'is_published' => false,
            'published_at' => now(),
        ]);

        // Create a published FAQ via AdmissionFaqResource
        Livewire::test(CreateAdmissionFaq::class)
            ->fillForm([
                'question' => 'Apakah pendaftar bisa mengubah pilihan program studi?',
                'answer' => 'Pilihan program studi dapat diubah sebelum melakukan finalisasi data pada Portal Pendaftar.',
                'category' => 'General',
                'sort_order' => 0,
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        // Create an unpublished draft FAQ that must remain hidden publicly
        AdmissionFaq::query()->create([
            'question' => 'Pertanyaan Draft Tersembunyi?',
            'answer' => 'Tidak boleh muncul di publik.',
            'category' => 'General',
            'sort_order' => 1,
            'is_published' => false,
        ]);

        // Verify published items appear dynamically on /pmb, /pmb/news, /pmb/news/{slug}, and /pmb/faq
        $this->get('/pmb')
            ->assertOk()
            ->assertSee('Pengumuman Jadwal Ujian Mandiri 2026')
            ->assertSee('Apakah pendaftar bisa mengubah pilihan program studi?')
            ->assertDontSee('Draft Rahasia Belum Terbit')
            ->assertDontSee('Pertanyaan Draft Tersembunyi?');

        $this->get('/pmb/news')
            ->assertOk()
            ->assertSee('Pengumuman Jadwal Ujian Mandiri 2026')
            ->assertSee(route('pmb.news.show', ['slug' => 'pengumuman-jadwal-ujian-mandiri-2026']), false)
            ->assertDontSee('Draft Rahasia Belum Terbit')
            ->assertDontSee('bg-gradient-', false);

        $this->get('/pmb/news/pengumuman-jadwal-ujian-mandiri-2026')
            ->assertOk()
            ->assertSee('Pengumuman Jadwal Ujian Mandiri 2026')
            ->assertSee('30 menit sebelum ujian')
            ->assertDontSee('bg-gradient-', false);

        $this->get('/pmb/news/draft-rahasia-belum-terbit')->assertNotFound();

        $this->get('/pmb/faq')
            ->assertOk()
            ->assertSee('Apakah pendaftar bisa mengubah pilihan program studi?')
            ->assertSee('finalisasi data pada Portal Pendaftar')
            ->assertDontSee('Pertanyaan Draft Tersembunyi?')
            ->assertDontSee('bg-gradient-', false);
    }

    public function test_announcement_cards_render_uploaded_thumbnail_image_or_heroicon_newspaper_fallback(): void
    {
        $withThumbnail = AdmissionAnnouncement::query()->create([
            'title' => 'Pengumuman Dengan Thumbnail Resmi',
            'slug' => 'pengumuman-dengan-thumbnail-resmi',
            'category' => 'Information',
            'excerpt' => 'Pengumuman ini memiliki gambar thumbnail.',
            'thumbnail_path' => 'announcements/thumbnails/banner-2026.jpg',
            'content' => '<p>Konten berita dengan thumbnail resmi.</p>',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $withoutThumbnail = AdmissionAnnouncement::query()->create([
            'title' => 'Pengumuman Tanpa Thumbnail Fallback',
            'slug' => 'pengumuman-tanpa-thumbnail-fallback',
            'category' => 'Announcement',
            'excerpt' => 'Pengumuman ini menggunakan fallback icon newspaper.',
            'thumbnail_path' => null,
            'content' => '<p>Konten berita tanpa thumbnail.</p>',
            'is_published' => true,
            'published_at' => now()->subSeconds(30),
        ]);

        $this->assertNotNull($withThumbnail->thumbnail_url);
        $this->assertStringContainsString('announcements/thumbnails/banner-2026.jpg', $withThumbnail->thumbnail_url);
        $this->assertNull($withoutThumbnail->thumbnail_url);

        // /pmb Home renders both the uploaded thumbnail <img> and the heroicon-o-newspaper fallback
        $this->get('/pmb')
            ->assertOk()
            ->assertSee($withThumbnail->thumbnail_url, false)
            ->assertSee('data-announcement-thumbnail-fallback', false);

        // /pmb/news renders both the uploaded thumbnail <img> and the fallback
        $this->get('/pmb/news')
            ->assertOk()
            ->assertSee($withThumbnail->thumbnail_url, false)
            ->assertSee('data-announcement-thumbnail-fallback', false);

        // Detail page with thumbnail renders <img> and omits fallback
        $this->get('/pmb/news/'.$withThumbnail->slug)
            ->assertOk()
            ->assertSee($withThumbnail->thumbnail_url, false)
            ->assertDontSee('data-announcement-thumbnail-fallback', false);

        // Detail page without thumbnail renders fallback container
        $this->get('/pmb/news/'.$withoutThumbnail->slug)
            ->assertOk()
            ->assertSee('data-announcement-thumbnail-fallback', false);
    }

    public function test_direct_channel_midtrans_snap_sends_enabled_payments_and_dispatches_open_snap_event_on_invoice_page(): void
    {
        Mail::fake();

        $integration = app(IntegrationSettings::class);
        $integration->midtrans_environment = 'sandbox';
        $integration->midtrans_server_key = 'SB-Mid-server-DIRECT-CHANNEL-TEST';
        $integration->midtrans_client_key = 'SB-Mid-client-DIRECT-CHANNEL-TEST';
        $integration->save();

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::sequence()
                ->push(['token' => 'snap-token-qris-001', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-qris-001'], 201)
                ->push(['token' => 'snap-token-bri-va-002', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-bri-va-002'], 201),
        ]);

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();

        Livewire::withQueryParams([
            'track' => $regularTrack->getKey(),
            'program' => $program->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Tariq Alamsyah')
            ->set('gender', Gender::Male->value)
            ->set('nationalIdNumber', '3171011005070077')
            ->set('email', 'tariq.snap@example.test')
            ->set('phone', '081288776655')
            ->set('dateOfBirth', '2007-05-10')
            ->set('birthPlace', 'Jakarta')
            ->set('nationality', 'Indonesia')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', 'SMAN 3 Jakarta')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2026')
            ->call('submit')
            ->assertHasNoErrors();

        $applicant = Applicant::query()->where('email', 'tariq.snap@example.test')->firstOrFail();
        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->firstOrFail();

        // Invoice page renders all 7 payment channels without gradients
        $this->get(route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]))
            ->assertOk()
            ->assertSee('Pilih Metode Pembayaran')
            ->assertSee('QRIS')
            ->assertSee('BRI Virtual Account')
            ->assertSee('BCA Virtual Account')
            ->assertSee('BNI Virtual Account')
            ->assertSee('Mandiri Virtual Account')
            ->assertSee('Permata Virtual Account')
            ->assertSee('GoPay')
            ->assertDontSee('bg-gradient-', false);

        // Selecting QRIS sends enabled_payments: ["qris"] and dispatches open-midtrans-snap
        $qrisTest = Livewire::test(ApplicantInvoicePage::class, ['registrationNumber' => $applicant->registration_number])
            ->call('payWithChannel', 'qris')
            ->assertSet('snapToken', 'snap-token-qris-001')
            ->assertDispatched('open-midtrans-snap', token: 'snap-token-qris-001', channel: 'qris');

        $qrisOrderId = $qrisTest->get('snapOrderId');
        $this->assertStringContainsString('QRIS', (string) $qrisOrderId);

        // Switching to BRI Virtual Account generates a distinct order_id, sends enabled_payments: ["bri_va"], and dispatches open-midtrans-snap
        $briTest = Livewire::test(ApplicantInvoicePage::class, ['registrationNumber' => $applicant->registration_number])
            ->call('payWithChannel', 'bri_va')
            ->assertSet('snapToken', 'snap-token-bri-va-002')
            ->assertDispatched('open-midtrans-snap', token: 'snap-token-bri-va-002', channel: 'bri_va');

        $briOrderId = $briTest->get('snapOrderId');
        $this->assertStringContainsString('BRIVA', (string) $briOrderId);
        $this->assertNotSame($qrisOrderId, $briOrderId);

        Http::assertSentCount(2);

        Http::assertSent(static function (HttpClientRequest $request): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && ($request['enabled_payments'] ?? null) === ['qris'];
        });

        Http::assertSent(static function (HttpClientRequest $request): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && ($request['enabled_payments'] ?? null) === ['bri_va'];
        });

        // Verify MidtransSnapService webhook settles invoice using the channel-specific order_id
        $grossAmount = number_format((float) $invoice->fresh()->total_payable, 2, '.', '');
        $signature = hash('sha512', $briOrderId.'200'.$grossAmount.'SB-Mid-server-DIRECT-CHANNEL-TEST');

        app(MidtransSnapService::class)->handleWebhook([
            'order_id' => $briOrderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-direct-va-999',
            'payment_type' => 'bank_transfer',
        ]);

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
    }

    public function test_public_pmb_locale_toggle_and_livewire_filters_work_cleanly(): void
    {
        $this->get('/pmb/locale/en')->assertRedirect();
        $this->get('/pmb')->assertOk()->assertSee('Register Now');

        $this->get('/pmb/locale/id')->assertRedirect();
        $this->get('/pmb')->assertOk()->assertSee('Daftar Sekarang');

        Livewire::test(PmbHome::class)
            ->call('selectDegreeTab', 'S2')
            ->assertSee('Master of Informatics')
            ->assertDontSee('Information Systems');

        Livewire::test(ProgramCatalog::class)
            ->set('search', 'Accounting')
            ->assertSee('Accounting')
            ->assertDontSee('Master of Informatics');

        $tracksComponent = Livewire::test(TracksDirectory::class)
            ->call('selectDegree', 'S2')
            ->assertSee('Postgraduate Regular Track')
            ->assertDontSee('Wave 1 — Undergraduate 2026/2027');

        $offerings = $tracksComponent->get('offerings');
        $this->assertCount(1, $offerings);
        $this->assertSame('POSTGRAD_REGULAR', $offerings[0]['track_code']);
    }

    public function test_pmb_search_modal_renders_default_categories_and_filters_programs_and_tracks_dynamically(): void
    {
        app()->setLocale('id');

        $informatics = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();

        // Empty query shows default SEVIMA category shortcuts with dynamic counts
        Livewire::test(PmbSearchModal::class)
            ->assertOk()
            ->assertSee('Cari lewat kategori')
            ->assertSee('Program Studi')
            ->assertSee('Jalur Pendaftaran')
            ->assertSee('Biaya Kuliah')
            ->assertSee('Brosur biaya tiap prodi')
            ->assertSee(route('pmb.programs'), false)
            ->assertSee(route('pmb.tracks'), false)
            ->assertSee(route('pmb.promo'), false);

        // Typing a study program keyword dynamically displays matching program links
        Livewire::test(PmbSearchModal::class)
            ->set('search', 'Informatics')
            ->assertSee('Informatics')
            ->assertSee(route('pmb.programs.show', ['slug' => $informatics->slug]), false)
            ->assertDontSee('Cari lewat kategori');

        // Typing an admission track keyword dynamically displays matching track links
        Livewire::test(PmbSearchModal::class)
            ->set('search', 'KIP-Kuliah')
            ->assertSee('KIP-Kuliah Track')
            ->assertSee(route('pmb.tracks.show', ['track' => $kipkTrack->getKey()]), false);
    }

    public function test_three_step_registration_wizard_creates_user_applicant_and_unpaid_invoice_for_regular_track(): void
    {
        Mail::fake();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $secondProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();

        $component = Livewire::withQueryParams([
            'track' => $regularTrack->getKey(),
            'program' => $program->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->assertSet('firstStudyProgramId', (string) $program->getKey())
            ->set('fullName', 'Aulia Rahman')
            ->set('gender', Gender::Male->value)
            ->set('phone', '081234567899')
            ->set('email', 'aulia.rahman@example.test')
            ->set('dateOfBirth', '2007-05-12')
            ->set('birthPlace', 'Jakarta')
            ->set('nationality', 'Indonesia')
            ->set('nationalIdNumber', '3171011205070099')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMA')
            ->set('schoolNpsnName', '20100123 — SMAN 1 Jakarta')
            ->set('schoolMajor', 'IPA')
            ->set('graduationYear', '2026')
            ->set('secondStudyProgramId', (string) $secondProgram->getKey())
            ->call('submit')
            ->assertHasNoErrors();

        /** @var User|null $user */
        $user = User::query()->where('email', 'aulia.rahman@example.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(UserRole::Applicant->value));
        $this->assertTrue(Hash::check('12052007', $user->password));
        $this->assertGuest();

        /** @var Applicant|null $applicant */
        $applicant = Applicant::query()->where('user_id', $user->getKey())->first();
        $this->assertNotNull($applicant);
        $this->assertSame($applicant->registration_number, $user->username);
        $this->assertSame(ApplicantStatus::Draft, $applicant->status);
        $this->assertSame('Aulia Rahman', $applicant->full_name);
        $this->assertSame(Gender::Male, $applicant->gender);
        $this->assertSame('Jakarta', $applicant->birth_place);
        $this->assertSame('Indonesia', $applicant->nationality);
        $this->assertSame('3171011205070099', $applicant->national_id_number);
        $this->assertSame((string) $province->getKey(), $applicant->school_province_id);
        $this->assertSame((string) $regency->getKey(), $applicant->school_regency_id);
        $this->assertSame('SMA', $applicant->school_type);
        $this->assertSame('20100123 — SMAN 1 Jakarta', $applicant->school_npsn_name);
        $this->assertSame('IPA', $applicant->school_major);
        $this->assertSame(2026, $applicant->graduation_year);
        $this->assertSame($program->getKey(), $applicant->first_choice_program_id);
        $this->assertSame($secondProgram->getKey(), $applicant->second_choice_program_id);
        $this->assertSame($secondProgram->getKey(), $applicant->second_study_program_id);
        $this->assertSame($wave->getKey(), $applicant->admission_wave_id);
        $this->assertSame($regularTrack->getKey(), $applicant->admission_track_id);

        $component->assertRedirect(route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]));

        Mail::assertSent(ApplicantCredentialsMail::class, static function (ApplicantCredentialsMail $mail) use ($applicant): bool {
            return $mail->hasTo('aulia.rahman@example.test')
                && $mail->registrationNumber === $applicant->registration_number
                && $mail->initialPin === '12052007';
        });

        /** @var Invoice|null $invoice */
        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->first();
        $this->assertNotNull($invoice);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame('250000.00', (string) $invoice->net_amount);
    }

    public function test_three_step_registration_wizard_auto_waives_form_invoice_for_free_kipk_track(): void
    {
        Mail::fake();

        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();
        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();

        $component = Livewire::withQueryParams([
            'track' => $kipkTrack->getKey(),
            'program' => $program->getKey(),
            'wave' => $wave->getKey(),
        ])
            ->test(RegistrationWizard::class)
            ->set('fullName', 'Bagas Pratama')
            ->set('gender', Gender::Male->value)
            ->set('nationalIdNumber', '3273011508080088')
            ->set('email', 'bagas.kipk@example.test')
            ->set('phone', '081398765432')
            ->set('dateOfBirth', '2008-08-15')
            ->set('birthPlace', 'Bandung')
            ->set('nationality', 'Indonesia')
            ->set('schoolProvinceId', (string) $province->getKey())
            ->set('schoolRegencyId', (string) $regency->getKey())
            ->set('schoolType', 'SMK')
            ->set('schoolNpsnName', 'SMKN 2 Bandung')
            ->set('schoolMajor', 'Kejuruan / Lainnya')
            ->set('graduationYear', '2026')
            ->call('submit')
            ->assertHasNoErrors();

        /** @var User $user */
        $user = User::query()->where('email', 'bagas.kipk@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('15082008', $user->password));

        /** @var Applicant $applicant */
        $applicant = Applicant::query()->where('user_id', $user->getKey())->firstOrFail();
        $component->assertRedirect(route('pmb.invoice', ['registrationNumber' => $applicant->registration_number]));

        Mail::assertSent(ApplicantCredentialsMail::class, static fn (ApplicantCredentialsMail $mail): bool => $mail->hasTo('bagas.kipk@example.test'));

        /** @var Invoice|null $invoice */
        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->first();
        $this->assertNotNull($invoice);
        $this->assertSame(InvoiceStatus::Waived, $invoice->status);
        $this->assertSame('0.00', (string) $invoice->total_payable);
        $this->assertNotNull($invoice->paid_at);
    }

    public function test_authenticated_applicant_can_view_journey_page_and_update_biodata_and_cascading_region(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $kipkTrack = AdmissionTrack::query()->where('code', 'KIPK')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $religion = Religion::query()->firstOrFail();

        $province = Region::query()->ofLevel(RegionLevel::Province)->firstOrFail();
        $regency = Region::query()->ofLevel(RegionLevel::Regency)->where('parent_id', $province->getKey())->firstOrFail();
        $district = Region::query()->ofLevel(RegionLevel::District)->where('parent_id', $regency->getKey())->firstOrFail();

        $applicantUser = User::factory()->create([
            'name' => 'Dina Marlina',
            'email' => 'dina.journey@example.test',
            'locale' => 'en',
            'is_active' => true,
        ]);
        $applicantUser->assignRole(UserRole::Applicant->value);

        $applicant = Applicant::query()->create([
            'user_id' => $applicantUser->getKey(),
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $kipkTrack->getKey(),
            'registration_number' => 'PMB-JOURNEY-001',
            'full_name' => 'Dina Marlina',
            'national_id_number' => '3171014404070007',
            'email' => 'dina.journey@example.test',
            'phone' => '081211112222',
            'first_choice_program_id' => $program->getKey(),
            'status' => ApplicantStatus::Draft,
            'is_reregistered' => false,
        ]);

        $this->actingAs($applicantUser);
        Filament::setCurrentPanel(Filament::getPanel('spmbfront'));

        // Visiting /spmbfront renders the 5-step Applicant Journey Custom Page without /gate Switch Module.
        $response = $this->get('/spmbfront');
        $response->assertOk();
        $response->assertSee('PMB-JOURNEY-001');
        $response->assertSee('Form Payment');
        $response->assertSee('Complete Biodata & Region');
        $response->assertSee('Upload Required Documents');
        $response->assertSee('Selection Result & Re-Registration');
        $response->assertSee('Enrollment Status');

        Livewire::test(ApplicantJourneyPage::class)
            ->call('selectStep', 2)
            ->fillForm([
                'first_choice_program_id' => $program->getKey(),
                'full_name' => 'Dina Marlina Updated',
                'national_id_number' => '3171014404070007',
                'gender' => Gender::Female->value,
                'birth_place' => 'Surabaya',
                'birth_date' => '2007-04-04',
                'religion_id' => $religion->getKey(),
                'mother_name' => 'Kartini Dewi',
                'phone' => '081211112222',
                'email' => 'dina.journey@example.test',
                'province_region_id' => $province->getKey(),
                'regency_region_id' => $regency->getKey(),
                'district_region_id' => $district->getKey(),
                'village' => 'Menteng',
                'rt' => '001',
                'rw' => '004',
                'street_address' => 'Jl. Cendana No. 25',
            ])
            ->call('saveBiodata')
            ->assertHasNoFormErrors();

        $applicant->refresh();
        $this->assertSame('Dina Marlina Updated', $applicant->full_name);
        $this->assertSame('Kartini Dewi', $applicant->mother_name);
        $this->assertSame($province->getKey(), $applicant->province_region_id);
        $this->assertSame($regency->getKey(), $applicant->regency_region_id);
        $this->assertSame($district->getKey(), $applicant->district_region_id);
        $this->assertSame($district->feeder_region_id, $applicant->feeder_region_id);
    }

    public function test_enrolled_applicant_sees_generated_nim_and_student_portal_notice_on_journey_page(): void
    {
        $wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $track = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $program = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();

        $enrolledUser = User::factory()->create(['locale' => 'en', 'is_active' => true]);
        $enrolledUser->assignRole(UserRole::Applicant->value);

        Applicant::query()->create([
            'user_id' => $enrolledUser->getKey(),
            'admission_wave_id' => $wave->getKey(),
            'admission_track_id' => $track->getKey(),
            'registration_number' => 'PMB-ENROLLED-009',
            'full_name' => 'Rizky Saputra',
            'email' => $enrolledUser->email,
            'first_choice_program_id' => $program->getKey(),
            'accepted_program_id' => $program->getKey(),
            'status' => ApplicantStatus::Enrolled,
            'is_reregistered' => true,
            'nim' => '2026IF9001',
        ]);

        $this->actingAs($enrolledUser);
        app()->setLocale('en');
        Filament::setCurrentPanel(Filament::getPanel('spmbfront'));

        Livewire::test(ApplicantJourneyPage::class)
            ->assertSet('activeStep', 5)
            ->assertSee('2026IF9001')
            ->assertSee('Open Student Portal');
    }

    public function test_zero_blade_php_directives_and_zero_pmb_gradients_exist_across_all_views(): void
    {
        $bladeFiles = File::allFiles(resource_path('views'));
        $offendingPhp = [];
        $offendingGradients = [];

        foreach ($bladeFiles as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = File::get($file->getPathname());
            $relative = str_replace('\\', '/', $file->getRelativePathname());

            if (preg_match('/@php\b/i', $contents) === 1) {
                $offendingPhp[] = $relative;
            }

            if (str_starts_with($relative, 'livewire/pmb/') && preg_match('/\bbg-gradient-/i', $contents) === 1) {
                $offendingGradients[] = $relative;
            }
        }

        $this->assertSame([], $offendingPhp, 'Found forbidden @php directives in Blade templates: '.implode(', ', $offendingPhp));
        $this->assertSame([], $offendingGradients, 'Found forbidden bg-gradient classes in PMB templates: '.implode(', ', $offendingGradients));
    }
}
