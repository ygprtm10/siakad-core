<?php

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

/**
 * Application Administration dashboard widget summarizing user governance,
 * role counts, recent logins, and audit activity volume.
 */
class SystemSummaryStatsWidget extends StatsOverviewWidget
{
    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $totalUsers = User::query()->count();
        $activeUsers = User::query()->where('is_active', true)->count();
        $recentLogins = User::query()
            ->whereNotNull('last_login_at')
            ->where('last_login_at', '>=', now()->subDays(7))
            ->count();
        $rolesCount = Role::query()->count();
        $recentActivities = Activity::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        return [
            Stat::make(__('gate.admin_dashboard.total_users'), (string) $totalUsers)
                ->description(__('gate.admin_dashboard.active_users_count', ['count' => $activeUsers]))
                ->color('primary'),
            Stat::make(__('gate.admin_dashboard.recent_logins'), (string) $recentLogins)
                ->description(__('gate.admin_dashboard.last_7_days'))
                ->color('success'),
            Stat::make(__('gate.admin_dashboard.roles_count'), (string) $rolesCount)
                ->description(__('gate.admin_dashboard.configured_roles'))
                ->color('info'),
            Stat::make(__('gate.admin_dashboard.recent_activities'), (string) $recentActivities)
                ->description(__('gate.admin_dashboard.last_7_days'))
                ->color('warning'),
        ];
    }
}

