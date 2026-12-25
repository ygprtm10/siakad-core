<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalExamRequirement;
use App\Services\Academic\ThesisProposalWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Record Sub-Navigation Page inside ThesisProposalResource:
 * Syarat Ujian ({record}/syarat-ujian).
 *
 * Grouped by ThesisProposalStage (e.g. Sidang Proposal) using 100% native Filament 5
 * FileUpload modal + <x-filament::input.checkbox> validation checklist.
 */
class ManageThesisProposalRequirements extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected string $view = 'filament.academic.pages.thesis-proposals.manage-thesis-proposal-requirements';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Grouped stage requirements ready for zero-@php Blade rendering.
     *
     * @var list<array<string, mixed>>
     */
    public array $requirementGroups = [];

    /**
     * Mutable per-requirement check states keyed by requirement_id.
     *
     * @var array<int, array{requirement_id: int, file_path: ?string, link_url: ?string, is_validated: bool}>
     */
    public array $checks = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.subnav.requirements');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.requirements.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.requirements.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.subnav.requirements');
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
        $this->reloadRequirementGroups();
    }

    public function canManage(): bool
    {
        return $this->record instanceof ThesisProposal
            && ThesisProposalResource::canEdit($this->record);
    }

    /**
     * Toggle all validation checkboxes within a stage group.
     */
    public function toggleStageAll(int $stageId): void
    {
        if (! $this->canManage()) {
            return;
        }

        foreach ($this->requirementGroups as $groupIndex => $group) {
            if ((int) ($group['stage_id'] ?? 0) !== $stageId) {
                continue;
            }

            $targetState = ! (bool) ($group['all_validated'] ?? false);
            $this->requirementGroups[$groupIndex]['all_validated'] = $targetState;

            foreach ($group['items'] as $itemIndex => $item) {
                $reqId = (int) $item['requirement_id'];
                if (isset($this->checks[$reqId])) {
                    $this->checks[$reqId]['is_validated'] = $targetState;
                }
                $this->requirementGroups[$groupIndex]['items'][$itemIndex]['is_validated'] = $targetState;
            }
        }
    }

    /**
     * Keep stage-level select-all indicator synchronized when any single row checkbox toggles.
     */
    public function updatedChecks(): void
    {
        foreach ($this->requirementGroups as $groupIndex => $group) {
            $allChecked = ! empty($group['items']);
            foreach ($group['items'] as $itemIndex => $item) {
                $reqId = (int) $item['requirement_id'];
                $checked = (bool) ($this->checks[$reqId]['is_validated'] ?? false);
                $this->requirementGroups[$groupIndex]['items'][$itemIndex]['is_validated'] = $checked;

                if (! $checked) {
                    $allChecked = false;
                }
            }

            $this->requirementGroups[$groupIndex]['all_validated'] = $allChecked;
        }
    }

    /**
     * Persist all requirement validation flags & attachments transactionally via ThesisProposalWorkflowService.
     */
    public function save(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        app(ThesisProposalWorkflowService::class)->saveRequirementChecks(
            proposal: $proposal,
            items: $this->checks,
            userId: Auth::id(),
        );

        $this->reloadRequirementGroups();

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.requirements.notifications.saved'))
            ->send();
    }

    /**
     * Native Filament 5 modal action for uploading a requirement file (jpg, png, pdf, jpeg, max 2 MB)
     * or entering an external link URL per checklist row.
     */
    public function uploadRequirementAction(): Action
    {
        return Action::make('uploadRequirement')
            ->label(__('academic.thesis_proposals.requirements.actions.upload_or_link'))
            ->icon(Heroicon::OutlinedPaperClip)
            ->color('info')
            ->modalWidth('lg')
            ->modalHeading(static function (array $arguments): string {
                $reqId = (int) ($arguments['requirementId'] ?? 0);
                $req = $reqId > 0 ? ThesisProposalExamRequirement::query()->find($reqId) : null;

                return __('academic.thesis_proposals.requirements.modals.upload_heading', [
                    'name' => (string) ($req?->name ?? '-'),
                ]);
            })
            ->modalSubmitActionLabel(__('academic.thesis_proposals.requirements.actions.save_file'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('academic.thesis_proposals.actions.close'))
            ->fillForm(function (array $arguments): array {
                $reqId = (int) ($arguments['requirementId'] ?? 0);
                $row = $this->checks[$reqId] ?? null;

                return [
                    'file_path' => is_array($row) ? ($row['file_path'] ?? null) : null,
                    'link_url' => is_array($row) ? ($row['link_url'] ?? null) : null,
                ];
            })
            ->schema([
                FileUpload::make('file_path')
                    ->label(__('academic.thesis_proposals.requirements.fields.file_upload'))
                    ->disk('public')
                    ->directory('proposal-requirements')
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'application/pdf',
                    ])
                    ->maxSize(2048)
                    ->helperText(__('academic.thesis_proposals.requirements.fields.file_upload_helper'))
                    ->downloadable()
                    ->openable()
                    ->nullable(),

                TextInput::make('link_url')
                    ->label(__('academic.thesis_proposals.requirements.fields.link_url'))
                    ->placeholder(__('academic.thesis_proposals.requirements.fields.link_placeholder'))
                    ->url()
                    ->maxLength(500)
                    ->nullable(),
            ])
            ->action(function (array $data, array $arguments): void {
                abort_unless($this->canManage(), 403);

                $reqId = (int) ($arguments['requirementId'] ?? 0);
                if ($reqId <= 0 || ! isset($this->checks[$reqId])) {
                    return;
                }

                $this->checks[$reqId]['file_path'] = filled($data['file_path'] ?? null)
                    ? (string) $data['file_path']
                    : null;
                $this->checks[$reqId]['link_url'] = filled($data['link_url'] ?? null)
                    ? trim((string) $data['link_url'])
                    : null;

                /** @var ThesisProposal $proposal */
                $proposal = $this->record;
                app(ThesisProposalWorkflowService::class)->saveRequirementChecks(
                    proposal: $proposal,
                    items: [$reqId => $this->checks[$reqId]],
                    userId: Auth::id(),
                );

                $this->reloadRequirementGroups();

                Notification::make()
                    ->success()
                    ->title(__('academic.thesis_proposals.requirements.notifications.file_saved'))
                    ->send();
            });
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
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.thesis_proposals.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->action('save'),
        ];
    }

    /**
     * Reload grouped requirements and sync the mutable $checks map from DB.
     */
    protected function reloadRequirementGroups(): void
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        $groups = app(ThesisProposalWorkflowService::class)->buildRequirementGroups($proposal);
        $this->requirementGroups = $groups;

        $checks = [];
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $reqId = (int) $item['requirement_id'];
                $checks[$reqId] = [
                    'requirement_id' => $reqId,
                    'file_path' => $item['file_path'],
                    'link_url' => $item['link_url'],
                    'is_validated' => (bool) $item['is_validated'],
                ];
            }
        }

        $this->checks = $checks;
    }
}
