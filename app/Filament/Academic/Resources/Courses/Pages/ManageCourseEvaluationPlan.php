<?php

namespace App\Filament\Academic\Resources\Courses\Pages;

use App\Filament\Academic\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Services\Academic\CourseCatalogService;
use App\Services\Academic\CourseEvaluationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Page 6 (Final): Rencana Evaluasi ({record}/rencana-evaluasi) inside CourseResource left
 * record sub-navigation. Manages nested Komponen Evaluasi (with live 100% validation),
 * 6-row PDDIKTI Neo Feeder Pelaporan Metode Evaluasi, and Aksi > Reset Data confirmation.
 *
 * @property-read Schema $componentsForm
 * @property-read Schema $reportsForm
 */
class ManageCourseEvaluationPlan extends Page
{
    use InteractsWithRecord;

    protected static string $resource = CourseResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected string $view = 'filament.academic.pages.courses.manage-course-evaluation-plan';

    public bool $isEditingComponents = false;

    public bool $isEditingReports = false;

    /**
     * Live nested Repeater state for Section 1 (Komponen Evaluasi).
     *
     * @var array<string, mixed>|null
     */
    public ?array $componentsData = [];

    /**
     * Live 6-row state for Section 2 (Pelaporan Metode Evaluasi).
     *
     * @var array<string, mixed>|null
     */
    public ?array $reportsData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.evaluation_plan');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.evaluation.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.evaluation_plan');
    }

    /**
     * Authorize access using the parent CourseResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Course) {
            return false;
        }

        return CourseResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if ($this->record instanceof Course) {
            $this->record->loadMissing(['studyProgram', 'courseType']);
        }

        $this->hydrateForms();
    }

    /**
     * Determine whether the authenticated user can edit evaluation plans.
     */
    public function canEditPlan(): bool
    {
        return CourseResource::canManageCatalog();
    }

    /**
     * Prepare logic-free Course Summary Header data for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var Course $course */
        $course = $this->record;

        return app(CourseCatalogService::class)->buildSummaryStripData($course);
    }

    /**
     * Prepare logic-free View Mode data for Section 1 (Komponen Evaluasi).
     *
     * @return array<string, mixed>
     */
    public function getComponentViewData(): array
    {
        /** @var Course $course */
        $course = $this->record;

        return app(CourseEvaluationService::class)->buildComponentViewRows($course);
    }

    /**
     * Prepare logic-free View Mode data for Section 2 (Pelaporan Metode Evaluasi).
     *
     * @return list<array<string, mixed>>
     */
    public function getReportViewRows(): array
    {
        /** @var Course $course */
        $course = $this->record;

        return app(CourseEvaluationService::class)->buildReportViewRows($course);
    }

    /**
     * Compute live reactive total percentage for the Section 1 Edit Mode summary bar.
     *
     * @return array{total: float, total_display: string, is_valid: bool, is_empty: bool}
     */
    public function getDraftTotalSummary(): array
    {
        $items = is_array($this->componentsData['components'] ?? null)
            ? $this->componentsData['components']
            : [];

        $total = app(CourseEvaluationService::class)->calculateDraftTotalWeight($items);

        return [
            'total' => $total,
            'total_display' => CourseEvaluationService::formatPercentage($total),
            'is_valid' => $items === [] || abs($total - 100.0) <= 0.01,
            'is_empty' => $items === [],
        ];
    }

    /**
     * Switch Section 1 into Edit Mode (and exit Section 2 Edit Mode if active).
     */
    public function startEditingComponents(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        $this->isEditingReports = false;
        $this->hydrateComponentsForm();
        $this->isEditingComponents = true;
    }

    /**
     * Cancel Section 1 Edit Mode and reload persisted components.
     */
    public function cancelEditingComponents(): void
    {
        $this->isEditingComponents = false;
        $this->resetValidation();
        $this->hydrateComponentsForm();
    }

    /**
     * Validate and save Section 1 Komponen Evaluasi transactionally (enforcing 100% total).
     */
    public function saveComponents(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        $state = $this->componentsForm->getState();
        $items = array_values((array) ($state['components'] ?? []));

        try {
            /** @var Course $course */
            $course = $this->record;
            app(CourseEvaluationService::class)->syncComponents($course, $items);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title(__('academic.curriculum_management.courses.evaluation.notifications.invalid_total_title'))
                ->body($exception->getMessage())
                ->send();

            return;
        }

        $this->isEditingComponents = false;
        $this->hydrateForms();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.courses.evaluation.notifications.components_saved'))
            ->send();
    }

    /**
     * Switch Section 2 into Edit Mode (and exit Section 1 Edit Mode if active).
     */
    public function startEditingReports(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        $this->isEditingComponents = false;
        $this->hydrateReportsForm();
        $this->isEditingReports = true;
    }

    /**
     * Cancel Section 2 Edit Mode and reload persisted report rows.
     */
    public function cancelEditingReports(): void
    {
        $this->isEditingReports = false;
        $this->resetValidation();
        $this->hydrateReportsForm();
    }

    /**
     * Save Section 2 Pelaporan Metode Evaluasi bilingual descriptions transactionally.
     */
    public function saveReports(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        $state = $this->reportsForm->getState();

        /** @var Course $course */
        $course = $this->record;
        app(CourseEvaluationService::class)->saveReportDescriptions($course, $state);

        $this->isEditingReports = false;
        $this->hydrateForms();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.courses.evaluation.notifications.reports_saved'))
            ->send();
    }

    /**
     * Header actions: Kembali ke Daftar (cyan) and Aksi > Reset Data (amber confirmation modal).
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.courses.detail.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => CourseResource::getUrl('index', panel: 'academic')),

            ActionGroup::make([
                Action::make('resetData')
                    ->label(__('academic.curriculum_management.courses.evaluation.actions.reset_data'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(static fn (): bool => CourseResource::canManageCatalog())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                    ->modalIconColor('warning')
                    ->modalAlignment(Alignment::Center)
                    ->modalHeading(__('academic.curriculum_management.courses.evaluation.reset_modal.heading'))
                    ->modalDescription(__('academic.curriculum_management.courses.evaluation.reset_modal.description'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.courses.evaluation.reset_modal.cancel'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.courses.evaluation.reset_modal.confirm'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('warning'))
                    ->action(function (CourseEvaluationService $evaluationService): void {
                        /** @var Course $course */
                        $course = $this->record;
                        $evaluationService->resetToDefaultTemplate($course);

                        $this->isEditingComponents = false;
                        $this->isEditingReports = false;
                        $this->hydrateForms();

                        Notification::make()
                            ->success()
                            ->title(__('academic.curriculum_management.courses.evaluation.notifications.reset_done'))
                            ->send();
                    }),
            ])
                ->label(__('academic.curriculum_management.courses.actions.group_aksi'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),
        ];
    }

    /**
     * Native Filament 5 nested Repeater schema for Section 1 (Komponen Evaluasi) Edit Mode.
     */
    public function componentsForm(Schema $schema): Schema
    {
        $gradeElementOptions = static fn (): array => app(CourseEvaluationService::class)->getGradeElementOptions();
        $evaluationTypeOptions = CourseEvaluationService::evaluationTypeSelectOptions();
        $passingOptions = [
            '0' => __('academic.curriculum_management.courses.evaluation.passing.optional'),
            '1' => __('academic.curriculum_management.courses.evaluation.passing.required'),
        ];

        $syncParentWeightFromChildren = static function (Get $get, Set $set): void {
            $subItems = is_array($get('sub_components')) ? $get('sub_components') : [];

            if ($subItems === []) {
                return;
            }

            $sum = round(array_reduce(
                $subItems,
                static fn (float $carry, mixed $item): float => $carry + (is_array($item) ? (float) ($item['weight'] ?? 0) : 0.0),
                0.0,
            ), 2);

            $set('weight', $sum);
        };

        return $schema
            ->statePath('componentsData')
            ->components([
                Repeater::make('components')
                    ->hiddenLabel()
                    ->addActionLabel(__('academic.curriculum_management.courses.evaluation.actions.add_method'))
                    ->reorderableWithButtons()
                    ->defaultItems(1)
                    ->live()
                    ->columns(12)
                    ->schema([
                        Select::make('grade_element_id')
                            ->label(__('academic.curriculum_management.courses.evaluation.fields.method'))
                            ->options($gradeElementOptions)
                            ->placeholder(__('academic.curriculum_management.courses.evaluation.placeholders.method'))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required()
                            ->columnSpan(4),

                        Select::make('evaluation_type_code')
                            ->label(__('academic.curriculum_management.courses.evaluation.fields.evaluation_type'))
                            ->options($evaluationTypeOptions)
                            ->placeholder(__('academic.curriculum_management.courses.evaluation.placeholders.evaluation_type'))
                            ->native(false)
                            ->required()
                            ->columnSpan(4),

                        TextInput::make('weight')
                            ->label(__('academic.curriculum_management.courses.evaluation.fields.weight'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->suffix('%')
                            ->default(0)
                            ->live(onBlur: true)
                            ->disabled(static fn (Get $get): bool => is_array($get('sub_components')) && count($get('sub_components')) > 0)
                            ->dehydrated()
                            ->required()
                            ->columnSpan(2),

                        Select::make('is_passing_requirement')
                            ->label(__('academic.curriculum_management.courses.evaluation.fields.passing_requirement'))
                            ->options($passingOptions)
                            ->default('0')
                            ->native(false)
                            ->required()
                            ->columnSpan(2),

                        Repeater::make('sub_components')
                            ->label(__('academic.curriculum_management.courses.evaluation.fields.sub_methods'))
                            ->addActionLabel(__('academic.curriculum_management.courses.evaluation.actions.add_sub_method'))
                            ->defaultItems(0)
                            ->collapsible()
                            ->live()
                            ->afterStateUpdated($syncParentWeightFromChildren)
                            ->columnSpanFull()
                            ->columns(12)
                            ->schema([
                                Select::make('grade_element_id')
                                    ->label(__('academic.curriculum_management.courses.evaluation.fields.method'))
                                    ->options($gradeElementOptions)
                                    ->placeholder(__('academic.curriculum_management.courses.evaluation.placeholders.method'))
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->required()
                                    ->columnSpan(4),

                                Select::make('evaluation_type_code')
                                    ->label(__('academic.curriculum_management.courses.evaluation.fields.evaluation_type'))
                                    ->options($evaluationTypeOptions)
                                    ->placeholder(__('academic.curriculum_management.courses.evaluation.placeholders.inherit_parent'))
                                    ->native(false)
                                    ->nullable()
                                    ->columnSpan(4),

                                TextInput::make('weight')
                                    ->label(__('academic.curriculum_management.courses.evaluation.fields.weight'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step('0.01')
                                    ->suffix('%')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(static function (Get $get, Set $set): void {
                                        $siblings = is_array($get('../../sub_components')) ? $get('../../sub_components') : [];

                                        if ($siblings === []) {
                                            return;
                                        }

                                        $sum = round(array_reduce(
                                            $siblings,
                                            static fn (float $carry, mixed $item): float => $carry + (is_array($item) ? (float) ($item['weight'] ?? 0) : 0.0),
                                            0.0,
                                        ), 2);

                                        $set('../../weight', $sum);
                                    })
                                    ->required()
                                    ->columnSpan(2),

                                Select::make('is_passing_requirement')
                                    ->label(__('academic.curriculum_management.courses.evaluation.fields.passing_requirement'))
                                    ->options($passingOptions)
                                    ->default('0')
                                    ->native(false)
                                    ->required()
                                    ->columnSpan(2),
                            ]),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 schema for Section 2 (Pelaporan Metode Evaluasi) 6-row Edit Mode.
     */
    public function reportsForm(Schema $schema): Schema
    {
        $fieldsets = [];

        foreach (CourseEvaluationService::neoFeederEvaluationTypes() as $type) {
            $code = $type['code'];
            $heading = $type['component_label'] !== '-'
                ? sprintf('%d. %s — %s', $type['basis_no'], $type['basis_label'], $type['component_label'])
                : sprintf('%d. %s', $type['basis_no'], $type['basis_label']);

            $fieldsets[] = Fieldset::make($heading)
                ->columns(12)
                ->schema([
                    TextInput::make($code.'.weight_display')
                        ->label(__('academic.curriculum_management.courses.evaluation.columns.weight'))
                        ->disabled()
                        ->dehydrated(false)
                        ->columnSpan(2),

                    Textarea::make($code.'.description_id')
                        ->label(__('academic.curriculum_management.courses.evaluation.columns.description_id'))
                        ->rows(2)
                        ->nullable()
                        ->columnSpan(5),

                    Textarea::make($code.'.description_en')
                        ->label(__('academic.curriculum_management.courses.evaluation.columns.description_en'))
                        ->rows(2)
                        ->nullable()
                        ->columnSpan(5),
                ]);
        }

        return $schema
            ->statePath('reportsData')
            ->components($fieldsets);
    }

    /**
     * Register the two independent named schemas on this Livewire page.
     *
     * @return list<string>
     */
    protected function getForms(): array
    {
        return [
            'componentsForm',
            'reportsForm',
        ];
    }

    /**
     * Hydrate both Section 1 and Section 2 schemas from the database.
     */
    private function hydrateForms(): void
    {
        $this->hydrateComponentsForm();
        $this->hydrateReportsForm();
    }

    /**
     * Hydrate Section 1 nested Repeater schema from persisted components.
     */
    private function hydrateComponentsForm(): void
    {
        /** @var Course $course */
        $course = $this->record;

        $this->componentsForm->fill([
            'components' => app(CourseEvaluationService::class)->buildComponentsFormState($course),
        ]);
    }

    /**
     * Hydrate Section 2 6-row Neo Feeder reporting schema from persisted reports.
     */
    private function hydrateReportsForm(): void
    {
        /** @var Course $course */
        $course = $this->record;

        $this->reportsForm->fill(
            app(CourseEvaluationService::class)->buildReportsFormState($course),
        );
    }
}
