<?php

namespace App\Services\Feeder;

use App\Exceptions\FeederException;
use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Services\Feeder\Mappers\FeederProtocolMapper;
use App\Settings\IntegrationSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Direct HTTP JSON client for Neo Feeder PDDikti Web Service (sandbox2.php / live2.php) with token caching.
 */
class NeoFeederClient
{
    private const TOKEN_TTL_SECONDS = 3300;

    private const REQUEST_TIMEOUT_SECONDS = 30;

    public function __construct(
        private readonly IntegrationSettings $settings,
        private readonly FeederProtocolMapper $protocolMapper,
        private readonly FeederErrorTranslator $errorTranslator,
    ) {}

    /**
     * Resolve the configured Neo Feeder endpoint URL respecting the sandbox/live toggle.
     */
    public function resolveEndpointUrl(): string
    {
        $config = $this->resolveConnectionConfig();
        $baseUrl = $config['endpoint_url'];

        if ($baseUrl === '') {
            throw new FeederException(__('feeder.errors.missing_base_url'), '900');
        }

        $targetScript = $config['sandbox_mode'] ? 'sandbox2.php' : 'live2.php';
        $normalized = rtrim($baseUrl, '/');

        if (preg_match('#/(sandbox2|live2)\.php$#i', $normalized) === 1) {
            return (string) preg_replace('#/(sandbox2|live2)\.php$#i', '/'.$targetScript, $normalized);
        }

        if (preg_match('#/ws$#i', $normalized) === 1) {
            return $normalized.'/'.$targetScript;
        }

        return $normalized.'/ws/'.$targetScript;
    }

    /**
     * Retrieve a cached Neo Feeder authentication token or request a fresh one via GetToken.
     */
    public function getToken(bool $forceRefresh = false): string
    {
        $cacheKey = $this->tokenCacheKey();

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);

            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $config = $this->resolveConnectionConfig();
        $username = $config['username'];
        $password = $config['password'];

        if ($username === '' || $password === '') {
            $translated = $this->errorTranslator->translate('102', 'Missing Neo Feeder credentials.');

            throw new FeederException(
                $translated['message'],
                '102',
                null,
                $translated['translation_key'],
                $translated['message'],
            );
        }

        $response = $this->sendRawRequest([
            'act' => 'GetToken',
            'username' => $username,
            'password' => $password,
        ]);

        $token = trim((string) ($response['data']['token'] ?? ''));

        if ($token === '') {
            $translated = $this->errorTranslator->translate('102', 'Empty token returned by Neo Feeder.');

            throw new FeederException(
                $translated['message'],
                '102',
                $response,
                $translated['translation_key'],
                $translated['message'],
            );
        }

        Cache::put($cacheKey, $token, self::TOKEN_TTL_SECONDS);

        return $token;
    }

    /**
     * Clear the cached Neo Feeder authentication token.
     */
    public function forgetToken(): void
    {
        Cache::forget($this->tokenCacheKey());
    }

    /**
     * Execute a generic authenticated Neo Feeder Web Service action with automatic token refresh on expiry.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(string $act, array $payload = [], bool $retryOnExpiredToken = true): array
    {
        $token = $this->getToken();
        $body = array_merge([
            'act' => $act,
            'token' => $token,
        ], $payload);

        try {
            return $this->sendRawRequest($body);
        } catch (FeederException $exception) {
            if (
                $retryOnExpiredToken
                && $this->errorTranslator->isTokenExpired($exception->feederErrorCode, $exception->getMessage())
            ) {
                $this->forgetToken();
                $freshToken = $this->getToken(true);

                $retryBody = array_merge([
                    'act' => $act,
                    'token' => $freshToken,
                ], $payload);

                return $this->sendRawRequest($retryBody);
            }

            throw $exception;
        }
    }

    /**
     * Alias for post() to execute any Neo Feeder action with parameters.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function call(string $action, array $params = []): array
    {
        return $this->post($action, $params);
    }

    /**
     * Retrieve the Neo Feeder schema dictionary for a specific Web Service function via GetDictionary.
     *
     * @return array<string, mixed>
     */
    public function getDictionary(string $functionName): array
    {
        return $this->post('GetDictionary', $this->protocolMapper->toDictionaryParams($functionName));
    }

    /**
     * Retrieve the list of all supported Neo Feeder Web Service functions via ListFungsi.
     *
     * @return array<string, mixed>
     */
    public function listFunctions(): array
    {
        return $this->post('ListFungsi');
    }

    /**
     * Alias matching the Neo Feeder Web Service method name ListFungsi.
     *
     * @return array<string, mixed>
     */
    public function listFungsi(): array
    {
        return $this->listFunctions();
    }

    /**
     * Test connectivity and authentication against the configured Neo Feeder endpoint.
     *
     * @return array{connected: bool, endpoint: string, sandbox_mode: bool, token_acquired: bool, functions_count: int}
     */
    public function testConnection(): array
    {
        $endpoint = $this->resolveEndpointUrl();
        $this->getToken(true);
        $functions = $this->listFunctions();
        $data = is_array($functions['data'] ?? null) ? $functions['data'] : [];

        $config = $this->resolveConnectionConfig();

        return [
            'connected' => true,
            'endpoint' => $endpoint,
            'sandbox_mode' => $config['sandbox_mode'],
            'token_acquired' => true,
            'functions_count' => count($data),
        ];
    }

    /**
     * Send an HTTP JSON POST request to the Neo Feeder endpoint and validate the envelope response.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function sendRawRequest(array $body): array
    {
        $endpoint = $this->resolveEndpointUrl();
        $sanitizedPayload = $this->sanitizeRequestPayload($body);

        try {
            $httpResponse = Http::timeout(self::REQUEST_TIMEOUT_SECONDS)
                ->acceptJson()
                ->asJson()
                ->post($endpoint, $body);
        } catch (ConnectionException $exception) {
            $translated = $this->errorTranslator->translate('900', $exception->getMessage());

            throw new FeederException(
                $translated['message'],
                '900',
                null,
                $translated['translation_key'],
                $translated['message'],
                0,
                $exception,
                $sanitizedPayload,
            );
        }

        if (! $httpResponse->successful()) {
            $rawError = sprintf('HTTP %d: %s', $httpResponse->status(), $httpResponse->body());
            $translated = $this->errorTranslator->translate('900', $rawError);

            throw new FeederException(
                $translated['message'],
                '900',
                is_array($httpResponse->json()) ? $httpResponse->json() : ['body' => $httpResponse->body()],
                $translated['translation_key'],
                $translated['message'],
                0,
                null,
                $sanitizedPayload,
            );
        }

        $decoded = $httpResponse->json();

        if (! is_array($decoded)) {
            $translated = $this->errorTranslator->translate('900', 'Invalid JSON response from Neo Feeder.');

            throw new FeederException(
                $translated['message'],
                '900',
                ['raw_body' => $httpResponse->body()],
                $translated['translation_key'],
                $translated['message'],
                0,
                null,
                $sanitizedPayload,
            );
        }

        $errorCode = (string) ($decoded['error_code'] ?? '0');

        if ($errorCode !== '0' && $errorCode !== '') {
            $rawErrorDesc = trim((string) ($decoded['error_desc'] ?? 'Unknown Neo Feeder error.'));
            $translated = $this->errorTranslator->translate($errorCode, $rawErrorDesc);

            throw new FeederException(
                $rawErrorDesc,
                $errorCode,
                $decoded,
                $translated['translation_key'],
                $translated['message'],
                0,
                null,
                $sanitizedPayload,
            );
        }

        return $decoded;
    }

    /**
     * Strip sensitive authentication secrets from request payloads before logging.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function sanitizeRequestPayload(array $body): array
    {
        unset($body['token'], $body['password']);

        return $body;
    }

    /**
     * Resolve authoritative Neo Feeder connection credentials from BridgefeederConnection,
     * falling back to IntegrationSettings only when no active BridgefeederConnection record exists.
     *
     * @return array{endpoint_url: string, sandbox_mode: bool, username: string, password: string}
     */
    private function resolveConnectionConfig(): array
    {
        if (Schema::hasTable('bridgefeeder_connections')) {
            $connection = BridgefeederConnection::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            if ($connection !== null) {
                return [
                    'endpoint_url' => trim((string) $connection->endpoint_url),
                    'sandbox_mode' => $connection->mode !== 'live',
                    'username' => trim((string) $connection->username),
                    'password' => (string) ($connection->getPlainPassword() ?? ''),
                ];
            }
        }

        return [
            'endpoint_url' => trim((string) ($this->settings->feeder_base_url ?? '')),
            'sandbox_mode' => (bool) $this->settings->feeder_sandbox_mode,
            'username' => trim((string) ($this->settings->feeder_username ?? '')),
            'password' => (string) ($this->settings->feeder_password ?? ''),
        ];
    }

    /**
     * Build a deterministic cache key scoped to the configured endpoint, environment mode, and username.
     */
    private function tokenCacheKey(): string
    {
        $config = $this->resolveConnectionConfig();

        $signature = hash('sha256', implode('|', [
            $config['sandbox_mode'] ? 'sandbox' : 'live',
            $config['endpoint_url'],
            $config['username'],
        ]));

        return 'feeder:token:'.$signature;
    }
}
