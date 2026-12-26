<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
<<<<<<< HEAD
use App\Models\Academic\FinalThesisStageComposition;
use App\Services\Academic\FinalThesisExamAndGradeService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

/**
 * Record Sub-Navigation Page inside FinalThesisResource:
 * Nilai per Tahap ({record}/nilai-per-tahap).
 *
 * Exposes View & Edit modes for Dosen Pembimbing and Dosen Penguji score matrices,
 * Nilai Tahap breakdown + Rincian Perhitungan modal, child links to Riwayat Nilai
 * and Komposisi Nilai, and Aksi confirmation modals (Reset Komposisi & Kosongkan Komposisi).
 */
=======
use App\Services\Academic\FinalThesisService;
use App\Services\Academic\FinalThesisStageGradeService;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

>>>>>>> 329acf9e4b3e2ed6082ed955148d047d5fa174a1
class ManageFinalThesisStageGrades extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-stage-grades';

<<<<<<< HEAD
    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public string $activeStageKey = FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;

    public bool $isEditing = false;

    /**
     * Complete logic-free view payload from FinalThesisExamAndGradeService::buildStageGradesViewData().
     *
     * @var array<string, mixed>
     */
    public array $stageViewData = [];

    /**
     * Mutable supervisor numeric score inputs keyed by [employee_id][component_key].
     *
     * @var array<int, array<string, string|null>>
     */
    public array $supervisorInputs = [];

    /**
     * Mutable examiner numeric score inputs keyed by [employee_id][component_key].
     *
     * @var array<int, array<string, string|null>>
     */
    public array $examinerInputs = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.subnav.stage_grades');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stage_grades.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.stage_grades.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.subnav.stage_grades');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
=======
    public array $data = [];

    #[Locked]
    public array $original = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stage_grades.title');
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

>>>>>>> 329acf9e4b3e2ed6082ed955148d047d5fa174a1
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

<<<<<<< HEAD
        return $record instanceof FinalThesis && FinalThesisResource::canView($record);
=======
        return $record instanceof FinalThesis && FinalThesisResource::canView($record)
            && auth()->user()?->canAccessStudyProgram((int) $record->student?->study_program_id);
>>>>>>> 329acf9e4b3e2ed6082ed955148d047d5fa174a1
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();
<<<<<<< HEAD

        $requestedStage = request()->query('stage');
        if (is_string($requestedStage) && trim($requestedStage) !== '') {
            $this->activeStageKey = trim($requestedStage);
        }

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);
        $this->reloadStageGrades();
=======
        $this->original = app(FinalThesisStageGradeService::class)->state($this->record);
        $this->form->fill(['scores' => $this->original['scores'], 'components' => $this->original['components']]);
>>>>>>> 329acf9e4b3e2ed6082ed955148d047d5fa174a1
    }

    public function canManage(): bool
    {
<<<<<<< HEAD
        return $this->record instanceof FinalThesis
            && FinalThesisResource::canEdit($this->record);
    }

    public function selectStageTab(string $stageKey): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->activeStageKey = trim($stageKey);
        $this->reloadStageGrades();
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
        $this->reloadStageGrades();
    }

    /**
     * Save supervisor & examiner stage scores without mutating KRS grades.
     */
    public function saveScores(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        app(FinalThesisExamAndGradeService::class)->saveStageScores(
            thesis: $thesis,
            stageKey: $this->activeStageKey,
            supervisorMatrix: $this->supervisorInputs,
            examinerMatrix: $this->examinerInputs,
        );

        $this->isEditing = false;
        $this->resetValidation();
        $this->reloadStageGrades();

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.stage_grades.notifications.saved'))
            ->send();
    }

    /**
     * Native Filament 5 modal displaying step-by-step Rincian Perhitungan Nilai Tahap.
     */
    public function viewCalculationDetailsAction(): Action
    {
        return Action::make('viewCalculationDetails')
            ->label(__('academic.final_theses.stage_grades.actions.calculation_details'))
            ->icon(Heroicon::OutlinedCalculator)
            ->color('info')
            ->modalHeading(__('academic.final_theses.stage_grades.modals.calculation_heading'))
            ->modalWidth('2xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.actions.close'))
            ->modalContent(fn (): View => view(
                'filament.academic.components.final-thesis-stage-grade-calculation-modal',
                [
                    'steps' => $this->stageViewData['calculation_steps'] ?? [],
                ],
            ));
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible().
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.stage_grades.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('editData')
                ->label(__('academic.final_theses.stage_grades.actions.edit_data'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage() && ! $this->isEditing)
                ->action('startEditing'),

            Action::make('scoreHistory')
                ->label(__('academic.final_theses.stage_grades.actions.score_history'))
                ->icon(Heroicon::OutlinedClock)
                ->color('primary')
                ->visible(fn (): bool => ! $this->isEditing)
                ->url(fn (): string => FinalThesisResource::getUrl('score-history', [
                    'record' => $this->record,
                    'stage' => $this->activeStageKey,
                ], panel: 'academic')),

            Action::make('stageComposition')
                ->label(__('academic.final_theses.stage_grades.actions.composition'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isEditing)
                ->url(fn (): string => FinalThesisResource::getUrl('stage-composition', [
                    'record' => $this->record,
                    'stage' => $this->activeStageKey,
                ], panel: 'academic')),

            ActionGroup::make([
                Action::make('resetComposition')
                    ->label(__('academic.final_theses.stage_grades.actions.reset_composition'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedArrowPath)
                    ->modalHeading(__('academic.final_theses.stage_grades.modals.reset_heading'))
                    ->modalDescription(__('academic.final_theses.stage_grades.modals.reset_description'))
                    ->modalSubmitActionLabel(__('academic.final_theses.stage_grades.modals.reset_confirm'))
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->action(function (): void {
                        abort_unless($this->canManage(), 403);

                        /** @var FinalThesis $thesis */
                        $thesis = $this->record;
                        app(FinalThesisExamAndGradeService::class)->resetStageComposition(
                            $thesis,
                            $this->activeStageKey,
                        );
                        $this->reloadStageGrades();

                        Notification::make()
                            ->success()
                            ->title(__('academic.final_theses.stage_grades.notifications.composition_reset'))
                            ->send();
                    }),

                Action::make('clearComposition')
                    ->label(__('academic.final_theses.stage_grades.actions.clear_composition'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('academic.final_theses.stage_grades.modals.clear_heading'))
                    ->modalDescription(__('academic.final_theses.stage_grades.modals.clear_description'))
                    ->modalSubmitActionLabel(__('academic.final_theses.stage_grades.modals.clear_confirm'))
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->action(function (): void {
                        abort_unless($this->canManage(), 403);

                        /** @var FinalThesis $thesis */
                        $thesis = $this->record;
                        app(FinalThesisExamAndGradeService::class)->clearStageComposition(
                            $thesis,
                            $this->activeStageKey,
                        );
                        $this->reloadStageGrades();

                        Notification::make()
                            ->success()
                            ->title(__('academic.final_theses.stage_grades.notifications.composition_cleared'))
                            ->send();
                    }),
            ])
                ->label(__('academic.final_theses.stage_grades.actions.action_menu'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button()
                ->visible(fn (): bool => $this->canManage() && ! $this->isEditing),

            Action::make('saveScores')
                ->label(__('academic.final_theses.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action('saveScores'),

            Action::make('cancelEdit')
                ->label(__('academic.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),
        ];
    }

    /**
     * Reload full stage grade matrices and hydrate editable numeric input states.
     */
    protected function reloadStageGrades(): void
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        $payload = app(FinalThesisExamAndGradeService::class)
            ->buildStageGradesViewData($thesis, $this->activeStageKey);

        $this->activeStageKey = (string) $payload['stage_key'];
        $this->stageViewData = $payload;

        $this->supervisorInputs = $this->extractScoreInputsFromMatrix($payload['supervisor_matrix'] ?? []);
        $this->examinerInputs = $this->extractScoreInputsFromMatrix($payload['examiner_matrix'] ?? []);
    }

    /**
     * Extract stringified numeric inputs keyed by [employee_id][component_key] from a role matrix.
     *
     * @param  array<string, mixed>  $matrix
     * @return array<int, array<string, string>>
     */
    private function extractScoreInputsFromMatrix(array $matrix): array
    {
        $inputs = [];
        $lecturers = is_array($matrix['lecturers'] ?? null) ? $matrix['lecturers'] : [];
        $rows = is_array($matrix['rows'] ?? null) ? $matrix['rows'] : [];

        foreach ($lecturers as $lecturer) {
            $empId = (int) ($lecturer['employee_id'] ?? 0);
            if ($empId <= 0) {
                continue;
            }

            foreach ($rows as $row) {
                $compKey = (string) ($row['component_key'] ?? '');
                if ($compKey === '') {
                    continue;
                }

                $val = $row['scores'][$empId] ?? null;
                $inputs[$empId][$compKey] = $val !== null
                    ? number_format((float) $val, 2, '.', '')
                    : '';
            }
        }

        return $inputs;
=======
        return $this->record->status === FinalThesis::STATUS_ACTIVE
            && static::canAccess(['record' => $this->record]) && FinalThesisResource::canEdit($this->record);
    }

    public function form(Schema $schema): Schema
    {
        $labels = __('academic.final_theses.stage_grades');
        $fields = [];
        foreach ($this->original['stages'] as $i => $stage) {
            if (! empty($stage['elements'])) {
                $inputs = [];
                foreach ($stage['elements'] as $j => $element) {
                    $inputs[] = TextInput::make("components.$i.$j")
                        ->label($element['name'].' ('.$element['weight_pct'].'%)')
                        ->numeric()->minValue(0)->maxValue(100)->step(0.01);
                }
                $fields[] = Section::make($stage['name'].' ('.$stage['weight_pct'].'%)')
                    ->description(__('academic.thesis_settings.subtotal').' · '.($this->original['scores'][$i] ?? '—'))
                    ->columns(2)->columnSpanFull()->schema($inputs);

                continue;
            }
            $fields[] = TextInput::make("scores.$i")
                ->label($stage['name'])
                ->helperText(($stage['has_exam'] ? $labels['exam'] : $labels['regular'])
                    .' / '.$labels['weight'].' '.$stage['weight_pct'].'%')
                ->numeric()->minValue(0)->maxValue(100)->step(0.01);
        }

        return $schema->statePath('data')->disabled(! $this->canManage())->components([
            Section::make($labels['score'])->columns(2)->schema($fields),
        ]);
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(['record' => $this->record]), 403);

        return [
            'summary' => app(FinalThesisService::class)->buildThesisSummaryHeader($this->record),
            'labels' => __('academic.final_theses.stage_grades'),
            'preview' => app(FinalThesisStageGradeService::class)->preview($this->original),
        ];
    }

    public function save(FinalThesisStageGradeService $service): void
    {
        abort_unless($this->canManage(), 403);
        $data = $this->form->getState();
        $this->record = $service->save($this->record, $data['scores'] ?? [], $this->original, $data['components'] ?? []);
        $this->original = $service->state($this->record);
        $this->form->fill(['scores' => $this->original['scores'], 'components' => $this->original['components']]);
        Notification::make()->success()->title(__('academic.final_theses.stage_grades.saved'))->send();
>>>>>>> 329acf9e4b3e2ed6082ed955148d047d5fa174a1
    }
}
