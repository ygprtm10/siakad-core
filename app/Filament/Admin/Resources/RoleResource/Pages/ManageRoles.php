<?php

namespace App\Filament\Admin\Resources\RoleResource\Pages;

use App\Filament\Admin\Resources\RoleResource;
use App\Models\Gate\Role;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal CRUD management page for system and custom roles (Daftar Role (Peran/Kelompok)).
 */
class ManageRoles extends ManageRecords
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('gate.roles_management.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(static function (array $data): array {
                    $code = trim((string) ($data['code'] ?? ''));
                    $displayName = trim((string) ($data['display_name'] ?? ''));

                    $data['code'] = $code;
                    $data['display_name'] = $displayName;
                    $data['guard_name'] = 'web';
                    $data['name'] = Role::generateUniqueSlug(
                        $code !== '' ? $code : $displayName,
                        'web',
                    );
                    $data['has_live_chat'] = (bool) ($data['has_live_chat'] ?? true);
                    $data['is_system'] = false;

                    return $data;
                }),
        ];
    }
}
