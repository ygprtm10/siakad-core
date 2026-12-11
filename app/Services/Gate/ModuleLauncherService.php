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
                'url' => url('/admin/gate/users'),
            ];
        }

        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])) {
            $modules[] = [
                'key' => 'academic_admin',
                'panel' => 'admin',
                'title' => __('gate.launcher.modules.academic_admin.title'),
                'description' => __('gate.launcher.modules.academic_admin.description'),
                'badge' => __('gate.launcher.modules.academic_admin.badge'),
                'color' => 'primary',
                'icon' => Heroicon::OutlinedAcademicCap,
                'url' => url('/admin/academic/course-classes'),
            ];
        }

        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])) {
            $modules[] = [
                'key' => 'admission_admin',
                'panel' => 'admin',
                'title' => __('gate.launcher.modules.admission_admin.title'),
                'description' => __('gate.launcher.modules.admission_admin.description'),
                'badge' => __('gate.launcher.modules.admission_admin.badge'),
                'color' => 'info',
                'icon' => Heroicon::OutlinedUserPlus,
                'url' => url('/admin/admission/applicants'),
            ];
        }

        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])) {
            $modules[] = [
                'key' => 'finance_admin',
                'panel' => 'admin',
                'title' => __('gate.launcher.modules.finance_admin.title'),
                'description' => __('gate.launcher.modules.finance_admin.description'),
                'badge' => __('gate.launcher.modules.finance_admin.badge'),
                'color' => 'success',
                'icon' => Heroicon::OutlinedBanknotes,
                'url' => url('/admin/finance/invoices'),
            ];
        }

        if ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])) {
            $modules[] = [
                'key' => 'feeder',
                'panel' => 'admin',
                'title' => __('gate.launcher.modules.feeder.title'),
                'description' => __('gate.launcher.modules.feeder.description'),
                'badge' => __('gate.launcher.modules.feeder.badge'),
                'color' => 'danger',
                'icon' => Heroicon::OutlinedArrowsRightLeft,
                'url' => url('/admin/feeder-bridge-page'),
            ];
        }

        if ($user->hasRole(UserRole::Lecturer->value)) {
            $modules[] = [
                'key' => 'lecturer',
                'panel' => 'lecturer',
                'title' => __('gate.launcher.modules.lecturer.title'),
                'description' => __('gate.launcher.modules.lecturer.description'),
                'badge' => __('gate.launcher.modules.lecturer.badge'),
                'color' => 'info',
                'icon' => Heroicon::OutlinedPresentationChartBar,
                'url' => url('/lecturer'),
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

        if ($user->hasRole(UserRole::Applicant->value)) {
            $modules[] = [
                'key' => 'admission',
                'panel' => 'admission',
                'title' => __('gate.launcher.modules.admission.title'),
                'description' => __('gate.launcher.modules.admission.description'),
                'badge' => __('gate.launcher.modules.admission.badge'),
                'color' => 'primary',
                'icon' => Heroicon::OutlinedIdentification,
                'url' => url('/admission'),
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
