<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureSession;
use App\Models\Reference\AcademicPeriod;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Left sub-navigation page "Jadwal Perkuliahan" (list-jadwalajarsmt) for EmployeeResource,
 * using native Filament 5 Table with period + lecture date filters and printable A4 action.
 */
class ManageEmployeeLectureSchedule extends ManageRelatedRecords
{
    protected static string $resource = EmployeeResource::class;

    protected static string $relationship = 'lectureSessions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function getNavigationLabel(): string
    {
        return __('academic.employees.sub_navigation.lecture_schedule');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.lecture_schedule');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.employees.sub_navigation.lecture_schedule');
    }

    /**
     * Authorize access using the parent EmployeeResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Employee) {
            return false;
        }

        return EmployeeResource::canView($record);
    }

    protected function canCreate(): bool
    {
        return false;
    }

    protected function canEdit(Model $record): bool
    {
        return false;
    }

    protected function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.employees.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => EmployeeResource::getUrl('index')),

            Action::make('printLectureSchedule')
                ->label(__('academic.employees.sub_navigation.lecture_schedule'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->url(fn (): string => route('academic.employees.lecture-schedule.print', array_filter([
                    'employee' => $this->getOwnerRecord()->getKey(),
                    'period_id' => $this->resolveSelectedPeriodId(),
                    'session_date' => $this->resolveSelectedSessionDate(),
                ], static fn (mixed $value): bool => $value !== null && $value !== '')))
                ->openUrlInNewTab(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        /** @var Employee $employee */
        $employee = $this->getOwnerRecord();

        return $schema->components([
            EmployeeResource::buildCompactSummaryStripComponent($employee),
            Group::make([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER),
            ])->visible(! empty($this->getTable()->getColumns())),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('academic.employees.sub_navigation.lecture_schedule'))
            ->modifyQueryUsing(static function (Builder $query): Builder {
                return $query
                    ->with(['teachingSchedule', 'academicPeriod'])
                    ->orderBy('session_date')
                    ->orderBy('start_time');
            })
            ->defaultSort('session_date', 'asc')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.employees.schedule.columns.no'))
                    ->rowIndex()
                    ->alignCenter(),
                TextColumn::make('session_date')
                    ->label(__('academic.employees.schedule.columns.day_date'))
                    ->state(static fn (LectureSession $record): string => $record->formatted_day_date)
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label(__('academic.employees.schedule.columns.start'))
                    ->state(static fn (LectureSession $record): string => $record->start_time_formatted)
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('end_time')
                    ->label(__('academic.employees.schedule.columns.end'))
                    ->state(static fn (LectureSession $record): string => $record->end_time_formatted)
                    ->alignCenter(),
                TextColumn::make('room_name')
                    ->label(__('academic.employees.schedule.columns.room'))
                    ->state(static fn (LectureSession $record): string => $record->resolved_print_room_name)
                    ->placeholder('-'),
                TextColumn::make('teachingSchedule.course_code')
                    ->label(__('academic.employees.schedule.columns.course_class_short'))
                    ->state(static fn (LectureSession $record): string => $record->course_class_label)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->whereHas('teachingSchedule', static function (Builder $sub) use ($search): void {
                            $sub->where('course_code', 'like', "%{$search}%")
                                ->orWhere('course_name', 'like', "%{$search}%")
                                ->orWhere('class_name', 'like', "%{$search}%");
                        });
                    })
                    ->wrap(),
                TextColumn::make('session_type')
                    ->label(__('academic.employees.schedule.columns.type'))
                    ->alignCenter(),
                TextColumn::make('status')
                    ->label(__('academic.employees.schedule.columns.status'))
                    ->state(static fn (LectureSession $record): string => $record->status_label)
                    ->badge()
                    ->color(static fn (LectureSession $record): string => $record->status_color)
                    ->alignCenter(),
                TextColumn::make('topic')
                    ->label(__('academic.employees.schedule.columns.topic'))
                    ->wrap()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.employees.filters.academic_period'))
                    ->options(static fn (): array => AcademicPeriod::query()
                        ->orderByDesc('code')
                        ->pluck('name', 'id')
                        ->all())
                    ->default(static fn (): ?int => self::resolveDefaultPeriodId())
                    ->searchable(),

                Filter::make('session_date')
                    ->label(__('academic.employees.filters.lecture_date'))
                    ->schema([
                        DatePicker::make('session_date')
                            ->label(__('academic.employees.filters.lecture_date'))
                            ->displayFormat('d-m-Y')
                            ->placeholder('dd-mm-yyyy')
                            ->native(false)
                            ->nullable(),
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        $date = $data['session_date'] ?? null;

                        if (blank($date)) {
                            return $query;
                        }

                        return $query->whereDate('session_date', (string) $date);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->emptyStateHeading(__('academic.employees.schedule.empty_lecture'));
    }

    /**
     * Resolve the active academic period filter value for the printable route.
     */
    private function resolveSelectedPeriodId(): ?int
    {
        $filterState = $this->getTableFilterState('ref_academic_period_id');
        $selected = $filterState['value'] ?? null;

        if (is_numeric($selected) && (int) $selected > 0) {
            return (int) $selected;
        }

        return self::resolveDefaultPeriodId();
    }

    /**
     * Resolve the optional Tanggal Perkuliahan filter value for the printable route.
     */
    private function resolveSelectedSessionDate(): ?string
    {
        $filterState = $this->getTableFilterState('session_date');
        $date = $filterState['session_date'] ?? null;

        return is_string($date) && trim($date) !== '' ? trim($date) : null;
    }

    /**
     * Resolve the default active academic period ID (falling back to latest seeded period).
     */
    private static function resolveDefaultPeriodId(): ?int
    {
        $activeId = AcademicPeriod::query()->active()->value('id');

        if ($activeId !== null) {
            return (int) $activeId;
        }

        $latestId = AcademicPeriod::query()->orderByDesc('code')->value('id');

        return $latestId !== null ? (int) $latestId : null;
    }
}
