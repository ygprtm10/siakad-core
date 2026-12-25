<?php

namespace App\Filament\Academic\Resources\AcademicPeriods;

use App\Enums\SemesterType;
use App\Filament\Academic\Resources\AcademicPeriods\Pages\CreateAcademicPeriod;
use App\Filament\Academic\Resources\AcademicPeriods\Pages\EditAcademicPeriod;
use App\Filament\Academic\Resources\AcademicPeriods\Pages\ListAcademicPeriods;
use App\Filament\Academic\Resources\AcademicPeriods\Pages\ViewAcademicPeriod;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ServiceQuestionnaire;
use App\Models\Reference\AcademicPeriod;
use App\Services\Reference\AcademicPeriodService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Filament resource in SIM Akademik (/academic) under Setting > Periode Akademik (list-periode)
 * for managing academic periods (ref_academic_periods) and per-study-program lecture dates.
 */
class AcademicPeriodResource extends Resource
{
    protected static ?string $model = AcademicPeriod::class;

    protected static ?string $slug = 'list-periode';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.setting');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.academic_periods.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.academic_periods.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.academic_periods.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        $syncAutoFields = static function (Get $get, Set $set, string $operation): void {
            if ($operation !== 'create') {
                return;
            }

            $academicYear = $get('academic_year');
            $semesterType = $get('semester_type');

            $code = AcademicPeriod::buildPeriodCode(
                is_string($academicYear) ? $academicYear : null,
                $semesterType instanceof SemesterType || is_int($semesterType) || is_string($semesterType)
                    ? $semesterType
                    : null,
            );

            if ($code === null) {
                return;
            }

            $set('code', $code);

            if (blank($get('name'))) {
                $defaultName = AcademicPeriod::buildDefaultPeriodName(
                    is_string($academicYear) ? $academicYear : null,
                    $semesterType instanceof SemesterType || is_int($semesterType) || is_string($semesterType)
                        ? $semesterType
                        : null,
                );

                if ($defaultName !== null) {
                    $set('name', $defaultName);
                }
            }

            if (blank($get('short_name'))) {
                $set('short_name', $code);
            }
        };

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.academic_periods.sections.detail'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextInput::make('code')
                                    ->label(__('academic.academic_periods.fields.code'))
                                    ->disabled()
                                    ->dehydrated(static fn (string $operation): bool => $operation === 'create')
                                    ->required()
                                    ->maxLength(10)
                                    ->unique(ignoreRecord: true),
                                Select::make('academic_year')
                                    ->label(__('academic.academic_periods.fields.academic_year'))
                                    ->options(static fn (): array => AcademicPeriod::academicYearOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->required()
                                    ->afterStateUpdated($syncAutoFields),
                                Select::make('semester_type')
                                    ->label(__('academic.academic_periods.fields.semester_type'))
                                    ->options(SemesterType::class)
                                    ->native(false)
                                    ->live()
                                    ->required()
                                    ->afterStateUpdated($syncAutoFields),
                                TextInput::make('name')
                                    ->label(__('academic.academic_periods.fields.name'))
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('short_name')
                                    ->label(__('academic.academic_periods.fields.short_name'))
                                    ->required()
                                    ->maxLength(30),
                                DatePicker::make('lecture_start_date')
                                    ->label(__('academic.academic_periods.fields.lecture_start_date'))
                                    ->displayFormat('d-m-Y')
                                    ->placeholder(__('academic.academic_periods.placeholders.date'))
                                    ->native(false)
                                    ->required(),
                                DatePicker::make('lecture_end_date')
                                    ->label(__('academic.academic_periods.fields.lecture_end_date'))
                                    ->displayFormat('d-m-Y')
                                    ->placeholder(__('academic.academic_periods.placeholders.date'))
                                    ->native(false)
                                    ->required()
                                    ->afterOrEqual('lecture_start_date'),
                                DatePicker::make('midterm_start_date')
                                    ->label(__('academic.academic_periods.fields.midterm_start_date'))
                                    ->displayFormat('d-m-Y')
                                    ->placeholder(__('academic.academic_periods.placeholders.date'))
                                    ->native(false)
                                    ->nullable(),
                            ]),
                        Group::make()
                            ->schema([
                                DatePicker::make('midterm_end_date')
                                    ->label(__('academic.academic_periods.fields.midterm_end_date'))
                                    ->displayFormat('d-m-Y')
                                    ->placeholder(__('academic.academic_periods.placeholders.date'))
                                    ->native(false)
                                    ->nullable()
                                    ->rule(
                                        'after_or_equal:midterm_start_date',
                                        static fn (Get $get): bool => filled($get('midterm_start_date')) && filled($get('midterm_end_date')),
                                    ),
                                DatePicker::make('final_exam_start_date')
                                    ->label(__('academic.academic_periods.fields.final_exam_start_date'))
                                    ->displayFormat('d-m-Y')
                                    ->placeholder(__('academic.academic_periods.placeholders.date'))
                                    ->native(false)
                                    ->nullable(),
                                DatePicker::make('final_exam_end_date')
                                    ->label(__('academic.academic_periods.fields.final_exam_end_date'))
                                    ->displayFormat('d-m-Y')
                                    ->placeholder(__('academic.academic_periods.placeholders.date'))
                                    ->native(false)
                                    ->nullable()
                                    ->rule(
                                        'after_or_equal:final_exam_start_date',
                                        static fn (Get $get): bool => filled($get('final_exam_start_date')) && filled($get('final_exam_end_date')),
                                    ),
                                Select::make('exam_chairperson_id')
                                    ->label(__('academic.academic_periods.fields.exam_chairperson_id'))
                                    ->placeholder(__('academic.academic_periods.placeholders.exam_chairperson'))
                                    ->options(static fn (): array => Lecturer::query()
                                        ->withoutUnitScope()
                                        ->orderBy('full_name')
                                        ->get()
                                        ->mapWithKeys(static fn (Lecturer $lecturer): array => [
                                            (int) $lecturer->getKey() => filled($lecturer->nidn)
                                                ? sprintf('%s — %s', $lecturer->nidn, $lecturer->display_name)
                                                : $lecturer->display_name,
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->nullable(),
                                TextInput::make('meeting_count')
                                    ->label(__('academic.academic_periods.fields.meeting_count'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(16)
                                    ->required(),
                                TextInput::make('min_attendance_percent')
                                    ->label(__('academic.academic_periods.fields.min_attendance_percent'))
                                    ->placeholder(__('academic.academic_periods.placeholders.min_attendance_percent'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step(0.01)
                                    ->required(),
                                Select::make('service_questionnaire_id')
                                    ->label(__('academic.academic_periods.fields.service_questionnaire_id'))
                                    ->placeholder(__('academic.academic_periods.placeholders.service_questionnaire'))
                                    ->options(static fn (): array => ServiceQuestionnaire::query()
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->nullable(),
                                IconEntry::make('is_active_indicator')
                                    ->label(__('academic.academic_periods.fields.is_active'))
                                    ->state(static fn (?AcademicPeriod $record): bool => (bool) ($record?->is_active ?? false))
                                    ->boolean(),
                            ]),
                    ]),

                Section::make(__('academic.academic_periods.sections.study_program_dates'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->visibleOn('edit')
                    ->schema([
                        View::make('filament.academic.components.academic-period-study-program-dates')
                            ->viewData(static fn (?AcademicPeriod $record): array => [
                                'editable' => true,
                                'facultyGroups' => $record instanceof AcademicPeriod
                                    ? app(AcademicPeriodService::class)->getFacultyGroupedStudyProgramDates($record)
                                    : [],
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.academic_periods.sections.detail'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('code')
                                    ->label(__('academic.academic_periods.fields.code'))
                                    ->placeholder('-'),
                                TextEntry::make('academic_year')
                                    ->label(__('academic.academic_periods.fields.academic_year'))
                                    ->placeholder('-'),
                                TextEntry::make('semester_type')
                                    ->label(__('academic.academic_periods.fields.semester_type'))
                                    ->placeholder('-'),
                                TextEntry::make('name')
                                    ->label(__('academic.academic_periods.fields.name'))
                                    ->placeholder('-'),
                                TextEntry::make('short_name')
                                    ->label(__('academic.academic_periods.fields.short_name'))
                                    ->placeholder('-'),
                                TextEntry::make('lecture_start_date')
                                    ->label(__('academic.academic_periods.fields.lecture_start_date'))
                                    ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                    ->placeholder('-'),
                                TextEntry::make('lecture_end_date')
                                    ->label(__('academic.academic_periods.fields.lecture_end_date'))
                                    ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                    ->placeholder('-'),
                                TextEntry::make('midterm_start_date')
                                    ->label(__('academic.academic_periods.fields.midterm_start_date'))
                                    ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                    ->placeholder('-'),
                            ]),
                        Group::make()
                            ->schema([
                                TextEntry::make('midterm_end_date')
                                    ->label(__('academic.academic_periods.fields.midterm_end_date'))
                                    ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                    ->placeholder('-'),
                                TextEntry::make('final_exam_start_date')
                                    ->label(__('academic.academic_periods.fields.final_exam_start_date'))
                                    ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                    ->placeholder('-'),
                                TextEntry::make('final_exam_end_date')
                                    ->label(__('academic.academic_periods.fields.final_exam_end_date'))
                                    ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                                    ->placeholder('-'),
                                TextEntry::make('examChairperson.display_name')
                                    ->label(__('academic.academic_periods.fields.exam_chairperson_id'))
                                    ->placeholder('-'),
                                TextEntry::make('meeting_count')
                                    ->label(__('academic.academic_periods.fields.meeting_count'))
                                    ->placeholder('-'),
                                TextEntry::make('formatted_min_attendance_percent')
                                    ->label(__('academic.academic_periods.fields.min_attendance_percent'))
                                    ->placeholder('-'),
                                TextEntry::make('serviceQuestionnaire.name')
                                    ->label(__('academic.academic_periods.fields.service_questionnaire_id'))
                                    ->placeholder('-'),
                                IconEntry::make('is_active')
                                    ->label(__('academic.academic_periods.fields.is_active'))
                                    ->boolean(),
                            ]),
                    ]),

                Section::make(__('academic.academic_periods.sections.study_program_dates'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        View::make('filament.academic.components.academic-period-study-program-dates')
                            ->viewData(static fn (AcademicPeriod $record): array => [
                                'editable' => false,
                                'facultyGroups' => app(AcademicPeriodService::class)->getFacultyGroupedStudyProgramDates($record),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->withCount([
                'studyProgramDates as custom_study_program_dates_count' => static fn (Builder $subQuery): Builder => $subQuery
                    ->where(static function (Builder $dateQuery): void {
                        $dateQuery->whereNotNull('lecture_start_date')
                            ->orWhereNotNull('lecture_end_date');
                    }),
            ]))
            ->defaultSort('code', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.academic_periods.columns.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.academic_periods.columns.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('lecture_start_date')
                    ->label(__('academic.academic_periods.columns.lecture_start_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '')
                    ->sortable(),
                TextColumn::make('lecture_end_date')
                    ->label(__('academic.academic_periods.columns.lecture_end_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '')
                    ->sortable(),
                TextColumn::make('midterm_start_date')
                    ->label(__('academic.academic_periods.columns.midterm_start_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '')
                    ->sortable(),
                TextColumn::make('final_exam_start_date')
                    ->label(__('academic.academic_periods.columns.final_exam_start_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '')
                    ->sortable(),
                TextColumn::make('custom_study_program_dates_count')
                    ->label(__('academic.academic_periods.columns.study_programs_with_dates'))
                    ->formatStateUsing(static fn (mixed $state): string => (int) $state > 0 ? (string) ((int) $state) : '')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label(__('academic.academic_periods.columns.is_active'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('setActive')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.academic_periods.actions.set_active'))
                    ->tooltip(__('academic.academic_periods.actions.set_active'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                    ->modalIconColor('warning')
                    ->modalHeading(__('academic.academic_periods.modals.activate_heading'))
                    ->modalDescription(__('academic.academic_periods.modals.activate_description'))
                    ->modalCancelActionLabel(__('academic.academic_periods.modals.cancel'))
                    ->modalSubmitActionLabel(__('academic.academic_periods.modals.confirm'))
                    ->visible(static fn (AcademicPeriod $record): bool => ! $record->is_active && static::canEdit($record))
                    ->action(static function (AcademicPeriod $record): void {
                        $record->activate();

                        Notification::make()
                            ->success()
                            ->title(__('academic.academic_periods.notifications.activated', ['name' => $record->name]))
                            ->send();
                    }),
                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->color('info'),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->color('danger')
                    ->action(static function (AcademicPeriod $record): void {
                        static::handleSingleDelete($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteSelected')
                        ->label(__('academic.academic_periods.actions.delete'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedTrash)
                        ->modalCancelActionLabel(__('academic.actions.cancel'))
                        ->deselectRecordsAfterCompletion()
                        ->visible(static fn (): bool => static::canDeleteAny())
                        ->action(static function (Collection $records): void {
                            static::handleBulkDelete($records);
                        }),
                ]),
            ]);
    }

    /**
     * Delete a single academic period safely and dispatch a localized feedback notification.
     */
    public static function handleSingleDelete(AcademicPeriod $record): bool
    {
        $periodName = (string) $record->name;
        $result = app(AcademicPeriodService::class)->deletePeriod($record);

        if ($result['deleted']) {
            Notification::make()
                ->success()
                ->title(__('academic.academic_periods.notifications.deleted', ['name' => $periodName]))
                ->send();

            return true;
        }

        $messageKey = $result['reason'] === 'active'
            ? 'academic.academic_periods.notifications.cannot_delete_active'
            : 'academic.academic_periods.notifications.cannot_delete_referenced';

        Notification::make()
            ->warning()
            ->title(__($messageKey))
            ->send();

        return false;
    }

    /**
     * Bulk-delete academic periods safely while warning about skipped active or referenced records.
     *
     * @param  Collection<int, AcademicPeriod>  $records
     */
    public static function handleBulkDelete(Collection $records): void
    {
        $summary = app(AcademicPeriodService::class)->deletePeriods($records);

        if ($summary['deleted'] > 0) {
            Notification::make()
                ->success()
                ->title(__('academic.academic_periods.notifications.bulk_deleted', ['count' => $summary['deleted']]))
                ->send();
        }

        if ($summary['skipped_active'] > 0) {
            Notification::make()
                ->warning()
                ->title(__('academic.academic_periods.notifications.bulk_skipped_active', ['count' => $summary['skipped_active']]))
                ->send();
        }

        if ($summary['skipped_referenced'] > 0) {
            Notification::make()
                ->warning()
                ->title(__('academic.academic_periods.notifications.bulk_skipped_referenced', ['count' => $summary['skipped_referenced']]))
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicPeriods::route('/'),
            'create' => CreateAcademicPeriod::route('/create'),
            'view' => ViewAcademicPeriod::route('/{record}'),
            'edit' => EditAcademicPeriod::route('/{record}/edit'),
        ];
    }
}
