<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassExam;
use App\Services\Academic\LectureClassExamService;
use App\Services\Academic\LectureClassRosterService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Dedicated Edit Exam Schedule page ({record}/jadwal-ujian/{exam}/edit) inside LectureClassResource,
 * keeping Jadwal Ujian highlighted in the left Kelas Kuliah sub-navigation.
 */
class EditLectureClassExam extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.form-lecture-class-exam';

    public int $examId = 0;

    /**
     * Form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_exams.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_exams.form_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_exams.breadcrumbs.edit');
    }

    /**
     * Authorize access using the parent LectureClassResource edit policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canEdit($record);
    }

    public function mount(int|string $record, int|string $exam): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $examModel = $this->resolveExamRecord($exam);
        $this->examId = (int) $examModel->getKey();

        /** @var LectureClass $class */
        $class = $this->record;
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);

        $supervisors = $examModel->supervisors
            ->map(static fn ($emp): array => ['employee_id' => (int) $emp->getKey()])
            ->values()
            ->all();

        $this->form->fill([
            'exam_type' => (string) $examModel->exam_type,
            'group_number' => (int) $examModel->group_number,
            'room_id' => $examModel->room_id,
            'exam_date' => $examModel->exam_date?->format('Y-m-d'),
            'start_time' => substr((string) $examModel->start_time, 0, 5),
            'end_time' => substr((string) $examModel->end_time, 0, 5),
            'supervisors' => $supervisors !== [] ? $supervisors : [['employee_id' => null]],
        ]);
    }

    /**
     * Validate and update the exam schedule + supervisors, then redirect to Jadwal Ujian list.
     */
    public function save(): void
    {
        abort_unless($this->record instanceof LectureClass && LectureClassResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var LectureClass $class */
        $class = $this->record;
        $examModel = $this->resolveExamRecord($this->examId);

        try {
            app(LectureClassExamService::class)->saveExam($class, $state, $examModel);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__('academic.class_data.class_exams.notifications.updated'))
            ->send();

        $this->redirect(LectureClassResource::getUrl('exams', ['record' => $this->record]));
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
                ->label(__('academic.class_data.class_exams.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => LectureClassResource::getUrl('exams', ['record' => $this->record])),

            Action::make('save')
                ->label(__('academic.class_data.class_exams.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
        ];
    }

    /**
     * Native Filament 5 Edit Exam schema: Detail Jadwal + Dosen Pengawas repeater.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components(ManageLectureClassExams::buildExamFormComponents(1));
    }

    /**
     * Resolve the exam schedule strictly scoped to the parent LectureClass.
     */
    private function resolveExamRecord(int|string $exam): LectureClassExam
    {
        /** @var LectureClass $class */
        $class = $this->record;

        /** @var LectureClassExam $model */
        $model = $class->exams()
            ->with('supervisors')
            ->whereKey($exam)
            ->firstOrFail();

        return $model;
    }
}
