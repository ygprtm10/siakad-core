<?php

namespace App\Filament\Academic\Resources\StudentHolds\Pages;

use App\Filament\Academic\Resources\StudentHolds\StudentHoldResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Administrasi > Cekal (set-cekal).
 */
class ListStudentHolds extends ListRecords
{
    protected static string $resource = StudentHoldResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.student_hold.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.student_hold.subheading');
    }
}
