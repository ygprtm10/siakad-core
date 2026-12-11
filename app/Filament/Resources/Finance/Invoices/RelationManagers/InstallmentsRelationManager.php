<?php

namespace App\Filament\Resources\Finance\Invoices\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Displays child installment (Termin) invoices generated from a split parent invoice.
 */
class InstallmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'installments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('finance.invoices.relations.installments');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('installment_number')
                    ->label(__('finance.invoices.fields.installment'))
                    ->formatStateUsing(static fn (?int $state): string => __('finance.invoices.installment_badge', ['number' => $state ?? 0]))
                    ->badge(),
                TextColumn::make('invoice_number')
                    ->label(__('finance.invoices.fields.invoice_number')),
                TextColumn::make('blocking_stage')
                    ->label(__('finance.invoices.fields.blocking_stage'))
                    ->badge(),
                TextColumn::make('net_amount')
                    ->label(__('finance.invoices.fields.net_amount'))
                    ->money('IDR'),
                TextColumn::make('due_date')
                    ->label(__('finance.invoices.fields.due_date'))
                    ->date(),
                TextColumn::make('status')
                    ->label(__('finance.invoices.fields.status'))
                    ->badge(),
                TextColumn::make('paid_at')
                    ->label(__('finance.invoices.fields.paid_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
