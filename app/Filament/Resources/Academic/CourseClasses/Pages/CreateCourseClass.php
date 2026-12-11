<?php

namespace App\Filament\Resources\Academic\CourseClasses\Pages;

use App\Filament\Resources\Academic\CourseClasses\CourseClassResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourseClass extends CreateRecord
{
    protected static string $resource = CourseClassResource::class;
}
