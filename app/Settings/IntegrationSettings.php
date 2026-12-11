<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Stores encrypted Midtrans payment gateway keys and Neo Feeder PDDikti connection settings.
 */
class IntegrationSettings extends Settings
{
    public string $midtrans_environment;

    public ?string $midtrans_merchant_id;

    public ?string $midtrans_client_key;

    public ?string $midtrans_server_key;

    public bool $feeder_sandbox_mode;

    public ?string $feeder_base_url;

    public ?string $feeder_username;

    public ?string $feeder_password;

    public bool $feeder_auto_sync_enabled;

    public int $feeder_batch_chunk_size;

    /**
     * Get the settings group identifier.
     */
    public static function group(): string
    {
        return 'integration';
    }

    /**
     * List properties that must be encrypted at rest in the database.
     *
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'midtrans_client_key',
            'midtrans_server_key',
            'feeder_password',
        ];
    }
}
