<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers;

use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages\CreateVoucher;
use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages\EditVoucher;
use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages\ListVouchers;
use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages\ViewVoucher;
use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Schemas\VoucherForm;
use App\Filament\Finance\Clusters\VoucherReferenceCluster;
use App\Models\Finance\FinVoucher;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VoucherResource extends Resource
{
    protected static ?string $model = FinVoucher::class;

    protected static ?string $cluster = VoucherReferenceCluster::class;

    protected static ?string $slug = 'list-voucher';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('vouchers.label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function form(Schema $schema): Schema
    {
        return VoucherForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('vouchers.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('vouchers.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('startPeriod.name')
                    ->label(__('vouchers.fields.start_period_id')),
                TextColumn::make('endPeriod.name')
                    ->label(__('vouchers.fields.end_period_id')),
                TextColumn::make('expired_at')
                    ->label(__('vouchers.fields.expired_at'))
                    ->date('d M Y'),
                TextColumn::make('nominal_amount')
                    ->label(__('vouchers.fields.nominal_amount'))
                    ->alignEnd()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: '.'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info'),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('vouchers.actions.delete'))->label(__('vouchers.actions.delete')),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()->label(__('vouchers.actions.delete')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVouchers::route('/'),
            'create' => CreateVoucher::route('/create'),
            'view' => ViewVoucher::route('/{record}'),
            'edit' => EditVoucher::route('/{record}/edit'),
        ];
    }
}
