<?php

namespace App\Filament\Academic\Resources\CurriculumYears;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\CurriculumYears\Pages\CreateCurriculumYear;
use App\Filament\Academic\Resources\CurriculumYears\Pages\EditCurriculumYear;
use App\Filament\Academic\Resources\CurriculumYears\Pages\ListCurriculumYears;
use App\Filament\Academic\Resources\CurriculumYears\Pages\ManageCurriculumAcademicProvisions;
use App\Filament\Academic\Resources\CurriculumYears\Pages\ManageCurriculumGeneralCpls;
use App\Filament\Academic\Resources\CurriculumYears\Pages\ViewCurriculumYear;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\User;
use App\Services\Academic\CurriculumAcademicProvisionService;
use App\Services\Academic\CurriculumYearService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Manajemen Kurikulum > Tahun Kurikulum
 * (SEVIMA ms_thnkurikulum). Uses the locked $navigationParentItem nested sidebar pattern
 * without a Filament Cluster.
 *
 * Record sub-navigation (SubNavigationPosition::Start) exposes:
 * 1. Tahun Kurikulum (ViewCurriculumYear / EditCurriculumYear)
 * 2. CPL Umum (ManageCurriculumGeneralCpls, slug '{record}/cpl-umum')
 * 3. Ketentuan Akademik group — dynamically generated from active University Education Levels
 *    (ManageCurriculumAcademicProvisions, slug '{record}/ketentuan-akademik/{educationLevel}')
 *    with all 4 tabs: Skala Nilai, Batas SKS, Predikat Kelulusan, Aturan Evaluasi.
 */
class CurriculumYearResource extends Resource
{
    protected static ?string $model = RefCurriculumYear::class;

    protected static ?string $slug = 'ms-thnkurikulum';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'year';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.curriculum_management.cluster_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.curriculum_years.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.curriculum_management.curriculum_years.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.curriculum_management.curriculum_years.plural_label');
    }

    /**
     * Determine whether the authenticated user may manage general CPLs (CPL Umum) under a curriculum year.
     */
    public static function canManageGeneralCpls(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active || $user->isExpired()) {
            return false;
        }

        return $user->hasRole(UserRole::SuperAdmin->value)
            || $user->can('Update:RefCurriculumYear')
            || $user->can('Create:RefCurriculumYear')
            || $user->can('Update:Curriculum')
            || $user->can('Create:Curriculum')
            || $user->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    /**
     * Register left record sub-navigation: Tahun Kurikulum, CPL Umum, and the dynamic
     * Ketentuan Akademik section populated from active University Education Levels.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewCurriculumYear::class,
            ManageCurriculumGeneralCpls::class,
        ]);

        if ($page instanceof EditCurriculumYear && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        $record = method_exists($page, 'getRecord') ? $page->getRecord() : null;

        if ($record instanceof RefCurriculumYear && self::canView($record)) {
            $levels = app(CurriculumAcademicProvisionService::class)->getUniversityEducationLevels();
            $sort = 10;

            foreach ($levels as $level) {
                if (! $level instanceof RefUniversityEducationLevel) {
                    continue;
                }

                $levelId = (int) $level->getKey();

                $items[] = NavigationItem::make($level->display_label)
                    ->group(__('academic.curriculum_management.curriculum_years.sub_navigation.academic_provisions'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->sort($sort++)
                    ->url(self::getUrl('academic-provisions', [
                        'record' => $record,
                        'educationLevel' => $levelId,
                    ]))
                    ->isActiveWhen(static fn (): bool => $page instanceof ManageCurriculumAcademicProvisions
                        && (int) $page->educationLevelId === $levelId);
            }
        }

        return $items;
    }

    /**
     * Execute safe single-record deletion with downstream reference protection and notification feedback.
     */
    public static function handleSingleDelete(RefCurriculumYear $record): bool
    {
        $result = app(CurriculumYearService::class)->deleteCurriculumYearSafely($record);

        if (! $result['deleted']) {
            Notification::make()
                ->danger()
                ->title($result['message'])
                ->send();

            return false;
        }

        Notification::make()
            ->success()
            ->title($result['message'])
            ->send();

        return true;
    }

    /**
     * Clean 2-column native Filament 5 form matching Create and Edit Tahun Kurikulum.
     */
    public static function form(Schema $schema): Schema
    {
        $isYearLocked = static fn (?RefCurriculumYear $record, string $operation): bool => $operation === 'edit'
            && $record instanceof RefCurriculumYear
            && app(CurriculumYearService::class)->isYearReferenced($record);

        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            TextInput::make('year')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.year'))
                                ->required()
                                ->maxLength(4)
                                ->rule('regex:/^\d{4}$/')
                                ->unique(table: RefCurriculumYear::class, column: 'year', ignoreRecord: true)
                                ->disabled($isYearLocked)
                                ->dehydrated()
                                ->helperText(static fn (?RefCurriculumYear $record, string $operation): ?string => $isYearLocked($record, $operation)
                                    ? __('academic.curriculum_management.curriculum_years.helpers.year_locked')
                                    : null),

                            TextInput::make('description')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.description'))
                                ->required()
                                ->maxLength(255),

                            Select::make('effective_academic_period_id')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.effective_period'))
                                ->options(static fn (): array => app(CurriculumYearService::class)->getAcademicPeriodOptions())
                                ->placeholder(__('academic.curriculum_management.curriculum_years.placeholders.effective_period'))
                                ->searchable()
                                ->native(false)
                                ->nullable(),
                        ])->columns(1),

                        Group::make([
                            DatePicker::make('start_date')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.start_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->required(),

                            DatePicker::make('end_date')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.end_date'))
                                ->displayFormat('d-m-Y')
                                ->format('Y-m-d')
                                ->native(false)
                                ->required()
                                ->afterOrEqual('start_date'),
                        ])->columns(1),
                    ]),
            ]);
    }

    /**
     * Clean 2-column native Filament 5 Infolist for ViewCurriculumYear.
     */
    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make([
                            TextEntry::make('year')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.year'))
                                ->weight(FontWeight::SemiBold),

                            TextEntry::make('description')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.description'))
                                ->placeholder('-'),

                            TextEntry::make('effectiveAcademicPeriod.name')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.effective_period'))
                                ->placeholder('-'),
                        ])->columns(1),

                        Group::make([
                            TextEntry::make('full_start_date')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.start_date'))
                                ->placeholder('-'),

                            TextEntry::make('full_end_date')
                                ->label(__('academic.curriculum_management.curriculum_years.fields.end_date'))
                                ->placeholder('-'),
                        ])->columns(1),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 list table ordered by year descending with short Indonesian dates
     * and View / Delete row actions.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with('effectiveAcademicPeriod')
                ->select('ref_curriculum_years.*')
                ->selectSub(
                    DB::table('ref_academic_periods')
                        ->select('code')
                        ->whereColumn('ref_academic_periods.id', 'ref_curriculum_years.effective_academic_period_id')
                        ->limit(1),
                    'effective_period_code_sort',
                ))
            ->defaultSort('year', 'desc')
            ->columns([
                TextColumn::make('year')
                    ->label(__('academic.curriculum_management.curriculum_years.columns.year'))
                    ->weight(FontWeight::SemiBold)
                    ->sortable()
                    ->searchable(),

                TextColumn::make('short_start_date')
                    ->label(__('academic.curriculum_management.curriculum_years.columns.start_date'))
                    ->placeholder('')
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('start_date', $direction),
                    ),

                TextColumn::make('short_end_date')
                    ->label(__('academic.curriculum_management.curriculum_years.columns.end_date'))
                    ->placeholder('')
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('end_date', $direction),
                    ),

                TextColumn::make('effectiveAcademicPeriod.name')
                    ->label(__('academic.curriculum_management.curriculum_years.columns.effective_period'))
                    ->placeholder('')
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('effective_period_code_sort', $direction),
                    )
                    ->searchable(),

                TextColumn::make('description')
                    ->label(__('academic.curriculum_management.curriculum_years.columns.description'))
                    ->placeholder('')
                    ->searchable()
                    ->wrap(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.curriculum_years.actions.view'))
                    ->tooltip(__('academic.curriculum_management.curriculum_years.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info'),

                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.curriculum_years.actions.delete'))
                    ->tooltip(__('academic.curriculum_management.curriculum_years.actions.delete'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.curriculum_management.curriculum_years.modals.delete_heading'))
                    ->modalDescription(__('academic.curriculum_management.curriculum_years.modals.delete_description'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.curriculum_years.actions.delete'))
                    ->successNotification(null)
                    ->action(static function (RefCurriculumYear $record): void {
                        self::handleSingleDelete($record);
                    }),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.curriculum_years.empty.table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurriculumYears::route('/'),
            'create' => CreateCurriculumYear::route('/create'),
            'view' => ViewCurriculumYear::route('/{record}'),
            'edit' => EditCurriculumYear::route('/{record}/edit'),
            'general-cpls' => ManageCurriculumGeneralCpls::route('/{record}/cpl-umum'),
            'academic-provisions' => ManageCurriculumAcademicProvisions::route('/{record}/ketentuan-akademik/{educationLevel}'),
        ];
    }
}
