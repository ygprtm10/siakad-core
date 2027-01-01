<?php

namespace App\Filament\Academic\Widgets\Dashboard;

use App\Services\Academic\AcademicDashboardService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Reactive;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tab 4 (Kuesioner): Searchable, paginated (10/25/50/100) Filament 5 TableWidget
 * displaying per-lecturer EDOM recap and Excel export.
 */
class QuestionnaireRecapTableWidget extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var array<string, mixed>
     */
    #[Reactive]
    public array $filters = [];

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('academic_dashboard.tables.questionnaire.heading'))
            ->searchable()
            ->searchPlaceholder(__('academic_dashboard.tables.questionnaire.search_placeholder'))
            ->paginationMode(PaginationMode::Default)
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading(__('academic_dashboard.tables.empty_heading'))
            ->emptyStateDescription(__('academic_dashboard.tables.empty_description'))
            ->records(function (?string $search, int $page, int|string $recordsPerPage): LengthAwarePaginator {
                $rows = app(AcademicDashboardService::class)->getQuestionnaireLecturerRows($this->filters, $search);
                $total = count($rows);
                $perPage = ($recordsPerPage === 'all' || (int) $recordsPerPage <= 0)
                    ? max(1, $total)
                    : (int) $recordsPerPage;
                $currentPage = max(1, $page);
                $items = array_slice($rows, ($currentPage - 1) * $perPage, $perPage);

                return new LengthAwarePaginator(
                    items: $items,
                    total: $total,
                    perPage: $perPage,
                    currentPage: $currentPage,
                );
            })
            ->headerActions([
                Action::make('downloadExcel')
                    ->label(__('academic_dashboard.actions.download_excel'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->size('sm')
                    ->action(fn (): StreamedResponse => app(AcademicDashboardService::class)->exportTab(
                        AcademicDashboardService::TAB_QUESTIONNAIRE,
                        $this->filters,
                        $this->getTableSearch(),
                    )),
            ])
            ->columns([
                TextColumn::make('no')
                    ->label(__('academic_dashboard.tables.questionnaire.no'))
                    ->wrapHeader()
                    ->alignCenter(),

                TextColumn::make('nip_nidn')
                    ->label(__('academic_dashboard.tables.questionnaire.nip_nidn'))
                    ->wrapHeader(),

                TextColumn::make('name')
                    ->label(__('academic_dashboard.tables.questionnaire.name'))
                    ->wrapHeader()
                    ->weight('semibold')
                    ->wrap(),

                TextColumn::make('course_count')
                    ->label(__('academic_dashboard.tables.questionnaire.course_count'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('class_count')
                    ->label(__('academic_dashboard.tables.questionnaire.class_count'))
                    ->wrapHeader()
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('respondent_label')
                    ->label(__('academic_dashboard.tables.questionnaire.respondents'))
                    ->wrapHeader()
                    ->alignCenter(),

                TextColumn::make('score_label')
                    ->label(__('academic_dashboard.tables.questionnaire.score'))
                    ->wrapHeader()
                    ->badge()
                    ->color(static fn (array $record): string => match (true) {
                        ($record['score'] ?? null) === null => 'gray',
                        (float) $record['score'] >= 4.0 => 'success',
                        (float) $record['score'] >= 3.0 => 'warning',
                        default => 'danger',
                    })
                    ->alignEnd(),
            ]);
    }
}
