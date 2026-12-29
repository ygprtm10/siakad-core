<?php

namespace App\Filament\Academic\Resources\GraduationParticipants;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\CreateGraduationParticipant;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\EditGraduationParticipant;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\ListGraduationParticipants;
use App\Filament\Academic\Resources\GraduationParticipants\Pages\ViewGraduationParticipant;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationParticipant;
use App\Models\Academic\YudisiumApplication;
use App\Models\User;
use App\Services\Academic\GraduationManagementService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 2nd & final submenu under SIM Akademik Perkuliahan > Data Wisuda:
 * Peserta Wisuda (slug: list-pesertawisuda, sort: 2).
 */
class GraduationParticipantResource extends Resource
{
    protected static ?string $model = GraduationParticipant::class;

    protected static ?string $slug = 'list-pesertawisuda';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_wisuda';
    }

    public static function getNavigationLabel(): string
    {
        return __('graduation_participant.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('graduation_participant.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('graduation_participant.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        if (! self::canManage()) {
            return false;
        }

        if ($record instanceof GraduationParticipant && $record->is_validated) {
            return false;
        }

        return true;
    }

    public static function canDelete(Model $record): bool
    {
        if (! self::canManage()) {
            return false;
        }

        if ($record instanceof GraduationParticipant && $record->is_validated) {
            return false;
        }

        return true;
    }

    /**
     * @return Builder<GraduationParticipant>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->join('academic_students', 'academic_students.id', '=', 'graduation_participants.student_id')
            ->select('graduation_participants.*')
            ->with([
                'graduationPeriod',
                'graduationGroup',
                'yudisiumApplication.yudisiumPeriod',
                'student.studyProgram',
                'student.entryPeriod',
                'student.semesterStatuses',
            ]);
    }

    /**
     * Avoid ambiguous unqualified "id" on /{record} and /{record}/edit route binding.
     *
     * @return Builder<GraduationParticipant>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'graduationPeriod.academicPeriod',
                'graduationGroup',
                'yudisiumApplication.yudisiumPeriod',
                'student.studyProgram',
                'student.entryPeriod',
                'student.semesterStatuses',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            Select::make('yudisium_application_id')
                                ->label(__('graduation_participant.fields.yudisium_student'))
                                ->placeholder(__('graduation_participant.fields.yudisium_student_placeholder'))
                                ->searchable()
                                ->native(false)
                                ->live()
                                ->disabled(static fn (string $operation): bool => $operation === 'edit')
                                ->dehydrated(true)
                                ->options(static fn (?GraduationParticipant $record): array => app(GraduationManagementService::class)
                                    ->searchEligibleYudisiumApplicationOptions('', $record?->yudisium_application_id, 50))
                                ->getSearchResultsUsing(static fn (string $search, ?GraduationParticipant $record): array => app(GraduationManagementService::class)
                                    ->searchEligibleYudisiumApplicationOptions($search, $record?->yudisium_application_id, 50))
                                ->getOptionLabelUsing(static function (mixed $value): ?string {
                                    if (! is_numeric($value)) {
                                        return null;
                                    }

                                    $application = YudisiumApplication::query()
                                        ->with(['student', 'yudisiumPeriod'])
                                        ->find((int) $value);

                                    return $application instanceof YudisiumApplication
                                        ? app(GraduationManagementService::class)->formatYudisiumApplicationOptionLabel($application)
                                        : null;
                                })
                                ->afterStateUpdated(static function (mixed $state, Get $get, Set $set): void {
                                    $service = app(GraduationManagementService::class);
                                    $summary = $service->resolveYudisiumApplicationSummary(is_numeric($state) ? (int) $state : null);

                                    $set('cohort_display', $summary['cohort']);
                                    $set('study_program_display', $summary['study_program']);
                                    $set('yudisium_period_display', $summary['yudisium_period']);
                                    $set('ipk_display', $summary['ipk']);

                                    $graduationPeriodId = is_numeric($get('graduation_period_id'))
                                        ? (int) $get('graduation_period_id')
                                        : 0;
                                    $studyProgramId = $summary['study_program_id'] ?? 0;

                                    $group = ($graduationPeriodId > 0 && $studyProgramId > 0)
                                        ? $service->resolveMatchingGroupForStudent($graduationPeriodId, $studyProgramId)
                                        : null;

                                    $set('invitations_count', $group instanceof GraduationGroup ? (int) $group->invitations_per_participant : 0);
                                })
                                ->required(),

                            TextInput::make('cohort_display')
                                ->label(__('graduation_participant.fields.cohort'))
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('study_program_display')
                                ->label(__('graduation_participant.fields.study_program'))
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('yudisium_period_display')
                                ->label(__('graduation_participant.fields.yudisium_period'))
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('ipk_display')
                                ->label(__('graduation_participant.fields.ipk'))
                                ->disabled()
                                ->dehydrated(false),

                            Select::make('graduation_period_id')
                                ->label(__('graduation_participant.fields.graduation_period'))
                                ->options(static fn (): array => app(GraduationManagementService::class)->getGraduationPeriodOptions())
                                ->default(static fn (): ?int => app(GraduationManagementService::class)->resolveDefaultGraduationPeriodId())
                                ->searchable()
                                ->native(false)
                                ->live()
                                ->afterStateUpdated(static function (mixed $state, Get $get, Set $set): void {
                                    $graduationPeriodId = is_numeric($state) ? (int) $state : 0;
                                    $applicationId = is_numeric($get('yudisium_application_id'))
                                        ? (int) $get('yudisium_application_id')
                                        : null;

                                    if ($graduationPeriodId <= 0 || $applicationId === null) {
                                        $set('invitations_count', 0);

                                        return;
                                    }

                                    $service = app(GraduationManagementService::class);
                                    $summary = $service->resolveYudisiumApplicationSummary($applicationId);
                                    $studyProgramId = $summary['study_program_id'] ?? 0;

                                    $group = $studyProgramId > 0
                                        ? $service->resolveMatchingGroupForStudent($graduationPeriodId, $studyProgramId)
                                        : null;

                                    $set('invitations_count', $group instanceof GraduationGroup ? (int) $group->invitations_per_participant : 0);
                                })
                                ->required(),
                        ]),

                        Group::make([
                            Checkbox::make('agrees_to_attend')
                                ->label(__('graduation_participant.fields.agrees_to_attend_checkbox'))
                                ->helperText(__('graduation_participant.fields.agrees_to_attend'))
                                ->default(false),

                            Checkbox::make('is_validated')
                                ->label(__('graduation_participant.fields.is_validated_checkbox'))
                                ->helperText(__('graduation_participant.fields.is_validated'))
                                ->default(false),

                            Checkbox::make('is_present')
                                ->label(__('graduation_participant.fields.is_present_checkbox'))
                                ->helperText(__('graduation_participant.fields.is_present'))
                                ->default(false),

                            TextInput::make('invitations_count')
                                ->label(__('graduation_participant.fields.invitations_count'))
                                ->numeric()
                                ->integer()
                                ->default(0)
                                ->readOnly()
                                ->dehydrated(true),

                            TextInput::make('extra_invitations_count')
                                ->label(__('graduation_participant.fields.extra_invitations_count'))
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->default(0)
                                ->required(),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('academic_students.nim', 'asc')
            ->searchPlaceholder(__('graduation_participant.search_placeholder'))
            ->recordActionsColumnLabel(__('graduation_participant.columns.actions'))
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('graduation_participant.columns.nim'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->where(static function (Builder $inner) use ($like): void {
                            $inner->where('academic_students.nim', 'like', $like)
                                ->orWhere('academic_students.full_name', 'like', $like);
                        });
                    })
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('academic_students.nim', $direction))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('student.full_name')
                    ->label(__('graduation_participant.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('academic_students.full_name', $direction))
                    ->wrap(),

                TextColumn::make('cohort_display')
                    ->label(__('graduation_participant.columns.cohort'))
                    ->state(static fn (GraduationParticipant $record): string => app(GraduationManagementService::class)
                        ->resolveStudentCohort($record->student))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('study_program_display')
                    ->label(__('graduation_participant.columns.study_program'))
                    ->state(static fn (GraduationParticipant $record): string => (string) ($record->student?->studyProgram?->formatted_name ?? '-'))
                    ->wrap(),

                TextColumn::make('yudisium_period_display')
                    ->label(__('graduation_participant.columns.yudisium_period'))
                    ->state(static fn (GraduationParticipant $record): string => (string) (
                        $record->yudisiumApplication?->yudisiumPeriod?->name
                        ?? $record->yudisiumApplication?->yudisiumPeriod?->code
                        ?? '-'
                    ))
                    ->wrap(),

                TextColumn::make('ipk_display')
                    ->label(__('graduation_participant.columns.ipk'))
                    ->state(static fn (GraduationParticipant $record): string => app(GraduationManagementService::class)
                        ->resolveStudentIpkFormatted($record->student))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                IconColumn::make('agrees_to_attend')
                    ->label(__('graduation_participant.columns.agrees_to_attend'))
                    ->boolean()
                    ->alignCenter(),

                IconColumn::make('is_validated')
                    ->label(__('graduation_participant.columns.is_validated'))
                    ->boolean()
                    ->alignCenter(),

                IconColumn::make('is_present')
                    ->label(__('graduation_participant.columns.is_present'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('graduation_period_id')
                    ->label(__('graduation_participant.filters.graduation_period'))
                    ->placeholder(__('graduation_participant.filters.all_graduation_periods'))
                    ->options(static fn (): array => app(GraduationManagementService::class)->getGraduationPeriodOptions())
                    ->default(static fn (): ?int => app(GraduationManagementService::class)->resolveDefaultGraduationPeriodId())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if (! is_numeric($val) || (int) $val <= 0) {
                            return $query;
                        }

                        return $query->where('graduation_participants.graduation_period_id', (int) $val);
                    }),

                SelectFilter::make('graduation_group_id')
                    ->label(__('graduation_participant.filters.graduation_group'))
                    ->placeholder(__('graduation_participant.filters.all_groups'))
                    ->options(static fn (): array => app(GraduationManagementService::class)->getGraduationGroupOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if (! is_numeric($val) || (int) $val <= 0) {
                            return $query;
                        }

                        return $query->where('graduation_participants.graduation_group_id', (int) $val);
                    }),

                SelectFilter::make('yudisium_period_id')
                    ->label(__('graduation_participant.filters.yudisium_period'))
                    ->placeholder(__('graduation_participant.filters.all_yudisium_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if (! is_numeric($val) || (int) $val <= 0) {
                            return $query;
                        }

                        return $query->whereHas(
                            'yudisiumApplication',
                            static fn (Builder $appQuery): Builder => $appQuery->where('yudisium_period_id', (int) $val),
                        );
                    }),

                SelectFilter::make('unit_key')
                    ->label(__('graduation_participant.filters.study_program'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(YudisiumService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(YudisiumService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereIn('academic_students.study_program_id', $programIds);
                    }),

                SelectFilter::make('agrees_to_attend')
                    ->label(__('graduation_participant.filters.agrees_to_attend'))
                    ->placeholder(__('graduation_participant.filters.all'))
                    ->options(static fn (): array => [
                        '1' => __('graduation_participant.boolean.yes'),
                        '0' => __('graduation_participant.boolean.no'),
                    ])
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if ($val !== '1' && $val !== '0') {
                            return $query;
                        }

                        return $query->where('graduation_participants.agrees_to_attend', $val === '1');
                    }),

                SelectFilter::make('is_present')
                    ->label(__('graduation_participant.filters.is_present'))
                    ->placeholder(__('graduation_participant.filters.all'))
                    ->options(static fn (): array => [
                        '1' => __('graduation_participant.boolean.yes'),
                        '0' => __('graduation_participant.boolean.no'),
                    ])
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;

                        if ($val !== '1' && $val !== '0') {
                            return $query;
                        }

                        return $query->where('graduation_participants.is_present', $val === '1');
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 3])
            ->toolbarActions([
                BulkAction::make('validateParticipantsBulk')
                    ->label(__('graduation_participant.actions.validate_participants'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedCheckBadge)
                    ->modalHeading(__('graduation_participant.modals.validate.heading'))
                    ->modalDescription(__('graduation_participant.modals.validate.description'))
                    ->modalCancelActionLabel(__('graduation_participant.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $updated = app(GraduationManagementService::class)->validateParticipants(
                            $records,
                            Auth::id() !== null ? (int) Auth::id() : null,
                        );

                        Notification::make()
                            ->success()
                            ->title(__('graduation_participant.notifications.validated', ['count' => $updated]))
                            ->send();
                    }),

                BulkAction::make('setPresentBulk')
                    ->label(__('graduation_participant.actions.set_present'))
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->color('info')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedUserCircle)
                    ->modalHeading(__('graduation_participant.modals.set_present.heading'))
                    ->modalDescription(__('graduation_participant.modals.set_present.description'))
                    ->modalCancelActionLabel(__('graduation_participant.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $updated = app(GraduationManagementService::class)->markParticipantsPresent($records);

                        Notification::make()
                            ->success()
                            ->title(__('graduation_participant.notifications.marked_present', ['count' => $updated]))
                            ->send();
                    }),

                DeleteBulkAction::make()
                    ->label(__('graduation_participant.actions.delete'))
                    ->color('danger')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('graduation_participant.modals.delete.heading'))
                    ->modalDescription(__('graduation_participant.modals.delete.bulk_description'))
                    ->modalCancelActionLabel(__('graduation_participant.actions.cancel'))
                    ->deselectRecordsAfterCompletion()
                    ->action(static function (Collection $records): void {
                        abort_unless(self::canManage(), 403);

                        $result = app(GraduationManagementService::class)->deleteUnvalidatedParticipants($records);

                        if ($result['deleted'] === 0 && $result['skipped_validated'] > 0) {
                            Notification::make()
                                ->warning()
                                ->title(__('graduation_participant.notifications.none_deleted_validated'))
                                ->send();

                            return;
                        }

                        if ($result['skipped_validated'] > 0) {
                            Notification::make()
                                ->warning()
                                ->title(__('graduation_participant.notifications.bulk_deleted_with_skipped', [
                                    'deleted' => $result['deleted'],
                                    'skipped' => $result['skipped_validated'],
                                ]))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('graduation_participant.notifications.bulk_deleted', [
                                'deleted' => $result['deleted'],
                            ]))
                            ->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('graduation_participant.actions.detail'))
                    ->url(static fn (GraduationParticipant $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('graduation_participant.actions.delete'))
                    ->visible(static fn (GraduationParticipant $record): bool => self::canManage())
                    ->disabled(static fn (GraduationParticipant $record): bool => (bool) $record->is_validated)
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('graduation_participant.modals.delete.heading'))
                    ->modalDescription(__('graduation_participant.modals.delete.description'))
                    ->modalCancelActionLabel(__('graduation_participant.actions.cancel'))
                    ->action(static function (GraduationParticipant $record): void {
                        abort_unless(self::canDelete($record), 403);

                        try {
                            app(GraduationManagementService::class)->deleteParticipant($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('graduation_participant.validation.locked_after_validation'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('graduation_participant.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('graduation_participant.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGraduationParticipants::route('/'),
            'create' => CreateGraduationParticipant::route('/tambah'),
            'view' => ViewGraduationParticipant::route('/{record}'),
            'edit' => EditGraduationParticipant::route('/{record}/edit'),
        ];
    }
}
