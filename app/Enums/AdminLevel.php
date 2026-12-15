<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Defines SEVIMA-aligned administrative privilege tiers assigned to system roles.
 */
enum AdminLevel: string implements HasLabel
{
    case NonAdmin = 'non_admin';
    case UserAdmin = 'user_admin';
    case AppAdmin = 'app_admin';
    case EdlinkAdmin = 'edlink_admin';
    case CareerAdmin = 'career_admin';

    /**
     * Get the localized display label for this administrative level.
     */
    public function getLabel(): string
    {
        return __('gate.roles_management.admin_levels.'.$this->value);
    }

    /**
     * Get select dropdown options mapping enum values to localized labels.
     *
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
