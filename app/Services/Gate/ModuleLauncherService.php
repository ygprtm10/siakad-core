<?php

namespace App\Services\Gate;

use App\Enums\UserRole;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Filament\Support\Icons\Heroicon;

/**
 * Resolves accessible application module cards, role badges, and unit scope badges
 * for the authenticated user on the native Filament Gate panel.
 */
class ModuleLauncherService
{
    /**
     * Resolve all module cards accessible to the given user based on active status and roles.
     *
     * @return list<array{
     *     key: string,
     *     panel: string,
     *     title: string,
     *     description: string,
     *     badge: string,
     *     color: string,
     *     icon: Heroicon,
     *     url: string,
     * }>
     */
    public function getModulesForUser(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        $modules = [];

        if ($user->hasRole(UserRole::SuperAdmin->value)) {
            $modules[] = [
                'key' => 'gate_admin',
                'panel' => 'admin',
                'title' => __('gate.launcher.modules.gate_admin.title'),
                'description' => __('gate.launcher.modules.gate_admin.description'),
                'badge' => __('gate.launcher.modules.gate_admin.badge'),
                'color' => 'warning',
                'icon' => Heroicon::OutlinedShieldCheck,
                'url' => url('/admin'),
            ];
        }

        if ($user->hasAnyRole(UserRole::academicPanelRoles())) {
            $modules[] = [
                'key' => 'academic',
                'panel' => 'academic',
                'title' => __('gate.launcher.modules.academic.title'),
                'description' => __('gate.launcher.modules.academic.description'),
                'badge' => __('gate.launcher.modules.academic.badge'),
                'color' => 'primary',
                'icon' => Heroicon::OutlinedAcademicCap,
                'url' => url('/academic'),
            ];
        }

        if ($user->hasAnyRole(UserRole::financePanelRoles())) {
            $modules[] = [
                'key' => 'finance',
                'panel' => 'finance',
                'title' => __('gate.launcher.modules.finance.title'),
                'description' => __('gate.launcher.modules.finance.description'),
                'badge' => __('gate.launcher.modules.finance.badge'),
                'color' => 'success',
                'icon' => Heroicon::OutlinedBanknotes,
                'url' => url('/finance'),
            ];
        }

        if ($user->hasAnyRole(UserRole::admissionPanelRoles())) {
            $modules[] = [
                'key' => 'spmb',
                'panel' => 'spmb',
                'title' => __('gate.launcher.modules.admission_staff.title'),
                'description' => __('gate.launcher.modules.admission_staff.description'),
                'badge' => __('gate.launcher.modules.admission_staff.badge'),
                'color' => 'info',
                'icon' => Heroicon::OutlinedUserPlus,
                'url' => url('/spmb'),
            ];
        }

        if ($user->hasAnyRole(UserRole::bridgefeederPanelRoles())) {
            $modules[] = [
                'key' => 'bridgefeeder',
                'panel' => 'bridgefeeder',
                'title' => __('gate.launcher.modules.bridgefeeder.title'),
                'description' => __('gate.launcher.modules.bridgefeeder.description'),
                'badge' => __('gate.launcher.modules.bridgefeeder.badge'),
                'color' => 'info',
                'icon' => Heroicon::OutlinedCloudArrowUp,
                'url' => url('/bridgefeeder'),
            ];
        }

        if ($user->hasRole(UserRole::Student->value)) {
            $modules[] = [
                'key' => 'student',
                'panel' => 'student',
                'title' => __('gate.launcher.modules.student.title'),
                'description' => __('gate.launcher.modules.student.description'),
                'badge' => __('gate.launcher.modules.student.badge'),
                'color' => 'success',
                'icon' => Heroicon::OutlinedBookOpen,
                'url' => url('/student'),
            ];
        }

        return $modules;
    }

    /**
     * Resolve localized role badges assigned to the given user.
     *
     * @return list<array{label: string, color: string}>
     */
    public function getRoleBadgesForUser(User $user): array
    {
        $badges = [];

        foreach (UserRole::cases() as $role) {
            if (! $user->hasRole($role->value)) {
                continue;
            }

            $badges[] = [
                'label' => $role->getLabel(),
                'color' => match ($role) {
                    UserRole::SuperAdmin => 'warning',
                    UserRole::AcademicAdmin => 'primary',
                    UserRole::FacultyAdmin => 'primary',
                    UserRole::AdmissionAdmin => 'info',
                    UserRole::FinanceAdmin => 'success',
                    UserRole::Lecturer => 'info',
                    UserRole::Student => 'success',
                    UserRole::Applicant => 'gray',
                },
            ];
        }

        return $badges;
    }

    /**
     * Resolve assigned study program unit scope badges for the given user.
     *
     * @return list<array{label: string, color: string}>
     */
    public function getUnitScopeBadgesForUser(User $user): array
    {
        if ($user->hasFullUnitAccess()) {
            return [[
                'label' => __('gate.launcher.all_units'),
                'color' => 'success',
            ]];
        }

        $studyPrograms = $user->studyPrograms()
            ->orderBy('code')
            ->get();

        if ($studyPrograms->isEmpty()) {
            return [[
                'label' => __('gate.launcher.no_unit_scope'),
                'color' => 'gray',
            ]];
        }

        return $studyPrograms
            ->map(static fn (StudyProgram $program): array => [
                'label' => sprintf('%s — %s', $program->code, $program->name),
                'color' => 'info',
            ])
            ->values()
            ->all();
    }

    /**
     * Resolve the currently active academic period display name, if configured.
     */
    public function getActivePeriodLabel(): ?string
    {
        $periodName = AcademicPeriod::query()
            ->active()
            ->value('name');

        return is_string($periodName) && $periodName !== '' ? $periodName : null;
    }
}
