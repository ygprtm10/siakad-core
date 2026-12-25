<?php

namespace App\Filament\Finance\Resources\Discounts\Tables;

use App\Models\Finance\FinTransactionAccount;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Support\Icons\Heroicon;

/**
 * Searchable discount references with account and partner filters.
 */
class DiscountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->emptyStateHeading(__('discounts.empty'))
            ->columns([
                TextColumn::make('name')->label(__('discounts.fields.name'))->searchable()->sortable(),
                TextColumn::make('startPeriod.name')->label(__('discounts.fields.start_period_id'))->searchable(),
                TextColumn::make('endPeriod.name')->label(__('discounts.fields.end_period_id'))->searchable(),
                self::amount('nominal_amount'),
                TextColumn::make('percentage_value')
                    ->label(__('discounts.fields.percentage_value'))
                    ->numeric(decimalPlaces: 2)->suffix('%')->alignEnd(),
                self::amount('budget_amount'),
                TextColumn::make('recipient_count')
                    ->label(__('discounts.fields.recipient_count'))->numeric()->alignEnd(),
                self::amount('realized_amount'),
                IconColumn::make('deducts_bill')->label(__('discounts.fields.deducts_bill'))->boolean(),
                TextColumn::make('discount_type')
                    ->label(__('discounts.fields.discount_type'))
                    ->formatStateUsing(fn (string $state): string => __("discounts.types.{$state}")),
            ])
            ->filters([
                SelectFilter::make('discount_category')
                    ->label(__('discounts.fields.discount_category'))
                    ->options(__('discounts.categories'))->default('discount'),
                SelectFilter::make('fin_partner_id')
                    ->label(__('discounts.fields.fin_partner_id'))
                    ->relationship('partner', 'name')
                    ->placeholder(__('discounts.filters.all_partners'))
                    ->searchable()->preload(),
                SelectFilter::make('fin_transaction_account_id')
                    ->label(__('discounts.filters.bill_type'))
                    ->placeholder(__('discounts.filters.all_bills'))
                    ->options(fn () => FinTransactionAccount::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $id) => $query->whereHas(
                            'rules',
                            fn (Builder $rules) => $rules->where('fin_transaction_account_id', $id),
                        ),
                    )),
                SelectFilter::make('discount_type')
                    ->label(__('discounts.fields.discount_type'))
                    ->options(__('discounts.types'))
                    ->placeholder(__('discounts.filters.all_types')),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()->label(__('discounts.actions.delete')),
            ]);
    }

    private static function amount(string $field): TextColumn
    {
        return TextColumn::make($field)
            ->label(__("discounts.fields.{$field}"))
            ->numeric(decimalPlaces: 2)
            ->alignEnd();
    }
}
