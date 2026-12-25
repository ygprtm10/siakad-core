<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Services\Academic\StudentAcademicProgressService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Status Semester Edit page ({record}/status-semester/{semesterStatus}/edit)
 * inside StudentResource, keeping Status Semester highlighted in the left sub-navigation.
 */
class EditStudentSemesterStatus extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected string $view = 'filament.academic.pages.students.form-student-semester-status';

    public int $semesterStatusId = 0;

    public string $periodDisplay = '-';

    public ?string $currentStatusSlug = null;

    /**
     * Form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Logic-free hydrated Student Summary Strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.semester_statuses.edit_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.semester_statuses.edit_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.semester_statuses.breadcrumbs.edit');
    }

    /**
     * Authorize access using the parent StudentResource edit policy.
     *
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

    public function mount(int|string $record, int|string $semesterStatus): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $statusRecord = $this->resolveSemesterStatusRecord($semesterStatus);
        $this->semesterStatusId = (int) $statusRecord->getKey();
        $this->periodDisplay = $statusRecord->academicPeriod !== null
            ? (string) ($statusRecord->academicPeriod->name ?: $statusRecord->academicPeriod->code)
            : '-';

        $statusSlug = (string) ($statusRecord->status ?: StudentSemesterStatus::statusCodeToSlug($statusRecord->status_code));
        $this->currentStatusSlug = $statusSlug;

        /** @var Student $student */
        $student = $this->record;
        $this->summaryViewData = app(StudentAcademicProgressService::class)->buildStudentSummaryHeader($student);

        $skNumber = filled($statusRecord->advisor_sk_number)
            ? (string) $statusRecord->advisor_sk_number
            : (filled($statusRecord->sk_number) ? (string) $statusRecord->sk_number : null);

        $skDateObj = $statusRecord->advisor_sk_date ?? $statusRecord->sk_date;

        $this->form->fill([
            'status' => $statusSlug,
            'semester_package' => (int) ($statusRecord->semester_package ?? $statusRecord->semester_number ?? 1),
            'advisor_sk_number' => $skNumber,
            'advisor_sk_date' => $skDateObj?->format('Y-m-d'),
        ]);
    }

    /**
     * Validate and save edits to the semester status record, then redirect to detail view.
     */
    public function save(): void
    {
        abort_unless($this->record instanceof Student && StudentResource::canEdit($this->record), 403);

        $state = $this->form->getState();
        $statusRecord = $this->resolveSemesterStatusRecord($this->semesterStatusId);

        $statusSlug = (string) $state['status'];
        $semesterPackage = max(1, min(14, (int) $state['semester_package']));
        $skNumber = filled($state['advisor_sk_number'] ?? null) ? trim((string) $state['advisor_sk_number']) : null;
        $skDate = filled($state['advisor_sk_date'] ?? null) ? (string) $state['advisor_sk_date'] : null;

        $statusRecord->update([
            'status' => $statusSlug,
            'status_code' => StudentSemesterStatus::statusSlugToCode($statusSlug),
            'semester_package' => $semesterPackage,
            'semester_number' => $semesterPackage,
            'advisor_sk_number' => $skNumber,
            'sk_number' => $skNumber,
            'advisor_sk_date' => $skDate,
            'sk_date' => $skDate,
        ]);

        Notification::make()
            ->success()
            ->title(__('academic.semester_statuses.notifications.updated'))
            ->send();

        $this->redirect(StudentResource::getUrl('view-semester-status', [
            'record' => $this->record,
            'semesterStatus' => $statusRecord,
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
                ->label(__('academic.semester_statuses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => StudentResource::getUrl('semesters', ['record' => $this->record], panel: 'academic')),

            Action::make('save')
                ->label(__('academic.semester_statuses.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancel')
                ->label(__('academic.semester_statuses.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->url(fn (): string => StudentResource::getUrl('view-semester-status', [
                    'record' => $this->record,
                    'semesterStatus' => $this->semesterStatusId,
                ], panel: 'academic')),

            Action::make('delete')
                ->label(__('academic.semester_statuses.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.semester_statuses.modals.delete_heading'))
                ->modalDescription(__('academic.semester_statuses.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.semester_statuses.actions.delete'))
                ->action(function (): void {
                    abort_unless($this->record instanceof Student && StudentResource::canEdit($this->record), 403);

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
     * Native Filament 5 Edit Status Semester form with guidance callout and 2-column layout.
     */
    public function form(Schema $schema): Schema
    {
        $service = app(StudentAcademicProgressService::class);

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Callout::make(__('academic.semester_statuses.callout_heading'))
                    ->info()
                    ->description(__('academic.semester_statuses.callout_exit_and_judicium'))
                    ->columnSpanFull(),

                Section::make(__('academic.semester_statuses.edit_subheading'))
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    TextEntry::make('period_display')
                                        ->label(__('academic.semester_statuses.fields.period'))
                                        ->state(fn (): string => $this->periodDisplay),

                                    Select::make('status')
                                        ->label(__('academic.semester_statuses.fields.status_code'))
                                        ->options(fn (): array => $service->getSelectableSemesterStatusOptions($this->currentStatusSlug))
                                        ->native(false)
                                        ->required(),

                                    Select::make('semester_package')
                                        ->label(__('academic.semester_statuses.fields.semester_package'))
                                        ->options($service->getSemesterPackageOptions())
                                        ->native(false)
                                        ->required(),
                                ])->columnSpan(1),

                                Group::make([
                                    TextInput::make('advisor_sk_number')
                                        ->label(__('academic.semester_statuses.fields.sk_number'))
                                        ->maxLength(100)
                                        ->nullable(),

                                    DatePicker::make('advisor_sk_date')
                                        ->label(__('academic.semester_statuses.fields.sk_date'))
                                        ->displayFormat('d-m-Y')
                                        ->format('Y-m-d')
                                        ->native(false)
                                        ->nullable(),
                                ])->columnSpan(1),
                            ]),
                    ]),
            ]);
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
