<?php

namespace App\Services\Gate;

use App\Mail\SystemSettingTestMail;
use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Models\Gate\SystemSetting;
use App\Settings\CampusSettings;
use App\Settings\FinanceSettings;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Testing\Fakes\MailFake;
use InvalidArgumentException;
use Throwable;

/**
 * Cached service for reading, writing, syncing, and testing application settings in system_settings.
 */
class SystemSettingService
{
    private const CACHE_PREFIX = 'system_settings.entry.';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Retrieve a setting value by key with caching and transparent decryption for encrypted keys.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if (! Schema::hasTable('system_settings')) {
            return $default;
        }

        /** @var array{found: bool, value: ?string, is_encrypted: bool, input_type: string}|null $entry */
        $entry = Cache::remember(
            $this->cacheKey($key),
            self::CACHE_TTL_SECONDS,
            static function () use ($key): array {
                $record = SystemSetting::query()->where('key', $key)->first();

                if (! $record instanceof SystemSetting) {
                    return [
                        'found' => false,
                        'value' => null,
                        'is_encrypted' => false,
                        'input_type' => SystemSetting::INPUT_TEXT,
                    ];
                }

                return [
                    'found' => true,
                    'value' => $record->value !== null ? (string) $record->value : null,
                    'is_encrypted' => (bool) $record->is_encrypted,
                    'input_type' => (string) $record->input_type,
                ];
            },
        );

        if (! is_array($entry) || ! ($entry['found'] ?? false)) {
            return $default;
        }

        $raw = $entry['value'] ?? null;

        if ($raw === null || $raw === '') {
            return $default;
        }

        if (($entry['is_encrypted'] ?? false) === true) {
            try {
                return Crypt::decryptString((string) $raw);
            } catch (Throwable) {
                return $default;
            }
        }

        return $raw;
    }

    /**
     * Persist a setting value by key, transparently encrypting secrets, invalidating cache,
     * and keeping bridged Spatie settings groups synchronized.
     */
    public function set(string $key, mixed $value): SystemSetting
    {
        $record = SystemSetting::query()->where('key', $key)->first();

        if (! $record instanceof SystemSetting) {
            throw new InvalidArgumentException(sprintf('System setting [%s] does not exist.', $key));
        }

        $normalized = $this->normalizeValueForStorage($record, $value);

        if ($record->is_encrypted) {
            $record->value = filled($normalized)
                ? Crypt::encryptString((string) $normalized)
                : null;
        } else {
            $record->value = $normalized;
        }

        $record->save();

        $this->forget($key);
        $this->mirrorToLegacySettings($key, $normalized);

        return $record->refresh();
    }

    /**
     * Clear the cached value for a single setting key.
     */
    public function forget(string $key): void
    {
        Cache::forget($this->cacheKey($key));
    }

    /**
     * Clear cached values for all known system_settings keys.
     */
    public function forgetAll(): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        SystemSetting::query()
            ->pluck('key')
            ->each(fn (string $key): bool => Cache::forget($this->cacheKey($key)));
    }

    /**
     * Migrate/sync any existing CampusSettings, IntegrationSettings, and FinanceSettings values
     * into system_settings (university & plugin groups) and bridgefeeder_connections.
     */
    public function syncFromLegacySettings(): void
    {
        if (! Schema::hasTable('system_settings') || ! Schema::hasTable('settings')) {
            return;
        }

        try {
            $campus = app(CampusSettings::class);

            $this->fillSettingIfBlank('university_name', $campus->institution_name);
            $this->fillSettingIfBlank('university_address', $campus->address);
            $this->fillSettingIfBlank('university_email', $campus->email);
            $this->fillSettingIfBlank('university_logo', $campus->logo_path);
        } catch (Throwable) {
            // Skip campus sync if Spatie settings have not been migrated yet.
        }

        try {
            $integration = app(IntegrationSettings::class);

            $this->fillSettingIfBlank('midtrans_merchant_id', $integration->midtrans_merchant_id);
            $this->fillSettingIfBlank('midtrans_client_key', $integration->midtrans_client_key);
            $this->fillSettingIfBlank('midtrans_server_key', $integration->midtrans_server_key);

            $isProduction = $integration->midtrans_environment === 'production' ? '1' : '0';
            $this->fillSettingIfBlank('midtrans_is_production', $isProduction);

            $this->syncFeederSettingsToBridgefeederConnections($integration);
        } catch (Throwable) {
            // Skip integration sync if Spatie settings have not been migrated yet.
        }

        try {
            $finance = app(FinanceSettings::class);

            $this->fillSettingIfBlank('midtrans_pass_on_fee', $finance->pass_on_fee ? '1' : '0');
        } catch (Throwable) {
            // Skip finance sync if Spatie settings have not been migrated yet.
        }
    }

    /**
     * Send an SMTP verification email using the saved email_* settings in system_settings.
     */
    public function sendTestEmail(string $recipientEmail, string $subject): void
    {
        $host = (string) ($this->get('email_host') ?? config('mail.mailers.smtp.host', '127.0.0.1'));
        $port = (int) ($this->get('email_port') ?? config('mail.mailers.smtp.port', 587));
        $secure = strtolower((string) ($this->get('email_secure') ?? 'tls'));
        $username = $this->get('email_username');
        $password = $this->get('email_password');
        $institutionName = (string) ($this->get('university_name') ?? config('app.name', 'SIAKAD Core'));
        $fromAddress = (string) ($username ?: $this->get('university_email') ?: config('mail.from.address', 'noreply@siakad.test'));

        $scheme = match ($secure) {
            'ssl', 'smtps' => 'smtps',
            default => 'smtp',
        };

        config([
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.username' => $username,
            'mail.mailers.smtp.password' => $password,
            'mail.from.address' => $fromAddress,
            'mail.from.name' => $institutionName,
        ]);

        if (! Mail::getFacadeRoot() instanceof MailFake) {
            Mail::purge('smtp');
        }

        $mailable = new SystemSettingTestMail(
            customSubject: $subject,
            institutionName: $institutionName,
            smtpHost: $host,
            smtpPort: (string) $port,
            smtpSecurity: strtoupper($secure),
            sentAtLabel: now()->format('d M Y, H:i:s'),
        );

        Mail::mailer('smtp')
            ->to($recipientEmail)
            ->send($mailable);
    }

    /**
     * Build the cache key for a given setting identifier.
     */
    private function cacheKey(string $key): string
    {
        return self::CACHE_PREFIX.$key;
    }

    /**
     * Normalize incoming PHP values into canonical string/null representation per input_type.
     */
    private function normalizeValueForStorage(SystemSetting $record, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($record->input_type === SystemSetting::INPUT_BOOLEAN) {
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }

            $normalized = strtolower(trim((string) $value));

            return in_array($normalized, ['1', 'true', 'yes', 'ya'], true) ? '1' : '0';
        }

        $stringValue = (string) $value;

        if ($record->input_type === SystemSetting::INPUT_RICH_TEXT) {
            return trim($stringValue) === '' ? null : $stringValue;
        }

        $trimmed = trim($stringValue);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Populate an existing system_settings record only when its current stored value is empty.
     */
    private function fillSettingIfBlank(string $key, ?string $value): void
    {
        if (blank($value)) {
            return;
        }

        $record = SystemSetting::query()->where('key', $key)->first();

        if (! $record instanceof SystemSetting || filled($record->value)) {
            return;
        }

        $record->value = $record->is_encrypted
            ? Crypt::encryptString($value)
            : $value;
        $record->save();

        $this->forget($key);
    }

    /**
     * Mirror legacy IntegrationSettings Neo Feeder credentials into bridgefeeder_connections.
     */
    private function syncFeederSettingsToBridgefeederConnections(IntegrationSettings $integration): void
    {
        if (! Schema::hasTable('bridgefeeder_connections')) {
            return;
        }

        if (blank($integration->feeder_base_url) && blank($integration->feeder_username) && blank($integration->feeder_password)) {
            return;
        }

        $connection = BridgefeederConnection::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (! $connection instanceof BridgefeederConnection) {
            $connection = new BridgefeederConnection([
                'name' => 'Neo Feeder PDDikti',
                'endpoint_url' => (string) ($integration->feeder_base_url ?: 'http://localhost:3003/ws/sandbox2.php'),
                'username' => (string) ($integration->feeder_username ?: 'feeder_operator'),
                'mode' => $integration->feeder_sandbox_mode ? 'sandbox' : 'live',
                'cascade_delete_class' => true,
                'is_active' => true,
            ]);

            if (filled($integration->feeder_password)) {
                $connection->setPlainPassword($integration->feeder_password);
            }

            $connection->save();

            return;
        }

        $dirty = false;

        if (filled($integration->feeder_base_url) && blank($connection->endpoint_url)) {
            $connection->endpoint_url = $integration->feeder_base_url;
            $dirty = true;
        }

        if (filled($integration->feeder_username) && blank($connection->username)) {
            $connection->username = $integration->feeder_username;
            $dirty = true;
        }

        if (filled($integration->feeder_password) && blank($connection->encrypted_password)) {
            $connection->setPlainPassword($integration->feeder_password);
            $dirty = true;
        }

        if ($dirty) {
            $connection->save();
        }
    }

    /**
     * Mirror overlapping university and Midtrans settings back to Spatie settings classes
     * so existing PDF, Mailer, Storefront, WorkUnit, and MidtransSnap services stay in sync.
     */
    private function mirrorToLegacySettings(string $key, ?string $plainValue): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        try {
            if (in_array($key, ['university_name', 'university_address', 'university_email', 'university_logo'], true)) {
                $campus = app(CampusSettings::class);

                match ($key) {
                    'university_name' => $campus->institution_name = (string) ($plainValue ?: $campus->institution_name),
                    'university_address' => $campus->address = $plainValue,
                    'university_email' => $campus->email = $plainValue,
                    'university_logo' => $campus->logo_path = $plainValue,
                };

                $campus->save();

                return;
            }

            if (in_array($key, ['midtrans_merchant_id', 'midtrans_client_key', 'midtrans_server_key', 'midtrans_is_production'], true)) {
                $integration = app(IntegrationSettings::class);

                match ($key) {
                    'midtrans_merchant_id' => $integration->midtrans_merchant_id = $plainValue,
                    'midtrans_client_key' => $integration->midtrans_client_key = $plainValue,
                    'midtrans_server_key' => $integration->midtrans_server_key = $plainValue,
                    'midtrans_is_production' => $integration->midtrans_environment = $plainValue === '1' ? 'production' : 'sandbox',
                };

                $integration->save();

                return;
            }

            if ($key === 'midtrans_pass_on_fee') {
                $finance = app(FinanceSettings::class);
                $finance->pass_on_fee = $plainValue === '1';
                $finance->save();
            }
        } catch (Throwable) {
            // Legacy Spatie settings table/group may be absent in isolated unit tests.
        }
    }
}
