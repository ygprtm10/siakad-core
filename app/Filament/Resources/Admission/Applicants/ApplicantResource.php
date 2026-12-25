<?php

namespace App\Filament\Resources\Admission\Applicants;

use App\Enums\ApplicantStatus;
use App\Enums\Gender;
use App\Enums\RegionLevel;
use App\Enums\UserRole;
use App\Exceptions\AdmissionException;
use App\Filament\Resources\Admission\Applicants\Pages\CreateApplicant;
use App\Filament\Resources\Admission\Applicants\Pages\EditApplicant;
use App\Filament\Resources\Admission\Applicants\Pages\ListApplicants;
use App\Filament\Resources\Admission\Applicants\Pages\ViewApplicant;
use App\Filament\Resources\Admission\Applicants\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Admission\Applicants\RelationManagers\InvoicesRelationManager;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\Applicant;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Admission\ApplicantWorkflowService;
use App\Services\Admission\GenerateStudentNumberService;
use App\Services\Admission\StudentEnrollmentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use STS\FilamentImpersonate\Actions\Impersonate;

/**
 * Filament resource for managing admission applicants, verification, selection, and SEVIMA 2-stage enrollment.
 */
class ApplicantResource extends Resource
{
    protected static ?string $model = Applicant::class;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 2;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return null;
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.navigation.applicants');
    }

    /**
     * Eager load applicant relations required for the Pendaftar table columns and status badges.
     *
     * @return Builder<Applicant>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user',
            'wave.academicPeriod',
            'track',
            'firstChoiceProgram',
            'secondChoiceProgram',
            'acceptedProgram',
            'invoices',
        ]);
    }

    public static function getModelLabel(): string
    {
        return __('admission.applicants.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.applicants.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admission.applicants.sections.registration'))
                ->columns(2)
                ->schema([
                    TextInput::make('registration_number')
                        ->label(__('admission.applicants.fields.registration_number'))
                        ->maxLength(40)
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit'),
                    Select::make('admission_wave_id')
                        ->label(__('admission.applicants.fields.wave'))
                        ->relationship('wave', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('admission_track_id')
                        ->label(__('admission.applicants.fields.track'))
                        ->relationship('track', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('first_choice_program_id')
                        ->label(__('admission.applicants.fields.first_choice_program'))
                        ->options(static fn (): array => StudyProgram::query()->withoutUnitScope()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    Select::make('second_choice_program_id')
                        ->label(__('admission.applicants.fields.second_choice_program'))
                        ->options(static fn (): array => StudyProgram::query()->withoutUnitScope()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable(),
                    TextInput::make('nim')
                        ->label(__('admission.applicants.fields.nim'))
                        ->disabled(),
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
                        ->maxLength(16)
                        ->minLength(16)
                        ->rule('digits:16'),
                    TextInput::make('national_student_id')
                        ->label(__('admission.applicants.fields.national_student_id'))
                        ->maxLength(20),
                    Select::make('gender')
                        ->label(__('admission.applicants.fields.gender'))
                        ->options(Gender::class),
                    TextInput::make('birth_place')
                        ->label(__('admission.applicants.fields.birth_place'))
                        ->maxLength(100),
                    DatePicker::make('birth_date')
                        ->label(__('admission.applicants.fields.birth_date')),
                    Select::make('religion_id')
                        ->label(__('admission.applicants.fields.religion'))
                        ->relationship('religion', 'name')
                        ->searchable()
                        ->preload(),
                    TextInput::make('mother_name')
                        ->label(__('admission.applicants.fields.mother_name'))
                        ->maxLength(150),
                    TextInput::make('phone')
                        ->label(__('admission.applicants.fields.phone'))
                        ->tel()
                        ->maxLength(30),
                    TextInput::make('email')
                        ->label(__('admission.applicants.fields.email'))
                        ->email()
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
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('initials')
                    ->label(__('spmb.applicants.columns.avatar'))
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
                TextColumn::make('full_name')
                    ->label(__('spmb.applicants.columns.applicant_identity'))
                    ->weight('bold')
                    ->description(static fn (Applicant $record): string => $record->registration_number)
                    ->searchable(['full_name', 'registration_number', 'nim'])
                    ->sortable(),
                TextColumn::make('track.name')
                    ->label(__('spmb.applicants.columns.registration_channel'))
                    ->weight('medium')
                    ->description(static function (Applicant $record): string {
                        $segments = array_filter([
                            $record->wave?->academicPeriod?->name,
                            $record->wave?->name,
                            $record->track?->learning_system,
                        ]);

                        return $segments !== [] ? implode(' • ', $segments) : '-';
                    })
                    ->sortable(),
                TextColumn::make('firstChoiceProgram.name')
                    ->label(__('spmb.applicants.columns.study_programs'))
                    ->formatStateUsing(static fn (?string $state): string => filled($state)
                        ? __('spmb.applicants.choice_one_prefix', ['program' => $state])
                        : '-')
                    ->description(static function (Applicant $record): ?string {
                        $parts = [];

                        if ($record->secondChoiceProgram !== null) {
                            $parts[] = __('spmb.applicants.choice_two_prefix', [
                                'program' => $record->secondChoiceProgram->name,
                            ]);
                        }

                        if ($record->acceptedProgram !== null) {
                            $parts[] = __('spmb.applicants.accepted_prefix', [
                                'program' => $record->acceptedProgram->name,
                            ]);
                        }

                        return $parts !== [] ? implode(' | ', $parts) : null;
                    })
                    ->placeholder('-'),
                TextColumn::make('registration_status_badges')
                    ->label(__('spmb.applicants.columns.registration_status'))
                    ->badge()
                    ->listWithLineBreaks()
                    ->color(static function (string $state): string {
                        if (
                            $state === __('spmb.applicants.badges.form_paid')
                            || $state === __('spmb.applicants.badges.form_waived')
                            || $state === __('spmb.applicants.badges.reregistered')
                            || $state === ApplicantStatus::Passed->getLabel()
                            || $state === ApplicantStatus::Enrolled->getLabel()
                            || str_starts_with($state, 'NIM:')
                        ) {
                            return 'success';
                        }

                        if (
                            $state === __('spmb.applicants.badges.form_unpaid')
                            || $state === ApplicantStatus::Failed->getLabel()
                        ) {
                            return 'danger';
                        }

                        if (
                            $state === __('spmb.applicants.badges.reregistration_pending')
                            || $state === __('spmb.applicants.badges.nim_pending')
                            || $state === ApplicantStatus::Submitted->getLabel()
                        ) {
                            return 'warning';
                        }

                        if ($state === ApplicantStatus::Verified->getLabel()) {
                            return 'info';
                        }

                        return 'gray';
                    }),
                TextColumn::make('email')
                    ->label(__('spmb.applicants.columns.contact'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->description(static fn (Applicant $record): ?string => $record->phone)
                    ->searchable(['email', 'phone'])
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('spmb.applicants.filters.academic_period'))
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
                SelectFilter::make('admission_wave_id')
                    ->label(__('spmb.applicants.filters.wave'))
                    ->relationship('wave', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('study_program_id')
                    ->label(__('spmb.applicants.filters.study_program'))
                    ->options(static fn (): array => StudyProgram::query()
                        ->withoutUnitScope()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        static function (Builder $q) use ($data): void {
                            $programId = (int) $data['value'];
                            $q->where(static function (Builder $sub) use ($programId): void {
                                $sub->where('first_choice_program_id', $programId)
                                    ->orWhere('second_choice_program_id', $programId)
                                    ->orWhere('second_study_program_id', $programId)
                                    ->orWhere('accepted_program_id', $programId);
                            });
                        },
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('admission_track_id')
                    ->label(__('spmb.applicants.filters.track'))
                    ->relationship('track', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('learning_system')
                    ->label(__('spmb.applicants.filters.learning_system'))
                    ->options(static fn (): array => AdmissionTrack::query()
                        ->whereNotNull('learning_system')
                        ->where('learning_system', '!=', '')
                        ->distinct()
                        ->orderBy('learning_system')
                        ->pluck('learning_system', 'learning_system')
                        ->all())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        static fn (Builder $q) => $q->whereHas(
                            'track',
                            static fn (Builder $trackQuery) => $trackQuery->where('learning_system', (string) $data['value']),
                        ),
                    )),
                SelectFilter::make('status')
                    ->label(__('spmb.applicants.filters.status'))
                    ->options(ApplicantStatus::class),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    Impersonate::make('impersonate_applicant')
                        ->label(__('admission.actions.impersonate_applicant'))
                        ->impersonateRecord(static fn (Applicant $record): ?User => ($record->user !== null && $record->user->hasRole(UserRole::Applicant->value))
                            ? $record->user
                            : null)
                        ->redirectTo(static fn (): string => url('/spmbfront'))
                        ->backTo(static fn (): string => static::getUrl('index', panel: 'spmb')),
                    Action::make('verify')
                        ->label(__('admission.actions.verify'))
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('primary')
                        ->visible(static fn (Applicant $record): bool => $record->status === ApplicantStatus::Submitted)
                        ->requiresConfirmation()
                        ->action(static function (Applicant $record): void {
                            try {
                                /** @var User $actor */
                                $actor = Auth::user();
                                app(ApplicantWorkflowService::class)->verifyApplication($record, $actor);

                                Notification::make()
                                    ->title(__('admission.notifications.applicant_verified'))
                                    ->success()
                                    ->send();
                            } catch (AdmissionException $exception) {
                                Notification::make()
                                    ->title($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('pass')
                        ->label(__('admission.actions.pass'))
                        ->icon(Heroicon::OutlinedAcademicCap)
                        ->color('success')
                        ->visible(static fn (Applicant $record): bool => $record->status === ApplicantStatus::Verified)
                        ->form([
                            Select::make('accepted_program_id')
                                ->label(__('admission.applicants.fields.accepted_program'))
                                ->options(static fn (): array => StudyProgram::query()
                                    ->withoutUnitScope()
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->default(static fn (Applicant $record): ?int => $record->first_choice_program_id)
                                ->required(),
                            TextInput::make('selection_score')
                                ->label(__('admission.applicants.fields.selection_score'))
                                ->numeric(),
                            Textarea::make('selection_notes')
                                ->label(__('admission.applicants.fields.selection_notes'))
                                ->rows(2),
                        ])
                        ->action(static function (Applicant $record, array $data): void {
                            try {
                                app(ApplicantWorkflowService::class)->decideSelection(
                                    $record,
                                    true,
                                    (int) $data['accepted_program_id'],
                                    isset($data['selection_score']) ? (float) $data['selection_score'] : null,
                                    $data['selection_notes'] ?? null,
                                );

                                Notification::make()
                                    ->title(__('admission.notifications.applicant_passed'))
                                    ->success()
                                    ->send();
                            } catch (AdmissionException $exception) {
                                Notification::make()
                                    ->title($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('fail')
                        ->label(__('admission.actions.fail'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(static fn (Applicant $record): bool => $record->status === ApplicantStatus::Verified)
                        ->form([
                            Textarea::make('selection_notes')
                                ->label(__('admission.applicants.fields.selection_notes'))
                                ->rows(2),
                        ])
                        ->action(static function (Applicant $record, array $data): void {
                            try {
                                app(ApplicantWorkflowService::class)->decideSelection(
                                    $record,
                                    false,
                                    null,
                                    null,
                                    $data['selection_notes'] ?? null,
                                );

                                Notification::make()
                                    ->title(__('admission.notifications.applicant_failed'))
                                    ->warning()
                                    ->send();
                            } catch (AdmissionException $exception) {
                                Notification::make()
                                    ->title($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('generate_nim')
                        ->label(__('admission.actions.generate_nim'))
                        ->icon(Heroicon::OutlinedIdentification)
                        ->color('info')
                        ->visible(static fn (Applicant $record): bool => $record->status === ApplicantStatus::Passed && blank($record->nim))
                        ->requiresConfirmation()
                        ->action(static function (Applicant $record): void {
                            try {
                                $updated = app(GenerateStudentNumberService::class)->generate($record);

                                Notification::make()
                                    ->title(__('admission.notifications.nim_generated', ['nim' => $updated->nim]))
                                    ->success()
                                    ->send();
                            } catch (AdmissionException $exception) {
                                Notification::make()
                                    ->title($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('cancel_nim')
                        ->label(__('admission.actions.cancel_nim'))
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('gray')
                        ->visible(static fn (Applicant $record): bool => $record->status === ApplicantStatus::Passed && filled($record->nim) && $record->student_id === null)
                        ->requiresConfirmation()
                        ->action(static function (Applicant $record): void {
                            try {
                                app(GenerateStudentNumberService::class)->cancelGeneratedNim($record);

                                Notification::make()
                                    ->title(__('admission.notifications.nim_cancelled'))
                                    ->success()
                                    ->send();
                            } catch (AdmissionException $exception) {
                                Notification::make()
                                    ->title($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('generate_student')
                        ->label(__('admission.actions.generate_student'))
                        ->icon(Heroicon::OutlinedUserPlus)
                        ->color('success')
                        ->visible(static fn (Applicant $record): bool => $record->status === ApplicantStatus::Passed && filled($record->nim) && $record->student_id === null)
                        ->requiresConfirmation()
                        ->action(static function (Applicant $record): void {
                            try {
                                $student = app(StudentEnrollmentService::class)->enroll($record);

                                Notification::make()
                                    ->title(__('admission.notifications.student_enrolled', ['nim' => $student->nim]))
                                    ->success()
                                    ->send();
                            } catch (AdmissionException $exception) {
                                Notification::make()
                                    ->title($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                    Action::make('cancel_enrollment')
                        ->label(__('admission.actions.cancel_enrollment'))
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->visible(static fn (Applicant $record): bool => $record->status === ApplicantStatus::Enrolled && $record->student_id !== null)
                        ->requiresConfirmation()
                        ->action(static function (Applicant $record): void {
                            try {
                                app(StudentEnrollmentService::class)->cancelEnrollment($record);

                                Notification::make()
                                    ->title(__('admission.notifications.enrollment_cancelled'))
                                    ->success()
                                    ->send();
                            } catch (AdmissionException $exception) {
                                Notification::make()
                                    ->title($exception->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                ])
                    ->color('gray')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::group.trigger.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_generate_nim')
                        ->label(__('admission.actions.bulk_generate_nim'))
                        ->icon(Heroicon::OutlinedIdentification)
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(GenerateStudentNumberService::class)->generateBulk($records);

                            Notification::make()
                                ->title(__('admission.notifications.bulk_nim_result', [
                                    'succeeded' => count($result['succeeded']),
                                    'failed' => count($result['failed']),
                                ]))
                                ->color(count($result['failed']) > 0 ? 'warning' : 'success')
                                ->send();
                        }),
                    BulkAction::make('bulk_generate_student')
                        ->label(__('admission.actions.bulk_generate_student'))
                        ->icon(Heroicon::OutlinedUserPlus)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(StudentEnrollmentService::class)->enrollBulk($records);

                            Notification::make()
                                ->title(__('admission.notifications.bulk_enrollment_result', [
                                    'succeeded' => count($result['succeeded']),
                                    'failed' => count($result['failed']),
                                ]))
                                ->color(count($result['failed']) > 0 ? 'warning' : 'success')
                                ->send();
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
            InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplicants::route('/'),
            'create' => CreateApplicant::route('/create'),
            'view' => ViewApplicant::route('/{record}'),
            'edit' => EditApplicant::route('/{record}/edit'),
        ];
    }
}
