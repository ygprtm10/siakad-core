<?php

namespace App\Filament\Academic\Pages;

use App\Filament\Academic\Support\ThesisSettingsPage;

class FinalThesisElements extends ThesisSettingsPage
{
    protected const SECTION = 'elements';

    protected static ?string $slug = 'unsur-nilai-ta';

    protected static ?int $navigationSort = 4;

    protected static bool $shouldRegisterNavigation = false;
}
