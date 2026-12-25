<?php

namespace App\Filament\Academic\Resources\CurriculumYears\Pages;

use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Tahun Kurikulum.
 */
class CreateCurriculumYear extends CreateRecord
{
    protected static string $resource = CurriculumYearResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.curriculum_years.titles.create');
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
            Action::make('backToList')
                ->label(__('academic.curriculum_management.curriculum_years.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => CurriculumYearResource::getUrl('index')),

            Action::make('save')
                ->label(__('academic.curriculum_management.curriculum_years.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('create'),

            Action::make('cancel')
                ->label(__('academic.curriculum_management.curriculum_years.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(static fn (): string => CurriculumYearResource::getUrl('index')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return CurriculumYearResource::getUrl('view', ['record' => $this->record]);
    }
}
