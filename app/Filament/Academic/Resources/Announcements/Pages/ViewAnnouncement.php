<?php

namespace App\Filament\Academic\Resources\Announcements\Pages;

use App\Filament\Academic\Resources\Announcements\AnnouncementResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Read-only Detail Pengumuman page for SIM Akademik Portal > Pengumuman
 * displaying the optional banner preview, rich-text body, PDF download, status flags,
 * and configured recipient roles.
 */
class ViewAnnouncement extends ViewRecord
{
    protected static string $resource = AnnouncementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.announcements.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.announcements.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => AnnouncementResource::getUrl('index')),
            Action::make('createNew')
                ->label(__('academic.announcements.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => AnnouncementResource::canCreate())
                ->url(static fn (): string => AnnouncementResource::getUrl('create')),
            Action::make('edit')
                ->label(__('academic.announcements.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => AnnouncementResource::canEdit($this->record))
                ->url(fn (): string => AnnouncementResource::getUrl('edit', ['record' => $this->record])),
            DeleteAction::make()
                ->label(__('academic.announcements.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->successRedirectUrl(static fn (): string => AnnouncementResource::getUrl('index')),
        ];
    }
}
