<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Models\Academic\StudentStudyLeave;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentAcademicRecordsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * Dedicated left sub-navigation page ("Berhenti Studi", heading "Mahasiswa",
 * subheading "Riwayat Berhenti Studi Mahasiswa") on StudentResource supporting
 * both the red ineligible alert banner and eligible submission + approval workflow.
 */
class ManageStudentStudyLeaves extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPauseCircle;

    protected string $view = 'filament.academic.pages.students.manage-student-study-leaves';

    public bool $showIneligibleBanner = true;

    public string $semesterStatusUrl = '';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array{eligible: bool, reason: ?string, available_statuses: array<string, string>}
     */
    public array $eligibility = [
        'eligible' => false,
        'reason' => null,
        'available_statuses' => [],
    ];

    /**
     * @var array<string, mixed>
     */
    public array $studyLeavesViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.study_leaves');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_study_leaves.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_study_leaves.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_study_leaves.breadcrumb');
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

        $this->semesterStatusUrl = StudentResource::getUrl('semesters', ['record' => $this->record], panel: 'academic');
        $this->loadStudyLeavesData();
    }

    public function dismissIneligibleBanner(): void
    {
        $this->showIneligibleBanner = false;
    }

    public function approveLeave(int $leaveId): void
    {
        $this->processLeaveDecision($leaveId, StudentStudyLeave::APPROVAL_APPROVED);
    }

    public function rejectLeave(int $leaveId): void
    {
        $this->processLeaveDecision($leaveId, StudentStudyLeave::APPROVAL_REJECTED);
    }

    public function cancelLeave(int $leaveId): void
    {
        $this->processLeaveDecision($leaveId, StudentStudyLeave::APPROVAL_CANCELLED);
    }

    /**
     * Register all header actions unconditionally; visibility controlled strictly via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_study_leaves.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
            Action::make('createStudyLeave')
                ->label(__('academic.student_study_leaves.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => (bool) ($this->eligibility['eligible'] ?? false))
                ->modalHeading(__('academic.student_study_leaves.modal.heading'))
                ->modalSubmitActionLabel(__('academic.student_study_leaves.modal.submit'))
                ->modalCancelActionLabel(__('academic.student_study_leaves.modal.cancel'))
                ->fillForm(fn (): array => [
                    'ref_academic_period_id' => app(StudentAcademicProgressService::class)
                        ->semesterStatusService
                        ->resolveDefaultAcademicPeriodId(),
                    'requested_status' => StudentStudyLeave::REQUESTED_LEAVE,
                ])
                ->schema([
                    Select::make('ref_academic_period_id')
                        ->label(__('academic.student_study_leaves.fields.period'))
                        ->options(fn (): array => $this->record instanceof Student
                            ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                            : [])
                        ->searchable()
                        ->native(false)
                        ->required(),
                    Select::make('requested_status')
                        ->label(__('academic.student_study_leaves.fields.requested_status'))
                        ->options(fn (): array => $this->eligibility['available_statuses']
                            ?: app(StudentAcademicRecordsService::class)->getStudyLeaveRequestedStatusOptions())
                        ->native(false)
                        ->required(),
                    Textarea::make('reason')
                        ->label(__('academic.student_study_leaves.fields.reason'))
                        ->rows(3)
                        ->required(),
                    FileUpload::make('attachment_path')
                        ->label(__('academic.student_study_leaves.fields.attachment'))
                        ->helperText(__('academic.student_study_leaves.fields.attachment_helper'))
                        ->disk('public')
                        ->directory('students/study-leaves')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(2048)
                        ->nullable(),
                ])
                ->action(function (array $data): void {
                    if (! $this->record instanceof Student) {
                        return;
                    }

                    try {
                        app(StudentAcademicRecordsService::class)->createStudyLeaveRequest($this->record, $data);
                        $this->loadStudyLeavesData();

                        Notification::make()
                            ->success()
                            ->title(__('academic.student_study_leaves.notifications.created'))
                            ->send();
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->studyLeavesViewData['rows'] ?? [])
            ->paginated(false)
            ->recordActionsColumnLabel(__('academic.student_study_leaves.columns.actions'))
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic.student_study_leaves.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('period_name')
                    ->label(__('academic.student_study_leaves.columns.period'))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('requested_status_label')
                    ->label(__('academic.student_study_leaves.columns.requested_status'))
                    ->weight('semibold')
                    ->description(static fn (array $record): ?string => filled($record['reason'] ?? null) ? (string) $record['reason'] : null)
                    ->wrap(),
                TextColumn::make('current_academic_status_label')
                    ->label(__('academic.student_study_leaves.columns.academic_status'))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('requested_at_display')
                    ->label(__('academic.student_study_leaves.columns.requested_at'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('approval_status_label')
                    ->label(__('academic.student_study_leaves.columns.status'))
                    ->alignCenter()
                    ->badge()
                    ->color(static fn (array $record): string => (string) ($record['approval_status_color'] ?? 'gray')),
                TextColumn::make('is_cancelled')
                    ->label(__('academic.student_study_leaves.columns.cancelled'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.student_study_leaves.status.yes')
                        : __('academic.student_study_leaves.status.no'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'danger' : 'gray'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->hiddenLabel()
                    ->tooltip(__('academic.student_study_leaves.actions.approve'))
                    ->label(__('academic.student_study_leaves.actions.approve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->size('sm')
                    ->button()
                    ->visible(static fn (array $record): bool => (bool) ($record['can_decide'] ?? false))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedCheckCircle)
                    ->modalCancelActionLabel(__('academic.student_study_leaves.modal.cancel'))
                    ->action(function (array $record): void {
                        $this->approveLeave((int) ($record['id'] ?? 0));
                    }),
                Action::make('reject')
                    ->hiddenLabel()
                    ->tooltip(__('academic.student_study_leaves.actions.reject'))
                    ->label(__('academic.student_study_leaves.actions.reject'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->size('sm')
                    ->button()
                    ->visible(static fn (array $record): bool => (bool) ($record['can_decide'] ?? false))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedXCircle)
                    ->modalCancelActionLabel(__('academic.student_study_leaves.modal.cancel'))
                    ->action(function (array $record): void {
                        $this->rejectLeave((int) ($record['id'] ?? 0));
                    }),
                Action::make('cancelRequest')
                    ->hiddenLabel()
                    ->tooltip(__('academic.student_study_leaves.actions.cancel_request'))
                    ->label(__('academic.student_study_leaves.actions.cancel_request'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('gray')
                    ->size('sm')
                    ->button()
                    ->visible(static fn (array $record): bool => (bool) ($record['can_decide'] ?? false))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                    ->modalCancelActionLabel(__('academic.student_study_leaves.modal.cancel'))
                    ->action(function (array $record): void {
                        $this->cancelLeave((int) ($record['id'] ?? 0));
                    }),
                Action::make('viewAttachment')
                    ->hiddenLabel()
                    ->tooltip(__('academic.student_study_leaves.actions.view_attachment'))
                    ->label(__('academic.student_study_leaves.actions.view_attachment'))
                    ->icon(Heroicon::OutlinedPaperClip)
                    ->color('info')
                    ->size('sm')
                    ->button()
                    ->visible(static fn (array $record): bool => ! (bool) ($record['can_decide'] ?? false) && ! empty($record['attachment_url']))
                    ->url(static fn (array $record): ?string => $record['attachment_url'] ?? null)
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading(__('academic.student_study_leaves.empty'));
    }

    public function loadStudyLeavesData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $recordsService = app(StudentAcademicRecordsService::class);
        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->eligibility = $recordsService->checkStudyLeaveEligibility($this->record);
        $this->studyLeavesViewData = $recordsService->buildStudyLeavesViewData($this->record);
        $this->flushCachedTableRecords();
    }

    private function processLeaveDecision(int $leaveId, string $decision): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        /** @var StudentStudyLeave|null $leave */
        $leave = StudentStudyLeave::query()
            ->where('student_id', $this->record->getKey())
            ->whereKey($leaveId)
            ->first();

        if (! $leave instanceof StudentStudyLeave) {
            return;
        }

        app(StudentAcademicRecordsService::class)
            ->updateStudyLeaveApproval($leave, $decision, Auth::id());

        $this->record->refresh();
        $this->loadStudyLeavesData();

        Notification::make()
            ->success()
            ->title(__('academic.student_study_leaves.notifications.'.$decision))
            ->send();
    }
}
