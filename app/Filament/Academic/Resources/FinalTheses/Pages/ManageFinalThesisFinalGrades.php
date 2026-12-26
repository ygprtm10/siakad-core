<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * 5th and final Record Sub-Navigation Page inside FinalThesisResource:
 * Nilai Akhir ({record}/nilai-akhir).
 *
 * Displays shared TA Summary Strip, Nilai Komponen table, Nilai Mata Kuliah (Skripsi) table
 * with Ubah Data mode (strictly protecting class-locked rows while allowing unlocked score
 * & TA-level lock editing), and Aksi > Cetak opening formal A4 LAPORAN NILAI TUGAS AKHIR
 * (/academic/rep-nilaita/{finalThesis}) in a new tab.
 */
class ManageFinalThesisFinalGrades extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-final-grades';

    public bool $isEditing = false;

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $finalGradesViewData = [];

    /**
     * Mutable course grade inputs keyed by LectureClassEnrollment ID.
     *
     * @var array<int|string, array{score?: mixed, is_locked?: bool}>
     */
    public array $courseInputs = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.final_grades.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.final_grades.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.final_grades.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.final_grades.nav_label');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis
            && FinalThesisResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();
        $this->refreshViewData();
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesis
            && FinalThesisResource::canEdit($this->record);
    }

    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        $this->refreshViewData();
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
        $this->refreshViewData();
    }

    /**
     * Persist editable unlocked Skripsi course grades & TA-level locks inside DB::transaction.
     */
    public function saveFinalGrades(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $user = Auth::user();

        app(FinalThesisFinalGradeAndRulesService::class)->saveFinalCourseGrades(
            thesis: $thesis,
            rows: $this->courseInputs,
            userId: $user !== null ? (int) $user->getKey() : null,
            userName: $user !== null ? (string) $user->name : null,
        );

        $this->record = $thesis->fresh() ?? $thesis;
        $this->isEditing = false;
        $this->resetValidation();
        $this->refreshViewData();

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.final_grades.notifications.saved'))
            ->send();
    }

    /**
     * Reload all logic-free Blade ViewModels and populate editable courseInputs state.
     */
    public function refreshViewData(): void
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);
        $this->finalGradesViewData = app(FinalThesisFinalGradeAndRulesService::class)->buildFinalGradesViewData($thesis);

        $inputs = [];
        foreach ((array) ($this->finalGradesViewData['course_rows'] ?? []) as $row) {
            $enrollmentId = (int) ($row['enrollment_id'] ?? 0);
            if ($enrollmentId <= 0) {
                continue;
            }

            $inputs[$enrollmentId] = [
                'score' => (string) ($row['score_numeric'] ?? ''),
                'is_locked' => (bool) ($row['is_locked'] ?? false),
            ];
        }

        $this->courseInputs = $inputs;
    }

    /**
     * Register ALL header actions unconditionally; control visibility strictly via ->visible().
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.final_grades.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('editData')
                ->label(__('academic.final_theses.final_grades.actions.edit_data'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage() && ! $this->isEditing)
                ->action(fn () => $this->startEditing()),

            ActionGroup::make([
                Action::make('printFinalGrades')
                    ->label(__('academic.final_theses.final_grades.actions.print'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => route('academic.final-theses.final-grades.print', ['finalThesis' => $this->record]))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.final_theses.final_grades.actions.more'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button()
                ->visible(fn (): bool => ! $this->isEditing),

            Action::make('save')
                ->label(__('academic.final_theses.final_grades.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage() && $this->isEditing)
                ->action(fn () => $this->saveFinalGrades()),

            Action::make('cancel')
                ->label(__('academic.final_theses.final_grades.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action(fn () => $this->cancelEditing()),
        ];
    }
}
