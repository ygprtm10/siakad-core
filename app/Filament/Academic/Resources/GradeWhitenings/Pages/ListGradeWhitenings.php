<?php

namespace App\Filament\Academic\Resources\GradeWhitenings\Pages;

use App\Filament\Academic\Resources\GradeWhitenings\GradeWhiteningResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Kelas > Pemutihan Nilai
 * (set-pemutihannilai). Selection-based actions (Set Nilai & Set Nilai Komponen)
 * are registered as native BulkActions inside GradeWhiteningResource::table()
 * toolbarActions() rather than page header actions.
 */
class ListGradeWhitenings extends ListRecords
{
    protected static string $resource = GradeWhiteningResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.grade_whitening.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.grade_whitening.subheading');
    }

    /**
     * Header actions intentionally empty; row-selection BulkActions live inside table toolbarActions().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
