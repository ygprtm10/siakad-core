<?php

namespace App\Filament\Academic\Resources\OutcomeManagements\Pages;

use App\Filament\Academic\Resources\OutcomeManagements\OutcomeManagementResource;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCplIndicator;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\UniversityCpl;
use App\Services\Academic\OutcomeManagementService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Detail Page 2: Manajemen CPL ({record}/manajemen-cpl) inside OutcomeManagementResource
 * left record sub-navigation. Reuses and extends study_program_cpls so every CPL managed here
 * immediately appears in Mata Kuliah > Pemetaan CPL, adds inline "+" Performance Indicators (IK),
 * Edit CPL modal, and chain dropdown (Petakan CPL Umum modal & Hapus CPL).
 *
 * NOTE: The "Aksi" dropdown button on Manajemen CPL is intentionally omitted per scope and
 * deferred to the next prompt.
 */
class ManageCurriculumCpls extends Page
{
    use InteractsWithRecord;

    protected static string $resource = OutcomeManagementResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected string $view = 'filament.academic.pages.outcome-managements.manage-curriculum-cpls';

    /**
     * Hierarchical CPL + IK rows hydrated from OutcomeManagementService.
     *
     * @var list<array<string, mixed>>
     */
    public array $cplRows = [];

    /**
     * Localized category select options for inline IK creation.
     *
     * @var array<string, string>
     */
    public array $categoryOptions = [];

    /**
     * Active parent CPL ID for which the inline "+" Indikator Kinerja (IK) form row is open.
     */
    public ?int $addingIndicatorForCplId = null;

    /**
     * Live form payload for inline Indikator Kinerja (IK) creation.
     *
     * @var array{code: string, description_id: string, description_en: string, category: string}
     */
    public array $indicatorForm = [
        'code' => '',
        'description_id' => '',
        'description_en' => '',
        'category' => '',
    ];

    /**
     * Target CPL summary data when the "Pemetaan CPL Prodi -> CPL Umum" modal is open.
     *
     * @var array{id: int, code: string, description_id: string}|null
     */
    public ?array $mappingTargetCpl = null;

    /**
     * Selected UniversityCpl ID inside the "Pemetaan CPL Prodi -> CPL Umum" radio table.
     */
    public ?int $selectedUniversityCplId = null;

    /**
     * University name and active UniversityCpl rows for the mapping modal.
     *
     * @var array{university_name: string, items: list<array<string, mixed>>}
     */
    public array $universityCplModalData = [
        'university_name' => '',
        'items' => [],
    ];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.outcome_management.sub_navigation.cpls');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.outcome_management.cpl.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.outcome_management.sub_navigation.cpls');
    }

    /**
     * Authorize access using the parent OutcomeManagementResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof StudyProgramCurriculum) {
            return false;
        }

        return OutcomeManagementResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if ($this->record instanceof StudyProgramCurriculum) {
            $this->record->loadMissing('studyProgram');
        }

        $this->categoryOptions = OutcomeManagementService::cplCategories();
        $this->refreshHierarchy();
    }

    /**
     * Determine whether the authenticated user may manage CPL and IK records.
     */
    public function canManage(): bool
    {
        return OutcomeManagementResource::canManageOutcomes();
    }

    /**
     * Prepare logic-free Curriculum Summary Strip payload for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return app(StudyProgramCurriculumService::class)->buildSummaryStripData($curriculum);
    }

    /**
     * Reload the CPL + IK hierarchy and modal university CPL data cleanly.
     */
    public function refreshHierarchy(): void
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $service = app(OutcomeManagementService::class);

        $this->cplRows = $service->buildCplHierarchyData($curriculum);
        $this->universityCplModalData = $service->buildUniversityCplModalData();
    }

    /**
     * Open the inline indented Indikator Kinerja (IK) form directly beneath a CPL row.
     */
    public function startAddIndicator(int $cplId): void
    {
        abort_unless($this->canManage(), 403);

        $this->resetValidation();
        $this->addingIndicatorForCplId = $cplId;
        $this->indicatorForm = [
            'code' => '',
            'description_id' => '',
            'description_en' => '',
            'category' => '',
        ];
    }

    /**
     * Close and reset the inline Indikator Kinerja (IK) form row.
     */
    public function cancelAddIndicator(): void
    {
        $this->addingIndicatorForCplId = null;
        $this->indicatorForm = [
            'code' => '',
            'description_id' => '',
            'description_en' => '',
            'category' => '',
        ];
        $this->resetValidation();
    }

    /**
     * Validate and save the inline Indikator Kinerja (IK) row under its parent CPL.
     */
    public function saveIndicator(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->addingIndicatorForCplId === null) {
            return;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $cpl = $curriculum->programCplsQuery()
            ->whereKey($this->addingIndicatorForCplId)
            ->firstOrFail();

        $validated = $this->validate(
            [
                'indicatorForm.code' => [
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('study_program_cpl_indicators', 'code')
                        ->where('study_program_cpl_id', $cpl->getKey()),
                ],
                'indicatorForm.description_id' => ['required', 'string'],
                'indicatorForm.description_en' => ['nullable', 'string'],
                'indicatorForm.category' => ['nullable', 'string', Rule::in(array_keys(OutcomeManagementService::cplCategories()))],
            ],
            [
                'indicatorForm.code.required' => __('academic.curriculum_management.outcome_management.cpl.validation.ik_code_required'),
                'indicatorForm.code.unique' => __('academic.curriculum_management.outcome_management.cpl.validation.duplicate_ik_code', [
                    'code' => trim((string) ($this->indicatorForm['code'] ?? '')),
                ]),
                'indicatorForm.description_id.required' => __('academic.curriculum_management.outcome_management.cpl.validation.ik_description_required'),
            ],
        );

        try {
            app(OutcomeManagementService::class)->createCplIndicator($cpl, $validated['indicatorForm']);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->warning()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->cancelAddIndicator();
        $this->refreshHierarchy();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.ik_created'))
            ->send();
    }

    /**
     * Open the native Filament modal for mapping a Study Program CPL to a University CPL (CPL Umum).
     */
    public function openMapUniversityCplModal(int $cplId): void
    {
        abort_unless($this->canManage(), 403);

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $cpl = $curriculum->programCplsQuery()
            ->whereKey($cplId)
            ->firstOrFail();

        $this->universityCplModalData = app(OutcomeManagementService::class)->buildUniversityCplModalData();
        $this->mappingTargetCpl = [
            'id' => (int) $cpl->getKey(),
            'code' => (string) $cpl->code,
            'description_id' => (string) $cpl->description_id,
        ];
        $this->selectedUniversityCplId = $cpl->university_cpl_id !== null
            ? (int) $cpl->university_cpl_id
            : null;

        $this->dispatch('open-modal', id: 'map-university-cpl-modal');
    }

    /**
     * Close the "Pemetaan CPL Prodi -> CPL Umum" modal and clear selection state.
     */
    public function closeMapUniversityCplModal(): void
    {
        $this->mappingTargetCpl = null;
        $this->selectedUniversityCplId = null;

        $this->dispatch('close-modal', id: 'map-university-cpl-modal');
    }

    /**
     * Apply the chosen University CPL (CPL Umum) onto the target Study Program CPL.
     */
    public function confirmMapUniversityCpl(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->mappingTargetCpl === null) {
            return;
        }

        if ($this->selectedUniversityCplId === null) {
            Notification::make()
                ->warning()
                ->title(__('academic.curriculum_management.outcome_management.cpl.validation.select_university_cpl'))
                ->send();

            return;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $prodiCpl = $curriculum->programCplsQuery()
            ->whereKey($this->mappingTargetCpl['id'])
            ->firstOrFail();

        $universityCpl = UniversityCpl::query()
            ->where('is_active', true)
            ->findOrFail($this->selectedUniversityCplId);

        try {
            app(OutcomeManagementService::class)->mapToUniversityCpl($prodiCpl, $universityCpl);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->closeMapUniversityCplModal();
        $this->refreshHierarchy();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.mapped_to_university'))
            ->send();
    }

    /**
     * Filament Action modal for editing a Study Program CPL row.
     */
    public function editCplAction(): Action
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return Action::make('editCpl')
            ->modalHeading(__('academic.curriculum_management.outcome_management.cpl.modals.edit_heading'))
            ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
            ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
            ->fillForm(function (array $arguments) use ($curriculum): array {
                $cpl = $curriculum->programCplsQuery()
                    ->whereKey((int) ($arguments['cpl_id'] ?? 0))
                    ->firstOrFail();

                return [
                    'code' => (string) $cpl->code,
                    'description_id' => (string) $cpl->description_id,
                    'description_en' => $cpl->description_en,
                    'category' => $cpl->category,
                ];
            })
            ->schema(fn (array $arguments): array => $this->buildCplFormSchema(
                curriculum: $curriculum,
                ignoreId: (int) ($arguments['cpl_id'] ?? 0) ?: null,
            ))
            ->action(function (array $data, array $arguments, OutcomeManagementService $service) use ($curriculum): void {
                abort_unless($this->canManage(), 403);

                $cpl = $curriculum->programCplsQuery()
                    ->whereKey((int) ($arguments['cpl_id'] ?? 0))
                    ->firstOrFail();

                try {
                    $service->updateProgramCpl($cpl, $data);
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();

                    return;
                }

                $this->refreshHierarchy();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.updated'))
                    ->send();
            });
    }

    /**
     * Filament Action confirmation modal for deleting a Study Program CPL and its child IK rows.
     */
    public function deleteCplAction(): Action
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return Action::make('deleteCpl')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(__('academic.curriculum_management.outcome_management.cpl.modals.delete_heading'))
            ->modalDescription(__('academic.curriculum_management.outcome_management.cpl.modals.delete_description'))
            ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.delete'))
            ->action(function (array $arguments, OutcomeManagementService $service) use ($curriculum): void {
                abort_unless($this->canManage(), 403);

                $cplId = (int) ($arguments['cpl_id'] ?? 0);
                $cpl = $curriculum->programCplsQuery()
                    ->whereKey($cplId)
                    ->firstOrFail();

                $service->deleteProgramCpl($cpl);

                if ($this->addingIndicatorForCplId === $cplId) {
                    $this->cancelAddIndicator();
                }

                $this->refreshHierarchy();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.deleted'))
                    ->send();
            });
    }

    /**
     * Filament Action modal for editing a saved Performance Indicator (IK) row.
     */
    public function editIndicatorAction(): Action
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return Action::make('editIndicator')
            ->modalHeading(__('academic.curriculum_management.outcome_management.cpl.modals.edit_ik_heading'))
            ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
            ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
            ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
            ->fillForm(function (array $arguments) use ($curriculum): array {
                $indicator = $this->findScopedIndicator($curriculum, (int) ($arguments['indicator_id'] ?? 0));

                return [
                    'code' => (string) $indicator->code,
                    'description_id' => (string) $indicator->description_id,
                    'description_en' => $indicator->description_en,
                    'category' => $indicator->category,
                ];
            })
            ->schema(function (array $arguments) use ($curriculum): array {
                $indicator = $this->findScopedIndicator($curriculum, (int) ($arguments['indicator_id'] ?? 0));

                return [
                    TextInput::make('code')
                        ->label(__('academic.curriculum_management.outcome_management.cpl.fields.ik_code'))
                        ->maxLength(30)
                        ->required()
                        ->rule(
                            Rule::unique('study_program_cpl_indicators', 'code')
                                ->where('study_program_cpl_id', $indicator->study_program_cpl_id)
                                ->ignore($indicator->getKey()),
                        ),

                    Textarea::make('description_id')
                        ->label(__('academic.curriculum_management.outcome_management.cpl.fields.ik_description_id'))
                        ->rows(3)
                        ->required(),

                    Textarea::make('description_en')
                        ->label(__('academic.curriculum_management.outcome_management.cpl.fields.ik_description_en'))
                        ->rows(3)
                        ->nullable(),

                    Select::make('category')
                        ->label(__('academic.curriculum_management.outcome_management.cpl.fields.category'))
                        ->options(OutcomeManagementService::cplCategories())
                        ->placeholder(__('academic.curriculum_management.outcome_management.cpl.placeholders.category'))
                        ->native(false)
                        ->nullable(),
                ];
            })
            ->action(function (array $data, array $arguments, OutcomeManagementService $service) use ($curriculum): void {
                abort_unless($this->canManage(), 403);

                $indicator = $this->findScopedIndicator($curriculum, (int) ($arguments['indicator_id'] ?? 0));

                try {
                    $service->updateCplIndicator($indicator, $data);
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->danger()
                        ->title($exception->getMessage())
                        ->send();

                    return;
                }

                $this->refreshHierarchy();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.ik_updated'))
                    ->send();
            });
    }

    /**
     * Filament Action confirmation modal for deleting a Performance Indicator (IK) row.
     */
    public function deleteIndicatorAction(): Action
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return Action::make('deleteIndicator')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(__('academic.curriculum_management.outcome_management.cpl.modals.delete_ik_heading'))
            ->modalDescription(__('academic.curriculum_management.outcome_management.cpl.modals.delete_ik_description'))
            ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.delete'))
            ->action(function (array $arguments, OutcomeManagementService $service) use ($curriculum): void {
                abort_unless($this->canManage(), 403);

                $indicator = $this->findScopedIndicator($curriculum, (int) ($arguments['indicator_id'] ?? 0));
                $service->deleteCplIndicator($indicator);

                $this->refreshHierarchy();

                Notification::make()
                    ->success()
                    ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.ik_deleted'))
                    ->send();
            });
    }

    /**
     * Register all header actions unconditionally (strictly NO "Aksi" dropdown on Manajemen CPL).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.outcome_management.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => OutcomeManagementResource::getUrl('index')),

            Action::make('createCpl')
                ->label(__('academic.curriculum_management.outcome_management.actions.add_data'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => OutcomeManagementResource::canManageOutcomes())
                ->modalHeading(__('academic.curriculum_management.outcome_management.cpl.modals.create_heading'))
                ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->schema($this->buildCplFormSchema($curriculum, null))
                ->action(function (array $data, OutcomeManagementService $service) use ($curriculum): void {
                    abort_unless($this->canManage(), 403);

                    try {
                        $service->createProgramCpl($curriculum, $data);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        return;
                    }

                    $this->refreshHierarchy();

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.created'))
                        ->send();
                }),
        ];
    }

    /**
     * Build the 4-field CPL modal form schema shared by Create and Edit CPL modals.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function buildCplFormSchema(StudyProgramCurriculum $curriculum, ?int $ignoreId): array
    {
        return [
            TextInput::make('code')
                ->label(__('academic.curriculum_management.outcome_management.cpl.fields.code'))
                ->placeholder(__('academic.curriculum_management.outcome_management.cpl.placeholders.code'))
                ->maxLength(30)
                ->required()
                ->rule(
                    Rule::unique('study_program_cpls', 'code')
                        ->where('study_program_id', $curriculum->study_program_id)
                        ->where('curriculum_year', $curriculum->curriculum_year)
                        ->ignore($ignoreId),
                ),

            Textarea::make('description_id')
                ->label(__('academic.curriculum_management.outcome_management.cpl.fields.description_id'))
                ->rows(3)
                ->required(),

            Textarea::make('description_en')
                ->label(__('academic.curriculum_management.outcome_management.cpl.fields.description_en'))
                ->rows(3)
                ->nullable(),

            Select::make('category')
                ->label(__('academic.curriculum_management.outcome_management.cpl.fields.category'))
                ->options(OutcomeManagementService::cplCategories())
                ->placeholder(__('academic.curriculum_management.outcome_management.cpl.placeholders.category'))
                ->native(false)
                ->nullable(),
        ];
    }

    /**
     * Resolve a Performance Indicator (IK) scoped strictly to the current curriculum's CPLs.
     */
    private function findScopedIndicator(
        StudyProgramCurriculum $curriculum,
        int $indicatorId,
    ): StudyProgramCplIndicator {
        return StudyProgramCplIndicator::query()
            ->whereKey($indicatorId)
            ->whereHas(
                'cpl',
                static fn ($query) => $query
                    ->where('study_program_id', $curriculum->study_program_id)
                    ->where('curriculum_year', $curriculum->curriculum_year),
            )
            ->firstOrFail();
    }
}
