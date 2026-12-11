<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Defines all system roles across the four Filament panels.
 */
enum UserRole: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case AcademicAdmin = 'academic_admin';
    case AdmissionAdmin = 'admission_admin';
    case FinanceAdmin = 'finance_admin';
    case Lecturer = 'lecturer';
    case Student = 'student';
    case Applicant = 'applicant';

    /**
     * Get the localized label for this role.
     */
    public function getLabel(): string
    {
        return __('gate.roles.'.$this->value);
    }

    /**
     * Get all role string values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get role values allowed to access the admin panel.
     *
     * @return array<int, string>
     */
    public static function adminPanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::AcademicAdmin->value,
            self::AdmissionAdmin->value,
            self::FinanceAdmin->value,
        ];
    }
}
