<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;

final class SwitchModuleAction
{
    public static function make(): Action
    {
        return Action::make('switchModule')
            ->label(static fn (): string => __('gate.launcher.switch_module'))
            ->icon('heroicon-o-squares-2x2')
            ->url(static fn (): string => url('/gate'));
    }
}
