<?php

namespace App\Filament\Academic\Resources\CurriculumYears\Pages;

use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use App\Models\Reference\RefCurriculumYear;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail View page for SIM Akademik Perkuliahan > Manajemen Kurikulum > Tahun Kurikulum.
 */
class ViewCurriculumYear extends ViewRecord
{
    protected static string $resource = CurriculumYearResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.curriculum_years.sub_navigation.curriculum_year');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.curriculum_years.titles.detail');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.curriculum_years.sub_navigation.curriculum_year');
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

            Action::make('edit')
                ->label(__('academic.curriculum_management.curriculum_years.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => CurriculumYearResource::canEdit($this->record))
                ->url(fn (): string => CurriculumYearResource::getUrl('edit', ['record' => $this->record])),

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
}
