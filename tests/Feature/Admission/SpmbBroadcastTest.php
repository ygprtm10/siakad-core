<?php

namespace Tests\Feature\Admission;

use App\Enums\AdmissionBroadcastStatus;
use App\Enums\ApplicantStatus;
use App\Enums\BroadcastDeliveryStatus;
use App\Enums\BroadcastRecipientType;
use App\Enums\FeeBlockingStage;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Filament\Spmb\Resources\BroadcastResource;
use App\Filament\Spmb\Resources\BroadcastResource\Pages\CreateBroadcast;
use App\Filament\Spmb\Resources\BroadcastResource\Pages\ListBroadcasts;
use App\Filament\Spmb\Resources\BroadcastResource\Pages\ViewBroadcast;
use App\Mail\BroadcastMessageMail;
use App\Models\Admission\AdmissionBroadcast;
use App\Models\Admission\AdmissionBroadcastRecipient;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Finance\FeeType;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Feature and Livewire tests for SPMB Referensi -> Broadcast:
 * - Creating a broadcast via BroadcastResource redirects straight to ViewBroadcast
 * - ListBroadcasts search, status filter, and delete actions
 * - 2-column ViewBroadcast recipient filtering (Pendaftar + Peminat), Select All, deduplicated insertion, and pending removal
 * - Dispatching (Kirim Broadcast & Kirim Ulang) sends BroadcastMessageMail, updates sent_count, and marks status completed.
 */
class SpmbBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    private AdmissionWave $wave;

    private AdmissionTrack $regularTrack;

    private AdmissionTrack $scholarshipTrack;

    private StudyProgram $studyProgram;

    private AcademicPeriod $academicPeriod;

    private FeeType $admissionFormFeeType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Broadcast Admin',
            'email' => 'spmb.broadcast@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);

        $this->academicPeriod = AcademicPeriod::query()->active()->firstOrFail();
        $this->wave = AdmissionWave::query()->where('code', 'WAVE-2026-1')->firstOrFail();
        $this->regularTrack = AdmissionTrack::query()->where('code', 'REGULAR')->firstOrFail();
        $this->scholarshipTrack = AdmissionTrack::query()->where('code', 'SCHOLARSHIP')->firstOrFail();
        $this->studyProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $this->admissionFormFeeType = FeeType::query()
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
            ->firstOrFail();
    }

    public function test_broadcast_resource_navigation_list_and_create_redirects_to_view(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->assertSame('Referensi', BroadcastResource::getNavigationGroup());
        $this->assertNull(BroadcastResource::getNavigationIcon());
        $this->assertSame('Broadcast', BroadcastResource::getNavigationLabel());

        $this->get(BroadcastResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Broadcast')
            ->assertSee('Tambah');

        $this->get(BroadcastResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Simpan')
            ->assertSee('Kirim Email');

        $livewire = Livewire::test(CreateBroadcast::class)
            ->assertOk()
            ->fillForm([
                'title' => 'Undangan Ujian Seleksi Gelombang 1',
                'body' => 'Mohon hadir 30 menit sebelum jadwal ujian dimulai.',
                'send_email' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = AdmissionBroadcast::query()
            ->where('title', 'Undangan Ujian Seleksi Gelombang 1')
            ->firstOrFail();

        $livewire->assertRedirect(BroadcastResource::getUrl('view', ['record' => $created]));

        $this->assertSame(AdmissionBroadcastStatus::InProgress, $created->status);
        $this->assertTrue($created->send_email);
        $this->assertSame(0, $created->total_recipients);
        $this->assertSame(0, $created->sent_count);
        $this->assertSame($this->admissionAdmin->getKey(), $created->created_by);

        $completedBroadcast = AdmissionBroadcast::query()->create([
            'title' => 'Pengumuman Kelulusan Final',
            'body' => 'Selamat kepada seluruh peserta yang dinyatakan lulus.',
            'send_email' => true,
            'status' => AdmissionBroadcastStatus::Completed,
            'total_recipients' => 5,
            'sent_count' => 5,
            'created_by' => $this->admissionAdmin->getKey(),
        ]);

        Livewire::test(ListBroadcasts::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$created, $completedBroadcast])
            ->searchTable('Undangan Ujian')
            ->assertCanSeeTableRecords([$created])
            ->assertCanNotSeeTableRecords([$completedBroadcast])
            ->searchTable('')
            ->filterTable('status', AdmissionBroadcastStatus::Completed->value)
            ->assertCanSeeTableRecords([$completedBroadcast])
            ->assertCanNotSeeTableRecords([$created])
            ->removeTableFilter('status')
            ->callTableAction(DeleteAction::class, $completedBroadcast)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_broadcasts', ['id' => $completedBroadcast->getKey()]);
    }

    public function test_view_broadcast_filters_adds_unique_recipients_and_removes_pending(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $broadcast = AdmissionBroadcast::query()->create([
            'title' => 'Pengingat Verifikasi & Pembayaran Formulir',
            'body' => 'Silakan selesaikan pembayaran formulir pendaftaran Anda.',
            'send_email' => true,
            'status' => AdmissionBroadcastStatus::InProgress,
            'total_recipients' => 0,
            'sent_count' => 0,
            'created_by' => $this->admissionAdmin->getKey(),
        ]);

        $unpaidApplicant = $this->createApplicant([
            'registration_number' => 'PMB20260001',
            'full_name' => 'Ahmad Fauzi',
            'email' => 'ahmad.fauzi@example.test',
            'admission_track_id' => $this->regularTrack->getKey(),
            'status' => ApplicantStatus::Draft,
        ]);
        $this->createFormInvoice($unpaidApplicant, InvoiceStatus::Unpaid);

        $verifiedPassedApplicant = $this->createApplicant([
            'registration_number' => 'PMB20260002',
            'full_name' => 'Siti Nurhaliza',
            'email' => 'siti.nurhaliza@example.test',
            'admission_track_id' => $this->scholarshipTrack->getKey(),
            'status' => ApplicantStatus::Passed,
            'is_reregistered' => true,
        ]);
        $this->createFormInvoice($verifiedPassedApplicant, InvoiceStatus::Paid);

        $interestLead = AdmissionInterest::query()->create([
            'admission_track_id' => $this->regularTrack->getKey(),
            'full_name' => 'Budi Santoso Lead',
            'whatsapp_number' => '081234567890',
            'email' => 'budi.lead@example.test',
            'school_origin' => 'SMAN 1 Bandung',
            'degree_level' => 'S1',
            'planned_entry_year' => $this->academicPeriod->academic_year,
            'first_study_program_id' => $this->studyProgram->getKey(),
            'consent_given' => true,
            'is_contacted' => false,
        ]);

        $this->get(BroadcastResource::getUrl('view', ['record' => $broadcast]))
            ->assertOk()
            ->assertSee('Pilih Penerima')
            ->assertSee('Jumlah Hasil Pencarian')
            ->assertSee('Lihat Penerima')
            ->assertSee('Kirim Broadcast');

        $livewire = Livewire::test(ViewBroadcast::class, ['record' => $broadcast->getKey()])
            ->assertOk()
            ->assertSee('PMB20260001 - AHMAD FAUZI')
            ->assertSee('PMB20260002 - SITI NURHALIZA');

        // Filter applicants by Belum Bayar Formulir + track.
        $livewire
            ->set('selectedTrackId', (string) $this->regularTrack->getKey())
            ->set('selectedStatus', 'form_unpaid')
            ->assertSee('PMB20260001 - AHMAD FAUZI')
            ->assertDontSee('PMB20260002 - SITI NURHALIZA');

        // Select All visible results and add to recipients.
        $livewire
            ->set('selectAll', true)
            ->call('addSelectedRecipients');

        $broadcast->refresh();
        $this->assertSame(1, $broadcast->total_recipients);
        $this->assertDatabaseHas('admission_broadcast_recipients', [
            'admission_broadcast_id' => $broadcast->getKey(),
            'recipient_type' => BroadcastRecipientType::Applicant->value,
            'recipient_id' => $unpaidApplicant->getKey(),
            'recipient_code' => 'PMB20260001',
            'recipient_email' => 'ahmad.fauzi@example.test',
            'delivery_status' => BroadcastDeliveryStatus::Pending->value,
        ]);

        // Re-adding the same applicant must not create duplicate rows.
        $livewire
            ->set('selectedCandidateIds', [(string) $unpaidApplicant->getKey()])
            ->call('addSelectedRecipients');

        $broadcast->refresh();
        $this->assertSame(1, $broadcast->total_recipients);
        $this->assertSame(
            1,
            AdmissionBroadcastRecipient::query()
                ->where('admission_broadcast_id', $broadcast->getKey())
                ->count(),
        );

        // Switch to Peminat (AdmissionInterest), filter Belum Dihubungi, and add lead.
        $livewire
            ->set('recipientType', BroadcastRecipientType::Interest->value)
            ->set('selectedTrackId', '')
            ->set('selectedStatus', 'uncontacted')
            ->assertSee($interestLead->getKey().' - BUDI SANTOSO LEAD')
            ->set('selectedCandidateIds', [(string) $interestLead->getKey()])
            ->call('addSelectedRecipients');

        $broadcast->refresh();
        $this->assertSame(2, $broadcast->total_recipients);

        // Remove the pending interest recipient via View Recipients modal action method.
        $leadRecipient = AdmissionBroadcastRecipient::query()
            ->where('admission_broadcast_id', $broadcast->getKey())
            ->where('recipient_type', BroadcastRecipientType::Interest->value)
            ->firstOrFail();

        $livewire->call('removeRecipient', $leadRecipient->getKey());

        $broadcast->refresh();
        $this->assertSame(1, $broadcast->total_recipients);
        $this->assertDatabaseMissing('admission_broadcast_recipients', ['id' => $leadRecipient->getKey()]);
    }

    public function test_view_broadcast_dispatches_and_resends_emails_updating_sent_count_and_status(): void
    {
        Mail::fake();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $broadcast = AdmissionBroadcast::query()->create([
            'title' => 'Jadwal Daftar Ulang Mahasiswa Baru 2026',
            'body' => 'Harap mengunggah dokumen daftar ulang sebelum tanggal 30.',
            'send_email' => true,
            'status' => AdmissionBroadcastStatus::InProgress,
            'total_recipients' => 0,
            'sent_count' => 0,
            'created_by' => $this->admissionAdmin->getKey(),
        ]);

        $applicantOne = $this->createApplicant([
            'registration_number' => 'PMB20260101',
            'full_name' => 'Rina Kartika',
            'email' => 'rina.kartika@example.test',
            'admission_track_id' => $this->regularTrack->getKey(),
            'status' => ApplicantStatus::Passed,
        ]);
        $applicantTwo = $this->createApplicant([
            'registration_number' => 'PMB20260102',
            'full_name' => 'Doni Saputra',
            'email' => 'doni.saputra@example.test',
            'admission_track_id' => $this->regularTrack->getKey(),
            'status' => ApplicantStatus::Passed,
        ]);

        $interestNoEmail = AdmissionInterest::query()->create([
            'admission_track_id' => $this->regularTrack->getKey(),
            'full_name' => 'Lead Tanpa Email',
            'whatsapp_number' => '081299990000',
            'email' => null,
            'school_origin' => 'SMAN 3 Surabaya',
            'degree_level' => 'S1',
            'planned_entry_year' => $this->academicPeriod->academic_year,
            'first_study_program_id' => $this->studyProgram->getKey(),
            'consent_given' => true,
            'is_contacted' => false,
        ]);

        $livewire = Livewire::test(ViewBroadcast::class, ['record' => $broadcast->getKey()])
            ->set('selectedCandidateIds', [
                (string) $applicantOne->getKey(),
                (string) $applicantTwo->getKey(),
            ])
            ->call('addSelectedRecipients')
            ->set('recipientType', BroadcastRecipientType::Interest->value)
            ->set('selectedCandidateIds', [(string) $interestNoEmail->getKey()])
            ->call('addSelectedRecipients');

        $broadcast->refresh();
        $this->assertSame(3, $broadcast->total_recipients);

        // Initial dispatch sends to pending recipients with valid emails and marks completed.
        $livewire->callAction('sendBroadcast')
            ->assertHasNoActionErrors()
            ->assertNotified();

        Mail::assertSent(BroadcastMessageMail::class, 2);
        Mail::assertSent(BroadcastMessageMail::class, static fn (BroadcastMessageMail $mail): bool => $mail->hasTo('rina.kartika@example.test'));
        Mail::assertSent(BroadcastMessageMail::class, static fn (BroadcastMessageMail $mail): bool => $mail->hasTo('doni.saputra@example.test'));

        $broadcast->refresh();
        $this->assertSame(AdmissionBroadcastStatus::Completed, $broadcast->status);
        $this->assertSame(2, $broadcast->sent_count);
        $this->assertSame(3, $broadcast->total_recipients);

        $this->assertDatabaseHas('admission_broadcast_recipients', [
            'admission_broadcast_id' => $broadcast->getKey(),
            'recipient_id' => $applicantOne->getKey(),
            'delivery_status' => BroadcastDeliveryStatus::Sent->value,
        ]);
        $this->assertDatabaseHas('admission_broadcast_recipients', [
            'admission_broadcast_id' => $broadcast->getKey(),
            'recipient_id' => $interestNoEmail->getKey(),
            'delivery_status' => BroadcastDeliveryStatus::Failed->value,
        ]);

        // Confirmed Kirim Ulang resends to all valid recipients cleanly.
        $livewire->callAction('resendBroadcast')
            ->assertHasNoActionErrors()
            ->assertNotified();

        Mail::assertSent(BroadcastMessageMail::class, 4);
    }

    /**
     * Create a test applicant record with an associated Applicant role user.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function createApplicant(array $overrides): Applicant
    {
        $email = (string) ($overrides['email'] ?? 'applicant.'.uniqid().'@example.test');
        $user = User::factory()->create([
            'name' => (string) ($overrides['full_name'] ?? 'Test Applicant'),
            'email' => $email,
            'is_active' => true,
        ]);
        $user->assignRole(UserRole::Applicant->value);

        return Applicant::query()->create(array_merge([
            'user_id' => $user->getKey(),
            'admission_wave_id' => $this->wave->getKey(),
            'admission_track_id' => $this->regularTrack->getKey(),
            'registration_number' => 'PMB'.random_int(100000, 999999),
            'full_name' => 'Test Applicant',
            'national_id_number' => '317101'.str_pad((string) random_int(1, 9999999999), 10, '0', STR_PAD_LEFT),
            'gender' => Gender::Male,
            'birth_place' => 'Jakarta',
            'birth_date' => '2007-05-10',
            'mother_name' => 'Ibu Test',
            'phone' => '081200001234',
            'email' => $email,
            'first_choice_program_id' => $this->studyProgram->getKey(),
            'status' => ApplicantStatus::Submitted,
            'is_reregistered' => false,
        ], $overrides));
    }

    /**
     * Create an admission-form invoice for the given applicant.
     */
    private function createFormInvoice(Applicant $applicant, InvoiceStatus $status): Invoice
    {
        return Invoice::query()->create([
            'invoice_number' => 'INV-FORM-'.$applicant->getKey().'-'.uniqid(),
            'academic_period_id' => $this->academicPeriod->getKey(),
            'fee_type_id' => $this->admissionFormFeeType->getKey(),
            'blocking_stage' => FeeBlockingStage::AdmissionForm,
            'applicant_id' => $applicant->getKey(),
            'gross_amount' => 250000.00,
            'discount_amount' => 0.00,
            'net_amount' => 250000.00,
            'admin_fee' => 0.00,
            'total_payable' => 250000.00,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => $status,
            'paid_at' => $status === InvoiceStatus::Paid ? now() : null,
        ]);
    }
}
