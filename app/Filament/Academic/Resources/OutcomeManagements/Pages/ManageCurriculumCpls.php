<?php

namespace App\Filament\Academic\Resources\OutcomeManagements\Pages;

use App\Filament\Academic\Resources\OutcomeManagements\OutcomeManagementResource;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCplIndicator;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\UniversityCpl;
use App\Services\Academic\CurriculumCplExcelService;
use App\Services\Academic\OutcomeManagementService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Throwable;
use UnexpectedValueException;

/**
 * Detail Page 2: Manajemen CPL ({record}/manajemen-cpl) inside OutcomeManagementResource
 * left record sub-navigation. Reuses and extends study_program_cpls so every CPL managed here
 * immediately appears in Mata Kuliah > Pemetaan CPL, adds inline "+" Performance Indicators (IK),
 * Edit CPL modal, chain dropdown (Petakan CPL Umum modal & Hapus CPL), and the "Aksi" dropdown
 * (Tambah CPL Umum, Import Data CPL, Salin Data CPL).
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
     * University/Faculty-grouped General CPL rows for the mapping and bulk-add modals.
     *
     * @var array{university_name: string, groups: list<array<string, mixed>>, items: list<array<string, mixed>>}
     */
    public array $universityCplModalData = [
        'university_name' => '',
        'groups' => [],
        'items' => [],
    ];

    /**
     * Checked UniversityCpl IDs inside the "Tambahkan CPL Umum" multi-select modal.
     *
     * @var list<string>
     */
    public array $selectedAddUniversityCplIds = [];

    /**
     * Master select-all toggle inside the "Tambahkan CPL Umum" modal.
     */
    public bool $selectAllUniversityCpls = false;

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
        $this->universityCplModalData = $service->buildUniversityCplModalData($curriculum);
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

        $this->universityCplModalData = app(OutcomeManagementService::class)->buildUniversityCplModalData($curriculum);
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

        $universityCpl = app(OutcomeManagementService::class)
            ->eligibleGeneralCplsQuery($curriculum)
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
     * Open the native Filament modal for bulk-adding active University CPLs (Tambahkan CPL Umum).
     */
    public function openAddUniversityCplsModal(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $this->universityCplModalData = app(OutcomeManagementService::class)->buildUniversityCplModalData($curriculum);
        $this->selectedAddUniversityCplIds = [];
        $this->selectAllUniversityCpls = false;

        $this->dispatch('open-modal', id: 'add-university-cpls-modal');
    }

    /**
     * Close the "Tambahkan CPL Umum" modal and clear selections.
     */
    public function closeAddUniversityCplsModal(): void
    {
        $this->selectedAddUniversityCplIds = [];
        $this->selectAllUniversityCpls = false;

        $this->dispatch('close-modal', id: 'add-university-cpls-modal');
    }

    /**
     * Synchronize all checkbox items when the select-all checkbox is toggled.
     */
    public function updatedSelectAllUniversityCpls(bool $value): void
    {
        if (! $value) {
            $this->selectedAddUniversityCplIds = [];

            return;
        }

        $this->selectedAddUniversityCplIds = array_values(array_map(
            static fn (array $item): string => (string) $item['id'],
            $this->universityCplModalData['items'],
        ));
    }

    /**
     * Keep the select-all checkbox synchronized when individual university CPL boxes change.
     */
    public function updatedSelectedAddUniversityCplIds(): void
    {
        $totalItems = count($this->universityCplModalData['items']);

        $this->selectAllUniversityCpls = $totalItems > 0
            && count($this->selectedAddUniversityCplIds) === $totalItems;
    }

    /**
     * Persist selected UniversityCpl records into this curriculum's study_program_cpls.
     */
    public function confirmAddUniversityCpls(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->selectedAddUniversityCplIds === []) {
            Notification::make()
                ->warning()
                ->title(__('academic.curriculum_management.outcome_management.cpl.validation.select_university_cpl'))
                ->send();

            return;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $result = app(OutcomeManagementService::class)->addUniversityCpls(
            curriculum: $curriculum,
            universityCplIds: $this->selectedAddUniversityCplIds,
        );

        $this->closeAddUniversityCplsModal();
        $this->refreshHierarchy();

        $notification = Notification::make()
            ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.university_cpls_added', [
                'added' => $result['added'],
                'skipped' => $result['skipped'],
            ]));

        if ($result['added'] > 0) {
            $notification->success();
        } else {
            $notification->warning();
        }

        $notification->send();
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
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalCancelActionLabel(__('academic.actions.cancel'))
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
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalCancelActionLabel(__('academic.actions.cancel'))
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
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.outcome_management.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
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

            ActionGroup::make([
                Action::make('addUniversityCpls')
                    ->label(__('academic.curriculum_management.outcome_management.cpl.actions.add_university_cpl'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->action(fn () => $this->openAddUniversityCplsModal()),

                Action::make('importCpls')
                    ->label(__('academic.curriculum_management.outcome_management.actions.import_data'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading(__('academic.curriculum_management.outcome_management.cpl.import.modal_heading'))
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.import_data'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->schema([
                        SchemaView::make('filament.academic.components.cpl-import-instructions'),

                        Actions::make([
                            Action::make('downloadCplTemplate')
                                ->label(__('academic.curriculum_management.outcome_management.cpl.import.download_template'))
                                ->icon(Heroicon::OutlinedArrowDownTray)
                                ->color('info')
                                ->url(static fn (): string => route('academic.outcomes.cpl.template', [
                                    'curriculum' => $curriculum->getKey(),
                                ])),

                            Action::make('downloadCplData')
                                ->label(__('academic.curriculum_management.outcome_management.cpl.import.download_existing'))
                                ->icon(Heroicon::OutlinedDocumentArrowDown)
                                ->color('info')
                                ->url(static fn (): string => route('academic.outcomes.cpl.export', [
                                    'curriculum' => $curriculum->getKey(),
                                ])),
                        ]),

                        FileUpload::make('file')
                            ->label(__('academic.curriculum_management.outcome_management.cpl.import.upload_file'))
                            ->disk('local')
                            ->directory('tmp-cpl-imports')
                            ->visibility('private')
                            ->preventFilePathTampering()
                            ->acceptedFileTypes([
                                CurriculumCplExcelService::MIME_TYPE_XLSX,
                            ])
                            ->maxSize(2048)
                            ->required()
                            ->helperText(__('academic.curriculum_management.outcome_management.cpl.import.file_helper')),
                    ])
                    ->action(function (array $data, CurriculumCplExcelService $excelService) use ($curriculum): void {
                        abort_unless($this->canManage(), 403);

                        $relativePath = (string) ($data['file'] ?? '');
                        $disk = Storage::disk('local');

                        try {
                            $result = $excelService->importForCurriculum($curriculum, $disk->path($relativePath));
                        } catch (UnexpectedValueException $exception) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.import_failed'))
                                ->body($exception->getMessage())
                                ->send();

                            return;
                        } catch (Throwable $exception) {
                            report($exception);

                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.import_failed'))
                                ->body(__('academic.curriculum_management.outcome_management.cpl.import.invalid_workbook'))
                                ->send();

                            return;
                        } finally {
                            if ($relativePath !== '' && $disk->exists($relativePath)) {
                                $disk->delete($relativePath);
                            }
                        }

                        $this->refreshHierarchy();

                        $notification = Notification::make()
                            ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.import_summary', [
                                'cpls' => $result['imported_cpls'],
                                'iks' => $result['imported_iks'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($result['errors'] !== []) {
                            $preview = array_slice($result['errors'], 0, 5);
                            $remaining = count($result['errors']) - count($preview);

                            if ($remaining > 0) {
                                $preview[] = __('academic.curriculum_management.outcome_management.cpl.import.more_errors', [
                                    'count' => $remaining,
                                ]);
                            }

                            $notification
                                ->warning()
                                ->persistent()
                                ->body(implode("\n", $preview));
                        } else {
                            $notification->success();
                        }

                        $notification->send();
                    }),

                Action::make('copyCpls')
                    ->label(__('academic.curriculum_management.outcome_management.actions.copy_data'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->modalHeading(__('academic.curriculum_management.outcome_management.cpl.copy_modal.heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.copy_data'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->schema([
                        SchemaView::make('filament.academic.components.pl-copy-target-info')
                            ->viewData([
                                'curriculumYear' => (string) $curriculum->curriculum_year,
                                'studyProgramName' => (string) ($curriculum->studyProgram?->formatted_name ?: '-'),
                            ]),

                        Select::make('source_year')
                            ->label(__('academic.curriculum_management.outcome_management.cpl.copy_modal.source_year'))
                            ->options(static fn (): array => app(OutcomeManagementService::class)->getCopySourceYearOptions($curriculum))
                            ->placeholder(__('academic.curriculum_management.outcome_management.cpl.copy_modal.source_year_placeholder'))
                            ->searchable()
                            ->native(false)
                            ->required(),
                    ])
                    ->action(function (array $data, OutcomeManagementService $service) use ($curriculum): void {
                        abort_unless($this->canManage(), 403);

                        $sourceYear = (string) ($data['source_year'] ?? '');

                        try {
                            $result = $service->copyCurriculumCpls($curriculum, $sourceYear);
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->warning()
                                ->title($exception->getMessage())
                                ->send();

                            return;
                        }

                        if (! $result['source_found']) {
                            Notification::make()
                                ->warning()
                                ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.copy_empty', [
                                    'year' => $sourceYear,
                                ]))
                                ->send();

                            return;
                        }

                        $this->refreshHierarchy();

                        $notification = Notification::make()
                            ->title(__('academic.curriculum_management.outcome_management.cpl.notifications.copied', [
                                'cpls' => $result['copied_cpls'],
                                'iks' => $result['copied_iks'],
                                'skipped' => $result['skipped_cpls'],
                                'year' => $sourceYear,
                            ]));

                        if ($result['copied_cpls'] > 0) {
                            $notification->success();
                        } else {
                            $notification->warning();
                        }

                        $notification->send();
                    }),
            ])
                ->label(__('academic.curriculum_management.outcome_management.actions.action_menu'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button()
                ->visible(static fn (): bool => OutcomeManagementResource::canManageOutcomes()),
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
