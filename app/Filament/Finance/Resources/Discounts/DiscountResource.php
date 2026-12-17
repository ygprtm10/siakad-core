<?php

namespace App\Filament\Finance\Resources\Discounts;

use App\Filament\Finance\Resources\Discounts\Pages\CreateDiscount;
use App\Filament\Finance\Resources\Discounts\Pages\EditDiscount;
use App\Filament\Finance\Resources\Discounts\Pages\ListDiscounts;
use App\Filament\Finance\Resources\Discounts\Schemas\DiscountForm;
use App\Filament\Finance\Resources\Discounts\Tables\DiscountsTable;
use App\Models\Finance\FinDiscount;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/**
 * Finance reference for discounts and scholarships.
 */
class DiscountResource extends Resource
{
    protected static ?string $model = FinDiscount::class;

    protected static ?string $slug = 'ms-potongan';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string
    {
        return __('finance.navigation.reference');
    }

    public static function getModelLabel(): string
    {
        return __('discounts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('discounts.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return DiscountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DiscountsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiscounts::route('/'),
            'create' => CreateDiscount::route('/data-potongan'),
            'edit' => EditDiscount::route('/data-potongan/{record}'),
        ];
    }
}
