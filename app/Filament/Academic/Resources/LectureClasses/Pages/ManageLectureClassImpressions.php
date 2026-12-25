<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionLecturer;
use App\Services\Academic\LectureClassRosterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Kesan Perkuliahan ({record}/kesan-perkuliahan).
 *
 * Lists all class sessions with planned/actual topics and opens the read-only
 * "Kesan Perkuliahan Dari Sisi Mahasiswa" modal showing each enrolled student's impression.
 */
class ManageLectureClassImpressions extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-impressions';

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_impressions.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_impressions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_impressions.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_impressions.navigation_label');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var LectureClass $class */
        $class = $this->record;
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_impressions.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),
        ];
    }

    /**
     * Native Filament 5 sessions table with read-only student impressions modal (no ->nowrap()).
     */
    public function table(Table $table): Table
    {
        /** @var LectureClass $class */
        $class = $this->record;

        return $table
            ->query(fn (): Builder => LectureClassSession::query()
                ->where('lecture_class_id', $class->getKey())
                ->with([
                    'room',
                    'sessionLecturers.employee',
                ])
                ->orderBy('session_number')
                ->orderBy('group_number'))
            ->defaultSort('session_number', 'asc')
            ->columns([
                TextColumn::make('session_number')
                    ->label(__('academic.class_data.class_impressions.columns.no'))
                    ->alignCenter()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap; font-weight: 600; font-variant-numeric: tabular-nums;']),

                TextColumn::make('session_date')
                    ->label(__('academic.class_data.class_impressions.columns.day'))
                    ->state(static function (LectureClassSession $record): string {
                        if ($record->session_date === null) {
                            return '-';
                        }

                        return $record->session_date
                            ->copy()
                            ->locale(app()->getLocale())
                            ->translatedFormat('l, j M Y');
                    })
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('time_display')
                    ->label(__('academic.class_data.class_impressions.columns.time'))
                    ->state(static function (LectureClassSession $record): string {
                        $start = substr((string) $record->start_time, 0, 5);
                        $end = substr((string) $record->end_time, 0, 5);

                        if ($start === '' || $end === '') {
                            return '-';
                        }

                        return __('academic.class_data.class_impressions.time_range_dot_display', [
                            'start' => $start,
                            'end' => $end,
                        ]);
                    })
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('room.code')
                    ->label(__('academic.class_data.class_impressions.columns.room'))
                    ->placeholder('-')
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('lecturers_display')
                    ->label(__('academic.class_data.class_impressions.columns.lecturers'))
                    ->state(static function (LectureClassSession $record): string {
                        $names = $record->sessionLecturers
                            ->map(static fn (LectureClassSessionLecturer $item): ?string => $item->employee?->full_name_with_titles ?: $item->employee?->full_name)
                            ->filter(static fn (?string $name): bool => filled($name))
                            ->values()
                            ->all();

                        return $names !== [] ? implode("\n", $names) : '-';
                    })
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 10rem; max-width: 16rem; white-space: pre-line; overflow-wrap: break-word;']),

                TextColumn::make('group_number')
                    ->label(__('academic.class_data.class_impressions.columns.group'))
                    ->state(static fn (LectureClassSession $record): string => (int) ($record->group_number ?? 1) > 1
                        ? (string) $record->group_number
                        : '')
                    ->alignCenter()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('planned_topic_plain')
                    ->label(__('academic.class_data.class_impressions.columns.planned_topic'))
                    ->state(static function (LectureClassSession $record): string {
                        $plain = trim(html_entity_decode(strip_tags((string) ($record->planned_topic ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                        return $plain !== '' ? $plain : '-';
                    })
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 12rem; max-width: 20rem; white-space: normal; overflow-wrap: break-word;']),

                TextColumn::make('actual_topic_plain')
                    ->label(__('academic.class_data.class_impressions.columns.actual_topic'))
                    ->state(static function (LectureClassSession $record): string {
                        $plain = trim(html_entity_decode(strip_tags((string) ($record->actual_topic ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                        return $plain !== '' ? $plain : '-';
                    })
                    ->wrap()
                    ->extraAttributes(['style' => 'min-width: 12rem; max-width: 20rem; white-space: normal; overflow-wrap: break-word;']),
            ])
            ->recordActions([
                Action::make('view_impressions')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.class_data.class_impressions.columns.impressions_action'))
                    ->tooltip(__('academic.class_data.class_impressions.actions.view_impressions'))
                    ->icon('heroicon-m-user')
                    ->color('primary')
                    ->modalHeading(__('academic.class_data.class_impressions.modal.heading'))
                    ->modalWidth('3xl')
                    ->modalContent(function (LectureClassSession $record): View {
                        /** @var LectureClass $class */
                        $class = $this->record;

                        return view('filament.academic.components.lecture-class-session-impressions-modal', [
                            'payload' => app(LectureClassRosterService::class)->buildSessionImpressionsModalData($class, $record),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('academic.class_data.class_impressions.actions.close'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('info')),
            ])
            ->emptyStateHeading(__('academic.class_data.class_impressions.empty.table'));
    }
}
