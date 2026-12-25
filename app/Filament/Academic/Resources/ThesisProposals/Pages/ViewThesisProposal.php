<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated detail view page for ThesisProposal (/academic/list-pengajuanta/{record}).
 *
 * Active record sub-navigation tabs (SubNavigationPosition::Start):
 * Data Proposal -> Bimbingan Proposal -> Rekap Percakapan Bimbingan -> Syarat Ujian -> Jadwal Ujian.
 *
 * Deferred sub-navigation tabs (queued for next stage):
 * Nilai Ujian, Nilai Akhir.
 */
class ViewThesisProposal extends ViewRecord
{
    protected static string $resource = ThesisProposalResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.subnav.data_proposal');
    }

    public function getTitle(): string|Htmlable
    {
        /** @var ThesisProposal $record */
        $record = $this->record;

        return __('academic.thesis_proposals.dynamic_title', [
            'type' => ThesisProposalService::thesisTypeLabel((string) $record->thesis_type),
        ]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var ThesisProposal $record */
        $record = $this->record;

        return __('academic.thesis_proposals.dynamic_subheading', [
            'type' => ThesisProposalService::thesisTypeLabel((string) $record->thesis_type),
        ]);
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
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            Action::make('create')
                ->label(__('academic.thesis_proposals.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisProposalResource::canCreate())
                ->url(static fn (): string => ThesisProposalResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.thesis_proposals.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ThesisProposalResource::canEdit($this->record))
                ->url(fn (): string => ThesisProposalResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('approve')
                ->label(__('academic.thesis_proposals.actions.approve'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => ThesisProposalResource::canEdit($this->record)
                    && (string) $this->record->status !== ThesisProposal::STATUS_APPROVED)
                ->url(fn (): string => ThesisProposalResource::getUrl('approve', ['record' => $this->record], panel: 'academic')),

            DeleteAction::make()
                ->label(__('academic.thesis_proposals.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => ThesisProposalResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalHeading(__('academic.thesis_proposals.modals.delete.heading'))
                ->modalDescription(__('academic.thesis_proposals.modals.delete.description'))
                ->successNotificationTitle(__('academic.thesis_proposals.notifications.deleted'))
                ->successRedirectUrl(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),
        ];
    }
}
