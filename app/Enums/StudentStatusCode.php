<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * SEVIMA-aligned 17 student status codes (ref.lv_statusmahasiswa) compatible with PDDikti reporting.
 */
enum StudentStatusCode: string implements HasColor, HasLabel
{
    case Active = 'A';
    case Leave = 'C';
    case DroppedOut = 'D';
    case InstitutionalTransfer = 'F';
    case DoubleDegree = 'G';
    case Missing = 'H';
    case Withdrawn = 'K';
    case KampusMerdeka = 'KM';
    case Graduated = 'L';
    case Other = 'LL';
    case InternalTransfer = 'M';
    case Inactive = 'N';
    case Discontinued = 'P';
    case TransferStudent = 'PN';
    case Transferred = 'T';
    case AwaitingCompetencyExam = 'U';
    case Deceased = 'W';

    /**
     * Get the localized label for this student status code.
     */
    public function getLabel(): string
    {
        return __('academic.student_status_codes.'.$this->value);
    }

    /**
     * Get the badge color for this student status code.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Active => 'success',
            self::Leave, self::InternalTransfer, self::TransferStudent, self::Transferred, self::AwaitingCompetencyExam => 'warning',
            self::DoubleDegree, self::KampusMerdeka, self::Graduated => 'info',
            self::DroppedOut, self::Missing, self::Withdrawn, self::Discontinued, self::Deceased => 'danger',
            self::InstitutionalTransfer, self::Other, self::Inactive => 'gray',
        };
    }

    /**
     * Map this SEVIMA status code to the legacy StudentStatus enum for backward compatibility.
     */
    public function toLegacyStudentStatus(): StudentStatus
    {
        return match ($this) {
            self::Active, self::DoubleDegree, self::KampusMerdeka, self::AwaitingCompetencyExam => StudentStatus::Active,
            self::Leave => StudentStatus::Leave,
            self::Graduated => StudentStatus::Graduated,
            self::DroppedOut, self::Discontinued => StudentStatus::DroppedOut,
            self::Withdrawn, self::Missing, self::Deceased, self::InternalTransfer, self::TransferStudent, self::Transferred, self::InstitutionalTransfer => StudentStatus::Withdrawn,
            self::Inactive, self::Other => StudentStatus::Inactive,
        };
    }

    /**
     * Resolve the default SEVIMA status code from a legacy StudentStatus enum value.
     */
    public static function fromLegacyStudentStatus(StudentStatus $status): self
    {
        return match ($status) {
            StudentStatus::Active => self::Active,
            StudentStatus::Leave => self::Leave,
            StudentStatus::Inactive => self::Inactive,
            StudentStatus::Graduated => self::Graduated,
            StudentStatus::DroppedOut => self::DroppedOut,
            StudentStatus::Withdrawn => self::Withdrawn,
        };
    }

    /**
     * Return all 17 code => localized label pairs for Select and SelectFilter components.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = sprintf('%s - %s', $case->value, $case->getLabel());
        }

        return $options;
    }

    /**
     * Return all 17 raw string codes.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * Return the 6 SEVIMA selectable per-semester status options (excluding exit/graduation statuses).
     *
     * @return array<string, string>
     */
    public static function semesterStatusOptions(): array
    {
        $cases = [
            self::Active,
            self::Leave,
            self::Inactive,
            self::KampusMerdeka,
            self::AwaitingCompetencyExam,
            self::DoubleDegree,
        ];

        $options = [];

        foreach ($cases as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
