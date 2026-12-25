<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules\Pages;

use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Strictly read-only filtered list page for SIM Akademik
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
     * Strictly zero header actions per scope boundary.
     *
     * @return array<int, never>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
