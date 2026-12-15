<?php

namespace App\Filament\Resources\Gate\Users\Pages;

use App\Filament\Resources\Gate\Users\UserResource;
use App\Models\User;
use App\Services\Gate\UnitScopeService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit user page with SEVIMA header actions (Kembali ke Daftar, Simpan) and unit scope synchronization.
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('gate.users.edit_title');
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
                ->action('save'),
        ];
    }

    /**
     * Populate the work unit multi-select with the user's currently assigned scopes.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->record;
        $data['work_unit_ids'] = app(UnitScopeService::class)->assignedWorkUnitIds($record);

        return $data;
    }

    protected function afterSave(): void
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
