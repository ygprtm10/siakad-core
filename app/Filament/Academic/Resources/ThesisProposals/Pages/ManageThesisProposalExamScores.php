<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use App\Services\Academic\ThesisProposalWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Record Sub-Navigation Page inside ThesisProposalResource:
 * Nilai Ujian ({record}/nilai-ujian).
 *
 * Displays an empty red alert when no exam schedules exist, or per-exam examiner x component
 * score matrices with Edit / Simpan / Batal mode and auto-calculated weighted Nilai Total.
 */
class ManageThesisProposalExamScores extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.thesis-proposals.manage-thesis-proposal-exam-scores';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public bool $hasExams = false;

    public bool $isEditing = false;

    /**
     * @var list<array{id: int, code: ?string, name: string, weight: float, weight_formatted: string, header_label: string}>
     */
    public array $components = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $examsMatrix = [];

    /**
     * Mutable numeric score inputs keyed by [examId][employeeId][componentId].
     *
     * @var array<int, array<int, array<int, string|null>>>
     */
    public array $scoreInputs = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.subnav.exam_scores');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.exam_scores.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.exam_scores.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.subnav.exam_scores');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $this->summaryViewData = app(ThesisProposalWorkflowService::class)->buildProposalSummaryHeader($proposal);
        $this->reloadMatrix();
    }

    public function canManage(): bool
    {
        return $this->record instanceof ThesisProposal
            && ThesisProposalResource::canEdit($this->record);
    }

    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        if (! $this->hasExams) {
            return;
        }

        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->reloadMatrix();
    }

    /**
     * Recalculate per-examiner weighted totals and per-exam averages live during editing.
     */
    public function updatedScoreInputs(): void
    {
        $service = app(ThesisProposalGradingAndRulesService::class);

        foreach ($this->examsMatrix as $examIndex => $exam) {
            $examId = (int) $exam['exam_id'];
            $totals = [];

            foreach ($exam['examiners'] as $examinerIndex => $examiner) {
                $empId = (int) $examiner['employee_id'];
                $rowInputs = $this->scoreInputs[$examId][$empId] ?? [];

                $weighted = $service->computeWeightedTotal($rowInputs, $this->components);
                if ($weighted !== null) {
                    $totals[] = $weighted;
                }

                $this->examsMatrix[$examIndex]['examiners'][$examinerIndex]['weighted_total'] = $weighted;
                $this->examsMatrix[$examIndex]['examiners'][$examinerIndex]['weighted_total_formatted'] = $service->formatScore($weighted);
            }

            $examAvg = $totals !== [] ? round(array_sum($totals) / count($totals), 2) : null;
            $this->examsMatrix[$examIndex]['exam_average'] = $examAvg;
            $this->examsMatrix[$examIndex]['exam_average_formatted'] = $service->formatScore($examAvg);
        }
    }

    /**
     * Validate and save all exam component scores transactionally.
     */
    public function saveScores(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        app(ThesisProposalGradingAndRulesService::class)->saveExamScores(
            proposal: $proposal,
            matrix: $this->scoreInputs,
        );

        $this->isEditing = false;
        $this->reloadMatrix();

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.exam_scores.notifications.saved'))
            ->send();
    }

    /**
     * Register ALL header actions unconditionally; control visibility strictly via ->visible().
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
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.thesis_proposals.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage() && $this->hasExams && ! $this->isEditing)
                ->action('startEditing'),

            Action::make('save')
                ->label(__('academic.thesis_proposals.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->hasExams && $this->isEditing)
                ->action('saveScores'),

            Action::make('cancel')
                ->label(__('academic.thesis_proposals.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->visible(fn (): bool => $this->hasExams && $this->isEditing)
                ->action('cancelEditing'),
        ];
    }

    /**
     * Reload exam score matrices and sync mutable $scoreInputs from DB.
     */
    protected function reloadMatrix(): void
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        $payload = app(ThesisProposalGradingAndRulesService::class)->buildExamScoresMatrix($proposal);

        $this->hasExams = (bool) $payload['has_exams'];
        $this->components = $payload['components'];
        $this->examsMatrix = $payload['exams'];

        $inputs = [];
        foreach ($this->examsMatrix as $exam) {
            $examId = (int) $exam['exam_id'];
            foreach ($exam['examiners'] as $examiner) {
                $empId = (int) $examiner['employee_id'];
                foreach ($this->components as $component) {
                    $compId = (int) $component['id'];
                    $val = $examiner['scores'][$compId] ?? null;
                    $inputs[$examId][$empId][$compId] = $val !== null
                        ? number_format((float) $val, 2, '.', '')
                        : '';
                }
            }
        }

        $this->scoreInputs = $inputs;
    }
}
