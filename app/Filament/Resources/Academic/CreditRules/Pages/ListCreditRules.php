<?php

namespace App\Filament\Resources\Academic\CreditRules\Pages;

use App\Filament\Resources\Academic\CreditRules\CreditRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCreditRules extends ListRecords
{
    protected static string $resource = CreditRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
