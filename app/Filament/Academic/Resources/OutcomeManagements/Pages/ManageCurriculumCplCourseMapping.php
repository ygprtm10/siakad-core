<?php

namespace App\Filament\Academic\Resources\OutcomeManagements\Pages;

use App\Filament\Academic\Resources\OutcomeManagements\OutcomeManagementResource;
use App\Models\Academic\StudyProgramCurriculum;
use App\Services\Academic\OutcomeManagementService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail Page 3: Pemetaan CPL -> MK ({record}/pemetaan-cpl-mk) inside OutcomeManagementResource
 * left record sub-navigation. Provides Aktif / Nonaktif tabs, unmapped CPL warning row, MKU lock
 * badge behavior, and View/Edit matrix saving directly into course_cpl_mappings.
 *
 * NOTE: Salin Data and Cetak Laporan header buttons on this page are intentionally deferred
 * to the next prompt.
 */
class ManageCurriculumCplCourseMapping extends Page
{
    use InteractsWithRecord;

    protected static string $resource = OutcomeManagementResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.academic.pages.outcome-managements.manage-curriculum-cpl-course-mapping';

    public bool $isEditing = false;

    public string $activeTab = 'active';

    /**
     * Master CPL columns for this curriculum.
     *
     * @var list<array{id: int, code: string, description_id: string, mapped_active_count: int, is_unmapped: bool}>
     */
    public array $cpls = [];

    /**
     * Active curriculum courses ordered by semester asc, code asc.
     *
     * @var list<array{curriculum_course_id: int, course_id: int, semester: int, code: string, name: string, credits: string, is_mku: bool, course_url: string}>
     */
    public array $activeCourses = [];

    /**
     * Inactive curriculum courses ordered by semester asc, code asc.
     *
     * @var list<array{curriculum_course_id: int, course_id: int, semester: int, code: string, name: string, credits: string, is_mku: bool, course_url: string}>
     */
    public array $inactiveCourses = [];

    /**
     * Read-only lookup of saved mappings [course_id => [cpl_id => true]].
     *
     * @var array<int, array<int, bool>>
     */
    public array $mappedLookup = [];

    /**
     * Editable Livewire checkbox matrix [course_id => [cpl_id => bool]] for active non-MKU courses.
     *
     * @var array<int, array<int, bool>>
     */
    public array $matrix = [];

    public bool $hasUnmappedCpl = false;

    public bool $hasEditableActiveCourses = false;

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.outcome_management.sub_navigation.cpl_course_mapping');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.outcome_management.mapping.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.outcome_management.sub_navigation.cpl_course_mapping');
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

        $this->refreshMatrixData();
    }

    /**
     * Determine whether the authenticated user may edit CPL -> Course mappings.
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
     * Return the URL to Manajemen CPL for the empty-CPL guard action button.
     */
    public function getManageCplsUrl(): string
    {
        return OutcomeManagementResource::getUrl('cpls', ['record' => $this->record]);
    }

    /**
     * Switch between Aktif and Nonaktif tabs without losing unsaved edit checkboxes.
     */
    public function setActiveTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['active', 'inactive'], true) ? $tab : 'active';
    }

    /**
     * Reload all CPL columns, active/inactive curriculum courses, and saved mappings.
     */
    public function refreshMatrixData(): void
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;
        $data = app(OutcomeManagementService::class)->buildCplCourseMappingData($curriculum);

        $this->cpls = $data['cpls'];
        $this->activeCourses = $data['active_courses'];
        $this->inactiveCourses = $data['inactive_courses'];
        $this->mappedLookup = $data['mapped_lookup'];
        $this->matrix = $data['editable_matrix'];
        $this->hasUnmappedCpl = $data['has_unmapped_cpl'];
        $this->hasEditableActiveCourses = $data['has_editable_active_courses'];
    }

    /**
     * Enter Edit Mode when at least one CPL and one editable active course exist.
     */
    public function enterEditMode(): void
    {
        abort_unless($this->canManage(), 403);

        $this->refreshMatrixData();

        if (count($this->cpls) === 0) {
            Notification::make()
                ->warning()
                ->title(__('academic.curriculum_management.outcome_management.mapping.notifications.no_cpls'))
                ->send();

            return;
        }

        if (! $this->hasEditableActiveCourses) {
            Notification::make()
                ->warning()
                ->title(__('academic.curriculum_management.outcome_management.mapping.notifications.no_editable_courses'))
                ->send();

            return;
        }

        $this->activeTab = 'active';
        $this->isEditing = true;
    }

    /**
     * Discard unsaved checkbox modifications and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->refreshMatrixData();
    }

    /**
     * Persist edited CPL -> Course mappings into course_cpl_mappings transactionally.
     */
    public function saveMappings(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        $savedCount = app(OutcomeManagementService::class)->saveCplCourseMappings(
            curriculum: $curriculum,
            matrix: $this->matrix,
        );

        $curriculum->refresh();
        $curriculum->loadMissing('studyProgram');
        $this->record = $curriculum;

        $this->isEditing = false;
        $this->refreshMatrixData();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.outcome_management.mapping.notifications.saved', [
                'count' => $savedCount,
            ]))
            ->send();
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic ->visible() closures cleanly across View Mode and Edit Mode.
     *
     * NOTE: Salin Data and Cetak Laporan are intentionally omitted and deferred to the next prompt.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveMappings')
                ->label(__('academic.curriculum_management.outcome_management.mapping.actions.save_data'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->isEditing && $this->canManage())
                ->action('saveMappings'),

            Action::make('cancelEditing')
                ->label(__('academic.curriculum_management.outcome_management.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action('cancelEditing'),

            Action::make('backToList')
                ->label(__('academic.curriculum_management.outcome_management.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (): bool => ! $this->isEditing)
                ->url(static fn (): string => OutcomeManagementResource::getUrl('index')),

            Action::make('editMappings')
                ->label(__('academic.curriculum_management.outcome_management.mapping.actions.edit_data'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->action('enterEditMode'),
        ];
    }
}
