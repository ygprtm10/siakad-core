<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExam;
use App\Models\Academic\ThesisProposalExamExaminer;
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
 * Dedicated Edit Exam Schedule page ({record}/jadwal-ujian/{exam}/edit)
 * inside ThesisProposalResource, keeping Jadwal Ujian highlighted.
 *
 * @property-read Schema $form
 */
class EditThesisProposalExam extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected string $view = 'filament.academic.pages.thesis-proposals.form-thesis-proposal-exam';

    public int $examId = 0;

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
        return __('academic.thesis_proposals.exams.breadcrumbs.edit');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canEdit($record);
    }

    public function mount(int|string $record, int|string $exam): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $examModel = $this->resolveExamRecord($exam);
        $this->examId = (int) $examModel->getKey();

        $workflow = app(ThesisProposalWorkflowService::class);
        $this->summaryViewData = $workflow->buildProposalSummaryHeader($proposal);

        $formState = [
            'thesis_proposal_stage_id' => (int) $examModel->thesis_proposal_stage_id,
            'is_retake' => (bool) $examModel->is_retake,
            'room_type' => (string) $examModel->room_type,
            'exam_date' => $examModel->exam_date?->format('Y-m-d'),
            'room_id' => $examModel->room_id,
            'meeting_url' => $examModel->meeting_url,
            'start_time' => substr((string) $examModel->start_time, 0, 5),
            'end_time' => substr((string) $examModel->end_time, 0, 5),
        ];

        $orderedExaminers = $examModel->examExaminers->values();
        for ($slot = 1; $slot <= 3; $slot++) {
            /** @var ThesisProposalExamExaminer|null $row */
            $row = $orderedExaminers->get($slot - 1);
            $formState["examiner_{$slot}_id"] = $row instanceof ThesisProposalExamExaminer
                ? (int) $row->employee_id
                : null;
        }

        // Hydrate examiner notes back into slot textareas by employee_id or order
        $examinerNotes = (array) ($examModel->examiner_notes ?? []);
        foreach ($examinerNotes as $idx => $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $note = (string) ($entry['note'] ?? '');
            $empId = filled($entry['employee_id'] ?? null) ? (int) $entry['employee_id'] : null;

            $matchedSlot = null;
            if ($empId !== null) {
                for ($slot = 1; $slot <= 3; $slot++) {
                    if (($formState["examiner_{$slot}_id"] ?? null) === $empId) {
                        $matchedSlot = $slot;
                        break;
                    }
                }
            }

            $targetSlot = $matchedSlot ?? ($idx + 1);
            if ($targetSlot >= 1 && $targetSlot <= 3) {
                $formState["examiner_note_{$targetSlot}"] = $note;
            }
        }

        // Hydrate supervisor notes keyed by employee_id
        foreach ((array) ($examModel->supervisor_notes ?? []) as $entry) {
            if (! is_array($entry) || ! filled($entry['employee_id'] ?? null)) {
                continue;
            }
            $formState['supervisor_note_'.(int) $entry['employee_id']] = (string) ($entry['note'] ?? '');
        }

        $this->form->fill($formState);
        $this->refreshRequirementWarning((int) $examModel->thesis_proposal_stage_id);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof ThesisProposal && ThesisProposalResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $examModel = $this->resolveExamRecord($this->examId);

        app(ThesisProposalWorkflowService::class)->saveProposalExam($proposal, $state, $examModel);

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.exams.notifications.updated'))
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

    private function resolveExamRecord(int|string $exam): ThesisProposalExam
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        /** @var ThesisProposalExam $model */
        $model = $proposal->exams()
            ->with(['examExaminers', 'stage', 'room'])
            ->whereKey($exam)
            ->firstOrFail();

        return $model;
    }
}
