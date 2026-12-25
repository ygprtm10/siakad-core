<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\SelectionPassingStatus;
use App\Filament\Spmb\Concerns\HasApplicantSelectionSummary;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\AdmissionTrackSelectionComposition;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefSelectionComposition;
use App\Models\Reference\RefSelectionType;
use App\Services\Admission\SelectionScoreService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;

/**
 * SEVIMA-style Pengisian Nilai page (set_nilaiseleksi) under Seleksi for managing
 * per-applicant selection stages, weighted score compositions, and passing decisions.
 */
class ApplicantScoreEntryPage extends Page implements HasTable
{
    use HasApplicantSelectionSummary;
    use InteractsWithTable;

    protected static ?string $slug = 'applicant-score-entry';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.applicant-score-entry-page';

    #[Url(as: 'applicant')]
    public ?int $selectedApplicantId = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.selection');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection.score_entry.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.selection.score_entry.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.selection.score_entry.subheading');
    }

    public function mount(): void
    {
        if ($this->selectedApplicantId === null) {
            $firstId = Applicant::query()
                ->orderBy('registration_number')
                ->value('id');

            $this->selectedApplicantId = $firstId !== null ? (int) $firstId : null;
        }
    }

    public function updatedSelectedApplicantId(): void
    {
        unset($this->cachedSchemas['applicantSummaryInfolist']);
        $this->resetTable();
    }

    /**
     * Native Filament 5 top searchable applicant selector schema.
     */
    public function selectorForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.selection.common.applicant_selector_label'))
                ->columnSpanFull()
                ->schema([
                    Select::make('selectedApplicantId')
                        ->label(__('spmb.selection.common.applicant_selector_label'))
                        ->placeholder(__('spmb.selection.common.applicant_selector_placeholder'))
                        ->options(fn (): array => $this->getApplicantSelectOptions())
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (): void {
                            unset($this->cachedSchemas['applicantSummaryInfolist']);
                            $this->resetTable();
                        }),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addStage')
                ->label(__('spmb.selection.score_entry.actions.add_stage'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('primary')
                ->visible(fn (): bool => $this->selectedApplicant !== null)
                ->schema(fn (): array => [
                    Select::make('ref_selection_type_id')
                        ->label(__('spmb.selection.score_entry.fields.selection_type'))
                        ->options(fn (): array => $this->getAvailableSelectionTypeOptions())
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('exam_number')
                        ->label(__('spmb.selection.score_entry.fields.exam_number'))
                        ->maxLength(40),
                    ...$this->buildCompositionAndScoreFields(),
                ])
                ->action(function (array $data): void {
                    $applicant = $this->selectedApplicant;

                    if ($applicant === null) {
                        return;
                    }

                    app(SelectionScoreService::class)->upsertSelectionScore(
                        applicant: $applicant,
                        selectionTypeId: (int) $data['ref_selection_type_id'],
                        attributes: [
                            'exam_number' => $data['exam_number'] ?? null,
                            'composition_scores' => $data['composition_scores'] ?? [],
                            'score' => $data['score'] ?? null,
                            'passing_status' => $data['passing_status'] ?? SelectionPassingStatus::Pending->value,
                            'document_path' => $data['document_path'] ?? null,
                            'notes' => $data['notes'] ?? null,
                        ],
                    );

                    Notification::make()
                        ->title(__('spmb.selection.score_entry.notifications.added'))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('spmb.selection.score_entry.table_heading'))
            ->query(fn () => AdmissionApplicantSelection::query()
                ->with(['selectionType'])
                ->where('admission_applicant_id', $this->selectedApplicantId ?? 0))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('selectionType.name')
                    ->label(__('spmb.selection.score_entry.columns.selection_name'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (AdmissionApplicantSelection $record): ?string => filled($record->exam_number)
                        ? sprintf('%s: %s', __('spmb.selection.scores.columns.exam_number'), $record->exam_number)
                        : null),
                TextColumn::make('formatted_compositions')
                    ->label(__('spmb.selection.score_entry.columns.compositions'))
                    ->wrap(),
                TextColumn::make('score')
                    ->label(__('spmb.selection.score_entry.columns.final_score'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? number_format((float) $state, 2, ',', '.') : '-')
                    ->weight(FontWeight::Bold)
                    ->alignEnd(),
                TextColumn::make('passing_status')
                    ->label(__('spmb.selection.score_entry.columns.passing_status'))
                    ->formatStateUsing(static fn (SelectionPassingStatus $state): string => __('spmb.selection.passing_statuses_process.'.$state->value))
                    ->badge()
                    ->color(static fn (SelectionPassingStatus $state): string => (string) $state->getColor()),
                TextColumn::make('document_path')
                    ->label(__('spmb.selection.score_entry.columns.document'))
                    ->formatStateUsing(static fn (?string $state): string => filled($state)
                        ? __('spmb.selection.common.view_document')
                        : __('spmb.selection.common.no_document'))
                    ->badge()
                    ->color(static fn (?string $state): string => filled($state) ? 'info' : 'gray')
                    ->url(static fn (AdmissionApplicantSelection $record): ?string => filled($record->document_path)
                        ? Storage::disk('public')->url($record->document_path)
                        : null, shouldOpenInNewTab: true),
                TextColumn::make('notes')
                    ->label(__('spmb.selection.score_entry.columns.notes'))
                    ->limit(40)
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('editScore')
                    ->color('warning')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.score_entry.actions.edit_score'))
                    ->label(__('spmb.selection.score_entry.actions.edit_score'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->fillForm(fn (AdmissionApplicantSelection $record): array => [
                        'exam_number' => $record->exam_number,
                        'composition_scores' => $this->resolveInitialCompositions($record),
                        'score' => $record->score,
                        'passing_status' => $record->passing_status->value,
                        'document_path' => $record->document_path,
                        'notes' => $record->notes,
                    ])
                    ->schema(fn (): array => [
                        TextInput::make('exam_number')
                            ->label(__('spmb.selection.score_entry.fields.exam_number'))
                            ->maxLength(40),
                        ...$this->buildCompositionAndScoreFields(),
                    ])
                    ->action(function (AdmissionApplicantSelection $record, array $data): void {
                        $applicant = $this->selectedApplicant;

                        if ($applicant === null) {
                            return;
                        }

                        app(SelectionScoreService::class)->upsertSelectionScore(
                            applicant: $applicant,
                            selectionTypeId: (int) $record->ref_selection_type_id,
                            attributes: [
                                'exam_number' => $data['exam_number'] ?? null,
                                'composition_scores' => $data['composition_scores'] ?? [],
                                'score' => $data['score'] ?? null,
                                'passing_status' => $data['passing_status'] ?? SelectionPassingStatus::Pending->value,
                                'document_path' => $data['document_path'] ?? null,
                                'notes' => $data['notes'] ?? null,
                            ],
                        );

                        Notification::make()
                            ->title(__('spmb.selection.score_entry.notifications.saved'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * Build reusable modal schema fields for weighted score compositions, final score, passing status, document, and notes.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function buildCompositionAndScoreFields(): array
    {
        $compositionMap = RefSelectionComposition::query()
            ->orderBy('code')
            ->pluck('name', 'id')
            ->all();

        return [
            Repeater::make('composition_scores')
                ->label(__('spmb.selection.score_entry.fields.compositions'))
                ->schema([
                    Select::make('composition_id')
                        ->label(__('spmb.selection.score_entry.fields.composition_id'))
                        ->options($compositionMap)
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(static function (?string $state, Set $set) use ($compositionMap): void {
                            if (filled($state) && isset($compositionMap[(int) $state])) {
                                $set('composition_name', $compositionMap[(int) $state]);
                            }
                        }),
                    TextInput::make('composition_name')
                        ->label(__('spmb.selection.score_entry.fields.composition_name'))
                        ->required()
                        ->maxLength(120),
                    TextInput::make('weight')
                        ->label(__('spmb.selection.score_entry.fields.weight'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->step(0.01)
                        ->default(50),
                    TextInput::make('score')
                        ->label(__('spmb.selection.score_entry.fields.component_score'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(1000)
                        ->step(0.01),
                ])
                ->columns(2)
                ->defaultItems(0)
                ->columnSpanFull(),
            TextInput::make('score')
                ->label(__('spmb.selection.score_entry.fields.final_score'))
                ->numeric()
                ->minValue(0)
                ->maxValue(1000)
                ->step(0.01),
            Select::make('passing_status')
                ->label(__('spmb.selection.score_entry.fields.passing_status'))
                ->options([
                    SelectionPassingStatus::Pending->value => __('spmb.selection.passing_statuses_process.pending'),
                    SelectionPassingStatus::Passed->value => __('spmb.selection.passing_statuses_process.passed'),
                    SelectionPassingStatus::Failed->value => __('spmb.selection.passing_statuses_process.failed'),
                ])
                ->default(SelectionPassingStatus::Pending->value)
                ->required(),
            FileUpload::make('document_path')
                ->label(__('spmb.selection.score_entry.fields.document_path'))
                ->disk('public')
                ->directory('spmb/selection-documents')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(4096),
            Textarea::make('notes')
                ->label(__('spmb.selection.score_entry.fields.notes'))
                ->maxLength(255)
                ->rows(2)
                ->columnSpanFull(),
        ];
    }

    /**
     * Resolve initial composition rows from the selection record or its track's configured compositions.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveInitialCompositions(AdmissionApplicantSelection $record): array
    {
        if (is_array($record->composition_scores) && $record->composition_scores !== []) {
            return $record->composition_scores;
        }

        $applicant = $this->selectedApplicant;

        if ($applicant === null) {
            return [];
        }

        return AdmissionTrackSelectionComposition::query()
            ->with('selectionComposition')
            ->where('admission_track_id', $applicant->admission_track_id)
            ->where('ref_selection_type_id', $record->ref_selection_type_id)
            ->get()
            ->unique('ref_selection_composition_id')
            ->map(static fn (AdmissionTrackSelectionComposition $item): array => [
                'composition_id' => $item->ref_selection_composition_id,
                'composition_name' => $item->selectionComposition?->name ?? '',
                'weight' => (float) $item->weight_percentage,
                'score' => null,
            ])
            ->values()
            ->all();
    }

    /**
     * Build selection type options not yet assigned to the selected applicant.
     *
     * @return array<int, string>
     */
    private function getAvailableSelectionTypeOptions(): array
    {
        $existingIds = $this->selectedApplicantId !== null
            ? AdmissionApplicantSelection::query()
                ->where('admission_applicant_id', $this->selectedApplicantId)
                ->pluck('ref_selection_type_id')
                ->all()
            : [];

        return RefSelectionType::query()
            ->when($existingIds !== [], static fn ($query) => $query->whereNotIn('id', $existingIds))
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (RefSelectionType $type): array => [
                $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
            ])
            ->all();
    }
}
