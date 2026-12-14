<?php

namespace Tests\Feature\Admission;

use App\Enums\QuestionnaireAnswerType;
use App\Enums\UserRole;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\QuestionnaireQuestions\Pages\ManageQuestionnaireQuestions;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\QuestionnaireQuestions\QuestionnaireQuestionResource;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements\SelectionRequirementResource;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodQuestionnaires;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodRequirements;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodSelectionComposition;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodSelections;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodStudyPrograms;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodTariffs;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackQuestionnaire;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Admission\AdmissionTrackSelection;
use App\Models\Admission\AdmissionTrackSelectionComposition;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\AdmissionTrackTariff;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RefQuestionnaireAnswer;
use App\Models\Reference\RefQuestionnaireQuestion;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * End-to-end Feature & Livewire tests for:
 * - Master Pertanyaan Kuesioner (QuestionnaireQuestionResource) under Referensi > Pelengkap
 * - All 6 remaining Periode Pendaftaran sub-tabs (Tarif Formulir, Program Studi,
 *   Seleksi Pendaftaran, Komposisi Seleksi, Syarat Pendaftaran, and Kuesioner).
 */
class SpmbPeriodSubTabsAndQuestionnaireTest extends TestCase
{
    use RefreshDatabase;

    private User $admissionAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admissionAdmin = User::factory()->create([
            'name' => 'SPMB Period SubTabs Admin',
            'email' => 'spmb.subtabs@siakad.test',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $this->admissionAdmin->assignRole(UserRole::AdmissionAdmin->value);
    }

    public function test_questionnaire_question_resource_crud_with_inline_answers_repeater(): void
    {
        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        // Seeded realistic questions appear in Referensi > Pelengkap > Pertanyaan Kuesioner.
        $this->get(QuestionnaireQuestionResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Pertanyaan Kuesioner')
            ->assertSee('Kode')
            ->assertSee('Pertanyaan')
            ->assertSee('Tipe Jawaban')
            ->assertSee('Poin')
            ->assertSee('Jumlah Pilihan')
            ->assertSee('Darimana anda mengetahui PMB UNU Kalbar?')
            ->assertSee('Seberapa mudah pelayanan Sistem Penerimaan Mahasiswa Baru?')
            ->assertSee('Siapa yang merekomendasikan masuk kampus ini?')
            ->assertSee('Asal pondok pesantren?');

        // Create modal with inline Repeater for Jawaban Kuesioner.
        $livewire = Livewire::test(ManageQuestionnaireQuestions::class)
            ->assertOk()
            ->callAction(CreateAction::class, data: [
                'code' => 'Q99',
                'question' => 'Fasilitas kampus apa yang paling Anda minati?',
                'answer_type' => QuestionnaireAnswerType::MultipleChoice->value,
                'points' => 15.00,
                'is_required' => true,
                'answers' => [
                    ['code' => 'A', 'answer_text' => 'Laboratorium Komputer', 'points' => 5.00],
                    ['code' => 'B', 'answer_text' => 'Perpustakaan Digital', 'points' => 5.00],
                    ['code' => 'C', 'answer_text' => 'Asrama Mahasiswa', 'points' => 5.00],
                ],
            ])
            ->assertHasNoActionErrors();

        /** @var RefQuestionnaireQuestion $created */
        $created = RefQuestionnaireQuestion::query()->where('code', 'Q99')->firstOrFail();
        $this->assertSame('Fasilitas kampus apa yang paling Anda minati?', $created->question);
        $this->assertSame(QuestionnaireAnswerType::MultipleChoice, $created->answer_type);
        $this->assertSame(3, $created->answers()->count());

        // Edit modal updates question metadata and inline answers.
        $livewire->callTableAction(EditAction::class, $created, data: [
            'code' => 'Q99',
            'question' => 'Fasilitas kampus utama yang Anda pilih?',
            'answer_type' => QuestionnaireAnswerType::SingleChoice->value,
            'points' => 20.00,
            'is_required' => false,
            'answers' => [
                ['code' => 'A', 'answer_text' => 'Lab Inovasi', 'points' => 10.00],
                ['code' => 'B', 'answer_text' => 'Co-working Space', 'points' => 10.00],
            ],
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertSame('Fasilitas kampus utama yang Anda pilih?', $created->question);
        $this->assertSame(QuestionnaireAnswerType::SingleChoice, $created->answer_type);
        $this->assertFalse($created->is_required);
        $this->assertSame(2, $created->answers()->count());

        // Delete modal removes the question and cascades to its answers.
        $createdId = $created->getKey();
        $livewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('ref_questionnaire_questions', ['id' => $createdId]);
        $this->assertSame(0, RefQuestionnaireAnswer::query()->where('ref_questionnaire_question_id', $createdId)->count());
    }

    public function test_tab_3_tarif_formulir_renders_summary_and_supports_crud(): void
    {
        $track = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $ipcType = RefProgramType::query()->where('code', 'IPC')->firstOrFail();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(RegistrationPeriodResource::getUrl('tariffs', ['record' => $track]))
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Periode')
            ->assertSee('Jalur Pendaftaran')
            ->assertSee('Tanggal Awal')
            ->assertSee('Gelombang')
            ->assertSee('Sistem Kuliah')
            ->assertSee('Tanggal Akhir')
            ->assertSee('Jenis Program')
            ->assertSee('Nominal Tarif')
            ->assertSee('200.000,00');

        $livewire = Livewire::test(ManageRegistrationPeriodTariffs::class, ['record' => $track->getKey()])
            ->assertOk()
            ->assertActionExists('backToList')
            ->callTableAction(CreateAction::class, data: [
                'ref_program_type_id' => $ipcType->getKey(),
                'amount' => 150000,
                'end_date' => '2026-12-30',
            ])
            ->assertHasNoTableActionErrors();

        /** @var AdmissionTrackTariff $tariff */
        $tariff = AdmissionTrackTariff::query()
            ->where('admission_track_id', $track->getKey())
            ->where('ref_program_type_id', $ipcType->getKey())
            ->firstOrFail();

        $this->assertSame('150000.00', (string) $tariff->amount);
        $this->assertSame('2026-12-30', $tariff->end_date?->toDateString());
        $livewire->assertSee('150.000,00');

        $livewire->callTableAction(EditAction::class, $tariff, data: [
            'ref_program_type_id' => $ipcType->getKey(),
            'amount' => 175000,
            'end_date' => '2026-12-31',
        ])->assertHasNoTableActionErrors();

        $this->assertSame('175000.00', (string) $tariff->fresh()->amount);

        $livewire->callTableAction(DeleteAction::class, $tariff)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_tariffs', ['id' => $tariff->getKey()]);
    }

    public function test_tab_4_program_studi_renders_summary_nim_mask_crud_and_copy_modal(): void
    {
        $sourceTrack = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $targetTrack = AdmissionTrack::query()->where('code', 'RPL_TRANSFER')->firstOrFail();
        $ipaType = RefProgramType::query()->where('code', 'IPA')->firstOrFail();

        AdmissionTrackStudyProgram::query()->where('admission_track_id', $targetTrack->getKey())->delete();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(RegistrationPeriodResource::getUrl('study-programs', ['record' => $sourceTrack]))
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Tambah Data')
            ->assertSee('Salin Data')
            ->assertSee('Periode')
            ->assertSee('Jalur Pendaftaran')
            ->assertSee('Program Studi')
            ->assertSee('Jenis Program')
            ->assertSee('Kuota')
            ->assertSee('Grade')
            ->assertSee('Prefix NIM')
            ->assertSee('***');

        // Copy Data modal from REGULAR_WAVE_1 into RPL_TRANSFER.
        $livewire = Livewire::test(ManageRegistrationPeriodStudyPrograms::class, ['record' => $targetTrack->getKey()])
            ->assertOk()
            ->assertActionExists('backToList')
            ->assertActionExists('copyData')
            ->assertActionExists(CreateAction::class)
            ->callAction('copyData', data: [
                'source_track_id' => $sourceTrack->getKey(),
                'overwrite_existing' => false,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $copied = AdmissionTrackStudyProgram::query()
            ->where('admission_track_id', $targetTrack->getKey())
            ->firstOrFail();

        $livewire->mountTableAction(ViewAction::class, $copied)
            ->assertHasNoTableActionErrors()
            ->unmountTableAction();

        $livewire->callTableAction(EditAction::class, $copied, data: [
            'ref_study_program_id' => $copied->ref_study_program_id,
            'ref_program_type_id' => $ipaType->getKey(),
            'quota' => 99,
            'passing_grade' => 72.50,
            'nim_prefix' => '2026RPL',
            'nim_sequence_digits' => 4,
        ])->assertHasNoTableActionErrors();

        $this->assertSame(99, $copied->fresh()->quota);
        $this->assertSame('2026RPL', $copied->fresh()->nim_prefix);

        $livewire->callTableAction(DeleteAction::class, $copied)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_study_programs', ['id' => $copied->getKey()]);
    }

    public function test_tab_5_seleksi_pendaftaran_filter_notice_crud_and_copy_modal(): void
    {
        $sourceTrack = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $targetTrack = AdmissionTrack::query()->where('code', 'RPL_TRANSFER')->firstOrFail();
        $ifProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'IF')->firstOrFail();
        $siProgram = StudyProgram::query()->withoutUnitScope()->where('code', 'SI')->firstOrFail();
        $kbSelection = RefSelectionType::query()->where('code', 'KB')->firstOrFail();

        AdmissionTrackSelection::query()->where('admission_track_id', $targetTrack->getKey())->delete();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(RegistrationPeriodResource::getUrl('selections', ['record' => $sourceTrack]))
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Salin')
            ->assertSee('Setelah menambahkan Seleksi Pendaftaran, selanjutnya adalah menambahkan Jadwal Seleksi disini')
            ->assertSee('Program Studi')
            ->assertSee('Seleksi')
            ->assertSee('Urutan')
            ->assertSee('Persentase (%)')
            ->assertSee('Tgl. Mulai')
            ->assertSee('Tgl. Selesai');

        $ifSelections = AdmissionTrackSelection::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->where('ref_study_program_id', $ifProgram->getKey())
            ->get();
        $siSelections = AdmissionTrackSelection::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->where('ref_study_program_id', $siProgram->getKey())
            ->get();

        // Top reactive Study Program filter isolates records per study program.
        Livewire::test(ManageRegistrationPeriodSelections::class, ['record' => $sourceTrack->getKey()])
            ->assertOk()
            ->filterTable('ref_study_program_id', $ifProgram->getKey())
            ->assertCanSeeTableRecords($ifSelections)
            ->assertCanNotSeeTableRecords($siSelections);

        // Copy modal + Create / Edit / Delete on target period.
        $targetLivewire = Livewire::test(ManageRegistrationPeriodSelections::class, ['record' => $targetTrack->getKey()])
            ->assertOk()
            ->callAction('copyData', data: [
                'source_track_id' => $sourceTrack->getKey(),
                'overwrite_existing' => false,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertGreaterThan(0, AdmissionTrackSelection::query()->where('admission_track_id', $targetTrack->getKey())->count());

        $targetLivewire->callTableAction(CreateAction::class, data: [
            'ref_study_program_id' => $ifProgram->getKey(),
            'ref_selection_type_id' => $kbSelection->getKey(),
            'sequence_order' => 3,
            'weight_percentage' => 20,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-20',
        ])->assertHasNoTableActionErrors();

        /** @var AdmissionTrackSelection $created */
        $created = AdmissionTrackSelection::query()
            ->where('admission_track_id', $targetTrack->getKey())
            ->where('ref_study_program_id', $ifProgram->getKey())
            ->where('ref_selection_type_id', $kbSelection->getKey())
            ->firstOrFail();

        $targetLivewire->callTableAction(EditAction::class, $created, data: [
            'ref_study_program_id' => $ifProgram->getKey(),
            'ref_selection_type_id' => $kbSelection->getKey(),
            'sequence_order' => 4,
            'weight_percentage' => 35,
            'start_date' => '2026-12-02',
            'end_date' => '2026-12-25',
        ])->assertHasNoTableActionErrors();

        $this->assertSame(4, $created->fresh()->sequence_order);
        $this->assertSame('35.00', (string) $created->fresh()->weight_percentage);

        $targetLivewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_selections', ['id' => $created->getKey()]);
    }

    public function test_tab_6_komposisi_seleksi_filter_crud_and_copy_modal(): void
    {
        $sourceTrack = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $targetTrack = AdmissionTrack::query()->where('code', 'RPL_TRANSFER')->firstOrFail();
        $tpaType = RefSelectionType::query()->where('code', 'TPA')->firstOrFail();
        $wkType = RefSelectionType::query()->where('code', 'WK')->firstOrFail();
        $ipcType = RefProgramType::query()->where('code', 'IPC')->firstOrFail();
        $comp04 = RefSelectionComposition::query()->where('code', '04')->firstOrFail();

        AdmissionTrackSelectionComposition::query()->where('admission_track_id', $targetTrack->getKey())->delete();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(RegistrationPeriodResource::getUrl('selection-composition', ['record' => $sourceTrack]))
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Salin')
            ->assertSee('Jenis Seleksi')
            ->assertSee('Jenis Program')
            ->assertSee('Komposisi')
            ->assertSee('Persentase (%)');

        $tpaCompositions = AdmissionTrackSelectionComposition::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->where('ref_selection_type_id', $tpaType->getKey())
            ->get();

        Livewire::test(ManageRegistrationPeriodSelectionComposition::class, ['record' => $sourceTrack->getKey()])
            ->assertOk()
            ->filterTable('ref_selection_type_id', $tpaType->getKey())
            ->assertCanSeeTableRecords($tpaCompositions)
            ->filterTable('ref_selection_type_id', $wkType->getKey())
            ->assertCanNotSeeTableRecords($tpaCompositions);

        // Copy + Create + Edit + Delete on target period.
        $targetLivewire = Livewire::test(ManageRegistrationPeriodSelectionComposition::class, ['record' => $targetTrack->getKey()])
            ->assertOk()
            ->callAction('copyData', data: [
                'source_track_id' => $sourceTrack->getKey(),
                'overwrite_existing' => false,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertSame($tpaCompositions->count(), AdmissionTrackSelectionComposition::query()->where('admission_track_id', $targetTrack->getKey())->count());

        $targetLivewire->callTableAction(CreateAction::class, data: [
            'ref_selection_type_id' => $wkType->getKey(),
            'ref_program_type_id' => $ipcType->getKey(),
            'ref_selection_composition_id' => $comp04->getKey(),
            'weight_percentage' => 80,
        ])->assertHasNoTableActionErrors();

        /** @var AdmissionTrackSelectionComposition $created */
        $created = AdmissionTrackSelectionComposition::query()
            ->where('admission_track_id', $targetTrack->getKey())
            ->where('ref_selection_type_id', $wkType->getKey())
            ->where('ref_program_type_id', $ipcType->getKey())
            ->firstOrFail();

        $targetLivewire->callTableAction(EditAction::class, $created, data: [
            'ref_selection_type_id' => $wkType->getKey(),
            'ref_program_type_id' => $ipcType->getKey(),
            'ref_selection_composition_id' => $comp04->getKey(),
            'weight_percentage' => 100,
        ])->assertHasNoTableActionErrors();

        $this->assertSame('100.00', (string) $created->fresh()->weight_percentage);

        $targetLivewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_selection_compositions', ['id' => $created->getKey()]);
    }

    public function test_tab_7_syarat_pendaftaran_filter_notice_link_crud_and_copy_modal(): void
    {
        $sourceTrack = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $targetTrack = AdmissionTrack::query()->where('code', 'RPL_TRANSFER')->firstOrFail();
        $admType = RefRequirementType::query()->where('code', 'ADM')->firstOrFail();
        $dfuType = RefRequirementType::query()->where('code', 'DFU')->firstOrFail();
        $bmType = RefRequirementType::query()->where('code', 'BM')->firstOrFail();
        $kipRequirement = RefSelectionRequirement::query()->where('code', 'KIP')->firstOrFail();

        AdmissionTrackRequirement::query()->where('admission_track_id', $targetTrack->getKey())->delete();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(RegistrationPeriodResource::getUrl('requirements', ['record' => $sourceTrack]))
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Salin')
            ->assertSee('Syarat dan kelompok syarat dapat ditambahkan disini')
            ->assertSee(SelectionRequirementResource::getUrl('index'))
            ->assertSee('Jenis Syarat')
            ->assertSee('Syarat')
            ->assertSee('Wajib?')
            ->assertSee('Unggah Dokumen?')
            ->assertSee('Jumlah Dokumen');

        $admReqs = AdmissionTrackRequirement::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->where('ref_requirement_type_id', $admType->getKey())
            ->get();
        $dfuReqs = AdmissionTrackRequirement::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->where('ref_requirement_type_id', $dfuType->getKey())
            ->get();

        Livewire::test(ManageRegistrationPeriodRequirements::class, ['record' => $sourceTrack->getKey()])
            ->assertOk()
            ->filterTable('ref_requirement_type_id', $admType->getKey())
            ->assertCanSeeTableRecords($admReqs)
            ->assertCanNotSeeTableRecords($dfuReqs);

        // Copy + Create + Edit + Delete on target track.
        $targetLivewire = Livewire::test(ManageRegistrationPeriodRequirements::class, ['record' => $targetTrack->getKey()])
            ->assertOk()
            ->callAction('copyData', data: [
                'source_track_id' => $sourceTrack->getKey(),
                'overwrite_existing' => false,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertGreaterThan(0, AdmissionTrackRequirement::query()->where('admission_track_id', $targetTrack->getKey())->count());

        $targetLivewire->callTableAction(CreateAction::class, data: [
            'ref_requirement_type_id' => $bmType->getKey(),
            'ref_selection_requirement_id' => $kipRequirement->getKey(),
            'is_mandatory' => true,
            'requires_upload' => false,
            'document_count' => 3,
        ])->assertHasNoTableActionErrors();

        /** @var AdmissionTrackRequirement $created */
        $created = AdmissionTrackRequirement::query()
            ->where('admission_track_id', $targetTrack->getKey())
            ->where('ref_requirement_type_id', $bmType->getKey())
            ->where('ref_selection_requirement_id', $kipRequirement->getKey())
            ->firstOrFail();

        $this->assertTrue($created->is_mandatory);
        $this->assertFalse($created->requires_upload);
        $this->assertSame(3, $created->document_count);

        $targetLivewire->callTableAction(EditAction::class, $created, data: [
            'ref_requirement_type_id' => $bmType->getKey(),
            'ref_selection_requirement_id' => $kipRequirement->getKey(),
            'is_mandatory' => false,
            'requires_upload' => true,
            'document_count' => 2,
        ])->assertHasNoTableActionErrors();

        $created->refresh();
        $this->assertFalse($created->is_mandatory);
        $this->assertTrue($created->requires_upload);
        $this->assertSame(2, $created->document_count);

        $targetLivewire->callTableAction(DeleteAction::class, $created)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_requirements', ['id' => $created->getKey()]);
    }

    public function test_tab_8_kuesioner_renders_summary_formatted_questions_and_supports_crud(): void
    {
        $track = AdmissionTrack::query()->where('code', 'REGULAR_WAVE_1')->firstOrFail();
        $q10 = RefQuestionnaireQuestion::query()->where('code', '10')->firstOrFail();

        $this->actingAs($this->admissionAdmin);
        app()->setLocale('id');
        Filament::setCurrentPanel(Filament::getPanel('spmb'));

        $this->get(RegistrationPeriodResource::getUrl('questionnaires', ['record' => $track]))
            ->assertOk()
            ->assertSee('Kembali ke Daftar')
            ->assertSee('Periode')
            ->assertSee('Jalur Pendaftaran')
            ->assertSee('Pertanyaan')
            ->assertSee('1 - Darimana anda mengetahui PMB UNU Kalbar?');

        $livewire = Livewire::test(ManageRegistrationPeriodQuestionnaires::class, ['record' => $track->getKey()])
            ->assertOk()
            ->assertActionExists('backToList')
            ->callTableAction(CreateAction::class, data: [
                'ref_questionnaire_question_id' => $q10->getKey(),
            ])
            ->assertHasNoTableActionErrors();

        /** @var AdmissionTrackQuestionnaire $attached */
        $attached = AdmissionTrackQuestionnaire::query()
            ->where('admission_track_id', $track->getKey())
            ->where('ref_questionnaire_question_id', $q10->getKey())
            ->firstOrFail();

        $livewire->assertSee('10 - Asal pondok pesantren?');

        $extraQuestion = RefQuestionnaireQuestion::query()->create([
            'code' => '11',
            'question' => 'Apakah Anda membutuhkan informasi beasiswa?',
            'points' => 5.00,
            'answer_type' => QuestionnaireAnswerType::SingleChoice,
            'is_required' => false,
        ]);

        $livewire->callTableAction(EditAction::class, $attached, data: [
            'ref_questionnaire_question_id' => $extraQuestion->getKey(),
        ])->assertHasNoTableActionErrors();

        $this->assertSame($extraQuestion->getKey(), $attached->fresh()->ref_questionnaire_question_id);
        $this->assertSame($extraQuestion->question, $attached->fresh()->question);

        $livewire->callTableAction(DeleteAction::class, $attached)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('admission_track_questionnaires', ['id' => $attached->getKey()]);
    }
}
