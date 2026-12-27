<?php

namespace App\Filament\Academic\Resources\YudisiumParticipants\Pages;

use App\Filament\Academic\Resources\YudisiumParticipants\YudisiumParticipantResource;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationHistory;
use App\Services\Academic\YudisiumParticipantService;
use App\Services\Academic\YudisiumService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Audit history page for SIM Akademik Perkuliahan > Data Yudisium > Daftar Yudisium:
 * Histori Yudisium — Data Histori Yudisium (slug: list-yudisium/{record}/histori).
 */
class ViewYudisiumParticipantHistory extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = YudisiumParticipantResource::class;

    protected string $view = 'filament.academic.pages.yudisium.view-yudisium-participant-history';

    public bool $showAll = false;

    /**
     * @var list<array{label: string, value: string, badge: ?string}>
     */
    public array $stripLeft = [];

    /**
     * @var list<array{label: string, value: string, badge: ?string}>
     */
    public array $stripRight = [];

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.participants.history.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.participants.history.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.participants.actions.change_history');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var YudisiumApplication $application */
        $application = $this->record;
        $strip = app(YudisiumParticipantService::class)->buildParticipantHistoryStudentStrip($application);
        $this->stripLeft = $strip['left'];
        $this->stripRight = $strip['right'];
    }

    public function updatedShowAll(): void
    {
        $this->resetTable();
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToParticipant')
                ->label(__('yudisium.participants.history.back_to_participant'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => YudisiumParticipantResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->buildHistoryQuery())
            ->defaultSort('occurred_at', 'desc')
            ->paginated(fn (): bool => $this->showAll)
            ->columns([
                TextColumn::make('occurred_at')
                    ->label(__('yudisium.participants.history.columns.occurred_at'))
                    ->formatStateUsing(static fn (mixed $state): string => app(YudisiumService::class)->formatDateTime($state))
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('action_label')
                    ->label(__('yudisium.participants.history.columns.action'))
                    ->badge()
                    ->color(static fn (?string $state): string => match ($state) {
                        YudisiumApplicationHistory::ACTION_CREATE => 'success',
                        YudisiumApplicationHistory::ACTION_IMPORT_PISN,
                        YudisiumApplicationHistory::ACTION_IMPORT_YUDISIUM => 'info',
                        YudisiumApplicationHistory::ACTION_DOCUMENT_NUMBERING => 'primary',
                        default => 'warning',
                    })
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('user_name')
                    ->label(__('yudisium.participants.history.columns.user'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('old_values')
                    ->label(__('yudisium.participants.history.columns.old_values'))
                    ->state(static fn (YudisiumApplicationHistory $record): string => app(YudisiumParticipantService::class)
                        ->formatHistoryPayload($record->old_values))
                    ->extraAttributes(['style' => 'white-space: pre-line; font-size: 0.8125rem;'])
                    ->wrap(),

                TextColumn::make('new_values')
                    ->label(__('yudisium.participants.history.columns.new_values'))
                    ->state(static fn (YudisiumApplicationHistory $record): string => app(YudisiumParticipantService::class)
                        ->formatHistoryPayload($record->new_values))
                    ->extraAttributes(['style' => 'white-space: pre-line; font-size: 0.8125rem;'])
                    ->wrap(),
            ])
            ->emptyStateHeading(__('yudisium.participants.history.empty_table'));
    }

    /**
     * @return Builder<YudisiumApplicationHistory>
     */
    protected function buildHistoryQuery(): Builder
    {
        $applicationId = $this->record instanceof YudisiumApplication ? (int) $this->record->getKey() : 0;

        $query = YudisiumApplicationHistory::query()
            ->where('yudisium_application_id', $applicationId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if (! $this->showAll) {
            $latestIds = (clone $query)
                ->limit(10)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            if ($latestIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('id', $latestIds);
        }

        return $query;
    }
}
