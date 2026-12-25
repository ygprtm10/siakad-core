<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervision;
use App\Services\Academic\ThesisProposalService;
use App\Services\Academic\ThesisProposalWorkflowService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;

/**
 * Dedicated Detail view page ({record}/bimbingan-proposal/{supervision})
 * inside ThesisProposalResource, keeping Bimbingan Proposal highlighted.
 */
class ViewThesisProposalSupervision extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected string $view = 'filament.academic.pages.thesis-proposals.view-thesis-proposal-supervision';

    public int $supervisionId = 0;

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free detail payload for the Blade template.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.supervisions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.supervisions.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.supervisions.breadcrumbs.view');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canView($record);
    }

    public function mount(int|string $record, int|string $supervision): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $model = $this->resolveSupervisionRecord($supervision);
        $this->supervisionId = (int) $model->getKey();

        $this->summaryViewData = app(ThesisProposalWorkflowService::class)->buildProposalSummaryHeader($proposal);

        $links = array_values(array_filter((array) ($model->supporting_links ?? []), 'is_string'));
        $attachments = [];
        foreach ((array) ($model->supporting_attachments ?? []) as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }
            $attachments[] = [
                'name' => basename($path),
                'url' => Storage::disk('public')->url($path),
            ];
        }

        $this->detailViewData = [
            'supervision_number' => (int) $model->supervision_number,
            'supervisor_name' => (string) ($model->lecturer?->full_name_with_titles ?? '-'),
            'supervision_date' => app(ThesisProposalService::class)->formatDateLong($model->supervision_date),
            'topic' => (string) $model->topic,
            'is_approved' => (bool) $model->is_approved,
            'approval_label' => $model->is_approved
                ? __('academic.thesis_proposals.supervisions.approved_yes')
                : __('academic.thesis_proposals.supervisions.approved_no'),
            'discussion' => (string) ($model->discussion ?: '-'),
            'links' => $links,
            'attachments' => $attachments,
        ];
    }

    /**
     * Register ALL header actions unconditionally.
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
                ->url(fn (): string => ThesisProposalResource::getUrl('supervisions', ['record' => $this->record], panel: 'academic')),

            Action::make('editSupervision')
                ->label(__('academic.thesis_proposals.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->record instanceof ThesisProposal && ThesisProposalResource::canEdit($this->record))
                ->url(fn (): string => ThesisProposalResource::getUrl('edit-supervision', [
                    'record' => $this->record,
                    'supervision' => $this->supervisionId,
                ], panel: 'academic')),

            Action::make('deleteSupervision')
                ->label(__('academic.thesis_proposals.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->record instanceof ThesisProposal && ThesisProposalResource::canEdit($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.thesis_proposals.supervisions.modals.delete_heading'))
                ->modalDescription(__('academic.thesis_proposals.supervisions.modals.delete_description'))
                ->action(function (): void {
                    abort_unless($this->record instanceof ThesisProposal && ThesisProposalResource::canEdit($this->record), 403);

                    $model = $this->resolveSupervisionRecord($this->supervisionId);
                    $model->delete();

                    Notification::make()
                        ->success()
                        ->title(__('academic.thesis_proposals.supervisions.notifications.deleted'))
                        ->send();

                    $this->redirect(ThesisProposalResource::getUrl('supervisions', ['record' => $this->record], panel: 'academic'));
                }),
        ];
    }

    private function resolveSupervisionRecord(int|string $supervision): ThesisProposalSupervision
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        /** @var ThesisProposalSupervision $model */
        $model = $proposal->supervisions()
            ->with('lecturer')
            ->whereKey($supervision)
            ->firstOrFail();

        return $model;
    }
}
