<?php

namespace App\Filament\Resources\Academic\CreditRules\Pages;

use App\Filament\Resources\Academic\CreditRules\CreditRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCreditRule extends EditRecord
{
    protected static string $resource = CreditRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
