<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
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
 * Dedicated Add Exam Schedule page ({record}/jadwal-ujian/tambah) inside LectureClassResource,
 * keeping Jadwal Ujian highlighted in the left Kelas Kuliah sub-navigation.
 */
class CreateLectureClassExam extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.form-lecture-class-exam';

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
        return __('academic.class_data.class_exams.breadcrumbs.create');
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

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var LectureClass $class */
        $class = $this->record;
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);

        $this->form->fill([
            'group_number' => 1,
            'supervisors' => [
                ['employee_id' => null],
                ['employee_id' => null],
            ],
        ]);
    }

    /**
     * Validate and save the new exam schedule + supervisors, then redirect to Jadwal Ujian list.
     */
    public function save(): void
    {
        abort_unless($this->record instanceof LectureClass && LectureClassResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var LectureClass $class */
        $class = $this->record;

        try {
            app(LectureClassExamService::class)->saveExam($class, $state);
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__('academic.class_data.class_exams.notifications.created'))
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
     * Native Filament 5 Create Exam schema: Detail Jadwal + Dosen Pengawas repeater.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components(ManageLectureClassExams::buildExamFormComponents(2));
    }
}
