<?php

namespace App\Filament\Student\Pages;

use App\Enums\StudyPlanStatus;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\AttendanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Class Schedule and Attendance Eligibility page showing approved classes and attendance percentages.
 */
class StudentScheduleAttendancePage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.schedule.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.schedule.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print_exam_card_pdf')
                ->label(__('academic.actions.print_exam_card_pdf'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->visible(function (): bool {
                    $student = $this->getCurrentStudent();
                    $period = AcademicPeriod::query()->active()->first();

                    return $student !== null && $period !== null;
                })
                ->url(function (): string {
                    $period = AcademicPeriod::query()->active()->first();

                    return route('documents.exam-card.pdf', [
                        'student' => $this->getCurrentStudent()?->getKey() ?? 0,
                        'period' => $period?->getKey() ?? 0,
                    ]);
                })
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $student = $this->getCurrentStudent();

                return StudyPlanItem::query()
                    ->with(['studyPlan.academicPeriod', 'course', 'courseClass.classroom', 'courseClass.lecturers'])
                    ->whereHas('studyPlan', static fn (Builder $query) => $query
                        ->where('student_id', $student?->getKey() ?? 0)
                        ->where('status', StudyPlanStatus::Approved->value))
                    ->orderByDesc('id');
            })
            ->columns([
                TextColumn::make('studyPlan.academicPeriod.code')
                    ->label(__('academic.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code')),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name')),
                TextColumn::make('courseClass.name')
                    ->label(__('academic.course_classes.fields.name'))
                    ->badge(),
                TextColumn::make('courseClass.schedule_label')
                    ->label(__('academic.course_classes.sections.schedule')),
                TextColumn::make('courseClass.classroom.code')
                    ->label(__('academic.higher_education.classrooms.label'))
                    ->placeholder('-'),
                TextColumn::make('attendance_ratio')
                    ->label(__('academic.attendance.fields.present_count'))
                    ->state(function (StudyPlanItem $record): string {
                        $student = $this->getCurrentStudent();

                        if ($student === null || $record->courseClass === null) {
                            return '0 / 0';
                        }

                        $summary = app(AttendanceService::class)
                            ->getStudentClassAttendanceSummary($student, $record->courseClass);

                        return sprintf('%d / %d', $summary['present_count'], $summary['total_meetings']);
                    }),
                TextColumn::make('attendance_percentage')
                    ->label(__('academic.attendance.fields.percentage'))
                    ->state(function (StudyPlanItem $record): string {
                        $student = $this->getCurrentStudent();

                        if ($student === null || $record->courseClass === null) {
                            return '0.00%';
                        }

                        $summary = app(AttendanceService::class)
                            ->getStudentClassAttendanceSummary($student, $record->courseClass);

                        return number_format((float) $summary['attendance_percentage'], 2).'%';
                    }),
                TextColumn::make('exam_eligibility')
                    ->label(__('academic.attendance.fields.exam_eligibility'))
                    ->badge()
                    ->color(function (StudyPlanItem $record): string {
                        $student = $this->getCurrentStudent();

                        if ($student === null || $record->courseClass === null) {
                            return 'gray';
                        }

                        $summary = app(AttendanceService::class)
                            ->getStudentClassAttendanceSummary($student, $record->courseClass);

                        return $summary['is_exam_eligible'] ? 'success' : 'danger';
                    })
                    ->state(function (StudyPlanItem $record): string {
                        $student = $this->getCurrentStudent();

                        if ($student === null || $record->courseClass === null) {
                            return '-';
                        }

                        $summary = app(AttendanceService::class)
                            ->getStudentClassAttendanceSummary($student, $record->courseClass);

                        return $summary['is_exam_eligible']
                            ? __('academic.attendance.eligible')
                            : __('academic.attendance.ineligible');
                    }),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->options(static fn (): array => AcademicPeriod::query()->orderByDesc('code')->pluck('name', 'id')->all())
                    ->default(static fn (): ?int => AcademicPeriod::query()->active()->value('id'))
                    ->query(static function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('studyPlan', static fn (Builder $sub) => $sub->where('academic_period_id', (int) $data['value']));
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
}
