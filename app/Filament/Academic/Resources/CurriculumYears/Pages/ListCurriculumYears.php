<?php

namespace App\Filament\Academic\Resources\CurriculumYears\Pages;

use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Tahun Kurikulum
 * (SEVIMA ms_thnkurikulum).
 */
class ListCurriculumYears extends ListRecords
{
    protected static string $resource = CurriculumYearResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.curriculum_years.title');
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('academic.curriculum_management.curriculum_years.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => CurriculumYearResource::canCreate())
                ->url(static fn (): string => CurriculumYearResource::getUrl('create')),
        ];
    }
}
