<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Academic\RoomMonitoringService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * Native Filament 5 horizontal timeline monitoring page for SIM Akademik
 * Perkuliahan > Data Kelas > Monitoring Ruang (data-monitorruang).
 *
 * Uses pure Livewire + CSS horizontal percentage positioning computed in
 * RoomMonitoringService (zero external calendar libraries, zero @php in Blade,
 * 100% native Filament 5 form controls).
 *
 * @property-read Schema $form
 */
class RoomMonitoringPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'data-monitorruang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.academic.pages.room-monitoring';

    /**
     * Native Filament 5 filter and toolbar form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filters = [
        'unit_key' => null,
        'employee_id' => null,
        'min_capacity' => null,
        'room_status' => '',
        'date' => null,
        'search_room' => null,
        'show_lecture' => true,
        'show_class_exam' => true,
        'show_thesis_exam' => true,
        'show_proposal_exam' => true,
    ];

    /**
     * Logic-free pre-computed timeline view payload.
     *
     * @var array<string, mixed>
     */
    public array $timeline = [
        'date' => '',
        'formatted_date' => '',
        'hours' => [],
        'rooms' => [],
        'is_today' => false,
        'current_hour_label' => null,
        'current_time_pct' => null,
        'total_rooms' => 0,
        'total_events' => 0,
    ];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.class_data.parent_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.room_monitoring.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.room_monitoring.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.room_monitoring.subheading');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                $user->hasRole(UserRole::SuperAdmin->value)
                || $user->hasAnyRole([
                    UserRole::AcademicAdmin->value,
                    UserRole::FacultyAdmin->value,
                    UserRole::Lecturer->value,
                ])
                || $user->can('ViewAny:LectureClass')
                || $user->can('ViewAny:RefClassroom')
            );
    }

    public function mount(): void
    {
        $service = app(RoomMonitoringService::class);
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        $this->form->fill([
            'unit_key' => $service->resolveDefaultUnitKey(),
            'employee_id' => null,
            'min_capacity' => null,
            'room_status' => '',
            'date' => Carbon::now($timezone)->toDateString(),
            'search_room' => '',
            'show_lecture' => true,
            'show_class_exam' => true,
            'show_thesis_exam' => true,
            'show_proposal_exam' => true,
        ]);

        $this->loadTimelineData();
    }

    /**
     * Recompute timeline whenever any bound filter state updates.
     */
    public function updatedFilters(): void
    {
        $this->loadTimelineData();
    }

    /**
     * Step backward by one calendar day.
     */
    public function previousDay(): void
    {
        $current = $this->resolveCurrentDateCarbon();
        $this->filters['date'] = $current->subDay()->toDateString();
        $this->loadTimelineData();
    }

    /**
     * Step forward by one calendar day.
     */
    public function nextDay(): void
    {
        $current = $this->resolveCurrentDateCarbon();
        $this->filters['date'] = $current->addDay()->toDateString();
        $this->loadTimelineData();
    }

    /**
     * Clear the room search input and refresh timeline rows.
     */
    public function resetRoomSearch(): void
    {
        $this->filters['search_room'] = '';
        $this->loadTimelineData();
    }

    /**
     * Native Filament 5 2x2 filter card + second control bar (Date navigation, Search Room,
     * and 4 color-coded Activity Type checkboxes).
     */
    public function form(Schema $schema): Schema
    {
        $colors = RoomMonitoringService::activityTypeColors();

        return $schema
            ->statePath('filters')
            ->columns(1)
            ->components([
                // Top 2x2 Filter Card
                Section::make()
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('unit_key')
                                    ->label(__('academic.class_data.room_monitoring.filters.unit_room'))
                                    ->options(static fn (): array => app(RoomMonitoringService::class)->getUnitFilterOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->loadTimelineData()),

                                Select::make('employee_id')
                                    ->label(__('academic.class_data.room_monitoring.filters.lecturer'))
                                    ->options(static fn (): array => app(RoomMonitoringService::class)->getEmployeeOptions())
                                    ->placeholder(__('academic.class_data.room_monitoring.placeholders.lecturer'))
                                    ->searchable()
                                    ->native(false)
                                    ->nullable()
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->loadTimelineData()),

                                TextInput::make('min_capacity')
                                    ->label(__('academic.class_data.room_monitoring.filters.min_capacity'))
                                    ->placeholder(__('academic.class_data.room_monitoring.placeholders.min_capacity'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->nullable()
                                    ->live(debounce: 300)
                                    ->afterStateUpdated(fn () => $this->loadTimelineData()),

                                Select::make('room_status')
                                    ->label(__('academic.class_data.room_monitoring.filters.room_status'))
                                    ->options(static fn (): array => RoomMonitoringService::roomStatusOptions())
                                    ->selectablePlaceholder(false)
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->loadTimelineData()),
                            ]),
                    ]),

                // Second Control Bar: Date navigation, Room Search + Reset, and Activity Types
                Section::make()
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'xl' => 12])
                            ->schema([
                                DatePicker::make('date')
                                    ->label(__('academic.class_data.room_monitoring.filters.date'))
                                    ->displayFormat('d-m-Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->live()
                                    ->prefixAction(
                                        Action::make('previousDayAction')
                                            ->icon(Heroicon::OutlinedChevronLeft)
                                            ->tooltip(__('academic.class_data.room_monitoring.actions.previous_day'))
                                            ->color('gray')
                                            ->action(fn () => $this->previousDay()),
                                    )
                                    ->suffixAction(
                                        Action::make('nextDayAction')
                                            ->icon(Heroicon::OutlinedChevronRight)
                                            ->tooltip(__('academic.class_data.room_monitoring.actions.next_day'))
                                            ->color('gray')
                                            ->action(fn () => $this->nextDay()),
                                    )
                                    ->afterStateUpdated(fn () => $this->loadTimelineData())
                                    ->columnSpan(['default' => 1, 'xl' => 3]),

                                TextInput::make('search_room')
                                    ->label(__('academic.class_data.room_monitoring.filters.search_room'))
                                    ->placeholder(__('academic.class_data.room_monitoring.placeholders.search_room'))
                                    ->live(debounce: 300)
                                    ->suffixAction(
                                        Action::make('resetRoomSearchAction')
                                            ->icon(Heroicon::OutlinedArrowPath)
                                            ->tooltip(__('academic.class_data.room_monitoring.actions.reset_search'))
                                            ->color('gray')
                                            ->action(fn () => $this->resetRoomSearch()),
                                    )
                                    ->afterStateUpdated(fn () => $this->loadTimelineData())
                                    ->columnSpan(['default' => 1, 'xl' => 4]),

                                Fieldset::make(__('academic.class_data.room_monitoring.filters.activity_types'))
                                    ->columns(['default' => 2, 'sm' => 2])
                                    ->schema([
                                        Checkbox::make('show_lecture')
                                            ->label(self::makeColoredCheckboxLabel(
                                                __('academic.class_data.room_monitoring.activity_types.lecture'),
                                                $colors[RoomMonitoringService::TYPE_LECTURE],
                                            ))
                                            ->default(true)
                                            ->live()
                                            ->extraAttributes(['style' => 'accent-color: '.$colors[RoomMonitoringService::TYPE_LECTURE].';'])
                                            ->afterStateUpdated(fn () => $this->loadTimelineData()),

                                        Checkbox::make('show_class_exam')
                                            ->label(self::makeColoredCheckboxLabel(
                                                __('academic.class_data.room_monitoring.activity_types.class_exam'),
                                                $colors[RoomMonitoringService::TYPE_CLASS_EXAM],
                                            ))
                                            ->default(true)
                                            ->live()
                                            ->extraAttributes(['style' => 'accent-color: '.$colors[RoomMonitoringService::TYPE_CLASS_EXAM].';'])
                                            ->afterStateUpdated(fn () => $this->loadTimelineData()),

                                        Checkbox::make('show_thesis_exam')
                                            ->label(self::makeColoredCheckboxLabel(
                                                __('academic.class_data.room_monitoring.activity_types.thesis_exam'),
                                                $colors[RoomMonitoringService::TYPE_THESIS_EXAM],
                                            ))
                                            ->default(true)
                                            ->live()
                                            ->extraAttributes(['style' => 'accent-color: '.$colors[RoomMonitoringService::TYPE_THESIS_EXAM].';'])
                                            ->afterStateUpdated(fn () => $this->loadTimelineData()),

                                        Checkbox::make('show_proposal_exam')
                                            ->label(self::makeColoredCheckboxLabel(
                                                __('academic.class_data.room_monitoring.activity_types.proposal_exam'),
                                                $colors[RoomMonitoringService::TYPE_PROPOSAL_EXAM],
                                            ))
                                            ->default(true)
                                            ->live()
                                            ->extraAttributes(['style' => 'accent-color: '.$colors[RoomMonitoringService::TYPE_PROPOSAL_EXAM].';'])
                                            ->afterStateUpdated(fn () => $this->loadTimelineData()),
                                    ])
                                    ->columnSpan(['default' => 1, 'xl' => 5]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Rebuild logic-free timeline data from the active filter selections.
     */
    private function loadTimelineData(): void
    {
        $activityTypes = [];

        if ((bool) ($this->filters['show_lecture'] ?? true)) {
            $activityTypes[] = RoomMonitoringService::TYPE_LECTURE;
        }
        if ((bool) ($this->filters['show_class_exam'] ?? true)) {
            $activityTypes[] = RoomMonitoringService::TYPE_CLASS_EXAM;
        }
        if ((bool) ($this->filters['show_thesis_exam'] ?? true)) {
            $activityTypes[] = RoomMonitoringService::TYPE_THESIS_EXAM;
        }
        if ((bool) ($this->filters['show_proposal_exam'] ?? true)) {
            $activityTypes[] = RoomMonitoringService::TYPE_PROPOSAL_EXAM;
        }

        $this->timeline = app(RoomMonitoringService::class)->buildMonitoringTimeline([
            'unit_key' => $this->filters['unit_key'] ?? null,
            'employee_id' => $this->filters['employee_id'] ?? null,
            'min_capacity' => $this->filters['min_capacity'] ?? null,
            'room_status' => $this->filters['room_status'] ?? '',
            'date' => $this->filters['date'] ?? null,
            'search_room' => $this->filters['search_room'] ?? '',
            'activity_types' => $activityTypes,
        ]);
    }

    /**
     * Parse the currently selected date into a Carbon instance in app timezone.
     */
    private function resolveCurrentDateCarbon(): Carbon
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $raw = $this->filters['date'] ?? null;

        if (is_string($raw) && trim($raw) !== '') {
            return Carbon::parse(trim($raw), $timezone);
        }

        return Carbon::now($timezone);
    }

    /**
     * Build a safe HTML label with a color-coded swatch dot for native Checkbox controls.
     */
    private static function makeColoredCheckboxLabel(string $label, string $color): HtmlString
    {
        return new HtmlString(sprintf(
            '<span style="display: inline-flex; align-items: center; gap: 0.4rem;"><span style="display: inline-block; width: 0.65rem; height: 0.65rem; border-radius: 0.18rem; background-color: %s; flex-shrink: 0;"></span><span>%s</span></span>',
            e($color),
            e($label),
        ));
    }
}
