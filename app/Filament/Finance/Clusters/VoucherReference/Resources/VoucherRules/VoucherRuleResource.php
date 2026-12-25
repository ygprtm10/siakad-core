<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\VoucherRules;

use App\Filament\Finance\Clusters\VoucherReference\Resources\VoucherRules\Pages\ManageVoucherRules;
use App\Filament\Finance\Clusters\VoucherReferenceCluster;
use App\Models\Finance\FinVoucher;
use App\Models\Finance\FinVoucherRule;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Filament\Support\Icons\Heroicon;

class VoucherRuleResource extends Resource
{
    protected static ?string $model = FinVoucherRule::class;

    protected static ?string $cluster = VoucherReferenceCluster::class;

    protected static ?string $slug = 'ms-aturanvoucher';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('vouchers.rule');
    }

    public static function getPluralModelLabel(): string
    {
        return __('vouchers.rules');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('fin_voucher_id')
                ->label(__('vouchers.label'))
                ->options(static fn (): array => static::voucherOptions())
                ->searchable()
                ->preload()
                ->required(),
            Select::make('fin_transaction_account_id')
                ->label(__('vouchers.fields.fin_transaction_account_id'))
                ->relationship('transactionAccount', 'name')
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                        ->where('fin_voucher_id', $get('fin_voucher_id')),
                )
                ->validationMessages(['unique' => __('vouchers.duplicate_account')]),
            TextInput::make('max_nominal')
                ->label(__('vouchers.fields.max_nominal'))
                ->numeric()
                ->minValue(0)
                ->maxValue(999999999999.99)
                ->step(0.01)
                ->required(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->filters([
                SelectFilter::make('fin_voucher_id')
                    ->label(__('vouchers.label'))
                    ->options(static fn (): array => static::voucherOptions())
                    ->searchable()
                    ->preload()
                    ->default(static fn (): ?int => FinVoucher::query()->orderBy('id')->value('id')),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->columns([
                TextColumn::make('transactionAccount.name')
                    ->label(__('vouchers.fields.fin_transaction_account_id'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('max_nominal')
                    ->label(__('vouchers.fields.max_nominal'))
                    ->alignEnd()
                    ->numeric(decimalPlaces: 2, decimalSeparator: ',', thousandsSeparator: '.'),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('vouchers.actions.edit'))->label(__('vouchers.actions.edit')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('vouchers.actions.delete'))->label(__('vouchers.actions.delete')),
            ]);
    }

    /** @return array<int, string> */
    private static function voucherOptions(): array
    {
        return FinVoucher::query()
            ->orderBy('id')
            ->get(['id', 'name', 'code'])
            ->pluck('display_label', 'id')
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVoucherRules::route('/'),
        ];
    }
}
