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
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Study Plan (KRS) page enforcing financial clearance, prerequisites, SKS cap, seat capacity, and schedule conflicts.
 */
class StudentStudyPlanPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.study_plan.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.study_plan.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.student_portal.study_plan.summary_section'))
                ->columns(4)
                ->schema([
                    TextEntry::make('active_period')
                        ->label(__('academic.fields.academic_period'))
                        ->state(fn (): string => $this->getActivePeriod()?->name ?? '-'),
                    TextEntry::make('financial_clearance')
                        ->label(__('academic.student_portal.study_plan.financial_status'))
                        ->badge()
                        ->color(fn (): string => $this->isFinanciallyEligible() ? 'success' : 'danger')
                        ->state(fn (): string => $this->isFinanciallyEligible()
                            ? __('finance.blocking.eligible')
                            : __('finance.blocking.blocked')),
                    TextEntry::make('krs_status')
                        ->label(__('academic.study_plans.fields.status'))
                        ->badge()
                        ->color(fn (): string|array|null => $this->getCurrentStudyPlan()?->status?->getColor() ?? 'gray')
                        ->state(fn (): string => $this->getCurrentStudyPlan()?->status?->getLabel() ?? StudyPlanStatus::Draft->getLabel()),
                    TextEntry::make('credits_summary')
                        ->label(__('academic.study_plans.fields.total_credits'))
                        ->state(function (): string {
                            $student = $this->getCurrentStudent();
                            $period = $this->getActivePeriod();

                            if ($student === null || $period === null) {
                                return '0 / 0 SKS';
                            }

                            $plan = $this->getCurrentStudyPlan();
                            $maxCredits = $plan?->max_credits_allowed
                                ?? app(StudyPlanValidationService::class)->resolveMaxCredits($student, $period);
                            $totalCredits = $plan?->total_credits ?? 0;

                            return sprintf('%d / %d SKS', $totalCredits, $maxCredits);
                        }),
                    TextEntry::make('rejection_note')
                        ->label(__('academic.study_plans.fields.rejection_note'))
                        ->visible(fn (): bool => filled($this->getCurrentStudyPlan()?->rejection_note))
                        ->state(fn (): string => (string) ($this->getCurrentStudyPlan()?->rejection_note ?? ''))
                        ->color('danger')
                        ->columnSpanFull(),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add_course_class')
                ->label(__('academic.actions.add_class'))
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('primary')
                ->visible(function (): bool {
                    $student = $this->getCurrentStudent();
                    $period = $this->getActivePeriod();

                    if ($student === null || $period === null) {
                        return false;
                    }

                    $plan = $this->getCurrentStudyPlan();

                    return $plan === null || $plan->isEditableByStudent();
                })
                ->form([
                    Select::make('course_class_id')
                        ->label(__('academic.course_classes.label'))
                        ->options(function (): array {
                            $student = $this->getCurrentStudent();
                            $period = $this->getActivePeriod();

                            if ($student === null || $period === null) {
                                return [];
                            }

                            $validationService = app(StudyPlanValidationService::class);
                            $planId = $this->getCurrentStudyPlan()?->getKey();

                            return CourseClass::query()
                                ->withoutUnitScope()
                                ->with(['course', 'room'])
                                ->where('academic_period_id', $period->getKey())
                                ->where('study_program_id', $student->study_program_id)
                                ->where('is_active', true)
                                ->get()
                                ->mapWithKeys(static function (CourseClass $class) use ($validationService, $planId): array {
                                    $available = $validationService->getAvailableSeats($class, $planId);

                                    return [
                                        $class->getKey() => sprintf(
                                            '%s — %s (%s) | %d SKS | %s | %s: %d/%d',
                                            $class->course?->code ?? '-',
                                            $class->course?->name ?? '-',
                                            $class->name,
                                            $class->course?->total_credits ?? 0,
                                            $class->schedule_label,
                                            __('academic.course_classes.fields.seats_left'),
                                            $available,
                                            $class->capacity,
                                        ),
                                    ];
                                })
                                ->all();
                        })
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $student = $this->getCurrentStudent();
                    $period = $this->getActivePeriod();
                    $courseClass = CourseClass::query()->withoutUnitScope()->find((int) $data['course_class_id']);

                    if ($student === null || $period === null || $courseClass === null) {
                        return;
                    }

                    try {
                        app(StudyPlanService::class)->addCourseClass($student, $period, $courseClass);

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
                }),
            Action::make('submit_krs')
                ->label(__('academic.actions.submit_krs'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('success')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $plan = $this->getCurrentStudyPlan();

                    return $plan !== null
                        && $plan->isEditableByStudent()
                        && $plan->items()->exists();
                })
                ->action(function (): void {
                    $plan = $this->getCurrentStudyPlan();

                    if ($plan === null) {
                        return;
                    }

                    try {
                        app(StudyPlanService::class)->submit($plan);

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
                }),
            Action::make('print_krs_pdf')
                ->label(__('academic.actions.print_krs_pdf'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->visible(fn (): bool => $this->getCurrentStudyPlan()?->status === StudyPlanStatus::Approved)
                ->url(fn (): string => route('documents.krs.pdf', [
                    'studyPlan' => $this->getCurrentStudyPlan()?->getKey() ?? 0,
                ]))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $plan = $this->getCurrentStudyPlan();

                return StudyPlanItem::query()
                    ->with(['course', 'courseClass.room', 'courseClass.lecturers'])
                    ->where('study_plan_id', $plan?->getKey() ?? 0)
                    ->orderBy('id');
            })
            ->columns([
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code')),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name')),
                TextColumn::make('courseClass.name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('credits')
                    ->label(__('academic.courses.fields.total_credits')),
                TextColumn::make('courseClass.schedule_label')
                    ->label(__('academic.course_classes.sections.schedule')),
                TextColumn::make('courseClass.room.code')
                    ->label(__('academic.rooms.label'))
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('remove_class')
                    ->label(__('academic.actions.remove_class'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => (bool) $this->getCurrentStudyPlan()?->isEditableByStudent())
                    ->action(function (StudyPlanItem $record): void {
                        $plan = $this->getCurrentStudyPlan();

                        if ($plan === null || $record->courseClass === null) {
                            return;
                        }

                        try {
                            app(StudyPlanService::class)->removeCourseClass($plan, $record->courseClass);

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
                    }),
            ]);
    }

    /**
     * Resolve the currently authenticated student record.
     */
    private function getCurrentStudent(): ?Student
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
    private function getActivePeriod(): ?AcademicPeriod
    {
        return AcademicPeriod::query()->active()->first();
    }

    /**
     * Resolve the student's study plan for the active academic period.
     */
    private function getCurrentStudyPlan(): ?StudyPlan
    {
        $student = $this->getCurrentStudent();
        $period = $this->getActivePeriod();

        if ($student === null || $period === null) {
            return null;
        }

        return StudyPlan::query()
            ->where('student_id', $student->getKey())
            ->where('academic_period_id', $period->getKey())
            ->first();
    }

    /**
     * Check whether the student passes financial blocking for KRS in the active period.
     */
    private function isFinanciallyEligible(): bool
    {
        $student = $this->getCurrentStudent();
        $period = $this->getActivePeriod();

        if ($student === null || $period === null) {
            return false;
        }

        return (bool) app(StudyPlanValidationService::class)
            ->checkFinancialEligibility($student, $period)['eligible'];
    }
}
