<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalStage;
use App\Services\Academic\ThesisProposalWorkflowService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Add Exam Schedule page ({record}/jadwal-ujian/tambah)
 * inside ThesisProposalResource, keeping Jadwal Ujian highlighted.
 *
 * @property-read Schema $form
 */
class CreateThesisProposalExam extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected string $view = 'filament.academic.pages.thesis-proposals.form-thesis-proposal-exam';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public bool $hasUnmetRequirements = false;

    public string $unmetStageName = '';

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.exams.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.exams.form_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.exams.breadcrumbs.create');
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

        $defaultStageId = $workflow->resolveDefaultExamStageId();

        $this->form->fill([
            'thesis_proposal_stage_id' => $defaultStageId,
            'is_retake' => false,
            'room_type' => ThesisProposalExam::ROOM_TYPE_OFFLINE,
            'exam_date' => now()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $this->refreshRequirementWarning($defaultStageId);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof ThesisProposal && ThesisProposalResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        app(ThesisProposalWorkflowService::class)->saveProposalExam($proposal, $state);

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.exams.notifications.created'))
            ->send();

        $this->redirect(ThesisProposalResource::getUrl('exams', ['record' => $this->record], panel: 'academic'));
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
                ->url(fn (): string => ThesisProposalResource::getUrl('exams', ['record' => $this->record], panel: 'academic')),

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
            ->components(ManageThesisProposalExams::buildExamFormComponents(
                $proposal,
                function (mixed $state): void {
                    $this->refreshRequirementWarning(is_numeric($state) ? (int) $state : null);
                },
            ));
    }

    protected function refreshRequirementWarning(?int $stageId): void
    {
        if ($stageId === null || $stageId <= 0 || ! $this->record instanceof ThesisProposal) {
            $this->hasUnmetRequirements = false;
            $this->unmetStageName = '';

            return;
        }

        $stage = ThesisProposalStage::query()->find($stageId);
        $this->unmetStageName = (string) ($stage?->name ?? '');
        $this->hasUnmetRequirements = app(ThesisProposalWorkflowService::class)
            ->hasUnmetStageRequirements($this->record, $stageId);
    }
}
