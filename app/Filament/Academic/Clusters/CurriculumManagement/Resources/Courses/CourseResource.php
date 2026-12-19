<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses;

use App\Enums\UserRole;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\CreateCourse;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\EditCourse;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ListCourses;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ManageCourseCplMapping;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ManageCourseCpmk;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ManageCourseEvaluationPlan;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ManageCourseLearningPlans;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ManageCourseRps;
use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages\ViewCourse;
use App\Filament\Academic\Clusters\CurriculumManagementCluster;
use App\Models\Academic\Course;
use App\Models\User;
use App\Services\Academic\CourseCatalogService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Manajemen Kurikulum > Mata Kuliah
 * (SEVIMA list_matakuliah & data_matakuliah).
 *
 * Record sub-navigation (SubNavigationPosition::Start) exposes all 6 canonical pages:
 * 1. Data Mata Kuliah (ViewCourse / EditCourse)
 * 2. Pemetaan CPL (ManageCourseCplMapping)
 * 3. Data CPMK (ManageCourseCpmk)
 * 4. Detail RPS (ManageCourseRps)
 * 5. Rencana Pembelajaran (ManageCourseLearningPlans)
 * 6. Rencana Evaluasi (ManageCourseEvaluationPlan)
 *
 * TODO (Deferred to Future Stage):
 * - Prerequisite chain icon ("rantai") row action on list-matakuliah.
 * - Bulk DeleteBulkAction once mass-delete guard confirmation rules are finalized.
 * - Wire Reset Data on Rencana Evaluasi to Manajemen Kurikulum > Template Evaluasi once built.
 */
class CourseResource extends Resource
{
    protected static ?string $cluster = CurriculumManagementCluster::class;

    protected static ?string $model = Course::class;

    protected static ?string $slug = 'list-matakuliah';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.curriculum_management.courses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.curriculum_management.courses.plural_label');
    }

    /**
     * Determine whether the authenticated user may execute course catalog mutations
     * such as Salin MK, Import RPS, Edit Jenis MK, CPL mapping, CPMK editing, or RPS editing.
     */
    public static function canManageCatalog(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active || $user->isExpired()) {
            return false;
        }

        return $user->hasRole(UserRole::SuperAdmin->value)
            || $user->can('Update:Course')
            || $user->can('Create:Course')
            || $user->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    /**
     * Render native Filament 5 left record sub-navigation with all 6 canonical pages.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewCourse::class,
            ManageCourseCplMapping::class,
            ManageCourseCpmk::class,
            ManageCourseRps::class,
            ManageCourseLearningPlans::class,
            ManageCourseEvaluationPlan::class,
        ]);

        if ($page instanceof EditCourse && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    /**
     * Build the 2-column Create/Edit form for Data Mata Kuliah with reactive SKS summation
     * and native Filament 5 Repeaters for Pengembang RPS and Pengajar Mata Kuliah.
     */
    public static function form(Schema $schema): Schema
    {
        $isLockedOnEdit = static fn (?Course $record, string $operation): bool => $operation === 'edit'
            && $record instanceof Course
            && (bool) $record->is_locked_in_curriculum;

        $recalculateCredits = static function (Get $get, Set $set): void {
            $total = round(
                (float) ($get('sks_face_to_face') ?: 0)
                + (float) ($get('sks_practicum') ?: 0)
                + (float) ($get('sks_field_practice') ?: 0)
                + (float) ($get('sks_simulation') ?: 0),
                2,
            );

            $set('credits', Course::formatDecimalNumber($total));
        };

        return $schema
            ->columns(1)
            ->components([
                Callout::make(__('academic.curriculum_management.courses.detail.locked_notice_heading'))
                    ->info()
                    ->description(static fn (?Course $record): string => __('academic.curriculum_management.courses.detail.locked_notice_body', [
                        'program' => $record?->studyProgram?->formatted_name ?: '-',
                    ]))
                    ->visible($isLockedOnEdit),

                Section::make(__('academic.curriculum_management.courses.detail.section_main'))
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('curriculum_year')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.curriculum_year'))
                                    ->options(static fn (): array => app(CourseCatalogService::class)->getCurriculumYearOptions())
                                    ->default('2026')
                                    ->searchable()
                                    ->native(false)
                                    ->required()
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),

                                TextInput::make('code')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.code'))
                                    ->required()
                                    ->maxLength(30)
                                    ->unique(
                                        table: Course::class,
                                        column: 'code',
                                        ignoreRecord: true,
                                        modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                                            ->where('curriculum_year', trim((string) ($get('curriculum_year') ?: '2026')))
                                            ->where('study_program_id', (int) ($get('study_program_id') ?: 0)),
                                    )
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),

                                TextInput::make('name')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.name_id'))
                                    ->required()
                                    ->maxLength(180)
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),

                                TextInput::make('name_en')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.name_en'))
                                    ->maxLength(180)
                                    ->nullable(),

                                Select::make('course_type_id')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.course_type'))
                                    ->options(static fn (): array => app(CourseCatalogService::class)->getCourseTypeOptions())
                                    ->placeholder(__('academic.curriculum_management.courses.placeholders.select_course_type'))
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                TextInput::make('sks_face_to_face')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_face_to_face'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(20)
                                    ->step('0.5')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated($recalculateCredits)
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),

                                TextInput::make('sks_practicum')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_practicum'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(20)
                                    ->step('0.5')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated($recalculateCredits)
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),

                                TextInput::make('sks_field_practice')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_field_practice'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(20)
                                    ->step('0.5')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated($recalculateCredits)
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),

                                TextInput::make('sks_simulation')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_simulation'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(20)
                                    ->step('0.5')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated($recalculateCredits)
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),

                                TextInput::make('credits')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.total_credits'))
                                    ->numeric()
                                    ->default(0)
                                    ->readOnly()
                                    ->disabled($isLockedOnEdit)
                                    ->dehydrated(),
                            ]),

                        Group::make()
                            ->schema([
                                Select::make('study_program_id')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.study_program'))
                                    ->options(static fn (): array => app(CourseCatalogService::class)->getStudyProgramSelectOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                TextInput::make('course_cluster')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.course_cluster'))
                                    ->placeholder(__('academic.curriculum_management.courses.detail.placeholders.course_cluster'))
                                    ->maxLength(150)
                                    ->nullable(),

                                Select::make('course_group_id')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.course_group'))
                                    ->options(static fn (): array => app(CourseCatalogService::class)->getCourseGroupOptions())
                                    ->placeholder(__('academic.curriculum_management.courses.detail.placeholders.course_group'))
                                    ->searchable()
                                    ->native(false)
                                    ->nullable(),

                                TextInput::make('default_semester')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.default_semester'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(14)
                                    ->nullable(),

                                Checkbox::make('is_mku')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.is_mku'))
                                    ->default(false),

                                Checkbox::make('has_sap')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_sap'))
                                    ->default(false),

                                Checkbox::make('has_syllabus')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_syllabus'))
                                    ->default(false),

                                Checkbox::make('has_teaching_material')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_teaching_material'))
                                    ->default(false),

                                Checkbox::make('has_textbook')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_textbook'))
                                    ->default(false),
                            ]),
                    ]),

                Section::make(__('academic.curriculum_management.courses.detail.section_lecturers'))
                    ->columns(1)
                    ->schema([
                        Select::make('coordinator_id')
                            ->label(__('academic.curriculum_management.courses.detail.fields.coordinator'))
                            ->options(static fn (): array => app(CourseCatalogService::class)->getEmployeeSelectOptions())
                            ->placeholder(__('academic.curriculum_management.courses.detail.placeholders.select_lecturer'))
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        Repeater::make('rpsDevelopers')
                            ->label(__('academic.curriculum_management.courses.detail.fields.rps_developers'))
                            ->relationship('rpsDevelopers')
                            ->orderColumn('sort_order')
                            ->addActionLabel(__('academic.curriculum_management.courses.detail.actions.add_lecturer'))
                            ->defaultItems(0)
                            ->schema([
                                Select::make('employee_id')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.lecturer'))
                                    ->options(static fn (): array => app(CourseCatalogService::class)->getEmployeeSelectOptions())
                                    ->placeholder(__('academic.curriculum_management.courses.detail.placeholders.select_lecturer'))
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->required(),
                            ]),

                        Repeater::make('courseLecturers')
                            ->label(__('academic.curriculum_management.courses.detail.fields.course_lecturers'))
                            ->relationship('courseLecturers')
                            ->orderColumn('sort_order')
                            ->addActionLabel(__('academic.curriculum_management.courses.detail.actions.add_lecturer'))
                            ->defaultItems(0)
                            ->schema([
                                Select::make('employee_id')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.lecturer'))
                                    ->options(static fn (): array => app(CourseCatalogService::class)->getEmployeeSelectOptions())
                                    ->placeholder(__('academic.curriculum_management.courses.detail.placeholders.select_lecturer'))
                                    ->searchable()
                                    ->native(false)
                                    ->distinct()
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Build the read-only 2-column ViewCourse Infolist schema with lock callout and Dosen Penanggung Jawab.
     */
    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Callout::make(__('academic.curriculum_management.courses.detail.locked_notice_heading'))
                    ->info()
                    ->description(static fn (Course $record): string => __('academic.curriculum_management.courses.detail.locked_notice_body', [
                        'program' => $record->studyProgram?->formatted_name ?: '-',
                    ]))
                    ->visible(static fn (Course $record): bool => (bool) $record->is_locked_in_curriculum),

                Section::make(__('academic.curriculum_management.courses.detail.section_main'))
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('curriculum_year_label')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.curriculum_year'))
                                    ->weight(FontWeight::SemiBold),
                                TextEntry::make('code')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.code'))
                                    ->weight(FontWeight::SemiBold),
                                TextEntry::make('name')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.name_id')),
                                TextEntry::make('name_en')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.name_en'))
                                    ->placeholder('-'),
                                TextEntry::make('courseType.name')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.course_type'))
                                    ->placeholder('-'),
                                TextEntry::make('sks_face_to_face')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_face_to_face'))
                                    ->formatStateUsing(static fn (mixed $state): string => Course::formatDecimalNumber($state)),
                                TextEntry::make('sks_practicum')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_practicum'))
                                    ->formatStateUsing(static fn (mixed $state): string => Course::formatDecimalNumber($state)),
                                TextEntry::make('sks_field_practice')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_field_practice'))
                                    ->formatStateUsing(static fn (mixed $state): string => Course::formatDecimalNumber($state)),
                                TextEntry::make('sks_simulation')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.sks_simulation'))
                                    ->formatStateUsing(static fn (mixed $state): string => Course::formatDecimalNumber($state)),
                                TextEntry::make('formatted_credits')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.total_credits'))
                                    ->weight(FontWeight::Bold),
                            ]),

                        Group::make()
                            ->schema([
                                TextEntry::make('studyProgram.formatted_name')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.study_program'))
                                    ->placeholder('-'),
                                TextEntry::make('course_cluster')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.course_cluster'))
                                    ->placeholder('-'),
                                TextEntry::make('courseGroup.name')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.course_group'))
                                    ->placeholder('-'),
                                TextEntry::make('default_semester')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.default_semester'))
                                    ->placeholder('-'),
                                IconEntry::make('is_mku')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.is_mku'))
                                    ->boolean(),
                                IconEntry::make('has_sap')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_sap'))
                                    ->boolean(),
                                IconEntry::make('has_syllabus')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_syllabus'))
                                    ->boolean(),
                                IconEntry::make('has_teaching_material')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_teaching_material'))
                                    ->boolean(),
                                IconEntry::make('has_textbook')
                                    ->label(__('academic.curriculum_management.courses.detail.fields.has_textbook'))
                                    ->boolean(),
                            ]),
                    ]),

                Section::make(__('academic.curriculum_management.courses.detail.section_lecturers'))
                    ->columns(1)
                    ->schema([
                        TextEntry::make('coordinator_display')
                            ->label(__('academic.curriculum_management.courses.detail.fields.coordinator'))
                            ->state(static fn (Course $record): string => app(CourseCatalogService::class)->formatEmployeeDisplay($record->coordinator)),
                        TextEntry::make('rps_developers_display')
                            ->label(__('academic.curriculum_management.courses.detail.fields.rps_developers'))
                            ->state(static fn (Course $record): array => app(CourseCatalogService::class)->resolveCourseRpsDevelopersDisplay($record))
                            ->listWithLineBreaks()
                            ->placeholder('-'),
                        TextEntry::make('course_lecturers_display')
                            ->label(__('academic.curriculum_management.courses.detail.fields.course_lecturers'))
                            ->state(static fn (Course $record): array => app(CourseCatalogService::class)->resolveCourseLecturersDisplay($record))
                            ->listWithLineBreaks()
                            ->placeholder('-'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with(['courseType', 'courseGroup', 'studyProgram'])
                ->withExists(['rps', 'cplMappings', 'cpmks']))
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('academic.curriculum_management.courses.columns.curriculum_year'))
                    ->formatStateUsing(static fn (Course $record): string => $record->curriculum_year_label)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('academic.curriculum_management.courses.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.curriculum_management.courses.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('credits')
                    ->label(__('academic.curriculum_management.courses.columns.credits'))
                    ->formatStateUsing(static fn (Course $record): string => $record->formatted_credits)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('courseType.name')
                    ->label(__('academic.curriculum_management.courses.columns.course_type'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.curriculum_management.courses.columns.study_program'))
                    ->wrap()
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'studyProgram',
                            static fn (Builder $programQuery): Builder => $programQuery
                                ->withoutUnitScope()
                                ->where('name', 'like', '%'.$search.'%')
                                ->orWhere('code', 'like', '%'.$search.'%')
                                ->orWhere('degree_level', 'like', '%'.$search.'%'),
                        ),
                    ),
                ColumnGroup::make(__('academic.curriculum_management.courses.columns.fill_status'), [
                    TextColumn::make('rps_exists')
                        ->label(__('academic.curriculum_management.courses.columns.rps'))
                        ->badge()
                        ->alignCenter()
                        ->getStateUsing(static fn (Course $record): bool => $record->has_rps)
                        ->formatStateUsing(static fn (bool $state): string => $state
                            ? __('academic.curriculum_management.courses.status.filled')
                            : __('academic.curriculum_management.courses.status.unfilled'))
                        ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                    TextColumn::make('cpl_mappings_exists')
                        ->label(__('academic.curriculum_management.courses.columns.cpl'))
                        ->badge()
                        ->alignCenter()
                        ->getStateUsing(static fn (Course $record): bool => $record->has_mapped_cpl)
                        ->formatStateUsing(static fn (bool $state): string => $state
                            ? __('academic.curriculum_management.courses.status.filled')
                            : __('academic.curriculum_management.courses.status.unfilled'))
                        ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                    TextColumn::make('cpmks_exists')
                        ->label(__('academic.curriculum_management.courses.columns.cpmk'))
                        ->badge()
                        ->alignCenter()
                        ->getStateUsing(static fn (Course $record): bool => $record->has_mapped_cpmk)
                        ->formatStateUsing(static fn (bool $state): string => $state
                            ? __('academic.curriculum_management.courses.status.filled')
                            : __('academic.curriculum_management.courses.status.unfilled'))
                        ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                ])->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('curriculum_year')
                    ->label(__('academic.curriculum_management.courses.filters.curriculum_year'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getCurriculumYearOptions())
                    ->placeholder(__('academic.curriculum_management.courses.placeholders.all_curriculum_years'))
                    ->searchable()
                    ->native(false),
                SelectFilter::make('course_type_id')
                    ->label(__('academic.curriculum_management.courses.filters.course_type'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getCourseTypeOptions())
                    ->placeholder(__('academic.curriculum_management.courses.placeholders.all_course_types'))
                    ->searchable()
                    ->native(false),
                SelectFilter::make('prodi_pengampu')
                    ->label(__('academic.curriculum_management.courses.filters.study_program'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getProdiFilterOptions())
                    ->default(static fn (): ?string => app(CourseCatalogService::class)->resolveDefaultProdiFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitFilterKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(CourseCatalogService::class)->applyProdiFilter($query, $unitFilterKey);
                    }),
                SelectFilter::make('course_group_id')
                    ->label(__('academic.curriculum_management.courses.filters.course_group'))
                    ->options(static fn (): array => app(CourseCatalogService::class)->getCourseGroupOptions())
                    ->placeholder(__('academic.curriculum_management.courses.placeholders.all_course_groups'))
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                // TODO (Deferred): Prerequisite chain icon ("rantai") row action intentionally omitted for this stage.
                ViewAction::make()
                    ->label(__('academic.curriculum_management.courses.actions.view'))
                    ->tooltip(__('academic.curriculum_management.courses.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->iconButton(),
                DeleteAction::make()
                    ->label(__('academic.curriculum_management.courses.actions.delete'))
                    ->tooltip(__('academic.curriculum_management.courses.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->iconButton()
                    ->action(static function (Course $record): void {
                        $result = app(CourseCatalogService::class)->deleteCourseSafely($record);

                        $notification = Notification::make()->title($result['message']);

                        if ($result['deleted']) {
                            $notification->success();
                        } else {
                            $notification->warning();
                        }

                        $notification->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('editCourseType')
                        ->label(__('academic.curriculum_management.courses.actions.edit_course_type'))
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->visible(static fn (): bool => self::canManageCatalog())
                        ->modalHeading(__('academic.curriculum_management.courses.modals.edit_course_type.heading'))
                        ->modalSubmitActionLabel(__('academic.curriculum_management.courses.modals.edit_course_type.submit'))
                        ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                        ->modalCancelActionLabel(__('academic.curriculum_management.courses.modals.edit_course_type.cancel'))
                        ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                        ->schema([
                            Select::make('course_type_id')
                                ->label(__('academic.curriculum_management.courses.fields.course_type'))
                                ->options(static fn (): array => app(CourseCatalogService::class)->getCourseTypeOptions())
                                ->placeholder(__('academic.curriculum_management.courses.placeholders.select_course_type'))
                                ->searchable()
                                ->native(false)
                                ->required(),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records, array $data): void {
                            $updated = app(CourseCatalogService::class)->bulkUpdateCourseType(
                                $records,
                                (int) $data['course_type_id'],
                            );

                            Notification::make()
                                ->success()
                                ->title(__('academic.curriculum_management.courses.notifications.course_type_updated', [
                                    'count' => $updated,
                                ]))
                                ->send();
                        }),
                    // TODO (Deferred): Add DeleteBulkAction once mass-delete guards are finalized.
                ])
                    ->label(__('academic.curriculum_management.courses.actions.group_aksi'))
                    ->color('warning')
                    ->icon(Heroicon::OutlinedCog6Tooth),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.courses.empty.table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'view' => ViewCourse::route('/{record}'),
            'edit' => EditCourse::route('/{record}/edit'),
            'cpl-mapping' => ManageCourseCplMapping::route('/{record}/pemetaan-cpl'),
            'cpmk' => ManageCourseCpmk::route('/{record}/data-cpmk'),
            'rps' => ManageCourseRps::route('/{record}/detail-rps'),
            'learning-plans' => ManageCourseLearningPlans::route('/{record}/rencana-pembelajaran'),
            'evaluation-plan' => ManageCourseEvaluationPlan::route('/{record}/rencana-evaluasi'),
        ];
    }
}
