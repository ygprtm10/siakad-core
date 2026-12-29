<?php

namespace App\Filament\Academic\Resources\ShortSemesterCourses\Pages;

use App\Filament\Academic\Resources\ShortSemesterCourses\ShortSemesterCourseResource;
use App\Models\Academic\Course;
use App\Models\Academic\Student;
use App\Services\Academic\ShortSemesterCourseService;
use App\Services\Academic\ShortSemesterPeriodService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Add Registrants page for SIM Akademik Perkuliahan > Semester Pendek > Buka Mata Kuliah dan Kelas
 * (list-mkpendek/tambah).
 *
 * Allows selecting Kurikulum + Mata Kuliah, staging students via searchable native Filament
 * student Select + "+ Tambahkan Pendaftar", reviewing/removing staged rows in a neutral fi-ta-*
 * table, and saving all registrants atomically into short_semester_courses + short_semester_registrations.
 *
 * @property-read Schema $form
 */
class CreateShortSemesterRegistrants extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = ShortSemesterCourseResource::class;

    protected string $view = 'filament.academic.pages.short-semester-courses.create-short-semester-registrants';

    /**
     * Form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Target ShortSemesterPeriod ID resolved from query string, active period, or latest period.
     */
    public ?int $targetPeriodId = null;

    /**
     * Staged student IDs awaiting save.
     *
     * @var list<int>
     */
    public array $stagedStudentIds = [];

    /**
     * Logic-free pre-computed rows for the neutral fi-ta-* staged registrants table.
     *
     * @var list<array<string, mixed>>
     */
    public array $stagedStudentsView = [];

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.courses.add_registrants_title');
    }

    public function getBreadcrumb(): string
    {
        return __('short_semester.courses.add_registrants_title');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        return ShortSemesterCourseResource::canCreate();
    }

    public function mount(): void
    {
        abort_unless(ShortSemesterCourseResource::canCreate(), 403);

        $periodService = app(ShortSemesterPeriodService::class);
        $courseService = app(ShortSemesterCourseService::class);

        $queryPeriodId = request()->query('period_id');
        $this->targetPeriodId = is_numeric($queryPeriodId) && (int) $queryPeriodId > 0
            ? (int) $queryPeriodId
            : $periodService->resolveDefaultPeriodId();

        $queryCurriculum = request()->query('curriculum_year');
        $defaultCurriculum = is_string($queryCurriculum) && trim($queryCurriculum) !== ''
            ? trim($queryCurriculum)
            : $courseService->resolveLatestCurriculumYear();

        $queryCourseId = request()->query('course_id');
        $defaultCourseId = is_numeric($queryCourseId) && (int) $queryCourseId > 0
            ? (int) $queryCourseId
            : null;

        $this->form->fill([
            'curriculum_year' => $defaultCurriculum,
            'course_id' => $defaultCourseId,
            'selected_student_id' => null,
        ]);

        $this->refreshStagedStudentsView();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('curriculum_year')
                            ->label(__('short_semester.courses.fields.curriculum'))
                            ->options(static fn (): array => app(ShortSemesterCourseService::class)->getCurriculumYearOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required()
                            ->afterStateUpdated(static function (Set $set): void {
                                $set('course_id', null);
                            }),

                        Select::make('course_id')
                            ->label(__('short_semester.courses.fields.course'))
                            ->placeholder(__('short_semester.courses.placeholders.choose_course'))
                            ->searchable()
                            ->native(false)
                            ->required()
                            ->options(static fn (Get $get): array => app(ShortSemesterCourseService::class)
                                ->getCourseOptionsByCurriculum((string) ($get('curriculum_year') ?? '')))
                            ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(ShortSemesterCourseService::class)
                                ->getCourseOptionsByCurriculum((string) ($get('curriculum_year') ?? ''), $search))
                            ->getOptionLabelUsing(static function (mixed $value): ?string {
                                if (! is_numeric($value)) {
                                    return null;
                                }

                                $course = Course::query()->withoutUnitScope()->with('studyProgram')->find((int) $value);

                                return $course instanceof Course
                                    ? app(ShortSemesterCourseService::class)->formatCourseLabel($course)
                                    : null;
                            }),
                    ]),

                Section::make(__('short_semester.courses.sections.add_registrant'))
                    ->schema([
                        Select::make('selected_student_id')
                            ->label(__('short_semester.courses.fields.student'))
                            ->placeholder(__('short_semester.courses.placeholders.search_student'))
                            ->searchable()
                            ->native(false)
                            ->options(fn (): array => app(ShortSemesterCourseService::class)
                                ->searchStudentOptions('', $this->stagedStudentIds, 25))
                            ->getSearchResultsUsing(fn (string $search): array => app(ShortSemesterCourseService::class)
                                ->searchStudentOptions($search, $this->stagedStudentIds, 30))
                            ->getOptionLabelUsing(static function (mixed $value): ?string {
                                if (! is_numeric($value)) {
                                    return null;
                                }

                                $student = Student::query()->withoutUnitScope()->with('studyProgram')->find((int) $value);

                                return $student instanceof Student
                                    ? app(ShortSemesterCourseService::class)->formatStudentOptionLabel($student)
                                    : null;
                            }),
                    ]),
            ]);
    }

    /**
     * Append the currently selected student into the staged list, blocking duplicates cleanly.
     */
    public function stageSelectedStudent(): void
    {
        $studentId = is_numeric($this->data['selected_student_id'] ?? null)
            ? (int) $this->data['selected_student_id']
            : 0;

        if ($studentId <= 0) {
            Notification::make()
                ->warning()
                ->title(__('short_semester.courses.validation.select_student_first'))
                ->send();

            return;
        }

        if (in_array($studentId, $this->stagedStudentIds, true)) {
            Notification::make()
                ->warning()
                ->title(__('short_semester.courses.validation.duplicate_staged_student'))
                ->send();

            return;
        }

        $exists = Student::query()->withoutUnitScope()->whereKey($studentId)->exists();

        if (! $exists) {
            Notification::make()
                ->danger()
                ->title(__('short_semester.courses.validation.student_not_found'))
                ->send();

            return;
        }

        $this->stagedStudentIds[] = $studentId;
        $this->data['selected_student_id'] = null;
        $this->refreshStagedStudentsView();
    }

    /**
     * Remove a student ID from the staged registrants list.
     */
    public function removeStagedStudent(int $studentId): void
    {
        $this->stagedStudentIds = array_values(array_filter(
            $this->stagedStudentIds,
            static fn (int $id): bool => $id !== $studentId,
        ));

        $this->refreshStagedStudentsView();
    }

    /**
     * Persist the offering and all staged registrants atomically, then redirect to ViewShortSemesterCourse.
     */
    public function saveRegistrants(): void
    {
        abort_unless(ShortSemesterCourseResource::canCreate(), 403);

        $state = $this->form->getState();

        $periodId = $this->targetPeriodId ?? app(ShortSemesterPeriodService::class)->resolveDefaultPeriodId();

        if ($periodId === null) {
            Notification::make()
                ->danger()
                ->title(__('short_semester.courses.validation.period_required'))
                ->send();

            return;
        }

        if ($this->stagedStudentIds === []) {
            Notification::make()
                ->warning()
                ->title(__('short_semester.courses.validation.students_required'))
                ->send();

            return;
        }

        try {
            $result = app(ShortSemesterCourseService::class)->addRegistrants(
                shortSemesterPeriodId: $periodId,
                curriculumYear: (string) ($state['curriculum_year'] ?? ''),
                courseId: (int) ($state['course_id'] ?? 0),
                studentIds: $this->stagedStudentIds,
                userId: Auth::id() !== null ? (int) Auth::id() : null,
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            Notification::make()
                ->danger()
                ->title(is_string($message) ? $message : __('short_semester.courses.validation.students_required'))
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__('short_semester.courses.notifications.registrants_saved', [
                'added' => $result['added'],
                'skipped' => $result['skipped'],
            ]))
            ->send();

        $this->redirect(ShortSemesterCourseResource::getUrl(
            'view',
            ['record' => $result['offering']],
            panel: 'academic',
        ));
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
                ->label(__('short_semester.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => ShortSemesterCourseResource::getUrl('index', panel: 'academic')),

            Action::make('saveRegistrants')
                ->label(__('short_semester.courses.actions.save_registrants'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(static fn (): bool => ShortSemesterCourseResource::canCreate())
                ->action('saveRegistrants'),
        ];
    }

    /**
     * Rebuild the logic-free staged registrants rows for the Blade view.
     */
    protected function refreshStagedStudentsView(): void
    {
        $this->stagedStudentsView = app(ShortSemesterCourseService::class)
            ->buildStagedStudentRows($this->stagedStudentIds);
    }
}
