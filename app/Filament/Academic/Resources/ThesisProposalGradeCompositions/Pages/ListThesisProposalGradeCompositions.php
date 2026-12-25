<?php

namespace App\Filament\Academic\Resources\ThesisProposalGradeCompositions\Pages;

use App\Filament\Academic\Resources\ThesisProposalGradeCompositions\ThesisProposalGradeCompositionResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Modal-driven CRUD list page for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Komposisi Nilai (ms-proporsinilaiajuta).
 */
class ListThesisProposalGradeCompositions extends ManageRecords
{
    protected static string $resource = ThesisProposalGradeCompositionResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.grade_compositions.title');
    }

    /**
     * Resolve currently selected Jenjang filter ID (defaulting to S1 - Strata 1).
     */
    public function getActiveEducationLevelId(): ?int
    {
        $state = $this->getTableFilterState('education_level_id');
        $raw = is_array($state) ? ($state['value'] ?? null) : null;

        if (is_numeric($raw) && (int) $raw > 0) {
            return (int) $raw;
        }

        return app(ThesisProposalGradingAndRulesService::class)->resolveDefaultEducationLevelId();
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
                ->label(__('academic.thesis_proposals.grade_compositions.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisProposalGradeCompositionResource::canCreate())
                ->modalHeading(__('academic.thesis_proposals.grade_compositions.modals.create_heading'))
                ->modalWidth('md')
                ->createAnother(false)
                ->schema(fn (): array => ThesisProposalGradeCompositionResource::compositionFormComponents(
                    educationLevelId: $this->getActiveEducationLevelId(),
                ))
                ->mutateDataUsing(function (array $data): array {
                    $educationLevelId = $this->getActiveEducationLevelId();
                    $elementId = is_numeric($data['thesis_proposal_grade_element_id'] ?? null)
                        ? (int) $data['thesis_proposal_grade_element_id']
                        : 0;

                    /** @var ThesisProposalGradeElement|null $element */
                    $element = $elementId > 0 ? ThesisProposalGradeElement::query()->find($elementId) : null;

                    $maxSort = (int) ThesisProposalGradeComponent::query()
                        ->where('education_level_id', $educationLevelId)
                        ->max('sort_order');

                    $data['education_level_id'] = $educationLevelId;
                    $data['code'] = $element instanceof ThesisProposalGradeElement ? (string) $element->code : null;
                    $data['name'] = $element instanceof ThesisProposalGradeElement ? (string) $element->name : '';
                    $data['thesis_type'] = ThesisProposal::TYPE_SKRIPSI;
                    $data['weight'] = round((float) ($data['weight'] ?? 0), 2);
                    $data['sort_order'] = $maxSort + 1;
                    $data['is_active'] = true;

                    return $data;
                })
                ->after(static function (ThesisProposalGradeComponent $record): void {
                    app(ThesisProposalGradingAndRulesService::class)
                        ->recalculateProposalScoresForEducationLevel($record->education_level_id);
                })
                ->successNotificationTitle(__('academic.thesis_proposals.grade_compositions.notifications.created')),
        ];
    }
}
