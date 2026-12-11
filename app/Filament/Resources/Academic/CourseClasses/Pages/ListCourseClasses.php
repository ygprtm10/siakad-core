<?php

namespace App\Filament\Resources\Academic\CourseClasses\Pages;

use App\Filament\Resources\Academic\CourseClasses\CourseClassResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCourseClasses extends ListRecords
{
    protected static string $resource = CourseClassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
