<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\RequirementVerificationStatus;
use App\Filament\Spmb\Concerns\HasApplicantSelectionSummary;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefRequirementType;
use App\Services\Admission\SelectionRequirementScoringService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;

/**
 * SEVIMA-style Kelengkapan Syarat page (set_syaratseleksi) under Seleksi displaying
 * a single applicant's summary and one-click requirement verification checklist by stage type.
 */
class ApplicantRequirementChecklistPage extends Page implements HasTable
{
    use HasApplicantSelectionSummary;
    use InteractsWithTable;

    protected static ?string $slug = 'applicant-requirement-checklist';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.applicant-requirement-checklist-page';

    #[Url(as: 'applicant')]
    public ?int $selectedApplicantId = null;

    #[Url(as: 'type')]
    public ?int $selectedRequirementTypeId = null;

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
        return __('spmb.selection.checklist.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.selection.checklist.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.selection.checklist.subheading');
    }

    public function mount(): void
    {
        if ($this->selectedApplicantId === null) {
            $firstId = Applicant::query()
                ->orderBy('registration_number')
                ->value('id');

            $this->selectedApplicantId = $firstId !== null ? (int) $firstId : null;
        }

        if ($this->selectedRequirementTypeId === null) {
            $defaultTypeId = RefRequirementType::query()
                ->where('code', 'ADM')
                ->value('id')
                ?? RefRequirementType::query()->orderBy('code')->value('id');

            $this->selectedRequirementTypeId = $defaultTypeId !== null ? (int) $defaultTypeId : null;
        }
    }

    public function updatedSelectedApplicantId(): void
    {
        unset($this->cachedSchemas['applicantSummaryInfolist']);
        $this->resetTable();
    }

    public function updatedSelectedRequirementTypeId(): void
    {
        $this->resetTable();
    }

    /**
     * Native Filament 5 top searchable applicant selector and requirement type selector.
     */
    public function selectorForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.selection.common.applicant_selector_label'))
                ->columns(2)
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
                    Select::make('selectedRequirementTypeId')
                        ->label(__('spmb.selection.checklist.requirement_type_label'))
                        ->options(static fn (): array => RefRequirementType::query()
                            ->orderBy('code')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (): void {
                            $this->resetTable();
                        }),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncChecklist')
                ->label(__('spmb.selection.checklist.actions.sync_checklist'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => $this->selectedApplicant !== null && $this->selectedRequirementTypeId !== null)
                ->action(function (): void {
                    $applicant = $this->selectedApplicant;

                    if ($applicant === null || $this->selectedRequirementTypeId === null) {
                        return;
                    }

                    $created = app(SelectionRequirementScoringService::class)
                        ->ensureChecklistForApplicant($applicant, $this->selectedRequirementTypeId);

                    Notification::make()
                        ->title($created > 0
                            ? __('spmb.selection.checklist.notifications.synced', ['count' => $created])
                            : __('spmb.selection.checklist.notifications.already_synced'))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('spmb.selection.checklist.table_heading'))
            ->query(fn (): Builder => AdmissionApplicantRequirement::query()
                ->with(['selectionRequirement', 'requirementType'])
                ->where('admission_applicant_id', $this->selectedApplicantId ?? 0)
                ->when(
                    $this->selectedRequirementTypeId !== null,
                    fn (Builder $query): Builder => $query->where('ref_requirement_type_id', $this->selectedRequirementTypeId),
                ))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('selectionRequirement.name')
                    ->label(__('spmb.selection.checklist.columns.requirement'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (AdmissionApplicantRequirement $record): ?string => $record->requirementType?->name),
                TextColumn::make('document_display')
                    ->label(__('spmb.selection.checklist.columns.document'))
                    ->state(static function (AdmissionApplicantRequirement $record): string {
                        if (filled($record->file_path)) {
                            return basename((string) $record->file_path);
                        }

                        if (filled($record->selected_option)) {
                            return (string) $record->selected_option;
                        }

                        return __('spmb.selection.common.no_document');
                    })
                    ->badge()
                    ->color(static fn (AdmissionApplicantRequirement $record): string => filled($record->file_path)
                        ? 'info'
                        : (filled($record->selected_option) ? 'primary' : 'gray'))
                    ->url(static fn (AdmissionApplicantRequirement $record): ?string => filled($record->file_path)
                        ? Storage::disk('public')->url($record->file_path)
                        : null, shouldOpenInNewTab: true),
                TextColumn::make('verification_status')
                    ->label(__('spmb.selection.checklist.columns.status'))
                    ->badge(),
                TextColumn::make('requirement_points')
                    ->label(__('spmb.selection.checklist.columns.requirement_points'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('choice_points')
                    ->label(__('spmb.selection.checklist.columns.choice_points'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('notes')
                    ->label(__('spmb.selection.checklist.columns.notes'))
                    ->limit(35)
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('accept')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.checklist.actions.accept'))
                    ->label(__('spmb.selection.checklist.actions.accept'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->action(function (AdmissionApplicantRequirement $record): void {
                        $this->applyQuickStatus($record, RequirementVerificationStatus::Accepted);
                    }),
                Action::make('revision')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.checklist.actions.revision'))
                    ->label(__('spmb.selection.checklist.actions.revision'))
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('warning')
                    ->action(function (AdmissionApplicantRequirement $record): void {
                        $this->applyQuickStatus($record, RequirementVerificationStatus::Revision);
                    }),
                Action::make('reject')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.checklist.actions.reject'))
                    ->label(__('spmb.selection.checklist.actions.reject'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->action(function (AdmissionApplicantRequirement $record): void {
                        $this->applyQuickStatus($record, RequirementVerificationStatus::Rejected);
                    }),
                Action::make('editPoints')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.checklist.actions.edit_points'))
                    ->label(__('spmb.selection.checklist.actions.edit_points'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('gray')
                    ->fillForm(static fn (AdmissionApplicantRequirement $record): array => [
                        'verification_status' => $record->verification_status->value,
                        'selected_option' => $record->selected_option,
                        'requirement_points' => $record->requirement_points,
                        'choice_points' => $record->choice_points,
                        'notes' => $record->notes,
                    ])
                    ->schema([
                        Select::make('verification_status')
                            ->label(__('spmb.selection.requirements.fields.verification_status'))
                            ->options(RequirementVerificationStatus::class)
                            ->required(),
                        TextInput::make('selected_option')
                            ->label(__('spmb.selection.requirements.fields.selected_option'))
                            ->maxLength(150),
                        TextInput::make('requirement_points')
                            ->label(__('spmb.selection.requirements.fields.requirement_points'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(1000)
                            ->step(0.01)
                            ->required(),
                        TextInput::make('choice_points')
                            ->label(__('spmb.selection.requirements.fields.choice_points'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(1000)
                            ->step(0.01)
                            ->required(),
                        Textarea::make('notes')
                            ->label(__('spmb.selection.requirements.fields.notes'))
                            ->maxLength(255)
                            ->rows(3),
                    ])
                    ->action(static function (AdmissionApplicantRequirement $record, array $data): void {
                        $record->forceFill([
                            'verification_status' => $data['verification_status'],
                            'selected_option' => filled($data['selected_option'] ?? null) ? trim((string) $data['selected_option']) : null,
                            'requirement_points' => round((float) ($data['requirement_points'] ?? 0), 2),
                            'choice_points' => round((float) ($data['choice_points'] ?? 0), 2),
                            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                            'verified_by' => Auth::id(),
                            'verified_at' => now(),
                        ])->save();

                        Notification::make()
                            ->title(__('spmb.selection.requirements.notifications.updated'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * Persist a one-click verification status update on a checklist requirement item.
     */
    private function applyQuickStatus(
        AdmissionApplicantRequirement $record,
        RequirementVerificationStatus $status,
    ): void {
        $record->forceFill([
            'verification_status' => $status,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ])->save();

        Notification::make()
            ->title(__('spmb.selection.checklist.notifications.status_updated', [
                'status' => $status->getLabel(),
            ]))
            ->color($status->getColor() ?? 'success')
            ->send();
    }
}
