<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Course;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGradeConversion;
use App\Services\Academic\SemesterStatusService;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentAcademicRecordsService;
use App\Services\Academic\TransferStudentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Nilai Konversi", heading "Konversi Nilai",
 * subheading "Mahasiswa Pindahan") on StudentResource displaying transfer-tailored
 * header strip, live Periode filter, and converted grades table with add/edit/delete CRUD.
 */
class ViewStudentGradeConversions extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected string $view = 'filament.academic.pages.students.view-student-grade-conversions';

    public ?int $selectedPeriodId = null;

    /**
     * @var array<string, mixed>
     */
    public array $conversionsViewData = [];

    /**
     * Standard letter grade to grade point mapping.
     *
     * @var array<string, float>
     */
    private const GRADE_POINTS = [
        'A' => 4.00,
        'A-' => 3.75,
        'B+' => 3.50,
        'B' => 3.00,
        'B-' => 2.75,
        'C+' => 2.50,
        'C' => 2.00,
        'D' => 1.00,
        'E' => 0.00,
    ];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.grade_conversions');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_grade_conversions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_grade_conversions.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_grade_conversions.breadcrumb');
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

        $queryPeriodRaw = request()->query('period_id');
        $this->selectedPeriodId = is_numeric($queryPeriodRaw) ? (int) $queryPeriodRaw : null;

        $this->loadConversionsData();
    }

    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selectedPeriodId = is_numeric($value) ? (int) $value : null;
        $this->loadConversionsData();
    }

    /**
     * Register all header actions unconditionally and control visibility via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createConversion')
                ->label(__('academic.student_grade_conversions.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof Student && StudentResource::canEdit($this->record))
                ->modalHeading(__('academic.student_grade_conversions.modals.add_heading'))
                ->modalWidth('2xl')
                ->modalSubmitActionLabel(__('academic.student_grade_conversions.actions.save'))
                ->modalCancelActionLabel(__('academic.student_grade_conversions.actions.cancel'))
                ->schema(fn (): array => $this->conversionFormSchema())
                ->action(function (array $data): void {
                    if (! $this->record instanceof Student) {
                        return;
                    }

                    $gradeLetter = strtoupper(trim((string) ($data['grade_letter'] ?? 'B')));
                    $gradePoint = self::GRADE_POINTS[$gradeLetter] ?? (float) ($data['grade_point'] ?? 0.00);

                    StudentGradeConversion::query()->create([
                        'student_id' => $this->record->getKey(),
                        'ref_academic_period_id' => is_numeric($data['ref_academic_period_id'] ?? null)
                            ? (int) $data['ref_academic_period_id']
                            : $this->selectedPeriodId,
                        'origin_course_code' => trim((string) $data['origin_course_code']),
                        'origin_course_name' => trim((string) $data['origin_course_name']),
                        'origin_credits' => max(1, (int) ($data['origin_credits'] ?? 2)),
                        'origin_grade' => strtoupper(trim((string) ($data['origin_grade'] ?? 'B'))),
                        'course_id' => is_numeric($data['course_id'] ?? null) ? (int) $data['course_id'] : null,
                        'target_course_code' => trim((string) $data['target_course_code']),
                        'target_course_name' => trim((string) $data['target_course_name']),
                        'target_credits' => max(1, (int) ($data['target_credits'] ?? 2)),
                        'grade_letter' => $gradeLetter,
                        'grade_point' => $gradePoint,
                        'is_passed' => (bool) ($data['is_passed'] ?? true),
                    ]);

                    app(TransferStudentService::class)->syncStudentConversionCredits($this->record);
                    $this->loadConversionsData();

                    Notification::make()
                        ->success()
                        ->title(__('academic.student_grade_conversions.notifications.created'))
                        ->send();
                }),

            Action::make('backToList')
                ->label(__('academic.student_grade_conversions.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * Edit an existing grade conversion row via native Filament 5 modal.
     */
    public function editConversionAction(): Action
    {
        return Action::make('editConversion')
            ->label(__('academic.student_grade_conversions.actions.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->modalHeading(__('academic.student_grade_conversions.modals.edit_heading'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel(__('academic.student_grade_conversions.actions.save'))
            ->modalCancelActionLabel(__('academic.student_grade_conversions.actions.cancel'))
            ->fillForm(function (array $arguments): array {
                $conversion = $this->findOwnedConversion((int) ($arguments['id'] ?? 0));

                if (! $conversion instanceof StudentGradeConversion) {
                    return [];
                }

                return [
                    'ref_academic_period_id' => $conversion->ref_academic_period_id,
                    'origin_course_code' => $conversion->origin_course_code,
                    'origin_course_name' => $conversion->origin_course_name,
                    'origin_credits' => (int) $conversion->origin_credits,
                    'origin_grade' => $conversion->origin_grade,
                    'course_id' => $conversion->course_id,
                    'target_course_code' => $conversion->target_course_code,
                    'target_course_name' => $conversion->target_course_name,
                    'target_credits' => (int) $conversion->target_credits,
                    'grade_letter' => $conversion->grade_letter,
                    'is_passed' => (bool) $conversion->is_passed,
                ];
            })
            ->schema(fn (): array => $this->conversionFormSchema())
            ->action(function (array $arguments, array $data): void {
                if (! $this->record instanceof Student) {
                    return;
                }

                $conversion = $this->findOwnedConversion((int) ($arguments['id'] ?? 0));

                if (! $conversion instanceof StudentGradeConversion) {
                    return;
                }

                $gradeLetter = strtoupper(trim((string) ($data['grade_letter'] ?? 'B')));
                $gradePoint = self::GRADE_POINTS[$gradeLetter] ?? 0.00;

                $conversion->update([
                    'ref_academic_period_id' => is_numeric($data['ref_academic_period_id'] ?? null)
                        ? (int) $data['ref_academic_period_id']
                        : null,
                    'origin_course_code' => trim((string) $data['origin_course_code']),
                    'origin_course_name' => trim((string) $data['origin_course_name']),
                    'origin_credits' => max(1, (int) ($data['origin_credits'] ?? 2)),
                    'origin_grade' => strtoupper(trim((string) ($data['origin_grade'] ?? 'B'))),
                    'course_id' => is_numeric($data['course_id'] ?? null) ? (int) $data['course_id'] : null,
                    'target_course_code' => trim((string) $data['target_course_code']),
                    'target_course_name' => trim((string) $data['target_course_name']),
                    'target_credits' => max(1, (int) ($data['target_credits'] ?? 2)),
                    'grade_letter' => $gradeLetter,
                    'grade_point' => $gradePoint,
                    'is_passed' => (bool) ($data['is_passed'] ?? true),
                ]);

                app(TransferStudentService::class)->syncStudentConversionCredits($this->record);
                $this->loadConversionsData();

                Notification::make()
                    ->success()
                    ->title(__('academic.student_grade_conversions.notifications.updated'))
                    ->send();
            });
    }

    /**
     * Delete a grade conversion row and immediately resync student's recognized_transfer_credits.
     */
    public function deleteConversionAction(): Action
    {
        return Action::make('deleteConversion')
            ->label(__('academic.student_grade_conversions.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalHeading(__('academic.student_grade_conversions.modals.delete_heading'))
            ->modalDescription(__('academic.student_grade_conversions.modals.delete_description'))
            ->modalSubmitActionLabel(__('academic.student_grade_conversions.actions.delete'))
            ->modalCancelActionLabel(__('academic.student_grade_conversions.actions.cancel'))
            ->action(function (array $arguments): void {
                if (! $this->record instanceof Student) {
                    return;
                }

                $conversion = $this->findOwnedConversion((int) ($arguments['id'] ?? 0));

                if (! $conversion instanceof StudentGradeConversion) {
                    return;
                }

                $conversion->delete();
                app(TransferStudentService::class)->syncStudentConversionCredits($this->record);
                $this->loadConversionsData();

                Notification::make()
                    ->success()
                    ->title(__('academic.student_grade_conversions.notifications.deleted'))
                    ->send();
            });
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 3])
            ->components([
                Select::make('selectedPeriodId')
                    ->label(__('academic.student_grade_conversions.filters.period'))
                    ->placeholder(__('academic.student_grade_conversions.filters.all_periods'))
                    ->options(fn (): array => $this->record instanceof Student
                        ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                        : [])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedPeriodId = is_numeric($state) ? (int) $state : null;
                        $this->loadConversionsData();
                    })
                    ->columnSpan(1),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->conversionsViewData['rows'] ?? [])
            ->paginated(false)
            ->recordActionsColumnLabel(__('academic.student_grade_conversions.columns.actions'))
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic.student_grade_conversions.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                ColumnGroup::make(__('academic.student_grade_conversions.columns.origin_group'), [
                    TextColumn::make('origin_course_code')
                        ->label(__('academic.student_grade_conversions.columns.code'))
                        ->weight('semibold')
                        ->wrap(false)
                        ->extraAttributes(['style' => 'white-space: nowrap;']),
                    TextColumn::make('origin_course_name')
                        ->label(__('academic.student_grade_conversions.columns.course_name'))
                        ->wrap(),
                    TextColumn::make('origin_credits')
                        ->label(__('academic.student_grade_conversions.columns.credits'))
                        ->alignCenter()
                        ->wrap(false)
                        ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                    TextColumn::make('origin_grade')
                        ->label(__('academic.student_grade_conversions.columns.grade'))
                        ->alignCenter()
                        ->weight('semibold')
                        ->wrap(false)
                        ->extraAttributes(['style' => 'white-space: nowrap;']),
                ])->alignCenter(),
                ColumnGroup::make(__('academic.student_grade_conversions.columns.target_group'), [
                    TextColumn::make('target_course_code')
                        ->label(__('academic.student_grade_conversions.columns.code'))
                        ->weight('semibold')
                        ->wrap(false)
                        ->extraAttributes(['style' => 'white-space: nowrap;']),
                    TextColumn::make('target_course_name')
                        ->label(__('academic.student_grade_conversions.columns.course_name'))
                        ->wrap(),
                    TextColumn::make('target_credits')
                        ->label(__('academic.student_grade_conversions.columns.credits'))
                        ->alignCenter()
                        ->wrap(false)
                        ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                    TextColumn::make('grade_letter')
                        ->label(__('academic.student_grade_conversions.columns.grade'))
                        ->alignCenter()
                        ->weight('bold')
                        ->wrap(false)
                        ->extraAttributes(['style' => 'white-space: nowrap;']),
                    TextColumn::make('is_passed')
                        ->label(__('academic.student_grade_conversions.columns.passed'))
                        ->alignCenter()
                        ->badge()
                        ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                            ? __('academic.student_grade_conversions.status.passed')
                            : __('academic.student_grade_conversions.status.failed'))
                        ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'danger')
                        ->icon(static fn (mixed $state): Heroicon => (bool) $state ? Heroicon::Check : Heroicon::XMark),
                ])->alignCenter(),
            ])
            ->recordActions([
                Action::make('edit')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.student_grade_conversions.actions.edit'))
                    ->tooltip(__('academic.student_grade_conversions.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(fn (): bool => (bool) ($this->conversionsViewData['can_edit'] ?? false))
                    ->modalHeading(__('academic.student_grade_conversions.modals.edit_heading'))
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel(__('academic.student_grade_conversions.actions.save'))
                    ->modalCancelActionLabel(__('academic.student_grade_conversions.actions.cancel'))
                    ->fillForm(function (array $record): array {
                        $conversion = $this->findOwnedConversion((int) ($record['id'] ?? 0));

                        if (! $conversion instanceof StudentGradeConversion) {
                            return [];
                        }

                        return [
                            'ref_academic_period_id' => $conversion->ref_academic_period_id,
                            'origin_course_code' => $conversion->origin_course_code,
                            'origin_course_name' => $conversion->origin_course_name,
                            'origin_credits' => (int) $conversion->origin_credits,
                            'origin_grade' => $conversion->origin_grade,
                            'course_id' => $conversion->course_id,
                            'target_course_code' => $conversion->target_course_code,
                            'target_course_name' => $conversion->target_course_name,
                            'target_credits' => (int) $conversion->target_credits,
                            'grade_letter' => $conversion->grade_letter,
                            'is_passed' => (bool) $conversion->is_passed,
                        ];
                    })
                    ->schema(fn (): array => $this->conversionFormSchema())
                    ->action(function (array $record, array $data): void {
                        if (! $this->record instanceof Student) {
                            return;
                        }

                        $conversion = $this->findOwnedConversion((int) ($record['id'] ?? 0));

                        if (! $conversion instanceof StudentGradeConversion) {
                            return;
                        }

                        $gradeLetter = strtoupper(trim((string) ($data['grade_letter'] ?? 'B')));
                        $gradePoint = self::GRADE_POINTS[$gradeLetter] ?? 0.00;

                        $conversion->update([
                            'ref_academic_period_id' => is_numeric($data['ref_academic_period_id'] ?? null)
                                ? (int) $data['ref_academic_period_id']
                                : null,
                            'origin_course_code' => trim((string) $data['origin_course_code']),
                            'origin_course_name' => trim((string) $data['origin_course_name']),
                            'origin_credits' => max(1, (int) ($data['origin_credits'] ?? 2)),
                            'origin_grade' => strtoupper(trim((string) ($data['origin_grade'] ?? 'B'))),
                            'course_id' => is_numeric($data['course_id'] ?? null) ? (int) $data['course_id'] : null,
                            'target_course_code' => trim((string) $data['target_course_code']),
                            'target_course_name' => trim((string) $data['target_course_name']),
                            'target_credits' => max(1, (int) ($data['target_credits'] ?? 2)),
                            'grade_letter' => $gradeLetter,
                            'grade_point' => $gradePoint,
                            'is_passed' => (bool) ($data['is_passed'] ?? true),
                        ]);

                        app(TransferStudentService::class)->syncStudentConversionCredits($this->record);
                        $this->loadConversionsData();

                        Notification::make()
                            ->success()
                            ->title(__('academic.student_grade_conversions.notifications.updated'))
                            ->send();
                    }),
                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.student_grade_conversions.actions.delete'))
                    ->tooltip(__('academic.student_grade_conversions.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => (bool) ($this->conversionsViewData['can_edit'] ?? false))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('academic.student_grade_conversions.modals.delete_heading'))
                    ->modalDescription(__('academic.student_grade_conversions.modals.delete_description'))
                    ->modalSubmitActionLabel(__('academic.student_grade_conversions.actions.delete'))
                    ->modalCancelActionLabel(__('academic.student_grade_conversions.actions.cancel'))
                    ->action(function (array $record): void {
                        if (! $this->record instanceof Student) {
                            return;
                        }

                        $conversion = $this->findOwnedConversion((int) ($record['id'] ?? 0));

                        if (! $conversion instanceof StudentGradeConversion) {
                            return;
                        }

                        $conversion->delete();
                        app(TransferStudentService::class)->syncStudentConversionCredits($this->record);
                        $this->loadConversionsData();

                        Notification::make()
                            ->success()
                            ->title(__('academic.student_grade_conversions.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('academic.student_grade_conversions.empty_banner'));
    }

    public function loadConversionsData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->conversionsViewData = app(StudentAcademicRecordsService::class)
            ->buildGradeConversionsData($this->record, $this->selectedPeriodId);
        $this->conversionsViewData['can_edit'] = StudentResource::canEdit($this->record);
        $this->flushCachedTableRecords();
    }

    /**
     * Native Filament 5 modal schema for adding or editing a grade conversion record.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function conversionFormSchema(): array
    {
        $gradeOptions = array_combine(array_keys(self::GRADE_POINTS), array_keys(self::GRADE_POINTS));

        return [
            Select::make('ref_academic_period_id')
                ->label(__('academic.student_grade_conversions.filters.period'))
                ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                ->default(fn (): ?int => $this->selectedPeriodId ?? app(SemesterStatusService::class)->resolveDefaultAcademicPeriodId())
                ->searchable()
                ->native(false)
                ->nullable(),

            Grid::make(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('origin_course_code')
                        ->label(__('academic.student_grade_conversions.form.origin_course_code'))
                        ->maxLength(30)
                        ->required(),

                    TextInput::make('origin_course_name')
                        ->label(__('academic.student_grade_conversions.form.origin_course_name'))
                        ->maxLength(180)
                        ->required(),

                    TextInput::make('origin_credits')
                        ->label(__('academic.student_grade_conversions.form.origin_credits'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->default(3)
                        ->required(),

                    Select::make('origin_grade')
                        ->label(__('academic.student_grade_conversions.form.origin_grade'))
                        ->options($gradeOptions)
                        ->default('B')
                        ->native(false)
                        ->required(),
                ]),

            Select::make('course_id')
                ->label(__('academic.student_grade_conversions.form.target_course_select'))
                ->placeholder(__('academic.student_grade_conversions.form.target_course_placeholder'))
                ->options(fn (): array => $this->getTargetCourseOptions())
                ->searchable()
                ->native(false)
                ->live()
                ->nullable()
                ->afterStateUpdated(static function (mixed $state, Set $set): void {
                    if (! is_numeric($state)) {
                        return;
                    }

                    $course = Course::query()->withoutUnitScope()->find((int) $state);
                    if (! $course instanceof Course) {
                        return;
                    }

                    $credits = max(1, (int) round((float) ($course->credits > 0 ? $course->credits : $course->total_credits)));
                    $set('target_course_code', (string) $course->code);
                    $set('target_course_name', (string) $course->name);
                    $set('target_credits', $credits);
                }),

            Grid::make(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('target_course_code')
                        ->label(__('academic.student_grade_conversions.form.target_course_code'))
                        ->maxLength(30)
                        ->required(),

                    TextInput::make('target_course_name')
                        ->label(__('academic.student_grade_conversions.form.target_course_name'))
                        ->maxLength(180)
                        ->required(),

                    TextInput::make('target_credits')
                        ->label(__('academic.student_grade_conversions.form.target_credits'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->default(3)
                        ->required(),

                    Select::make('grade_letter')
                        ->label(__('academic.student_grade_conversions.form.grade_letter'))
                        ->options($gradeOptions)
                        ->default('B')
                        ->native(false)
                        ->required(),
                ]),

            Checkbox::make('is_passed')
                ->label(__('academic.student_grade_conversions.form.is_passed'))
                ->default(true),
        ];
    }

    /**
     * Build searchable course options scoped to the student's study program.
     *
     * @return array<int, string>
     */
    private function getTargetCourseOptions(): array
    {
        if (! $this->record instanceof Student) {
            return [];
        }

        return Course::query()
            ->withoutUnitScope()
            ->where('study_program_id', (int) $this->record->study_program_id)
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (Course $c): array => [
                (int) $c->getKey() => sprintf('%s - %s (%d SKS)', $c->code, $c->name, max(1, (int) round((float) ($c->credits > 0 ? $c->credits : $c->total_credits)))),
            ])
            ->all();
    }

    /**
     * Find a StudentGradeConversion strictly owned by the current student record.
     */
    private function findOwnedConversion(int $id): ?StudentGradeConversion
    {
        if ($id <= 0 || ! $this->record instanceof Student) {
            return null;
        }

        return StudentGradeConversion::query()
            ->where('student_id', $this->record->getKey())
            ->whereKey($id)
            ->first();
    }
}
