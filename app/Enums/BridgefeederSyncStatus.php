<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Sync status classification for BridgeFeeder staging and Feeder comparison records.
 */
enum BridgefeederSyncStatus: string implements HasColor, HasLabel
{
    case Synced = 'synced';
    case Ready = 'ready';
    case Invalid = 'invalid';
    case FeederOnly = 'feeder_only';

    public function getLabel(): string
    {
        return __('bridgefeeder.statuses.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Synced => 'success',
            self::Ready => 'warning',
            self::Invalid => 'danger',
            self::FeederOnly => 'info',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
