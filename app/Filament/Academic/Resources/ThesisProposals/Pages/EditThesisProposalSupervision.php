<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervision;
use App\Services\Academic\ThesisProposalWorkflowService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Edit Supervision page ({record}/bimbingan-proposal/{supervision}/edit)
 * inside ThesisProposalResource, keeping Bimbingan Proposal highlighted.
 *
 * @property-read Schema $form
 */
class EditThesisProposalSupervision extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected string $view = 'filament.academic.pages.thesis-proposals.form-thesis-proposal-supervision';

    public int $supervisionId = 0;

    public ?int $currentEmployeeId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.supervisions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.supervisions.form_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.supervisions.breadcrumbs.edit');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canEdit($record);
    }

    public function mount(int|string $record, int|string $supervision): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $model = $this->resolveSupervisionRecord($supervision);
        $this->supervisionId = (int) $model->getKey();
        $this->currentEmployeeId = $model->employee_id !== null ? (int) $model->employee_id : null;

        $this->summaryViewData = app(ThesisProposalWorkflowService::class)->buildProposalSummaryHeader($proposal);

        $linkRows = array_map(
            static fn (string $url): array => ['url' => $url],
            array_values(array_filter((array) ($model->supporting_links ?? []), 'is_string')),
        );

        $this->form->fill([
            'supervision_number' => (int) $model->supervision_number,
            'employee_id' => $this->currentEmployeeId,
            'supervision_date' => $model->supervision_date?->format('Y-m-d'),
            'topic' => (string) $model->topic,
            'is_approved' => (bool) $model->is_approved,
            'discussion' => $model->discussion,
            'supporting_links' => $linkRows !== [] ? $linkRows : [['url' => null]],
            'supporting_attachments' => array_values(array_filter((array) ($model->supporting_attachments ?? []), 'is_string')),
        ]);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof ThesisProposal && ThesisProposalResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $model = $this->resolveSupervisionRecord($this->supervisionId);

        app(ThesisProposalWorkflowService::class)->saveSupervision($proposal, $state, $model);

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.supervisions.notifications.updated'))
            ->send();

        $this->redirect(ThesisProposalResource::getUrl('supervisions', ['record' => $this->record], panel: 'academic'));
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

            Action::make('save')
                ->label(__('academic.thesis_proposals.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components(ManageThesisProposalSupervisions::buildSupervisionFormComponents($proposal, $this->currentEmployeeId));
    }

    private function resolveSupervisionRecord(int|string $supervision): ThesisProposalSupervision
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        /** @var ThesisProposalSupervision $model */
        $model = $proposal->supervisions()
            ->whereKey($supervision)
            ->firstOrFail();

        return $model;
    }
}
