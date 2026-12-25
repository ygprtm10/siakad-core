<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentFinalClustersService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Dedicated Sunting KRS Add page ({record}/sunting-krs/tambah) inside StudentResource,
 * keeping Sunting KRS highlighted in the left sub-navigation.
 */
class CreateStudentKrsEdit extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected string $view = 'filament.academic.pages.students.form-student-krs-edit';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_krs_edits.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_krs_edits.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_krs_edits.breadcrumbs.create');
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

        return StudentResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var Student $student */
        $student = $this->record;
        $progressService = app(StudentAcademicProgressService::class);
        $finalService = app(StudentFinalClustersService::class);

        $this->summaryViewData = $progressService->buildStudentSummaryHeader($student);

        $requestedPeriodId = request()->query('period_id');
        $defaultPeriodId = is_numeric($requestedPeriodId) && (int) $requestedPeriodId > 0
            ? (int) $requestedPeriodId
            : $finalService->resolveActivePeriod()?->getKey();

        $curriculumOptions = $finalService->getCurriculumYearOptions($student);
        $defaultCurriculumYear = filled($student->curriculum_year) && array_key_exists((string) $student->curriculum_year, $curriculumOptions)
            ? (string) $student->curriculum_year
            : (string) (array_key_first($curriculumOptions) ?? '2026');

        $this->form->fill([
            'ref_academic_period_id' => $defaultPeriodId,
            'curriculum_year' => $defaultCurriculumYear,
            'course_id' => null,
            'lecture_class_id' => null,
            'final_score' => null,
            'grade_letter' => null,
            'is_passed' => false,
            'is_default_grade' => false,
            'is_grade_deferred' => false,
            'is_valid_locked' => false,
        ]);
    }

    public function save(): void
    {
        abort_unless($this->record instanceof Student && StudentResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        try {
            $enrollment = app(StudentFinalClustersService::class)
                ->addStudentToClassViaSuntingKrs($this->record, $state);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__('academic.student_krs_edits.notifications.created'))
            ->send();

        $this->redirect(StudentResource::getUrl('view-krs-edit', [
            'record' => $this->record,
            'enrollment' => $enrollment->getKey(),
        ], panel: 'academic'));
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
                ->label(__('academic.student_krs_edits.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => StudentResource::getUrl('krs-edits', array_filter([
                    'record' => $this->record,
                    'period_id' => $this->data['ref_academic_period_id'] ?? null,
                ]), panel: 'academic')),

            Action::make('save')
                ->label(__('academic.student_krs_edits.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $progressService = app(StudentAcademicProgressService::class);
        $finalService = app(StudentFinalClustersService::class);

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Callout::make(__('academic.student_krs_edits.notices.heading'))
                    ->warning()
                    ->description(__('academic.student_krs_edits.notices.create_locked'))
                    ->visible(static fn (Get $get): bool => ! $finalService->isPeriodIdEditableForGrades(
                        is_numeric($get('ref_academic_period_id')) ? (int) $get('ref_academic_period_id') : null,
                    ))
                    ->columnSpanFull(),

                Section::make(__('academic.student_krs_edits.detail_subheading'))
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    Select::make('ref_academic_period_id')
                                        ->label(__('academic.student_krs_edits.fields.period'))
                                        ->options(fn (): array => $this->record instanceof Student
                                            ? $progressService->getStudentPeriodOptions($this->record)
                                            : [])
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(static function (Set $set): void {
                                            $set('course_id', null);
                                            $set('lecture_class_id', null);
                                        }),

                                    Select::make('curriculum_year')
                                        ->label(__('academic.student_krs_edits.fields.curriculum'))
                                        ->options(fn (): array => $this->record instanceof Student
                                            ? $finalService->getCurriculumYearOptions($this->record)
                                            : [])
                                        ->native(false)
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(static function (Set $set): void {
                                            $set('course_id', null);
                                            $set('lecture_class_id', null);
                                        }),

                                    Select::make('course_id')
                                        ->label(__('academic.student_krs_edits.fields.course'))
                                        ->options(static fn (Get $get): array => $finalService->getCourseOptionsForPeriodAndCurriculum(
                                            is_numeric($get('ref_academic_period_id')) ? (int) $get('ref_academic_period_id') : null,
                                            is_string($get('curriculum_year')) ? $get('curriculum_year') : null,
                                        ))
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(static function (Set $set): void {
                                            $set('lecture_class_id', null);
                                        }),

                                    Select::make('lecture_class_id')
                                        ->label(__('academic.student_krs_edits.fields.class_name'))
                                        ->placeholder(__('academic.student_krs_edits.placeholders.select_course_first'))
                                        ->options(static fn (Get $get): array => $finalService->getLectureClassOptionsForPeriodAndCourse(
                                            is_numeric($get('ref_academic_period_id')) ? (int) $get('ref_academic_period_id') : null,
                                            is_numeric($get('course_id')) ? (int) $get('course_id') : null,
                                        ))
                                        ->searchable()
                                        ->native(false)
                                        ->required()
                                        ->live(),
                                ])->columnSpan(1),

                                Group::make([
                                    TextInput::make('final_score')
                                        ->label(__('academic.student_krs_edits.fields.numeric_score'))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->step('0.01')
                                        ->nullable()
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(static function (mixed $state, Get $get, Set $set) use ($finalService): void {
                                            $classId = is_numeric($get('lecture_class_id')) ? (int) $get('lecture_class_id') : null;
                                            $class = $classId !== null ? LectureClass::query()->withoutUnitScope()->find($classId) : null;
                                            $resolved = $finalService->resolveGradeFromNumericScore($class, $state);

                                            $set('grade_letter', $resolved['grade_letter']);
                                            if ($resolved['is_passed'] !== null) {
                                                $set('is_passed', $resolved['is_passed']);
                                            }
                                        }),

                                    Select::make('grade_letter')
                                        ->label(__('academic.student_krs_edits.fields.grade_letter'))
                                        ->options(static function (Get $get) use ($finalService): array {
                                            $classId = is_numeric($get('lecture_class_id')) ? (int) $get('lecture_class_id') : null;
                                            $class = $classId !== null ? LectureClass::query()->withoutUnitScope()->find($classId) : null;

                                            return $finalService->getGradeLetterOptionsForClass($class);
                                        })
                                        ->searchable()
                                        ->native(false)
                                        ->nullable(),

                                    Checkbox::make('is_passed')
                                        ->label(__('academic.student_krs_edits.fields.is_passed')),

                                    Checkbox::make('is_default_grade')
                                        ->label(__('academic.student_krs_edits.fields.is_default_grade')),

                                    Checkbox::make('is_grade_deferred')
                                        ->label(__('academic.student_krs_edits.fields.is_grade_deferred')),

                                    Checkbox::make('is_valid_locked')
                                        ->label(__('academic.student_krs_edits.fields.is_valid_locked')),
                                ])
                                    ->visible(static fn (Get $get): bool => $finalService->isPeriodIdEditableForGrades(
                                        is_numeric($get('ref_academic_period_id')) ? (int) $get('ref_academic_period_id') : null,
                                    ))
                                    ->columnSpan(1),
                            ]),
                    ]),
            ]);
    }
}
