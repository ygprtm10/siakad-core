<?php

namespace App\Filament\Resources\Gate\Users\Pages;

use App\Filament\Resources\Gate\Users\UserResource;
use App\Models\User;
use App\Services\Gate\UnitScopeService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create user page with SEVIMA header actions (Kembali ke Daftar, Simpan) and unit scope synchronization.
 */
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('gate.users.create_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('gate.users.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(UserResource::getUrl('index')),
            Action::make('saveHeader')
                ->label(__('gate.users.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('primary')
                ->action('create'),
        ];
    }

    /**
     * Initialize password hash from default_password_plain and enforce default locale when creating a user.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = (string) ($data['default_password_plain'] ?? '');
        $data['locale'] = $data['locale'] ?? 'id';

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var User $record */
        $record = $this->record;
        $workUnitIds = $this->data['work_unit_ids'] ?? [];

        app(UnitScopeService::class)->syncWorkUnits(
            $record,
            is_array($workUnitIds) ? $workUnitIds : [],
        );
    }
}
