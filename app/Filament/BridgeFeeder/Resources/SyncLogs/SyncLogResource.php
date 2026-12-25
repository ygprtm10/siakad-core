<?php

namespace App\Filament\BridgeFeeder\Resources\SyncLogs;

use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\FeederSyncDirection;
use App\Enums\UserRole;
use App\Filament\BridgeFeeder\Resources\SyncLogs\Pages\ListSyncLogs;
use App\Filament\BridgeFeeder\Resources\SyncLogs\Pages\ViewSyncLog;
use App\Models\Feeder\FeederSyncLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Filament\Support\Icons\Heroicon;

/**
 * Read-only Sync Logs (Log Sinkronisasi) resource consolidated inside the SIM BridgeFeeder panel
 * for auditing every Unduh, Kirim, and Pre-Flight validation execution.
 */
class SyncLogResource extends Resource
{
    protected static ?string $model = FeederSyncLog::class;

    protected static ?string $slug = 'pengaturan/log-sinkronisasi';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('bridgefeeder.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('bridgefeeder.navigation.items.sync_logs');
    }

    public static function getModelLabel(): string
    {
        return __('feeder.logs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('feeder.logs.plural_label');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->hasAnyRole(UserRole::bridgefeederPanelRoles());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('feeder.logs.sections.summary'))
                ->columns(3)
                ->schema([
                    TextEntry::make('batch_id')
                        ->label(__('feeder.logs.fields.batch_id'))
                        ->placeholder('-'),
                    TextEntry::make('direction')
                        ->label(__('feeder.logs.fields.direction'))
                        ->badge(),
                    TextEntry::make('status')
                        ->label(__('feeder.logs.fields.status'))
                        ->badge(),
                    TextEntry::make('entity_type')
                        ->label(__('feeder.logs.fields.entity_type'))
                        ->formatStateUsing(static fn (?FeederEntityType $state): string => $state?->getLabel() ?? '-'),
                    TextEntry::make('entity_id')
                        ->label(__('feeder.logs.fields.entity_id'))
                        ->placeholder('-'),
                    TextEntry::make('action')
                        ->label(__('feeder.logs.fields.action')),
                    TextEntry::make('synced_at')
                        ->label(__('feeder.logs.fields.synced_at'))
                        ->dateTime()
                        ->placeholder('-'),
                ]),
            Section::make(__('feeder.logs.sections.error_details'))
                ->columns(2)
                ->visible(static fn (FeederSyncLog $record): bool => $record->status === FeederLogStatus::Failed)
                ->schema([
                    TextEntry::make('error_code')
                        ->label(__('feeder.logs.fields.error_code'))
                        ->badge()
                        ->color('danger')
                        ->placeholder('-'),
                    TextEntry::make('raw_error_message')
                        ->label(__('feeder.logs.fields.raw_error_message'))
                        ->placeholder('-'),
                    TextEntry::make('translated_message')
                        ->label(__('feeder.logs.fields.translated_message'))
                        ->color('danger')
                        ->columnSpanFull()
                        ->placeholder('-'),
                ]),
            Section::make(__('feeder.logs.sections.payloads'))
                ->columns(1)
                ->schema([
                    TextEntry::make('raw_payload')
                        ->label(__('feeder.logs.fields.raw_payload'))
                        ->formatStateUsing(static fn (mixed $state): string => is_array($state)
                            ? (string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                            : '-')
                        ->copyable(),
                    TextEntry::make('raw_response')
                        ->label(__('feeder.logs.fields.raw_response'))
                        ->formatStateUsing(static fn (mixed $state): string => is_array($state)
                            ? (string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                            : '-')
                        ->copyable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('sync_batch_id')
                    ->label(__('feeder.logs.fields.sync_batch'))
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('direction')
                    ->label(__('feeder.logs.fields.direction'))
                    ->badge(),
                TextColumn::make('entity_type')
                    ->label(__('feeder.logs.fields.entity_type'))
                    ->formatStateUsing(static fn (?FeederEntityType $state): string => $state?->getLabel() ?? '-')
                    ->searchable(),
                TextColumn::make('entity_id')
                    ->label(__('feeder.logs.fields.entity_id'))
                    ->placeholder('-'),
                TextColumn::make('action')
                    ->label(__('feeder.logs.fields.action'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('feeder.logs.fields.status'))
                    ->badge(),
                TextColumn::make('error_code')
                    ->label(__('feeder.logs.fields.error_code'))
                    ->placeholder('-'),
                TextColumn::make('translated_message')
                    ->label(__('feeder.logs.fields.translated_message'))
                    ->limit(60)
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('synced_at')
                    ->label(__('feeder.logs.fields.synced_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('direction')
                    ->label(__('feeder.logs.fields.direction'))
                    ->options(FeederSyncDirection::class),
                SelectFilter::make('status')
                    ->label(__('feeder.logs.fields.status'))
                    ->options(FeederLogStatus::class),
                SelectFilter::make('entity_type')
                    ->label(__('feeder.logs.fields.entity_type'))
                    ->options(FeederEntityType::options()),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSyncLogs::route('/'),
            'view' => ViewSyncLog::route('/{record}'),
        ];
    }
}
