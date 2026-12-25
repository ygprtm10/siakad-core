<?php

namespace App\Filament\Academic\Resources\GradeConversions\Pages;

use App\Filament\Academic\Resources\GradeConversions\GradeConversionListResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Administrasi > Konversi Nilai (list-ekivnilai).
 */
class ListGradeConversions extends ListRecords
{
    protected static string $resource = GradeConversionListResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.grade_conversion.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.grade_conversion.subheading');
    }
}
