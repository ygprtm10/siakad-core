<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * 1st Record Sub-Navigation Tab (Biodata) for KmStudentResource.
 */
class ViewKmStudent extends ViewRecord
{
    protected static string $resource = KmStudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.students.tabs.biodata');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.view_heading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('kampus_berdampak.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => KmStudentResource::getUrl('index', panel: 'academic')),

            EditAction::make()
                ->label(__('kampus_berdampak.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => KmStudentResource::canEdit($this->record)),

            DeleteAction::make()
                ->label(__('kampus_berdampak.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->requiresConfirmation()
                ->modalHeading(__('kampus_berdampak.students.modals.delete_heading'))
                ->modalDescription(__('kampus_berdampak.students.modals.delete_description'))
                ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                ->visible(fn (): bool => KmStudentResource::canDelete($this->record)),
        ];
    }
}
