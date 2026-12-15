<?php

namespace App\Models\Gate;

use App\Enums\AdminLevel;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Extended Spatie Role model supporting SEVIMA role metadata (code, display name,
 * admin level, live chat flag, system protection) and panel menu permission records.
 *
 * @property string|null $code
 * @property string|null $display_name
 * @property AdminLevel|string $admin_level
 * @property bool $has_live_chat
 * @property bool $is_system
 */
class Role extends SpatieRole
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'admin_level' => AdminLevel::class,
            'has_live_chat' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    /**
     * Register model lifecycle hooks to guarantee valid Spatie role name and guard defaults.
     */
    protected static function booted(): void
    {
        static::creating(static function (self $role): void {
            if (blank($role->guard_name)) {
                $role->guard_name = 'web';
            }

            if (blank($role->name)) {
                $role->name = self::generateUniqueSlug(
                    (string) ($role->code ?: $role->display_name ?: 'role'),
                    $role->guard_name,
                );
            }

            if (blank($role->admin_level)) {
                $role->admin_level = AdminLevel::NonAdmin->value;
            }
        });
    }

    /**
     * Generate a unique normalized Spatie role slug from the given source text.
     */
    public static function generateUniqueSlug(string $source, string $guardName = 'web', ?int $ignoreId = null): string
    {
        $base = Str::of($source)->lower()->slug('_')->toString();

        if ($base === '') {
            $base = 'role';
        }

        $candidate = $base;
        $suffix = 1;

        while (self::query()
            ->where('name', $candidate)
            ->where('guard_name', $guardName)
            ->when($ignoreId !== null, static fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $candidate = sprintf('%s_%d', $base, $suffix++);
        }

        return $candidate;
    }

    /**
     * Determine whether this role is a protected system role that cannot be deleted.
     */
    public function isProtectedSystemRole(): bool
    {
        return (bool) $this->is_system || $this->name === UserRole::SuperAdmin->value;
    }

    /**
     * Get the human-friendly role display name with fallback to the Spatie role slug.
     */
    public function getDisplayLabelAttribute(): string
    {
        return filled($this->display_name) ? (string) $this->display_name : (string) $this->name;
    }

    /**
     * Get the localized label of this role's administrative tier.
     */
    public function getAdminLevelLabelAttribute(): string
    {
        $level = $this->admin_level instanceof AdminLevel
            ? $this->admin_level
            : AdminLevel::tryFrom((string) $this->admin_level);

        return $level?->getLabel() ?? AdminLevel::NonAdmin->getLabel();
    }

    /**
     * Get all per-panel menu permission rows associated with this role.
     *
     * @return HasMany<RoleMenuPermission, $this>
     */
    public function menuPermissions(): HasMany
    {
        return $this->hasMany(RoleMenuPermission::class, 'role_id');
    }
}
