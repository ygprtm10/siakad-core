<?php

namespace App\Filament\Academic\Pages;

use App\Filament\Academic\Support\ThesisSettingsPage;

class ThesisRequirements extends ThesisSettingsPage
{
    protected const SECTION = 'requirements';

    protected static ?string $slug = 'referensi-syarat-ta';

    protected static ?int $navigationSort = 5;

    protected static bool $shouldRegisterNavigation = false;
}
