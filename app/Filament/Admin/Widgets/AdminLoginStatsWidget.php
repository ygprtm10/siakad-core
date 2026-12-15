<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\UserRole;
use App\Models\Gate\AdminLoginLog;
use Carbon\CarbonInterface;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * Native Filament 5 dashboard stats widget displaying daily and 30-day student
 * and lecturer login metrics queried from admin_login_logs.
 */
class AdminLoginStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    /**
     * Build the four login activity stat cards for students and lecturers.
     *
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $thirtyDaysStart = now()->subDays(29)->startOfDay();

        $studentsToday = $this->countDistinctUsersByRole(UserRole::Student->value, $todayStart, $todayEnd);
        $studentsLast30Days = $this->countDistinctUsersByRole(UserRole::Student->value, $thirtyDaysStart, $todayEnd);
        $lecturersToday = $this->countDistinctUsersByRole(UserRole::Lecturer->value, $todayStart, $todayEnd);
        $lecturersLast30Days = $this->countDistinctUsersByRole(UserRole::Lecturer->value, $thirtyDaysStart, $todayEnd);

        return [
            Stat::make(__('gate.admin_dashboard.stats.students_today'), number_format($studentsToday))
                ->description(__('gate.admin_dashboard.stats.today_description'))
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->color('info'),
            Stat::make(__('gate.admin_dashboard.stats.students_30_days'), number_format($studentsLast30Days))
                ->description(__('gate.admin_dashboard.stats.last_30_days_description'))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make(__('gate.admin_dashboard.stats.lecturers_today'), number_format($lecturersToday))
                ->description(__('gate.admin_dashboard.stats.today_description'))
                ->descriptionIcon(Heroicon::OutlinedUserCircle)
                ->color('success'),
            Stat::make(__('gate.admin_dashboard.stats.lecturers_30_days'), number_format($lecturersLast30Days))
                ->description(__('gate.admin_dashboard.stats.last_30_days_description'))
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->color('warning'),
        ];
    }

    /**
     * Count distinct users with the given role who logged in within the specified window.
     */
    protected function countDistinctUsersByRole(
        string $roleName,
        CarbonInterface $from,
        CarbonInterface $until,
    ): int {
        return AdminLoginLog::query()
            ->where('activity', 'login')
            ->whereNotNull('user_id')
            ->whereBetween('logged_at', [$from, $until])
            ->whereHas(
                'user.roles',
                static fn (Builder $roleQuery): Builder => $roleQuery->where('name', $roleName),
            )
            ->distinct('user_id')
            ->count('user_id');
    }
}
