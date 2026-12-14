<?php

namespace App\Models\BridgeFeeder;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Neo Feeder PDDikti connection configuration for the BridgeFeeder panel.
 */
class BridgefeederConnection extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'bridgefeeder_connections';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'endpoint_url',
        'username',
        'encrypted_password',
        'mode',
        'cascade_delete_class',
        'last_tested_at',
        'last_latency_ms',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cascade_delete_class' => 'boolean',
            'last_tested_at' => 'datetime',
            'last_latency_ms' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Encrypt and store a plain-text Neo Feeder password.
     */
    public function setPlainPassword(?string $plainPassword): void
    {
        if (blank($plainPassword)) {
            return;
        }

        $this->encrypted_password = Crypt::encryptString($plainPassword);
    }

    /**
     * Decrypt the stored Neo Feeder password, returning null if empty or unreadable.
     */
    public function getPlainPassword(): ?string
    {
        if (blank($this->encrypted_password)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $this->encrypted_password);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Resolve the active BridgeFeeder connection or create a default sandbox record.
     */
    public static function resolveActive(): self
    {
        $connection = self::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($connection !== null) {
            return $connection;
        }

        return self::query()->create([
            'name' => 'Neo Feeder PDDikti',
            'endpoint_url' => 'http://localhost:3003/ws/sandbox2.php',
            'username' => 'feeder_operator',
            'encrypted_password' => Crypt::encryptString('sandbox-secret'),
            'mode' => 'sandbox',
            'cascade_delete_class' => true,
            'is_active' => true,
        ]);
    }
}
