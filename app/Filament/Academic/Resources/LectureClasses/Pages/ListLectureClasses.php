<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah (SEVIMA list_kelas).
 *
 * TODO (Deferred): Header "Aksi" and "Cetak" dropdown actions are intentionally deferred.
 */
class ListLectureClasses extends ListRecords
{
    protected static string $resource = LectureClassResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.lecture_classes.title');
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
                ->label(__('academic.class_data.lecture_classes.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => LectureClassResource::canCreate())
                ->url(static fn (): string => LectureClassResource::getUrl('create')),
        ];
    }
}
