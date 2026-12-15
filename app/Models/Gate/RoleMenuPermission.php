<?php

namespace App\Models\Gate;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores per-panel menu visibility and granular CRUD/validate/other matrix permissions for a role.
 */
#[Fillable([
    'role_id',
    'panel_id',
    'menu_group',
    'menu_key',
    'menu_label',
    'is_group_header',
    'show_in_menu',
    'can_read',
    'can_insert',
    'can_update',
    'can_delete',
    'can_validate',
    'can_other',
])]
class RoleMenuPermission extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'role_menu_permissions';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_group_header' => 'boolean',
            'show_in_menu' => 'boolean',
            'can_read' => 'boolean',
            'can_insert' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
            'can_validate' => 'boolean',
            'can_other' => 'boolean',
        ];
    }

    /**
     * Get the role owning this menu permission matrix row.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}
