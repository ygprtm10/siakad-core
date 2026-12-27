<?php

namespace App\Filament\Academic\Resources\ShortSemesterConfigs\Pages;

use App\Filament\Academic\Resources\ShortSemesterConfigs\ShortSemesterConfigResource;
use App\Services\Academic\ShortSemesterConfigService;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Semester Pendek > Konfigurasi Semester Pendek
 * (slug: list-settingsemesterpendek).
 */
class ListShortSemesterConfigs extends ListRecords
{
    protected static string $resource = ShortSemesterConfigResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.list_title');
    }

    public function mount(): void
    {
        app(ShortSemesterConfigService::class)->ensureConfigsExistForAllStudyPrograms();

        parent::mount();
    }
}
