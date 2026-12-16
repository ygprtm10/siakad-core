<?php

namespace App\Services\Gate;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\AcademicAdvisoryPage;
use App\Filament\Academic\Pages\BulkAttendanceBapPage;
use App\Filament\Academic\Pages\ClassGridGradingPage;
use App\Filament\Academic\Pages\ThesisSupervisionPage;
use App\Models\Gate\Role;
use App\Models\Gate\RoleMenuPermission;
use App\Models\User;
use BackedEnum;
use Filament\Auth\Pages\Login as FilamentLoginPage;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard as BaseFilamentDashboard;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Dynamically discovers Filament panel navigation groups, resources, and pages,
 * merges persisted role_menu_permissions state, and synchronizes Spatie permissions.
 */
class RoleMenuAccessService
{
    /**
     * Supported granular permission abilities in the SEVIMA access matrix.
     *
     * @var array<string, string>
     */
    public const ABILITY_COLUMNS = [
        'read' => 'can_read',
        'insert' => 'can_insert',
        'update' => 'can_update',
        'delete' => 'can_delete',
        'validate' => 'can_validate',
        'other' => 'can_other',
    ];

    /**
     * Get the ordered application/panel selector options matching SEVIMA modules.
     *
     * @return array<string, string>
     */
    public function getApplicationOptions(): array
    {
        return [
            'admin' => __('gate.access_matrix.applications.admin'),
            'academic' => __('gate.access_matrix.applications.academic'),
            'finance' => __('gate.access_matrix.applications.finance'),
            'admission' => __('gate.access_matrix.applications.admission'),
            'bridgefeeder' => __('gate.access_matrix.applications.bridgefeeder'),
            'lecturer' => __('gate.access_matrix.applications.lecturer'),
            'student' => __('gate.access_matrix.applications.student'),
            'spmbfront' => __('gate.access_matrix.applications.spmbfront'),
            'gate' => __('gate.access_matrix.applications.gate'),
        ];
    }

    /**
     * Resolve the underlying Filament Panel instance for a logical application key.
     */
    public function resolveFilamentPanel(string $panelId): ?Panel
    {
        $targetPanelId = match ($panelId) {
            'admission' => 'spmb',
            'lecturer' => 'academic',
            default => $panelId,
        };

        $panels = Filament::getPanels();

        return $panels[$targetPanelId] ?? null;
    }

    /**
     * Discover ordered navigation groups and child resource/page menu items for a panel.
     *
     * @return list<array{
     *     menu_key: string,
     *     menu_group: string|null,
     *     menu_label: string,
     *     is_group_header: bool,
     *     entity_type: string,
     *     entity_class: string|null,
     *     model_subject: string|null,
     *     page_subject: string|null
     * }>
     */
    public function discoverPanelMenus(string $panelId): array
    {
        $panel = $this->resolveFilamentPanel($panelId);

        if (! $panel instanceof Panel) {
            return [];
        }

        $configuredGroupOrder = [];
        $groupPosition = 0;

        foreach ($panel->getNavigationGroups() as $groupKey => $groupDefinition) {
            $label = $groupDefinition instanceof NavigationGroup
                ? (string) $groupDefinition->getLabel()
                : (is_string($groupDefinition) ? $groupDefinition : (string) $groupKey);

            if ($label !== '' && ! array_key_exists($label, $configuredGroupOrder)) {
                $configuredGroupOrder[$label] = $groupPosition++;
            }
        }

        $items = [];
        $usedMenuKeys = [];

        if ($panelId !== 'lecturer') {
            foreach ($panel->getResources() as $resourceClass) {
                if (! is_subclass_of($resourceClass, Resource::class)) {
                    continue;
                }

                $clusterClass = $resourceClass::getCluster();
                $groupLabel = $clusterClass !== null
                    ? $this->normalizeNavigationLabel($clusterClass::getNavigationGroup())
                    : $this->normalizeNavigationLabel($resourceClass::getNavigationGroup());

                $itemLabel = $clusterClass !== null
                    ? sprintf('%s — %s', $clusterClass::getNavigationLabel(), $resourceClass::getNavigationLabel())
                    : $resourceClass::getNavigationLabel();

                $sort = $clusterClass !== null
                    ? (((int) ($clusterClass::getNavigationSort() ?? 999)) * 1000) + ((int) ($resourceClass::getNavigationSort() ?? 999))
                    : (int) ($resourceClass::getNavigationSort() ?? 999);

                $rawSlug = $this->resolveEntitySlug($resourceClass, $panel);
                $menuKey = $this->uniqueMenuKey($rawSlug, class_basename($resourceClass), $usedMenuKeys);

                $items[] = [
                    'menu_key' => $menuKey,
                    'menu_group' => $groupLabel,
                    'menu_label' => $itemLabel,
                    'sort' => $sort,
                    'entity_type' => 'resource',
                    'entity_class' => $resourceClass,
                    'model_subject' => class_basename($resourceClass::getModel()),
                    'page_subject' => null,
                ];
            }
        }

        $pages = $panel->getPages();
        $hasCustomDashboard = collect($pages)->contains(
            static fn (string $pageClass): bool => $pageClass !== BaseFilamentDashboard::class
                && is_subclass_of($pageClass, BaseFilamentDashboard::class),
        );

        foreach ($pages as $pageClass) {
            if (! is_subclass_of($pageClass, Page::class)) {
                continue;
            }

            if (is_subclass_of($pageClass, FilamentLoginPage::class) || str_contains($pageClass, '\\Auth\\')) {
                continue;
            }

            if ($hasCustomDashboard && $pageClass === BaseFilamentDashboard::class) {
                continue;
            }

            $isLecturerWorkspace = in_array($pageClass, [
                AcademicAdvisoryPage::class,
                BulkAttendanceBapPage::class,
                ClassGridGradingPage::class,
                ThesisSupervisionPage::class,
            ], true);

            if ($panelId === 'lecturer' && ! $isLecturerWorkspace) {
                continue;
            }

            if ($panelId === 'academic' && $isLecturerWorkspace) {
                continue;
            }

            $groupLabel = $this->normalizeNavigationLabel($pageClass::getNavigationGroup());
            $itemLabel = $pageClass::getNavigationLabel();
            $sort = (int) ($pageClass::getNavigationSort() ?? 999);
            $rawSlug = $this->resolveEntitySlug($pageClass, $panel);
            $menuKey = $this->uniqueMenuKey($rawSlug, class_basename($pageClass), $usedMenuKeys);

            $items[] = [
                'menu_key' => $menuKey,
                'menu_group' => $groupLabel,
                'menu_label' => $itemLabel,
                'sort' => $sort,
                'entity_type' => 'page',
                'entity_class' => $pageClass,
                'model_subject' => null,
                'page_subject' => class_basename($pageClass),
            ];
        }

        $ungroupedLabel = __('gate.access_matrix.ungrouped_label');
        $grouped = [];

        foreach ($items as $item) {
            $bucket = filled($item['menu_group']) ? (string) $item['menu_group'] : $ungroupedLabel;
            $grouped[$bucket][] = $item;
        }

        uksort($grouped, static function (string $left, string $right) use ($configuredGroupOrder, $ungroupedLabel): int {
            if ($left === $ungroupedLabel && $right !== $ungroupedLabel) {
                return -1;
            }

            if ($right === $ungroupedLabel && $left !== $ungroupedLabel) {
                return 1;
            }

            $leftOrder = $configuredGroupOrder[$left] ?? PHP_INT_MAX;
            $rightOrder = $configuredGroupOrder[$right] ?? PHP_INT_MAX;

            if ($leftOrder !== $rightOrder) {
                return $leftOrder <=> $rightOrder;
            }

            return strcmp($left, $right);
        });

        $rows = [];

        foreach ($grouped as $groupLabel => $groupItems) {
            usort($groupItems, static function (array $left, array $right): int {
                if ($left['sort'] !== $right['sort']) {
                    return $left['sort'] <=> $right['sort'];
                }

                return strcmp($left['menu_label'], $right['menu_label']);
            });

            $groupSlug = Str::of($groupLabel)->lower()->slug('_')->toString() ?: 'general';
            $rows[] = [
                'menu_key' => 'group:'.$groupSlug,
                'menu_group' => $groupLabel,
                'menu_label' => $groupLabel,
                'is_group_header' => true,
                'entity_type' => 'group',
                'entity_class' => null,
                'model_subject' => null,
                'page_subject' => null,
            ];

            foreach ($groupItems as $item) {
                $rows[] = [
                    'menu_key' => $item['menu_key'],
                    'menu_group' => $groupLabel,
                    'menu_label' => $item['menu_label'],
                    'is_group_header' => false,
                    'entity_type' => $item['entity_type'],
                    'entity_class' => $item['entity_class'],
                    'model_subject' => $item['model_subject'],
                    'page_subject' => $item['page_subject'],
                ];
            }
        }

        return $rows;
    }

    /**
     * Build the hydrated permission matrix rows for a given role and application panel.
     *
     * @return list<array{
     *     menu_key: string,
     *     menu_group: string|null,
     *     menu_label: string,
     *     is_group_header: bool,
     *     show_in_menu: bool,
     *     can_read: bool,
     *     can_insert: bool,
     *     can_update: bool,
     *     can_delete: bool,
     *     can_validate: bool,
     *     can_other: bool,
     *     row_all: bool
     * }>
     */
    public function buildMatrixForRole(Role $role, string $panelId): array
    {
        $discovered = $this->discoverPanelMenus($panelId);

        if ($discovered === []) {
            return [];
        }

        $savedRows = RoleMenuPermission::query()
            ->where('role_id', $role->getKey())
            ->where('panel_id', $panelId)
            ->get()
            ->keyBy('menu_key');

        $rolePermissions = $role->getPermissionNames()->flip()->all();
        $isSuperAdmin = $role->name === UserRole::SuperAdmin->value;

        $hydrated = [];

        foreach ($discovered as $item) {
            $menuKey = $item['menu_key'];
            $saved = $savedRows->get($menuKey);

            if ($item['is_group_header']) {
                $hydrated[] = [
                    'menu_key' => $menuKey,
                    'menu_group' => $item['menu_group'],
                    'menu_label' => $item['menu_label'],
                    'is_group_header' => true,
                    'show_in_menu' => $saved instanceof RoleMenuPermission ? (bool) $saved->show_in_menu : null,
                    'can_read' => false,
                    'can_insert' => false,
                    'can_update' => false,
                    'can_delete' => false,
                    'can_validate' => false,
                    'can_other' => false,
                    'row_all' => false,
                ];

                continue;
            }

            if ($saved instanceof RoleMenuPermission) {
                $canRead = (bool) $saved->can_read;
                $canInsert = (bool) $saved->can_insert;
                $canUpdate = (bool) $saved->can_update;
                $canDelete = (bool) $saved->can_delete;
                $canValidate = (bool) $saved->can_validate;
                $canOther = (bool) $saved->can_other;
                $showInMenu = (bool) $saved->show_in_menu;
            } else {
                $canRead = $this->inferInitialAbility($panelId, $item, 'read', $rolePermissions, $isSuperAdmin);
                $canInsert = $this->inferInitialAbility($panelId, $item, 'insert', $rolePermissions, $isSuperAdmin);
                $canUpdate = $this->inferInitialAbility($panelId, $item, 'update', $rolePermissions, $isSuperAdmin);
                $canDelete = $this->inferInitialAbility($panelId, $item, 'delete', $rolePermissions, $isSuperAdmin);
                $canValidate = $this->inferInitialAbility($panelId, $item, 'validate', $rolePermissions, $isSuperAdmin);
                $canOther = $this->inferInitialAbility($panelId, $item, 'other', $rolePermissions, $isSuperAdmin);
                $showInMenu = $canRead;
            }

            $hydrated[] = [
                'menu_key' => $menuKey,
                'menu_group' => $item['menu_group'],
                'menu_label' => $item['menu_label'],
                'is_group_header' => false,
                'show_in_menu' => $showInMenu,
                'can_read' => $canRead,
                'can_insert' => $canInsert,
                'can_update' => $canUpdate,
                'can_delete' => $canDelete,
                'can_validate' => $canValidate,
                'can_other' => $canOther,
                'row_all' => $canRead && $canInsert && $canUpdate && $canDelete && $canValidate && $canOther,
            ];
        }

        // Fill unsaved group header show_in_menu flags from whether any child item in that group can_read.
        $groupVisibility = [];

        foreach ($hydrated as $row) {
            if (! $row['is_group_header'] && $row['can_read']) {
                $groupVisibility[(string) $row['menu_group']] = true;
            }
        }

        foreach ($hydrated as $index => $row) {
            if ($row['is_group_header'] && $row['show_in_menu'] === null) {
                $hydrated[$index]['show_in_menu'] = $groupVisibility[(string) $row['menu_group']] ?? false;
            }
        }

        return $hydrated;
    }

    /**
     * Get the ordered list of discovered menu keys for a panel.
     *
     * @return list<string>
     */
    public function getOrderedMenuKeys(string $panelId): array
    {
        return array_values(array_map(
            static fn (array $row): string => $row['menu_key'],
            $this->discoverPanelMenus($panelId),
        ));
    }

    /**
     * Ensure role_menu_permissions rows exist and stay synchronized with discovered panel menus
     * for the given (role, panel) pair without overwriting saved permission flags.
     */
    public function ensureMatrixRowsForRole(Role $role, string $panelId): void
    {
        $hydrated = $this->buildMatrixForRole($role, $panelId);

        if ($hydrated === []) {
            return;
        }

        $discoveredKeys = array_values(array_map(
            static fn (array $row): string => $row['menu_key'],
            $hydrated,
        ));

        DB::transaction(static function () use ($role, $panelId, $hydrated, $discoveredKeys): void {
            RoleMenuPermission::query()
                ->where('role_id', $role->getKey())
                ->where('panel_id', $panelId)
                ->whereNotIn('menu_key', $discoveredKeys)
                ->delete();

            $existing = RoleMenuPermission::query()
                ->where('role_id', $role->getKey())
                ->where('panel_id', $panelId)
                ->get()
                ->keyBy('menu_key');

            foreach ($hydrated as $row) {
                $record = $existing->get($row['menu_key']);

                if ($record instanceof RoleMenuPermission) {
                    $needsMetadataSync = $record->menu_group !== $row['menu_group']
                        || $record->menu_label !== $row['menu_label']
                        || (bool) $record->is_group_header !== (bool) $row['is_group_header'];

                    if ($needsMetadataSync) {
                        $record->forceFill([
                            'menu_group' => $row['menu_group'],
                            'menu_label' => $row['menu_label'],
                            'is_group_header' => (bool) $row['is_group_header'],
                        ])->save();
                    }

                    continue;
                }

                RoleMenuPermission::query()->create([
                    'role_id' => $role->getKey(),
                    'panel_id' => $panelId,
                    'menu_group' => $row['menu_group'],
                    'menu_key' => $row['menu_key'],
                    'menu_label' => $row['menu_label'],
                    'is_group_header' => (bool) $row['is_group_header'],
                    'show_in_menu' => (bool) $row['show_in_menu'],
                    'can_read' => (bool) $row['can_read'],
                    'can_insert' => (bool) $row['can_insert'],
                    'can_update' => (bool) $row['can_update'],
                    'can_delete' => (bool) $row['can_delete'],
                    'can_validate' => (bool) $row['can_validate'],
                    'can_other' => (bool) $row['can_other'],
                ]);
            }
        });
    }

    /**
     * Synchronize Spatie matrix and Filament Shield policy permissions from persisted
     * role_menu_permissions rows for the given role and panel.
     */
    public function syncSpatiePermissions(Role $role, string $panelId): void
    {
        $discoveredByKey = collect($this->discoverPanelMenus($panelId))->keyBy('menu_key');

        if ($discoveredByKey->isEmpty()) {
            return;
        }

        $savedByKey = RoleMenuPermission::query()
            ->where('role_id', $role->getKey())
            ->where('panel_id', $panelId)
            ->get()
            ->keyBy('menu_key');

        $guardName = filled($role->guard_name) ? (string) $role->guard_name : 'web';

        DB::transaction(function () use ($role, $panelId, $discoveredByKey, $savedByKey, $guardName): void {
            $permissionsToGrant = [];
            $permissionsToRevoke = [];

            foreach ($discoveredByKey as $menuKey => $meta) {
                if ((bool) $meta['is_group_header']) {
                    continue;
                }

                $saved = $savedByKey->get($menuKey);
                $abilityValues = [
                    'read' => $saved instanceof RoleMenuPermission && (bool) $saved->can_read,
                    'insert' => $saved instanceof RoleMenuPermission && (bool) $saved->can_insert,
                    'update' => $saved instanceof RoleMenuPermission && (bool) $saved->can_update,
                    'delete' => $saved instanceof RoleMenuPermission && (bool) $saved->can_delete,
                    'validate' => $saved instanceof RoleMenuPermission && (bool) $saved->can_validate,
                    'other' => $saved instanceof RoleMenuPermission && (bool) $saved->can_other,
                ];

                foreach ($abilityValues as $ability => $enabled) {
                    $matrixPermission = $this->formatMatrixPermissionName($panelId, $menuKey, $ability);

                    Permission::query()->firstOrCreate([
                        'name' => $matrixPermission,
                        'guard_name' => $guardName,
                    ]);

                    if ($enabled) {
                        $permissionsToGrant[] = $matrixPermission;
                    } else {
                        $permissionsToRevoke[] = $matrixPermission;
                    }
                }

                // Bridge matrix CRUD flags to corresponding Filament Shield policy permissions.
                foreach ($this->resolveShieldPermissionsForItem($meta, $abilityValues) as $shieldPermission => $enabled) {
                    if ($enabled) {
                        Permission::query()->firstOrCreate([
                            'name' => $shieldPermission,
                            'guard_name' => $guardName,
                        ]);
                        $permissionsToGrant[] = $shieldPermission;
                    } else {
                        $permissionsToRevoke[] = $shieldPermission;
                    }
                }
            }

            $uniqueGrant = array_values(array_unique($permissionsToGrant));
            $uniqueRevoke = array_values(array_diff(array_unique($permissionsToRevoke), $uniqueGrant));

            if ($uniqueRevoke !== []) {
                $existingRevokable = Permission::query()
                    ->where('guard_name', $guardName)
                    ->whereIn('name', $uniqueRevoke)
                    ->get();

                foreach ($existingRevokable as $permission) {
                    if ($role->hasPermissionTo($permission)) {
                        $role->revokePermissionTo($permission);
                    }
                }
            }

            if ($uniqueGrant !== []) {
                $role->givePermissionTo($uniqueGrant);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Enable or disable every menu permission row for the given role and panel, then sync Spatie.
     */
    public function setAllPermissions(Role $role, string $panelId, bool $enabled): void
    {
        $this->ensureMatrixRowsForRole($role, $panelId);

        DB::transaction(static function () use ($role, $panelId, $enabled): void {
            RoleMenuPermission::query()
                ->where('role_id', $role->getKey())
                ->where('panel_id', $panelId)
                ->where('is_group_header', true)
                ->update([
                    'show_in_menu' => $enabled,
                    'can_read' => false,
                    'can_insert' => false,
                    'can_update' => false,
                    'can_delete' => false,
                    'can_validate' => false,
                    'can_other' => false,
                ]);

            RoleMenuPermission::query()
                ->where('role_id', $role->getKey())
                ->where('panel_id', $panelId)
                ->where('is_group_header', false)
                ->update([
                    'show_in_menu' => $enabled,
                    'can_read' => $enabled,
                    'can_insert' => $enabled,
                    'can_update' => $enabled,
                    'can_delete' => $enabled,
                    'can_validate' => $enabled,
                    'can_other' => $enabled,
                ]);
        });

        $this->syncSpatiePermissions($role, $panelId);
    }

    /**
     * Upsert role_menu_permissions for (role_id, panel_id) and synchronize Spatie permissions.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveMatrix(Role $role, string $panelId, array $rows): void
    {
        $discoveredByKey = collect($this->discoverPanelMenus($panelId))->keyBy('menu_key');

        if ($discoveredByKey->isEmpty()) {
            return;
        }

        $submittedByKey = collect($rows)
            ->filter(static fn (mixed $row): bool => is_array($row) && filled($row['menu_key'] ?? null))
            ->keyBy(static fn (array $row): string => (string) $row['menu_key']);

        DB::transaction(static function () use ($role, $panelId, $discoveredByKey, $submittedByKey): void {
            foreach ($discoveredByKey as $menuKey => $meta) {
                $input = $submittedByKey->get($menuKey, []);
                $isGroupHeader = (bool) $meta['is_group_header'];

                $canRead = ! $isGroupHeader && (bool) ($input['can_read'] ?? false);
                $canInsert = ! $isGroupHeader && (bool) ($input['can_insert'] ?? false);
                $canUpdate = ! $isGroupHeader && (bool) ($input['can_update'] ?? false);
                $canDelete = ! $isGroupHeader && (bool) ($input['can_delete'] ?? false);
                $canValidate = ! $isGroupHeader && (bool) ($input['can_validate'] ?? false);
                $canOther = ! $isGroupHeader && (bool) ($input['can_other'] ?? false);
                $showInMenu = $isGroupHeader
                    ? (bool) ($input['show_in_menu'] ?? false)
                    : ($canRead || (bool) ($input['show_in_menu'] ?? false));

                RoleMenuPermission::query()->updateOrCreate(
                    [
                        'role_id' => $role->getKey(),
                        'panel_id' => $panelId,
                        'menu_key' => $menuKey,
                    ],
                    [
                        'menu_group' => $meta['menu_group'],
                        'menu_label' => $meta['menu_label'],
                        'is_group_header' => $isGroupHeader,
                        'show_in_menu' => $showInMenu,
                        'can_read' => $canRead,
                        'can_insert' => $canInsert,
                        'can_update' => $canUpdate,
                        'can_delete' => $canDelete,
                        'can_validate' => $canValidate,
                        'can_other' => $canOther,
                    ],
                );
            }
        });

        $this->syncSpatiePermissions($role, $panelId);
    }

    /**
     * Format the canonical Spatie permission name for a panel menu matrix cell.
     */
    public function formatMatrixPermissionName(string $panelId, string $menuKey, string $ability): string
    {
        return sprintf('%s.%s.%s', $panelId, $menuKey, $ability);
    }

    /**
     * Check whether a user has the requested menu matrix ability on a panel.
     */
    public function canAccessMenu(User $user, string $panelId, string $menuKey, string $ability = 'read'): bool
    {
        if ($user->hasRole(UserRole::SuperAdmin->value)) {
            return true;
        }

        $permissionName = $this->formatMatrixPermissionName($panelId, $menuKey, $ability);

        if ($user->can($permissionName)) {
            return true;
        }

        $column = self::ABILITY_COLUMNS[$ability] ?? null;

        if ($column === null) {
            return false;
        }

        $roleIds = $user->roles()->pluck('id')->all();

        if ($roleIds === []) {
            return false;
        }

        return RoleMenuPermission::query()
            ->whereIn('role_id', $roleIds)
            ->where('panel_id', $panelId)
            ->where('menu_key', $menuKey)
            ->where($column, true)
            ->exists();
    }

    /**
     * Determine whether a navigation group should be visible in the menu for a user.
     */
    public function isGroupVisibleInMenu(User $user, string $panelId, string $groupMenuKey): bool
    {
        if ($user->hasRole(UserRole::SuperAdmin->value)) {
            return true;
        }

        $roleIds = $user->roles()->pluck('id')->all();

        if ($roleIds === []) {
            return false;
        }

        $rows = RoleMenuPermission::query()
            ->whereIn('role_id', $roleIds)
            ->where('panel_id', $panelId)
            ->where('menu_key', $groupMenuKey)
            ->where('is_group_header', true)
            ->get();

        if ($rows->isEmpty()) {
            return true;
        }

        return $rows->contains(static fn (RoleMenuPermission $row): bool => (bool) $row->show_in_menu);
    }

    /**
     * Resolve corresponding Filament Shield policy permission names and desired states for a menu item.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, bool>  $abilityValues
     * @return array<string, bool>
     */
    protected function resolveShieldPermissionsForItem(array $meta, array $abilityValues): array
    {
        if (($meta['entity_type'] ?? null) === 'resource' && filled($meta['model_subject'] ?? null)) {
            $subject = (string) $meta['model_subject'];

            return [
                'ViewAny:'.$subject => $abilityValues['read'],
                'View:'.$subject => $abilityValues['read'],
                'Create:'.$subject => $abilityValues['insert'],
                'Update:'.$subject => $abilityValues['update'],
                'Delete:'.$subject => $abilityValues['delete'],
                'DeleteAny:'.$subject => $abilityValues['delete'],
            ];
        }

        if (($meta['entity_type'] ?? null) === 'page' && filled($meta['page_subject'] ?? null)) {
            $pageSubject = (string) $meta['page_subject'];

            return [
                'View:'.$pageSubject => $abilityValues['read'],
            ];
        }

        return [];
    }

    /**
     * Infer initial ability state from existing Spatie/Shield permissions when no matrix row is saved yet.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, int>  $rolePermissions
     */
    protected function inferInitialAbility(
        string $panelId,
        array $item,
        string $ability,
        array $rolePermissions,
        bool $isSuperAdmin,
    ): bool {
        if ($isSuperAdmin) {
            return true;
        }

        $matrixPermission = $this->formatMatrixPermissionName($panelId, (string) $item['menu_key'], $ability);

        if (array_key_exists($matrixPermission, $rolePermissions)) {
            return true;
        }

        if (($item['entity_type'] ?? null) === 'resource' && filled($item['model_subject'] ?? null)) {
            $subject = (string) $item['model_subject'];

            return match ($ability) {
                'read' => array_key_exists('ViewAny:'.$subject, $rolePermissions)
                    || array_key_exists('View:'.$subject, $rolePermissions),
                'insert' => array_key_exists('Create:'.$subject, $rolePermissions),
                'update' => array_key_exists('Update:'.$subject, $rolePermissions),
                'delete' => array_key_exists('Delete:'.$subject, $rolePermissions)
                    || array_key_exists('DeleteAny:'.$subject, $rolePermissions),
                default => false,
            };
        }

        if (($item['entity_type'] ?? null) === 'page' && filled($item['page_subject'] ?? null) && $ability === 'read') {
            return array_key_exists('View:'.(string) $item['page_subject'], $rolePermissions);
        }

        return false;
    }

    /**
     * Normalize a Filament navigation group string or BackedEnum to a plain string.
     */
    protected function normalizeNavigationLabel(string|BackedEnum|null $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return filled($value) ? (string) $value : null;
    }

    /**
     * Safely resolve a Resource or Page slug for the given Filament Panel.
     *
     * @param  class-string<resource|Page>  $entityClass
     */
    protected function resolveEntitySlug(string $entityClass, Panel $panel): string
    {
        try {
            $slug = (string) $entityClass::getSlug($panel);

            if ($slug !== '') {
                return $slug;
            }
        } catch (\Throwable) {
            // Fall back to class basename when a resource/page slug cannot be computed out-of-context.
        }

        return class_basename($entityClass);
    }

    /**
     * Build a unique, normalized snake_case menu_key within a panel.
     *
     * @param  array<string, bool>  $usedMenuKeys
     */
    protected function uniqueMenuKey(string $rawSlug, string $fallbackClassBase, array &$usedMenuKeys): string
    {
        $normalized = Str::of($rawSlug)
            ->replace(['/', '-'], '_')
            ->lower()
            ->replaceMatches('/[^a-z0-9_]+/', '_')
            ->trim('_')
            ->toString();

        if ($normalized === '') {
            $normalized = Str::snake($fallbackClassBase);
        }

        $candidate = Str::limit($normalized, 140, '');

        if (isset($usedMenuKeys[$candidate])) {
            $candidate = Str::limit(Str::snake($fallbackClassBase), 140, '');
        }

        $suffix = 2;
        $base = $candidate;

        while (isset($usedMenuKeys[$candidate])) {
            $candidate = sprintf('%s_%d', $base, $suffix++);
        }

        $usedMenuKeys[$candidate] = true;

        return $candidate;
    }
}
