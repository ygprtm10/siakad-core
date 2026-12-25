<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use App\Models\Academic\Employee;
use App\Models\Academic\TeachingSchedule;
use App\Models\Reference\AcademicPeriod;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Left sub-navigation page "Jadwal Mengajar" (list-jadwalmengajar) for EmployeeResource,
 * using native Filament 5 Table with period filter and printable A4 Jadwal Mengajar button.
 *
 * TODO (Perkuliahan module): Add a row View action redirecting to
 * Beranda > Perkuliahan > Data Kelas > Kelas Kuliah > Data Kelas
 * (specific class detail page) once the Perkuliahan module is implemented.
 */
class ManageEmployeeTeachingSchedule extends ManageRelatedRecords
{
    protected static string $resource = EmployeeResource::class;

    protected static string $relationship = 'teachingSchedules';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    public static function getNavigationLabel(): string
    {
        return __('academic.employees.sub_navigation.teaching_schedule');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.teaching_schedule');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.employees.sub_navigation.teaching_schedule');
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

            Action::make('printTeachingSchedule')
                ->label(__('academic.employees.sub_navigation.teaching_schedule'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->url(fn (): string => route('academic.employees.teaching-schedule.print', array_filter([
                    'employee' => $this->getOwnerRecord()->getKey(),
                    'period_id' => $this->resolveSelectedPeriodId(),
                ], static fn (mixed $value): bool => $value !== null)))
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
            ->heading(__('academic.employees.sub_navigation.teaching_schedule'))
            ->modifyQueryUsing(static function (Builder $query): Builder {
                return $query
                    ->with(['studyProgram', 'classroom', 'academicPeriod'])
                    ->orderBy('day_of_week')
                    ->orderBy('start_time');
            })
            ->defaultSort('day_of_week', 'asc')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.employees.schedule.columns.no'))
                    ->rowIndex()
                    ->alignCenter(),
                TextColumn::make('course_code')
                    ->label(__('academic.employees.schedule.columns.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('course_name')
                    ->label(__('academic.employees.schedule.columns.course'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('credits')
                    ->label(__('academic.employees.schedule.columns.credits'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('semester_number')
                    ->label(__('academic.employees.schedule.columns.smt'))
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('class_name')
                    ->label(__('academic.employees.schedule.columns.class'))
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('studyProgram.name')
                    ->label(__('academic.employees.schedule.columns.study_program'))
                    ->state(static fn (TeachingSchedule $record): string => $record->resolved_study_program_label)
                    ->placeholder('-'),
                TextColumn::make('day_of_week')
                    ->label(__('academic.employees.schedule.columns.day'))
                    ->state(static fn (TeachingSchedule $record): string => $record->day_name)
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label(__('academic.employees.schedule.columns.time'))
                    ->state(static fn (TeachingSchedule $record): string => $record->time_range)
                    ->sortable(),
                TextColumn::make('room_label')
                    ->label(__('academic.employees.schedule.columns.room'))
                    ->state(static fn (TeachingSchedule $record): string => $record->resolved_room_label)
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
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->emptyStateHeading(__('academic.employees.schedule.empty_teaching'));
    }

    /**
     * Resolve the active academic period filter value for passing to the printable route.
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
