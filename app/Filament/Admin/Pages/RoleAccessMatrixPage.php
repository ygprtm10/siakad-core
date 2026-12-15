<?php

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Models\Gate\Role;
use App\Models\Gate\RoleMenuPermission;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Native Filament 5 Role-to-Panel Menu Permission Matrix page (Pengguna > Hak Akses / set-akses)
 * backed by RoleMenuPermission::query(), ToggleColumn live auto-save, and Spatie permission syncing.
 *
 * @property-read Schema $form
 */
class RoleAccessMatrixPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $slug = 'set-akses';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.admin.pages.role-access-matrix-page';

    /**
     * Filter form state containing selected application panel_id and role_id.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filters = [];

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.users');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.admin_nav.items.access_rights');
    }

    public function getTitle(): string|Htmlable
    {
        return __('gate.access_matrix.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && (
                $user->hasRole(UserRole::SuperAdmin->value)
                || $user->can('ViewAny:Role')
                || $user->can('admin.set_akses.read')
            );
    }

    public function mount(): void
    {
        $defaultRole = Role::query()
            ->where('name', UserRole::SuperAdmin->value)
            ->first()
            ?? Role::query()->orderBy('id')->first();

        $this->form->fill([
            'panel_id' => 'admin',
            'role_id' => $defaultRole?->getKey(),
        ]);

        $this->syncActiveMatrix();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filters')
            ->components([
                Section::make(__('gate.access_matrix.sections.filters'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('panel_id')
                            ->label(__('gate.access_matrix.fields.application'))
                            ->options(static fn (): array => app(RoleMenuAccessService::class)->getApplicationOptions())
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (): void {
                                $this->syncActiveMatrix();
                            }),
                        Select::make('role_id')
                            ->label(__('gate.access_matrix.fields.role'))
                            ->options(static fn (): array => Role::query()
                                ->orderBy('id')
                                ->get()
                                ->mapWithKeys(static fn (Role $role): array => [
                                    $role->getKey() => $role->display_label,
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (): void {
                                $this->syncActiveMatrix();
                            }),
                    ]),
            ]);
    }

    /**
     * Automatically seed/sync RoleMenuPermission rows when Livewire filter properties change directly.
     */
    public function updatedFilters(): void
    {
        $this->syncActiveMatrix();
    }

    /**
     * Ensure RoleMenuPermission rows are seeded/synced for the active (role_id, panel_id) pair.
     */
    public function syncActiveMatrix(): void
    {
        $role = $this->resolveSelectedRole();
        $panelId = $this->resolveSelectedPanelId();

        if ($role instanceof Role && $panelId !== '') {
            app(RoleMenuAccessService::class)->ensureMatrixRowsForRole($role, $panelId);
        }

        unset($this->selectedApplicationLabel, $this->selectedRoleLabel);
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => __('gate.access_matrix.sections.matrix'))
            ->description(fn (): string => sprintf('%s · %s', $this->selectedApplicationLabel, $this->selectedRoleLabel))
            ->query(fn (): Builder => $this->getMatrixTableQuery())
            ->paginated(false)
            ->searchable()
            ->recordClasses(static fn (RoleMenuPermission $record): ?string => $record->is_group_header
                ? 'bg-gray-50 dark:bg-white/5'
                : null)
            ->columns([
                TextColumn::make('menu_label')
                    ->label(__('gate.access_matrix.columns.menu'))
                    ->searchable()
                    ->badge(static fn (RoleMenuPermission $record): bool => (bool) $record->is_group_header)
                    ->color(static fn (RoleMenuPermission $record): ?string => $record->is_group_header ? 'primary' : null)
                    ->weight(static fn (RoleMenuPermission $record): FontWeight => $record->is_group_header
                        ? FontWeight::Bold
                        : FontWeight::Medium)
                    ->description(static fn (RoleMenuPermission $record): ?string => $record->is_group_header
                        ? __('gate.access_matrix.group_header_badge')
                        : $record->menu_group),
                ToggleColumn::make('show_in_menu')
                    ->label(__('gate.access_matrix.columns.show_in_menu'))
                    ->alignCenter()
                    ->authorize(static fn (): bool => static::canAccess())
                    ->afterStateUpdated(function (RoleMenuPermission $record): void {
                        $this->handlePermissionToggled($record);
                    }),
                ToggleColumn::make('can_read')
                    ->label(__('gate.access_matrix.columns.read'))
                    ->alignCenter()
                    ->authorize(static fn (): bool => static::canAccess())
                    ->disabled(static fn (RoleMenuPermission $record): bool => (bool) $record->is_group_header)
                    ->afterStateUpdated(function (RoleMenuPermission $record, bool $state): void {
                        $this->handleAbilityToggled($record, 'can_read', $state);
                    }),
                ToggleColumn::make('can_insert')
                    ->label(__('gate.access_matrix.columns.insert'))
                    ->alignCenter()
                    ->authorize(static fn (): bool => static::canAccess())
                    ->disabled(static fn (RoleMenuPermission $record): bool => (bool) $record->is_group_header)
                    ->afterStateUpdated(function (RoleMenuPermission $record, bool $state): void {
                        $this->handleAbilityToggled($record, 'can_insert', $state);
                    }),
                ToggleColumn::make('can_update')
                    ->label(__('gate.access_matrix.columns.update'))
                    ->alignCenter()
                    ->authorize(static fn (): bool => static::canAccess())
                    ->disabled(static fn (RoleMenuPermission $record): bool => (bool) $record->is_group_header)
                    ->afterStateUpdated(function (RoleMenuPermission $record, bool $state): void {
                        $this->handleAbilityToggled($record, 'can_update', $state);
                    }),
                ToggleColumn::make('can_delete')
                    ->label(__('gate.access_matrix.columns.delete'))
                    ->alignCenter()
                    ->authorize(static fn (): bool => static::canAccess())
                    ->disabled(static fn (RoleMenuPermission $record): bool => (bool) $record->is_group_header)
                    ->afterStateUpdated(function (RoleMenuPermission $record, bool $state): void {
                        $this->handleAbilityToggled($record, 'can_delete', $state);
                    }),
                ToggleColumn::make('can_validate')
                    ->label(__('gate.access_matrix.columns.validate'))
                    ->alignCenter()
                    ->authorize(static fn (): bool => static::canAccess())
                    ->disabled(static fn (RoleMenuPermission $record): bool => (bool) $record->is_group_header)
                    ->afterStateUpdated(function (RoleMenuPermission $record, bool $state): void {
                        $this->handleAbilityToggled($record, 'can_validate', $state);
                    }),
                ToggleColumn::make('can_other')
                    ->label(__('gate.access_matrix.columns.other'))
                    ->alignCenter()
                    ->authorize(static fn (): bool => static::canAccess())
                    ->disabled(static fn (RoleMenuPermission $record): bool => (bool) $record->is_group_header)
                    ->afterStateUpdated(function (RoleMenuPermission $record, bool $state): void {
                        $this->handleAbilityToggled($record, 'can_other', $state);
                    }),
            ])
            ->headerActions([
                Action::make('enableAll')
                    ->label(__('gate.access_matrix.actions.enable_all'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('gate.access_matrix.modals.enable_all.heading'))
                    ->modalDescription(fn (): string => __('gate.access_matrix.modals.enable_all.description', [
                        'role' => $this->selectedRoleLabel,
                        'application' => $this->selectedApplicationLabel,
                    ]))
                    ->action(function (): void {
                        $this->toggleAllPermissions(true);
                    }),
                Action::make('disableAll')
                    ->label(__('gate.access_matrix.actions.disable_all'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('gate.access_matrix.modals.disable_all.heading'))
                    ->modalDescription(fn (): string => __('gate.access_matrix.modals.disable_all.description', [
                        'role' => $this->selectedRoleLabel,
                        'application' => $this->selectedApplicationLabel,
                    ]))
                    ->action(function (): void {
                        $this->toggleAllPermissions(false);
                    }),
            ])
            ->emptyStateHeading(__('gate.access_matrix.empty'));
    }

    /**
     * Toggle all menu permissions for the active application and role in a single operation.
     */
    public function toggleAllPermissions(bool $enabled): void
    {
        $role = $this->resolveSelectedRole();
        $panelId = $this->resolveSelectedPanelId();

        if (! $role instanceof Role || $panelId === '') {
            return;
        }

        app(RoleMenuAccessService::class)->setAllPermissions($role, $panelId, $enabled);

        Notification::make()
            ->success()
            ->title($enabled
                ? __('gate.access_matrix.notifications.enabled_all_title')
                : __('gate.access_matrix.notifications.disabled_all_title'))
            ->body(__('gate.access_matrix.notifications.saved_body', [
                'role' => $role->display_label,
                'application' => $this->selectedApplicationLabel,
            ]))
            ->send();
    }

    /**
     * Get the localized label of the currently selected application panel.
     */
    #[Computed]
    public function selectedApplicationLabel(): string
    {
        $panelId = $this->resolveSelectedPanelId();
        $options = app(RoleMenuAccessService::class)->getApplicationOptions();

        return $options[$panelId] ?? '-';
    }

    /**
     * Get the display label of the currently selected role.
     */
    #[Computed]
    public function selectedRoleLabel(): string
    {
        return $this->resolveSelectedRole()?->display_label ?? '-';
    }

    /**
     * Handle live ability toggle updates and immediately synchronize Spatie permissions.
     */
    protected function handleAbilityToggled(RoleMenuPermission $record, string $column, bool $state): void
    {
        if ($column === 'can_read' && $state && ! $record->show_in_menu) {
            $record->forceFill(['show_in_menu' => true])->save();
        }

        $this->handlePermissionToggled($record);
    }

    /**
     * Synchronize Spatie matrix and Shield permissions after any ToggleColumn change.
     */
    protected function handlePermissionToggled(RoleMenuPermission $record): void
    {
        $role = $record->role ?? Role::query()->find($record->role_id);

        if (! $role instanceof Role) {
            return;
        }

        app(RoleMenuAccessService::class)->syncSpatiePermissions($role, (string) $record->panel_id);
    }

    /**
     * Build the ordered RoleMenuPermission table query for the active filters.
     *
     * @return Builder<RoleMenuPermission>
     */
    protected function getMatrixTableQuery(): Builder
    {
        $panelId = $this->resolveSelectedPanelId();
        $roleId = $this->filters['role_id'] ?? null;

        if ($panelId === '' || ! is_numeric($roleId)) {
            return RoleMenuPermission::query()->whereRaw('1 = 0');
        }

        $query = RoleMenuPermission::query()
            ->with('role')
            ->where('role_id', (int) $roleId)
            ->where('panel_id', $panelId);

        $orderedKeys = app(RoleMenuAccessService::class)->getOrderedMenuKeys($panelId);

        if ($orderedKeys !== []) {
            $cases = [];
            $bindings = [];

            foreach ($orderedKeys as $position => $menuKey) {
                $cases[] = 'WHEN ? THEN '.(int) $position;
                $bindings[] = $menuKey;
            }

            $query->orderByRaw('CASE menu_key '.implode(' ', $cases).' ELSE 9999 END', $bindings);
        } else {
            $query->orderBy('id');
        }

        return $query;
    }

    /**
     * Resolve the active logical application panel key from form filters.
     */
    protected function resolveSelectedPanelId(): string
    {
        return (string) ($this->filters['panel_id'] ?? '');
    }

    /**
     * Resolve the active Role model from form filters.
     */
    protected function resolveSelectedRole(): ?Role
    {
        $roleId = $this->filters['role_id'] ?? null;

        if (! is_numeric($roleId)) {
            return null;
        }

        return Role::query()->find((int) $roleId);
    }
}
