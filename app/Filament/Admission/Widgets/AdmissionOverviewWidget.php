<?php

namespace App\Filament\Admission\Widgets;

use App\Enums\ApplicantStatus;
use App\Models\Admission\Applicant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * SIM SPMB Back-Office dashboard summary widget showing applicant pipeline metrics.
 */
class AdmissionOverviewWidget extends StatsOverviewWidget
{
    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $total = Applicant::query()->count();
        $awaitingVerification = Applicant::query()
            ->where('status', ApplicantStatus::Submitted->value)
            ->count();
        $readyForEnrollment = Applicant::query()
            ->where('status', ApplicantStatus::Passed->value)
            ->where('is_reregistered', true)
            ->count();
        $enrolled = Applicant::query()
            ->where('status', ApplicantStatus::Enrolled->value)
            ->count();

        return [
            Stat::make(__('admission.dashboard.total_applicants'), (string) $total)
                ->color('primary'),
            Stat::make(__('admission.dashboard.awaiting_verification'), (string) $awaitingVerification)
                ->color($awaitingVerification > 0 ? 'warning' : 'gray'),
            Stat::make(__('admission.dashboard.ready_for_enrollment'), (string) $readyForEnrollment)
                ->color('info'),
            Stat::make(__('admission.dashboard.enrolled_students'), (string) $enrolled)
                ->color('success'),
        ];
    }
}

