<?php

namespace App\Filament\Resources\Academic\Students\Pages;

use App\Filament\Resources\Academic\Students\StudentResource;
use Filament\Resources\Pages\ListRecords;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;
}
