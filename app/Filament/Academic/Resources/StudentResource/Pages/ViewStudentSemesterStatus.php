<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Services\Academic\StudentAcademicProgressService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Status Semester Detail page ({record}/status-semester/{semesterStatus})
 * inside StudentResource, keeping Status Semester highlighted in the left sub-navigation.
 */
class ViewStudentSemesterStatus extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected string $view = 'filament.academic.pages.students.view-student-semester-status';

    public int $semesterStatusId = 0;

    /**
     * Logic-free hydrated Student Summary Strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free hydrated Status Semester detail payload.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.semester_statuses.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.semester_statuses.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.semester_statuses.breadcrumbs.detail');
    }

    /**
     * Authorize access using the parent StudentResource view policy.
     *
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

    public function mount(int|string $record, int|string $semesterStatus): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $statusRecord = $this->resolveSemesterStatusRecord($semesterStatus);
        $this->semesterStatusId = (int) $statusRecord->getKey();

        /** @var Student $student */
        $student = $this->record;
        $service = app(StudentAcademicProgressService::class);
        $this->summaryViewData = $service->buildStudentSummaryHeader($student);
        $this->detailViewData = $service->buildSemesterStatusDetailData($statusRecord);
    }

    /**
     * Determine whether the authenticated user can modify or delete this student's semester status.
     */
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
                ->label(__('academic.semester_statuses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => StudentResource::getUrl('semesters', ['record' => $this->record], panel: 'academic')),

            Action::make('addNew')
                ->label(__('academic.semester_statuses.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => StudentResource::getUrl('create-semester-status', ['record' => $this->record], panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.semester_statuses.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => StudentResource::getUrl('edit-semester-status', [
                    'record' => $this->record,
                    'semesterStatus' => $this->semesterStatusId,
                ], panel: 'academic')),

            Action::make('delete')
                ->label(__('academic.semester_statuses.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.semester_statuses.modals.delete_heading'))
                ->modalDescription(__('academic.semester_statuses.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.semester_statuses.actions.delete'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

                    $statusRecord = $this->resolveSemesterStatusRecord($this->semesterStatusId);
                    $statusRecord->delete();

                    Notification::make()
                        ->success()
                        ->title(__('academic.semester_statuses.notifications.deleted'))
                        ->send();

                    $this->redirect(StudentResource::getUrl('semesters', ['record' => $this->record], panel: 'academic'));
                }),
        ];
    }

    /**
     * Resolve the semester status strictly scoped to the parent Student record.
     */
    private function resolveSemesterStatusRecord(int|string $semesterStatus): StudentSemesterStatus
    {
        /** @var Student $student */
        $student = $this->record;

        /** @var StudentSemesterStatus $model */
        $model = $student->semesterStatuses()
            ->with('academicPeriod')
            ->whereKey($semesterStatus)
            ->firstOrFail();

        return $model;
    }
}
