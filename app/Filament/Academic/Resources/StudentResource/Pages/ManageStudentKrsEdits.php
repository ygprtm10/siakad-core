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
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Sunting KRS", heading "Mahasiswa",
 * subheading "Daftar KRS Mahasiswa") on StudentResource.
 */
class ManageStudentKrsEdits extends Page
{
    use InteractsWithRecord;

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
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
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
            ->modalHeading(__('academic.student_krs_edits.modals.delete_heading'))
            ->modalDescription(__('academic.student_krs_edits.modals.delete_description'))
            ->modalSubmitActionLabel(__('academic.student_krs_edits.actions.delete'))
            ->action(function (array $arguments): void {
                abort_unless($this->canManage(), 403);

                $enrollmentId = (int) ($arguments['enrollmentId'] ?? 0);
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
            });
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
    }
}
