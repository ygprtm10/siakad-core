<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Add public PMB storefront hero copy, brochure URL, and WhatsApp support settings.
     */
    public function up(): void
    {
        $this->migrator->add(
            'campus.pmb_hero_headline',
            'Shape Your Future with Accredited Higher Education',
        );
        $this->migrator->add(
            'campus.pmb_hero_subheadline',
            'Explore our undergraduate and postgraduate study programs, transparent registration tracks, and complete your online admission in minutes.',
        );
        $this->migrator->add(
            'campus.pmb_brochure_url',
            'https://siakad.test/brochure/pmb-2026-2027.pdf',
        );
        $this->migrator->add(
            'campus.pmb_whatsapp_number',
            '6281200008899',
        );
    }

    /**
     * Reverse the settings migration.
     */
    public function down(): void
    {
        $this->migrator->deleteIfExists('campus.pmb_hero_headline');
        $this->migrator->deleteIfExists('campus.pmb_hero_subheadline');
        $this->migrator->deleteIfExists('campus.pmb_brochure_url');
        $this->migrator->deleteIfExists('campus.pmb_whatsapp_number');
    }
};
