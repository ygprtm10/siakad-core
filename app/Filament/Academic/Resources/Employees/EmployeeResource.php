<?php

namespace App\Filament\Academic\Resources\Employees;

use App\Filament\Academic\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Academic\Resources\Employees\Pages\EditEmployee;
use App\Filament\Academic\Resources\Employees\Pages\ListEmployees;
use App\Filament\Academic\Resources\Employees\Pages\ManageEmployeeLectureSchedule;
use App\Filament\Academic\Resources\Employees\Pages\ManageEmployeeTeachingSchedule;
use App\Filament\Academic\Resources\Employees\Pages\ManageEmployeeThesisExams;
use App\Filament\Academic\Resources\Employees\Pages\ManageEmployeeWeeklySchedule;
use App\Filament\Academic\Resources\Employees\Pages\ViewEmployee;
use App\Models\Academic\Employee;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\Reference\RefEmployeeType;
use App\Models\Reference\RefFunctionalPosition;
use App\Models\Reference\RefRankGrade;
use App\Models\Reference\RefStructuralPosition;
use App\Models\Reference\Religion;
use App\Services\Academic\EmployeeManagementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Native Filament 5 Resource for SIM Akademik (/academic) Portal > Pegawai (list-pegawai).
 *
 * Detail record sub-navigation renders Detail Pegawai, Jadwal Minggu Ini, Jadwal Mengajar,
 * Jadwal Perkuliahan, and Ujian Tugas Akhir cleanly using SubNavigationPosition::Start.
 */
class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static ?string $slug = 'list-pegawai';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.employees.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employees.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employees.plural_label');
    }

    /**
     * Eager-load all employee relations to avoid N+1 queries across table and detail views.
     *
     * @return Builder<Employee>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'religion',
            'homebaseProgram',
            'employeeStatus',
            'employeeType',
            'functionalPosition',
            'rankGrade',
            'structuralPosition',
            'lastEducation',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                self::buildIdentityFormSection(),
                self::buildDetailFormTabs(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                self::buildSummaryInfolistSection(),
                self::buildDetailInfolistTabs(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('full_name')
            ->columns([
                TextColumn::make('nip')
                    ->label(__('academic.employees.fields.nip'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->placeholder('-'),
                TextColumn::make('full_name')
                    ->label(__('academic.employees.columns.name'))
                    ->formatStateUsing(static fn (Employee $record): string => $record->full_name_with_titles)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gender')
                    ->label(__('academic.employees.columns.gender_short'))
                    ->alignCenter()
                    ->placeholder('-'),
                TextColumn::make('nidn')
                    ->label(__('academic.employees.fields.nidn'))
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('nuptk')
                    ->label(__('academic.employees.fields.nuptk'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('phone')
                    ->label(__('academic.employees.columns.phone_short'))
                    ->state(static fn (Employee $record): ?string => $record->primary_phone)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $sub) use ($search): void {
                            $sub->where('phone', 'like', "%{$search}%")
                                ->orWhere('mobile_phone', 'like', "%{$search}%");
                        });
                    })
                    ->placeholder('-'),
                TextColumn::make('campus_email')
                    ->label(__('academic.employees.columns.email'))
                    ->state(static fn (Employee $record): ?string => $record->primary_email)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $sub) use ($search): void {
                            $sub->where('campus_email', 'like', "%{$search}%")
                                ->orWhere('personal_email', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                    })
                    ->placeholder('-'),
                TextColumn::make('employeeStatus.code')
                    ->label(__('academic.employees.columns.status'))
                    ->badge()
                    ->color(static fn (Employee $record): string => $record->employeeStatus?->is_exit_status ? 'danger' : 'success')
                    ->tooltip(static fn (Employee $record): ?string => $record->employeeStatus?->name)
                    ->alignCenter()
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('homebase')
                    ->label(__('academic.employees.fields.homebase'))
                    ->options(static fn (): array => app(EmployeeManagementService::class)->getHomebaseOptions())
                    ->searchable()
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = is_string($data['value'] ?? null) ? $data['value'] : null;

                        if (blank($value)) {
                            return $query;
                        }

                        return app(EmployeeManagementService::class)->applyHomebaseFilter($query, $value);
                    }),
                SelectFilter::make('employee_type_id')
                    ->label(__('academic.employees.fields.employee_type'))
                    ->relationship('employeeType', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('gender')
                    ->label(__('academic.employees.fields.gender'))
                    ->options(static fn (): array => Employee::genderOptions()),
                SelectFilter::make('employee_status_id')
                    ->label(__('academic.employees.fields.employee_status'))
                    ->options(static fn (): array => self::employeeStatusOptions())
                    ->searchable(),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->tooltip(__('academic.employees.actions.view_detail')),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->tooltip(__('academic.employees.actions.delete'))
                    ->before(static function (DeleteAction $action, Employee $record): void {
                        $check = app(EmployeeManagementService::class)->checkDeletable($record);

                        if (! $check['can_delete']) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.employees.notifications.delete_blocked_title'))
                                ->body((string) $check['reason'])
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('academic.employees.actions.delete'))
                    ->color('danger')
                    ->action(static function (EloquentCollection $records): void {
                        $service = app(EmployeeManagementService::class);
                        $deletedCount = 0;
                        $blockedCount = 0;

                        foreach ($records as $record) {
                            if (! $record instanceof Employee) {
                                continue;
                            }

                            $check = $service->checkDeletable($record);
                            if (! $check['can_delete']) {
                                $blockedCount++;

                                continue;
                            }

                            $record->delete();
                            $deletedCount++;
                        }

                        if ($deletedCount > 0) {
                            Notification::make()
                                ->success()
                                ->title(__('academic.employees.notifications.bulk_deleted', ['count' => $deletedCount]))
                                ->send();
                        }

                        if ($blockedCount > 0) {
                            Notification::make()
                                ->warning()
                                ->title(__('academic.employees.notifications.bulk_delete_skipped', ['count' => $blockedCount]))
                                ->send();
                        }
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkActionGroup::make([
                    BulkAction::make('setQuota')
                        ->label(__('academic.employees.actions.set_quota'))
                        ->icon(Heroicon::OutlinedAcademicCap)
                        ->color('success')
                        ->modalHeading(__('academic.employees.modals.set_quota_heading'))
                        ->modalDescription(__('academic.employees.modals.set_quota_description'))
                        ->modalSubmitActionLabel(__('academic.employees.actions.set_quota'))
                        ->schema([
                            TextInput::make('academic_advisor_quota')
                                ->label(__('academic.employees.fields.academic_advisor_quota'))
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->nullable(),
                            TextInput::make('thesis_advisor_quota')
                                ->label(__('academic.employees.fields.thesis_advisor_quota'))
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->nullable(),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (EloquentCollection $records, array $data): void {
                            $academicQuota = filled($data['academic_advisor_quota'] ?? null)
                                ? (int) $data['academic_advisor_quota']
                                : null;
                            $thesisQuota = filled($data['thesis_advisor_quota'] ?? null)
                                ? (int) $data['thesis_advisor_quota']
                                : null;

                            $count = app(EmployeeManagementService::class)->bulkSetQuota(
                                employees: $records,
                                academicAdvisorQuota: $academicQuota,
                                thesisAdvisorQuota: $thesisQuota,
                            );

                            if ($count === 0) {
                                Notification::make()
                                    ->warning()
                                    ->title(__('academic.employees.notifications.quota_empty'))
                                    ->send();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title(__('academic.employees.notifications.quota_updated', ['count' => $count]))
                                ->send();
                        }),

                    BulkAction::make('setStatus')
                        ->label(__('academic.employees.actions.set_status'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->modalHeading(__('academic.employees.modals.set_status_heading'))
                        ->modalDescription(__('academic.employees.modals.set_status_description'))
                        ->modalSubmitActionLabel(__('academic.employees.actions.set_status'))
                        ->schema([
                            Select::make('employee_status_id')
                                ->label(__('academic.employees.fields.employee_status'))
                                ->options(static fn (): array => self::employeeStatusOptions())
                                ->searchable()
                                ->required(),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (EloquentCollection $records, array $data): void {
                            $count = app(EmployeeManagementService::class)->bulkSetStatus(
                                employees: $records,
                                employeeStatusId: (int) $data['employee_status_id'],
                            );

                            Notification::make()
                                ->success()
                                ->title(__('academic.employees.notifications.status_updated', ['count' => $count]))
                                ->send();
                        }),
                ])
                    ->label(__('academic.employees.actions.aksi'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->color('warning'),
            ]);
    }

    /**
     * Render native Filament 5 record sub-navigation in canonical SEVIMA order.
     *
     * @return array<int, \Filament\Navigation\NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewEmployee::class,
            ManageEmployeeWeeklySchedule::class,
            ManageEmployeeTeachingSchedule::class,
            ManageEmployeeLectureSchedule::class,
            ManageEmployeeThesisExams::class,
        ]);

        if ($page instanceof EditEmployee && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'view' => ViewEmployee::route('/{record}'),
            'edit' => EditEmployee::route('/{record}/edit'),
            'weekly-schedule' => ManageEmployeeWeeklySchedule::route('/{record}/jadwal-minggu-ini'),
            'teaching-schedule' => ManageEmployeeTeachingSchedule::route('/{record}/jadwal-mengajar'),
            'lecture-schedule' => ManageEmployeeLectureSchedule::route('/{record}/jadwal-perkuliahan'),
            'thesis-exams' => ManageEmployeeThesisExams::route('/{record}/ujian-tugas-akhir'),
        ];
    }

    /**
     * Prepare logic-free view data for the reusable compact Employee Summary Strip (pages 2-5).
     *
     * @return array{
     *     labels: array{nip: string, name: string, employee_type: string, email: string},
     *     summary: array{nip: string, name: string, employee_type: string, email: string}
     * }
     */
    public static function buildCompactSummaryStripData(Employee $employee): array
    {
        $employee->loadMissing(['employeeType']);

        return [
            'labels' => [
                'nip' => __('academic.employees.fields.nip'),
                'name' => __('academic.employees.fields.name'),
                'employee_type' => __('academic.employees.fields.employee_type'),
                'email' => __('academic.employees.columns.email'),
            ],
            'summary' => [
                'nip' => filled($employee->nip) ? (string) $employee->nip : '-',
                'name' => filled($employee->full_name_with_titles) ? $employee->full_name_with_titles : '-',
                'employee_type' => filled($employee->employeeType?->name) ? (string) $employee->employeeType->name : '-',
                'email' => filled($employee->primary_email) ? (string) $employee->primary_email : '-',
            ],
        ];
    }

    /**
     * Reusable compact Employee Summary Strip Schema component pinned at the top of pages 2-5.
     */
    public static function buildCompactSummaryStripComponent(Employee $employee): SchemaView
    {
        return SchemaView::make('filament.academic.components.employee-summary-strip')
            ->viewData(self::buildCompactSummaryStripData($employee))
            ->columnSpanFull();
    }

    /**
     * Top 2-column identity form Section plus public-disk photo upload for Create/Edit pages.
     */
    private static function buildIdentityFormSection(): Section
    {
        return Section::make(__('academic.employees.sections.identity'))
            ->icon(Heroicon::OutlinedIdentification)
            ->columnSpanFull()
            ->schema([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        Group::make([
                            TextInput::make('nip')
                                ->label(__('academic.employees.fields.nip'))
                                ->required()
                                ->maxLength(30)
                                ->unique(table: 'academic_lecturers', column: 'nip', ignoreRecord: true),
                            TextInput::make('nidn')
                                ->label(__('academic.employees.fields.nidn'))
                                ->maxLength(20)
                                ->unique(table: 'academic_lecturers', column: 'nidn', ignoreRecord: true)
                                ->nullable(),
                            TextInput::make('nuptk')
                                ->label(__('academic.employees.fields.nuptk'))
                                ->maxLength(30)
                                ->unique(table: 'academic_lecturers', column: 'nuptk', ignoreRecord: true)
                                ->nullable(),
                            TextInput::make('nidk')
                                ->label(__('academic.employees.fields.nidk'))
                                ->maxLength(20)
                                ->nullable(),
                            TextInput::make('nupn')
                                ->label(__('academic.employees.fields.nupn'))
                                ->maxLength(30)
                                ->nullable(),
                            TextInput::make('nbm')
                                ->label(__('academic.employees.fields.nbm'))
                                ->maxLength(30)
                                ->nullable(),
                            TextInput::make('full_name')
                                ->label(__('academic.employees.fields.name'))
                                ->required()
                                ->maxLength(150),
                        ])->columnSpan(1),

                        Group::make([
                            TextInput::make('front_title')
                                ->label(__('academic.employees.fields.front_title'))
                                ->maxLength(50)
                                ->nullable(),
                            TextInput::make('back_title')
                                ->label(__('academic.employees.fields.back_title'))
                                ->maxLength(80)
                                ->nullable(),
                            Select::make('gender')
                                ->label(__('academic.employees.fields.gender'))
                                ->options(static fn (): array => Employee::genderOptions())
                                ->nullable(),
                            TextInput::make('birth_place')
                                ->label(__('academic.employees.fields.birth_place'))
                                ->maxLength(120)
                                ->nullable(),
                            DatePicker::make('birth_date')
                                ->label(__('academic.employees.fields.birth_date'))
                                ->displayFormat('d F Y')
                                ->nullable(),
                            Select::make('religion_id')
                                ->label(__('academic.employees.fields.religion'))
                                ->options(static fn (): array => Religion::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->nullable(),
                            FileUpload::make('photo_path')
                                ->label(__('academic.employees.fields.photo'))
                                ->helperText(__('academic.employees.fields.photo_helper'))
                                ->disk('public')
                                ->directory('employee-photos')
                                ->visibility('public')
                                ->acceptedFileTypes(['image/jpeg', 'image/png'])
                                ->image()
                                ->maxSize(2048)
                                ->nullable(),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 4-tab form layout (Kontak, Kepegawaian, Pembimbing, Lain-lain).
     */
    private static function buildDetailFormTabs(): Tabs
    {
        return Tabs::make('employee_detail_form_tabs')
            ->columnSpanFull()
            ->tabs([
                Tab::make(__('academic.employees.tabs.contact'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Group::make([
                                    TextInput::make('phone')
                                        ->label(__('academic.employees.fields.phone'))
                                        ->tel()
                                        ->maxLength(30)
                                        ->nullable(),
                                    TextInput::make('mobile_phone')
                                        ->label(__('academic.employees.fields.mobile_phone'))
                                        ->tel()
                                        ->maxLength(30)
                                        ->nullable(),
                                    Select::make('mobile_phone_ownership')
                                        ->label(__('academic.employees.fields.mobile_phone_ownership'))
                                        ->options(static fn (): array => Employee::mobilePhoneOwnershipOptions())
                                        ->nullable(),
                                ])->columnSpan(1),

                                Group::make([
                                    TextInput::make('campus_email')
                                        ->label(__('academic.employees.fields.campus_email'))
                                        ->email()
                                        ->maxLength(150)
                                        ->nullable(),
                                    TextInput::make('personal_email')
                                        ->label(__('academic.employees.fields.personal_email'))
                                        ->email()
                                        ->maxLength(150)
                                        ->nullable(),
                                    Textarea::make('home_address')
                                        ->label(__('academic.employees.fields.home_address'))
                                        ->rows(3)
                                        ->nullable(),
                                ])->columnSpan(1),
                            ]),
                    ]),

                Tab::make(__('academic.employees.tabs.employment'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Group::make([
                                    Select::make('homebase_key')
                                        ->label(__('academic.employees.fields.homebase'))
                                        ->options(static fn (): array => app(EmployeeManagementService::class)->getHomebaseOptions())
                                        ->searchable()
                                        ->nullable(),
                                    Select::make('employee_status_id')
                                        ->label(__('academic.employees.fields.employee_status'))
                                        ->options(static fn (): array => self::employeeStatusOptions())
                                        ->default(static fn (): ?int => RefEmployeeActiveStatus::query()->where('code', 'AA')->value('id'))
                                        ->searchable()
                                        ->nullable(),
                                    Select::make('employee_type_id')
                                        ->label(__('academic.employees.fields.employee_type'))
                                        ->options(static fn (): array => RefEmployeeType::query()->orderBy('name')->pluck('name', 'id')->all())
                                        ->searchable()
                                        ->nullable(),
                                ])->columnSpan(1),

                                Group::make([
                                    Select::make('functional_position_id')
                                        ->label(__('academic.employees.fields.functional_position'))
                                        ->options(static fn (): array => RefFunctionalPosition::query()->orderBy('name')->pluck('name', 'id')->all())
                                        ->searchable()
                                        ->nullable(),
                                    Select::make('rank_id')
                                        ->label(__('academic.employees.fields.rank_grade'))
                                        ->options(static fn (): array => RefRankGrade::query()
                                            ->orderBy('sort_order')
                                            ->get()
                                            ->mapWithKeys(static fn (RefRankGrade $rank): array => [
                                                $rank->getKey() => sprintf('%s - %s', $rank->rank_code, $rank->name),
                                            ])
                                            ->all())
                                        ->searchable()
                                        ->nullable(),
                                    Select::make('structural_position_id')
                                        ->label(__('academic.employees.fields.structural_position'))
                                        ->options(static fn (): array => RefStructuralPosition::query()
                                            ->with('parent')
                                            ->orderBy('sort_order')
                                            ->orderBy('code')
                                            ->get()
                                            ->mapWithKeys(static fn (RefStructuralPosition $position): array => [
                                                $position->getKey() => $position->indented_name,
                                            ])
                                            ->all())
                                        ->searchable()
                                        ->nullable(),
                                ])->columnSpan(1),
                            ]),
                    ]),

                Tab::make(__('academic.employees.tabs.advising'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                TextInput::make('academic_advisor_quota')
                                    ->label(__('academic.employees.fields.academic_advisor_quota'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->nullable(),
                                TextInput::make('thesis_advisor_quota')
                                    ->label(__('academic.employees.fields.thesis_advisor_quota_detail'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->nullable(),
                            ]),
                    ]),

                Tab::make(__('academic.employees.tabs.others'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Group::make([
                                    Select::make('last_education_id')
                                        ->label(__('academic.employees.fields.last_education'))
                                        ->options(static fn (): array => RefEducationLevel::query()
                                            ->orderBy('sort_order')
                                            ->get()
                                            ->mapWithKeys(static fn (RefEducationLevel $level): array => [
                                                $level->getKey() => sprintf('%s - %s', $level->code, $level->name),
                                            ])
                                            ->all())
                                        ->searchable()
                                        ->nullable(),
                                    TextInput::make('alma_mater_university')
                                        ->label(__('academic.employees.fields.alma_mater_university'))
                                        ->maxLength(150)
                                        ->nullable(),
                                    TextInput::make('alma_mater_study_program')
                                        ->label(__('academic.employees.fields.alma_mater_study_program'))
                                        ->maxLength(150)
                                        ->nullable(),
                                ])->columnSpan(1),

                                Group::make([
                                    TextInput::make('field_of_study')
                                        ->label(__('academic.employees.fields.field_of_study'))
                                        ->maxLength(150)
                                        ->nullable(),
                                    FileUpload::make('signature_path')
                                        ->label(__('academic.employees.fields.signature_file'))
                                        ->helperText(__('academic.employees.fields.signature_helper'))
                                        ->disk('public')
                                        ->directory('employee-signatures')
                                        ->visibility('public')
                                        ->acceptedFileTypes(['image/png', 'image/jpeg'])
                                        ->image()
                                        ->maxSize(2048)
                                        ->storeFileNamesIn('signature_original_filename')
                                        ->nullable(),
                                ])->columnSpan(1),
                            ]),
                    ]),
            ]);
    }

    /**
     * Top Profile Summary Section for ViewEmployee with portrait thumbnail or clean solid monochrome monogram initials.
     */
    private static function buildSummaryInfolistSection(): Section
    {
        return Section::make(__('academic.employees.sections.identity'))
            ->icon(Heroicon::OutlinedIdentification)
            ->columnSpanFull()
            ->schema([
                Grid::make(['default' => 1, 'md' => 12])
                    ->schema([
                        Group::make([
                            ImageEntry::make('photo_path')
                                ->hiddenLabel()
                                ->state(static fn (Employee $record): ?string => $record->photo_url)
                                ->imageWidth(120)
                                ->imageHeight(160)
                                ->extraImgAttributes([
                                    'style' => 'width: 120px; max-width: 100%; height: 160px; object-fit: cover; object-position: top; border-radius: 0.5rem; display: block; border: 1px solid rgba(161, 161, 170, 0.35);',
                                ])
                                ->defaultImageUrl(static fn (Employee $record): string => self::initialsAvatarDataUri($record->initials)),
                        ])->columnSpan(['default' => 1, 'md' => 3]),

                        Group::make([
                            TextEntry::make('nip')
                                ->label(__('academic.employees.fields.nip'))
                                ->copyable()
                                ->placeholder('-'),
                            TextEntry::make('nidn')
                                ->label(__('academic.employees.fields.nidn'))
                                ->placeholder('-'),
                            TextEntry::make('nuptk')
                                ->label(__('academic.employees.fields.nuptk'))
                                ->placeholder('-'),
                            TextEntry::make('nidk')
                                ->label(__('academic.employees.fields.nidk'))
                                ->placeholder('-'),
                            TextEntry::make('nupn')
                                ->label(__('academic.employees.fields.nupn'))
                                ->placeholder('-'),
                            TextEntry::make('nbm')
                                ->label(__('academic.employees.fields.nbm'))
                                ->placeholder('-'),
                            TextEntry::make('full_name')
                                ->label(__('academic.employees.fields.name'))
                                ->placeholder('-'),
                        ])->columnSpan(['default' => 1, 'md' => 5]),

                        Group::make([
                            TextEntry::make('front_title')
                                ->label(__('academic.employees.fields.front_title'))
                                ->placeholder('-'),
                            TextEntry::make('back_title')
                                ->label(__('academic.employees.fields.back_title'))
                                ->placeholder('-'),
                            TextEntry::make('gender')
                                ->label(__('academic.employees.fields.gender'))
                                ->state(static fn (Employee $record): ?string => $record->gender_label)
                                ->placeholder('-'),
                            TextEntry::make('birth_place')
                                ->label(__('academic.employees.fields.birth_place'))
                                ->placeholder('-'),
                            TextEntry::make('birth_date')
                                ->label(__('academic.employees.fields.birth_date'))
                                ->state(static fn (Employee $record): ?string => $record->birth_date?->locale('id')->translatedFormat('d F Y'))
                                ->placeholder('-'),
                            TextEntry::make('religion.name')
                                ->label(__('academic.employees.fields.religion'))
                                ->placeholder('-'),
                        ])->columnSpan(['default' => 1, 'md' => 4]),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 4-tab Infolist layout (Kontak, Kepegawaian, Pembimbing, Lain-lain).
     */
    private static function buildDetailInfolistTabs(): Tabs
    {
        return Tabs::make('employee_detail_infolist_tabs')
            ->columnSpanFull()
            ->tabs([
                Tab::make(__('academic.employees.tabs.contact'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Group::make([
                                    TextEntry::make('phone')
                                        ->label(__('academic.employees.fields.phone'))
                                        ->placeholder('-'),
                                    TextEntry::make('mobile_phone')
                                        ->label(__('academic.employees.fields.mobile_phone'))
                                        ->placeholder('-'),
                                    TextEntry::make('mobile_phone_ownership')
                                        ->label(__('academic.employees.fields.mobile_phone_ownership'))
                                        ->placeholder('-'),
                                ])->columnSpan(1),

                                Group::make([
                                    TextEntry::make('campus_email')
                                        ->label(__('academic.employees.fields.campus_email'))
                                        ->placeholder('-'),
                                    TextEntry::make('personal_email')
                                        ->label(__('academic.employees.fields.personal_email'))
                                        ->placeholder('-'),
                                    TextEntry::make('home_address')
                                        ->label(__('academic.employees.fields.home_address'))
                                        ->placeholder('-'),
                                ])->columnSpan(1),
                            ]),
                    ]),

                Tab::make(__('academic.employees.tabs.employment'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Group::make([
                                    TextEntry::make('homebase_label')
                                        ->label(__('academic.employees.fields.homebase'))
                                        ->placeholder('-'),
                                    TextEntry::make('employeeStatus.name')
                                        ->label(__('academic.employees.fields.employee_status'))
                                        ->state(static fn (Employee $record): ?string => $record->employeeStatus !== null
                                            ? sprintf('%s - %s', $record->employeeStatus->code, $record->employeeStatus->name)
                                            : null)
                                        ->badge()
                                        ->color(static fn (Employee $record): string => $record->employeeStatus?->is_exit_status ? 'danger' : 'success')
                                        ->placeholder('-'),
                                    TextEntry::make('employeeType.name')
                                        ->label(__('academic.employees.fields.employee_type'))
                                        ->placeholder('-'),
                                ])->columnSpan(1),

                                Group::make([
                                    TextEntry::make('functionalPosition.name')
                                        ->label(__('academic.employees.fields.functional_position'))
                                        ->placeholder('-'),
                                    TextEntry::make('rankGrade.name')
                                        ->label(__('academic.employees.fields.rank_grade'))
                                        ->state(static fn (Employee $record): ?string => $record->rankGrade !== null
                                            ? sprintf('%s - %s', $record->rankGrade->rank_code, $record->rankGrade->name)
                                            : null)
                                        ->placeholder('-'),
                                    TextEntry::make('structuralPosition.name')
                                        ->label(__('academic.employees.fields.structural_position'))
                                        ->placeholder('-'),
                                ])->columnSpan(1),
                            ]),
                    ]),

                Tab::make(__('academic.employees.tabs.advising'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                TextEntry::make('academic_advisor_quota')
                                    ->label(__('academic.employees.fields.academic_advisor_quota'))
                                    ->placeholder('-'),
                                TextEntry::make('thesis_advisor_quota')
                                    ->label(__('academic.employees.fields.thesis_advisor_quota_detail'))
                                    ->placeholder('-'),
                            ]),
                    ]),

                Tab::make(__('academic.employees.tabs.others'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema([
                                Group::make([
                                    TextEntry::make('lastEducation.name')
                                        ->label(__('academic.employees.fields.last_education'))
                                        ->state(static fn (Employee $record): ?string => $record->lastEducation !== null
                                            ? sprintf('%s - %s', $record->lastEducation->code, $record->lastEducation->name)
                                            : null)
                                        ->placeholder('-'),
                                    TextEntry::make('alma_mater_university')
                                        ->label(__('academic.employees.fields.alma_mater_university'))
                                        ->placeholder('-'),
                                    TextEntry::make('alma_mater_study_program')
                                        ->label(__('academic.employees.fields.alma_mater_study_program'))
                                        ->placeholder('-'),
                                ])->columnSpan(1),

                                Group::make([
                                    TextEntry::make('field_of_study')
                                        ->label(__('academic.employees.fields.field_of_study'))
                                        ->placeholder('-'),
                                    TextEntry::make('signature_path')
                                        ->label(__('academic.employees.fields.signature_file'))
                                        ->state(static fn (Employee $record): ?string => $record->signature_display_name)
                                        ->url(
                                            static fn (Employee $record): ?string => $record->signature_url,
                                            shouldOpenInNewTab: true,
                                        )
                                        ->icon(static fn (Employee $record): ?Heroicon => filled($record->signature_path)
                                            ? Heroicon::OutlinedDocumentArrowDown
                                            : null)
                                        ->color(static fn (Employee $record): ?string => filled($record->signature_path)
                                            ? 'primary'
                                            : null)
                                        ->placeholder('-')
                                        ->hintAction(
                                            Action::make('deleteSignature')
                                                ->label(__('academic.employees.actions.delete_file'))
                                                ->icon(Heroicon::OutlinedTrash)
                                                ->color('danger')
                                                ->requiresConfirmation()
                                                ->modalIcon(Heroicon::OutlinedTrash)
                                                ->modalCancelActionLabel(__('academic.actions.cancel'))
                                                ->modalHeading(__('academic.employees.modals.delete_signature_heading'))
                                                ->modalDescription(__('academic.employees.modals.delete_signature_description'))
                                                ->modalSubmitActionLabel(__('academic.employees.actions.delete_file'))
                                                ->visible(static fn (Employee $record): bool => filled($record->signature_path) && self::canEdit($record))
                                                ->action(static function (Employee $record): void {
                                                    app(EmployeeManagementService::class)->deleteSignatureFile($record);

                                                    Notification::make()
                                                        ->success()
                                                        ->title(__('academic.employees.notifications.signature_deleted'))
                                                        ->send();
                                                }),
                                        ),
                                ])->columnSpan(1),
                            ]),
                    ]),
            ]);
    }

    /**
     * Resolve employee status select options formatted as "{code} - {name}".
     *
     * @return array<int, string>
     */
    public static function employeeStatusOptions(): array
    {
        return RefEmployeeActiveStatus::query()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (RefEmployeeActiveStatus $status): array => [
                $status->getKey() => sprintf('%s - %s', $status->code, $status->name),
            ])
            ->all();
    }

    /**
     * Generate a clean solid monochrome SVG monogram initials avatar data URI (no gradients).
     */
    public static function initialsAvatarDataUri(string $initials): string
    {
        $safe = htmlspecialchars(strtoupper(mb_substr(trim($initials) ?: 'PG', 0, 2)), ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 160">'
            .'<rect width="128" height="160" fill="#18181B"/>'
            .'<text x="64" y="92" text-anchor="middle" fill="#FAFAFA" '
            .'font-family="Inter, Arial, sans-serif" font-size="44" font-weight="600" letter-spacing="2">'
            .$safe
            .'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Unpack virtual homebase_key into homebase_type, homebase_id, and homebase_program_id before persistence.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function extractHomebaseFormData(array $data): array
    {
        $rawKey = isset($data['homebase_key']) && is_string($data['homebase_key'])
            ? $data['homebase_key']
            : null;

        unset($data['homebase_key']);

        [$homebaseType, $homebaseId] = EmployeeManagementService::parseHomebaseKey($rawKey);

        if ($homebaseType !== null && $homebaseId !== null) {
            $data['homebase_type'] = $homebaseType;
            $data['homebase_id'] = $homebaseId;
            $data['homebase_program_id'] = $homebaseType === Employee::HOMEBASE_TYPE_STUDY_PROGRAM
                ? $homebaseId
                : null;
        } else {
            $data['homebase_type'] = Employee::HOMEBASE_TYPE_STUDY_PROGRAM;
            $data['homebase_id'] = null;
            $data['homebase_program_id'] = null;
        }

        return $data;
    }
}
