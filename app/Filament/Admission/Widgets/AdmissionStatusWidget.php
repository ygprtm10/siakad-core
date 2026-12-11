<?php

namespace App\Filament\Admission\Widgets;

use App\Models\Admission\Applicant;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard summary widget displaying the applicant's admission progress, re-registration status, and NIM.
 */
class AdmissionStatusWidget extends StatsOverviewWidget
{
    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $user = Auth::user();
        $applicant = $user instanceof User
            ? Applicant::query()->with(['acceptedProgram'])->where('user_id', $user->getKey())->first()
            : null;

        if ($applicant === null) {
            return [
                Stat::make(
                    __('admission.portal.widget.status'),
                    __('admission.portal.widget.not_registered'),
                ),
            ];
        }

        return [
            Stat::make(
                __('admission.portal.widget.registration_number'),
                $applicant->registration_number,
            ),
            Stat::make(
                __('admission.portal.widget.status'),
                $applicant->status->getLabel(),
            )->color($applicant->status->getColor()),
            Stat::make(
                __('admission.portal.widget.reregistration'),
                $applicant->is_reregistered
                    ? __('admission.portal.widget.completed')
                    : __('admission.portal.widget.incomplete'),
            )->color($applicant->is_reregistered ? 'success' : 'warning'),
            Stat::make(
                __('admission.portal.widget.nim'),
                $applicant->nim ?? '-',
            )->description($applicant->acceptedProgram?->name),
        ];
    }
}
