<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentAcademicRecordsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("MK Mengulang", heading "Mengulang",
 * subheading "Mata Kuliah Mengulang Mahasiswa") on StudentResource with
 * Hitung Ulang MK Mengulang confirmation modal.
 */
class ViewStudentRepeatedCourses extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected string $view = 'filament.academic.pages.students.view-student-repeated-courses';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $repeatedCoursesViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.repeated_courses');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_repeated_courses.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_repeated_courses.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_repeated_courses.breadcrumb');
    }

    /**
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

        $this->loadRepeatedCoursesData();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_repeated_courses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
            Action::make('recalculateRepeatedCourses')
                ->label(__('academic.student_repeated_courses.actions.recalculate'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedArrowPath)
                ->modalHeading(__('academic.student_repeated_courses.modal.heading'))
                ->modalDescription(__('academic.student_repeated_courses.modal.description'))
                ->modalCancelActionLabel(__('academic.student_repeated_courses.modal.cancel'))
                ->modalSubmitActionLabel(__('academic.student_repeated_courses.modal.confirm'))
                ->action(function (): void {
                    if (! $this->record instanceof Student) {
                        return;
                    }

                    $result = app(StudentAcademicRecordsService::class)
                        ->recalculateRepeatedCourses($this->record);

                    $this->loadRepeatedCoursesData();

                    Notification::make()
                        ->success()
                        ->title(__('academic.student_repeated_courses.notifications.recalculated_title'))
                        ->body(__('academic.student_repeated_courses.notifications.recalculated_body', [
                            'courses' => $result['repeated_courses'],
                            'rows' => $result['marked_rows'],
                        ]))
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->repeatedCoursesViewData['rows'] ?? [])
            ->paginated(false)
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic.student_repeated_courses.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('course_code')
                    ->label(__('academic.student_repeated_courses.columns.course_code'))
                    ->weight('semibold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('course_name')
                    ->label(__('academic.student_repeated_courses.columns.course_name'))
                    ->wrap(),
                TextColumn::make('period_label')
                    ->label(__('academic.student_repeated_courses.columns.period'))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('credits')
                    ->label(__('academic.student_repeated_courses.columns.credits'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('semester')
                    ->label(__('academic.student_repeated_courses.columns.semester'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('grade_letter')
                    ->label(__('academic.student_repeated_courses.columns.grade'))
                    ->alignCenter()
                    ->weight('bold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
            ])
            ->emptyStateHeading(__('academic.student_repeated_courses.empty'));
    }

    public function loadRepeatedCoursesData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->repeatedCoursesViewData = app(StudentAcademicRecordsService::class)
            ->buildRepeatedCoursesData($this->record);
        $this->flushCachedTableRecords();
    }
}
