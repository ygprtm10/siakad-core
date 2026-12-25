<?php

namespace App\Filament\BridgeFeeder\Pages;

use App\Enums\BridgefeederEntityType;
use App\Enums\BridgefeederSyncStatus;
use App\Models\BridgeFeeder\BridgefeederRecord;
use App\Services\BridgeFeeder\BridgefeederSyncService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * Data Feeder mirror page showing synced and Feeder-only records per entity with
 * Perbarui Data Feeder and Hapus actions.
 */
class FeederDataPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'data-feeder';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.bridgefeeder.pages.feeder-data-page';

    #[Url(as: 'entity')]
    public string $selectedEntity = BridgefeederEntityType::Biodata->value;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('bridgefeeder.navigation.groups.feeder_data');
    }

    public static function getNavigationLabel(): string
    {
        return __('bridgefeeder.navigation.items.feeder_data');
    }

    public function getTitle(): string|Htmlable
    {
        return __('bridgefeeder.feeder_mirror.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bridgefeeder.feeder_mirror.subheading');
    }

    public function updatedSelectedEntity(): void
    {
        $this->resetTable();
    }

    /**
     * Reactive entity selector for switching between Neo Feeder mirror tables.
     */
    public function entitySelectorForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('bridgefeeder.feeder_mirror.selector_heading'))
                ->compact()
                ->schema([
                    Select::make('selectedEntity')
                        ->label(__('bridgefeeder.feeder_mirror.selector_label'))
                        ->options(BridgefeederEntityType::feederMirrorOptions())
                        ->selectablePlaceholder(false)
                        ->live()
                        ->afterStateUpdated(fn () => $this->resetTable()),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refreshFeederData')
                ->label(__('bridgefeeder.actions.refresh_feeder'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('primary')
                ->action(function (): void {
                    $entity = BridgefeederEntityType::tryFrom($this->selectedEntity) ?? BridgefeederEntityType::Biodata;
                    $count = app(BridgefeederSyncService::class)->refreshFeederData($entity);
                    $this->resetTable();

                    Notification::make()
                        ->title(__('bridgefeeder.notifications.feeder_refreshed', ['count' => $count]))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => BridgefeederRecord::query()
                ->with(['studyProgram', 'academicPeriod'])
                ->where('entity_type', $this->selectedEntity)
                ->where(static function (Builder $query): void {
                    $query->whereNotNull('feeder_id')
                        ->orWhereIn('sync_status', [
                            BridgefeederSyncStatus::Synced->value,
                            BridgefeederSyncStatus::FeederOnly->value,
                        ]);
                }))
            ->defaultSort('record_code')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('feeder_id')
                    ->label(__('bridgefeeder.table.columns.feeder_id'))
                    ->weight(FontWeight::SemiBold)
                    ->copyable()
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('record_code')
                    ->label(__('bridgefeeder.table.columns.record_code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('record_title')
                    ->label(__('bridgefeeder.table.columns.record_title'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('studyProgram.name')
                    ->label(__('bridgefeeder.table.columns.study_program'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('sync_status')
                    ->label(__('bridgefeeder.table.columns.sync_status'))
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('sync_status')
                    ->label(__('bridgefeeder.reporting.filters.status'))
                    ->placeholder(__('bridgefeeder.reporting.filters.all_statuses'))
                    ->options([
                        BridgefeederSyncStatus::Synced->value => BridgefeederSyncStatus::Synced->getLabel(),
                        BridgefeederSyncStatus::FeederOnly->value => BridgefeederSyncStatus::FeederOnly->getLabel(),
                    ]),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                Action::make('refreshRecord')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('bridgefeeder.actions.refresh_feeder'))
                    ->label(__('bridgefeeder.actions.refresh_feeder'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('primary')
                    ->action(static function (BridgefeederRecord $record): void {
                        $record->forceFill([
                            'last_synced_at' => now(),
                        ])->save();

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.feeder_refreshed', ['count' => 1]))
                            ->success()
                            ->send();
                    }),
                Action::make('deleteRecord')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('bridgefeeder.actions.delete'))
                    ->label(__('bridgefeeder.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(static function (BridgefeederRecord $record): void {
                        $record->delete();

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.record_deleted'))
                            ->warning()
                            ->send();
                    }),
            ]);
    }
}
