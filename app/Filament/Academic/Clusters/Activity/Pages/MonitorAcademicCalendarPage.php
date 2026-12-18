<?php

namespace App\Filament\Academic\Clusters\Activity\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Clusters\ActivityCluster;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\AcademicCalendarGridService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Native Filament 5 monthly visual academic calendar monitoring page under
 * SIM Akademik (/academic) Portal > Kegiatan > Monitoring Kalender Akad. (data-monitorkalender).
 */
class MonitorAcademicCalendarPage extends Page
{
    protected static ?string $cluster = ActivityCluster::class;

    protected static ?string $slug = 'data-monitorkalender';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.academic.pages.monitor-academic-calendar';

    public ?int $selectedPeriodId = null;

    public int $selectedMonth = 1;

    public int $selectedYear = 2026;

    /**
     * Currently inspected calendar event payload for the native Filament detail modal.
     *
     * @var array<string, mixed>|null
     */
    public ?array $selectedEvent = null;

    public static function getNavigationLabel(): string
    {
        return __('academic.activities.monitor.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.activities.monitor.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                $user->hasAnyRole(UserRole::academicStaffRoles())
                || $user->can('ViewAny:RefAcademicCalendar')
            );
    }

    public function mount(): void
    {
        $service = app(AcademicCalendarGridService::class);

        $this->selectedPeriodId = $service->resolveDefaultPeriodId();
        $period = $this->selectedPeriodId !== null
            ? AcademicPeriod::query()->find($this->selectedPeriodId)
            : null;

        $anchor = $service->resolvePeriodStartYearAndMonth($period);
        $this->selectedYear = $anchor['year'];
        $this->selectedMonth = (int) now()->month;
    }

    /**
     * When the selected academic period changes, align the displayed year and month
     * to the chosen period's start year/month.
     */
    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selectedPeriodId = filled($value) ? (int) $value : null;

        $period = $this->selectedPeriodId !== null
            ? AcademicPeriod::query()->find($this->selectedPeriodId)
            : null;

        $anchor = app(AcademicCalendarGridService::class)->resolvePeriodStartYearAndMonth($period);
        $this->selectedYear = $anchor['year'];
        $this->selectedMonth = $anchor['month'];
        $this->selectedEvent = null;
    }

    /**
     * Clamp selected month into valid 1..12 bounds.
     */
    public function updatedSelectedMonth(mixed $value): void
    {
        $this->selectedMonth = max(1, min(12, (int) $value));
    }

    /**
     * Navigate to the previous calendar month.
     */
    public function previousMonth(): void
    {
        if ($this->selectedMonth <= 1) {
            $this->selectedMonth = 12;
            $this->selectedYear--;
        } else {
            $this->selectedMonth--;
        }
    }

    /**
     * Navigate to the next calendar month.
     */
    public function nextMonth(): void
    {
        if ($this->selectedMonth >= 12) {
            $this->selectedMonth = 1;
            $this->selectedYear++;
        } else {
            $this->selectedMonth++;
        }
    }

    /**
     * Open the native Filament detail modal for the clicked calendar event bar.
     */
    public function openEventDetail(int $calendarId): void
    {
        $detail = app(AcademicCalendarGridService::class)->buildEventDetail($calendarId);

        if ($detail === null) {
            return;
        }

        $this->selectedEvent = $detail;
        $this->dispatch('open-modal', id: 'calendar-event-detail-modal');
    }

    /**
     * Close the native Filament detail modal.
     */
    public function closeEventDetail(): void
    {
        $this->dispatch('close-modal', id: 'calendar-event-detail-modal');
    }

    /**
     * Selectable academic period options ordered by code descending.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function periodOptions(): array
    {
        return app(AcademicCalendarGridService::class)->periodOptions();
    }

    /**
     * Selectable localized month options (1..12).
     *
     * @return array<int, string>
     */
    #[Computed]
    public function monthOptions(): array
    {
        return app(AcademicCalendarGridService::class)->monthOptions();
    }

    /**
     * Pre-computed monthly calendar grid and multi-day bar lanes.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function calendarGrid(): array
    {
        return app(AcademicCalendarGridService::class)->buildMonthGrid(
            $this->selectedPeriodId,
            $this->selectedYear,
            $this->selectedMonth,
        );
    }
}
