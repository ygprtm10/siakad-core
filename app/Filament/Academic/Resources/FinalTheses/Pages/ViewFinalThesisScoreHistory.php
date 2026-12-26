<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisStageComposition;
use App\Services\Academic\FinalThesisExamAndGradeService;
use App\Services\Academic\FinalThesisService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Child Page 1 under Nilai per Tahap:
 * Riwayat Nilai ({record}/nilai-per-tahap/riwayat-nilai).
 *
 * Keeps Nilai per Tahap active in the left sub-navigation while letting admins
 * inspect chronological exam attempts, examiner score snapshots, and examiner notes.
 *
 * @property-read Schema $form
 */
class ViewFinalThesisScoreHistory extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected string $view = 'filament.academic.pages.final-theses.view-final-thesis-score-history';

    /**
     * Native Filament 5 form state holding selected_exam_id.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public string $activeStageKey = FinalThesisStageComposition::STAGE_KEY_LATEST_EXAM;

    /**
     * Logic-free score history payload.
     *
     * @var array<string, mixed>
     */
    public array $historyViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.score_history.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.score_history.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.score_history.title');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $requestedStage = request()->query('stage');
        if (is_string($requestedStage) && trim($requestedStage) !== '') {
            $this->activeStageKey = trim($requestedStage);
        }

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);
        $this->reloadHistoryData(null);

        $this->form->fill([
            'selected_exam_id' => $this->historyViewData['selected_exam_id'] ?? null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Select::make('selected_exam_id')
                    ->label(__('academic.final_theses.score_history.fields.history_select'))
                    ->placeholder(fn (): string => ! empty($this->historyViewData['has_exams'])
                        ? __('academic.final_theses.score_history.placeholders.select_exam')
                        : __('academic.final_theses.score_history.placeholders.no_exam'))
                    ->options(fn (): array => is_array($this->historyViewData['exam_options'] ?? null)
                        ? $this->historyViewData['exam_options']
                        : [])
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $examId = is_numeric($state) && (int) $state > 0 ? (int) $state : null;
                        $this->reloadHistoryData($examId);
                    })
                    ->nullable(),
            ]);
    }

    public function selectStageTab(string $stageKey): void
    {
        $this->activeStageKey = trim($stageKey);
        $this->reloadHistoryData(null);
        $this->form->fill([
            'selected_exam_id' => null,
        ]);
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToStageGrades')
                ->label(__('academic.final_theses.score_history.actions.back'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => FinalThesisResource::getUrl('stage-grades', [
                    'record' => $this->record,
                    'stage' => $this->activeStageKey,
                ], panel: 'academic')),
        ];
    }

    protected function reloadHistoryData(?int $selectedExamId): void
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        $payload = app(FinalThesisExamAndGradeService::class)
            ->buildScoreHistoryData($thesis, $this->activeStageKey, $selectedExamId);

        $this->activeStageKey = (string) $payload['stage_key'];
        $this->historyViewData = $payload;
    }
}
