<?php

namespace App\Services\Gate;

use App\Enums\UserRole;
use App\Models\Gate\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Handles secure Administrator Login As user lookup, session impersonation,
 * target panel routing, and restoration of the original admin session.
 */
class AdminImpersonationService
{
    public const SESSION_KEY = 'admin_impersonator_id';

    /**
     * Build the base Eloquent query for active, non-expired users that have at least one assigned role.
     *
     * @return Builder<User>
     */
    public function eligibleUsersQuery(?int $excludeUserId = null): Builder
    {
        $query = User::query()
            ->with('roles')
            ->where('is_active', true)
            ->where(static function (Builder $expiryQuery): void {
                $expiryQuery
                    ->whereNull('expired_at')
                    ->orWhereDate('expired_at', '>=', today());
            })
            ->whereHas('roles');

        if ($excludeUserId !== null) {
            $query->whereKeyNot($excludeUserId);
        }

        return $query->orderBy('name')->orderBy('username');
    }

    /**
     * Return initial select options of eligible active users with roles.
     *
     * @return array<int, string>
     */
    public function getInitialOptions(?int $excludeUserId = null, int $limit = 30): array
    {
        return $this->eligibleUsersQuery($excludeUserId)
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                $user->getKey() => $this->formatOptionLabel($user),
            ])
            ->all();
    }

    /**
     * Search eligible active users with roles by username, name, email, or role name.
     *
     * @return array<int, string>
     */
    public function searchUsers(string $search, ?int $excludeUserId = null, int $limit = 20): array
    {
        $term = trim($search);

        if ($term === '') {
            return $this->getInitialOptions($excludeUserId, $limit);
        }

        $like = '%'.$term.'%';

        return $this->eligibleUsersQuery($excludeUserId)
            ->where(static function (Builder $searchQuery) use ($like): void {
                $searchQuery
                    ->where('username', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhereHas('roles', static function (Builder $roleQuery) use ($like): void {
                        $roleQuery
                            ->where('name', 'like', $like)
                            ->orWhere('display_name', 'like', $like);
                    });
            })
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                $user->getKey() => $this->formatOptionLabel($user),
            ])
            ->all();
    }

    /**
     * Format a single eligible user option label for the Select component.
     */
    public function getOptionLabel(int|string|null $userId): ?string
    {
        if (blank($userId)) {
            return null;
        }

        $user = $this->eligibleUsersQuery()->find((int) $userId);

        if (! $user instanceof User) {
            return null;
        }

        return $this->formatOptionLabel($user);
    }

    /**
     * Format an eligible user as "{username} - {name} ({role})".
     */
    public function formatOptionLabel(User $user): string
    {
        $username = filled($user->username)
            ? (string) $user->username
            : (string) $user->email;

        $roleLabels = $user->roles
            ->map(static function ($role): string {
                if ($role instanceof Role) {
                    return $role->display_label;
                }

                return filled($role->display_name ?? null)
                    ? (string) $role->display_name
                    : (string) $role->name;
            })
            ->filter()
            ->implode(', ');

        return sprintf('%s - %s (%s)', $username, (string) $user->name, $roleLabels);
    }

    /**
     * Start impersonating the target user, storing admin_impersonator_id in session,
     * and return the destination URL for the target user's appropriate panel.
     *
     * @throws AuthorizationException
     */
    public function impersonateUser(User $impersonator, User $target): string
    {
        if (! $impersonator->is_active || $impersonator->isExpired() || ! $impersonator->hasRole(UserRole::SuperAdmin->value)) {
            throw new AuthorizationException(__('gate.admin_login_as.errors.unauthorized'));
        }

        if ($target->getKey() === $impersonator->getKey()) {
            throw new AuthorizationException(__('gate.admin_login_as.errors.cannot_impersonate_self'));
        }

        if (! $target->is_active || $target->isExpired() || ! $target->roles()->exists()) {
            throw new AuthorizationException(__('gate.admin_login_as.errors.ineligible_target'));
        }

        $guardName = (string) config('auth.defaults.guard', 'web');
        $session = session();

        $session->put(self::SESSION_KEY, $impersonator->getKey());
        $session->forget($this->passwordHashSessionKeys($guardName));

        Auth::guard($guardName)->login($target);

        activity('gate')
            ->causedBy($impersonator)
            ->performedOn($target)
            ->event('impersonate_enter')
            ->withProperties([
                'impersonator_id' => $impersonator->getKey(),
                'impersonated_id' => $target->getKey(),
                'source' => 'admin_login_as',
            ])
            ->log('Started Admin Login As user impersonation');

        return url($this->resolveTargetPanelPath($target));
    }

    /**
     * Leave the active Admin Login As impersonation session and restore the original admin user.
     */
    public function leaveImpersonation(): ?User
    {
        $session = session();
        $impersonatorId = $session->get(self::SESSION_KEY);

        if (blank($impersonatorId)) {
            return null;
        }

        $impersonator = User::query()->find((int) $impersonatorId);

        if (
            ! $impersonator instanceof User
            || ! $impersonator->is_active
            || $impersonator->isExpired()
            || ! $impersonator->hasRole(UserRole::SuperAdmin->value)
        ) {
            $session->forget(self::SESSION_KEY);

            return null;
        }

        $guardName = (string) config('auth.defaults.guard', 'web');
        $impersonatedUser = Auth::guard($guardName)->user();

        $session->forget([
            self::SESSION_KEY,
            ...$this->passwordHashSessionKeys($guardName),
        ]);

        Auth::guard($guardName)->login($impersonator);

        $logger = activity('gate')
            ->causedBy($impersonator)
            ->event('impersonate_leave')
            ->withProperties([
                'impersonator_id' => $impersonator->getKey(),
                'impersonated_id' => $impersonatedUser instanceof User ? $impersonatedUser->getKey() : null,
                'source' => 'admin_login_as',
            ]);

        if ($impersonatedUser instanceof User) {
            $logger->performedOn($impersonatedUser);
        }

        $logger->log('Ended Admin Login As user impersonation');

        return $impersonator;
    }

    /**
     * Determine whether an Admin Login As impersonation session is currently active.
     */
    public function isImpersonating(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    /**
     * Resolve the target user's primary panel destination path.
     */
    public function resolveTargetPanelPath(User $target): string
    {
        return $target->getPrimaryPanelPath();
    }

    /**
     * Collect Laravel AuthenticateSession password hash keys that must be cleared on user switch.
     *
     * @return list<string>
     */
    protected function passwordHashSessionKeys(string $guardName): array
    {
        $defaultGuard = (string) config('auth.defaults.guard', 'web');

        return array_values(array_unique([
            'password_hash_'.$guardName,
            'password_hash_'.$defaultGuard,
        ]));
    }
}
