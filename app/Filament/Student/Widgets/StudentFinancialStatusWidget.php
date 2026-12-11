<?php

namespace App\Filament\Student\Widgets;

use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Finance\AcademicBlockingService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Dashboard widget displaying the student's financial clearance status for KRS, exam cards, and outstanding balance.
 */
class StudentFinancialStatusWidget extends StatsOverviewWidget
{
    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $user = Auth::user();
        $student = $user instanceof User
            ? Student::query()->withoutUnitScope()->where('user_id', $user->getKey())->first()
            : null;

        if ($student === null) {
            return [
                Stat::make(
                    __('finance.student_portal.widget.clearance_status'),
                    __('finance.student_portal.widget.no_student_profile'),
                ),
            ];
        }

        $summary = app(AcademicBlockingService::class)->getStudentClearanceSummary($student);
        $krsEligible = (bool) $summary['krs']['eligible'];
        $examEligible = (bool) $summary['exam_card']['eligible'];

        return [
            Stat::make(
                __('finance.student_portal.widget.active_period'),
                $summary['academic_period']?->name ?? '-',
            )->description($student->nim),
            Stat::make(
                __('finance.student_portal.widget.outstanding_balance'),
                'Rp '.number_format((float) $summary['total_outstanding'], 2, ',', '.'),
            )
                ->description(__('finance.student_portal.widget.unpaid_invoices_count', ['count' => $summary['unpaid_invoice_count']]))
                ->color($summary['unpaid_invoice_count'] > 0 ? 'warning' : 'success'),
            Stat::make(
                __('finance.student_portal.widget.krs_eligibility'),
                $krsEligible
                    ? __('finance.blocking.eligible')
                    : __('finance.blocking.blocked'),
            )->color($krsEligible ? 'success' : 'danger'),
            Stat::make(
                __('finance.student_portal.widget.exam_card_eligibility'),
                $examEligible
                    ? __('finance.blocking.eligible')
                    : __('finance.blocking.blocked'),
            )->color($examEligible ? 'success' : 'danger'),
        ];
    }
}
