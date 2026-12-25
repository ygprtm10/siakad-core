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
 * Nilai Akhir ({record}/nilai-akhir).
 *
 * Renders the Nilai Komponen table (No, Pembimbing Proposal, dynamic weighted components,
 * Nilai Total) with Edit / Simpan / Batal mode and auto-calculated weighted totals.
 */
class ManageThesisProposalFinalScores extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.thesis-proposals.manage-thesis-proposal-final-scores';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public bool $isEditing = false;

    /**
     * @var list<array{id: int, code: ?string, name: string, weight: float, weight_formatted: string, header_label: string}>
     */
    public array $components = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $supervisorsMatrix = [];

    public string $overallAverageFormatted = '-';

    /**
     * Mutable numeric score inputs keyed by [employeeId][componentId].
     *
     * @var array<int, array<int, string|null>>
     */
    public array $scoreInputs = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.subnav.final_scores');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.final_scores.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.final_scores.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.subnav.final_scores');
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

        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->reloadMatrix();
    }

    /**
     * Recalculate per-supervisor weighted totals and overall average live during editing.
     */
    public function updatedScoreInputs(): void
    {
        $service = app(ThesisProposalGradingAndRulesService::class);
        $totals = [];

        foreach ($this->supervisorsMatrix as $index => $supervisor) {
            $empId = (int) $supervisor['employee_id'];
            $rowInputs = $this->scoreInputs[$empId] ?? [];

            $weighted = $service->computeWeightedTotal($rowInputs, $this->components);
            if ($weighted !== null) {
                $totals[] = $weighted;
            }

            $this->supervisorsMatrix[$index]['weighted_total'] = $weighted;
            $this->supervisorsMatrix[$index]['weighted_total_formatted'] = $service->formatScore($weighted);
        }

        $overall = $totals !== [] ? round(array_sum($totals) / count($totals), 2) : null;
        $this->overallAverageFormatted = $service->formatScore($overall);
    }

    /**
     * Validate and save all supervisor component scores transactionally.
     */
    public function saveScores(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        app(ThesisProposalGradingAndRulesService::class)->saveFinalScores(
            proposal: $proposal,
            matrix: $this->scoreInputs,
        );

        $this->isEditing = false;
        $this->reloadMatrix();

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.final_scores.notifications.saved'))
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
                ->visible(fn (): bool => $this->canManage() && ! $this->isEditing)
                ->action('startEditing'),

            Action::make('save')
                ->label(__('academic.thesis_proposals.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action('saveScores'),

            Action::make('cancel')
                ->label(__('academic.thesis_proposals.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),
        ];
    }

    /**
     * Reload supervisor score matrix and sync mutable $scoreInputs from DB.
     */
    protected function reloadMatrix(): void
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        $payload = app(ThesisProposalGradingAndRulesService::class)->buildFinalScoresMatrix($proposal);

        $this->components = $payload['components'];
        $this->supervisorsMatrix = $payload['supervisors'];
        $this->overallAverageFormatted = $payload['overall_average_formatted'];

        $inputs = [];
        foreach ($this->supervisorsMatrix as $supervisor) {
            $empId = (int) $supervisor['employee_id'];
            foreach ($this->components as $component) {
                $compId = (int) $component['id'];
                $val = $supervisor['scores'][$compId] ?? null;
                $inputs[$empId][$compId] = $val !== null
                    ? number_format((float) $val, 2, '.', '')
                    : '';
            }
        }

        $this->scoreInputs = $inputs;
    }
}
