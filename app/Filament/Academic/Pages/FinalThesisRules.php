<?php

namespace App\Filament\Academic\Pages;

use App\Filament\Academic\Support\ThesisSettingsPage;

class FinalThesisRules extends ThesisSettingsPage
{
    protected const SECTION = 'rules';

    protected static ?string $slug = 'aturan-tahap-ta';

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;
}
