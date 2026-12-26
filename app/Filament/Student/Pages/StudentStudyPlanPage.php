<?php

namespace App\Filament\Student\Pages;

use App\Enums\StudyPlanStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\StudyPlanService;
use App\Services\Academic\StudyPlanValidationService;
use App\Services\Finance\AcademicBlockingService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;

/**
 * Interactive Student Study Plan (KRS) Custom Page on /student:
 * live AcademicBlockingService banner, SKS quota meter, interactive Add/Remove class toggles,
 * Submit to Advisor action, and Download KRS PDF button.
 */
class StudentStudyPlanPage extends Page
{
    use HasStudentNavigation;

    public string $search = '';

    #[Computed]
    public function catalog(): array
    {
        $term = trim($this->search);

        return array_filter($this->offeredClasses, static fn (array $row): bool =>
            $term === '' || mb_stripos(implode(' ', [$row['course_code'], $row['course_name'], $row['class_name']]), $term) !== false
        );
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.student.pages.student-study-plan-page';

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.study_plan.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.study_plan.title');
    }

    /**
     * Add an offered course class to the student's active KRS via StudyPlanService.
     */
    public function addClass(int $courseClassId): void
    {
        $student = $this->student;
        $period = $this->activePeriod;
        $courseClass = CourseClass::query()->withoutUnitScope()->find($courseClassId);

        if ($student === null || $period === null || $courseClass === null) {
            return;
        }

        try {
            app(StudyPlanService::class)->addCourseClass($student, $period, $courseClass);
            $this->clearComputedCaches();

            Notification::make()
                ->title(__('academic.notifications.class_added_to_krs'))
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
     * Remove a selected course class from the student's editable KRS via StudyPlanService.
     */
    public function removeClass(int $courseClassId): void
    {
        $plan = $this->currentStudyPlan;
        $courseClass = CourseClass::query()->withoutUnitScope()->find($courseClassId);

        if ($plan === null || $courseClass === null) {
            return;
        }

        try {
            app(StudyPlanService::class)->removeCourseClass($plan, $courseClass);
            $this->clearComputedCaches();

            Notification::make()
                ->title(__('academic.notifications.class_removed_from_krs'))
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
     * Submit the student's draft/rejected KRS to their Academic Advisor (PA).
     */
    public function submitStudyPlan(): void
    {
        $plan = $this->currentStudyPlan;

        if ($plan === null) {
            return;
        }

        try {
            app(StudyPlanService::class)->submit($plan);
            $this->clearComputedCaches();

            Notification::make()
                ->title(__('academic.notifications.study_plan_submitted'))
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
     * Resolve the currently authenticated student record.
     */
    #[Computed]
    public function student(): ?Student
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Student::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Resolve the active academic period.
     */
    #[Computed]
    public function activePeriod(): ?AcademicPeriod
    {
        return AcademicPeriod::query()->active()->first();
    }

    /**
     * Resolve the student's StudyPlan for the active period.
     */
    #[Computed]
    public function currentStudyPlan(): ?StudyPlan
    {
        $student = $this->student;
        $period = $this->activePeriod;

        if ($student === null || $period === null) {
            return null;
        }

        return StudyPlan::query()
            ->with(['items.course', 'items.courseClass.room', 'items.courseClass.lecturers'])
            ->where('student_id', $student->getKey())
            ->where('academic_period_id', $period->getKey())
            ->first();
    }

    /**
     * Live financial blocking details computed via AcademicBlockingService.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function blockingStatus(): array
    {
        $student = $this->student;
        $period = $this->activePeriod;

        if ($student === null || $period === null) {
            return [
                'eligible' => false,
                'blocked' => true,
                'reason' => __('finance.student_portal.widget.no_student_profile'),
                'billing_url' => StudentBillingPage::getUrl(panel: 'student'),
            ];
        }

        $result = app(AcademicBlockingService::class)->check($student, 'krs', $period);
        $result['billing_url'] = StudentBillingPage::getUrl(panel: 'student');

        return $result;
    }

    /**
     * SKS quota meter and KRS status summary computed in PHP.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function quotaSummary(): array
    {
        $student = $this->student;
        $period = $this->activePeriod;
        $plan = $this->currentStudyPlan;

        $maxCredits = $plan?->max_credits_allowed
            ?? ($student !== null && $period !== null
                ? app(StudyPlanValidationService::class)->resolveMaxCredits($student, $period)
                : 0);
        $totalCredits = (int) ($plan?->total_credits ?? 0);
        $percentage = $maxCredits > 0 ? min(100, (int) round(($totalCredits / $maxCredits) * 100)) : 0;
        $isEditable = $plan === null || $plan->isEditableByStudent();
        $canSubmit = $plan !== null && $plan->isEditableByStudent() && $plan->items->isNotEmpty() && (bool) $this->blockingStatus['eligible'];

        return [
            'period_name' => $period?->name ?? '-',
            'total_credits' => $totalCredits,
            'max_credits' => $maxCredits,
            'remaining_credits' => max(0, $maxCredits - $totalCredits),
            'percentage' => $percentage,
            'status_label' => $plan?->status?->getLabel() ?? StudyPlanStatus::Draft->getLabel(),
            'status_color' => $plan?->status?->getColor() ?? 'gray',
            'rejection_note' => $plan?->rejection_note,
            'is_editable' => $isEditable,
            'can_submit' => $canSubmit,
            'can_download_pdf' => $plan !== null && $plan->status === StudyPlanStatus::Approved,
            'pdf_url' => $plan !== null ? route('documents.krs.pdf', ['studyPlan' => $plan->getKey()]) : null,
        ];
    }

    /**
     * Currently selected KRS items formatted for display.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function selectedItems(): array
    {
        $plan = $this->currentStudyPlan;

        if ($plan === null) {
            return [];
        }

        return $plan->items
            ->map(static fn (StudyPlanItem $item): array => [
                'course_class_id' => (int) $item->course_class_id,
                'course_code' => $item->course?->code ?? '-',
                'course_name' => $item->course?->name ?? '-',
                'class_name' => $item->courseClass?->name ?? '-',
                'credits' => (int) $item->credits,
                'schedule' => $item->courseClass?->schedule_label ?? '-',
                'room' => $item->courseClass?->room?->code ?? '-',
                'lecturer' => $item->courseClass?->lecturers?->first()?->display_name ?? '-',
            ])
            ->values()
            ->all();
    }

    /**
     * Interactive offered class catalog with enrollment state and seat availability.
     *
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function offeredClasses(): array
    {
        $student = $this->student;
        $period = $this->activePeriod;

        if ($student === null || $period === null) {
            return [];
        }

        $plan = $this->currentStudyPlan;
        $planId = $plan?->getKey();
        $selectedClassIds = $plan !== null
            ? $plan->items->pluck('course_class_id')->map(static fn (mixed $id): int => (int) $id)->all()
            : [];

        $validationService = app(StudyPlanValidationService::class);

        return CourseClass::query()
            ->withoutUnitScope()
            ->with(['course', 'room', 'lecturers'])
            ->where('academic_period_id', $period->getKey())
            ->where('study_program_id', $student->study_program_id)
            ->where('is_active', true)
            ->orderBy('course_id')
            ->orderBy('name')
            ->get()
            ->map(static function (CourseClass $class) use ($validationService, $planId, $selectedClassIds): array {
                $availableSeats = $validationService->getAvailableSeats($class, $planId);
                $isSelected = in_array($class->getKey(), $selectedClassIds, true);

                return [
                    'id' => $class->getKey(),
                    'course_code' => $class->course?->code ?? '-',
                    'course_name' => $class->course?->name ?? '-',
                    'class_name' => $class->name,
                    'credits' => (int) ($class->course?->total_credits ?? 0),
                    'schedule' => $class->schedule_label,
                    'room' => $class->room?->code ?? '-',
                    'lecturer' => $class->lecturers->first()?->display_name ?? '-',
                    'seats_label' => sprintf('%d / %d', $availableSeats, (int) $class->capacity),
                    'is_selected' => $isSelected,
                    'is_full' => ! $isSelected && $availableSeats <= 0,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Invalidate memoized computed properties after state changes.
     */
    private function clearComputedCaches(): void
    {
        unset(
            $this->currentStudyPlan,
            $this->quotaSummary,
            $this->selectedItems,
            $this->offeredClasses,
        );
    }
}
