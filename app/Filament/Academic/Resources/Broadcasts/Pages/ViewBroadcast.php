<?php

namespace App\Filament\Academic\Resources\Broadcasts\Pages;

use App\Filament\Academic\Resources\Broadcasts\BroadcastResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewBroadcast extends ViewRecord
{
    protected static string $resource = BroadcastResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.broadcasts.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')->label(__('academic.portal_details.back'))
                ->url(BroadcastResource::getUrl('index', panel: 'academic')),
        ];
    }
}
