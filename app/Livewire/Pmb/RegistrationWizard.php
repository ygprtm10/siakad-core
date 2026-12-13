<?php

namespace App\Livewire\Pmb;

use App\Models\Reference\StudyProgram;
use App\Services\Admission\PmbStorefrontService;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * 3-Step Public PMB Registration Wizard (/pmb/register) built with Filament 5's native Wizard component:
 * Step 1: Select Program -> Step 2: Select Track -> Step 3: Fill Initial Form (active email + NIK + DOB PIN).
 *
 * @property-read Schema $form
 */
class RegistrationWizard extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    /**
     * Form schema state container bound to Filament's native Wizard.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $service = app(PmbStorefrontService::class);
        $periods = $service->getAvailablePeriods();

        $queryPeriod = request()->query('period');
        $selectedPeriodId = (filled($queryPeriod) && $periods->contains('id', (int) $queryPeriod))
            ? (int) $queryPeriod
            : $periods->first()?->getKey();

        $selectedProgramId = null;
        $queryProgramSlug = request()->query('program');
        if (filled($queryProgramSlug)) {
            $matchedProgram = StudyProgram::query()
                ->withoutUnitScope()
                ->where('is_active', true)
                ->where('slug', (string) $queryProgramSlug)
                ->first();

            if ($matchedProgram !== null) {
                $selectedProgramId = $matchedProgram->getKey();
            }
        }

        $selectedOfferingKey = null;
        $queryWave = request()->query('wave');
        $queryTrack = request()->query('track');
        if (filled($queryWave) && filled($queryTrack)) {
            $selectedOfferingKey = sprintf('%d:%d', (int) $queryWave, (int) $queryTrack);
        } elseif (filled($queryTrack)) {
            $matchedOfferings = $service->getTrackOfferings(
                academicPeriodId: $selectedPeriodId,
                trackId: (int) $queryTrack,
            );
            $selectedOfferingKey = $matchedOfferings[0]['key'] ?? null;
        }

        $this->form->fill([
            'selected_period_id' => $selectedPeriodId,
            'selected_program_id' => $selectedProgramId,
            'selected_offering_key' => $selectedOfferingKey,
            'full_name' => '',
            'national_id_number' => '',
            'phone' => '',
            'email' => '',
            'date_of_birth' => '',
        ]);
    }

    /**
     * Define the default schema name for Livewire/Filament form testing helpers.
     */
    public function getDefaultTestingSchemaName(): string
    {
        return 'form';
    }

    /**
     * Build the native Filament 5 3-step Wizard Schema.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Wizard::make([
                    Step::make(__('pmb.wizard.steps.program'))
                        ->id('select-program')
                        ->icon(Heroicon::OutlinedAcademicCap)
                        ->description(__('pmb.wizard.step1_hint'))
                        ->schema([
                            Radio::make('selected_period_id')
                                ->label(__('pmb.wizard.period_heading'))
                                ->options(fn (): array => $this->getPeriodOptions())
                                ->descriptions(fn (): array => $this->getPeriodDescriptions())
                                ->columns(2)
                                ->live()
                                ->afterStateUpdated(static function (Set $set): void {
                                    $set('selected_offering_key', null);
                                })
                                ->required()
                                ->exists('ref_academic_periods', 'id'),

                            Radio::make('selected_program_id')
                                ->label(__('pmb.wizard.program_heading'))
                                ->options(fn (): array => $this->getProgramOptions())
                                ->descriptions(fn (): array => $this->getProgramDescriptions())
                                ->columns(2)
                                ->live()
                                ->afterStateUpdated(static function (Set $set): void {
                                    $set('selected_offering_key', null);
                                })
                                ->required()
                                ->exists('ref_study_programs', 'id'),
                        ]),

                    Step::make(__('pmb.wizard.steps.track'))
                        ->id('select-track')
                        ->icon(Heroicon::OutlinedTag)
                        ->description(__('pmb.wizard.step2_hint'))
                        ->schema([
                            Radio::make('selected_offering_key')
                                ->label(__('pmb.wizard.step2_question'))
                                ->options(fn (Get $get): array => $this->getOfferingOptions(
                                    filled($get('selected_period_id')) ? (int) $get('selected_period_id') : null,
                                    filled($get('selected_program_id')) ? (int) $get('selected_program_id') : null,
                                ))
                                ->descriptions(fn (Get $get): array => $this->getOfferingDescriptions(
                                    filled($get('selected_period_id')) ? (int) $get('selected_period_id') : null,
                                    filled($get('selected_program_id')) ? (int) $get('selected_program_id') : null,
                                ))
                                ->live()
                                ->required(),
                        ]),

                    Step::make(__('pmb.wizard.steps.form'))
                        ->id('fill-initial-form')
                        ->icon(Heroicon::OutlinedUserPlus)
                        ->description(__('pmb.wizard.step3_hint'))
                        ->columns(2)
                        ->schema([
                            TextInput::make('full_name')
                                ->label(__('pmb.wizard.fields.full_name'))
                                ->placeholder(__('pmb.wizard.placeholders.full_name'))
                                ->required()
                                ->minLength(3)
                                ->maxLength(150)
                                ->columnSpanFull(),

                            TextInput::make('national_id_number')
                                ->label(__('pmb.wizard.fields.national_id_number'))
                                ->placeholder(__('pmb.wizard.placeholders.national_id_number'))
                                ->required()
                                ->minLength(16)
                                ->maxLength(16)
                                ->rule('digits:16'),

                            TextInput::make('phone')
                                ->label(__('pmb.wizard.fields.phone'))
                                ->placeholder(__('pmb.wizard.placeholders.phone'))
                                ->tel()
                                ->required()
                                ->minLength(9)
                                ->maxLength(30),

                            TextInput::make('email')
                                ->label(__('pmb.wizard.fields.email'))
                                ->placeholder(__('pmb.wizard.placeholders.email'))
                                ->email()
                                ->required()
                                ->maxLength(150)
                                ->unique('users', 'email'),

                            DatePicker::make('date_of_birth')
                                ->label(__('pmb.wizard.fields.date_of_birth'))
                                ->helperText(__('pmb.wizard.fields.date_of_birth_helper'))
                                ->native(true)
                                ->required()
                                ->before('today'),
                        ]),
                ])
                    ->submitAction(new HtmlString(Blade::render(
                        '<x-filament::button type="submit" color="primary" icon="heroicon-o-check-circle">{{ __(\'pmb.wizard.actions.submit\') }}</x-filament::button>'
                    ))),
            ]);
    }

    /**
     * Validate all 3 wizard steps, transactionally provision User (ID Pendaftar + ddmmyyyy PIN),
     * Applicant, and AdmissionForm Invoice, dispatch ApplicantCredentialsMail, and redirect to invoice page.
     */
    public function submit(): RedirectResponse|Redirector
    {
        $state = $this->form->getState();

        $offeringKey = (string) ($state['selected_offering_key'] ?? '');
        $parts = explode(':', $offeringKey);

        if (count($parts) !== 2 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            throw ValidationException::withMessages([
                'data.selected_offering_key' => __('pmb.wizard.no_waves_available'),
            ]);
        }

        $result = app(PmbStorefrontService::class)->registerApplicantFromWizard([
            'wave_id' => (int) $parts[0],
            'track_id' => (int) $parts[1],
            'study_program_id' => (int) $state['selected_program_id'],
            'full_name' => (string) $state['full_name'],
            'national_id_number' => (string) $state['national_id_number'],
            'email' => (string) $state['email'],
            'phone' => (string) $state['phone'],
            'date_of_birth' => (string) $state['date_of_birth'],
        ]);

        return redirect()->to(route('pmb.invoice', [
            'registrationNumber' => $result['applicant']->registration_number,
        ]));
    }

    /**
     * Resolve radio options for active academic intake periods.
     *
     * @return array<int, string>
     */
    private function getPeriodOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getAvailablePeriods()
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Resolve radio descriptions for active academic intake periods.
     *
     * @return array<int, string>
     */
    private function getPeriodDescriptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getAvailablePeriods()
            ->mapWithKeys(static fn ($period): array => [
                $period->getKey() => $period->start_date !== null
                    ? __('pmb.wizard.starting_label', ['date' => $period->start_date->translatedFormat('M Y')])
                    : (string) $period->academic_year,
            ])
            ->all();
    }

    /**
     * Resolve radio options for active study programs.
     *
     * @return array<int, string>
     */
    private function getProgramOptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getStudyPrograms()
            ->mapWithKeys(static fn ($program): array => [
                $program->getKey() => sprintf('%s (%s)', $program->name, $program->degree_level),
            ])
            ->all();
    }

    /**
     * Resolve radio descriptions (faculty + accreditation) for active study programs.
     *
     * @return array<int, string>
     */
    private function getProgramDescriptions(): array
    {
        return app(PmbStorefrontService::class)
            ->getStudyPrograms()
            ->mapWithKeys(static fn ($program): array => [
                $program->getKey() => trim(implode(' • ', array_filter([
                    $program->faculty?->name,
                    $program->accreditation ? __('pmb.home.accreditation_prefix').' '.$program->accreditation : null,
                ]))),
            ])
            ->all();
    }

    /**
     * Resolve active Wave + Track offerings matching the chosen Period and Study Program.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveOfferingsForSelection(?int $periodId, ?int $programId): array
    {
        $service = app(PmbStorefrontService::class);
        $offerings = $service->getTrackOfferings(
            academicPeriodId: $periodId,
            studyProgramId: $programId,
        );

        if ($offerings === []) {
            $offerings = $service->getTrackOfferings(academicPeriodId: $periodId);
        }

        return $offerings;
    }

    /**
     * Resolve radio option labels for Step 2 Wave + Track cards.
     *
     * @return array<string, string>
     */
    private function getOfferingOptions(?int $periodId, ?int $programId): array
    {
        $options = [];

        foreach ($this->resolveOfferingsForSelection($periodId, $programId) as $offering) {
            $options[(string) $offering['key']] = sprintf(
                '%s — %s (%s)',
                $offering['track_name'],
                $offering['wave_name'],
                $offering['effective_fee_label'],
            );
        }

        return $options;
    }

    /**
     * Resolve radio descriptions (schedule + summary) for Step 2 Wave + Track cards.
     *
     * @return array<string, string>
     */
    private function getOfferingDescriptions(?int $periodId, ?int $programId): array
    {
        $descriptions = [];

        foreach ($this->resolveOfferingsForSelection($periodId, $programId) as $offering) {
            $descriptions[(string) $offering['key']] = trim(implode(' • ', array_filter([
                $offering['schedule_label'],
                $offering['learning_system'],
                $offering['summary'],
            ])));
        }

        return $descriptions;
    }

    public function render(): View
    {
        return view('livewire.pmb.registration-wizard')
            ->layout('layouts.pmb', [
                'title' => __('pmb.wizard.title'),
            ]);
    }
}
