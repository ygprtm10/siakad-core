<?php

namespace App\Filament\Academic\Resources\ThesisProposalGradeElements\Pages;

use App\Filament\Academic\Resources\ThesisProposalGradeElements\ThesisProposalGradeElementResource;
use App\Models\Academic\ThesisProposalGradeElement;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Modal-driven CRUD list page for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Unsur Nilai (ms-refnilaiajuta).
 */
class ListThesisProposalGradeElements extends ManageRecords
{
    protected static string $resource = ThesisProposalGradeElementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.grade_elements.title');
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
                ->label(__('academic.thesis_proposals.grade_elements.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisProposalGradeElementResource::canCreate())
                ->modalHeading(__('academic.thesis_proposals.grade_elements.modals.create_heading'))
                ->modalWidth('md')
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $maxSort = (int) ThesisProposalGradeElement::query()->max('sort_order');
                    $data['sort_order'] = $maxSort + 1;

                    return $data;
                })
                ->successNotificationTitle(__('academic.thesis_proposals.grade_elements.notifications.created')),
        ];
    }
}
