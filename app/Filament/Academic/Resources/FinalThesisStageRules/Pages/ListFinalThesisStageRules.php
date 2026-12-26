<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules\Pages;

use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Filtered list page for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Aturan Tahap dan Syarat Ujian TA
 * (slug: ms-syaratskripsi, heading: Pengaturan Tahap dan Syarat Ujian).
 */
class ListFinalThesisStageRules extends ListRecords
{
    protected static string $resource = FinalThesisStageRuleResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stage_rules.title');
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
                ->label(__('academic.final_theses.stage_rules.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => FinalThesisStageRuleResource::canCreate())
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('create', panel: 'academic')),
        ];
    }
}
