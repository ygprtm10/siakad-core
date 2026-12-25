<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentTranscriptAndKhsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Finalisasi MK", heading "Finalisasi Mata Kuliah",
 * subheading "Finalisasi MK Mahasiswa") on StudentResource allowing academic staff to
 * filter/search student courses, toggle Dipakai flags in edit mode, save & sync transcript
 * inclusion, and run Hitung Ulang Transkrip.
 */
class ManageStudentCourseFinalization extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected string $view = 'filament.academic.pages.students.manage-student-course-finalization';

    /**
     * Active status filter key (all, used, unused, in_transcript, not_in_transcript).
     */
    public string $statusFilter = 'all';

    /**
     * Active live course search string.
     */
    public ?string $searchQuery = null;

    /**
     * Whether Dipakai checkboxes are currently editable.
     */
    public bool $isEditing = false;

    /**
     * Map of enrollment_id => bool bound to native Filament checkboxes in edit mode.
     *
     * @var array<int|string, bool>
     */
    public array $usedFlags = [];

    /**
     * Logic-free Student Summary Strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free Finalisasi MK table and cumulative summary payload.
     *
     * @var array<string, mixed>
     */
    public array $finalizationViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.finalization');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_finalization.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_finalization.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_finalization.breadcrumb');
    }

    /**
     * Authorize access using the parent StudentResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Student) {
            return false;
        }

        return StudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->loadFinalizationData(syncFlags: true);
    }

    /**
     * Livewire hook refreshing filtered rows when statusFilter updates.
     */
    public function updatedStatusFilter(mixed $value): void
    {
        $this->statusFilter = is_string($value) && $value !== '' ? $value : 'all';
        $this->loadFinalizationData(syncFlags: ! $this->isEditing);
    }

    /**
     * Livewire hook refreshing filtered rows when searchQuery updates.
     */
    public function updatedSearchQuery(mixed $value): void
    {
        $this->searchQuery = is_string($value) ? $value : null;
        $this->loadFinalizationData(syncFlags: ! $this->isEditing);
    }

    /**
     * Reset search input cleanly and reload table rows.
     */
    public function resetSearch(): void
    {
        $this->searchQuery = null;
        $this->loadFinalizationData(syncFlags: ! $this->isEditing);
    }

    /**
     * Enter inline edit mode for Dipakai checkboxes.
     */
    public function startEditing(): void
    {
        $this->usedFlags = $this->finalizationViewData['all_used_map'] ?? [];
        $this->isEditing = true;
    }

    /**
     * Cancel inline edit mode and restore persisted Dipakai flags.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->loadFinalizationData(syncFlags: true);
    }

    /**
     * Persist edited Dipakai flags and immediately recalculate transcript inclusion & IPK.
     */
    public function saveFinalization(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $result = app(StudentTranscriptAndKhsService::class)
            ->saveFinalizationFlags($this->record, $this->usedFlags);

        $this->isEditing = false;
        $this->record->refresh();
        $this->loadFinalizationData(syncFlags: true);

        Notification::make()
            ->success()
            ->title(__('academic.student_finalization.notifications.saved_title'))
            ->body(__('academic.student_finalization.notifications.saved_body', [
                'courses' => $result['transcript_courses'],
                'sks' => $result['passed_sks'],
                'ipk' => number_format((float) $result['ipk'], 2, ',', '.'),
            ]))
            ->send();
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_finalization.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
            Action::make('recalculateTranscript')
                ->label(__('academic.student_finalization.actions.recalculate'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedArrowPath)
                ->modalHeading(__('academic.student_transcript.modals.recalculate_heading'))
                ->modalDescription(__('academic.student_transcript.modals.recalculate_description'))
                ->modalCancelActionLabel(__('academic.student_transcript.modals.cancel'))
                ->modalSubmitActionLabel(__('academic.student_transcript.modals.confirm'))
                ->action(function (): void {
                    if (! $this->record instanceof Student) {
                        return;
                    }

                    $result = app(StudentTranscriptAndKhsService::class)
                        ->recalculateStudentTranscript($this->record);

                    $this->isEditing = false;
                    $this->record->refresh();
                    $this->loadFinalizationData(syncFlags: true);

                    Notification::make()
                        ->success()
                        ->title(__('academic.student_transcript.notifications.recalculated_title'))
                        ->body(__('academic.student_transcript.notifications.recalculated_body', [
                            'courses' => $result['transcript_courses'],
                            'sks' => $result['passed_sks'],
                            'ipk' => number_format((float) $result['ipk'], 2, ',', '.'),
                        ]))
                        ->send();
                }),
        ];
    }

    /**
     * Native Filament 5 filter & search toolbar form (zero raw HTML inputs/selects).
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                Select::make('statusFilter')
                    ->label(__('academic.student_finalization.filters.status'))
                    ->options(static fn (): array => app(StudentTranscriptAndKhsService::class)->getFinalizationFilterOptions())
                    ->selectablePlaceholder(false)
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->statusFilter = is_string($state) && $state !== '' ? $state : 'all';
                        $this->loadFinalizationData(syncFlags: ! $this->isEditing);
                    }),
                TextInput::make('searchQuery')
                    ->label(__('academic.student_finalization.filters.search'))
                    ->placeholder(__('academic.student_finalization.filters.search_placeholder'))
                    ->prefixIcon(Heroicon::OutlinedMagnifyingGlass)
                    ->live(debounce: 300)
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->searchQuery = is_string($state) ? $state : null;
                        $this->loadFinalizationData(syncFlags: ! $this->isEditing);
                    }),
            ]);
    }

    /**
     * Refresh the logic-free summary strip and Finalisasi MK dataset.
     */
    public function loadFinalizationData(bool $syncFlags = false): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->finalizationViewData = app(StudentTranscriptAndKhsService::class)
            ->buildFinalizationViewData($this->record, $this->statusFilter, $this->searchQuery);

        if ($syncFlags) {
            $this->usedFlags = $this->finalizationViewData['all_used_map'] ?? [];
        }
    }
}
