<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules\Pages;

use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Record Sub-Navigation Page inside ThesisProposalStageRuleResource:
 * Detail Setting (/academic/ms-syaratajuta/{record}).
 */
class ViewThesisProposalStageRule extends ViewRecord
{
    protected static string $resource = ThesisProposalStageRuleResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.stage_rules.subnav.detail_setting');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.stage_rules.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.stage_rules.detail_subheading');
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalStageRuleResource::getUrl('index', panel: 'academic')),

            Action::make('create')
                ->label(__('academic.thesis_proposals.stage_rules.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisProposalStageRuleResource::canCreate())
                ->url(static fn (): string => ThesisProposalStageRuleResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.thesis_proposals.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ThesisProposalStageRuleResource::canEdit($this->record))
                ->url(fn (): string => ThesisProposalStageRuleResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            DeleteAction::make()
                ->label(__('academic.thesis_proposals.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => ThesisProposalStageRuleResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalHeading(__('academic.thesis_proposals.stage_rules.modals.delete_heading'))
                ->modalDescription(__('academic.thesis_proposals.stage_rules.modals.delete_description'))
                ->successNotificationTitle(__('academic.thesis_proposals.stage_rules.notifications.deleted'))
                ->successRedirectUrl(static fn (): string => ThesisProposalStageRuleResource::getUrl('index', panel: 'academic')),
        ];
    }
}
