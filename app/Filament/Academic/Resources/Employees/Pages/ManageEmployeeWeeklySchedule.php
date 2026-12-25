<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureSession;
use App\Services\Academic\EmployeeScheduleService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Throwable;

/**
 * Left sub-navigation page "Jadwal Minggu Ini" (list-jadwalajar) for EmployeeResource,
 * rendering a 100% native Filament 5 Table grouped by lecture session date.
 *
 * TODO (Perkuliahan module): Add a row View action redirecting to
 * Beranda > Perkuliahan > Data Kelas > Kelas Kuliah > Jadwal Perkuliahan > Data Jadwal
 * (specific LectureSession detail page) once the Perkuliahan module is implemented.
 */
class ManageEmployeeWeeklySchedule extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = EmployeeResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.academic.pages.employees.weekly-schedule';

    #[Url(as: 'week')]
    public ?string $weekStart = null;

    public static function getNavigationLabel(): string
    {
        return __('academic.employees.sub_navigation.weekly_schedule');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.weekly_schedule');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.employees.sub_navigation.weekly_schedule');
    }

    /**
     * Authorize access using the parent EmployeeResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Employee) {
            return false;
        }

        return EmployeeResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if (blank($this->weekStart)) {
            $this->weekStart = now()->startOfWeek(Carbon::MONDAY)->toDateString();
        }
    }

    /**
     * Navigate to the previous 7-day Monday-Sunday week window.
     */
    public function previousWeek(): void
    {
        $this->weekStart = $this->resolveWeekStartDate()->subWeek()->toDateString();
        $this->resetTable();
    }

    /**
     * Jump back to the current calendar week (Monday-Sunday).
     */
    public function currentWeek(): void
    {
        $this->weekStart = now()->startOfWeek(Carbon::MONDAY)->toDateString();
        $this->resetTable();
    }

    /**
     * Navigate to the next 7-day Monday-Sunday week window.
     */
    public function nextWeek(): void
    {
        $this->weekStart = $this->resolveWeekStartDate()->addWeek()->toDateString();
        $this->resetTable();
    }

    /**
     * Native Filament 5 Table grouped by session_date for the selected Monday-Sunday week window.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->weeklySessionsQuery())
            ->defaultSort('session_date', 'asc')
            ->paginated(false)
            ->groups([
                Group::make('session_date')
                    ->date()
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(static fn (LectureSession $record): string => $record->formatted_full_day_date),
            ])
            ->defaultGroup('session_date')
            ->groupingSettingsHidden()
            ->columns([
                TextColumn::make('start_time')
                    ->label(__('academic.employees.schedule.columns.start'))
                    ->state(static fn (LectureSession $record): string => $record->start_time_formatted)
                    ->alignCenter(),
                TextColumn::make('end_time')
                    ->label(__('academic.employees.schedule.columns.end'))
                    ->state(static fn (LectureSession $record): string => $record->end_time_formatted)
                    ->alignCenter(),
                TextColumn::make('session_type')
                    ->label(__('academic.employees.schedule.columns.type'))
                    ->alignCenter(),
                TextColumn::make('teachingSchedule.course_code')
                    ->label(__('academic.employees.schedule.columns.course_class_full'))
                    ->state(static fn (LectureSession $record): string => $record->course_class_label)
                    ->wrap(),
                TextColumn::make('topic')
                    ->label(__('academic.employees.schedule.columns.topic'))
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('room_name')
                    ->label(__('academic.employees.schedule.columns.room'))
                    ->state(static fn (LectureSession $record): string => $record->resolved_print_room_name)
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('academic.employees.schedule.columns.status'))
                    ->state(static fn (LectureSession $record): string => $record->status_label)
                    ->badge()
                    ->color(static fn (LectureSession $record): string => $record->status_color)
                    ->alignCenter(),
            ])
            ->emptyStateHeading(__('academic.employees.weekly_schedule.empty_week'))
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.employees.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => EmployeeResource::getUrl('index')),

            Action::make('previousWeek')
                ->label(__('academic.employees.actions.previous_week'))
                ->icon(Heroicon::OutlinedChevronLeft)
                ->color('gray')
                ->action(fn () => $this->previousWeek()),

            Action::make('currentWeek')
                ->label(__('academic.employees.actions.this_week'))
                ->icon(Heroicon::OutlinedCalendar)
                ->color('gray')
                ->action(fn () => $this->currentWeek()),

            Action::make('nextWeek')
                ->label(__('academic.employees.actions.next_week'))
                ->icon(Heroicon::OutlinedChevronRight)
                ->iconPosition('after')
                ->color('gray')
                ->action(fn () => $this->nextWeek()),
        ];
    }

    /**
     * Provide pre-formatted view data so the Blade template remains 100% free of @php blocks.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var Employee $employee */
        $employee = $this->getRecord();
        $monday = $this->resolveWeekStartDate();
        $sunday = $monday->copy()->endOfWeek(Carbon::SUNDAY);
        $sessionCount = $this->weeklySessionsQuery()->count();

        return [
            'summaryStrip' => EmployeeResource::buildCompactSummaryStripData($employee),
            'weekRangeLabel' => app(EmployeeScheduleService::class)->formatWeekRangeLabel($monday, $sunday),
            'labels' => [
                'week_period' => __('academic.employees.weekly_schedule.week_period'),
                'sessions_count' => __('academic.employees.weekly_schedule.sessions_count', [
                    'count' => $sessionCount,
                ]),
            ],
        ];
    }

    /**
     * Build the base weekly LectureSession query scoped to the employee and active Monday-Sunday window.
     *
     * @return Builder<LectureSession>
     */
    private function weeklySessionsQuery(): Builder
    {
        $monday = $this->resolveWeekStartDate();
        $sunday = $monday->copy()->endOfWeek(Carbon::SUNDAY);

        return LectureSession::query()
            ->with(['teachingSchedule'])
            ->where('employee_id', $this->getRecord()->getKey())
            ->whereBetween('session_date', [$monday->toDateString(), $sunday->toDateString()])
            ->orderBy('session_date')
            ->orderBy('start_time');
    }

    /**
     * Parse the live weekStart date parameter safely, defaulting to the current Monday.
     */
    private function resolveWeekStartDate(): Carbon
    {
        if (filled($this->weekStart)) {
            try {
                return Carbon::parse((string) $this->weekStart)->startOfWeek(Carbon::MONDAY);
            } catch (Throwable) {
                // Fall back to current Monday when query parameter is malformed.
            }
        }

        return now()->startOfWeek(Carbon::MONDAY);
    }
}
