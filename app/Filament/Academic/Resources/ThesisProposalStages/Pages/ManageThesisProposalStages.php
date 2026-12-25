<?php

namespace App\Filament\Academic\Resources\ThesisProposalStages\Pages;

use App\Filament\Academic\Resources\ThesisProposalStages\ThesisProposalStageResource;
use App\Models\Academic\ThesisProposalStage;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Modal-driven CRUD list page for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Tahap Proposal (ms-reftahapajuta).
 */
class ManageThesisProposalStages extends ManageRecords
{
    protected static string $resource = ThesisProposalStageResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.stages.title');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible().
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.thesis_proposals.stages.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisProposalStageResource::canCreate())
                ->modalHeading(__('academic.thesis_proposals.stages.modals.create_heading'))
                ->modalWidth('md')
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $maxSort = (int) ThesisProposalStage::query()->max('sort_order');
                    $data['sort_order'] = $maxSort + 1;

                    return $data;
                })
                ->successNotificationTitle(__('academic.thesis_proposals.stages.notifications.created')),
        ];
    }
}
