<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

/**
 * Detail page for SIM Akademik Perkuliahan > Data Tugas Akhir > Daftar Tugas Akhir
 * (/academic/list-ta/{record}).
 *
 * Exposes:
 * - Interactive 4-step Progres Tahap stepper with confirmation modal
 * - Read-only Data Tugas Akhir details with File Skripsi (Final) download & Hapus file
 * - Dosen Pembimbing table with Daftar Bimbingan Dosen modal
 * - Reset Tahap header action opening Konfirmasi Reset Tahap simulation modal
 */
class ViewFinalThesis extends ViewRecord
{
    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.final-theses.view-final-thesis';

    /**
     * @var list<array<string, mixed>>
     */
    public array $stageSteps = [];

    /**
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $supervisorSlots = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.subnav.detail');
    }

    public function getTitle(): string|Htmlable
    {
        /** @var FinalThesis $record */
        $record = $this->record;

        return FinalThesisService::thesisTypeLabel((string) $record->thesis_type);
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var FinalThesis $record */
        $record = $this->record;

        return __('academic.final_theses.detail_subheading', [
            'type' => FinalThesisService::thesisTypeLabel((string) $record->thesis_type),
        ]);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->refreshViewState();
    }

    protected function canResetStages(): bool
    {
        return $this->canManage() && $this->record->status === FinalThesis::STATUS_ACTIVE
            && auth()->user()?->canAccessStudyProgram((int) $this->record->student?->study_program_id);
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesis
            && FinalThesisResource::canEdit($this->record);
    }

    /**
     * Refresh all logic-free Blade view properties from the persisted FinalThesis record.
     */
    public function refreshViewState(): void
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record->fresh([
            'student.studyProgram',
            'startAcademicPeriod',
            'endAcademicPeriod',
            'advisors.lecturer',
            'examiners.lecturer',
        ]) ?? $this->record;

        $this->record = $thesis;

        $service = app(FinalThesisService::class);
        $this->stageSteps = $service->buildStageProgressStepper($thesis);
        $this->detailViewData = $service->buildThesisDetailViewData($thesis);
        $this->supervisorSlots = $service->buildSupervisorSlotsViewData($thesis);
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
                ->label(__('academic.final_theses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('create')
                ->label(__('academic.final_theses.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => FinalThesisResource::canCreate())
                ->url(static fn (): string => FinalThesisResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.final_theses.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->record instanceof FinalThesis && FinalThesisResource::canEdit($this->record))
                ->url(fn (): string => FinalThesisResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            DeleteAction::make()
                ->label(__('academic.final_theses.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->record instanceof FinalThesis && FinalThesisResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.final_theses.modals.delete.heading'))
                ->modalDescription(__('academic.final_theses.modals.delete.description'))
                ->successNotificationTitle(__('academic.final_theses.notifications.deleted'))
                ->successRedirectUrl(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('resetStages')
                ->label(__('academic.final_theses.actions.reset_stage'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->visible(fn (): bool => $this->canResetStages())
                ->modalHeading(__('academic.final_theses.reset_stage.modal_heading'))
                ->modalWidth('3xl')
                ->modalSubmitActionLabel(__('academic.final_theses.reset_stage.confirm_button'))
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('warning'))
                ->modalContent(fn (): View => view('filament.academic.components.final-thesis-reset-stage-modal', [
                    'simulation' => app(FinalThesisService::class)->buildResetStageSimulation($this->record),
                ]))
                ->action(function (): void {
                    abort_unless($this->canResetStages(), 403);

                    /** @var FinalThesis $thesis */
                    $thesis = $this->record;
                    app(FinalThesisService::class)->resetStages($thesis);
                    $this->refreshViewState();

                    Notification::make()
                        ->success()
                        ->title(__('academic.final_theses.notifications.stage_reset'))
                        ->send();
                }),
        ];
    }

    /**
     * Native Filament 5 confirmation modal to move student to another stage on Progres Tahap.
     */
    public function moveStageAction(): Action
    {
        return Action::make('moveStage')
            ->requiresConfirmation()
            ->color('info')
            ->modalIcon(Heroicon::OutlinedArrowRightCircle)
            ->modalHeading(__('academic.final_theses.stage_progress.confirm_heading'))
            ->modalDescription(static fn (array $arguments): string => __('academic.final_theses.stage_progress.confirm_description', [
                'stage' => (string) ($arguments['stage'] ?? '-'),
            ]))
            ->modalSubmitActionLabel(__('academic.final_theses.stage_progress.confirm_button'))
            ->modalCancelActionLabel(__('academic.actions.cancel'))
            ->action(function (array $arguments): void {
                abort_unless($this->canManage(), 403);

                $targetStage = trim((string) ($arguments['stage'] ?? ''));
                if ($targetStage === '') {
                    return;
                }

                /** @var FinalThesis $thesis */
                $thesis = $this->record;
                app(FinalThesisService::class)->moveToStage($thesis, $targetStage);
                $this->refreshViewState();

                Notification::make()
                    ->success()
                    ->title(__('academic.final_theses.notifications.stage_moved', ['stage' => $targetStage]))
                    ->send();
            });
    }

    /**
     * Native Filament 5 confirmation modal to delete uploaded File Skripsi (Final).
     */
    public function deleteFinalFileAction(): Action
    {
        return Action::make('deleteFinalFile')
            ->requiresConfirmation()
            ->color('danger')
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalHeading(__('academic.final_theses.modals.delete_file.heading'))
            ->modalDescription(__('academic.final_theses.modals.delete_file.description'))
            ->modalSubmitActionLabel(__('academic.final_theses.actions.delete_file'))
            ->modalCancelActionLabel(__('academic.actions.cancel'))
            ->action(function (): void {
                abort_unless($this->canManage(), 403);

                /** @var FinalThesis $thesis */
                $thesis = $this->record;
                app(FinalThesisService::class)->deleteFinalFile($thesis);
                $this->refreshViewState();

                Notification::make()
                    ->success()
                    ->title(__('academic.final_theses.notifications.file_deleted'))
                    ->send();
            });
    }

    /**
     * Native Filament 5 modal displaying Daftar Bimbingan Dosen for a supervisor row.
     */
    public function viewAdviseesAction(): Action
    {
        return Action::make('viewAdvisees')
            ->modalHeading(__('academic.final_theses.advisee_modal.heading'))
            ->modalWidth('3xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.actions.close'))
            ->modalContent(static fn (array $arguments): View => view(
                'filament.academic.components.final-thesis-advisee-list-modal',
                [
                    'adviseeData' => app(FinalThesisService::class)->getLecturerThesisAdviseeList(
                        is_numeric($arguments['employee_id'] ?? null) ? (int) $arguments['employee_id'] : 0,
                    ),
                ],
            ));
    }
}
