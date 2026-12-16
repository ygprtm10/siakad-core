<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit student academic profile and all 5 biodata tabs.
 */
class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    public function getTitle(): string
    {
        return __('academic.students.edit_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->label(__('academic.students.actions.delete')),
        ];
    }
}
