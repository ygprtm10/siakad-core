<?php

namespace App\Filament\Academic\Pages;

use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Exceptions\AcademicException;
use App\Models\Academic\Lecturer;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\StudyPlanService;
use App\Services\Finance\AcademicBlockingService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Task-oriented Academic Advisory (Perwalian) Custom Page on /academic:
 * filterable advisee list with inline KRS course review slide-over/panel
 * and one-click Approve or Request Revision actions powered by StudyPlanService.
 */
class AcademicAdvisoryPage extends Page
{
    use UsesLecturerWorkspace;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.academic.pages.academic-advisory-page';

    public ?int $selectedPeriodId = null;

    public string $statusFilter = 'all';

    public string $search = '';

    public ?int $reviewingStudyPlanId = null;

    public string $revisionNote = '';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.navigation.lecturer_workspace');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturer_portal.advising.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.lecturer_portal.advising.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->hasAnyRole([UserRole::Lecturer->value, UserRole::SuperAdmin->value]);
    }

    public function mount(): void
    {
        $this->selectedPeriodId = AcademicPeriod::query()->active()->value('id')
            ?? AcademicPeriod::query()->orderByDesc('code')->value('id');
    }

    /**
     * Open the inline KRS review drawer/panel for an advisee's Study Plan.
     */
    public function openReview(int $studyPlanId): void
    {
        $this->reviewingStudyPlanId = $studyPlanId;
        $this->revisionNote = '';
    }

    /**
     * Close the active KRS review panel.
     */
    public function closeReview(): void
    {
        $this->reviewingStudyPlanId = null;
        $this->revisionNote = '';
    }

    /**
     * One-click Approve action for a submitted advisee Study Plan (KRS).
     */
    public function approveStudyPlan(int $studyPlanId): void
    {
        $plan = $this->findAuthorizedStudyPlan($studyPlanId);

        if ($plan === null) {
            return;
        }

        try {
            /** @var User $actor */
            $actor = Auth::user();
            app(StudyPlanService::class)->approve($plan, $actor);

            $this->closeReview();
            unset($this->adviseeRows, $this->reviewingDetail);

            Notification::make()
                ->title(__('academic.notifications.study_plan_approved'))
                ->success()
                ->send();
        } catch (AcademicException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Request revision (reject) for a submitted advisee Study Plan with mandatory note.
     */
    public function rejectStudyPlan(int $studyPlanId): void
    {
        $this->validate([
            'revisionNote' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $plan = $this->findAuthorizedStudyPlan($studyPlanId);

        if ($plan === null) {
            return;
        }

        try {
            /** @var User $actor */
            $actor = Auth::user();
            app(StudyPlanService::class)->reject($plan, $actor, $this->revisionNote);

            $this->closeReview();
            unset($this->adviseeRows, $this->reviewingDetail);

            Notification::make()
                ->title(__('academic.notifications.study_plan_rejected'))
                ->warning()
                ->send();
        } catch (AcademicException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Selectable academic periods for the filter bar.
     *
     * @return list<array{id: int, label: string}>
     */
    #[Computed]
    public function periodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->get()
            ->map(static fn (AcademicPeriod $period): array => [
                'id' => $period->getKey(),
                'label' => sprintf('%s — %s', $period->code, $period->name),
            ])
            ->values()
            ->all();
    }

    /**
     * Filterable list of advisee Study Plans formatted for Blade rendering.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function adviseeRows(): array
    {
        $blockingService = app(AcademicBlockingService::class);
        $plans = $this->baseStudyPlanQuery()
            ->when($this->selectedPeriodId !== null, fn (Builder $q) => $q->where('academic_period_id', $this->selectedPeriodId))
            ->when($this->statusFilter !== 'all', fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when(filled($this->search), function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->whereHas('student', static fn (Builder $sq) => $sq
                    ->withoutUnitScope()
                    ->where(static fn (Builder $inner) => $inner
                        ->where('nim', 'like', $term)
                        ->orWhere('full_name', 'like', $term)));
            })
            ->orderByDesc('id')
            ->get();

        return $plans->map(static function (StudyPlan $plan) use ($blockingService): array {
            $isFinanciallyClear = $plan->student !== null
                ? $blockingService->isEligibleForKrs($plan->student, $plan->academicPeriod)
                : false;

            return [
                'id' => $plan->getKey(),
                'nim' => $plan->student?->nim ?? '-',
                'student_name' => $plan->student?->full_name ?? '-',
                'program_name' => $plan->student?->studyProgram?->name ?? '-',
                'period_code' => $plan->academicPeriod?->code ?? '-',
                'credits_label' => sprintf('%d / %d SKS', $plan->total_credits, $plan->max_credits_allowed),
                'items_count' => $plan->items->count(),
                'status_label' => $plan->status->getLabel(),
                'status_color' => $plan->status->getColor(),
                'can_decide' => $plan->status === StudyPlanStatus::Submitted,
                'is_financially_clear' => $isFinanciallyClear,
                'rejection_note' => $plan->rejection_note,
            ];
        })->values()->all();
    }

    /**
     * Detailed KRS payload for the currently opened advisee review panel.
     *
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function reviewingDetail(): ?array
    {
        if ($this->reviewingStudyPlanId === null) {
            return null;
        }

        $plan = $this->findAuthorizedStudyPlan($this->reviewingStudyPlanId);

        if ($plan === null) {
            return null;
        }

        $plan->loadMissing(['student.studyProgram', 'academicPeriod', 'items.course', 'items.courseClass.room']);

        return [
            'id' => $plan->getKey(),
            'nim' => $plan->student?->nim ?? '-',
            'student_name' => $plan->student?->full_name ?? '-',
            'program_name' => $plan->student?->studyProgram?->name ?? '-',
            'period_name' => $plan->academicPeriod?->name ?? '-',
            'credits_label' => sprintf('%d / %d SKS', $plan->total_credits, $plan->max_credits_allowed),
            'status_label' => $plan->status->getLabel(),
            'status_color' => $plan->status->getColor(),
            'can_decide' => $plan->status === StudyPlanStatus::Submitted,
            'rejection_note' => $plan->rejection_note,
            'courses' => $plan->items->map(static fn (StudyPlanItem $item): array => [
                'code' => $item->course?->code ?? '-',
                'name' => $item->course?->name ?? '-',
                'class_name' => $item->courseClass?->name ?? '-',
                'credits' => (int) $item->credits,
                'schedule' => $item->courseClass?->schedule_label ?? '-',
                'room' => $item->courseClass?->room?->code ?? '-',
            ])->values()->all(),
        ];
    }

    /**
     * Build the base StudyPlan query authorized for the current lecturer or SuperAdmin.
     *
     * @return Builder<StudyPlan>
     */
    private function baseStudyPlanQuery(): Builder
    {
        $user = Auth::user();
        $lecturer = $this->getCurrentLecturer();

        $query = StudyPlan::query()
            ->with(['student.studyProgram', 'academicPeriod', 'items.course', 'items.courseClass']);

        if ($lecturer !== null) {
            $query->whereHas('student', static function (Builder $studentQuery) use ($lecturer): void {
                $studentQuery->withoutUnitScope()->where('advisor_lecturer_id', $lecturer->getKey());
            });
        } elseif (! ($user instanceof User && $user->hasRole(UserRole::SuperAdmin->value))) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /**
     * Find a specific StudyPlan ensuring the active user is authorized to advise it.
     */
    private function findAuthorizedStudyPlan(int $studyPlanId): ?StudyPlan
    {
        return $this->baseStudyPlanQuery()
            ->whereKey($studyPlanId)
            ->first();
    }

    /**
     * Resolve the currently authenticated lecturer profile, if linked.
     */
    private function getCurrentLecturer(): ?Lecturer
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Lecturer::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }
}
