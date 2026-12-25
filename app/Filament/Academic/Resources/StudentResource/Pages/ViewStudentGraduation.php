<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentFinalClustersService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;

/**
 * Dedicated left sub-navigation page ("Wisuda", heading "Data Peserta Wisuda",
 * subheading "Detail Peserta Wisuda") on StudentResource showing either the red
 * unscheduled alert or the 2-column graduation detail card + Edit modal.
 */
class ViewStudentGraduation extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.students.view-student-graduation';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $graduationData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.graduation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_graduation.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_graduation.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_graduation.breadcrumb');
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

        $this->loadGraduationData();
    }

    public function canManage(): bool
    {
        return $this->record instanceof Student && StudentResource::canEdit($this->record);
    }

    /**
     * Register all header actions unconditionally and control Edit visibility with ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $service = app(StudentFinalClustersService::class);

        return [
            Action::make('backToList')
                ->label(__('academic.student_graduation.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),

            Action::make('editGraduation')
                ->label(__('academic.student_graduation.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => (bool) ($this->graduationData['is_scheduled'] ?? false) && $this->canManage())
                ->modalHeading(__('academic.student_graduation.modal.heading'))
                ->modalSubmitActionLabel(__('academic.student_graduation.actions.save'))
                ->fillForm(fn (): array => [
                    'gown_size' => $this->graduationData['graduation']['gown_size_raw'] ?? null,
                    'invitation_count' => $this->graduationData['graduation']['invitation_count'] ?? 2,
                    'attendance_status' => $this->graduationData['graduation']['attendance_status'] ?? 'confirmed',
                    'validation_status' => $this->graduationData['graduation']['validation_status'] ?? 'valid',
                    'notes' => $this->graduationData['graduation']['notes_raw'] ?? null,
                ])
                ->schema([
                    Select::make('gown_size')
                        ->label(__('academic.student_graduation.fields.gown_size'))
                        ->options($service->getGraduationGownSizeOptions())
                        ->native(false)
                        ->nullable(),

                    TextInput::make('invitation_count')
                        ->label(__('academic.student_graduation.fields.invitation_count'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(20)
                        ->required(),

                    Select::make('attendance_status')
                        ->label(__('academic.student_graduation.fields.attendance_status'))
                        ->options($service->getGraduationAttendanceOptions())
                        ->native(false)
                        ->required(),

                    Select::make('validation_status')
                        ->label(__('academic.student_graduation.fields.validation_status'))
                        ->options($service->getGraduationValidationOptions())
                        ->native(false)
                        ->required(),

                    Textarea::make('notes')
                        ->label(__('academic.student_graduation.fields.notes'))
                        ->rows(3)
                        ->nullable(),
                ])
                ->action(function (array $data): void {
                    abort_unless($this->canManage(), 403);

                    if (! $this->record instanceof Student) {
                        return;
                    }

                    try {
                        app(StudentFinalClustersService::class)->updateStudentGraduationDetails($this->record, $data);
                        $this->loadGraduationData();

                        Notification::make()
                            ->success()
                            ->title(__('academic.student_graduation.notifications.updated'))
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

    public function loadGraduationData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->graduationData = app(StudentFinalClustersService::class)
            ->buildGraduationViewData($this->record);
    }
}
