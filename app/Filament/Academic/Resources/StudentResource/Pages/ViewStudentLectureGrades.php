<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentTranscriptAndKhsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Nilai Kuliah", heading "Nilai Mahasiswa")
 * on StudentResource displaying the shared Student Summary Strip, native Filament 5
 * live Periode selector, grade announcement status banner, and grouped-header table
 * showing component weights, component scores, and final grade per course.
 */
class ViewStudentLectureGrades extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.students.view-student-lecture-grades';

    /**
     * Selected academic period ID bound directly to the native Filament 5 Periode Select.
     */
    public ?int $selectedPeriodId = null;

    /**
     * Logic-free Student Summary Strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free Nilai Kuliah grouped table payload.
     *
     * @var array<string, mixed>
     */
    public array $gradesViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.lecture_grades');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_lecture_grades.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return (string) ($this->gradesViewData['period_name'] ?? '-');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_lecture_grades.breadcrumb');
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

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var Student $student */
        $student = $this->record;
        $progressService = app(StudentAcademicProgressService::class);
        $this->summaryViewData = $progressService->buildStudentSummaryHeader($student);

        $queryPeriodRaw = request()->query('period_id');
        $requestedPeriodId = is_numeric($queryPeriodRaw) ? (int) $queryPeriodRaw : null;

        $resolvedPeriod = $progressService->resolveTargetPeriodForStudent($student, $requestedPeriodId);
        $this->selectedPeriodId = $resolvedPeriod !== null ? (int) $resolvedPeriod->getKey() : null;

        $this->loadLectureGradesData();
    }

    /**
     * Refresh lecture grades dataset whenever selectedPeriodId updates.
     */
    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selectedPeriodId = is_numeric($value) ? (int) $value : null;
        $this->loadLectureGradesData();
    }

    /**
     * Register header action unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_lecture_grades.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * Native Filament 5 live Periode selector form.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 3])
            ->components([
                Select::make('selectedPeriodId')
                    ->label(__('academic.student_lecture_grades.filters.period'))
                    ->options(fn (): array => $this->record instanceof Student
                        ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                        : [])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedPeriodId = is_numeric($state) ? (int) $state : null;
                        $this->loadLectureGradesData();
                    })
                    ->columnSpan(1),
            ]);
    }

    /**
     * Refresh the logic-free Nilai Kuliah dataset from StudentTranscriptAndKhsService.
     */
    public function loadLectureGradesData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->gradesViewData = app(StudentTranscriptAndKhsService::class)
            ->buildLectureGradesViewData($this->record, $this->selectedPeriodId);
    }
}
