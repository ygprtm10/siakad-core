<?php

namespace App\Filament\Academic\Resources\YudisiumPeriods\Pages\Concerns;

use App\Filament\Academic\Resources\YudisiumPeriods\YudisiumPeriodResource;
use App\Models\Academic\YudisiumPeriod;
use App\Services\Academic\YudisiumPeriodService;
use App\Services\Academic\YudisiumService;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Shared 2-column form schema, interactive hierarchical study program tree,
 * smart participant lock enforcement, and save logic for CreateYudisiumPeriod & EditYudisiumPeriod.
 *
 * @property-read Schema $form
 */
trait InteractsWithYudisiumPeriodForm
{
    /**
     * Unified form state for the 2-column period fields.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Whether the period being edited already has registered participants.
     */
    public bool $hasParticipants = false;

    /**
     * Currently selected study program IDs.
     *
     * @var list<int>
     */
    public array $selectedStudyProgramIds = [];

    /**
     * Locked study program IDs that already have >= 1 YudisiumApplication in this period.
     *
     * @var list<int>
     */
    public array $lockedStudyProgramIds = [];

    /**
     * Pre-computed hierarchical University -> Faculty -> Study Program tree for zero-@php Blade rendering.
     *
     * @var array<string, mixed>
     */
    public array $programTreeView = [];

    /**
     * Inline validation error shown via native Filament callout when zero study programs are selected.
     */
    public ?string $studyProgramError = null;

    abstract protected function getEditingPeriod(): ?YudisiumPeriod;

    /**
     * Configure the 2-column native Filament 5 form matching Pengaturan Periode Yudisium.
     */
    protected function configurePeriodForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    Select::make('ref_academic_period_id')
                                        ->label(__('yudisium.periods.fields.academic_period'))
                                        ->placeholder(__('yudisium.periods.placeholders.select_period'))
                                        ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                                        ->searchable()
                                        ->native(false)
                                        ->required(fn (): bool => ! $this->hasParticipants)
                                        ->disabled(fn (): bool => $this->hasParticipants)
                                        ->dehydrated(fn (): bool => ! $this->hasParticipants),

                                    TextInput::make('name')
                                        ->label(__('yudisium.periods.fields.name'))
                                        ->helperText(__('yudisium.periods.helpers.name_example'))
                                        ->maxLength(150)
                                        ->required(fn (): bool => ! $this->hasParticipants)
                                        ->disabled(fn (): bool => $this->hasParticipants)
                                        ->dehydrated(fn (): bool => ! $this->hasParticipants),

                                    Select::make('status')
                                        ->label(__('yudisium.periods.fields.status'))
                                        ->options(static fn (): array => YudisiumPeriodService::statusOptions())
                                        ->selectablePlaceholder(false)
                                        ->native(false)
                                        ->required(fn (): bool => ! $this->hasParticipants)
                                        ->disabled(fn (): bool => $this->hasParticipants)
                                        ->dehydrated(fn (): bool => ! $this->hasParticipants),
                                ]),

                                Group::make([
                                    DatePicker::make('registration_start_date')
                                        ->label(__('yudisium.periods.fields.registration_start_date'))
                                        ->displayFormat('d-m-Y')
                                        ->format('Y-m-d')
                                        ->native(false)
                                        ->required(),

                                    DatePicker::make('registration_end_date')
                                        ->label(__('yudisium.periods.fields.registration_end_date'))
                                        ->displayFormat('d-m-Y')
                                        ->format('Y-m-d')
                                        ->native(false)
                                        ->afterOrEqual('registration_start_date')
                                        ->required(),

                                    Checkbox::make('auto_graduation_predicate')
                                        ->label(__('yudisium.periods.fields.auto_graduation_predicate'))
                                        ->default(true),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Toggle all unlocked study programs across the entire University.
     */
    public function toggleAllPrograms(): void
    {
        $tree = app(YudisiumPeriodService::class)->buildFacultyProgramTree();
        $lockedLookup = array_flip($this->lockedStudyProgramIds);

        $unlockedIds = array_values(array_filter(
            $tree['all_program_ids'],
            static fn (int $id): bool => ! isset($lockedLookup[$id]),
        ));

        if ($unlockedIds === []) {
            $this->refreshProgramTreeView();

            return;
        }

        $selectedLookup = array_flip($this->selectedStudyProgramIds);
        $allUnlockedSelected = collect($unlockedIds)->every(
            static fn (int $id): bool => isset($selectedLookup[$id]),
        );

        if ($allUnlockedSelected) {
            $this->selectedStudyProgramIds = array_values($this->lockedStudyProgramIds);
        } else {
            $this->selectedStudyProgramIds = array_values(array_unique(array_merge(
                $this->lockedStudyProgramIds,
                $tree['all_program_ids'],
            )));
        }

        $this->studyProgramError = null;
        $this->refreshProgramTreeView();
    }

    /**
     * Toggle all unlocked study programs belonging to the given faculty.
     */
    public function toggleFacultyPrograms(int $facultyId): void
    {
        $tree = app(YudisiumPeriodService::class)->buildFacultyProgramTree();
        $facultyNode = collect($tree['faculties'])->firstWhere('id', $facultyId);

        if (! is_array($facultyNode)) {
            return;
        }

        $lockedLookup = array_flip($this->lockedStudyProgramIds);
        $facultyProgramIds = $facultyNode['program_ids'] ?? [];
        $unlockedFacultyIds = array_values(array_filter(
            $facultyProgramIds,
            static fn (int $id): bool => ! isset($lockedLookup[$id]),
        ));

        if ($unlockedFacultyIds === []) {
            $this->refreshProgramTreeView();

            return;
        }

        $selectedLookup = array_flip($this->selectedStudyProgramIds);
        $allUnlockedSelected = collect($unlockedFacultyIds)->every(
            static fn (int $id): bool => isset($selectedLookup[$id]),
        );

        if ($allUnlockedSelected) {
            $unlockedLookup = array_flip($unlockedFacultyIds);
            $this->selectedStudyProgramIds = array_values(array_filter(
                $this->selectedStudyProgramIds,
                static fn (int $id): bool => ! isset($unlockedLookup[$id]) || isset($lockedLookup[$id]),
            ));
        } else {
            $this->selectedStudyProgramIds = array_values(array_unique(array_merge(
                $this->selectedStudyProgramIds,
                $unlockedFacultyIds,
                $this->lockedStudyProgramIds,
            )));
        }

        $this->studyProgramError = null;
        $this->refreshProgramTreeView();
    }

    /**
     * Toggle a single unlocked study program; locked programs cannot be unchecked.
     */
    public function toggleProgram(int $programId): void
    {
        if ($programId <= 0 || in_array($programId, $this->lockedStudyProgramIds, true)) {
            $this->refreshProgramTreeView();

            return;
        }

        if (in_array($programId, $this->selectedStudyProgramIds, true)) {
            $this->selectedStudyProgramIds = array_values(array_filter(
                $this->selectedStudyProgramIds,
                static fn (int $id): bool => $id !== $programId,
            ));
        } else {
            $this->selectedStudyProgramIds[] = $programId;
            $this->selectedStudyProgramIds = array_values(array_unique($this->selectedStudyProgramIds));
        }

        $this->studyProgramError = null;
        $this->refreshProgramTreeView();
    }

    /**
     * Validate form fields & study program selection, persist via YudisiumPeriodService, and redirect to View.
     */
    public function savePeriod(): void
    {
        $editing = $this->getEditingPeriod();

        if ($editing instanceof YudisiumPeriod) {
            abort_unless(YudisiumPeriodResource::canEdit($editing), 403);
        } else {
            abort_unless(YudisiumPeriodResource::canCreate(), 403);
        }

        $state = $this->form->getState();

        $effectiveSelectedIds = array_values(array_unique(array_merge(
            array_map(static fn (mixed $id): int => (int) $id, $this->selectedStudyProgramIds),
            $this->lockedStudyProgramIds,
        )));

        if ($effectiveSelectedIds === []) {
            $this->studyProgramError = __('yudisium.periods.validation.study_programs_required');
            $this->addError('selectedStudyProgramIds', $this->studyProgramError);

            Notification::make()
                ->danger()
                ->title($this->studyProgramError)
                ->send();

            return;
        }

        $this->studyProgramError = null;
        $service = app(YudisiumPeriodService::class);

        try {
            $saved = $editing instanceof YudisiumPeriod
                ? $service->updatePeriod($editing, $state, $effectiveSelectedIds)
                : $service->createPeriod($state, $effectiveSelectedIds);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();
            $this->studyProgramError = is_string($message)
                ? $message
                : __('yudisium.periods.validation.study_programs_required');

            Notification::make()
                ->danger()
                ->title($this->studyProgramError)
                ->send();

            throw $exception;
        }

        Notification::make()
            ->success()
            ->title($editing instanceof YudisiumPeriod
                ? __('yudisium.periods.notifications.updated')
                : __('yudisium.periods.notifications.created'))
            ->send();

        $this->redirect(YudisiumPeriodResource::getUrl('view', ['record' => $saved], panel: 'academic'));
    }

    /**
     * Rebuild the pre-computed tree payload for zero-@php Blade rendering.
     */
    protected function refreshProgramTreeView(): void
    {
        $this->programTreeView = app(YudisiumPeriodService::class)->buildInteractiveProgramTree(
            selectedProgramIds: $this->selectedStudyProgramIds,
            lockedProgramIds: $this->lockedStudyProgramIds,
        );
    }
}
