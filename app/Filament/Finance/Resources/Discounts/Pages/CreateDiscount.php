<?php

namespace App\Filament\Finance\Resources\Discounts\Pages;

use App\Filament\Finance\Resources\Discounts\DiscountResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create a discount and its account rules.
 */
class CreateDiscount extends CreateRecord
{
    use HasDiscountDetails;

    protected static string $resource = DiscountResource::class;
}
