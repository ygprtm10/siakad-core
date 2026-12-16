<?php

namespace App\Filament\Academic\Resources\Institutions\Pages;

use App\Filament\Academic\Resources\Institutions\InstitutionResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page ("Detail Instansi") for a partner institution record.
 */
class EditInstitution extends EditRecord
{
    protected static string $resource = InstitutionResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.institutions.sub_navigation.detail');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.institutions.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
