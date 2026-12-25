<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Services\Academic\ThesisProposalWorkflowService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Add Supervision page ({record}/bimbingan-proposal/tambah)
 * inside ThesisProposalResource, keeping Bimbingan Proposal highlighted.
 *
 * @property-read Schema $form
 */
class CreateThesisProposalSupervision extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected string $view = 'filament.academic.pages.thesis-proposals.form-thesis-proposal-supervision';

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
        return __('academic.thesis_proposals.supervisions.breadcrumbs.create');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $workflow = app(ThesisProposalWorkflowService::class);
        $this->summaryViewData = $workflow->buildProposalSummaryHeader($proposal);

        $defaultSupervisorId = $proposal->supervisors()->orderBy('sort_order')->value('employee_id');

        $this->form->fill([
            'supervision_number' => $workflow->nextSupervisionNumber($proposal),
            'employee_id' => $defaultSupervisorId !== null ? (int) $defaultSupervisorId : null,
            'supervision_date' => now()->toDateString(),
            'is_approved' => false,
            'supporting_links' => [['url' => null]],
            'supporting_attachments' => [],
        ]);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof ThesisProposal && ThesisProposalResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        app(ThesisProposalWorkflowService::class)->saveSupervision($proposal, $state);

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.supervisions.notifications.created'))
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
            ->components(ManageThesisProposalSupervisions::buildSupervisionFormComponents($proposal));
    }
}
