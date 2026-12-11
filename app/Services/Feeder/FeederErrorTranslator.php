<?php

namespace App\Services\Feeder;

use App\Services\Feeder\Mappers\FeederProtocolMapper;

/**
 * Translates raw Neo Feeder PDDikti error codes and messages into actionable bilingual operator instructions.
 */
class FeederErrorTranslator
{
    /**
     * Mapping of canonical Neo Feeder numeric error codes to translation key suffixes.
     *
     * @var array<string, string>
     */
    private const ERROR_CODE_MAP = [
        '100' => 'token_expired',
        '102' => 'invalid_credentials',
        '200' => 'duplicate_student_biodata',
        '211' => 'duplicate_nim',
        '212' => 'invalid_region',
        '213' => 'invalid_nik',
        '220' => 'duplicate_curriculum',
        '230' => 'duplicate_course',
        '240' => 'duplicate_course_class',
        '250' => 'lecturer_assignment_not_found',
        '260' => 'duplicate_class_participant',
        '270' => 'invalid_grade',
        '280' => 'duplicate_student_activity',
        '730' => 'invalid_study_program',
        '900' => 'connection_failed',
    ];

    public function __construct(
        private readonly FeederProtocolMapper $protocolMapper,
    ) {}

    /**
     * Translate a Neo Feeder error code and raw description into a structured localized result.
     *
     * @return array{error_code: ?string, translation_key: string, message: string}
     */
    public function translate(?string $errorCode, ?string $rawMessage = null, ?string $locale = null): array
    {
        $normalizedCode = $errorCode !== null && trim($errorCode) !== '' ? trim($errorCode) : null;

        $suffix = $this->protocolMapper->classifyErrorPattern($rawMessage)
            ?? ($normalizedCode !== null ? (self::ERROR_CODE_MAP[$normalizedCode] ?? null) : null)
            ?? 'unknown';

        $translationKey = 'feeder_errors.codes.'.$suffix;
        $message = __($translationKey, [
            'code' => $normalizedCode ?? '-',
            'detail' => $rawMessage !== null && trim($rawMessage) !== '' ? trim($rawMessage) : '-',
        ], $locale);

        return [
            'error_code' => $normalizedCode,
            'translation_key' => $translationKey,
            'message' => (string) $message,
        ];
    }

    /**
     * Determine whether a Neo Feeder error response represents an expired authentication token.
     */
    public function isTokenExpired(?string $errorCode, ?string $rawMessage = null): bool
    {
        $normalizedCode = $errorCode !== null ? trim($errorCode) : null;

        if ($normalizedCode === '100') {
            return true;
        }

        return $this->protocolMapper->classifyErrorPattern($rawMessage) === 'token_expired';
    }
}
