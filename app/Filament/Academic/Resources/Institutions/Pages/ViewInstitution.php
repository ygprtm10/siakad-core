<?php

namespace App\Filament\Academic\Resources\Institutions\Pages;

use App\Filament\Academic\Resources\Institutions\InstitutionResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page ("Detail Instansi") for a partner institution record.
 */
class ViewInstitution extends ViewRecord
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
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
