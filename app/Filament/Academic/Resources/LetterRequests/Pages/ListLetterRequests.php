<?php

namespace App\Filament\Academic\Resources\LetterRequests\Pages;

use App\Filament\Academic\Resources\LetterRequests\LetterRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Portal > Pengajuan Surat (Daftar Pengajuan Surat / list-pengajuansurat).
 */
class ListLetterRequests extends ListRecords
{
    protected static string $resource = LetterRequestResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.letter_requests.titles.list');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.letter_requests.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),
        ];
    }
}
