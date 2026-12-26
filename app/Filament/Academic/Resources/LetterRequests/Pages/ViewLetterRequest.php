<?php

namespace App\Filament\Academic\Resources\LetterRequests\Pages;

use App\Filament\Academic\Resources\LetterRequests\LetterRequestResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewLetterRequest extends ViewRecord
{
    protected static string $resource = LetterRequestResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.letter_requests.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')->label(__('academic.portal_details.back'))
                ->url(LetterRequestResource::getUrl('index', panel: 'academic')),
        ];
    }
}
