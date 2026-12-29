<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages\Concerns;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationManagementService;
use App\Services\Academic\YudisiumPeriodService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Shared 2-column form schema, live eligible graduate counts tree, and save logic
 * for CreateGraduationGroup & EditGraduationGroup inside GraduationPeriodResource.
 *
 * @property-read Schema $form
 */
trait InteractsWithGraduationGroupForm
{
    /**
     * Form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Logic-free 2-column GraduationPeriod summary strip payload.
     *
     * @var array{name: string, academic_period_name: string}
     */
    public array $summaryViewData = [
        'name' => '-',
        'academic_period_name' => '-',
    ];

    /**
     * Eligible yudisium participant counts per study_program_id.
     *
     * @var array<int, int>
     */
    public array $eligibleCountsByProgram = [];

    /**
     * Selected study program IDs for this graduation group.
     *
     * @var list<int>
     */
    public array $selectedStudyProgramIds = [];

    /**
     * Pre-computed interactive University -> Faculty -> Study Program checkbox tree payload.
     *
     * @var array<string, mixed>
     */
    public array $programTreeView = [];

    /**
     * Live bottom counters (selected_graduates & total_guests).
     *
     * @var array{selected_graduates: int, total_guests: int}
     */
    public array $countersView = [
        'selected_graduates' => 0,
        'total_guests' => 0,
    ];

    /**
     * Inline validation message shown via native callout when zero study programs are selected.
     */
    public ?string $studyProgramError = null;

    abstract protected function getEditingGroup(): ?GraduationGroup;

    /**
     * Build the 2-column native Filament 5 form for Tambah / Edit Kelompok Wisuda.
     */
    protected function configureGroupForm(Schema $schema): Schema
    {
        $timeOptions = app(GraduationManagementService::class)->getTimeSlotOptions();

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make(__('graduation_period.groups.sections.group_info'))
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    TextInput::make('name')
                                        ->label(__('graduation_period.groups.fields.name'))
                                        ->maxLength(150)
                                        ->required(),

                                    DatePicker::make('ceremony_date')
                                        ->label(__('graduation_period.groups.fields.ceremony_date'))
                                        ->displayFormat('d-m-Y')
                                        ->format('Y-m-d')
                                        ->native(false)
                                        ->required(),

                                    TextInput::make('venue')
                                        ->label(__('graduation_period.groups.fields.venue'))
                                        ->maxLength(255)
                                        ->required(),

                                    Select::make('start_time')
                                        ->label(__('graduation_period.groups.fields.start_time'))
                                        ->options($timeOptions)
                                        ->searchable()
                                        ->native(false)
                                        ->live()
                                        ->required(),

                                    Select::make('end_time')
                                        ->label(__('graduation_period.groups.fields.end_time'))
                                        ->options($timeOptions)
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->rule(static function (Get $get): \Closure {
                                            return static function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                                $start = trim((string) ($get('start_time') ?? ''));
                                                $end = trim((string) ($value ?? ''));

                                                if ($start !== '' && $end !== '' && strcmp($end, $start) <= 0) {
                                                    $fail(__('graduation_period.groups.validation.end_time_after_start'));
                                                }
                                            };
                                        }),
                                ]),

                                Group::make([
                                    TextInput::make('invitations_per_participant')
                                        ->label(__('graduation_period.groups.fields.invitations_per_participant'))
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->default(2)
                                        ->live()
                                        ->afterStateUpdated(fn (): mixed => $this->refreshGroupCounters())
                                        ->required(),

                                    TextInput::make('seat_capacity')
                                        ->label(__('graduation_period.groups.fields.seat_capacity'))
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->default(0)
                                        ->required(),

                                    TextInput::make('persons_per_invitation')
                                        ->label(__('graduation_period.groups.fields.persons_per_invitation'))
                                        ->numeric()
                                        ->integer()
                                        ->minValue(1)
                                        ->default(1)
                                        ->live()
                                        ->afterStateUpdated(fn (): mixed => $this->refreshGroupCounters())
                                        ->required(),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Toggle all study programs across the University.
     */
    public function toggleAllPrograms(): void
    {
        $tree = app(YudisiumPeriodService::class)->buildFacultyProgramTree();
        $allIds = $tree['all_program_ids'];

        if ($allIds === []) {
            $this->refreshGroupTreeAndCounters();

            return;
        }

        $selectedLookup = array_flip($this->selectedStudyProgramIds);
        $allSelected = collect($allIds)->every(static fn (int $id): bool => isset($selectedLookup[$id]));

        $this->selectedStudyProgramIds = $allSelected ? [] : $allIds;
        $this->studyProgramError = null;
        $this->refreshGroupTreeAndCounters();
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

        $facultyIds = $facultyNode['program_ids'] ?? [];

        if ($facultyIds === []) {
            return;
        }

        $selectedLookup = array_flip($this->selectedStudyProgramIds);
        $allFacultySelected = collect($facultyIds)->every(static fn (int $id): bool => isset($selectedLookup[$id]));

        if ($allFacultySelected) {
            $facultyLookup = array_flip($facultyIds);
            $this->selectedStudyProgramIds = array_values(array_filter(
                $this->selectedStudyProgramIds,
                static fn (int $id): bool => ! isset($facultyLookup[$id]),
            ));
        } else {
            $this->selectedStudyProgramIds = array_values(array_unique(array_merge(
                $this->selectedStudyProgramIds,
                $facultyIds,
            )));
        }

        $this->studyProgramError = null;
        $this->refreshGroupTreeAndCounters();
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

        $this->studyProgramError = null;
        $this->refreshGroupTreeAndCounters();
    }

    /**
     * Validate form fields + study programs, persist via GraduationManagementService, and redirect to ViewGraduationGroup.
     */
    public function saveGroup(): void
    {
        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;
        abort_unless(GraduationPeriodResource::canEdit($graduation), 403);

        $state = $this->form->getState();

        $programIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $this->selectedStudyProgramIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($programIds === []) {
            $this->studyProgramError = __('graduation_period.groups.validation.study_programs_required');
            $this->addError('selectedStudyProgramIds', $this->studyProgramError);

            Notification::make()
                ->danger()
                ->title($this->studyProgramError)
                ->send();

            return;
        }

        $this->studyProgramError = null;
        $editing = $this->getEditingGroup();

        try {
            $saved = app(GraduationManagementService::class)->saveGraduationGroup(
                graduation: $graduation,
                data: $state,
                studyProgramIds: $programIds,
                group: $editing,
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            if (is_string($message)) {
                $this->studyProgramError = $message;

                Notification::make()
                    ->danger()
                    ->title($message)
                    ->send();
            }

            throw $exception;
        }

        Notification::make()
            ->success()
            ->title($editing instanceof GraduationGroup
                ? __('graduation_period.notifications.group_updated')
                : __('graduation_period.notifications.group_created'))
            ->send();

        $this->redirect(GraduationPeriodResource::getUrl('view-group', [
            'record' => $graduation,
            'group' => $saved,
        ], panel: 'academic'));
    }

    /**
     * Rebuild both the checkbox tree view-model and bottom live counters.
     */
    protected function refreshGroupTreeAndCounters(): void
    {
        $service = app(GraduationManagementService::class);
        $this->programTreeView = $service->buildInteractiveGroupProgramTree(
            selectedProgramIds: $this->selectedStudyProgramIds,
            eligibleCounts: $this->eligibleCountsByProgram,
        );

        $this->refreshGroupCounters();
    }

    /**
     * Recompute only the bottom live counters whenever invitation settings or checkboxes change.
     */
    protected function refreshGroupCounters(): void
    {
        $invitationsPerParticipant = is_numeric($this->data['invitations_per_participant'] ?? null)
            ? (int) $this->data['invitations_per_participant']
            : 0;
        $personsPerInvitation = is_numeric($this->data['persons_per_invitation'] ?? null)
            ? (int) $this->data['persons_per_invitation']
            : 1;

        $this->countersView = app(GraduationManagementService::class)->computeGroupSummaryCounters(
            selectedProgramIds: $this->selectedStudyProgramIds,
            eligibleCounts: $this->eligibleCountsByProgram,
            invitationsPerParticipant: $invitationsPerParticipant,
            personsPerInvitation: $personsPerInvitation,
        );
    }
}
