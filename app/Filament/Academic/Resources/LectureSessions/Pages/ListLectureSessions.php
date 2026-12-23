<?php

namespace App\Filament\Academic\Resources\LectureSessions\Pages;

use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Services\Academic\LectureClassBatchService;
use App\Services\Academic\LectureClassService;
use App\Services\Academic\LectureSessionService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * List page for SIM Akademik Perkuliahan > Data Kelas > Jadwal & Presensi (list-jadwal)
 * with 3 compact top filters (Program Studi, Tanggal Perkuliahan with prev/next arrows,
 * Status), selectable table (with native toolbar BulkAction Presensi Dosen), and bottom
 * Informasi callout.
 *
 * @property-read Schema $filterForm
 */
class ListLectureSessions extends ListRecords
{
    protected static string $resource = LectureSessionResource::class;

    /**
     * Live top filter state (unit_key, session_date, status).
     *
     * @var array<string, mixed>|null
     */
    public ?array $filterData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.lecture_sessions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.lecture_sessions.subheading');
    }

    public function mount(): void
    {
        parent::mount();

        $this->filterForm->fill([
            'unit_key' => app(LectureClassService::class)->resolveDefaultProdiFilterKey(),
            'session_date' => now()->toDateString(),
            'status' => null,
        ]);
    }

    /**
     * Navigate Tanggal Perkuliahan backward by one calendar day and refresh the table.
     */
    public function previousDay(): void
    {
        $this->filterData['session_date'] = $this->resolveSelectedDate()->subDay()->toDateString();
        $this->deselectAllTableRecords();
        $this->resetTable();
    }

    /**
     * Navigate Tanggal Perkuliahan forward by one calendar day and refresh the table.
     */
    public function nextDay(): void
    {
        $this->filterData['session_date'] = $this->resolveSelectedDate()->addDay()->toDateString();
        $this->deselectAllTableRecords();
        $this->resetTable();
    }

    /**
     * Compact 3-column responsive native Filament 5 top filter card.
     */
    public function filterForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('filterData')
            ->components([
                Section::make()
                    ->compact()
                    ->columns(['default' => 1, 'lg' => 3])
                    ->schema([
                        Select::make('unit_key')
                            ->label(static fn (): string => __('academic.class_data.lecture_sessions.filters.study_program'))
                            ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->handleFilterChanged()),

                        DatePicker::make('session_date')
                            ->label(static fn (): string => __('academic.class_data.lecture_sessions.filters.session_date'))
                            ->displayFormat('d-m-Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->handleFilterChanged())
                            ->prefixAction(
                                Action::make('previousDay')
                                    ->icon(Heroicon::OutlinedChevronLeft)
                                    ->tooltip(static fn (): string => __('academic.class_data.lecture_sessions.actions.previous_day'))
                                    ->action(fn () => $this->previousDay()),
                            )
                            ->suffixAction(
                                Action::make('nextDay')
                                    ->icon(Heroicon::OutlinedChevronRight)
                                    ->tooltip(static fn (): string => __('academic.class_data.lecture_sessions.actions.next_day'))
                                    ->action(fn () => $this->nextDay()),
                            ),

                        Select::make('status')
                            ->label(static fn (): string => __('academic.class_data.lecture_sessions.filters.status'))
                            ->placeholder(static fn (): string => __('academic.class_data.lecture_sessions.placeholders.all_statuses'))
                            ->options(static fn (): array => LectureSessionService::sessionStatusOptions())
                            ->nullable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn () => $this->handleFilterChanged()),
                    ]),
            ]);
    }

    /**
     * Compose the page content natively: top filter bar, selectable table, and bottom Informasi callout.
     */
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedSchema::make('filterForm'),
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
                Callout::make(static fn (): string => __('academic.class_data.lecture_sessions.info_callout.heading'))
                    ->warning()
                    ->description(static fn (): HtmlString => new HtmlString(__('academic.class_data.lecture_sessions.info_callout.body'))),
            ]);
    }

    /**
     * Header actions intentionally empty; row-selection actions (Presensi Dosen & Delete)
     * live inside LectureSessionResource::table()->toolbarActions() as native BulkActions.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * Apply the 3 top filters (Program Studi hierarchy, Tanggal Perkuliahan, Status) to the table query.
     *
     * @return Builder<\App\Models\Academic\LectureClassSession>
     */
    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();

        $unitKey = is_string($this->filterData['unit_key'] ?? null)
            ? trim($this->filterData['unit_key'])
            : '';

        if ($unitKey !== '') {
            $programIds = app(LectureClassBatchService::class)->resolveLeafStudyProgramIdsForUnitKey($unitKey);

            if ($programIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('lectureClass', static fn (Builder $classQuery): Builder => $classQuery->whereIn('study_program_id', $programIds));
            }
        }

        $sessionDate = is_string($this->filterData['session_date'] ?? null)
            ? trim($this->filterData['session_date'])
            : '';

        if ($sessionDate !== '') {
            try {
                $normalizedDate = Carbon::parse($sessionDate)->toDateString();
            } catch (Throwable) {
                $normalizedDate = substr($sessionDate, 0, 10);
            }

            $query->whereDate('session_date', $normalizedDate);
        }

        $status = is_string($this->filterData['status'] ?? null)
            ? trim($this->filterData['status'])
            : '';

        if ($status !== '') {
            $query->where('status', $status);
        }

        return $query;
    }

    /**
     * Reset selection and table pagination whenever any top filter changes.
     */
    protected function handleFilterChanged(): void
    {
        $this->deselectAllTableRecords();
        $this->resetTable();
    }

    /**
     * Resolve the currently active Tanggal Perkuliahan as a Carbon instance.
     */
    protected function resolveSelectedDate(): Carbon
    {
        $raw = $this->filterData['session_date'] ?? null;

        if (is_string($raw) && trim($raw) !== '') {
            try {
                return Carbon::parse($raw);
            } catch (Throwable) {
                return now();
            }
        }

        return now();
    }
}
