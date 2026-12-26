<?php

namespace App\Filament\Academic\Resources\FinalThesisStages\Pages;

use App\Filament\Academic\Resources\FinalThesisStages\FinalThesisStageResource;
use App\Models\Academic\FinalThesisStage;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Modal-driven CRUD list page for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Tahap Tugas Akhir (ms-reftahapskripsi).
 */
class ManageFinalThesisStages extends ManageRecords
{
    protected static string $resource = FinalThesisStageResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stages.title');
    }

    /**
     * Register all header actions unconditionally; control visibility strictly via ->visible().
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.final_theses.stages.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => FinalThesisStageResource::canCreate())
                ->modalHeading(__('academic.final_theses.stages.modals.create_heading'))
                ->modalWidth('md')
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $maxSort = (int) FinalThesisStage::query()->max('sort_order');
                    $data['sort_order'] = $maxSort + 1;

                    return $data;
                })
                ->successNotificationTitle(__('academic.final_theses.stages.notifications.created')),
        ];
    }
}
