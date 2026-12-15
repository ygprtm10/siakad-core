<?php

namespace App\Models\Gate;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Audit record capturing external integration and system transaction payloads,
 * responses, execution durations, and success statuses.
 */
class AdminTransactionLog extends Model
{
    protected $table = 'admin_transaction_logs';

    /**
     * Canonical transaction type identifiers.
     *
     * @var list<string>
     */
    public const DEFAULT_TRANSACTION_TYPES = [
        'INTEGRATOR',
        'BRIDGEFEEDER',
        'MIDTRANS',
        'SYSTEM',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_type',
        'transaction_code',
        'ip_address',
        'request_payload',
        'response_payload',
        'is_success',
        'execution_time_seconds',
        'executed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_success' => 'boolean',
            'execution_time_seconds' => 'decimal:4',
            'executed_at' => 'datetime',
        ];
    }

    /**
     * Record a system or integration transaction log entry with normalized JSON/text payloads.
     *
     * @param  array<mixed>|string|null  $requestPayload
     * @param  array<mixed>|string|null  $responsePayload
     */
    public static function record(
        string $transactionType,
        string $transactionCode,
        array|string|null $requestPayload = null,
        array|string|null $responsePayload = null,
        bool $isSuccess = true,
        float $executionTimeSeconds = 0.0,
        ?string $ipAddress = null,
        ?CarbonInterface $executedAt = null,
    ): self {
        $resolvedIp = $ipAddress ?? request()?->ip();
        $normalizedDuration = min(9999.9999, max(0.0, round($executionTimeSeconds, 4)));

        return static::query()->create([
            'transaction_type' => Str::limit(strtoupper(trim($transactionType)), 60, ''),
            'transaction_code' => Str::limit(trim($transactionCode), 120, ''),
            'ip_address' => filled($resolvedIp) ? Str::limit((string) $resolvedIp, 45, '') : null,
            'request_payload' => self::serializePayload($requestPayload),
            'response_payload' => self::serializePayload($responsePayload),
            'is_success' => $isSuccess,
            'execution_time_seconds' => $normalizedDuration,
            'executed_at' => $executedAt ?? now(),
        ]);
    }

    /**
     * Format a stored JSON or plain-text payload for human-readable display inside modals.
     */
    public static function formatPayloadForDisplay(?string $payload): string
    {
        if (! filled($payload)) {
            return '-';
        }

        $trimmed = trim((string) $payload);
        $decoded = json_decode($trimmed, true);

        if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
            $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if (is_string($pretty)) {
                return $pretty;
            }
        }

        return $trimmed;
    }

    /**
     * Normalize array or scalar payload input into a persistable UTF-8 string.
     *
     * @param  array<mixed>|string|null  $payload
     */
    private static function serializePayload(array|string|null $payload): ?string
    {
        if ($payload === null) {
            return null;
        }

        if (is_array($payload)) {
            $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return is_string($encoded) ? $encoded : null;
        }

        $trimmed = trim($payload);

        return $trimmed !== '' ? $trimmed : null;
    }
}
