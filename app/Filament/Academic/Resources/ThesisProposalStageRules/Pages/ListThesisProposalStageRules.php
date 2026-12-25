<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules\Pages;

use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Filtered list page for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Aturan Tahap dan Syarat Ujian Proposal
 * (slug: ms-syaratajuta).
 */
class ListThesisProposalStageRules extends ListRecords
{
    protected static string $resource = ThesisProposalStageRuleResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.stage_rules.title');
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('academic.thesis_proposals.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisProposalStageRuleResource::canCreate())
                ->url(static fn (): string => ThesisProposalStageRuleResource::getUrl('create', panel: 'academic')),
        ];
    }
}
