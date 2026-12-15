<?php

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Models\Gate\Role;
use App\Models\User;
use App\Services\Gate\RoleMenuAccessService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Role-to-Panel Menu Permission Matrix page (Pengguna > Hak Akses / set-akses)
 * dynamically discovering Filament panel menus and syncing role_menu_permissions + Spatie permissions.
 *
 * @property-read Schema $form
 */
class RoleAccessMatrixPage extends Page implements HasForms
{
    use InteractsWithForms;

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

    /**
     * Hydrated menu rows for the selected (panel_id, role_id) matrix.
     *
     * @var list<array<string, mixed>>
     */
    public array $matrixRows = [];

    /**
     * Header select-all checkbox states for the matrix table.
     *
     * @var array<string, bool>
     */
    public array $columnToggles = [
        'all' => false,
        'can_read' => false,
        'can_insert' => false,
        'can_update' => false,
        'can_delete' => false,
        'can_validate' => false,
        'can_other' => false,
    ];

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

        $this->loadMatrix();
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
                                $this->loadMatrix();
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
                                $this->loadMatrix();
                            }),
                    ]),
            ]);
    }

    /**
     * Load the discovered panel menus merged with saved role_menu_permissions for the active filters.
     */
    public function loadMatrix(): void
    {
        $panelId = (string) ($this->filters['panel_id'] ?? '');
        $roleId = $this->filters['role_id'] ?? null;

        if ($panelId === '' || ! is_numeric($roleId)) {
            $this->matrixRows = [];
            $this->syncToggleIndicators();

            return;
        }

        $role = Role::query()->find((int) $roleId);

        if (! $role instanceof Role) {
            $this->matrixRows = [];
            $this->syncToggleIndicators();

            return;
        }

        $this->matrixRows = app(RoleMenuAccessService::class)->buildMatrixForRole($role, $panelId);
        $this->syncToggleIndicators();
    }

    /**
     * Synchronize row_all and column header select-all indicators when individual checkboxes change.
     */
    public function updatedMatrixRows(): void
    {
        foreach ($this->matrixRows as $index => $row) {
            if ((bool) ($row['is_group_header'] ?? false)) {
                continue;
            }

            $allChecked = true;

            foreach (RoleMenuAccessService::ABILITY_COLUMNS as $column) {
                $checked = (bool) ($row[$column] ?? false);
                $this->matrixRows[$index][$column] = $checked;

                if (! $checked) {
                    $allChecked = false;
                }
            }

            $this->matrixRows[$index]['row_all'] = $allChecked;
            $this->matrixRows[$index]['show_in_menu'] = (bool) ($this->matrixRows[$index]['can_read'] ?? false);
        }

        $this->syncToggleIndicators();
    }

    /**
     * Toggle all six CRUD/validate/other permissions for a single menu item row.
     */
    public function toggleRow(int $index): void
    {
        if (! isset($this->matrixRows[$index]) || (bool) ($this->matrixRows[$index]['is_group_header'] ?? false)) {
            return;
        }

        $targetState = ! (bool) ($this->matrixRows[$index]['row_all'] ?? false);

        foreach (RoleMenuAccessService::ABILITY_COLUMNS as $column) {
            $this->matrixRows[$index][$column] = $targetState;
        }

        $this->matrixRows[$index]['show_in_menu'] = $targetState;
        $this->matrixRows[$index]['row_all'] = $targetState;

        $this->syncToggleIndicators();
    }

    /**
     * Toggle a single ability column across all menu item rows in the matrix.
     */
    public function toggleColumn(string $column): void
    {
        if (! in_array($column, RoleMenuAccessService::ABILITY_COLUMNS, true)) {
            return;
        }

        $targetState = ! (bool) ($this->columnToggles[$column] ?? false);

        foreach ($this->matrixRows as $index => $row) {
            if ((bool) ($row['is_group_header'] ?? false)) {
                continue;
            }

            $this->matrixRows[$index][$column] = $targetState;

            if ($column === 'can_read') {
                $this->matrixRows[$index]['show_in_menu'] = $targetState;
            }

            $this->matrixRows[$index]['row_all'] = $this->isRowFullyChecked($this->matrixRows[$index]);
        }

        $this->syncToggleIndicators();
    }

    /**
     * Toggle all menu visibility and granular permissions across the entire matrix.
     */
    public function toggleAll(): void
    {
        $targetState = ! (bool) ($this->columnToggles['all'] ?? false);

        foreach ($this->matrixRows as $index => $row) {
            if ((bool) ($row['is_group_header'] ?? false)) {
                $this->matrixRows[$index]['show_in_menu'] = $targetState;

                continue;
            }

            foreach (RoleMenuAccessService::ABILITY_COLUMNS as $column) {
                $this->matrixRows[$index][$column] = $targetState;
            }

            $this->matrixRows[$index]['show_in_menu'] = $targetState;
            $this->matrixRows[$index]['row_all'] = $targetState;
        }

        $this->syncToggleIndicators();
    }

    /**
     * Persist the active permission matrix into role_menu_permissions and Spatie Permission tables.
     */
    public function savePermissions(): void
    {
        $panelId = (string) ($this->filters['panel_id'] ?? '');
        $roleId = $this->filters['role_id'] ?? null;

        if ($panelId === '' || ! is_numeric($roleId)) {
            return;
        }

        $role = Role::query()->find((int) $roleId);

        if (! $role instanceof Role) {
            return;
        }

        app(RoleMenuAccessService::class)->saveMatrix($role, $panelId, $this->matrixRows);
        $this->loadMatrix();

        Notification::make()
            ->success()
            ->title(__('gate.access_matrix.notifications.saved_title'))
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
        $panelId = (string) ($this->filters['panel_id'] ?? '');
        $options = app(RoleMenuAccessService::class)->getApplicationOptions();

        return $options[$panelId] ?? '-';
    }

    /**
     * Get the display label of the currently selected role.
     */
    #[Computed]
    public function selectedRoleLabel(): string
    {
        $roleId = $this->filters['role_id'] ?? null;

        if (! is_numeric($roleId)) {
            return '-';
        }

        return Role::query()->find((int) $roleId)?->display_label ?? '-';
    }

    /**
     * Determine whether any matrix rows are currently available for display.
     */
    #[Computed]
    public function hasMatrixRows(): bool
    {
        return $this->matrixRows !== [];
    }

    /**
     * Check whether all six ability flags on a menu item row are enabled.
     *
     * @param  array<string, mixed>  $row
     */
    protected function isRowFullyChecked(array $row): bool
    {
        foreach (RoleMenuAccessService::ABILITY_COLUMNS as $column) {
            if (! (bool) ($row[$column] ?? false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Recompute header select-all toggle indicators from current matrixRows state.
     */
    protected function syncToggleIndicators(): void
    {
        $itemRows = array_values(array_filter(
            $this->matrixRows,
            static fn (array $row): bool => ! (bool) ($row['is_group_header'] ?? false),
        ));

        if ($itemRows === []) {
            $this->columnToggles = [
                'all' => false,
                'can_read' => false,
                'can_insert' => false,
                'can_update' => false,
                'can_delete' => false,
                'can_validate' => false,
                'can_other' => false,
            ];

            return;
        }

        $allColumnsChecked = true;

        foreach (RoleMenuAccessService::ABILITY_COLUMNS as $column) {
            $everyRowChecked = true;

            foreach ($itemRows as $row) {
                if (! (bool) ($row[$column] ?? false)) {
                    $everyRowChecked = false;
                    break;
                }
            }

            $this->columnToggles[$column] = $everyRowChecked;

            if (! $everyRowChecked) {
                $allColumnsChecked = false;
            }
        }

        $this->columnToggles['all'] = $allColumnsChecked;
    }
}
