<?php

namespace App\Filament\Academic\Resources\KmClasses;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\KmClasses\Pages\CreateKmClass;
use App\Filament\Academic\Resources\KmClasses\Pages\EditKmClass;
use App\Filament\Academic\Resources\KmClasses\Pages\ListKmClasses;
use App\Filament\Academic\Resources\KmClasses\Pages\ManageKmClassGrades;
use App\Filament\Academic\Resources\KmClasses\Pages\ManageKmClassLecturers;
use App\Filament\Academic\Resources\KmClasses\Pages\ManageKmClassParticipants;
use App\Filament\Academic\Resources\KmClasses\Pages\ViewKmClass;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassSchedule;
use App\Models\User;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

/**
 * SIM Akademik Kampus Berdampak > Kelas Kuliah (list-kelaskm).
 *
 * Exposes 4 left record sub-navigation tabs:
 * 1. Detail Kelas (ViewKmClass / EditKmClass)
 * 2. Dosen Pengajar (ManageKmClassLecturers)
 * 3. Peserta Kelas (ManageKmClassParticipants)
 * 4. Nilai Perkuliahan (ManageKmClassGrades)
 */
class KmClassResource extends Resource
{
    protected static ?string $model = KmClass::class;

    protected static ?string $slug = 'list-kelaskm';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kampus_berdampak');
    }

    public static function getNavigationParentItem(): ?string
    {
        return null;
    }

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.classes.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('kampus_berdampak.classes.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('kampus_berdampak.classes.plural_label');
    }

    public static function canManage(): bool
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

    public static function canViewAny(): bool
    {
        return self::canManage();
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canView(Model $record): bool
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
     * Register all 4 left record sub-navigation tabs.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewKmClass::class,
            ManageKmClassLecturers::class,
            ManageKmClassParticipants::class,
            ManageKmClassGrades::class,
        ]);

        if ($page instanceof EditKmClass && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['academicPeriod', 'studyProgram', 'course', 'lecturers.employee', 'schedules.room', 'regularLectureClass.course'])
            ->withCount('enrollments');
    }

    public static function form(Schema $schema): Schema
    {
        $scheduleCards = [];
        for ($slot = 1; $slot <= 4; $slot++) {
            $prefix = "schedules.{$slot}";
            $scheduleCards[] = Section::make(__('kampus_berdampak.classes.sections.schedule_slot', ['slot' => $slot]))
                ->compact()
                ->columns(2)
                ->schema([
                    Select::make("{$prefix}.day_of_week")
                        ->label(__('kampus_berdampak.classes.fields.day_of_week'))
                        ->options(static fn (): array => KampusBerdampakService::dayOptions())
                        ->native(false)
                        ->nullable(),

                    Select::make("{$prefix}.meeting_type")
                        ->label(__('kampus_berdampak.classes.fields.meeting_type'))
                        ->options(static fn (): array => KampusBerdampakService::meetingTypeOptions())
                        ->native(false)
                        ->nullable(),

                    TextInput::make("{$prefix}.start_time")
                        ->label(__('kampus_berdampak.classes.fields.start_time'))
                        ->placeholder('08:00')
                        ->maxLength(5),

                    TextInput::make("{$prefix}.end_time")
                        ->label(__('kampus_berdampak.classes.fields.end_time'))
                        ->placeholder('10:30')
                        ->maxLength(5),

                    Select::make("{$prefix}.learning_method")
                        ->label(__('kampus_berdampak.classes.fields.learning_method'))
                        ->options(static fn (): array => KampusBerdampakService::learningMethodOptions())
                        ->native(false)
                        ->nullable(),

                    Select::make("{$prefix}.room_id")
                        ->label(__('kampus_berdampak.classes.fields.room'))
                        ->options(static fn (): array => app(KampusBerdampakService::class)->getClassroomOptions())
                        ->searchable()
                        ->native(false)
                        ->nullable(),

                    TextInput::make("{$prefix}.room_name")
                        ->label(__('kampus_berdampak.classes.fields.room_name'))
                        ->maxLength(120)
                        ->columnSpanFull(),
                ]);
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('kampus_berdampak.classes.sections.class_info'))
                    ->columns(2)
                    ->schema([
                        Select::make('ref_academic_period_id')
                            ->label(__('kampus_berdampak.classes.fields.period'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                            ->default(static fn (): ?int => app(KampusBerdampakService::class)->getActiveAcademicPeriod()?->getKey())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required(),

                        Select::make('study_program_id')
                            ->label(__('kampus_berdampak.classes.fields.study_program'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getStudyProgramOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(static fn (Set $set) => $set('course_id', null))
                            ->required(),

                        Select::make('curriculum_year')
                            ->label(__('kampus_berdampak.classes.fields.curriculum_year'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getCurriculumYearOptions())
                            ->default(static fn (): string => (string) (array_key_first(app(KampusBerdampakService::class)->getCurriculumYearOptions()) ?? '2026'))
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(static fn (Set $set) => $set('course_id', null))
                            ->required(),

                        Select::make('course_id')
                            ->label(__('kampus_berdampak.classes.fields.course'))
                            ->options(static function (Get $get): array {
                                $service = app(KampusBerdampakService::class);
                                $prodiId = is_numeric($get('study_program_id')) ? (int) $get('study_program_id') : null;
                                $year = filled($get('curriculum_year')) ? (string) $get('curriculum_year') : null;
                                $scoped = $service->getCourseOptions($prodiId, $year);

                                return $scoped !== [] ? $scoped : $service->getCourseOptions($prodiId, null);
                            })
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required(),

                        TextInput::make('name')
                            ->label(__('kampus_berdampak.classes.fields.name'))
                            ->required()
                            ->maxLength(60)
                            ->unique(
                                table: KmClass::class,
                                column: 'name',
                                ignoreRecord: true,
                                modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                                    ->where('ref_academic_period_id', $get('ref_academic_period_id'))
                                    ->where('course_id', $get('course_id')),
                            ),

                        TextInput::make('capacity')
                            ->label(__('kampus_berdampak.classes.fields.capacity'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(999)
                            ->default(30)
                            ->required(),

                        TextInput::make('meeting_count')
                            ->label(__('kampus_berdampak.classes.fields.meeting_count'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(64)
                            ->default(16)
                            ->required(),

                        DatePicker::make('registration_close_date')
                            ->label(__('kampus_berdampak.classes.fields.registration_close_date'))
                            ->native(false)
                            ->displayFormat('d F Y')
                            ->default(static fn (): string => now()->addWeeks(2)->format('Y-m-d'))
                            ->required(),

                        DatePicker::make('start_date')
                            ->label(__('kampus_berdampak.classes.fields.start_date'))
                            ->native(false)
                            ->displayFormat('d F Y'),

                        DatePicker::make('end_date')
                            ->label(__('kampus_berdampak.classes.fields.end_date'))
                            ->native(false)
                            ->displayFormat('d F Y'),

                        Select::make('regular_lecture_class_id')
                            ->label(__('kampus_berdampak.classes.fields.regular_lecture_class'))
                            ->options(static fn (Get $get): array => app(KampusBerdampakService::class)->getRegularLectureClassOptions(
                                is_numeric($get('ref_academic_period_id')) ? (int) $get('ref_academic_period_id') : null,
                                is_numeric($get('course_id')) ? (int) $get('course_id') : null,
                            ))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->columnSpanFull(),
                    ]),

                Section::make(__('kampus_berdampak.classes.sections.schedules'))
                    ->schema([
                        Grid::make(2)->schema($scheduleCards),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $scheduleEntries = [];
        for ($slot = 1; $slot <= 4; $slot++) {
            $scheduleEntries[] = Section::make(__('kampus_berdampak.classes.sections.schedule_slot', ['slot' => $slot]))
                ->compact()
                ->columns(2)
                ->schema([
                    TextEntry::make("schedule_slot_{$slot}_day")
                        ->label(__('kampus_berdampak.classes.fields.day_of_week'))
                        ->state(static function (KmClass $record) use ($slot): string {
                            $item = $record->schedules->firstWhere('slot_number', $slot);

                            return $item instanceof KmClassSchedule ? (string) ($item->day_label ?? '-') : '-';
                        }),

                    TextEntry::make("schedule_slot_{$slot}_time")
                        ->label(__('kampus_berdampak.classes.fields.start_time').' / '.__('kampus_berdampak.classes.fields.end_time'))
                        ->state(static function (KmClass $record) use ($slot): string {
                            $item = $record->schedules->firstWhere('slot_number', $slot);
                            if (! $item instanceof KmClassSchedule || (blank($item->start_time) && blank($item->end_time))) {
                                return '-';
                            }

                            return trim(sprintf('%s - %s', (string) ($item->start_time ?? ''), (string) ($item->end_time ?? '')), ' -');
                        }),

                    TextEntry::make("schedule_slot_{$slot}_type")
                        ->label(__('kampus_berdampak.classes.fields.meeting_type'))
                        ->state(static function (KmClass $record) use ($slot): string {
                            $item = $record->schedules->firstWhere('slot_number', $slot);
                            if (! $item instanceof KmClassSchedule || blank($item->meeting_type)) {
                                return '-';
                            }

                            return KampusBerdampakService::meetingTypeOptions()[(string) $item->meeting_type] ?? (string) $item->meeting_type;
                        }),

                    TextEntry::make("schedule_slot_{$slot}_method")
                        ->label(__('kampus_berdampak.classes.fields.learning_method'))
                        ->state(static function (KmClass $record) use ($slot): string {
                            $item = $record->schedules->firstWhere('slot_number', $slot);
                            if (! $item instanceof KmClassSchedule || blank($item->learning_method)) {
                                return '-';
                            }

                            return KampusBerdampakService::learningMethodOptions()[(string) $item->learning_method] ?? (string) $item->learning_method;
                        }),

                    TextEntry::make("schedule_slot_{$slot}_room")
                        ->label(__('kampus_berdampak.classes.fields.room'))
                        ->state(static function (KmClass $record) use ($slot): string {
                            $item = $record->schedules->firstWhere('slot_number', $slot);
                            if (! $item instanceof KmClassSchedule) {
                                return '-';
                            }

                            return (string) ($item->room_name ?: $item->room?->name ?: '-');
                        })
                        ->columnSpanFull(),
                ]);
        }

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('kampus_berdampak.classes.sections.class_info'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('academicPeriod.name')
                            ->label(__('kampus_berdampak.classes.fields.period'))
                            ->placeholder('-'),
                        TextEntry::make('studyProgram.formatted_name')
                            ->label(__('kampus_berdampak.classes.fields.study_program'))
                            ->placeholder('-'),
                        TextEntry::make('curriculum_year')
                            ->label(__('kampus_berdampak.classes.fields.curriculum_year')),
                        TextEntry::make('display_label')
                            ->label(__('kampus_berdampak.classes.fields.course')),
                        TextEntry::make('name')
                            ->label(__('kampus_berdampak.classes.fields.name'))
                            ->badge()
                            ->color('info'),
                        TextEntry::make('capacity')
                            ->label(__('kampus_berdampak.classes.fields.capacity')),
                        TextEntry::make('meeting_count')
                            ->label(__('kampus_berdampak.classes.fields.meeting_count')),
                        TextEntry::make('registration_close_date')
                            ->label(__('kampus_berdampak.classes.fields.registration_close_date'))
                            ->date('d F Y'),
                        TextEntry::make('start_date')
                            ->label(__('kampus_berdampak.classes.fields.start_date'))
                            ->date('d F Y')
                            ->placeholder('-'),
                        TextEntry::make('end_date')
                            ->label(__('kampus_berdampak.classes.fields.end_date'))
                            ->date('d F Y')
                            ->placeholder('-'),
                        TextEntry::make('regularLectureClass.name')
                            ->label(__('kampus_berdampak.classes.fields.regular_lecture_class'))
                            ->placeholder('-'),
                        IconEntry::make('is_grades_locked')
                            ->label(__('kampus_berdampak.classes.fields.is_grades_locked'))
                            ->boolean(),
                    ]),

                Section::make(__('kampus_berdampak.classes.sections.schedules'))
                    ->schema([
                        Grid::make(2)->schema($scheduleEntries),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('kampus_berdampak.classes.search_placeholder'))
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('kampus_berdampak.classes.filters.period'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('study_program_id')
                    ->label(__('kampus_berdampak.classes.filters.study_program'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getStudyProgramOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('curriculum_year')
                    ->label(__('kampus_berdampak.classes.filters.curriculum_year'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options(static fn (): array => app(KampusBerdampakService::class)->getCurriculumYearOptions())
                    ->native(false),

                SelectFilter::make('is_grades_locked')
                    ->label(__('kampus_berdampak.classes.filters.lock_status'))
                    ->placeholder(__('kampus_berdampak.students.all_option'))
                    ->options([
                        '1' => __('kampus_berdampak.classes.filters.locked'),
                        '0' => __('kampus_berdampak.classes.filters.unlocked'),
                    ])
                    ->native(false),
            ])
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('kampus_berdampak.classes.columns.curriculum'))
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('course.code')
                    ->label(__('kampus_berdampak.classes.columns.course_code'))
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('course.name')
                    ->label(__('kampus_berdampak.classes.columns.course_name'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('kampus_berdampak.classes.columns.study_program'))
                    ->wrap(),

                TextColumn::make('name')
                    ->label(__('kampus_berdampak.classes.columns.class_name'))
                    ->searchable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('lecturer_names_summary')
                    ->label(__('kampus_berdampak.classes.columns.lecturers'))
                    ->wrap(),

                TextColumn::make('weekly_schedule_summary')
                    ->label(__('kampus_berdampak.classes.columns.weekly_schedule'))
                    ->wrap(),

                TextColumn::make('enrollments_count')
                    ->label(__('kampus_berdampak.classes.columns.participants'))
                    ->alignCenter(),

                IconColumn::make('is_grades_locked')
                    ->label(__('kampus_berdampak.classes.columns.is_grades_locked'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActionsColumnLabel(__('kampus_berdampak.classes.columns.actions'))
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('kampus_berdampak.actions.detail'))
                    ->url(static fn (KmClass $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('kampus_berdampak.actions.delete'))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('kampus_berdampak.classes.modals.delete_heading'))
                    ->modalDescription(__('kampus_berdampak.classes.modals.delete_description'))
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->visible(static fn (KmClass $record): bool => self::canDelete($record)),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('kampus_berdampak.actions.delete'))
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->requiresConfirmation()
                    ->modalHeading(__('kampus_berdampak.classes.modals.bulk_delete_heading'))
                    ->modalDescription(__('kampus_berdampak.classes.modals.bulk_delete_description'))
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->visible(static fn (): bool => self::canManage()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKmClasses::route('/'),
            'create' => CreateKmClass::route('/tambah'),
            'view' => ViewKmClass::route('/{record}'),
            'edit' => EditKmClass::route('/{record}/edit'),
            'lecturers' => ManageKmClassLecturers::route('/{record}/pengajar'),
            'participants' => ManageKmClassParticipants::route('/{record}/peserta'),
            'grades' => ManageKmClassGrades::route('/{record}/nilai'),
        ];
    }
}
