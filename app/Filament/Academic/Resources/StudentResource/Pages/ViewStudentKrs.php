<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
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
 * Dedicated left sub-navigation page ("Kartu Rencana Studi", heading "Riwayat KRS")
 * on StudentResource displaying the shared Student Summary Strip, a native Filament 5
 * live Periode selector, KRS period/validation status banner, enrolled courses table
 * with Total SKS & Batas SKS summary, and Permendikbudristek No. 53/2023 callout.
 *
 * Intentionally omits Aksi dropdown and Konsultasi KRS button per locked scope.
 */
class ViewStudentKrs extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.students.view-student-krs';

    /**
     * Selected academic period ID bound directly to the native Filament 5 Periode Select.
     */
    public ?int $selected_period_id = null;

    /**
     * Logic-free hydrated Student Summary Strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free hydrated KRS table & status banner payload.
     *
     * @var array<string, mixed>
     */
    public array $krsViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.krs');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_krs.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_krs.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_krs.breadcrumb');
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
        $service = app(StudentAcademicProgressService::class);
        $this->summaryViewData = $service->buildStudentSummaryHeader($student);

        $queryPeriodRaw = request()->query('period_id');
        $requestedPeriodId = is_numeric($queryPeriodRaw) ? (int) $queryPeriodRaw : null;

        $resolvedPeriod = $service->resolveTargetPeriodForStudent($student, $requestedPeriodId);
        $this->selected_period_id = $resolvedPeriod !== null ? (int) $resolvedPeriod->getKey() : null;

        $this->loadKrsData();
    }

    /**
     * Livewire hook refreshing the KRS table & banners whenever selected_period_id changes.
     */
    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selected_period_id = is_numeric($value) ? (int) $value : null;
        $this->loadKrsData();
    }

    /**
     * Register header actions unconditionally: ONLY Kembali ke Daftar
     * (Aksi dropdown and Konsultasi KRS button are explicitly omitted).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_krs.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->krsViewData['rows'] ?? [])
            ->paginated(false)
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic.student_krs.columns.no'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('course_code')
                    ->label(__('academic.student_krs.columns.course_code'))
                    ->weight('semibold')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('course_name')
                    ->label(__('academic.student_krs.columns.course_name'))
                    ->wrap(),
                TextColumn::make('class_name')
                    ->label(__('academic.student_krs.columns.class_name'))
                    ->alignCenter()
                    ->weight('medium')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
                TextColumn::make('credits')
                    ->label(__('academic.student_krs.columns.credits'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
                TextColumn::make('schedule_lines')
                    ->label(__('academic.student_krs.columns.schedule'))
                    ->state(static fn (array $record): array => ! empty($record['schedule_lines'])
                        ? $record['schedule_lines']
                        : ['-'])
                    ->listWithLineBreaks()
                    ->wrap(),
                TextColumn::make('notes')
                    ->label(__('academic.student_krs.columns.notes'))
                    ->placeholder('-')
                    ->wrap(),
            ])
            ->emptyStateHeading(__('academic.student_krs.empty'));
    }

    /**
     * Native Filament 5 live Periode selector form (zero raw HTML select/input).
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 3])
            ->components([
                Select::make('selected_period_id')
                    ->label(__('academic.student_krs.filters.period'))
                    ->options(fn (): array => $this->record instanceof Student
                        ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                        : [])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selected_period_id = is_numeric($state) ? (int) $state : null;
                        $this->loadKrsData();
                    })
                    ->columnSpan(1),
            ]);
    }

    /**
     * Refresh the logic-free KRS dataset from StudentAcademicProgressService.
     */
    public function loadKrsData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->krsViewData = app(StudentAcademicProgressService::class)
            ->buildStudentKrsViewData($this->record, $this->selected_period_id);
        $this->flushCachedTableRecords();
    }
}
