<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Seed default campus profile settings.
     */
    public function up(): void
    {
        $this->migrator->add('campus.institution_name', 'SIAKAD Core University');
        $this->migrator->add('campus.institution_code', '001001');
        $this->migrator->add('campus.foundation_name', 'SIAKAD Education Foundation');
        $this->migrator->add('campus.address', null);
        $this->migrator->add('campus.phone', null);
        $this->migrator->add('campus.email', 'info@siakad.test');
        $this->migrator->add('campus.website', null);
        $this->migrator->add('campus.logo_path', null);
        $this->migrator->add('campus.letterhead_title', 'SIAKAD Core University');
        $this->migrator->add('campus.letterhead_subtitle', null);
        $this->migrator->add('campus.signatory_name', null);
        $this->migrator->add('campus.signatory_title', 'Rector');
        $this->migrator->add('campus.signatory_id_number', null);
        $this->migrator->add('campus.default_locale', 'id');
    }
};
