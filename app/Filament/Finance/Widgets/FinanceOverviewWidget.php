<?php

namespace App\Filament\Finance\Widgets;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Finance\Invoice;
use App\Models\Finance\Payment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * SIM Keuangan dashboard widget summarizing billing receivables, collected payments, and pending manual proofs.
 */
class FinanceOverviewWidget extends StatsOverviewWidget
{
    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $unpaidCount = Invoice::query()->where('status', InvoiceStatus::Unpaid->value)->count();
        $unpaidAmount = (float) Invoice::query()->where('status', InvoiceStatus::Unpaid->value)->sum('total_payable');
        $paidAmount = (float) Invoice::query()->where('status', InvoiceStatus::Paid->value)->sum('net_amount');
        $pendingManual = Payment::query()
            ->where('payment_method', PaymentMethod::ManualTransfer->value)
            ->where('status', PaymentStatus::Pending->value)
            ->count();

        return [
            Stat::make(__('finance.dashboard.unpaid_invoices'), (string) $unpaidCount)
                ->description('Rp '.number_format($unpaidAmount, 0, ',', '.'))
                ->color($unpaidCount > 0 ? 'warning' : 'success'),
            Stat::make(__('finance.dashboard.collected_revenue'), 'Rp '.number_format($paidAmount, 0, ',', '.'))
                ->color('success'),
            Stat::make(__('finance.dashboard.pending_manual_verifications'), (string) $pendingManual)
                ->color($pendingManual > 0 ? 'danger' : 'gray'),
        ];
    }
}

