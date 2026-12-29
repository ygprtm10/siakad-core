<?php

namespace App\Filament\Academic\Resources\StudentActivities;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentActivities\Pages\CreateStudentActivity;
use App\Filament\Academic\Resources\StudentActivities\Pages\EditStudentActivity;
use App\Filament\Academic\Resources\StudentActivities\Pages\ListStudentActivities;
use App\Filament\Academic\Resources\StudentActivities\Pages\ViewStudentActivity;
use App\Models\Reference\AcademicPeriod;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivitySupervisor;
use App\Models\StudentAffairs\StudentActivityType;
use App\Models\User;
use App\Services\Academic\StudentActivityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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
use Illuminate\Support\Facades\Storage;

/**
 * 3rd submenu under SIM Akademik Kemahasiswaan > Aktivitas:
 * Aktivitas dan Prestasi (slug: list-aktivitasmhs, sort: 3).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class StudentActivityResource extends Resource
{
    protected static ?string $model = StudentActivity::class;

    protected static ?string $slug = 'list-aktivitasmhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.aktivitas';
    }

    public static function getNavigationLabel(): string
    {
        return __('student_activity.activities.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_activity.activities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_activity.activities.plural_label');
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
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    /**
     * @return Builder<StudentActivity>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'student',
                'group',
                'activityType',
                'academicPeriod',
                'level',
                'rank',
                'documentType',
                'validator',
                'supervisors.employee',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('student_activity.activities.sections.main'))
                    ->icon(Heroicon::OutlinedTrophy)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('student_id')
                                    ->label(__('student_activity.activities.fields.student'))
                                    ->placeholder(__('student_activity.activities.fields.student_placeholder'))
                                    ->searchable()
                                    ->native(false)
                                    ->options(static fn (): array => app(StudentActivityService::class)->searchStudentOptions())
                                    ->getSearchResultsUsing(static fn (string $search): array => app(StudentActivityService::class)->searchStudentOptions($search))
                                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(StudentActivityService::class)->getStudentOptionLabel($value))
                                    ->required(),

                                Select::make('student_activity_group_id')
                                    ->label(__('student_activity.activities.fields.group'))
                                    ->placeholder(__('student_activity.activities.fields.group_placeholder'))
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->options(static fn (): array => app(StudentActivityService::class)->getGroupSelectOptions())
                                    ->getSearchResultsUsing(static fn (string $search): array => app(StudentActivityService::class)->getGroupSelectOptions($search))
                                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(StudentActivityService::class)->getGroupOptionLabel($value))
                                    ->required(),

                                Select::make('ref_academic_period_id')
                                    ->label(__('student_activity.activities.fields.academic_period'))
                                    ->options(static fn (): array => app(StudentActivityService::class)->getAcademicPeriodOptions())
                                    ->default(static fn (): ?int => app(StudentActivityService::class)->resolveDefaultAcademicPeriodId())
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                TextInput::make('name')
                                    ->label(__('student_activity.activities.fields.name'))
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('name_en')
                                    ->label(__('student_activity.activities.fields.name_en'))
                                    ->maxLength(255)
                                    ->nullable(),

                                Select::make('student_activity_level_id')
                                    ->label(__('student_activity.activities.fields.level'))
                                    ->placeholder(__('student_activity.activities.fields.level_placeholder'))
                                    ->options(static fn (): array => app(StudentActivityService::class)->getLevelOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                Select::make('student_activity_rank_id')
                                    ->label(__('student_activity.activities.fields.rank'))
                                    ->placeholder(__('student_activity.activities.fields.rank_placeholder'))
                                    ->options(static fn (): array => app(StudentActivityService::class)->getRankOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->nullable()
                                    ->required(static fn (Get $get): bool => app(StudentActivityService::class)
                                        ->resolveActivityTypeCodeForGroup($get('student_activity_group_id')) === StudentActivityType::CODE_COMPETITION),

                                Radio::make('is_academic')
                                    ->label(__('student_activity.activities.fields.is_academic'))
                                    ->options(static fn (): array => StudentActivityService::activityKindOptions())
                                    ->inline()
                                    ->default(1)
                                    ->required(),

                                TextInput::make('role_title')
                                    ->label(__('student_activity.activities.fields.role_title'))
                                    ->maxLength(150)
                                    ->nullable(),

                                TextInput::make('location')
                                    ->label(__('student_activity.activities.fields.location'))
                                    ->maxLength(255)
                                    ->nullable(),

                                Textarea::make('organizer')
                                    ->label(__('student_activity.activities.fields.organizer'))
                                    ->rows(3)
                                    ->nullable()
                                    ->required(static fn (Get $get): bool => app(StudentActivityService::class)
                                        ->resolveActivityTypeCodeForGroup($get('student_activity_group_id')) === StudentActivityType::CODE_COMPETITION),
                            ]),

                        Group::make()
                            ->schema([
                                DatePicker::make('start_date')
                                    ->label(__('student_activity.activities.fields.start_date'))
                                    ->displayFormat('d-m-Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->required(),

                                DatePicker::make('end_date')
                                    ->label(__('student_activity.activities.fields.end_date'))
                                    ->displayFormat('d-m-Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->afterOrEqual('start_date')
                                    ->required(),

                                Select::make('student_activity_document_type_id')
                                    ->label(__('student_activity.activities.fields.document_type'))
                                    ->placeholder(__('student_activity.activities.fields.document_type_placeholder'))
                                    ->options(static fn (): array => app(StudentActivityService::class)->getDocumentTypeOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                TextInput::make('sk_number')
                                    ->label(__('student_activity.activities.fields.sk_number'))
                                    ->maxLength(120)
                                    ->nullable(),

                                DatePicker::make('sk_date')
                                    ->label(__('student_activity.activities.fields.sk_date'))
                                    ->displayFormat('d-m-Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->nullable(),

                                FileUpload::make('document_file_path')
                                    ->label(__('student_activity.activities.fields.document_file'))
                                    ->disk('public')
                                    ->directory('student-activities')
                                    ->acceptedFileTypes([
                                        'image/jpeg',
                                        'application/pdf',
                                        '.jpg',
                                        '.jpeg',
                                        '.pdf',
                                    ])
                                    ->maxSize(2048)
                                    ->downloadable()
                                    ->openable()
                                    ->helperText(__('student_activity.activities.fields.document_file_helper'))
                                    ->nullable(),

                                TextInput::make('submitted_at_display')
                                    ->label(__('student_activity.activities.fields.submitted_at'))
                                    ->default(static fn (): string => AcademicPeriod::formatLocalizedDate(now(), fullMonth: true) ?? now()->format('d-m-Y'))
                                    ->formatStateUsing(static fn (?StudentActivity $record): string => AcademicPeriod::formatLocalizedDate($record?->submitted_at ?? now(), fullMonth: true) ?? now()->format('d-m-Y'))
                                    ->disabled()
                                    ->dehydrated(false),

                                Select::make('validation_status')
                                    ->label(__('student_activity.activities.fields.validation_status'))
                                    ->options(static fn (): array => StudentActivityService::validationStatusOptions())
                                    ->default(StudentActivity::VALIDATION_PENDING)
                                    ->native(false)
                                    ->required(),

                                Checkbox::make('show_in_skpi')
                                    ->label(__('student_activity.activities.fields.show_in_skpi'))
                                    ->default(false)
                                    ->inline(false),

                                TextInput::make('validator_name')
                                    ->label(__('student_activity.activities.fields.validator'))
                                    ->placeholder('-')
                                    ->disabled()
                                    ->dehydrated(false),

                                Textarea::make('notes')
                                    ->label(__('student_activity.activities.fields.notes'))
                                    ->rows(3)
                                    ->nullable(),

                                TextInput::make('document_link')
                                    ->label(__('student_activity.activities.fields.document_link'))
                                    ->url()
                                    ->maxLength(500)
                                    ->nullable(),
                            ]),
                    ]),

                Section::make(__('student_activity.activities.sections.supervisors'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(1)
                    ->schema([
                        Repeater::make('supervisors')
                            ->hiddenLabel()
                            ->addActionLabel(__('student_activity.actions.add_supervisor'))
                            ->reorderable(false)
                            ->defaultItems(0)
                            ->schema([
                                Select::make('employee_id')
                                    ->label(__('student_activity.activities.fields.supervisor_lecturer'))
                                    ->placeholder(__('student_activity.activities.fields.supervisor_placeholder'))
                                    ->searchable()
                                    ->native(false)
                                    ->options(static fn (): array => app(StudentActivityService::class)->searchLecturerOptions())
                                    ->getSearchResultsUsing(static fn (string $search): array => app(StudentActivityService::class)->searchLecturerOptions($search))
                                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(StudentActivityService::class)->getLecturerOptionLabel($value))
                                    ->distinct()
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('student_activity.activities.sections.main'))
                    ->icon(Heroicon::OutlinedTrophy)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('student_display')
                                    ->label(__('student_activity.activities.fields.student'))
                                    ->state(static fn (StudentActivity $record): string => $record->student !== null
                                        ? sprintf('%s - %s', $record->student->nim, $record->student->full_name)
                                        : '-')
                                    ->weight(FontWeight::SemiBold),

                                TextEntry::make('group_display')
                                    ->label(__('student_activity.activities.fields.group'))
                                    ->state(static fn (StudentActivity $record): string => $record->group?->display_option_label ?? '-'),

                                TextEntry::make('academicPeriod.name')
                                    ->label(__('student_activity.activities.fields.academic_period'))
                                    ->placeholder('-'),

                                TextEntry::make('name')
                                    ->label(__('student_activity.activities.fields.name'))
                                    ->weight(FontWeight::SemiBold),

                                TextEntry::make('name_en')
                                    ->label(__('student_activity.activities.fields.name_en'))
                                    ->placeholder('-'),

                                TextEntry::make('level.name')
                                    ->label(__('student_activity.activities.fields.level'))
                                    ->placeholder('-'),

                                TextEntry::make('rank.name')
                                    ->label(__('student_activity.activities.fields.rank'))
                                    ->placeholder('-'),

                                TextEntry::make('is_academic')
                                    ->label(__('student_activity.activities.fields.is_academic'))
                                    ->state(static fn (StudentActivity $record): string => StudentActivityService::activityKindLabel($record->is_academic)),

                                TextEntry::make('role_title')
                                    ->label(__('student_activity.activities.fields.role_title'))
                                    ->placeholder('-'),

                                TextEntry::make('location')
                                    ->label(__('student_activity.activities.fields.location'))
                                    ->placeholder('-'),

                                TextEntry::make('organizer')
                                    ->label(__('student_activity.activities.fields.organizer'))
                                    ->placeholder('-'),
                            ]),

                        Group::make()
                            ->schema([
                                TextEntry::make('start_date')
                                    ->label(__('student_activity.activities.fields.start_date'))
                                    ->state(static fn (StudentActivity $record): string => AcademicPeriod::formatLocalizedDate($record->start_date, fullMonth: true) ?? '-'),

                                TextEntry::make('end_date')
                                    ->label(__('student_activity.activities.fields.end_date'))
                                    ->state(static fn (StudentActivity $record): string => AcademicPeriod::formatLocalizedDate($record->end_date, fullMonth: true) ?? '-'),

                                TextEntry::make('documentType.name')
                                    ->label(__('student_activity.activities.fields.document_type'))
                                    ->placeholder('-'),

                                TextEntry::make('sk_number')
                                    ->label(__('student_activity.activities.fields.sk_number'))
                                    ->placeholder('-'),

                                TextEntry::make('sk_date')
                                    ->label(__('student_activity.activities.fields.sk_date'))
                                    ->state(static fn (StudentActivity $record): string => AcademicPeriod::formatLocalizedDate($record->sk_date, fullMonth: true) ?? '-'),

                                TextEntry::make('document_file_path')
                                    ->label(__('student_activity.activities.fields.document_file'))
                                    ->state(static fn (StudentActivity $record): ?string => filled($record->document_file_path)
                                        ? basename((string) $record->document_file_path)
                                        : null)
                                    ->url(static fn (StudentActivity $record): ?string => filled($record->document_file_path)
                                        ? Storage::disk('public')->url((string) $record->document_file_path)
                                        : null, shouldOpenInNewTab: true)
                                    ->color('primary')
                                    ->placeholder('-'),

                                TextEntry::make('submitted_at')
                                    ->label(__('student_activity.activities.fields.submitted_at'))
                                    ->state(static fn (StudentActivity $record): string => AcademicPeriod::formatLocalizedDate($record->submitted_at, fullMonth: true) ?? '-'),

                                TextEntry::make('validation_status')
                                    ->label(__('student_activity.activities.fields.validation_status'))
                                    ->state(static fn (StudentActivity $record): string => StudentActivityService::validationStatusLabel($record->validation_status))
                                    ->badge()
                                    ->color(static fn (StudentActivity $record): string => StudentActivityService::validationStatusColor($record->validation_status)),

                                IconEntry::make('show_in_skpi')
                                    ->label(__('student_activity.activities.fields.show_in_skpi'))
                                    ->boolean(),

                                TextEntry::make('validator_name')
                                    ->label(__('student_activity.activities.fields.validator'))
                                    ->placeholder('-'),

                                TextEntry::make('points')
                                    ->label(__('student_activity.activities.fields.points'))
                                    ->numeric(),

                                TextEntry::make('notes')
                                    ->label(__('student_activity.activities.fields.notes'))
                                    ->placeholder('-'),

                                TextEntry::make('document_link')
                                    ->label(__('student_activity.activities.fields.document_link'))
                                    ->url(static fn (StudentActivity $record): ?string => filled($record->document_link) ? (string) $record->document_link : null, shouldOpenInNewTab: true)
                                    ->color('primary')
                                    ->placeholder('-'),
                            ]),
                    ]),

                Section::make(__('student_activity.activities.sections.supervisors'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(1)
                    ->schema([
                        RepeatableEntry::make('supervisors')
                            ->hiddenLabel()
                            ->placeholder('-')
                            ->schema([
                                TextEntry::make('employee_label')
                                    ->label(__('student_activity.activities.fields.supervisor_lecturer'))
                                    ->state(static fn (StudentActivitySupervisor $record): string => $record->employee !== null
                                        ? app(StudentActivityService::class)->formatEmployeeLabel($record->employee)
                                        : '-'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->selectable()
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('student_activity.activities.search_placeholder'))
            ->recordActionsColumnLabel(__('student_activity.columns.actions'))
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('student_activity.activities.columns.nim'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('student.full_name')
                    ->label(__('student_activity.activities.columns.student_name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('name')
                    ->label(__('student_activity.activities.columns.activity_name'))
                    ->description(static fn (StudentActivity $record): string => $record->group?->display_option_label ?? '')
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        $like = '%'.trim($search).'%';

                        return $query->where(static function (Builder $inner) use ($like): void {
                            $inner->where('student_activities.name', 'like', $like)
                                ->orWhere('student_activities.name_en', 'like', $like);
                        });
                    })
                    ->wrap(),

                TextColumn::make('date_range')
                    ->label(__('student_activity.activities.columns.date'))
                    ->state(static fn (StudentActivity $record): string => app(StudentActivityService::class)
                        ->formatDateRange($record->start_date, $record->end_date))
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('points')
                    ->label(__('student_activity.activities.columns.points'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('validation_status')
                    ->label(__('student_activity.activities.columns.valid'))
                    ->state(static fn (StudentActivity $record): string => StudentActivityService::validationStatusLabel($record->validation_status))
                    ->badge()
                    ->color(static fn (StudentActivity $record): string => StudentActivityService::validationStatusColor($record->validation_status))
                    ->alignCenter(),

                IconColumn::make('show_in_skpi')
                    ->label(__('student_activity.activities.columns.skpi'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('student_activity.activities.filters.academic_period'))
                    ->placeholder(__('student_activity.activities.filters.all_periods'))
                    ->options(static fn (): array => app(StudentActivityService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(StudentActivityService::class)->resolveDefaultAcademicPeriodId())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('student_activity_group_id')
                    ->label(__('student_activity.activities.filters.group'))
                    ->placeholder(__('student_activity.activities.filters.all_groups'))
                    ->options(static fn (): array => app(StudentActivityService::class)->getGroupFilterOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('activity_type_code')
                    ->label(__('student_activity.activities.filters.activity_type'))
                    ->placeholder(__('student_activity.activities.filters.all_activity_types'))
                    ->options(static fn (): array => app(StudentActivityService::class)->getActivityTypeOptions())
                    ->native(false),

                SelectFilter::make('validation_status')
                    ->label(__('student_activity.activities.filters.validation_status'))
                    ->placeholder(__('student_activity.activities.filters.all_statuses'))
                    ->options(static fn (): array => StudentActivityService::validationStatusOptions())
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('setValid')
                        ->label(__('student_activity.actions.set_valid'))
                        ->color('success')
                        ->icon('heroicon-m-check-circle')
                        ->visible(static fn (): bool => self::canManage())
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedCheckCircle)
                        ->modalHeading(__('student_activity.activities.modals.set_valid.heading'))
                        ->modalDescription(__('student_activity.activities.modals.set_valid.description'))
                        ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records): void {
                            abort_unless(self::canManage(), 403);

                            $user = Auth::user();
                            $count = app(StudentActivityService::class)->bulkSetValidation(
                                $records,
                                StudentActivity::VALIDATION_VALID,
                                $user instanceof User ? (int) $user->getKey() : null,
                                $user instanceof User ? (string) $user->name : null,
                            );

                            Notification::make()
                                ->success()
                                ->title(__('student_activity.activities.notifications.bulk_valid_updated', ['count' => $count]))
                                ->send();
                        }),

                    BulkAction::make('setUnvalidated')
                        ->label(__('student_activity.actions.set_unvalidated'))
                        ->color('warning')
                        ->icon('heroicon-m-clock')
                        ->visible(static fn (): bool => self::canManage())
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedClock)
                        ->modalHeading(__('student_activity.activities.modals.set_unvalidated.heading'))
                        ->modalDescription(__('student_activity.activities.modals.set_unvalidated.description'))
                        ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records): void {
                            abort_unless(self::canManage(), 403);

                            $count = app(StudentActivityService::class)->bulkSetValidation(
                                $records,
                                StudentActivity::VALIDATION_PENDING,
                                null,
                                null,
                            );

                            Notification::make()
                                ->success()
                                ->title(__('student_activity.activities.notifications.bulk_unvalidated_updated', ['count' => $count]))
                                ->send();
                        }),

                    BulkAction::make('setShowInSkpi')
                        ->label(__('student_activity.actions.set_show_skpi'))
                        ->color('info')
                        ->icon('heroicon-m-eye')
                        ->visible(static fn (): bool => self::canManage())
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedEye)
                        ->modalHeading(__('student_activity.activities.modals.set_show_skpi.heading'))
                        ->modalDescription(__('student_activity.activities.modals.set_show_skpi.description'))
                        ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records): void {
                            abort_unless(self::canManage(), 403);

                            $count = app(StudentActivityService::class)->bulkSetSkpiVisibility($records, true);

                            Notification::make()
                                ->success()
                                ->title(__('student_activity.activities.notifications.bulk_skpi_shown', ['count' => $count]))
                                ->send();
                        }),

                    BulkAction::make('setHideInSkpi')
                        ->label(__('student_activity.actions.set_hide_skpi'))
                        ->color('gray')
                        ->icon('heroicon-m-eye-slash')
                        ->visible(static fn (): bool => self::canManage())
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedEyeSlash)
                        ->modalHeading(__('student_activity.activities.modals.set_hide_skpi.heading'))
                        ->modalDescription(__('student_activity.activities.modals.set_hide_skpi.description'))
                        ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records): void {
                            abort_unless(self::canManage(), 403);

                            $count = app(StudentActivityService::class)->bulkSetSkpiVisibility($records, false);

                            Notification::make()
                                ->success()
                                ->title(__('student_activity.activities.notifications.bulk_skpi_hidden', ['count' => $count]))
                                ->send();
                        }),
                ])
                    ->label(__('student_activity.actions.bulk_actions'))
                    ->color('warning')
                    ->icon('heroicon-m-cog-6-tooth')
                    ->button()
                    ->visible(static fn (): bool => self::canManage()),

                DeleteBulkAction::make()
                    ->label(__('student_activity.actions.delete'))
                    ->color('danger')
                    ->visible(static fn (): bool => self::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_activity.activities.modals.bulk_delete.heading'))
                    ->modalDescription(__('student_activity.activities.modals.bulk_delete.description'))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('student_activity.actions.detail'))
                    ->url(static fn (StudentActivity $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('student_activity.actions.delete'))
                    ->visible(static fn (StudentActivity $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('student_activity.activities.modals.delete.heading'))
                    ->modalDescription(__('student_activity.activities.modals.delete.description'))
                    ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                    ->action(static function (StudentActivity $record): void {
                        abort_unless(self::canDelete($record), 403);

                        app(StudentActivityService::class)->deleteActivity($record);

                        Notification::make()
                            ->success()
                            ->title(__('student_activity.activities.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('student_activity.activities.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentActivities::route('/'),
            'create' => CreateStudentActivity::route('/tambah'),
            'view' => ViewStudentActivity::route('/{record}'),
            'edit' => EditStudentActivity::route('/{record}/edit'),
        ];
    }
}
