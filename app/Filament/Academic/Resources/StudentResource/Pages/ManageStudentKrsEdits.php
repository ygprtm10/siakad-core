<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentFinalClustersService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Sunting KRS", heading "Mahasiswa",
 * subheading "Daftar KRS Mahasiswa") on StudentResource.
 */
class ManageStudentKrsEdits extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected string $view = 'filament.academic.pages.students.manage-student-krs-edits';

    public ?int $selectedPeriodId = null;

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $krsEditViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.krs_edits');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_krs_edits.list_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_krs_edits.list_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_krs_edits.breadcrumb');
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

        $requestedPeriodId = request()->query('period_id');
        $this->selectedPeriodId = is_numeric($requestedPeriodId) && (int) $requestedPeriodId > 0
            ? (int) $requestedPeriodId
            : null;

        $this->loadKrsEditData();
    }

    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selectedPeriodId = is_numeric($value) && (int) $value > 0 ? (int) $value : null;
        $this->loadKrsEditData();
    }

    public function canManage(): bool
    {
        return $this->record instanceof Student && StudentResource::canEdit($this->record);
    }

    /**
     * Register all header actions unconditionally and gate mutating actions via ->visible(...).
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
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),

            Action::make('addKrs')
                ->label(__('academic.student_krs_edits.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => StudentResource::getUrl('create-krs-edit', array_filter([
                    'record' => $this->record,
                    'period_id' => $this->selectedPeriodId,
                ]), panel: 'academic')),
        ];
    }

    /**
     * Native Filament 5 confirmation modal for deleting a KRS enrollment row.
     */
    public function deleteEnrollmentAction(): Action
    {
        return Action::make('deleteEnrollment')
            ->label(__('academic.student_krs_edits.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalHeading(__('academic.student_krs_edits.modals.delete_heading'))
            ->modalDescription(__('academic.student_krs_edits.modals.delete_description'))
            ->modalSubmitActionLabel(__('academic.student_krs_edits.actions.delete'))
            ->modalCancelActionLabel(__('academic.actions.cancel'))
            ->action(function (array $arguments): void {
                $this->deleteEnrollmentById((int) ($arguments['enrollmentId'] ?? 0));
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->krsEditViewData['rows'] ?? [])
            ->paginated(false)
            ->recordActionsColumnLabel(__('academic.student_krs_edits.columns.actions'))
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic.student_krs_edits.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('curriculum_year')
                    ->label(__('academic.student_krs_edits.columns.curriculum'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('course_code')
                    ->label(__('academic.student_krs_edits.columns.course_code'))
                    ->weight('semibold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('course_name')
                    ->label(__('academic.student_krs_edits.columns.course_name'))
                    ->wrap(),
                TextColumn::make('class_name')
                    ->label(__('academic.student_krs_edits.columns.class_name'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('credits')
                    ->label(__('academic.student_krs_edits.columns.credits'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('numeric_score_formatted')
                    ->label(__('academic.student_krs_edits.columns.numeric_score'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('grade_letter')
                    ->label(__('academic.student_krs_edits.columns.grade_letter'))
                    ->alignCenter()
                    ->weight('bold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('grade_point_formatted')
                    ->label(__('academic.student_krs_edits.columns.grade_point'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('is_valid_locked')
                    ->label(__('academic.student_krs_edits.columns.is_valid_locked'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.student_krs_edits.badges.yes')
                        : __('academic.student_krs_edits.badges.no'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'danger')
                    ->icon(static fn (mixed $state): Heroicon => (bool) $state ? Heroicon::Check : Heroicon::XMark),
                TextColumn::make('is_passed')
                    ->label(__('academic.student_krs_edits.columns.is_passed'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.student_krs_edits.badges.yes')
                        : __('academic.student_krs_edits.badges.no'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'danger')
                    ->icon(static fn (mixed $state): Heroicon => (bool) $state ? Heroicon::Check : Heroicon::XMark),
            ])
            ->recordActions([
                Action::make('detail')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.student_krs_edits.actions.detail'))
                    ->tooltip(__('academic.student_krs_edits.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (array $record): string => (string) ($record['view_url'] ?? '#')),
                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.student_krs_edits.actions.delete'))
                    ->tooltip(__('academic.student_krs_edits.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('academic.student_krs_edits.modals.delete_heading'))
                    ->modalDescription(__('academic.student_krs_edits.modals.delete_description'))
                    ->modalSubmitActionLabel(__('academic.student_krs_edits.actions.delete'))
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->action(function (array $record): void {
                        $this->deleteEnrollmentById((int) ($record['id'] ?? 0));
                    }),
            ])
            ->emptyStateHeading(__('academic.student_krs_edits.empty'));
    }

    private function deleteEnrollmentById(int $enrollmentId): void
    {
        abort_unless($this->canManage(), 403);

        if ($enrollmentId <= 0 || ! $this->record instanceof Student) {
            return;
        }

        /** @var LectureClassEnrollment $enrollment */
        $enrollment = app(StudentAcademicProgressService::class)
            ->queryStudentEnrollments($this->record)
            ->whereKey($enrollmentId)
            ->firstOrFail();

        app(StudentFinalClustersService::class)->deleteStudentKrsEnrollment($enrollment);

        $this->loadKrsEditData();

        Notification::make()
            ->success()
            ->title(__('academic.student_krs_edits.notifications.deleted'))
            ->send();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Select::make('selectedPeriodId')
                    ->label(__('academic.student_krs_edits.fields.period'))
                    ->options(fn (): array => $this->record instanceof Student
                        ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                        : [])
                    ->searchable()
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedPeriodId = is_numeric($state) && (int) $state > 0 ? (int) $state : null;
                        $this->loadKrsEditData();
                    }),
            ]);
    }

    public function loadKrsEditData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->krsEditViewData = app(StudentFinalClustersService::class)
            ->buildKrsEditListData($this->record, $this->selectedPeriodId);

        if ($this->selectedPeriodId === null && isset($this->krsEditViewData['period_id'])) {
            $this->selectedPeriodId = (int) $this->krsEditViewData['period_id'];
        }

        $this->flushCachedTableRecords();
    }
}
