<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Domain exception raised when Neo Feeder PDDikti communication, authentication, or payload sync fails.
 */
class FeederException extends RuntimeException
{
    /**
     * Create a new Neo Feeder exception instance with optional raw request and response metadata.
     *
     * @param  array<string, mixed>|null  $rawResponse
     * @param  array<string, mixed>|null  $requestPayload
     */
    public function __construct(
        string $message,
        public readonly ?string $feederErrorCode = null,
        public readonly ?array $rawResponse = null,
        public readonly ?string $translationKey = null,
        public readonly ?string $translatedMessage = null,
        int $code = 0,
        ?Throwable $previous = null,
        public readonly ?array $requestPayload = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
