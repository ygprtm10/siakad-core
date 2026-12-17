<?php

namespace App\Filament\Finance\Resources\Discounts\Pages;

use App\Filament\Finance\Resources\Discounts\DiscountResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit a discount and its account rules.
 */
class EditDiscount extends EditRecord
{
    use HasDiscountDetails;

    protected static string $resource = DiscountResource::class;
}
