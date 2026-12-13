<!-- Student Portal Tuition & Billing Custom Page (/student) -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Billing Summary KPI Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem;">
            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                    {{ __('finance.student_portal.widget.outstanding_balance') }}
                </div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800;">
                    {{ $this->billingSummary['total_outstanding_label'] }}
                </div>
                <div style="margin-top: 0.2rem; font-size: 0.75rem; opacity: 0.7;">
                    {{ __('finance.student_portal.widget.unpaid_invoices_count', ['count' => $this->billingSummary['unpaid_count']]) }}
                </div>
            </x-filament::section>

            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                    {{ __('finance.student_portal.widget.krs_eligibility') }}
                </div>
                <div style="margin-top: 0.45rem;">
                    <x-filament::badge :color="$this->billingSummary['krs_eligible'] ? 'success' : 'danger'">
                        {{ $this->billingSummary['krs_eligible'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}
                    </x-filament::badge>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                    {{ __('finance.student_portal.widget.exam_card_eligibility') }}
                </div>
                <div style="margin-top: 0.45rem;">
                    <x-filament::badge :color="$this->billingSummary['exam_eligible'] ? 'success' : 'danger'">
                        {{ $this->billingSummary['exam_eligible'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}
                    </x-filament::badge>
                </div>
            </x-filament::section>
        </div>

        <!-- Structured Invoice & Termin Cards -->
        <x-filament::section
            :heading="__('finance.student_portal.billing.title')"
            icon="heroicon-o-credit-card"
        >
            <x-slot name="afterHeader">
                <select
                    wire:model.live="statusFilter"
                    style="border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.35rem 0.65rem; font-size: 0.8rem; background: transparent;"
                >
                    <option value="all">{{ __('academic.lecturer_portal.advising.status_all') }}</option>
                    <option value="unpaid">{{ __('finance.invoice_statuses.unpaid') }}</option>
                    <option value="paid">{{ __('finance.invoice_statuses.paid') }}</option>
                    <option value="waived">{{ __('finance.invoice_statuses.waived') }}</option>
                    <option value="split">{{ __('finance.invoice_statuses.split') }}</option>
                </select>
            </x-slot>

            @if ($this->invoiceCards === [])
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ __('finance.student_portal.billing.empty_invoices') }}
                </p>
            @else
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    @foreach ($this->invoiceCards as $card)
                        <div
                            wire:key="student-invoice-{{ $card['id'] }}"
                            style="border-radius: 0.875rem; border: 1px solid rgba(148, 163, 184, 0.35); padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;"
                        >
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                <div>
                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                                        <span style="font-family: monospace; font-weight: 800; font-size: 0.95rem;">{{ $card['invoice_number'] }}</span>
                                        <x-filament::badge :color="$card['is_installment'] ? 'info' : 'gray'" size="sm">
                                            {{ $card['installment_label'] }}
                                        </x-filament::badge>
                                        <x-filament::badge :color="$card['blocking_stage_color']" size="sm">
                                            {{ $card['blocking_stage_label'] }}
                                        </x-filament::badge>
                                    </div>
                                    <div style="margin-top: 0.25rem; font-size: 0.8rem; opacity: 0.75;">
                                        {{ $card['fee_type_name'] }} &middot; {{ $card['period_name'] }} &middot; {{ __('finance.invoices.fields.due_date') }}: {{ $card['due_date_label'] }}
                                    </div>
                                </div>

                                <x-filament::badge :color="$card['status_color']">
                                    {{ $card['status_label'] }}
                                </x-filament::badge>
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: 0.75rem; font-size: 0.82rem;">
                                <div>
                                    <div style="opacity: 0.65;">{{ __('finance.invoices.fields.gross_amount') }}</div>
                                    <div style="font-weight: 600;">{{ $card['gross_label'] }}</div>
                                </div>
                                <div>
                                    <div style="opacity: 0.65;">{{ __('finance.invoices.fields.discount_amount') }}</div>
                                    <div style="font-weight: 600;">{{ $card['discount_label'] }}</div>
                                </div>
                                <div>
                                    <div style="opacity: 0.65;">{{ __('finance.invoices.fields.admin_fee') }}</div>
                                    <div style="font-weight: 600;">{{ $card['admin_fee_label'] }}</div>
                                </div>
                                <div>
                                    <div style="opacity: 0.65;">{{ __('finance.invoices.fields.total_payable') }}</div>
                                    <div style="font-size: 1rem; font-weight: 800;">{{ $card['total_payable_label'] }}</div>
                                </div>
                            </div>

                            @if ($card['snap_token'])
                                <div style="border-radius: 0.65rem; padding: 0.65rem 0.9rem; background: rgba(16, 185, 129, 0.08); font-size: 0.8rem;">
                                    {{ __('finance.notifications.snap_token_body', ['order_id' => $card['snap_order_id'], 'token' => $card['snap_token']]) }}
                                </div>
                            @endif

                            @if ($card['can_pay_midtrans'] || $card['can_manual_transfer'])
                                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                                    @if ($card['can_pay_midtrans'])
                                        <x-filament::button
                                            wire:click="payInvoice({{ $card['id'] }})"
                                            color="primary"
                                            size="sm"
                                            icon="heroicon-o-credit-card"
                                        >
                                            {{ __('finance.actions.pay_now') }}
                                        </x-filament::button>
                                    @endif

                                    @if ($card['can_manual_transfer'])
                                        <x-filament::button
                                            wire:click="mountAction('uploadManualProof', { invoice_id: {{ $card['id'] }} })"
                                            color="gray"
                                            outlined
                                            size="sm"
                                            icon="heroicon-o-arrow-up-tray"
                                        >
                                            {{ __('finance.actions.upload_manual_proof') }}
                                        </x-filament::button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>

