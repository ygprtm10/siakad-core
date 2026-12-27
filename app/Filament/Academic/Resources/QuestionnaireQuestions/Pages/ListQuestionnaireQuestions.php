<?php

namespace App\Filament\Academic\Resources\QuestionnaireQuestions\Pages;

use App\Filament\Academic\Resources\QuestionnaireQuestions\QuestionnaireQuestionResource;
use App\Models\Academic\QuestionnaireQuestion;
use App\Services\Academic\QuestionnaireMasterService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;

/**
 * List page for SIM Akademik Perkuliahan > Kuesioner > Daftar Pertanyaan
 * (slug: ms-pertanyaanangket) with reactive response-lock callout and Salin Data modal.
 */
class ListQuestionnaireQuestions extends ListRecords
{
    protected static string $resource = QuestionnaireQuestionResource::class;

    protected string $view = 'filament.academic.pages.questionnaires.list-lockable-questionnaire';

    public function getTitle(): string|Htmlable
    {
        return __('questionnaire.questions.title');
    }

    public function updatedTableFilters(): void
    {
        unset($this->isLocked, $this->lockedNoticeMessage);
    }

    public function resolveActivePeriodId(): ?int
    {
        $state = $this->getTableFilterState('ref_academic_period_id');
        $raw = is_array($state) ? ($state['value'] ?? null) : null;

        if (is_numeric($raw) && (int) $raw > 0) {
            return (int) $raw;
        }

        return app(QuestionnaireMasterService::class)->resolveDefaultAcademicPeriodId();
    }

    public function resolveActiveEducationLevelId(): ?int
    {
        $state = $this->getTableFilterState('education_level_id');
        $raw = is_array($state) ? ($state['value'] ?? null) : null;

        if (is_numeric($raw) && (int) $raw > 0) {
            return (int) $raw;
        }

        return app(QuestionnaireMasterService::class)->resolveDefaultEducationLevelId();
    }

    #[Computed]
    public function isLocked(): bool
    {
        $periodId = $this->resolveActivePeriodId();
        $levelId = $this->resolveActiveEducationLevelId();

        if ($periodId === null || $levelId === null) {
            return false;
        }

        return app(QuestionnaireMasterService::class)->isPeriodLockedByResponses($periodId, $levelId);
    }

    #[Computed]
    public function lockedNoticeMessage(): string
    {
        $periodName = app(QuestionnaireMasterService::class)->getPeriodName($this->resolveActivePeriodId());

        return __('questionnaire.locked_callout', ['period' => $periodName]);
    }

    /**
     * Register ALL header actions unconditionally; visibility is controlled exclusively via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('questionnaire.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => QuestionnaireQuestionResource::canCreate() && ! $this->isLocked)
                ->modalHeading(__('questionnaire.questions.modals.create_heading'))
                ->modalWidth('lg')
                ->modalSubmitActionLabel(__('questionnaire.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                ->createAnother(false)
                ->fillForm(fn (): array => [
                    'sort_order' => app(QuestionnaireMasterService::class)->nextQuestionSortOrder(
                        $this->resolveActivePeriodId(),
                        $this->resolveActiveEducationLevelId(),
                    ),
                    'is_essay' => false,
                ])
                ->before(function (CreateAction $action): void {
                    if ($this->isLocked) {
                        Notification::make()
                            ->warning()
                            ->title(__('questionnaire.validation.period_locked'))
                            ->send();

                        $action->halt();
                    }
                })
                ->mutateDataUsing(function (array $data): array {
                    $isEssay = (bool) ($data['is_essay'] ?? false);
                    $data['ref_academic_period_id'] = $this->resolveActivePeriodId();
                    $data['education_level_id'] = $this->resolveActiveEducationLevelId();
                    $data['is_essay'] = $isEssay;
                    $data['question_type'] = $isEssay
                        ? QuestionnaireQuestion::TYPE_OPEN
                        : QuestionnaireQuestion::TYPE_SCALE;
                    $data['is_active'] = true;

                    return $data;
                })
                ->successNotificationTitle(__('questionnaire.questions.notifications.created')),

            Action::make('copyData')
                ->label(__('questionnaire.actions.copy_data'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('warning')
                ->visible(static fn (): bool => QuestionnaireQuestionResource::canCreate())
                ->modalHeading(__('questionnaire.questions.modals.copy_heading'))
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('questionnaire.actions.copy_submit'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedDocumentDuplicate))
                ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                ->schema([
                    Select::make('target_period_id')
                        ->label(__('questionnaire.questions.fields.target_period'))
                        ->options(static fn (): array => app(QuestionnaireMasterService::class)->getAcademicPeriodOptions())
                        ->searchable()
                        ->native(false)
                        ->required(),

                    Select::make('target_education_level_id')
                        ->label(__('questionnaire.questions.fields.target_education_level'))
                        ->options(static fn (): array => app(QuestionnaireMasterService::class)->getEducationLevelOptions())
                        ->default(fn (): ?int => $this->resolveActiveEducationLevelId())
                        ->native(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    abort_unless(QuestionnaireQuestionResource::canCreate(), 403);

                    $sourcePeriodId = (int) ($this->resolveActivePeriodId() ?? 0);
                    $sourceLevelId = (int) ($this->resolveActiveEducationLevelId() ?? 0);
                    $targetPeriodId = (int) ($data['target_period_id'] ?? 0);
                    $targetLevelId = (int) ($data['target_education_level_id'] ?? 0);

                    try {
                        $copiedCount = app(QuestionnaireMasterService::class)->copyQuestions(
                            $sourcePeriodId,
                            $sourceLevelId,
                            $targetPeriodId,
                            $targetLevelId,
                        );
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message) ? $message : __('questionnaire.validation.copy_same_target'))
                            ->send();

                        throw $exception;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('questionnaire.questions.notifications.copied', ['count' => $copiedCount]))
                        ->send();
                }),
        ];
    }
}
