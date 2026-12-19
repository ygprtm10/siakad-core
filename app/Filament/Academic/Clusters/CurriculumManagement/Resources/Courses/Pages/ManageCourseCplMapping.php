<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages;

use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Models\Academic\StudyProgramCpl;
use App\Services\Academic\CourseCatalogService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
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
use Illuminate\Support\Collection;

/**
 * Page 2: Pemetaan CPL ({record}/pemetaan-cpl) inside CourseResource left record sub-navigation.
 * Toggles cleanly between read-only mapped CPL table view and checklist mapping edit mode.
 *
 * @property-read Schema $form
 */
class ManageCourseCplMapping extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = CourseResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected string $view = 'filament.academic.pages.courses.manage-course-cpl-mapping';

    public bool $isEditing = false;

    /**
     * Live form state for checklist CPL mapping edit mode.
     *
     * @var array<string, mixed>|null
     */
    public ?array $mappingData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.cpl_mapping');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.cpl.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.cpl_mapping');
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

        $this->fillMappingForm();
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
     * Determine whether this course already has mapped CPL rows.
     */
    public function hasMappings(): bool
    {
        /** @var Course $course */
        $course = $this->record;

        return $course->cplMappings()->exists();
    }

    /**
     * Switch to checklist mapping edit mode.
     */
    public function startEditing(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        $this->fillMappingForm();
        $this->isEditing = true;
    }

    /**
     * Cancel edit mode and discard unsaved checklist selections.
     */
    public function cancelEditing(): void
    {
        $this->fillMappingForm();
        $this->isEditing = false;
    }

    /**
     * Persist checked StudyProgramCpl IDs transactionally and return to View Mode.
     */
    public function saveMappings(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        /** @var Course $course */
        $course = $this->record;
        $state = $this->form->getState();
        $selectedIds = array_values(array_filter(
            (array) ($state['cpl_ids'] ?? []),
            static fn (mixed $id): bool => is_numeric($id),
        ));

        $count = app(CourseCatalogService::class)->syncCourseCplMappings($course, $selectedIds);

        $this->isEditing = false;
        $this->resetTable();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.courses.cpl.notifications.saved', [
                'count' => $count,
            ]))
            ->send();
    }

    /**
     * Header actions dynamically switching between View Mode and Edit Mode.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        if ($this->isEditing) {
            return [
                Action::make('saveMappings')
                    ->label(__('academic.curriculum_management.courses.cpl.actions.save'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->action('saveMappings'),

                Action::make('cancelEditing')
                    ->label(__('academic.curriculum_management.courses.cpl.actions.cancel'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('warning')
                    ->action('cancelEditing'),
            ];
        }

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.courses.detail.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => CourseResource::getUrl('index')),

            Action::make('editMappings')
                ->label(fn (): string => $this->hasMappings()
                    ? __('academic.curriculum_management.courses.cpl.actions.edit_mapping')
                    : __('academic.curriculum_management.courses.cpl.actions.add_data'))
                ->icon(fn (): Heroicon => $this->hasMappings()
                    ? Heroicon::OutlinedPencilSquare
                    : Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => CourseResource::canManageCatalog())
                ->action('startEditing'),
        ];
    }

    /**
     * Native Filament 5 Table displaying mapped CPLs in View Mode.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getMappedCplsQuery())
            ->paginated(false)
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.curriculum_management.courses.cpl.columns.no'))
                    ->rowIndex()
                    ->alignCenter(),
                TextColumn::make('code')
                    ->label(__('academic.curriculum_management.courses.cpl.columns.code'))
                    ->weight(FontWeight::SemiBold),
                TextColumn::make('description_id')
                    ->label(__('academic.curriculum_management.courses.cpl.columns.description'))
                    ->description(static fn (StudyProgramCpl $record): ?string => filled($record->description_en)
                        ? (string) $record->description_en
                        : null)
                    ->wrap(),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.courses.cpl.empty.table'));
    }

    /**
     * Native Filament 5 Schema for Edit Mode displaying master CPL checkboxes for the course's
     * study program and curriculum year, or a clean empty notice when none exist yet.
     */
    public function form(Schema $schema): Schema
    {
        $availableCpls = $this->getAvailableProgramCpls();

        if ($availableCpls->isEmpty()) {
            return $schema
                ->statePath('mappingData')
                ->components([
                    Section::make(__('academic.curriculum_management.courses.cpl.edit_section_heading'))
                        ->schema([
                            Callout::make(__('academic.curriculum_management.courses.cpl.empty.table'))
                                ->warning()
                                ->description(__('academic.curriculum_management.courses.cpl.empty.master_missing_helper')),
                        ]),
                ]);
        }

        $options = $availableCpls
            ->mapWithKeys(static fn (StudyProgramCpl $cpl): array => [
                (string) $cpl->getKey() => sprintf('%s — %s', $cpl->code, $cpl->description_id),
            ])
            ->all();

        $descriptions = $availableCpls
            ->filter(static fn (StudyProgramCpl $cpl): bool => filled($cpl->description_en))
            ->mapWithKeys(static fn (StudyProgramCpl $cpl): array => [
                (string) $cpl->getKey() => (string) $cpl->description_en,
            ])
            ->all();

        return $schema
            ->statePath('mappingData')
            ->components([
                Section::make(__('academic.curriculum_management.courses.cpl.edit_section_heading'))
                    ->description(__('academic.curriculum_management.courses.cpl.edit_section_description'))
                    ->schema([
                        CheckboxList::make('cpl_ids')
                            ->label(__('academic.curriculum_management.courses.cpl.fields.select_cpls'))
                            ->options($options)
                            ->descriptions($descriptions)
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(1),
                    ]),
            ]);
    }

    /**
     * Build the base query for mapped StudyProgramCpl records of the current course.
     *
     * @return Builder<StudyProgramCpl>
     */
    private function getMappedCplsQuery(): Builder
    {
        /** @var Course $course */
        $course = $this->record;

        return StudyProgramCpl::query()
            ->whereHas(
                'courseMappings',
                static fn (Builder $query): Builder => $query->where('course_id', $course->getKey()),
            )
            ->orderBy('sort_order')
            ->orderBy('code');
    }

    /**
     * Retrieve all master StudyProgramCpl records scoped to this course's study program & curriculum year.
     *
     * @return Collection<int, StudyProgramCpl>
     */
    private function getAvailableProgramCpls(): Collection
    {
        /** @var Course $course */
        $course = $this->record;

        return StudyProgramCpl::query()
            ->where('study_program_id', $course->study_program_id)
            ->where('curriculum_year', $course->curriculum_year_label)
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }

    /**
     * Hydrate the Edit Mode checklist form with currently mapped CPL IDs.
     */
    private function fillMappingForm(): void
    {
        /** @var Course $course */
        $course = $this->record;

        $mappedIds = $course->cplMappings()
            ->pluck('study_program_cpl_id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->values()
            ->all();

        $this->form->fill([
            'cpl_ids' => $mappedIds,
        ]);
    }
}
