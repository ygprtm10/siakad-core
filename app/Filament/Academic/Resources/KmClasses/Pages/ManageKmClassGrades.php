<?php

namespace App\Filament\Academic\Resources\KmClasses\Pages;

use App\Filament\Academic\Resources\KmClasses\KmClassResource;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassEnrollment;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * 4th Record Sub-Navigation Tab (Nilai Perkuliahan) for KmClassResource ({record}/nilai).
 *
 * Uses native Filament 5 neutral fi-ta-* grading table with <x-filament::input> controls,
 * automatic grade resolution & IPS/IPK recalculation, and confirmation-guarded Lock/Unlock actions.
 */
class ManageKmClassGrades extends Page
{
    use InteractsWithRecord;

    protected static string $resource = KmClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.km-classes.grades-tab';

    /**
     * Logic-free class summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryStrip = [];

    /**
     * Pre-computed grading rows for logic-free Blade rendering.
     *
     * @var list<array<string, mixed>>
     */
    public array $gradeRows = [];

    /**
     * Inline numeric score map keyed by enrollment ID.
     *
     * @var array<int|string, mixed>
     */
    public array $scores = [];

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.classes.tabs.grades');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.classes.grades.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.classes.grades.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('kampus_berdampak.classes.tabs.grades');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof KmClass && KmClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->reloadGradingState();
    }

    public function isGradesLocked(): bool
    {
        return $this->record instanceof KmClass && (bool) $this->record->is_grades_locked;
    }

    /**
     * Save all inline numeric scores transactionally via KampusBerdampakService.
     */
    public function saveGrades(): void
    {
        /** @var KmClass $class */
        $class = $this->record;
        abort_unless(KmClassResource::canEdit($class), 403);

        try {
            $count = app(KampusBerdampakService::class)->saveClassGrades($class, $this->scores);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        $this->record = $class->fresh();
        $this->reloadGradingState();

        Notification::make()
            ->success()
            ->title(__('kampus_berdampak.classes.grades.notifications.saved', ['count' => $count]))
            ->send();
    }

    /**
     * Reload summary strip, table rows, and score inputs from database.
     */
    public function reloadGradingState(): void
    {
        /** @var KmClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->summaryStrip = app(KampusBerdampakService::class)->buildClassSummaryStrip($class);

        $enrollments = KmClassEnrollment::query()
            ->with('kmStudent')
            ->where('km_class_id', $class->getKey())
            ->orderBy('id')
            ->get();

        $rows = [];
        $scores = [];
        $no = 1;

        foreach ($enrollments as $enrollment) {
            $id = (int) $enrollment->getKey();
            $scores[$id] = $enrollment->numeric_score !== null
                ? number_format((float) $enrollment->numeric_score, 2, '.', '')
                : '';

            $rows[] = [
                'enrollment_id' => $id,
                'no' => $no++,
                'nim' => (string) ($enrollment->kmStudent?->nim ?? '-'),
                'name' => (string) ($enrollment->kmStudent?->name ?? '-'),
                'origin_university' => (string) ($enrollment->kmStudent?->origin_university_name ?? '-'),
                'letter_grade' => (string) ($enrollment->letter_grade ?? '-'),
                'grade_point' => $enrollment->grade_point !== null
                    ? number_format((float) $enrollment->grade_point, 2, '.', '')
                    : '-',
                'is_passed' => $enrollment->is_passed,
                'passed_label' => $enrollment->is_passed === null
                    ? '-'
                    : ($enrollment->is_passed ? __('kampus_berdampak.reports.common.passed') : __('kampus_berdampak.reports.common.failed')),
                'passed_color' => $enrollment->is_passed === null
                    ? 'gray'
                    : ($enrollment->is_passed ? 'success' : 'danger'),
            ];
        }

        $this->gradeRows = $rows;
        $this->scores = $scores;
    }

    /**
     * Register ALL header actions unconditionally and control visibility via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('kampus_berdampak.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => KmClassResource::getUrl('index', panel: 'academic')),

            Action::make('saveGrades')
                ->label(__('kampus_berdampak.actions.save_grades'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof KmClass
                    && KmClassResource::canEdit($this->record)
                    && ! $this->record->is_grades_locked)
                ->action('saveGrades'),

            Action::make('lockGrades')
                ->label(__('kampus_berdampak.actions.lock_grades'))
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('warning')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedLockClosed)
                ->modalHeading(__('kampus_berdampak.classes.grades.modals.lock_heading'))
                ->modalDescription(__('kampus_berdampak.classes.grades.modals.lock_description'))
                ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                ->visible(fn (): bool => $this->record instanceof KmClass
                    && KmClassResource::canEdit($this->record)
                    && ! $this->record->is_grades_locked)
                ->action(function (): void {
                    /** @var KmClass $class */
                    $class = $this->record;
                    abort_unless(KmClassResource::canEdit($class), 403);

                    $this->record = app(KampusBerdampakService::class)->toggleClassGradeLock($class, true, Auth::id());
                    $this->reloadGradingState();

                    Notification::make()
                        ->success()
                        ->title(__('kampus_berdampak.classes.grades.notifications.locked'))
                        ->send();
                }),

            Action::make('unlockGrades')
                ->label(__('kampus_berdampak.actions.unlock_grades'))
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('info')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedLockOpen)
                ->modalHeading(__('kampus_berdampak.classes.grades.modals.unlock_heading'))
                ->modalDescription(__('kampus_berdampak.classes.grades.modals.unlock_description'))
                ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                ->visible(fn (): bool => $this->record instanceof KmClass
                    && KmClassResource::canEdit($this->record)
                    && (bool) $this->record->is_grades_locked)
                ->action(function (): void {
                    /** @var KmClass $class */
                    $class = $this->record;
                    abort_unless(KmClassResource::canEdit($class), 403);

                    $this->record = app(KampusBerdampakService::class)->toggleClassGradeLock($class, false, Auth::id());
                    $this->reloadGradingState();

                    Notification::make()
                        ->success()
                        ->title(__('kampus_berdampak.classes.grades.notifications.unlocked'))
                        ->send();
                }),
        ];
    }
}
