<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentFinalClustersService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Sunting KRS Detail page ({record}/sunting-krs/{enrollment}) inside StudentResource,
 * keeping Sunting KRS highlighted in the left sub-navigation.
 */
class ViewStudentKrsEdit extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected string $view = 'filament.academic.pages.students.view-student-krs-edit';

    public int $enrollmentId = 0;

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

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
        return __('academic.student_krs_edits.breadcrumbs.detail');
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

    public function mount(int|string $record, int|string $enrollment): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $enrollmentModel = $this->resolveEnrollmentRecord($enrollment);
        $this->enrollmentId = (int) $enrollmentModel->getKey();

        /** @var Student $student */
        $student = $this->record;
        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($student);
        $this->detailViewData = app(StudentFinalClustersService::class)
            ->buildKrsEnrollmentDetailData($enrollmentModel);
    }

    public function canManage(): bool
    {
        return $this->record instanceof Student && StudentResource::canEdit($this->record);
    }

    /**
     * Register all header actions unconditionally and control visibility with ->visible(...).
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
                    'period_id' => $this->detailViewData['period_id'] ?? null,
                ]), panel: 'academic')),

            Action::make('addNew')
                ->label(__('academic.student_krs_edits.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => StudentResource::getUrl('create-krs-edit', array_filter([
                    'record' => $this->record,
                    'period_id' => $this->detailViewData['period_id'] ?? null,
                ]), panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.student_krs_edits.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => StudentResource::getUrl('edit-krs-edit', [
                    'record' => $this->record,
                    'enrollment' => $this->enrollmentId,
                ], panel: 'academic')),

            Action::make('delete')
                ->label(__('academic.student_krs_edits.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.student_krs_edits.modals.delete_heading'))
                ->modalDescription(__('academic.student_krs_edits.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.student_krs_edits.actions.delete'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

                    $enrollmentModel = $this->resolveEnrollmentRecord($this->enrollmentId);
                    $periodId = $enrollmentModel->lectureClass?->ref_academic_period_id;

                    app(StudentFinalClustersService::class)->deleteStudentKrsEnrollment($enrollmentModel);

                    Notification::make()
                        ->success()
                        ->title(__('academic.student_krs_edits.notifications.deleted'))
                        ->send();

                    $this->redirect(StudentResource::getUrl('krs-edits', array_filter([
                        'record' => $this->record,
                        'period_id' => $periodId,
                    ]), panel: 'academic'));
                }),
        ];
    }

    /**
     * Resolve the enrollment record strictly scoped to the parent Student.
     */
    private function resolveEnrollmentRecord(int|string $enrollment): LectureClassEnrollment
    {
        /** @var Student $student */
        $student = $this->record;

        /** @var LectureClassEnrollment $model */
        $model = app(StudentAcademicProgressService::class)
            ->queryStudentEnrollments($student)
            ->with(['lectureClass.academicPeriod', 'lectureClass.course'])
            ->whereKey($enrollment)
            ->firstOrFail();

        return $model;
    }
}
