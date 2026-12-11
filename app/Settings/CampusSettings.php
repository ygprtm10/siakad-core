<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Stores campus identity, letterhead, and signatory metadata.
 */
class CampusSettings extends Settings
{
    public string $institution_name;

    public string $institution_code;

    public ?string $foundation_name;

    public ?string $address;

    public ?string $phone;

    public ?string $email;

    public ?string $website;

    public ?string $logo_path;

    public ?string $letterhead_title;

    public ?string $letterhead_subtitle;

    public ?string $signatory_name;

    public ?string $signatory_title;

    public ?string $signatory_id_number;

    public string $default_locale;

    public ?string $pmb_hero_headline;

    public ?string $pmb_hero_subheadline;

    public ?string $pmb_brochure_url;

    public ?string $pmb_whatsapp_number;

    /**
     * Get the settings group identifier.
     */
    public static function group(): string
    {
        return 'campus';
    }
}
