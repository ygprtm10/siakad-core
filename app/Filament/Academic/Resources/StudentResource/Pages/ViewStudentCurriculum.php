<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentAcademicRecordsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Kurikulum Mahasiswa", heading "Kurikulum Mahasiswa",
 * subheading "Nilai Mahasiswa") on StudentResource showing the 4-row SKS summary card,
 * Status MK & Wajib/Pilihan filters, and semester-grouped split comparison table.
 */
class ViewStudentCurriculum extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.students.view-student-curriculum';

    public string $statusFilter = 'all';

    public string $mandatoryFilter = 'all';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $curriculumViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.curriculum');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_curriculum.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_curriculum.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_curriculum.breadcrumb');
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

        $this->loadCurriculumData();
    }

    public function updatedStatusFilter(mixed $value): void
    {
        $this->statusFilter = is_string($value) && $value !== '' ? $value : 'all';
        $this->loadCurriculumData();
    }

    public function updatedMandatoryFilter(mixed $value): void
    {
        $this->mandatoryFilter = is_string($value) && $value !== '' ? $value : 'all';
        $this->loadCurriculumData();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_curriculum.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 2])
            ->components([
                Select::make('statusFilter')
                    ->label(__('academic.student_curriculum.filters.status'))
                    ->options(static fn (): array => app(StudentAcademicRecordsService::class)->getCurriculumStatusFilterOptions())
                    ->selectablePlaceholder(false)
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->statusFilter = is_string($state) && $state !== '' ? $state : 'all';
                        $this->loadCurriculumData();
                    }),
                Select::make('mandatoryFilter')
                    ->label(__('academic.student_curriculum.filters.mandatory'))
                    ->options(static fn (): array => app(StudentAcademicRecordsService::class)->getCurriculumMandatoryFilterOptions())
                    ->selectablePlaceholder(false)
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->mandatoryFilter = is_string($state) && $state !== '' ? $state : 'all';
                        $this->loadCurriculumData();
                    }),
            ]);
    }

    public function loadCurriculumData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->curriculumViewData = app(StudentAcademicRecordsService::class)
            ->buildStudentCurriculumData($this->record, $this->statusFilter, $this->mandatoryFilter);
    }
}
