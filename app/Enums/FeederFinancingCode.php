<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Neo Feeder PDDikti financing category codes (id_pembiayaan).
 */
enum FeederFinancingCode: string implements HasColor, HasLabel
{
    case SelfFunded = '1';
    case PartialScholarship = '2';
    case FullScholarship = '3';

    /**
     * Get the localized label for this financing code.
     */
    public function getLabel(): string
    {
        return __('finance.financing_codes.'.$this->value);
    }

    /**
     * Get the badge color for this financing code.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::SelfFunded => 'gray',
            self::PartialScholarship => 'info',
            self::FullScholarship => 'success',
        };
    }

    /**
     * Get key-value select options for Filament forms and filters.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::SelfFunded->value => self::SelfFunded->getLabel(),
            self::PartialScholarship->value => self::PartialScholarship->getLabel(),
            self::FullScholarship->value => self::FullScholarship->getLabel(),
        ];
    }
}
