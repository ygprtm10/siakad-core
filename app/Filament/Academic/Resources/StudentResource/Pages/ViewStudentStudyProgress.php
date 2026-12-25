<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentCompletedCreditsChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentGpaProgressChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentGradeComparisonChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentLectureProgressChart;
use App\Filament\Academic\Resources\StudentResource\Widgets\StudentPassedCreditsChart;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Kemajuan Belajar") on StudentResource
 * rendering the shared Student Summary Strip above 5 native Filament 5 ChartWidgets
 * plus an authenticated A4 printable report action ("Cetak Grafik").
 */
class ViewStudentStudyProgress extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.academic.pages.students.view-student-study-progress';

    /**
     * Logic-free hydrated Student Summary Strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.study_progress');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.study_progress.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.study_progress.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.study_progress.breadcrumb');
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
        $this->summaryViewData = app(StudentAcademicProgressService::class)->buildStudentSummaryHeader($student);
    }

    /**
     * Register all header actions unconditionally: Kembali ke Daftar and Cetak Grafik.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.study_progress.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),

            Action::make('printChart')
                ->label(__('academic.study_progress.actions.print_chart'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->url(fn (): string => route('academic.student-progress.print', ['student' => $this->record]))
                ->openUrlInNewTab(),
        ];
    }

    /**
     * Pass explicit studentId into all 5 footer ChartWidgets cleanly without global state.
     *
     * @return array<string, mixed>
     */
    public function getWidgetData(): array
    {
        return [
            'studentId' => $this->record instanceof Student ? (int) $this->record->getKey() : null,
        ];
    }

    /**
     * Render all 5 native Filament 5 ChartWidgets cleanly below the Student Summary Strip.
     *
     * @return array<int, class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [
            StudentLectureProgressChart::class,
            StudentPassedCreditsChart::class,
            StudentCompletedCreditsChart::class,
            StudentGpaProgressChart::class,
            StudentGradeComparisonChart::class,
        ];
    }

    /**
     * 2-column grid for the 4 paired charts while StudentLectureProgressChart spans full width.
     *
     * @return int|array<string, int|null>
     */
    public function getFooterWidgetsColumns(): int|array
    {
        return [
            'default' => 1,
            'lg' => 2,
        ];
    }
}
