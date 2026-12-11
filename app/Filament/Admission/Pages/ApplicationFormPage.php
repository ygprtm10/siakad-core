<?php

namespace App\Filament\Admission\Pages;

use App\Enums\ApplicantStatus;
use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Exceptions\AdmissionException;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Reference\Region;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\ApplicantWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Applicant registration form page with cascading ref_regions address selects and finalization.
 *
 * @property-read Schema $form
 */
class ApplicationFormPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 1;

    protected static bool $shouldRegisterNavigation = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('admission.portal.application_form.navigation_label');
    }

    public function getTitle(): string
    {
        return __('admission.portal.application_form.title');
    }

    public function mount(): void
    {
        $applicant = $this->getCurrentApplicant();

        if ($applicant !== null) {
            $this->form->fill($applicant->toArray());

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
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->disabled(! $this->canEditApplication())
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
                        ->disabled(fn (): bool => $this->getCurrentApplicant() !== null),
                    Select::make('admission_track_id')
                        ->label(__('admission.applicants.fields.track'))
                        ->options(static fn (): array => AdmissionTrack::query()
                            ->active()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->required()
                        ->disabled(fn (): bool => $this->getCurrentApplicant() !== null),
                    Select::make('first_choice_program_id')
                        ->label(__('admission.applicants.fields.first_choice_program'))
                        ->options(static fn (): array => StudyProgram::query()
                            ->withoutUnitScope()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required(),
                    Select::make('second_choice_program_id')
                        ->label(__('admission.applicants.fields.second_choice_program'))
                        ->options(static fn (): array => StudyProgram::query()
                            ->withoutUnitScope()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable(),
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

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('applicant-form')
                ->livewireSubmitHandler('saveDraft')
                ->footer([
                    Actions::make([
                        Action::make('saveDraft')
                            ->label(__('admission.portal.application_form.save_draft'))
                            ->submit('saveDraft')
                            ->visible(fn (): bool => $this->canEditApplication()),
                    ]),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('finalize')
                ->label(__('admission.portal.application_form.finalize'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => ($this->getCurrentApplicant()?->status === ApplicantStatus::Draft))
                ->action(function (): void {
                    $this->saveDraft();

                    $applicant = $this->getCurrentApplicant();

                    if ($applicant === null) {
                        return;
                    }

                    try {
                        app(ApplicantWorkflowService::class)->submitApplication($applicant);

                        Notification::make()
                            ->title(__('admission.notifications.application_submitted'))
                            ->success()
                            ->send();

                        $this->form->fill($applicant->refresh()->toArray());
                    } catch (AdmissionException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    /**
     * Save or update the authenticated applicant's registration draft.
     */
    public function saveDraft(): void
    {
        if (! $this->canEditApplication()) {
            return;
        }

        $data = $this->form->getState();
        /** @var User $user */
        $user = Auth::user();
        $workflow = app(ApplicantWorkflowService::class);
        $applicant = $this->getCurrentApplicant();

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

                $applicant->fill($data);
                $applicant->save();
            }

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
     * Resolve the currently authenticated user's applicant record.
     */
    private function getCurrentApplicant(): ?Applicant
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Applicant::query()->where('user_id', $user->getKey())->first();
    }

    /**
     * Determine whether the application form can still be modified by the applicant.
     */
    private function canEditApplication(): bool
    {
        $applicant = $this->getCurrentApplicant();

        return $applicant === null || $applicant->isEditableByApplicant();
    }
}
