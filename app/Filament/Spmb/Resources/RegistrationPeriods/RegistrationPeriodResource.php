<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods;

use App\Enums\ApplicantStatus;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\CreateRegistrationPeriod;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\EditRegistrationPeriod;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ListRegistrationPeriods;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodProgramTypes;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodQuestionnaires;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodRequirements;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodSelectionComposition;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodSelections;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodStudyPrograms;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ManageRegistrationPeriodTariffs;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\ViewRegistrationPeriod;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefLearningSystem;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * SEVIMA-style Registration Period resource (Periode Pendaftaran) under SPMB Settings
 * with left-sidebar sub-navigation for Period Data, Program Types, Form Tariffs,
 * Study Programs, Selection Stages, Requirements, and Questionnaires.
 */
class RegistrationPeriodResource extends Resource
{
    protected static ?string $model = AdmissionTrack::class;

    protected static ?string $slug = 'registration-periods';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.registration_periods.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.registration_periods.plural_label');
    }

    /**
     * Eager load relations and funnel counts to prevent N+1 queries on the Period list table.
     *
     * @return Builder<AdmissionTrack>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'wave.academicPeriod',
                'refAdmissionWave',
                'refAdmissionTrack.registrationType',
                'refLearningSystem',
                'refRegistrationType',
                'defaultScholarship',
                'registrationType',
                'tariffs',
            ])
            ->withCount([
                'interests',
                'applicants',
                'applicants as passed_applicants_count' => static fn (Builder $query): Builder => $query->whereIn('status', [
                    ApplicantStatus::Passed->value,
                    ApplicantStatus::Enrolled->value,
                ]),
                'applicants as reregistered_applicants_count' => static fn (Builder $query): Builder => $query->where('is_reregistered', true),
                'applicants as enrolled_applicants_count' => static fn (Builder $query): Builder => $query->where('status', ApplicantStatus::Enrolled->value),
            ]);
    }

    /**
     * Render left vertical sub-navigation menu inside each Registration Period record.
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewRegistrationPeriod::class,
            ManageRegistrationPeriodProgramTypes::class,
            ManageRegistrationPeriodTariffs::class,
            ManageRegistrationPeriodStudyPrograms::class,
            ManageRegistrationPeriodSelections::class,
            ManageRegistrationPeriodSelectionComposition::class,
            ManageRegistrationPeriodRequirements::class,
            ManageRegistrationPeriodQuestionnaires::class,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.registration_periods.sections.summary'))
                ->description(__('spmb.registration_periods.sections.summary_description'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        TextInput::make('name')
                            ->label(__('spmb.registration_periods.view_fields.name'))
                            ->required()
                            ->maxLength(120),
                        Hidden::make('admission_wave_id'),
                        Select::make('academic_period_id')
                            ->label(__('spmb.registration_periods.view_fields.period'))
                            ->options(static fn (): array => AcademicPeriod::query()
                                ->orderByDesc('code')
                                ->get()
                                ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                                    $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->dehydrated(false)
                            ->afterStateHydrated(static function (Select $component, ?AdmissionTrack $record): void {
                                if ($record !== null) {
                                    $component->state($record->resolveWave()?->academic_period_id);
                                }
                            })
                            ->afterStateUpdated(static function (Set $set, mixed $state): void {
                                $waveId = self::resolveOperationalWaveId(filled($state) ? (int) $state : null);
                                $set('admission_wave_id', $waveId);
                            }),
                        Select::make('ref_admission_wave_id')
                            ->label(__('spmb.registration_periods.view_fields.wave'))
                            ->relationship('refAdmissionWave', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                            ->getOptionLabelFromRecordUsing(static fn (RefAdmissionWave $record): string => sprintf('%s — %s', $record->code, $record->name))
                            ->searchable(['code', 'name'])
                            ->preload()
                            ->required(),
                        Select::make('ref_admission_track_id')
                            ->label(__('spmb.registration_periods.view_fields.track'))
                            ->relationship('refAdmissionTrack', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                            ->getOptionLabelFromRecordUsing(static fn (RefAdmissionTrack $record): string => sprintf('%s — %s', $record->code, $record->name))
                            ->searchable(['code', 'name', 'track_group'])
                            ->preload()
                            ->live()
                            ->afterStateUpdated(static function (Set $set, mixed $state): void {
                                if (! filled($state)) {
                                    return;
                                }

                                $refTrack = RefAdmissionTrack::query()->find((int) $state);

                                if ($refTrack?->ref_registration_type_id !== null) {
                                    $set('ref_registration_type_id', $refTrack->ref_registration_type_id);
                                }
                            })
                            ->required(),
                        Select::make('ref_learning_system_id')
                            ->label(__('spmb.registration_periods.view_fields.learning_system'))
                            ->relationship('refLearningSystem', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                            ->getOptionLabelFromRecordUsing(static fn (RefLearningSystem $record): string => sprintf('%s — %s', $record->code, $record->name))
                            ->searchable(['code', 'name'])
                            ->preload()
                            ->required(),
                    ])->columnSpan(1),

                    Group::make([
                        Select::make('ref_registration_type_id')
                            ->label(__('spmb.registration_periods.view_fields.registration_type'))
                            ->relationship('refRegistrationType', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('feeder_code'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('education_level_label')
                            ->label(__('spmb.registration_periods.view_fields.education_level'))
                            ->default('Sarjana (S1)')
                            ->required()
                            ->maxLength(100),
                        Select::make('selection_process_type')
                            ->label(__('spmb.registration_periods.view_fields.selection_process'))
                            ->options([
                                'Seleksi Bersama' => __('spmb.registration_periods.selection_processes.Seleksi Bersama'),
                                'One Day Service' => __('spmb.registration_periods.selection_processes.One Day Service'),
                            ])
                            ->default('Seleksi Bersama')
                            ->helperText(__('spmb.registration_periods.helpers.selection_process_type'))
                            ->required(),
                        Select::make('is_active')
                            ->label(__('spmb.registration_periods.view_fields.status'))
                            ->options([
                                '1' => __('spmb.registration_periods.statuses.active'),
                                '0' => __('spmb.registration_periods.statuses.inactive'),
                            ])
                            ->default('1')
                            ->formatStateUsing(static fn (mixed $state): string => (bool) $state ? '1' : '0')
                            ->dehydrateStateUsing(static fn (mixed $state): bool => (bool) (int) $state)
                            ->required(),
                    ])->columnSpan(1),
                ]),

            Tabs::make('period_settings_tabs')
                ->columnSpanFull()
                ->tabs([
                    Tab::make(__('spmb.registration_periods.tabs.complementary'))
                        ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                        ->columns(2)
                        ->schema([
                            Group::make([
                                DatePicker::make('start_date')
                                    ->label(__('spmb.registration_periods.view_fields.start_date'))
                                    ->required(),
                                DatePicker::make('end_date')
                                    ->label(__('spmb.registration_periods.view_fields.end_date'))
                                    ->required(),
                                DatePicker::make('finalization_end_date')
                                    ->label(__('spmb.registration_periods.view_fields.finalization_end_date'))
                                    ->required(),
                                DatePicker::make('reregistration_start_date')
                                    ->label(__('spmb.registration_periods.view_fields.reregistration_start_date'))
                                    ->required(),
                                DatePicker::make('reregistration_end_date')
                                    ->label(__('spmb.registration_periods.view_fields.reregistration_end_date'))
                                    ->required(),
                                Checkbox::make('is_paid')
                                    ->label(__('spmb.registration_periods.view_fields.is_paid'))
                                    ->default(true),
                                Checkbox::make('has_concentration')
                                    ->label(__('spmb.registration_periods.view_fields.has_concentration'))
                                    ->helperText(__('spmb.registration_periods.helpers.has_concentration'))
                                    ->default(false),
                                TextInput::make('va_expiry_days')
                                    ->label(__('spmb.registration_periods.view_fields.va_expiry_days'))
                                    ->helperText(__('spmb.registration_periods.helpers.va_expiry_days'))
                                    ->numeric()
                                    ->default(14)
                                    ->minValue(1)
                                    ->maxValue(365)
                                    ->required(),
                                TextInput::make('max_unique_nik')
                                    ->label(__('spmb.registration_periods.view_fields.max_unique_nik'))
                                    ->numeric()
                                    ->default(2)
                                    ->minValue(1)
                                    ->maxValue(20)
                                    ->required(),
                                TextInput::make('reregistration_reminder_days')
                                    ->label(__('spmb.registration_periods.view_fields.reregistration_reminder_days'))
                                    ->helperText(__('spmb.registration_periods.helpers.reregistration_reminder_days'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(90),
                            ])->columnSpan(1),

                            Group::make([
                                Checkbox::make('is_kipk')
                                    ->label(__('spmb.registration_periods.view_fields.is_kipk'))
                                    ->default(false),
                                TextInput::make('max_kipk_points')
                                    ->label(__('spmb.registration_periods.view_fields.max_kipk_points'))
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->maxValue(1000)
                                    ->required(),
                                TextInput::make('applicant_code_prefix')
                                    ->label(__('spmb.registration_periods.view_fields.applicant_code_prefix'))
                                    ->maxLength(20),
                                TextInput::make('applicant_code_digits')
                                    ->label(__('spmb.registration_periods.view_fields.applicant_code_digits'))
                                    ->numeric()
                                    ->default(3)
                                    ->minValue(1)
                                    ->maxValue(10),
                                TextInput::make('exam_number_prefix')
                                    ->label(__('spmb.registration_periods.view_fields.exam_number_prefix'))
                                    ->maxLength(20),
                                TextInput::make('exam_number_digits')
                                    ->label(__('spmb.registration_periods.view_fields.exam_number_digits'))
                                    ->numeric()
                                    ->default(3)
                                    ->minValue(1)
                                    ->maxValue(10),
                                TextInput::make('sort_order')
                                    ->label(__('spmb.registration_periods.view_fields.sort_order'))
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1),
                                Checkbox::make('uses_report_card_scoring')
                                    ->label(__('spmb.registration_periods.view_fields.uses_report_card_scoring'))
                                    ->default(false),
                                Checkbox::make('allows_referral')
                                    ->label(__('spmb.registration_periods.view_fields.allows_referral'))
                                    ->default(true),
                            ])->columnSpan(1),
                        ]),

                    Tab::make(__('spmb.registration_periods.tabs.settings'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->columns(2)
                        ->schema([
                            Group::make([
                                TextInput::make('max_entry_year')
                                    ->label(__('spmb.registration_periods.view_fields.max_entry_year'))
                                    ->numeric()
                                    ->minValue(2000)
                                    ->maxValue(2100),
                                TextInput::make('max_graduation_year')
                                    ->label(__('spmb.registration_periods.view_fields.max_graduation_year'))
                                    ->numeric()
                                    ->minValue(1980)
                                    ->maxValue(2100),
                                DatePicker::make('min_birth_date')
                                    ->label(__('spmb.registration_periods.view_fields.min_birth_date')),
                                DatePicker::make('max_birth_date')
                                    ->label(__('spmb.registration_periods.view_fields.max_birth_date')),
                                Checkbox::make('show_quota')
                                    ->label(__('spmb.registration_periods.view_fields.show_quota'))
                                    ->default(true),
                                Checkbox::make('show_pesantren_data')
                                    ->label(__('spmb.registration_periods.view_fields.show_pesantren_data'))
                                    ->default(false),
                                Checkbox::make('show_selection_score')
                                    ->label(__('spmb.registration_periods.view_fields.show_selection_score'))
                                    ->default(false),
                                DatePicker::make('score_announcement_date')
                                    ->label(__('spmb.registration_periods.view_fields.score_announcement_date')),
                                TimePicker::make('score_announcement_time')
                                    ->label(__('spmb.registration_periods.view_fields.score_announcement_time'))
                                    ->seconds(false)
                                    ->format('H:i'),
                                DatePicker::make('acceptance_announcement_date')
                                    ->label(__('spmb.registration_periods.view_fields.acceptance_announcement_date')),
                            ])->columnSpan(1),

                            Group::make([
                                TimePicker::make('acceptance_announcement_time')
                                    ->label(__('spmb.registration_periods.view_fields.acceptance_announcement_time'))
                                    ->seconds(false)
                                    ->format('H:i'),
                                Checkbox::make('can_edit_biodata')
                                    ->label(__('spmb.registration_periods.view_fields.can_edit_biodata'))
                                    ->default(true),
                                Checkbox::make('can_change_program')
                                    ->label(__('spmb.registration_periods.view_fields.can_change_program'))
                                    ->default(false),
                                Checkbox::make('can_choose_same_program')
                                    ->label(__('spmb.registration_periods.view_fields.can_choose_same_program'))
                                    ->default(false),
                                Checkbox::make('can_choose_same_faculty')
                                    ->label(__('spmb.registration_periods.view_fields.can_choose_same_faculty'))
                                    ->default(true),
                                Checkbox::make('allows_voucher')
                                    ->label(__('spmb.registration_periods.view_fields.allows_voucher'))
                                    ->default(false),
                                Checkbox::make('opens_scholarship')
                                    ->label(__('spmb.registration_periods.view_fields.opens_scholarship'))
                                    ->helperText(__('spmb.registration_periods.helpers.opens_scholarship'))
                                    ->default(false),
                                Checkbox::make('generate_selection_invoice_on_finalization')
                                    ->label(__('spmb.registration_periods.view_fields.generate_selection_invoice_on_finalization'))
                                    ->default(false),
                                Checkbox::make('auto_pass_selection')
                                    ->label(__('spmb.registration_periods.view_fields.auto_pass_selection'))
                                    ->helperText(__('spmb.registration_periods.helpers.auto_pass_selection'))
                                    ->default(false),
                            ])->columnSpan(1),
                        ]),

                    Tab::make(__('spmb.registration_periods.tabs.notes'))
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->columns(1)
                        ->schema([
                            RichEditor::make('track_detail_info')
                                ->label(__('spmb.registration_periods.view_fields.track_detail_info'))
                                ->helperText(__('spmb.registration_periods.helpers.track_detail_info')),
                            RichEditor::make('finalization_info')
                                ->label(__('spmb.registration_periods.view_fields.finalization_info'))
                                ->helperText(__('spmb.registration_periods.helpers.finalization_info')),
                            RichEditor::make('registration_proof_info')
                                ->label(__('spmb.registration_periods.view_fields.registration_proof_info'))
                                ->helperText(__('spmb.registration_periods.helpers.registration_proof_info')),
                            RichEditor::make('exam_card_location_info')
                                ->label(__('spmb.registration_periods.view_fields.exam_card_location_info'))
                                ->helperText(__('spmb.registration_periods.helpers.exam_card_location_info')),
                            RichEditor::make('exam_card_lateness_info')
                                ->label(__('spmb.registration_periods.view_fields.exam_card_lateness_info'))
                                ->helperText(__('spmb.registration_periods.helpers.exam_card_lateness_info')),
                            RichEditor::make('exam_card_notes_info')
                                ->label(__('spmb.registration_periods.view_fields.exam_card_notes_info'))
                                ->helperText(__('spmb.registration_periods.helpers.exam_card_notes_info')),
                            RichEditor::make('accepted_info')
                                ->label(__('spmb.registration_periods.view_fields.accepted_info'))
                                ->helperText(__('spmb.registration_periods.helpers.accepted_info')),
                            RichEditor::make('rejected_info')
                                ->label(__('spmb.registration_periods.view_fields.rejected_info'))
                                ->helperText(__('spmb.registration_periods.helpers.rejected_info')),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->recordUrl(static fn (AdmissionTrack $record): string => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label(__('spmb.registration_periods.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->description(static fn (AdmissionTrack $record): string => (string) $record->code)
                    ->searchable(['name', 'code'])
                    ->sortable(),
                TextColumn::make('registration_channel')
                    ->label(__('spmb.registration_periods.columns.channel'))
                    ->weight(FontWeight::SemiBold)
                    ->state(static function (AdmissionTrack $record): string {
                        $wave = $record->resolveWave();
                        $waveName = $record->refAdmissionWave?->name ?? $wave?->name;

                        if (! filled($waveName)) {
                            return '-';
                        }

                        $periodName = $wave?->academicPeriod?->name;

                        return filled($periodName)
                            ? sprintf('%s — %s', $periodName, $waveName)
                            : (string) $waveName;
                    })
                    ->description(static function (AdmissionTrack $record): string {
                        $trackLabel = $record->refAdmissionTrack?->name ?? $record->type->getLabel();
                        $systemLabel = $record->refLearningSystem?->name
                            ?? (filled($record->learning_system) ? $record->learning_system : '-');

                        return sprintf('%s • %s', $trackLabel, $systemLabel);
                    }),
                TextColumn::make('execution_window')
                    ->label(__('spmb.registration_periods.columns.execution_window'))
                    ->badge()
                    ->state(static function (AdmissionTrack $record): string {
                        return match ($record->resolveLiveStatus()) {
                            'open' => __('spmb.registration_periods.statuses.open'),
                            'upcoming' => __('spmb.registration_periods.statuses.upcoming'),
                            default => __('spmb.registration_periods.statuses.closed'),
                        };
                    })
                    ->color(static function (AdmissionTrack $record): string {
                        return match ($record->resolveLiveStatus()) {
                            'open' => 'success',
                            'upcoming' => 'warning',
                            default => 'danger',
                        };
                    })
                    ->description(static function (AdmissionTrack $record): string {
                        $startDate = $record->resolveStartDate();
                        $endDate = $record->resolveEndDate();

                        if ($startDate === null && $endDate === null) {
                            return __('spmb.registration_periods.statuses.unscheduled');
                        }

                        $start = $startDate?->translatedFormat('d M Y') ?? '-';
                        $end = $endDate?->translatedFormat('d M Y') ?? '-';

                        return sprintf('%s – %s', $start, $end);
                    }, position: 'above'),
                IconColumn::make('is_paid_form')
                    ->label(__('spmb.registration_periods.columns.is_paid'))
                    ->state(static fn (AdmissionTrack $record): bool => $record->isPaidForm())
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('is_active')
                    ->label(__('spmb.registration_periods.columns.status'))
                    ->badge()
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('spmb.registration_periods.statuses.active')
                        : __('spmb.registration_periods.statuses.inactive'))
                    ->color(static fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('funnel_summary_lines')
                    ->label(__('spmb.registration_periods.columns.funnel'))
                    ->listWithLineBreaks(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('spmb.registration_periods.filters.period'))
                    ->options(static fn (): array => AcademicPeriod::query()
                        ->orderByDesc('code')
                        ->get()
                        ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                            $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                        ])
                        ->all())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        static fn (Builder $q) => $q->whereHas(
                            'wave',
                            static fn (Builder $waveQuery) => $waveQuery->where('academic_period_id', (int) $data['value']),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_admission_wave_id')
                    ->label(__('spmb.registration_periods.filters.wave'))
                    ->relationship('refAdmissionWave', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_admission_track_id')
                    ->label(__('spmb.registration_periods.filters.track'))
                    ->relationship('refAdmissionTrack', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_learning_system_id')
                    ->label(__('spmb.registration_periods.filters.learning_system'))
                    ->relationship('refLearningSystem', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('is_active')
                    ->label(__('spmb.registration_periods.filters.status'))
                    ->options([
                        '1' => __('spmb.registration_periods.statuses.active'),
                        '0' => __('spmb.registration_periods.statuses.inactive'),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        isset($data['value']) && $data['value'] !== '',
                        static fn (Builder $q) => $q->where('is_active', (bool) (int) $data['value']),
                    )),
                SelectFilter::make('registration_status')
                    ->label(__('spmb.registration_periods.filters.registration_status'))
                    ->options([
                        'open' => __('spmb.registration_periods.statuses.open'),
                        'closed' => __('spmb.registration_periods.statuses.closed_short'),
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        $status = $data['value'] ?? null;

                        if (! filled($status)) {
                            return $query;
                        }

                        $today = now()->toDateString();

                        if ($status === 'open') {
                            return $query->whereHas('wave', static function (Builder $waveQuery) use ($today): void {
                                $waveQuery->where('is_active', true)
                                    ->where(static function (Builder $startQuery) use ($today): void {
                                        $startQuery->whereNull('start_date')
                                            ->orWhereDate('start_date', '<=', $today);
                                    })
                                    ->where(static function (Builder $endQuery) use ($today): void {
                                        $endQuery->whereNull('end_date')
                                            ->orWhereDate('end_date', '>=', $today);
                                    });
                            });
                        }

                        return $query->where(static function (Builder $sub) use ($today): void {
                            $sub->whereDoesntHave('wave')
                                ->orWhereHas('wave', static function (Builder $waveQuery) use ($today): void {
                                    $waveQuery->where('is_active', false)
                                        ->orWhereDate('end_date', '<', $today)
                                        ->orWhereDate('start_date', '>', $today);
                                });
                        });
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(6)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Resolve an operational AdmissionWave ID for a given AcademicPeriod so period-scoped
     * schedule fallbacks and filters remain linked cleanly.
     */
    public static function resolveOperationalWaveId(?int $academicPeriodId): ?int
    {
        return AdmissionWave::query()
            ->when(
                $academicPeriodId !== null,
                static fn (Builder $query): Builder => $query->where('academic_period_id', $academicPeriodId),
            )
            ->orderByDesc('is_active')
            ->orderBy('wave_number')
            ->value('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistrationPeriods::route('/'),
            'create' => CreateRegistrationPeriod::route('/create'),
            'view' => ViewRegistrationPeriod::route('/{record}'),
            'edit' => EditRegistrationPeriod::route('/{record}/edit'),
            'program-types' => ManageRegistrationPeriodProgramTypes::route('/{record}/program-types'),
            'tariffs' => ManageRegistrationPeriodTariffs::route('/{record}/tariffs'),
            'study-programs' => ManageRegistrationPeriodStudyPrograms::route('/{record}/study-programs'),
            'selections' => ManageRegistrationPeriodSelections::route('/{record}/selections'),
            'selection-composition' => ManageRegistrationPeriodSelectionComposition::route('/{record}/selection-composition'),
            'requirements' => ManageRegistrationPeriodRequirements::route('/{record}/requirements'),
            'questionnaires' => ManageRegistrationPeriodQuestionnaires::route('/{record}/questionnaires'),
        ];
    }
}
