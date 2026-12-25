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
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * Dedicated left sub-navigation page ("Berhenti Studi", heading "Mahasiswa",
 * subheading "Riwayat Berhenti Studi Mahasiswa") on StudentResource supporting
 * both the red ineligible alert banner and eligible submission + approval workflow.
 */
class ManageStudentStudyLeaves extends Page
{
    use InteractsWithRecord;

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
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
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
