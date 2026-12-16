<?php

namespace App\Filament\Academic\Resources\LearningSystems\Pages;

use App\Filament\Academic\Resources\LearningSystems\LearningSystemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for master learning systems (Sistem Kuliah).
 */
class ManageLearningSystems extends ManageRecords
{
    protected static string $resource = LearningSystemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
