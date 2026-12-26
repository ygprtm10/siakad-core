<?php

namespace App\Filament\Academic\Pages;

use App\Filament\Academic\Support\ThesisSettingsPage;

class FinalThesisStages extends ThesisSettingsPage
{
    protected const SECTION = 'stages';

    protected static ?string $slug = 'tahap-ta';

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;
}
