<?php

namespace App\Filament\Academic\Resources\Courses\Pages;

use App\Filament\Academic\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseLearningPlan;
use App\Services\Academic\CourseCatalogService;
use App\Services\Academic\CourseLearningPlanExcelService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;
use UnexpectedValueException;

/**
 * Page 5: Rencana Pembelajaran ({record}/rencana-pembelajaran) inside CourseResource left
 * record sub-navigation. Provides a per-session table, stacked Add/Edit form with Mapping CPMK,
 * and 3-sheet Excel Import Data modal (Template Rincian RPS.xlsx).
 *
 * @property-read Schema $form
 */
class ManageCourseLearningPlans extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = CourseResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.academic.pages.courses.manage-course-learning-plans';

    /**
     * Current UI state: 'list', 'create', or 'edit'.
     */
    public string $mode = 'list';

    /**
     * Active CourseLearningPlan ID when $mode === 'edit'.
     */
    public ?int $editingPlanId = null;

    /**
     * Live form state for Detail Rencana Pembelajaran & Mapping CPMK.
     *
     * @var array<string, mixed>|null
     */
    public ?array $planData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.learning_plans');
    }

    public function getTitle(): string|Htmlable
    {
        return match ($this->mode) {
            'create' => __('academic.curriculum_management.courses.learning_plans.titles.create'),
            'edit' => __('academic.curriculum_management.courses.learning_plans.titles.edit'),
            default => __('academic.curriculum_management.courses.learning_plans.titles.list'),
        };
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->mode === 'list'
            ? __('academic.curriculum_management.courses.learning_plans.subheading_list')
            : null;
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.learning_plans');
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
     * Enter Create Mode with auto-incremented session_number.
     */
    public function startCreate(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        /** @var Course $course */
        $course = $this->record;

        $this->editingPlanId = null;
        $this->mode = 'create';

        $this->form->fill([
            'session_number' => app(CourseCatalogService::class)->getNextLearningPlanSessionNumber($course),
            'meeting_type_id' => null,
            'material_id' => null,
            'material_en' => null,
            'assessment_indicator' => null,
            'assessment_criteria' => null,
            'offline_method' => null,
            'online_method' => null,
            'assessment_weight' => null,
            'cpmk_ids' => [],
        ]);
    }

    /**
     * Enter Edit Mode hydrated from the chosen CourseLearningPlan record.
     */
    public function startEdit(int $planId): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        /** @var Course $course */
        $course = $this->record;

        $plan = CourseLearningPlan::query()
            ->where('course_id', $course->getKey())
            ->with('cpmks')
            ->findOrFail($planId);

        $this->editingPlanId = (int) $plan->getKey();
        $this->mode = 'edit';

        $this->form->fill([
            'session_number' => (int) $plan->session_number,
            'meeting_type_id' => (int) $plan->meeting_type_id,
            'material_id' => $plan->material_id,
            'material_en' => $plan->material_en,
            'assessment_indicator' => $plan->assessment_indicator,
            'assessment_criteria' => $plan->assessment_criteria,
            'offline_method' => $plan->offline_method,
            'online_method' => $plan->online_method,
            'assessment_weight' => $plan->assessment_weight !== null ? (float) $plan->assessment_weight : null,
            'cpmk_ids' => $plan->cpmks
                ->pluck('id')
                ->map(static fn (mixed $id): string => (string) $id)
                ->values()
                ->all(),
        ]);
    }

    /**
     * Return from Create/Edit Mode back to the Rencana Pembelajaran list table.
     */
    public function backToListMode(): void
    {
        $this->mode = 'list';
        $this->editingPlanId = null;
        $this->resetValidation();
        $this->resetTable();
    }

    /**
     * Validate and save the learning plan + CPMK mappings transactionally.
     */
    public function saveLearningPlan(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        /** @var Course $course */
        $course = $this->record;
        $state = $this->form->getState();

        $cpmkIds = array_values(array_filter(
            (array) ($state['cpmk_ids'] ?? []),
            static fn (mixed $id): bool => is_numeric($id),
        ));

        app(CourseCatalogService::class)->saveCourseLearningPlan(
            course: $course,
            planId: $this->editingPlanId,
            data: $state,
            cpmkIds: $cpmkIds,
        );

        $isUpdate = $this->editingPlanId !== null;
        $this->mode = 'list';
        $this->editingPlanId = null;
        $this->resetTable();

        Notification::make()
            ->success()
            ->title($isUpdate
                ? __('academic.curriculum_management.courses.learning_plans.notifications.updated')
                : __('academic.curriculum_management.courses.learning_plans.notifications.created'))
            ->send();
    }

    /**
     * Header actions dynamically switching between List Mode and Add/Edit Mode.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        if ($this->mode !== 'list') {
            return [
                Action::make('backToLearningPlans')
                    ->label(__('academic.curriculum_management.courses.detail.actions.back_to_list'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->action('backToListMode'),

                Action::make('saveLearningPlan')
                    ->label(__('academic.curriculum_management.courses.detail.actions.save'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->action('saveLearningPlan'),
            ];
        }

        return [
            Action::make('backToCourses')
                ->label(__('academic.curriculum_management.courses.detail.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => CourseResource::getUrl('index')),

            Action::make('addLearningPlan')
                ->label(__('academic.curriculum_management.courses.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => CourseResource::canManageCatalog())
                ->action('startCreate'),

            Action::make('importLearningPlans')
                ->label(__('academic.curriculum_management.courses.learning_plans.actions.import'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('warning')
                ->visible(static fn (): bool => CourseResource::canManageCatalog())
                ->modalHeading(__('academic.curriculum_management.courses.learning_plans.import.modal_heading'))
                ->modalSubmitActionLabel(__('academic.curriculum_management.courses.learning_plans.actions.import'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.courses.learning_plans.import.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->schema([
                    Callout::make(__('academic.curriculum_management.courses.learning_plans.import.callout_heading'))
                        ->info()
                        ->description(__('academic.curriculum_management.courses.learning_plans.import.instructions')),
                    Actions::make([
                        Action::make('downloadLearningPlanTemplate')
                            ->label(__('academic.curriculum_management.courses.actions.download_template'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->color('info')
                            ->url(static fn (): string => route('academic.courses.learning-plans.template')),
                    ]),
                    FileUpload::make('file')
                        ->label(__('academic.curriculum_management.courses.fields.upload_file'))
                        ->disk('local')
                        ->directory('tmp-learning-plan-imports')
                        ->visibility('private')
                        ->preventFilePathTampering()
                        ->acceptedFileTypes([
                            CourseLearningPlanExcelService::MIME_TYPE_XLSX,
                            CourseLearningPlanExcelService::MIME_TYPE_XLS,
                        ])
                        ->maxSize(2048)
                        ->required()
                        ->helperText(__('academic.curriculum_management.courses.modals.import_rps.file_helper')),
                ])
                ->action(function (array $data, CourseLearningPlanExcelService $excelService): void {
                    $relativePath = (string) ($data['file'] ?? '');
                    $disk = Storage::disk('local');

                    try {
                        /** @var Course $course */
                        $course = $this->record;
                        $result = $excelService->importForCourse($course, $disk->path($relativePath));
                    } catch (UnexpectedValueException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(__('academic.curriculum_management.courses.learning_plans.notifications.import_failed'))
                            ->body($exception->getMessage())
                            ->send();

                        return;
                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->danger()
                            ->title(__('academic.curriculum_management.courses.learning_plans.notifications.import_failed'))
                            ->body(__('academic.curriculum_management.courses.learning_plans.import.invalid_workbook'))
                            ->send();

                        return;
                    } finally {
                        if ($relativePath !== '' && $disk->exists($relativePath)) {
                            $disk->delete($relativePath);
                        }
                    }

                    $notification = Notification::make()
                        ->title(__('academic.curriculum_management.courses.learning_plans.notifications.import_summary', [
                            'imported' => $result['imported'],
                            'skipped' => $result['skipped'],
                        ]));

                    $notes = array_merge($result['errors'], $result['warnings']);

                    if ($notes !== []) {
                        $preview = array_slice($notes, 0, 5);
                        $remaining = count($notes) - count($preview);

                        if ($remaining > 0) {
                            $preview[] = __('academic.curriculum_management.courses.import.more_errors', [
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
                    $this->resetTable();
                }),
        ];
    }

    /**
     * Native Filament 5 Table displaying per-session learning plans ordered by session_number asc.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getLearningPlansQuery())
            ->defaultSort('session_number', 'asc')
            ->paginated([25, 50, 'all'])
            ->columns([
                TextColumn::make('session_number')
                    ->label(__('academic.curriculum_management.courses.learning_plans.columns.session'))
                    ->alignCenter()
                    ->weight(FontWeight::SemiBold)
                    ->sortable()
                    ->description(static fn (CourseLearningPlan $record): ?string => $record->meetingType?->name),

                TextColumn::make('cpmks.code')
                    ->label(__('academic.curriculum_management.courses.learning_plans.columns.cpmk'))
                    ->badge()
                    ->color('info')
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('material_id')
                    ->label(__('academic.curriculum_management.courses.learning_plans.columns.material'))
                    ->html()
                    ->limit(180)
                    ->wrap()
                    ->description(static fn (CourseLearningPlan $record): ?string => filled($record->material_en)
                        ? Str::limit(trim(strip_tags((string) $record->material_en)), 100)
                        : null),

                TextColumn::make('assessment_indicator')
                    ->label(__('academic.curriculum_management.courses.learning_plans.columns.indicator'))
                    ->html()
                    ->limit(150)
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('combined_methods_html')
                    ->label(__('academic.curriculum_management.courses.learning_plans.columns.methods'))
                    ->html()
                    ->wrap()
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('editPlan')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.courses.detail.actions.edit'))
                    ->tooltip(__('academic.curriculum_management.courses.detail.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(static fn (): bool => CourseResource::canManageCatalog())
                    ->action(fn (CourseLearningPlan $record) => $this->startEdit((int) $record->getKey())),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.courses.detail.actions.delete'))
                    ->tooltip(__('academic.curriculum_management.courses.detail.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(static fn (): bool => CourseResource::canManageCatalog()),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.courses.learning_plans.empty.heading'))
            ->emptyStateDescription(__('academic.curriculum_management.courses.learning_plans.empty.description'));
    }

    /**
     * Native Filament 5 stacked form for Add/Edit Mode (Detail Rencana Pembelajaran + Mapping CPMK).
     */
    public function form(Schema $schema): Schema
    {
        /** @var Course $course */
        $course = $this->record;

        $courseCpmks = $course->cpmks()->get(['id', 'code', 'description_id']);

        $mappingComponents = $courseCpmks->isNotEmpty()
            ? [
                CheckboxList::make('cpmk_ids')
                    ->label(__('academic.curriculum_management.courses.learning_plans.fields.select_cpmks'))
                    ->options(
                        $courseCpmks
                            ->mapWithKeys(static fn (CourseCpmk $cpmk): array => [
                                (string) $cpmk->getKey() => (string) $cpmk->code,
                            ])
                            ->all(),
                    )
                    ->descriptions(
                        $courseCpmks
                            ->mapWithKeys(static fn (CourseCpmk $cpmk): array => [
                                (string) $cpmk->getKey() => (string) $cpmk->description_id,
                            ])
                            ->all(),
                    )
                    ->searchable()
                    ->bulkToggleable()
                    ->columns(1),
            ]
            : [
                TextEntry::make('empty_cpmk_notice')
                    ->hiddenLabel()
                    ->state(__('academic.curriculum_management.courses.learning_plans.empty.cpmk'))
                    ->color('gray'),
            ];

        return $schema
            ->statePath('planData')
            ->components([
                Section::make(__('academic.curriculum_management.courses.learning_plans.sections.detail'))
                    ->columns(1)
                    ->schema([
                        TextInput::make('session_number')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.session_number'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required()
                            ->rule(fn () => Rule::unique('course_learning_plans', 'session_number')
                                ->where('course_id', $course->getKey())
                                ->ignore($this->editingPlanId)),

                        Select::make('meeting_type_id')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.meeting_type'))
                            ->options(static fn (): array => app(CourseCatalogService::class)->getMeetingTypeOptions())
                            ->placeholder(__('academic.curriculum_management.courses.learning_plans.placeholders.meeting_type'))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required(),

                        RichEditor::make('material_id')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.material_id'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->helperText(__('academic.curriculum_management.courses.learning_plans.helpers.neofeeder_limit'))
                            ->required(),

                        RichEditor::make('material_en')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.material_en'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->helperText(__('academic.curriculum_management.courses.learning_plans.helpers.neofeeder_limit'))
                            ->nullable(),

                        RichEditor::make('assessment_indicator')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.assessment_indicator'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->nullable(),

                        RichEditor::make('assessment_criteria')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.assessment_criteria'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->nullable(),

                        RichEditor::make('offline_method')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.offline_method'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->nullable(),

                        RichEditor::make('online_method')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.online_method'))
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->nullable(),

                        TextInput::make('assessment_weight')
                            ->label(__('academic.curriculum_management.courses.learning_plans.fields.assessment_weight'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->nullable(),
                    ]),

                Section::make(__('academic.curriculum_management.courses.learning_plans.sections.cpmk_mapping'))
                    ->columns(1)
                    ->schema($mappingComponents),
            ]);
    }

    /**
     * Build the base query for learning plans of the current course with eager-loaded relations.
     *
     * @return Builder<CourseLearningPlan>
     */
    private function getLearningPlansQuery(): Builder
    {
        /** @var Course $course */
        $course = $this->record;

        return CourseLearningPlan::query()
            ->where('course_id', $course->getKey())
            ->with(['meetingType', 'cpmks'])
            ->orderBy('session_number')
            ->orderBy('id');
    }
}
