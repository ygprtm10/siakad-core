<?php

namespace App\Filament\Academic\Resources\StudyProgramCurricula\Pages;

use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\StudyProgramCurriculum;
use App\Services\Academic\CurriculumEquivalencyService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Detail Page 3: Ekivalensi Mata Kuliah ({record}/ekivalensi-mata-kuliah) inside
 * StudyProgramCurriculumResource left record sub-navigation.
 *
 * Provides View Mode and Edit Mode with source curriculum year filtering, Aktif/Nonaktif tabs
 * preserving unsaved edit state, 1-to-many / many-to-many dynamic mapping slots (+ / trash),
 * and the 3-tier automatic Rekomendasi matching engine.
 *
 * TODO (Deferred):
 * - Sibling record sub-navigation page: Predikat Kelulusan.
 *
 * @property-read Schema $sourceYearFilterForm
 */
class ManageCurriculumEquivalencies extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudyProgramCurriculumResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected string $view = 'filament.academic.pages.study-program-curricula.manage-curriculum-equivalencies';

    public string $selectedSourceYear = '';

    public string $activeTab = 'active';

    public bool $isEditing = false;

    /**
     * Live in-memory equivalency selections keyed by target_course_id.
     * Structure: [target_course_id => [0 => string, 1 => string, ...]]
     *
     * @var array<int, list<string>>
     */
    public array $editMappings = [];

    /**
     * Live state for the "Dari Tahun Kurikulum" filter form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [
        'source_curriculum_year' => '',
    ];

    /**
     * Cached source curriculum year options for the current curriculum.
     *
     * @var array<string, string>
     */
    public array $sourceYearOptions = [];

    /**
     * Cached source course select options for the selected source curriculum year.
     *
     * @var array<int, string>
     */
    public array $sourceCourseOptions = [];

    /**
     * View-ready rows for active curriculum courses.
     *
     * @var list<array<string, mixed>>
     */
    public array $activeMappedRows = [];

    /**
     * View-ready rows for inactive curriculum courses.
     *
     * @var list<array<string, mixed>>
     */
    public array $inactiveMappedRows = [];

    public bool $hasExistingMappings = false;

    public int $activeCount = 0;

    public int $inactiveCount = 0;

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.equivalencies');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.study_program_curricula.equivalencies.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.study_program_curricula.sub_navigation.equivalencies');
    }

    /**
     * Authorize access using the parent StudyProgramCurriculumResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof StudyProgramCurriculum) {
            return false;
        }

        return StudyProgramCurriculumResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if ($this->record instanceof StudyProgramCurriculum) {
            $this->record->loadMissing('studyProgram');
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $service = app(CurriculumEquivalencyService::class);

        $this->sourceYearOptions = $service->getSourceCurriculumYearOptions($curriculum);
        $this->selectedSourceYear = (string) (array_key_first($this->sourceYearOptions) ?? '');

        $this->sourceYearFilterForm->fill([
            'source_curriculum_year' => $this->selectedSourceYear,
        ]);

        $this->refreshEquivalencyData();
    }

    /**
     * Determine whether the authenticated user can edit curriculum course equivalencies.
     */
    public function canManage(): bool
    {
        return StudyProgramCurriculumResource::canManageCurricula();
    }

    /**
     * Native Filament 5 searchable "Dari Tahun Kurikulum" filter form.
     */
    public function sourceYearFilterForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('filterData')
            ->columns(1)
            ->components([
                Select::make('source_curriculum_year')
                    ->label(__('academic.curriculum_management.study_program_curricula.equivalencies.fields.source_curriculum_year'))
                    ->options(fn (): array => $this->sourceYearOptions)
                    ->placeholder(__('academic.curriculum_management.study_program_curricula.placeholders.select_curriculum_year'))
                    ->selectablePlaceholder(fn (): bool => $this->sourceYearOptions === [])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (?string $state): void {
                        $this->selectedSourceYear = trim((string) ($state ?? ''));
                        $this->refreshEquivalencyData();

                        if ($this->isEditing) {
                            /** @var StudyProgramCurriculum $curriculum */
                            $curriculum = $this->record;
                            $this->editMappings = app(CurriculumEquivalencyService::class)
                                ->buildEditMappings($curriculum, $this->selectedSourceYear);
                        }
                    }),
            ]);
    }

    /**
     * Switch between Aktif and Nonaktif tabs while preserving unsaved editMappings in memory.
     */
    public function setActiveTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['active', 'inactive'], true) ? $tab : 'active';
    }

    /**
     * Enter Edit Mode by hydrating editMappings across both active and inactive courses.
     */
    public function enterEditMode(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->selectedSourceYear === '') {
            Notification::make()
                ->warning()
                ->title(__('academic.curriculum_management.study_program_curricula.equivalencies.notifications.no_source_year'))
                ->send();

            return;
        }

        if ($this->isEditing) {
            return;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $curriculum->refresh();
        $curriculum->loadMissing('studyProgram');
        $this->record = $curriculum;

        $this->refreshEquivalencyData();
        $this->editMappings = app(CurriculumEquivalencyService::class)
            ->buildEditMappings($curriculum, $this->selectedSourceYear);

        $this->isEditing = true;
    }

    /**
     * Discard unsaved changes, reload saved mappings, and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->editMappings = [];
        $this->refreshEquivalencyData();
    }

    /**
     * Append an additional empty equivalency dropdown slot for a target course (1-to-many).
     */
    public function addMappingSlot(int $targetCourseId): void
    {
        abort_unless($this->canManage(), 403);

        if (! $this->isEditing || $targetCourseId <= 0) {
            return;
        }

        $slots = $this->editMappings[$targetCourseId] ?? [''];

        if (! is_array($slots) || $slots === []) {
            $slots = [''];
        }

        $slots[] = '';
        $this->editMappings[$targetCourseId] = array_values($slots);
    }

    /**
     * Remove an additional equivalency dropdown slot for a target course while always keeping at least one slot.
     */
    public function removeMappingSlot(int $targetCourseId, int $slotIndex): void
    {
        abort_unless($this->canManage(), 403);

        if (! $this->isEditing || $targetCourseId <= 0) {
            return;
        }

        $slots = $this->editMappings[$targetCourseId] ?? [''];

        if (! is_array($slots)) {
            $this->editMappings[$targetCourseId] = [''];

            return;
        }

        unset($slots[$slotIndex]);
        $reindexed = array_values($slots);
        $this->editMappings[$targetCourseId] = $reindexed !== [] ? $reindexed : [''];
    }

    /**
     * Run the 3-tier automatic Rekomendasi matching engine for unmapped courses in Edit Mode.
     */
    public function applyRecommendations(): void
    {
        abort_unless($this->canManage(), 403);

        if (! $this->isEditing || $this->selectedSourceYear === '') {
            return;
        }

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $result = app(CurriculumEquivalencyService::class)->recommendEquivalencies(
            curriculum: $curriculum,
            sourceYear: $this->selectedSourceYear,
            currentMappingsByTargetCourseId: $this->editMappings,
        );

        $normalized = [];

        foreach ($result['mappings'] as $targetCourseId => $slots) {
            $normalized[(int) $targetCourseId] = array_values(array_map(
                static fn (?int $sourceCourseId): string => $sourceCourseId !== null && $sourceCourseId > 0
                    ? (string) $sourceCourseId
                    : '',
                $slots,
            ));
        }

        $this->editMappings = $normalized;
        $matchedCount = (int) $result['matched_count'];

        if ($matchedCount > 0) {
            Notification::make()
                ->success()
                ->title(__('academic.curriculum_management.study_program_curricula.equivalencies.notifications.recommended', [
                    'count' => $matchedCount,
                ]))
                ->send();
        } else {
            Notification::make()
                ->info()
                ->title(__('academic.curriculum_management.study_program_curricula.equivalencies.notifications.no_recommendations'))
                ->send();
        }
    }

    /**
     * Persist edited course equivalency mappings transactionally and return to View Mode.
     */
    public function saveEquivalencies(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $service = app(CurriculumEquivalencyService::class);

        try {
            $savedCount = $service->saveEquivalencies(
                curriculum: $curriculum,
                sourceYear: $this->selectedSourceYear,
                mappingsByTargetCourseId: $this->editMappings,
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $curriculum->refresh();
        $curriculum->loadMissing('studyProgram');
        $this->record = $curriculum;

        $this->isEditing = false;
        $this->editMappings = [];
        $this->refreshEquivalencyData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.study_program_curricula.equivalencies.notifications.saved', [
                'count' => $savedCount,
                'year' => $this->selectedSourceYear,
            ]))
            ->send();
    }

    /**
     * Reload mapped rows, source course dropdown options, tab counts, and existing-mapping flag.
     */
    public function refreshEquivalencyData(): void
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $service = app(CurriculumEquivalencyService::class);

        $this->sourceYearOptions = $service->getSourceCurriculumYearOptions($curriculum);

        if (
            $this->selectedSourceYear !== ''
            && ! array_key_exists($this->selectedSourceYear, $this->sourceYearOptions)
        ) {
            $this->selectedSourceYear = (string) (array_key_first($this->sourceYearOptions) ?? '');
            $this->sourceYearFilterForm->fill([
                'source_curriculum_year' => $this->selectedSourceYear,
            ]);
        }

        $counts = $service->getTabCounts($curriculum);
        $this->activeCount = $counts['active'];
        $this->inactiveCount = $counts['inactive'];

        $this->activeMappedRows = $service->getMappedRows($curriculum, $this->selectedSourceYear, true);
        $this->inactiveMappedRows = $service->getMappedRows($curriculum, $this->selectedSourceYear, false);
        $this->sourceCourseOptions = $service->getSourceCourseOptionsWithExisting($curriculum, $this->selectedSourceYear);
        $this->hasExistingMappings = $service->hasExistingMappings($curriculum, $this->selectedSourceYear);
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
     * Return View Mode rows for the currently active tab (Aktif or Nonaktif).
     *
     * @return list<array<string, mixed>>
     */
    public function getCurrentViewRows(): array
    {
        return $this->activeTab === 'inactive'
            ? $this->inactiveMappedRows
            : $this->activeMappedRows;
    }

    /**
     * Return logic-free Edit Mode rows for the currently active tab combining target course
     * metadata with live in-memory editMappings slots.
     *
     * @return list<array<string, mixed>>
     */
    public function getCurrentEditRows(): array
    {
        return app(CurriculumEquivalencyService::class)->buildEditViewRows(
            mappedRows: $this->getCurrentViewRows(),
            editMappings: $this->editMappings,
        );
    }

    /**
     * Return the translated empty-state message for the currently active tab.
     */
    public function getCurrentEmptyMessage(): string
    {
        return $this->activeTab === 'inactive'
            ? __('academic.curriculum_management.study_program_curricula.equivalencies.empty.inactive')
            : __('academic.curriculum_management.study_program_curricula.equivalencies.empty.active');
    }

    /**
     * Return the left grouped header heading for the target curriculum year.
     */
    public function getTargetGroupHeading(): string
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return __('academic.curriculum_management.study_program_curricula.equivalencies.table.group_heading', [
            'year' => (string) $curriculum->curriculum_year,
        ]);
    }

    /**
     * Return the right grouped header heading for the selected source curriculum year.
     */
    public function getSourceGroupHeading(): string
    {
        if ($this->selectedSourceYear === '') {
            return __('academic.curriculum_management.study_program_curricula.equivalencies.table.source_group_fallback');
        }

        return __('academic.curriculum_management.study_program_curricula.equivalencies.table.group_heading', [
            'year' => $this->selectedSourceYear,
        ]);
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic ->visible() closures accurately after live mode transitions.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveEquivalencies')
                ->label(__('academic.curriculum_management.study_program_curricula.equivalencies.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->isEditing && $this->canManage())
                ->action('saveEquivalencies'),

            Action::make('cancelEditing')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),

            Action::make('backToList')
                ->label(__('academic.curriculum_management.study_program_curricula.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->visible(fn (): bool => ! $this->isEditing)
                ->url(static fn (): string => StudyProgramCurriculumResource::getUrl('index')),

            Action::make('enterEditMode')
                ->label(fn (): string => $this->hasExistingMappings
                    ? __('academic.curriculum_management.study_program_curricula.equivalencies.actions.edit')
                    : __('academic.curriculum_management.study_program_curricula.equivalencies.actions.add'))
                ->icon(fn (): BackedEnum => $this->hasExistingMappings
                    ? Heroicon::OutlinedPencilSquare
                    : Heroicon::OutlinedPlus)
                ->color('success')
                ->disabled(fn (): bool => $this->selectedSourceYear === '')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->action('enterEditMode'),
        ];
    }
}
