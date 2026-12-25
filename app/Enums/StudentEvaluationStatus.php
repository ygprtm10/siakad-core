<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Fixed 6-status student academic evaluation & graduation prediction taxonomy
 * ordered from highest severity (1) to on-track (6), aligned with SEVIMA Evaluasi Mahasiswa.
 */
enum StudentEvaluationStatus: string implements HasColor, HasLabel
{
    case EXCEEDED_STUDY_LIMIT = 'exceeded_study_limit';
    case DROPOUT_RISK = 'dropout_risk';
    case CANNOT_GRADUATE_ON_TIME = 'cannot_graduate_on_time';
    case BELOW_EVALUATION_THRESHOLD = 'below_evaluation_threshold';
    case DELAY_RISK = 'delay_risk';
    case ON_TRACK = 'on_track';

    /**
     * Localized display label for UI badges, filters, and printable reports.
     */
    public function getLabel(): string
    {
        return __('academic.administrasi.student_evaluation.statuses.'.$this->value);
    }

    /**
     * Filament 5 semantic color name.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::EXCEEDED_STUDY_LIMIT,
            self::DROPOUT_RISK,
            self::CANNOT_GRADUATE_ON_TIME => 'danger',
            self::BELOW_EVALUATION_THRESHOLD,
            self::DELAY_RISK => 'warning',
            self::ON_TRACK => 'success',
        };
    }

    /**
     * Hero KPI summary bucket key.
     */
    public function bucket(): string
    {
        return match ($this) {
            self::EXCEEDED_STUDY_LIMIT,
            self::DROPOUT_RISK => 'dropout_risk',
            self::CANNOT_GRADUATE_ON_TIME => 'not_on_time',
            self::BELOW_EVALUATION_THRESHOLD,
            self::DELAY_RISK => 'needs_attention',
            self::ON_TRACK => 'on_track',
        };
    }

    /**
     * Severity rank (1 = most severe, 6 = on track) for deterministic sorting.
     */
    public function severity(): int
    {
        return match ($this) {
            self::EXCEEDED_STUDY_LIMIT => 1,
            self::DROPOUT_RISK => 2,
            self::CANNOT_GRADUATE_ON_TIME => 3,
            self::BELOW_EVALUATION_THRESHOLD => 4,
            self::DELAY_RISK => 5,
            self::ON_TRACK => 6,
        };
    }

    /**
     * Flat solid accent hex color used in printable reports.
     */
    public function hexColor(): string
    {
        return match ($this) {
            self::EXCEEDED_STUDY_LIMIT => '#991B1B',
            self::DROPOUT_RISK => '#DC2626',
            self::CANNOT_GRADUATE_ON_TIME => '#EA580C',
            self::BELOW_EVALUATION_THRESHOLD => '#B45309',
            self::DELAY_RISK => '#D97706',
            self::ON_TRACK => '#15803D',
        };
    }

    /**
     * Soft background hex color for print-ready status pills.
     */
    public function badgeBgHex(): string
    {
        return match ($this) {
            self::EXCEEDED_STUDY_LIMIT,
            self::DROPOUT_RISK => '#FEE2E2',
            self::CANNOT_GRADUATE_ON_TIME => '#FFEDD5',
            self::BELOW_EVALUATION_THRESHOLD,
            self::DELAY_RISK => '#FEF3C7',
            self::ON_TRACK => '#DCFCE7',
        };
    }

    /**
     * Ordered value => localized label select options (severity 1..6).
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
