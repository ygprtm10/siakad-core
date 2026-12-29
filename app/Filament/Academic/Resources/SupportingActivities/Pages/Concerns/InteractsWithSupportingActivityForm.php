<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages\Concerns;

use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\SupportingActivity;
use App\Services\Academic\SupportingActivityService;
use App\Services\Academic\YudisiumPeriodService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Shared 2-column native Filament 5 form, hierarchical Sebaran Program Studi selector,
 * and transactional save logic for CreateSupportingActivity & EditSupportingActivity.
 *
 * @property-read Schema $form
 */
trait InteractsWithSupportingActivityForm
{
    /**
     * Form state bag for activity fields.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Selected study program IDs for Sebaran Program Studi.
     *
     * @var list<int>
     */
    public array $selectedStudyProgramIds = [];

    /**
     * Pre-computed hierarchical University -> Faculty -> Study Program tree payload.
     *
     * @var array<string, mixed>
     */
    public array $programTreeView = [];

    abstract protected function getEditingActivity(): ?SupportingActivity;

    /**
     * Configure the 2-column native Filament 5 form for SupportingActivity.
     */
    protected function configureActivityForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make(__('supporting_activity.sections.activity_data'))
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    Select::make('unit_key')
                                        ->label(__('supporting_activity.fields.unit'))
                                        ->options(static fn (): array => app(SupportingActivityService::class)->getUnitFilterOptions())
                                        ->searchable()
                                        ->native(false)
                                        ->live()
                                        ->afterStateUpdated(function (mixed $state): void {
                                            if ($this->getEditingActivity() === null && is_string($state) && trim($state) !== '') {
                                                $this->selectedStudyProgramIds = app(SupportingActivityService::class)
                                                    ->resolveLeafStudyProgramIds($state);
                                                $this->refreshProgramTreeView();
                                            }
                                        })
                                        ->required(),

                                    Select::make('ref_academic_period_id')
                                        ->label(__('supporting_activity.fields.academic_period'))
                                        ->placeholder(__('supporting_activity.placeholders.select_period'))
                                        ->options(static fn (): array => app(SupportingActivityService::class)->getAcademicPeriodOptions())
                                        ->searchable()
                                        ->native(false)
                                        ->required(),

                                    Select::make('activity_type_code')
                                        ->label(__('supporting_activity.fields.activity_type'))
                                        ->placeholder(__('supporting_activity.placeholders.select_type'))
                                        ->options(static fn (): array => SupportingActivityService::activityTypeOptions())
                                        ->native(false)
                                        ->required(),

                                    TextInput::make('name')
                                        ->label(__('supporting_activity.fields.name'))
                                        ->maxLength(255)
                                        ->required(),

                                    TextInput::make('name_en')
                                        ->label(__('supporting_activity.fields.name_en'))
                                        ->maxLength(255)
                                        ->nullable(),

                                    TextInput::make('group_name')
                                        ->label(__('supporting_activity.fields.group_name'))
                                        ->maxLength(120)
                                        ->nullable(),
                                ]),

                                Group::make([
                                    TextInput::make('institution_name')
                                        ->label(__('supporting_activity.fields.institution_name'))
                                        ->maxLength(255)
                                        ->required(),

                                    Textarea::make('institution_address')
                                        ->label(__('supporting_activity.fields.institution_address'))
                                        ->rows(3)
                                        ->required(),

                                    DatePicker::make('start_date')
                                        ->label(__('supporting_activity.fields.start_date'))
                                        ->displayFormat('d-m-Y')
                                        ->format('Y-m-d')
                                        ->native(false)
                                        ->nullable(),

                                    DatePicker::make('end_date')
                                        ->label(__('supporting_activity.fields.end_date'))
                                        ->displayFormat('d-m-Y')
                                        ->format('Y-m-d')
                                        ->native(false)
                                        ->afterOrEqual('start_date')
                                        ->nullable(),

                                    TextInput::make('sk_number')
                                        ->label(__('supporting_activity.fields.sk_number'))
                                        ->maxLength(120)
                                        ->nullable(),

                                    DatePicker::make('sk_date')
                                        ->label(__('supporting_activity.fields.sk_date'))
                                        ->displayFormat('d-m-Y')
                                        ->format('Y-m-d')
                                        ->native(false)
                                        ->nullable(),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Toggle all study programs across the entire University.
     */
    public function toggleAllPrograms(): void
    {
        $tree = app(YudisiumPeriodService::class)->buildFacultyProgramTree();
        $allIds = $tree['all_program_ids'];

        if ($allIds === []) {
            $this->refreshProgramTreeView();

            return;
        }

        $selectedLookup = array_flip($this->selectedStudyProgramIds);
        $allSelected = collect($allIds)->every(static fn (int $id): bool => isset($selectedLookup[$id]));

        $this->selectedStudyProgramIds = $allSelected ? [] : $allIds;
        $this->refreshProgramTreeView();
    }

    /**
     * Toggle all study programs belonging to the given faculty.
     */
    public function toggleFacultyPrograms(int $facultyId): void
    {
        $tree = app(YudisiumPeriodService::class)->buildFacultyProgramTree();
        $facultyNode = collect($tree['faculties'])->firstWhere('id', $facultyId);

        if (! is_array($facultyNode)) {
            return;
        }

        $facultyProgramIds = $facultyNode['program_ids'] ?? [];
        if ($facultyProgramIds === []) {
            $this->refreshProgramTreeView();

            return;
        }

        $selectedLookup = array_flip($this->selectedStudyProgramIds);
        $allSelected = collect($facultyProgramIds)->every(static fn (int $id): bool => isset($selectedLookup[$id]));

        if ($allSelected) {
            $removeLookup = array_flip($facultyProgramIds);
            $this->selectedStudyProgramIds = array_values(array_filter(
                $this->selectedStudyProgramIds,
                static fn (int $id): bool => ! isset($removeLookup[$id]),
            ));
        } else {
            $this->selectedStudyProgramIds = array_values(array_unique(array_merge(
                $this->selectedStudyProgramIds,
                $facultyProgramIds,
            )));
        }

        $this->refreshProgramTreeView();
    }

    /**
     * Toggle a single study program checkbox.
     */
    public function toggleProgram(int $programId): void
    {
        if ($programId <= 0) {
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

        $this->refreshProgramTreeView();
    }

    /**
     * Persist the activity & Sebaran Program Studi via SupportingActivityService and redirect to View.
     */
    public function saveActivity(): void
    {
        $editing = $this->getEditingActivity();

        if ($editing instanceof SupportingActivity) {
            abort_unless(SupportingActivityResource::canEdit($editing), 403);
        } else {
            abort_unless(SupportingActivityResource::canCreate(), 403);
        }

        $state = $this->form->getState();
        $selectedIds = array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            $this->selectedStudyProgramIds,
        )));

        $service = app(SupportingActivityService::class);

        try {
            $saved = $editing instanceof SupportingActivity
                ? $service->updateActivity($editing, $state, $selectedIds)
                : $service->createActivity($state, $selectedIds);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            Notification::make()
                ->danger()
                ->title(is_string($message) ? $message : __('supporting_activity.validation.name_required'))
                ->send();

            throw $exception;
        }

        Notification::make()
            ->success()
            ->title($editing instanceof SupportingActivity
                ? __('supporting_activity.notifications.updated')
                : __('supporting_activity.notifications.created'))
            ->send();

        $this->redirect(SupportingActivityResource::getUrl('view', ['record' => $saved], panel: 'academic'));
    }

    /**
     * Rebuild the pre-computed interactive tree payload for zero-@php Blade rendering.
     */
    protected function refreshProgramTreeView(): void
    {
        $this->programTreeView = app(YudisiumPeriodService::class)->buildInteractiveProgramTree(
            selectedProgramIds: $this->selectedStudyProgramIds,
            lockedProgramIds: [],
        );
    }
}
