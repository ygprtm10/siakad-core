<?php

namespace App\Filament\Resources\Finance\Payments\Pages;

use App\Filament\Resources\Finance\Payments\PaymentResource;
use Filament\Resources\Pages\ListRecords;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;
}
