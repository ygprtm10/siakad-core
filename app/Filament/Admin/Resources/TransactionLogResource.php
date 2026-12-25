<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TransactionLogResource\Pages\ListTransactionLogs;
use App\Models\Gate\AdminTransactionLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Filament\Support\Icons\Heroicon;

/**
 * Read-only Filament 5 resource for SEVIMA-aligned Integration & System Transaction Logs
 * (Log > Log Transaksi) with CSV streaming export and payload inspection modal.
 */
class TransactionLogResource extends Resource
{
    protected static ?string $model = AdminTransactionLog::class;

    protected static ?string $slug = 'list-trxlog';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.logs');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.transaction_logs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('gate.transaction_logs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.transaction_logs.plural_label');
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

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('request_payload')
                ->label(__('gate.transaction_logs.columns.request_payload'))
                ->rows(8)
                ->disabled()
                ->dehydrated(false)
                ->columnSpanFull()
                ->extraInputAttributes(['class' => 'font-mono text-xs']),
            Textarea::make('response_payload')
                ->label(__('gate.transaction_logs.columns.response_payload'))
                ->rows(8)
                ->disabled()
                ->dehydrated(false)
                ->columnSpanFull()
                ->extraInputAttributes(['class' => 'font-mono text-xs']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('executed_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('gate.transaction_logs.columns.number'))
                    ->rowIndex(),
                TextColumn::make('transaction_type')
                    ->label(__('gate.transaction_logs.columns.transaction'))
                    ->weight(FontWeight::SemiBold)
                    ->description(static function (AdminTransactionLog $record): HtmlString {
                        $timestamp = e($record->executed_at?->format('Y-m-d H:i:s') ?? '-');
                        $ip = e($record->ip_address ?: '-');

                        return new HtmlString($timestamp.'<br><span class="text-xs text-gray-500 dark:text-gray-400">'.$ip.'</span>');
                    })
                    ->searchable(['transaction_type', 'ip_address'])
                    ->sortable(),
                TextColumn::make('transaction_code')
                    ->label(__('gate.transaction_logs.columns.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('request_payload')
                    ->label(__('gate.transaction_logs.columns.request_payload'))
                    ->limit(70)
                    ->placeholder('-')
                    ->searchable(),
                IconColumn::make('is_success')
                    ->label(__('gate.transaction_logs.columns.is_success'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('response_payload')
                    ->label(__('gate.transaction_logs.columns.response_payload'))
                    ->limit(40)
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('execution_time_seconds')
                    ->label(__('gate.transaction_logs.columns.execution_time'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 4, '.', ''))
                    ->alignEnd()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('transaction_type')
                    ->label(__('gate.transaction_logs.filters.transaction_type'))
                    ->placeholder(__('gate.transaction_logs.filters.all_types'))
                    ->options(static function (): array {
                        $existing = AdminTransactionLog::query()
                            ->select('transaction_type')
                            ->distinct()
                            ->orderBy('transaction_type')
                            ->pluck('transaction_type')
                            ->all();

                        $types = array_values(array_unique(array_merge(
                            AdminTransactionLog::DEFAULT_TRANSACTION_TYPES,
                            $existing,
                        )));
                        sort($types);

                        return array_combine($types, $types);
                    })
                    ->searchable(),
                Filter::make('executed_date')
                    ->label(__('gate.transaction_logs.filters.executed_date'))
                    ->schema([
                        DatePicker::make('date')
                            ->label(__('gate.transaction_logs.filters.executed_date'))
                            ->native(false),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['date'] ?? null)
                        ? $query->whereDate('executed_at', (string) $data['date'])
                        : $query),
                SelectFilter::make('is_success')
                    ->label(__('gate.transaction_logs.filters.status'))
                    ->placeholder(__('gate.transaction_logs.filters.all_statuses'))
                    ->options([
                        '1' => __('gate.transaction_logs.statuses.success'),
                        '0' => __('gate.transaction_logs.statuses.failed'),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('is_success', $data['value'] === '1')
                        : $query),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->modalHeading(__('gate.transaction_logs.modals.detail_heading'))
                    ->modalCancelActionLabel(__('gate.transaction_logs.actions.close'))
                    ->modalWidth('3xl')
                    ->mutateRecordDataUsing(static function (array $data): array {
                        $data['request_payload'] = AdminTransactionLog::formatPayloadForDisplay(
                            isset($data['request_payload']) ? (string) $data['request_payload'] : null,
                        );
                        $data['response_payload'] = AdminTransactionLog::formatPayloadForDisplay(
                            isset($data['response_payload']) ? (string) $data['response_payload'] : null,
                        );

                        return $data;
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransactionLogs::route('/'),
        ];
    }
}
