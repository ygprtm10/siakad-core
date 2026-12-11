<?php

namespace App\Filament\Resources\Academic\StudentActivities\Pages;

use App\Filament\Resources\Academic\StudentActivities\StudentActivityResource;
use Filament\Resources\Pages\ListRecords;

class ListStudentActivities extends ListRecords
{
    protected static string $resource = StudentActivityResource::class;
}
