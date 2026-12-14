<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Defines all system roles across the modular Filament panels.
 */
enum UserRole: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case AcademicAdmin = 'academic_admin';
    case FacultyAdmin = 'faculty_admin';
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
     * Get role values allowed to authenticate through the internal Gate SSO panel.
     *
     * @return array<int, string>
     */
    public static function gatePanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::AcademicAdmin->value,
            self::FacultyAdmin->value,
            self::AdmissionAdmin->value,
            self::FinanceAdmin->value,
            self::Lecturer->value,
            self::Student->value,
        ];
    }

    /**
     * Get role values allowed to access the Application Administration (/admin) panel.
     *
     * @return array<int, string>
     */
    public static function adminPanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
        ];
    }

    /**
     * Get role values allowed to access the unified SIM Akademik (/academic) panel.
     *
     * @return array<int, string>
     */
    public static function academicPanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::AcademicAdmin->value,
            self::FacultyAdmin->value,
            self::Lecturer->value,
        ];
    }

    /**
     * Get role values with administrative staff access inside SIM Akademik (/academic).
     *
     * @return array<int, string>
     */
    public static function academicStaffRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::AcademicAdmin->value,
            self::FacultyAdmin->value,
        ];
    }

    /**
     * Get role values allowed to access the SIM Keuangan (/finance) panel.
     *
     * @return array<int, string>
     */
    public static function financePanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::FinanceAdmin->value,
        ];
    }

    /**
     * Get role values allowed to access the SIM SPMB Back-Office (/admission) panel.
     *
     * @return array<int, string>
     */
    public static function admissionPanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::AdmissionAdmin->value,
        ];
    }

    /**
     * Get role values allowed to access the dedicated SIM BridgeFeeder (/bridgefeeder) panel.
     *
     * @return array<int, string>
     */
    public static function bridgefeederPanelRoles(): array
    {
        return [
            self::SuperAdmin->value,
            self::AcademicAdmin->value,
        ];
    }
}
