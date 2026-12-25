<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules\Pages;

use App\Filament\Academic\Resources\ThesisProposalStageRules\ThesisProposalStageRuleResource;
use App\Services\Academic\ThesisProposalService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for ThesisProposalStageRule (/academic/ms-syaratajuta/{record}/edit).
 */
class EditThesisProposalStageRule extends EditRecord
{
    protected static string $resource = ThesisProposalStageRuleResource::class;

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

            Action::make('save')
                ->label(__('academic.thesis_proposals.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancelEdit')
                ->label(__('academic.thesis_proposals.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => ThesisProposalStageRuleResource::getUrl('view', ['record' => $this->record], panel: 'academic')),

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

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $unitKey = (string) ($data['unit_key'] ?? '');
        $data['unit_label'] = app(ThesisProposalService::class)->resolveUnitLabel($unitKey);

        return $data;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('academic.thesis_proposals.stage_rules.notifications.updated');
    }

    protected function getRedirectUrl(): string
    {
        return ThesisProposalStageRuleResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
