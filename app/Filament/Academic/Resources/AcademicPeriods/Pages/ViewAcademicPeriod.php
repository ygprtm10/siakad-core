<?php

namespace App\Filament\Academic\Resources\AcademicPeriods\Pages;

use App\Filament\Academic\Resources\AcademicPeriods\AcademicPeriodResource;
use App\Models\Reference\AcademicPeriod;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Read-only detail view page for an academic period and its study program lecture date overrides.
 */
class ViewAcademicPeriod extends ViewRecord
{
    protected static string $resource = AcademicPeriodResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.academic_periods.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.academic_periods.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => AcademicPeriodResource::getUrl('index')),
            Action::make('createNew')
                ->label(__('academic.academic_periods.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => AcademicPeriodResource::canCreate())
                ->url(static fn (): string => AcademicPeriodResource::getUrl('create')),
            Action::make('edit')
                ->label(__('academic.academic_periods.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => AcademicPeriodResource::canEdit($this->record))
                ->url(fn (): string => AcademicPeriodResource::getUrl('edit', ['record' => $this->record])),
            Action::make('delete')
                ->label(__('academic.academic_periods.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->visible(fn (): bool => AcademicPeriodResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var AcademicPeriod $record */
                    $record = $this->record;

                    if (AcademicPeriodResource::handleSingleDelete($record)) {
                        $this->redirect(AcademicPeriodResource::getUrl('index'));
                    }
                }),
        ];
    }
}
