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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Kuesioner", heading "Kuesioner",
 * subheading "Kuesioner Perkuliahan") on StudentResource displaying
 * per-period lecturer evaluation status for the student's enrolled classes.
 */
class ViewStudentQuestionnaires extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.students.view-student-questionnaires';

    public ?int $selectedPeriodId = null;

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * @var array<string, mixed>
     */
    public array $questionnairesViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.questionnaires');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_questionnaires.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_questionnaires.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_questionnaires.breadcrumb');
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

        /** @var Student $student */
        $student = $this->record;
        $progressService = app(StudentAcademicProgressService::class);
        $this->summaryViewData = $progressService->buildStudentSummaryHeader($student);

        $queryPeriodRaw = request()->query('period_id');
        $requestedPeriodId = is_numeric($queryPeriodRaw) ? (int) $queryPeriodRaw : null;

        $resolvedPeriod = $progressService->resolveTargetPeriodForStudent($student, $requestedPeriodId);
        $this->selectedPeriodId = $resolvedPeriod !== null ? (int) $resolvedPeriod->getKey() : null;

        $this->loadQuestionnairesData();
    }

    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selectedPeriodId = is_numeric($value) ? (int) $value : null;
        $this->loadQuestionnairesData();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_questionnaires.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('academic.student_questionnaires.section_heading'))
            ->records(fn (): array => $this->questionnairesViewData['rows'] ?? [])
            ->paginated(false)
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic.student_questionnaires.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('course_code')
                    ->label(__('academic.student_questionnaires.columns.course_code'))
                    ->weight('semibold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('course_name')
                    ->label(__('academic.student_questionnaires.columns.course_name'))
                    ->wrap(),
                TextColumn::make('lecturer_name')
                    ->label(__('academic.student_questionnaires.columns.lecturer'))
                    ->wrap(),
                TextColumn::make('is_filled')
                    ->label(__('academic.student_questionnaires.columns.filled'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.student_questionnaires.status.yes')
                        : __('academic.student_questionnaires.status.no'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'danger')
                    ->icon(static fn (mixed $state): Heroicon => (bool) $state ? Heroicon::Check : Heroicon::XMark),
                TextColumn::make('is_valid')
                    ->label(__('academic.student_questionnaires.columns.valid'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.student_questionnaires.status.yes')
                        : __('academic.student_questionnaires.status.no'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'danger')
                    ->icon(static fn (mixed $state): Heroicon => (bool) $state ? Heroicon::Check : Heroicon::XMark),
            ])
            ->emptyStateHeading(__('academic.student_questionnaires.empty'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 3])
            ->components([
                Select::make('selectedPeriodId')
                    ->label(__('academic.student_questionnaires.filters.period'))
                    ->options(fn (): array => $this->record instanceof Student
                        ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                        : [])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedPeriodId = is_numeric($state) ? (int) $state : null;
                        $this->loadQuestionnairesData();
                    })
                    ->columnSpan(1),
            ]);
    }

    public function loadQuestionnairesData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->questionnairesViewData = app(StudentAcademicRecordsService::class)
            ->buildStudentQuestionnairesData($this->record, $this->selectedPeriodId);
        $this->flushCachedTableRecords();
    }
}
