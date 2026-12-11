<?php

namespace App\Filament\Resources\Academic\Students\Pages;

use App\Filament\Resources\Academic\Students\StudentResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit student academic profile (advisor assignment, curriculum, status, and biodata).
 */
class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;
}
