<?php

namespace App\Filament\Spmbfront\Pages;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegionLevel;
use App\Exceptions\AdmissionException;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\Finance\Invoice;
use App\Models\Reference\Region;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\AdmissionPaymentService;
use App\Services\Admission\ApplicantWorkflowService;
use App\Services\Admission\PmbStorefrontService;
use App\Settings\FinanceSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Guided 5-Step Applicant Journey Custom Page on /spmbfront replacing raw CRUD screens:
 * 1. Form Payment -> 2. Biodata & Cascading Region -> 3. Documents -> 4. Selection & Re-Registration -> 5. Enrollment / NIM.
 *
 * @property-read Schema $form
 */
class ApplicantJourneyPage extends Dashboard
{
    protected static string $routePath = '/';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected string $view = 'filament.spmbfront.pages.applicant-journey-page';

    public int $activeStep = 1;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Tracks recently generated Midtrans Snap metadata per invoice ID for inline confirmation.
     *
     * @var array<int, array{order_id: string, token: string}>
     */
    public array $snapTransactions = [];

    public static function getNavigationLabel(): string
    {
        return __('pmb.journey.navigation_label');
    }

    #[Unexposed]
    public function getTitle(): string|Htmlable
    {
        return __('pmb.journey.title');
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        $user = Auth::user();

        return __('pmb.journey.welcome', [
            'name' => $user instanceof User ? $user->name : '',
        ]);
    }

    #[Unexposed]
    public function getSubheading(): string|Htmlable|null
    {
        $applicant = $this->applicant;

        if ($applicant === null) {
            return __('pmb.journey.no_applicant_description');
        }

        return sprintf(
            '%s: %s • %s',
            __('pmb.journey.registration_number'),
            $applicant->registration_number,
            $applicant->status->getLabel(),
        );
    }

    public function mount(): void
    {
        $applicant = $this->applicant;

        if ($applicant !== null) {
            $this->form->fill($applicant->toArray());
            $this->activeStep = $this->determineInitialStep($applicant);

            return;
        }

        /** @var User|null $user */
        $user = Auth::user();

        $this->form->fill([
            'full_name' => $user?->name,
            'email' => $user?->email,
            'admission_wave_id' => AdmissionWave::query()->active()->value('id'),
            'admission_track_id' => AdmissionTrack::query()->active()->value('id'),
        ]);
        $this->activeStep = 2;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->disabled(! $this->canEditBiodata)
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admission.applicants.sections.registration'))
                ->columns(2)
                ->schema([
                    Select::make('admission_wave_id')
                        ->label(__('admission.applicants.fields.wave'))
                        ->options(static fn (): array => AdmissionWave::query()
                            ->active()
                            ->orderBy('wave_number')
                            ->pluck('name', 'id')
                            ->all())
                        ->required()
                        ->disabled(fn (): bool => $this->applicant !== null),
                    Select::make('admission_track_id')
                        ->label(__('admission.applicants.fields.track'))
                        ->options(static fn (): array => AdmissionTrack::query()
                            ->active()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->required()
                        ->disabled(fn (): bool => $this->applicant !== null),
                    Select::make('first_choice_program_id')
                        ->label(__('admission.applicants.fields.first_choice_program'))
                        ->options(static fn (): array => StudyProgram::query()
                            ->withoutUnitScope()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->disabled(fn (): bool => ! $this->canChangeProgram)
                        ->dehydrated(fn (): bool => $this->canChangeProgram)
                        ->required(fn (): bool => $this->canChangeProgram),
                    Select::make('second_choice_program_id')
                        ->label(__('admission.applicants.fields.second_choice_program'))
                        ->options(static fn (): array => StudyProgram::query()
                            ->withoutUnitScope()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->disabled(fn (): bool => ! $this->canChangeProgram)
                        ->dehydrated(fn (): bool => $this->canChangeProgram),
                ]),
            Section::make(__('admission.applicants.sections.biodata'))
                ->columns(2)
                ->schema([
                    TextInput::make('full_name')
                        ->label(__('admission.applicants.fields.full_name'))
                        ->required()
                        ->maxLength(150),
                    TextInput::make('national_id_number')
                        ->label(__('admission.applicants.fields.national_id_number'))
                        ->required()
                        ->minLength(16)
                        ->maxLength(16)
                        ->rule('digits:16'),
                    TextInput::make('national_student_id')
                        ->label(__('admission.applicants.fields.national_student_id'))
                        ->maxLength(20),
                    Select::make('gender')
                        ->label(__('admission.applicants.fields.gender'))
                        ->options(Gender::class)
                        ->required(),
                    TextInput::make('birth_place')
                        ->label(__('admission.applicants.fields.birth_place'))
                        ->required()
                        ->maxLength(100),
                    DatePicker::make('birth_date')
                        ->label(__('admission.applicants.fields.birth_date'))
                        ->required(),
                    Select::make('religion_id')
                        ->label(__('admission.applicants.fields.religion'))
                        ->options(static fn (): array => Religion::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('mother_name')
                        ->label(__('admission.applicants.fields.mother_name'))
                        ->required()
                        ->maxLength(150),
                    TextInput::make('phone')
                        ->label(__('admission.applicants.fields.phone'))
                        ->tel()
                        ->required()
                        ->maxLength(30),
                    TextInput::make('email')
                        ->label(__('admission.applicants.fields.email'))
                        ->email()
                        ->required()
                        ->maxLength(150),
                    TextInput::make('high_school_name')
                        ->label(__('admission.applicants.fields.high_school_name'))
                        ->maxLength(150),
                    TextInput::make('graduation_year')
                        ->label(__('admission.applicants.fields.graduation_year'))
                        ->numeric(),
                ]),
            Section::make(__('admission.applicants.sections.address'))
                ->columns(2)
                ->schema([
                    Select::make('province_region_id')
                        ->label(__('admission.applicants.fields.province'))
                        ->options(static fn (): array => Region::query()
                            ->ofLevel(RegionLevel::Province)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->live()
                        ->required()
                        ->afterStateUpdated(static function (Set $set): void {
                            $set('regency_region_id', null);
                            $set('district_region_id', null);
                            $set('feeder_region_id', null);
                        }),
                    Select::make('regency_region_id')
                        ->label(__('admission.applicants.fields.regency'))
                        ->options(static function (Get $get): array {
                            $provinceId = $get('province_region_id');

                            if (! $provinceId) {
                                return [];
                            }

                            return Region::query()
                                ->ofLevel(RegionLevel::Regency)
                                ->where('parent_id', $provinceId)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all();
                        })
                        ->searchable()
                        ->live()
                        ->required()
                        ->afterStateUpdated(static function (Set $set): void {
                            $set('district_region_id', null);
                            $set('feeder_region_id', null);
                        }),
                    Select::make('district_region_id')
                        ->label(__('admission.applicants.fields.district'))
                        ->options(static function (Get $get): array {
                            $regencyId = $get('regency_region_id');

                            if (! $regencyId) {
                                return [];
                            }

                            return Region::query()
                                ->ofLevel(RegionLevel::District)
                                ->where('parent_id', $regencyId)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all();
                        })
                        ->searchable()
                        ->live()
                        ->required()
                        ->afterStateUpdated(static function (?string $state, Set $set): void {
                            if (! $state) {
                                $set('feeder_region_id', null);

                                return;
                            }

                            $region = Region::query()->find((int) $state);
                            $set('feeder_region_id', $region?->feeder_region_id);
                        }),
                    TextInput::make('feeder_region_id')
                        ->label(__('admission.applicants.fields.feeder_region_id'))
                        ->readOnly(),
                    TextInput::make('village')
                        ->label(__('admission.applicants.fields.village'))
                        ->required()
                        ->maxLength(100),
                    TextInput::make('postal_code')
                        ->label(__('admission.applicants.fields.postal_code'))
                        ->maxLength(10),
                    TextInput::make('rt')
                        ->label(__('admission.applicants.fields.rt'))
                        ->maxLength(10),
                    TextInput::make('rw')
                        ->label(__('admission.applicants.fields.rw'))
                        ->maxLength(10),
                    Textarea::make('street_address')
                        ->label(__('admission.applicants.fields.street_address'))
                        ->rows(2)
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * Switch the active visible step in the 5-step Applicant Journey progress stepper.
     */
    public function selectStep(int $step): void
    {
        if ($step >= 1 && $step <= 5) {
            $this->activeStep = $step;
        }
    }

    /**
     * Save or initialize the applicant's biodata and validated 3-level ref_regions hierarchy.
     */
    public function saveBiodata(): void
    {
        if (! $this->canEditBiodata) {
            return;
        }

        $data = $this->form->getState();
        /** @var User $user */
        $user = Auth::user();
        $workflow = app(ApplicantWorkflowService::class);
        $applicant = $this->applicant;

        try {
            if ($applicant === null) {
                $wave = AdmissionWave::query()->findOrFail((int) $data['admission_wave_id']);
                $track = AdmissionTrack::query()->findOrFail((int) $data['admission_track_id']);
                $applicant = $workflow->createApplicantDraft($user, $wave, $track, $data);
            } else {
                if (filled($data['district_region_id'] ?? null)) {
                    $data = array_merge($data, $workflow->resolveRegionHierarchy((int) $data['district_region_id']));
                }

                unset($data['admission_wave_id'], $data['admission_track_id'], $data['registration_number'], $data['status']);

                if (! $this->canChangeProgram) {
                    unset($data['first_choice_program_id'], $data['second_choice_program_id'], $data['second_study_program_id']);
                }

                $applicant->fill($data);
                $applicant->save();
            }

            unset($this->applicant);
            $this->form->fill($applicant->refresh()->toArray());

            Notification::make()
                ->title(__('admission.notifications.draft_saved'))
                ->success()
                ->send();
        } catch (AdmissionException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Finalize and submit the applicant's application for Admissions verification (draft -> submitted).
     */
    public function finalizeApplication(): void
    {
        $applicant = $this->applicant;

        if ($applicant !== null && $applicant->track !== null && ! $applicant->track->isFinalizationWindowOpen()) {
            Notification::make()
                ->title(__('pmb.journey.dynamic_rules.finalization_closed', [
                    'date' => $applicant->track->finalization_end_date?->translatedFormat('d M Y') ?? '-',
                ]))
                ->danger()
                ->send();

            return;
        }

        if ($this->canEditBiodata) {
            $this->saveBiodata();
        }

        $applicant = $this->applicant;

        if ($applicant === null) {
            return;
        }

        try {
            app(ApplicantWorkflowService::class)->submitApplication($applicant);
            unset($this->applicant);
            $this->form->fill($applicant->refresh()->toArray());
            $this->activeStep = 4;

            Notification::make()
                ->title(__('admission.notifications.application_submitted'))
                ->success()
                ->send();
        } catch (AdmissionException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Initialize a Midtrans Snap transaction for an unpaid admission invoice (form or re-registration).
     */
    public function payInvoiceWithMidtrans(int $invoiceId): void
    {
        $applicant = $this->applicant;

        if ($applicant === null) {
            return;
        }

        $invoice = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->whereKey($invoiceId)
            ->first();

        if ($invoice === null) {
            return;
        }

        try {
            $payment = app(AdmissionPaymentService::class)->createMidtransSnapTransaction($invoice);

            $this->snapTransactions[$invoice->getKey()] = [
                'order_id' => (string) $payment->midtrans_order_id,
                'token' => (string) $payment->midtrans_snap_token,
            ];

            unset($this->applicant);

            Notification::make()
                ->title(__('admission.notifications.snap_token_created'))
                ->body(__('admission.notifications.snap_token_body', [
                    'order_id' => $payment->midtrans_order_id,
                    'token' => $payment->midtrans_snap_token,
                ]))
                ->success()
                ->send();
        } catch (AdmissionException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Filament modal Action for uploading manual bank transfer proof against an unpaid admission invoice.
     */
    public function uploadManualProofAction(): Action
    {
        return Action::make('uploadManualProof')
            ->label(__('pmb.journey.payment_card.upload_proof'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->form([
                FileUpload::make('proof_file_path')
                    ->label(__('admission.payments.fields.proof_file'))
                    ->directory('payment-proofs')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(4096)
                    ->required(),
                Textarea::make('notes')
                    ->label(__('admission.payments.fields.notes'))
                    ->rows(2),
            ])
            ->action(function (array $data, array $arguments): void {
                $applicant = $this->applicant;
                $invoiceId = (int) ($arguments['invoice_id'] ?? 0);

                if ($applicant === null || $invoiceId <= 0) {
                    return;
                }

                $invoice = Invoice::query()
                    ->where('applicant_id', $applicant->getKey())
                    ->whereKey($invoiceId)
                    ->first();

                if ($invoice === null) {
                    return;
                }

                try {
                    app(AdmissionPaymentService::class)->submitManualPaymentProof(
                        $invoice,
                        (string) $data['proof_file_path'],
                        $data['notes'] ?? null,
                    );

                    unset($this->applicant);

                    Notification::make()
                        ->title(__('admission.notifications.manual_proof_uploaded'))
                        ->success()
                        ->send();
                } catch (AdmissionException $exception) {
                    Notification::make()
                        ->title($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    /**
     * Filament modal Action for uploading or replacing an admission document.
     */
    public function uploadDocumentAction(): Action
    {
        return Action::make('uploadDocument')
            ->label(__('admission.portal.documents.upload_action'))
            ->icon(Heroicon::OutlinedDocumentArrowUp)
            ->form([
                FileUpload::make('file_path')
                    ->label(__('admission.documents.fields.file'))
                    ->directory('admission-documents')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(4096)
                    ->required(),
            ])
            ->action(function (array $data, array $arguments): void {
                $applicant = $this->applicant;
                $documentTypeId = (int) ($arguments['document_type_id'] ?? 0);

                if ($applicant === null || $documentTypeId <= 0) {
                    return;
                }

                ApplicantDocument::query()->updateOrCreate(
                    [
                        'applicant_id' => $applicant->getKey(),
                        'document_type_id' => $documentTypeId,
                    ],
                    [
                        'file_path' => (string) $data['file_path'],
                        'original_file_name' => basename((string) $data['file_path']),
                        'verification_status' => DocumentVerificationStatus::Pending,
                        'rejection_note' => null,
                        'verified_by' => null,
                        'verified_at' => null,
                    ],
                );

                unset($this->applicant);

                Notification::make()
                    ->title(__('admission.notifications.document_uploaded'))
                    ->success()
                    ->send();
            });
    }

    /**
     * Resolve the currently authenticated user's Applicant model with relationships eager-loaded.
     */
    #[Computed]
    public function applicant(): ?Applicant
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Applicant::query()
            ->with([
                'wave.academicPeriod',
                'track.defaultScholarship',
                'firstChoiceProgram',
                'secondChoiceProgram',
                'acceptedProgram',
                'documents.documentType',
                'invoices.payments',
                'student',
            ])
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Determine whether biodata can currently be edited by the applicant
     * respecting both applicant draft state and the period's can_edit_biodata & finalization_end_date rules.
     */
    #[Computed]
    public function canEditBiodata(): bool
    {
        $applicant = $this->applicant;

        if ($applicant === null) {
            return true;
        }

        if (! $applicant->isEditableByApplicant()) {
            return false;
        }

        $track = $applicant->track;

        if ($track === null) {
            return true;
        }

        return $track->can_edit_biodata && $track->isFinalizationWindowOpen();
    }

    /**
     * Determine whether the applicant can change study program choices on /spmbfront.
     */
    #[Computed]
    public function canChangeProgram(): bool
    {
        $applicant = $this->applicant;

        if ($applicant === null || $applicant->first_choice_program_id === null) {
            return true;
        }

        if (! $this->canEditBiodata) {
            return false;
        }

        return (bool) ($applicant->track?->can_change_program ?? false);
    }

    /**
     * Determine whether the applicant can finalize data right now based on finalization_end_date.
     */
    #[Computed]
    public function canFinalizeApplication(): bool
    {
        $applicant = $this->applicant;

        if ($applicant === null || ! $applicant->isEditableByApplicant()) {
            return false;
        }

        return $applicant->track?->isFinalizationWindowOpen() ?? true;
    }

    /**
     * Expose dynamic period notices, rich-text templates, and schedule gates for Blade rendering.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function periodGuidance(): array
    {
        $track = $this->applicant?->track;
        $isFinalizationOpen = $track?->isFinalizationWindowOpen() ?? true;
        $isReregOpen = $track?->isReregistrationWindowOpen() ?? true;

        $reregWindowLabel = null;
        if ($track !== null && ($track->reregistration_start_date !== null || $track->reregistration_end_date !== null)) {
            $reregWindowLabel = sprintf(
                '%s – %s',
                $track->reregistration_start_date?->translatedFormat('d M Y') ?? '-',
                $track->reregistration_end_date?->translatedFormat('d M Y') ?? '-',
            );
        }

        $biodataLockMessage = __('pmb.journey.biodata_card.locked_notice');
        if ($this->applicant !== null && $this->applicant->isEditableByApplicant() && $track !== null) {
            if (! $isFinalizationOpen) {
                $biodataLockMessage = __('pmb.journey.dynamic_rules.finalization_closed', [
                    'date' => $track->finalization_end_date?->translatedFormat('d M Y') ?? '-',
                ]);
            } elseif (! $track->can_edit_biodata) {
                $biodataLockMessage = __('pmb.journey.dynamic_rules.biodata_locked_by_period');
            }
        }

        $locationInfo = filled($track?->exam_card_location_info) ? (string) $track->exam_card_location_info : null;
        $latenessInfo = filled($track?->exam_card_lateness_info) ? (string) $track->exam_card_lateness_info : null;
        $notesInfo = filled($track?->exam_card_notes_info) ? (string) $track->exam_card_notes_info : null;

        return [
            'biodata_lock_message' => $biodataLockMessage,
            'program_change_locked' => $this->applicant !== null && $this->applicant->isEditableByApplicant() && ! $this->canChangeProgram,
            'is_finalization_open' => $isFinalizationOpen,
            'finalization_closed_message' => $isFinalizationOpen ? null : __('pmb.journey.dynamic_rules.finalization_closed', [
                'date' => $track?->finalization_end_date?->translatedFormat('d M Y') ?? '-',
            ]),
            'finalization_info' => filled($track?->finalization_info) ? (string) $track->finalization_info : null,
            'is_reregistration_open' => $isReregOpen,
            'reregistration_window_label' => $reregWindowLabel,
            'reregistration_closed_message' => (! $isReregOpen && $reregWindowLabel !== null)
                ? __('pmb.journey.dynamic_rules.reregistration_window_closed', ['window' => $reregWindowLabel])
                : null,
            'has_exam_card_notices' => $locationInfo !== null || $latenessInfo !== null || $notesInfo !== null,
            'exam_card_location_info' => $locationInfo,
            'exam_card_lateness_info' => $latenessInfo,
            'exam_card_notes_info' => $notesInfo,
        ];
    }

    /**
     * Build summary header metadata cards for the authenticated applicant.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function summaryHeader(): array
    {
        $applicant = $this->applicant;

        if ($applicant === null) {
            return [
                'has_applicant' => false,
                'registration_number' => '-',
                'program_name' => '-',
                'wave_track' => '-',
                'status_label' => __('admission.portal.widget.not_registered'),
                'status_color' => 'gray',
            ];
        }

        $programName = $applicant->acceptedProgram?->name
            ?? $applicant->firstChoiceProgram?->name
            ?? '-';

        return [
            'has_applicant' => true,
            'registration_number' => $applicant->registration_number,
            'program_name' => $programName,
            'wave_track' => trim(implode(' • ', array_filter([
                $applicant->wave?->name,
                $applicant->track?->name,
            ]))),
            'status_label' => $applicant->status->getLabel(),
            'status_color' => $applicant->status->getColor(),
        ];
    }

    /**
     * Compute the 5-step visual progress stepper items with completion states and badge colors.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function stepperItems(): array
    {
        $applicant = $this->applicant;
        $formInvoice = $this->formInvoiceSummary;
        $paymentDone = $applicant !== null && ($formInvoice['is_settled'] || ! $formInvoice['has_invoice']);
        $biodataDone = $applicant !== null && $this->isBiodataComplete($applicant);
        $docsDone = $applicant !== null && $this->areRequiredRegistrationDocsUploaded($applicant);
        $selectionDone = $applicant !== null
            && in_array($applicant->status, [ApplicantStatus::Passed, ApplicantStatus::Enrolled], true)
            && $applicant->is_reregistered;
        $enrollmentDone = $applicant !== null && $applicant->status === ApplicantStatus::Enrolled && filled($applicant->nim);

        $definitions = [
            1 => ['key' => 'payment', 'done' => $paymentDone],
            2 => ['key' => 'biodata', 'done' => $biodataDone],
            3 => ['key' => 'documents', 'done' => $docsDone],
            4 => ['key' => 'selection', 'done' => $selectionDone],
            5 => ['key' => 'enrollment', 'done' => $enrollmentDone],
        ];

        $items = [];

        foreach ($definitions as $number => $def) {
            $isActive = $this->activeStep === $number;
            $isDone = $def['done'];

            $items[] = [
                'number' => $number,
                'title' => __('pmb.journey.steps.'.$def['key'].'.title'),
                'short' => __('pmb.journey.steps.'.$def['key'].'.short'),
                'description' => __('pmb.journey.steps.'.$def['key'].'.description'),
                'is_active' => $isActive,
                'is_completed' => $isDone,
                'badge_label' => $isDone
                    ? __('pmb.journey.step_status.completed')
                    : ($isActive ? __('pmb.journey.step_status.current') : __('pmb.journey.step_status.upcoming')),
                'badge_color' => $isDone ? 'success' : ($isActive ? 'primary' : 'gray'),
            ];
        }

        return $items;
    }

    /**
     * Compute Admission Form invoice summary for Step 1.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function formInvoiceSummary(): array
    {
        return $this->buildInvoiceSummary(FeeBlockingStage::AdmissionForm);
    }

    /**
     * Compute Re-Registration invoice summary for Step 4.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function reregInvoiceSummary(): array
    {
        return $this->buildInvoiceSummary(FeeBlockingStage::Reregistration);
    }

    /**
     * Compute registration document checklist rows with live verification status for Step 3.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function registrationDocumentRows(): array
    {
        return $this->buildDocumentRows(AdmissionDocumentStage::Registration);
    }

    /**
     * Compute re-registration document checklist rows (visible once Passed or Enrolled).
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function reregistrationDocumentRows(): array
    {
        $applicant = $this->applicant;

        if ($applicant === null || ! in_array($applicant->status, [ApplicantStatus::Passed, ApplicantStatus::Enrolled], true)) {
            return [];
        }

        return $this->buildDocumentRows(AdmissionDocumentStage::Reregistration);
    }

    /**
     * Compute Selection Result and Re-Registration progress payload for Step 4.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function selectionSummary(): array
    {
        $applicant = $this->applicant;

        if ($applicant === null || $applicant->status === ApplicantStatus::Draft) {
            return [
                'stage' => 'pending',
                'accepted_program_name' => '-',
                'score' => null,
                'notes' => null,
                'accepted_info' => null,
                'rejected_info' => null,
                'announcement_at_label' => null,
                'is_reregistered' => false,
                'rereg_docs_verified' => 0,
                'rereg_docs_required' => 0,
            ];
        }

        $track = $applicant->track;
        $isAnnouncementReady = $applicant->status === ApplicantStatus::Enrolled
            || ($track?->isAcceptanceAnnounced() ?? true);

        if (
            in_array($applicant->status, [ApplicantStatus::Passed, ApplicantStatus::Failed], true)
            && ! $isAnnouncementReady
        ) {
            return [
                'stage' => 'awaiting_announcement',
                'accepted_program_name' => '-',
                'score' => null,
                'notes' => null,
                'accepted_info' => null,
                'rejected_info' => null,
                'announcement_at_label' => $track?->acceptance_announcement_label ?? '-',
                'is_reregistered' => false,
                'rereg_docs_verified' => 0,
                'rereg_docs_required' => 0,
            ];
        }

        $stage = match ($applicant->status) {
            ApplicantStatus::Submitted, ApplicantStatus::Verified => 'review',
            ApplicantStatus::Passed, ApplicantStatus::Enrolled => 'passed',
            ApplicantStatus::Failed => 'failed',
            default => 'pending',
        };

        $requiredReregDocs = DocumentType::query()
            ->forStage(AdmissionDocumentStage::Reregistration)
            ->where('is_required', true)
            ->pluck('id');

        $verifiedReregCount = $requiredReregDocs->isEmpty()
            ? 0
            : $applicant->documents
                ->whereIn('document_type_id', $requiredReregDocs)
                ->where('verification_status', DocumentVerificationStatus::Verified)
                ->count();

        $canShowScore = $applicant->selection_score !== null
            && ($track === null || $track->isScoreVisible());

        return [
            'stage' => $stage,
            'accepted_program_name' => $applicant->acceptedProgram?->name ?? $applicant->firstChoiceProgram?->name ?? '-',
            'score' => $canShowScore ? number_format((float) $applicant->selection_score, 2) : null,
            'notes' => $applicant->selection_notes,
            'accepted_info' => filled($track?->accepted_info) ? (string) $track->accepted_info : null,
            'rejected_info' => filled($track?->rejected_info) ? (string) $track->rejected_info : null,
            'announcement_at_label' => $track?->acceptance_announcement_label,
            'is_reregistered' => (bool) $applicant->is_reregistered,
            'rereg_docs_verified' => $verifiedReregCount,
            'rereg_docs_required' => $requiredReregDocs->count(),
        ];
    }

    /**
     * Compute Enrollment & NIM activation payload for Step 5.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function enrollmentSummary(): array
    {
        $applicant = $this->applicant;

        if ($applicant === null || blank($applicant->nim)) {
            return [
                'stage' => 'waiting',
                'nim' => null,
                'program_name' => $applicant?->acceptedProgram?->name ?? $applicant?->firstChoiceProgram?->name ?? '-',
                'student_portal_url' => url('/student'),
                'gate_url' => url('/gate'),
            ];
        }

        return [
            'stage' => $applicant->status === ApplicantStatus::Enrolled ? 'enrolled' : 'nim_draft',
            'nim' => $applicant->nim,
            'program_name' => $applicant->acceptedProgram?->name ?? $applicant->firstChoiceProgram?->name ?? '-',
            'student_portal_url' => url('/student'),
            'gate_url' => url('/gate'),
        ];
    }

    /**
     * Build a structured invoice view payload for a specific admission fee stage.
     *
     * @return array<string, mixed>
     */
    private function buildInvoiceSummary(FeeBlockingStage $stage): array
    {
        $applicant = $this->applicant;
        $storefront = app(PmbStorefrontService::class);
        $canManualTransfer = app(FinanceSettings::class)->enable_manual_transfer;

        $invoice = $applicant?->invoices
            ->where('blocking_stage', $stage)
            ->sortByDesc('id')
            ->first();

        if (! $invoice instanceof Invoice) {
            return [
                'has_invoice' => false,
                'invoice_id' => null,
                'invoice_number' => '-',
                'gross_label' => $storefront->formatCurrency(0.0),
                'discount_label' => $storefront->formatCurrency(0.0),
                'admin_fee_label' => $storefront->formatCurrency(0.0),
                'total_payable_label' => $storefront->formatCurrency(0.0),
                'status_label' => __('pmb.home.free_fee'),
                'status_color' => 'success',
                'is_paid' => false,
                'is_waived' => true,
                'is_unpaid' => false,
                'is_settled' => true,
                'can_pay_midtrans' => false,
                'can_manual_transfer' => false,
                'has_pending_manual_proof' => false,
                'snap_order_id' => null,
                'snap_token' => null,
                'waived_reason' => null,
            ];
        }

        $hasPendingManual = $invoice->payments
            ->where('payment_method', PaymentMethod::ManualTransfer)
            ->where('status', PaymentStatus::Pending)
            ->isNotEmpty();

        $latestSnapPayment = $invoice->payments
            ->where('payment_method', PaymentMethod::MidtransSnap)
            ->sortByDesc('id')
            ->first();

        $sessionSnap = $this->snapTransactions[$invoice->getKey()] ?? null;
        $snapOrderId = $sessionSnap['order_id'] ?? $latestSnapPayment?->midtrans_order_id;
        $snapToken = $sessionSnap['token'] ?? $latestSnapPayment?->midtrans_snap_token;

        $isPaid = $invoice->status === InvoiceStatus::Paid;
        $isWaived = $invoice->status === InvoiceStatus::Waived;
        $isUnpaid = $invoice->status === InvoiceStatus::Unpaid;

        $isReregBlocked = $stage === FeeBlockingStage::Reregistration
            && ! ($applicant?->track?->isReregistrationWindowOpen() ?? true);

        return [
            'has_invoice' => true,
            'invoice_id' => $invoice->getKey(),
            'invoice_number' => $invoice->invoice_number,
            'gross_label' => $storefront->formatCurrency((float) $invoice->gross_amount),
            'discount_label' => $storefront->formatCurrency((float) $invoice->discount_amount),
            'admin_fee_label' => $storefront->formatCurrency((float) $invoice->admin_fee),
            'total_payable_label' => $storefront->formatCurrency((float) $invoice->total_payable),
            'status_label' => $invoice->status->getLabel(),
            'status_color' => $invoice->status->getColor(),
            'is_paid' => $isPaid,
            'is_waived' => $isWaived,
            'is_unpaid' => $isUnpaid,
            'is_settled' => $isPaid || $isWaived,
            'can_pay_midtrans' => $isUnpaid && ! $isReregBlocked && (float) $invoice->net_amount > 0.0,
            'can_manual_transfer' => $isUnpaid && ! $isReregBlocked && $canManualTransfer,
            'has_pending_manual_proof' => $hasPendingManual,
            'snap_order_id' => $snapOrderId,
            'snap_token' => $snapToken,
            'waived_reason' => $invoice->waived_reason,
        ];
    }

    /**
     * Build document requirement rows merged with the applicant's uploaded documents for a stage.
     *
     * @return list<array<string, mixed>>
     */
    private function buildDocumentRows(AdmissionDocumentStage $stage): array
    {
        $applicant = $this->applicant;
        $types = DocumentType::query()
            ->where('is_active', true)
            ->where('stage', $stage->value)
            ->orderByDesc('is_required')
            ->orderBy('name')
            ->get();

        $uploadedByType = $applicant !== null
            ? $applicant->documents->keyBy('document_type_id')
            : collect();

        $rows = [];

        $isReregBlocked = $stage === AdmissionDocumentStage::Reregistration
            && ! ($applicant?->track?->isReregistrationWindowOpen() ?? true);

        foreach ($types as $type) {
            /** @var ApplicantDocument|null $uploaded */
            $uploaded = $uploadedByType->get($type->getKey());

            $rows[] = [
                'type_id' => $type->getKey(),
                'name' => $type->name,
                'is_required' => (bool) $type->is_required,
                'is_uploaded' => $uploaded !== null,
                'file_name' => $uploaded?->original_file_name,
                'status_label' => $uploaded !== null
                    ? $uploaded->verification_status->getLabel()
                    : __('pmb.journey.documents_card.not_uploaded'),
                'status_color' => $uploaded !== null
                    ? $uploaded->verification_status->getColor()
                    : 'gray',
                'rejection_note' => $uploaded?->rejection_note,
                'can_upload' => $applicant !== null
                    && ! $isReregBlocked
                    && $uploaded?->verification_status !== DocumentVerificationStatus::Verified,
            ];
        }

        return $rows;
    }

    /**
     * Choose the most helpful initial step for the applicant upon opening /admission.
     */
    private function determineInitialStep(Applicant $applicant): int
    {
        if ($applicant->status === ApplicantStatus::Enrolled || filled($applicant->nim)) {
            return 5;
        }

        if (in_array($applicant->status, [ApplicantStatus::Passed, ApplicantStatus::Failed, ApplicantStatus::Submitted, ApplicantStatus::Verified], true)) {
            return 4;
        }

        $formInvoice = $applicant->invoices
            ->where('blocking_stage', FeeBlockingStage::AdmissionForm)
            ->sortByDesc('id')
            ->first();

        if ($formInvoice instanceof Invoice && $formInvoice->status === InvoiceStatus::Unpaid) {
            return 1;
        }

        if (! $this->isBiodataComplete($applicant)) {
            return 2;
        }

        if (! $this->areRequiredRegistrationDocsUploaded($applicant)) {
            return 3;
        }

        return 2;
    }

    /**
     * Check whether core Neo Feeder biodata and 3-level region fields are filled.
     */
    private function isBiodataComplete(Applicant $applicant): bool
    {
        return filled($applicant->full_name)
            && filled($applicant->mother_name)
            && filled($applicant->national_id_number)
            && preg_match('/^\d{16}$/', (string) $applicant->national_id_number) === 1
            && $applicant->district_region_id !== null
            && filled($applicant->feeder_region_id)
            && $applicant->first_choice_program_id !== null;
    }

    /**
     * Check whether all required registration documents have been uploaded by the applicant.
     */
    private function areRequiredRegistrationDocsUploaded(Applicant $applicant): bool
    {
        $requiredIds = DocumentType::query()
            ->forStage(AdmissionDocumentStage::Registration)
            ->where('is_required', true)
            ->pluck('id');

        if ($requiredIds->isEmpty()) {
            return true;
        }

        $uploadedCount = $applicant->documents
            ->whereIn('document_type_id', $requiredIds)
            ->count();

        return $uploadedCount >= $requiredIds->count();
    }
}
