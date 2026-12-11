<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * Seed default integration settings with encrypted credential fields.
     */
    public function up(): void
    {
        $this->migrator->add('integration.midtrans_environment', 'sandbox');
        $this->migrator->add('integration.midtrans_merchant_id', null);
        $this->migrator->addEncrypted('integration.midtrans_client_key', null);
        $this->migrator->addEncrypted('integration.midtrans_server_key', null);
        $this->migrator->add('integration.feeder_sandbox_mode', true);
        $this->migrator->add('integration.feeder_base_url', 'http://localhost:3003/ws/sandbox2.php');
        $this->migrator->add('integration.feeder_username', null);
        $this->migrator->addEncrypted('integration.feeder_password', null);
        $this->migrator->add('integration.feeder_auto_sync_enabled', false);
        $this->migrator->add('integration.feeder_batch_chunk_size', 50);
    }
};
