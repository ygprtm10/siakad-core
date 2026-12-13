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
use App\Models\Admission\Applicant;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use STS\FilamentImpersonate\Actions\Impersonate;

/**
 * Filament resource for managing admission applicants, verification, selection, and SEVIMA 2-stage enrollment.
 */
class ApplicantResource extends Resource
{
    protected static ?string $model = Applicant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.admission');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.applicants.navigation_label');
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
            ->columns([
                TextColumn::make('registration_number')
                    ->label(__('admission.applicants.fields.registration_number'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('wave.name')
                    ->label(__('admission.applicants.fields.wave'))
                    ->sortable(),
                TextColumn::make('track.name')
                    ->label(__('admission.applicants.fields.track'))
                    ->badge(),
                TextColumn::make('acceptedProgram.name')
                    ->label(__('admission.applicants.fields.accepted_program'))
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('admission.applicants.fields.status'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_reregistered')
                    ->label(__('admission.applicants.fields.is_reregistered'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('nim')
                    ->label(__('admission.applicants.fields.nim'))
                    ->searchable()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('admission_wave_id')
                    ->label(__('admission.applicants.fields.wave'))
                    ->relationship('wave', 'name')
                    ->preload(),
                SelectFilter::make('admission_track_id')
                    ->label(__('admission.applicants.fields.track'))
                    ->relationship('track', 'name')
                    ->preload(),
                SelectFilter::make('status')
                    ->label(__('admission.applicants.fields.status'))
                    ->options(ApplicantStatus::class),
                TernaryFilter::make('is_reregistered')
                    ->label(__('admission.applicants.fields.is_reregistered')),
            ])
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
                        ->backTo(static fn (): string => static::getUrl('index', panel: 'admission')),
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
                ]),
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
