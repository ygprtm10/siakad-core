<?php

namespace App\Filament\Academic\Widgets;

use App\Services\Academic\AnnouncementFeedService;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class AnnouncementFeed extends Widget
{
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.shared.announcement-feed';

    protected function getViewData(): array
    {
        return [
            'items' => app(AnnouncementFeedService::class)->latest(auth()->user(), Filament::getCurrentPanel()->getId()),
            'labels' => __('academic.portal_details'),
        ];
    }
}
