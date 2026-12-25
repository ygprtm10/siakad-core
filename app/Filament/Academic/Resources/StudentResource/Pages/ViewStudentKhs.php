<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentTranscriptAndKhsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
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
 * Dedicated left sub-navigation page ("Kartu Hasil Studi", subheading "KHS Mahasiswa")
 * on StudentResource displaying Permendikbudristek No. 53/2023 notice, shared Student Summary Strip,
 * native Filament 5 live Periode selector, grade announcement status banner, KHS course table,
 * and header Cetak dropdown (KHS & KHS Kolektif).
 */
class ViewStudentKhs extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.students.view-student-khs';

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
     * Logic-free KHS table and summary payload.
     *
     * @var array<string, mixed>
     */
    public array $khsViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.khs');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_khs.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_khs.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_khs.breadcrumb');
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

        $this->loadKhsData();
    }

    /**
     * Refresh KHS view data whenever selectedPeriodId updates.
     */
    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selectedPeriodId = is_numeric($value) ? (int) $value : null;
        $this->loadKhsData();
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_khs.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
            ActionGroup::make([
                Action::make('printKhs')
                    ->label(__('academic.student_khs.actions.print_khs'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => route('academic.student-khs.print', array_filter([
                        'student' => $this->record,
                        'period_id' => $this->selectedPeriodId,
                    ], static fn (mixed $v): bool => $v !== null)))
                    ->openUrlInNewTab(),
                Action::make('printCollectiveKhs')
                    ->label(__('academic.student_khs.actions.print_collective'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->url(fn (): string => route('academic.student-khs.collective-print', [
                        'student' => $this->record,
                    ]))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.student_khs.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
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
                    ->label(__('academic.student_khs.filters.period'))
                    ->options(fn (): array => $this->record instanceof Student
                        ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                        : [])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedPeriodId = is_numeric($state) ? (int) $state : null;
                        $this->loadKhsData();
                    })
                    ->columnSpan(1),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => __('academic.student_khs.table_period_heading', [
                'code' => $this->khsViewData['period_code'] ?? '-',
            ]))
            ->records(fn (): array => $this->khsViewData['rows'] ?? [])
            ->paginated(false)
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic.student_khs.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('course_code')
                    ->label(__('academic.student_khs.columns.course_code'))
                    ->weight('semibold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('course_name')
                    ->label(__('academic.student_khs.columns.course_name'))
                    ->wrap(),
                TextColumn::make('credits')
                    ->label(__('academic.student_khs.columns.credits'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('grade_point_formatted')
                    ->label(__('academic.student_khs.columns.grade_point'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('bobot_formatted')
                    ->label(__('academic.student_khs.columns.bobot'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('grade_letter')
                    ->label(__('academic.student_khs.columns.grade_letter'))
                    ->alignCenter()
                    ->weight('bold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('notes')
                    ->label(__('academic.student_khs.columns.notes'))
                    ->alignCenter()
                    ->badge(static fn (array $record): bool => is_bool($record['is_passed'] ?? null))
                    ->color(static fn (array $record): string => match ($record['is_passed'] ?? null) {
                        true => 'success',
                        false => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(static fn (mixed $state, array $record): string => is_bool($record['is_passed'] ?? null)
                        ? (string) ($state ?? '-')
                        : '-'),
                TextColumn::make('is_in_transcript')
                    ->label(__('academic.student_khs.columns.transcript'))
                    ->alignCenter()
                    ->badge()
                    ->formatStateUsing(static fn (mixed $state): string => (bool) $state
                        ? __('academic.student_khs.status.in_transcript')
                        : __('academic.student_khs.status.not_in_transcript'))
                    ->color(static fn (mixed $state): string => (bool) $state ? 'success' : 'danger')
                    ->icon(static fn (mixed $state): Heroicon => (bool) $state ? Heroicon::Check : Heroicon::XMark),
            ])
            ->emptyStateHeading(__('academic.student_khs.empty'));
    }

    /**
     * Refresh the logic-free KHS payload from StudentTranscriptAndKhsService.
     */
    public function loadKhsData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->khsViewData = app(StudentTranscriptAndKhsService::class)
            ->buildKhsViewData($this->record, $this->selectedPeriodId);
        $this->flushCachedTableRecords();
    }
}
