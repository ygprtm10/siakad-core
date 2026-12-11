<?php

namespace App\Filament\Gate\Pages;

use App\Models\User;
use App\Services\Gate\ModuleLauncherService;
use Filament\Pages\Dashboard;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Native Filament dashboard page on the Gate panel presenting role-filtered
 * application module cards, user welcome context, and assigned unit scopes.
 */
class GateDashboard extends Dashboard
{
    protected static string $routePath = '/';

    protected string $view = 'filament.gate.pages.gate-dashboard';

    #[Unexposed]
    public function getTitle(): string|Htmlable
    {
        return __('gate.launcher.title');
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        return __('gate.launcher.heading', [
            'name' => $this->currentUserName,
        ]);
    }

    #[Unexposed]
    public function getSubheading(): string|Htmlable|null
    {
        return __('gate.launcher.subheading');
    }

    /**
     * Get the authenticated user's display name.
     */
    #[Computed]
    public function currentUserName(): string
    {
        $user = $this->resolveAuthenticatedUser();

        return $user?->name ?? '';
    }

    /**
     * Get the authenticated user's primary login identifier (username / email).
     */
    #[Computed]
    public function currentUserIdentifier(): string
    {
        $user = $this->resolveAuthenticatedUser();

        if ($user === null) {
            return '';
        }

        $parts = array_values(array_filter([
            $user->username,
            $user->email,
        ]));

        return implode(' • ', $parts);
    }

    /**
     * Get role-filtered module cards resolved by ModuleLauncherService.
     *
     * @return list<array{
     *     key: string,
     *     panel: string,
     *     title: string,
     *     description: string,
     *     badge: string,
     *     color: string,
     *     icon: Heroicon,
     *     url: string,
     * }>
     */
    #[Computed]
    public function modules(): array
    {
        $user = $this->resolveAuthenticatedUser();

        if ($user === null) {
            return [];
        }

        return app(ModuleLauncherService::class)->getModulesForUser($user);
    }

    /**
     * Get localized role badges for the authenticated user.
     *
     * @return list<array{label: string, color: string}>
     */
    #[Computed]
    public function roleBadges(): array
    {
        $user = $this->resolveAuthenticatedUser();

        if ($user === null) {
            return [];
        }

        return app(ModuleLauncherService::class)->getRoleBadgesForUser($user);
    }

    /**
     * Get assigned unit scope badges for the authenticated user.
     *
     * @return list<array{label: string, color: string}>
     */
    #[Computed]
    public function unitScopeBadges(): array
    {
        $user = $this->resolveAuthenticatedUser();

        if ($user === null) {
            return [];
        }

        return app(ModuleLauncherService::class)->getUnitScopeBadgesForUser($user);
    }

    /**
     * Get the active academic period name for header context.
     */
    #[Computed]
    public function activePeriodLabel(): ?string
    {
        return app(ModuleLauncherService::class)->getActivePeriodLabel();
    }

    /**
     * Resolve the currently authenticated User model, if present.
     */
    protected function resolveAuthenticatedUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
