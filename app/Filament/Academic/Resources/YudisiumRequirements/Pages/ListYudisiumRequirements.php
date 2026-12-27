<?php

namespace App\Filament\Academic\Resources\YudisiumRequirements\Pages;

use App\Filament\Academic\Resources\YudisiumRequirements\YudisiumRequirementResource;
use App\Models\Academic\YudisiumRequirement;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Yudisium > Syarat Yudisium
 * (slug: ms-syaratwisuda) with modal + Tambah matching exact table columns.
 */
class ListYudisiumRequirements extends ListRecords
{
    protected static string $resource = YudisiumRequirementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.requirements.title');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('yudisium.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => YudisiumRequirementResource::canCreate())
                ->modalHeading(__('yudisium.requirements.modals.create_heading'))
                ->modalWidth('lg')
                ->modalSubmitActionLabel(__('yudisium.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $data['is_system_default'] = false;
                    $data['is_required'] = true;
                    $data['sort_order'] = ((int) YudisiumRequirement::query()->max('sort_order')) + 1;

                    return $data;
                })
                ->successNotificationTitle(__('yudisium.requirements.notifications.created')),
        ];
    }
}
