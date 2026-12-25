<!-- Logic-free Riwayat Keuangan (Keuangan / Riwayat Keuangan Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Tabs: Tagihan & VA | Pembayaran -->
        <div style="min-width: 0; width: 100%;">
            <x-filament::tabs>
                <x-filament::tabs.item
                    :active="$this->activeTab === 'bills'"
                    wire:click="setActiveTab('bills')"
                    icon="heroicon-m-document-text"
                >
                    {{ __('academic.student_finance.tabs.bills_and_va') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    :active="$this->activeTab === 'payments'"
                    wire:click="setActiveTab('payments')"
                    icon="heroicon-m-check-badge"
                >
                    {{ __('academic.student_finance.tabs.payments') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
        </div>

        @if ($this->activeTab === 'bills')
            <!-- Active Virtual Accounts Table (Native Filament 5 fi-ta-*) -->
            <div class="fi-ta-ctn fi-ta-ctn-with-header">
                <div class="fi-ta-main">
                    <div class="fi-ta-header">
                        <h3 class="fi-ta-header-heading">{{ __('academic.student_finance.sections.virtual_accounts') }}</h3>
                    </div>
                    <div class="fi-ta-content-ctn">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 780px;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.va_columns.code') }}</th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.va_columns.method') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.va_columns.due_date') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.va_columns.amount') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.va_columns.admin_fee') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.va_columns.total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->financeViewData['active_vas'] ?? [] as $va)
                                    <tr class="fi-ta-row" wire:key="va-row-{{ $va['id'] }}">
                                        <td style="font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            {{ $va['va_code'] }}
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <x-filament::badge color="info">{{ $va['method_display'] }}</x-filament::badge>
                                        </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            {{ $va['expires_at_display'] }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $va['amount_formatted'] }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $va['admin_fee_formatted'] }}
                                        </td>
                                        <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $va['total_amount_formatted'] }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" style="padding: 1.25rem 0.75rem; text-align: center; opacity: 0.72;">
                                            {{ __('academic.student_finance.empty_va') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Selectable Unpaid Bills Table (Native Filament 5 fi-ta-*) -->
            <div class="fi-ta-ctn fi-ta-ctn-with-header">
                <div class="fi-ta-main">
                    <div class="fi-ta-header">
                        <h3 class="fi-ta-header-heading">{{ __('academic.student_finance.sections.unpaid_bills') }}</h3>
                    </div>
                    <div class="fi-ta-content-ctn">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 1040px;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 2.75rem;">
                                        <div style="display: inline-flex; align-items: center; justify-content: center;">
                                            <x-filament::input.checkbox
                                                wire:model.live="selectAllBills"
                                                :aria-label="__('academic.student_finance.bill_columns.select_all')"
                                            />
                                        </div>
                                    </th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.bill_columns.bill_code') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.bill_columns.period') }}</th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.bill_columns.bill_type') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.bill_columns.group') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.bill_columns.installment') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.bill_columns.due_date') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.bill_columns.amount') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.bill_columns.fine') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.bill_columns.discount') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.bill_columns.paid') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.bill_columns.remaining') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->financeViewData['unpaid_bills'] ?? [] as $bill)
                                    <tr class="fi-ta-row" wire:key="unpaid-bill-{{ $bill['id'] }}">
                                        <td style="text-align: center;">
                                            <div style="display: inline-flex; align-items: center; justify-content: center;">
                                                <x-filament::input.checkbox
                                                    wire:model.live="selectedBillIds"
                                                    value="{{ $bill['id'] }}"
                                                />
                                            </div>
                                        </td>
                                        <td style="font-weight: 600; white-space: nowrap;">{{ $bill['bill_code'] }}</td>
                                        <td style="text-align: center; white-space: nowrap;">{{ $bill['period_code'] }}</td>
                                        <td>{{ $bill['bill_type_label'] }}</td>
                                        <td style="text-align: center;">{{ $bill['bill_group'] }}</td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $bill['installment_number'] }}</td>
                                        <td style="text-align: center; white-space: nowrap;">{{ $bill['due_date_display'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $bill['amount_formatted'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $bill['fine_formatted'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $bill['discount_formatted'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $bill['paid_formatted'] }}</td>
                                        <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $bill['remaining_formatted'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="12" style="padding: 1.25rem 0.75rem; text-align: center; opacity: 0.72;">
                                            {{ __('academic.student_finance.empty_unpaid') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if (! empty($this->financeViewData['unpaid_bills']))
                                <tfoot>
                                    <tr class="siakad-ta-footer-row">
                                        <td colspan="7" style="text-align: right;">
                                            {{ __('academic.student_finance.total') }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['unpaid_totals']['amount_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['unpaid_totals']['fine_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['unpaid_totals']['discount_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['unpaid_totals']['paid_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['unpaid_totals']['remaining_formatted'] ?? '0' }}
                                        </td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        @else
            <!-- Completed Payments Table (Native Filament 5 fi-ta-*) -->
            <div class="fi-ta-ctn fi-ta-ctn-with-header">
                <div class="fi-ta-main">
                    <div class="fi-ta-header">
                        <h3 class="fi-ta-header-heading">{{ __('academic.student_finance.sections.payments') }}</h3>
                    </div>
                    <div class="fi-ta-content-ctn">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 820px;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 3.25rem;">{{ __('academic.student_finance.payment_columns.no') }}</th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.payment_columns.code') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.payment_columns.date') }}</th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.payment_columns.method') }}</th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.payment_columns.channel') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.payment_columns.admin_fee') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.payment_columns.amount') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 6rem;">{{ __('academic.student_finance.payment_columns.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->financeViewData['payments'] ?? [] as $payment)
                                    <tr class="fi-ta-row" wire:key="payment-row-{{ $payment['id'] }}">
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $payment['no'] }}</td>
                                        <td style="font-weight: 600; white-space: nowrap;">{{ $payment['payment_code'] }}</td>
                                        <td style="text-align: center; white-space: nowrap;">{{ $payment['paid_at_display'] }}</td>
                                        <td>{{ $payment['payment_method'] }}</td>
                                        <td>{{ $payment['payment_channel'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $payment['admin_fee_formatted'] }}</td>
                                        <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $payment['amount_formatted'] }}</td>
                                        <td style="text-align: center;">
                                            <x-filament::button
                                                tag="a"
                                                :href="$payment['receipt_url']"
                                                target="_blank"
                                                size="sm"
                                                color="info"
                                                icon="heroicon-o-printer"
                                                :tooltip="__('academic.student_finance.actions.print_receipt')"
                                                label-sr-only
                                            >
                                                {{ __('academic.student_finance.actions.print_receipt') }}
                                            </x-filament::button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" style="padding: 1.25rem 0.75rem; text-align: center; opacity: 0.72;">
                                            {{ __('academic.student_finance.empty_payments') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if (! empty($this->financeViewData['payments']))
                                <tfoot>
                                    <tr class="siakad-ta-footer-row">
                                        <td colspan="5" style="text-align: right;">
                                            {{ __('academic.student_finance.total') }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['payments_total']['admin_fee_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['payments_total']['amount_formatted'] ?? '0' }}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            <!-- Paid Bills Table (Native Filament 5 fi-ta-*) -->
            <div class="fi-ta-ctn fi-ta-ctn-with-header">
                <div class="fi-ta-main">
                    <div class="fi-ta-header">
                        <h3 class="fi-ta-header-heading">{{ __('academic.student_finance.sections.paid_bills') }}</h3>
                    </div>
                    <div class="fi-ta-content-ctn">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 860px;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 3.25rem;">{{ __('academic.student_finance.paid_columns.no') }}</th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.paid_columns.bill_code') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.paid_columns.bill_month') }}</th>
                                    <th class="fi-ta-header-cell">{{ __('academic.student_finance.paid_columns.bill_type') }}</th>
                                    <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_finance.paid_columns.installment') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.paid_columns.amount') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.paid_columns.fine') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.paid_columns.discount') }}</th>
                                    <th class="fi-ta-header-cell fi-align-end">{{ __('academic.student_finance.paid_columns.total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->financeViewData['paid_bills'] ?? [] as $bill)
                                    <tr class="fi-ta-row" wire:key="paid-bill-{{ $bill['id'] }}">
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $bill['no'] }}</td>
                                        <td style="font-weight: 600; white-space: nowrap;">{{ $bill['bill_code'] }}</td>
                                        <td style="text-align: center; white-space: nowrap;">{{ $bill['bill_month'] }}</td>
                                        <td>{{ $bill['bill_type_label'] }}</td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $bill['installment_number'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $bill['amount_formatted'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $bill['fine_formatted'] }}</td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $bill['discount_formatted'] }}</td>
                                        <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $bill['total_formatted'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" style="padding: 1.25rem 0.75rem; text-align: center; opacity: 0.72;">
                                            {{ __('academic.student_finance.empty_paid') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if (! empty($this->financeViewData['paid_bills']))
                                <tfoot>
                                    <tr class="siakad-ta-footer-row">
                                        <td colspan="5" style="text-align: right;">
                                            {{ __('academic.student_finance.total') }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['paid_totals']['amount_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['paid_totals']['fine_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['paid_totals']['discount_formatted'] ?? '0' }}
                                        </td>
                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                            {{ $this->financeViewData['paid_totals']['total_formatted'] ?? '0' }}
                                        </td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
