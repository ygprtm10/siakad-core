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
 * Dedicated Status Semester Create page ({record}/status-semester/tambah)
 * inside StudentResource, keeping Status Semester highlighted in the left sub-navigation.
 */
class CreateStudentSemesterStatus extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected string $view = 'filament.academic.pages.students.form-student-semester-status';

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
        return __('academic.semester_statuses.create_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.semester_statuses.create_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.semester_statuses.breadcrumbs.create');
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

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var Student $student */
        $student = $this->record;
        $service = app(StudentAcademicProgressService::class);
        $this->summaryViewData = $service->buildStudentSummaryHeader($student);

        $this->form->fill([
            'ref_academic_period_id' => $service->resolveDefaultCreatePeriodId($student),
            'status' => StudentSemesterStatus::STATUS_INACTIVE,
            'semester_package' => 1,
            'advisor_sk_number' => null,
            'advisor_sk_date' => null,
        ]);
    }

    /**
     * Validate and create a new semester status record, then redirect to its detail page.
     */
    public function save(): void
    {
        abort_unless($this->record instanceof Student && StudentResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var Student $student */
        $student = $this->record;
        $periodId = (int) $state['ref_academic_period_id'];

        $alreadyExists = $student->semesterStatuses()
            ->where('ref_academic_period_id', $periodId)
            ->exists();

        if ($alreadyExists) {
            Notification::make()
                ->danger()
                ->title(__('academic.semester_statuses.notifications.duplicate_period'))
                ->send();

            return;
        }

        $statusSlug = (string) $state['status'];
        $semesterPackage = max(1, min(14, (int) $state['semester_package']));
        $skNumber = filled($state['advisor_sk_number'] ?? null) ? trim((string) $state['advisor_sk_number']) : null;
        $skDate = filled($state['advisor_sk_date'] ?? null) ? (string) $state['advisor_sk_date'] : null;

        $created = StudentSemesterStatus::query()->create([
            'student_id' => $student->getKey(),
            'ref_academic_period_id' => $periodId,
            'semester_number' => $semesterPackage,
            'semester_package' => $semesterPackage,
            'status' => $statusSlug,
            'status_code' => StudentSemesterStatus::statusSlugToCode($statusSlug),
            'advisor_sk_number' => $skNumber,
            'sk_number' => $skNumber,
            'advisor_sk_date' => $skDate,
            'sk_date' => $skDate,
        ]);

        Notification::make()
            ->success()
            ->title(__('academic.semester_statuses.notifications.created'))
            ->send();

        $this->redirect(StudentResource::getUrl('view-semester-status', [
            'record' => $student,
            'semesterStatus' => $created,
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
        ];
    }

    /**
     * Native Filament 5 Create Status Semester form with guidance callout and 2-column layout.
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

                Section::make(__('academic.semester_statuses.create_subheading'))
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    Select::make('ref_academic_period_id')
                                        ->label(__('academic.semester_statuses.fields.period'))
                                        ->options(fn (): array => $this->record instanceof Student
                                            ? $service->getAvailableAcademicPeriodOptionsForStudent($this->record)
                                            : [])
                                        ->searchable()
                                        ->native(false)
                                        ->required(),

                                    Select::make('status')
                                        ->label(__('academic.semester_statuses.fields.status_code'))
                                        ->options($service->getSelectableSemesterStatusOptions())
                                        ->default(StudentSemesterStatus::STATUS_INACTIVE)
                                        ->native(false)
                                        ->required(),

                                    Select::make('semester_package')
                                        ->label(__('academic.semester_statuses.fields.semester_package'))
                                        ->options($service->getSemesterPackageOptions())
                                        ->default(1)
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
}
