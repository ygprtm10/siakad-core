<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Edit student academic profile and all 5 horizontal biodata tabs alongside left sub-navigation.
 */
class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.biodata');
    }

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
