<?php

namespace App\Filament\Academic\Resources\CurriculumYears\Pages;

use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use App\Models\Reference\RefCurriculumYear;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Tahun Kurikulum.
 */
class EditCurriculumYear extends EditRecord
{
    protected static string $resource = CurriculumYearResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.curriculum_years.titles.detail');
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
                ->action('save'),

            Action::make('cancel')
                ->label(__('academic.curriculum_management.curriculum_years.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => CurriculumYearResource::getUrl('view', ['record' => $this->record])),

            Action::make('delete')
                ->label(__('academic.curriculum_management.curriculum_years.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.curriculum_management.curriculum_years.modals.delete_heading'))
                ->modalDescription(__('academic.curriculum_management.curriculum_years.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.curriculum_management.curriculum_years.actions.delete'))
                ->visible(fn (): bool => CurriculumYearResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var RefCurriculumYear $record */
                    $record = $this->record;

                    if (CurriculumYearResource::handleSingleDelete($record)) {
                        $this->redirect(CurriculumYearResource::getUrl('index'));
                    }
                }),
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
