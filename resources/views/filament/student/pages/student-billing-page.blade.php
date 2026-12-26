<div class="campus">
    @include('filament.student.navigation', ['active' => 'billing'])
    <main class="campus-width portal">
        <section class="campus-hero">
            <a href="{{ url('/student') }}">← {{ __('student_home.home') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
        </section>
        <section class="campus-card">
            <div class="campus-heading">
                <div>
                    <small>{{ __('finance.student_portal.widget.outstanding_balance') }}</small>
                    <strong class="campus-money">{{ $this->billingSummary['total_outstanding_label'] }}</strong>
                    <p>{{ __('finance.student_portal.widget.unpaid_invoices_count', ['count' => $this->billingSummary['unpaid_count']]) }}</p>
                </div>
                <div class="facts">
                    @foreach (['krs' => 'krs_eligibility', 'exam' => 'exam_card_eligibility'] as $key => $label)
                        <div>
                            <small>{{ __('finance.student_portal.widget.'.$label) }}</small>
                            <span @class(['pill', 'warn' => ! $this->billingSummary[$key.'_eligible']])>
                                {{ $this->billingSummary[$key.'_eligible'] ? __('finance.blocking.eligible') : __('finance.blocking.blocked') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        <div class="tools">
            <label for="invoice-filter">{{ __('student_home.filter_invoice') }}</label>
            <select class="field" id="invoice-filter" wire:model.live="statusFilter">
                <option value="all">{{ __('academic.lecturer_portal.advising.status_all') }}</option>
                @foreach (['unpaid', 'paid', 'waived', 'split'] as $option)
                    <option value="{{ $option }}">{{ __('finance.invoice_statuses.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        @forelse ($this->invoiceCards as $card)
            <article class="campus-card" wire:key="invoice-{{ $card['id'] }}">
                <div class="campus-heading">
                    <div>
                        <small>{{ $card['invoice_number'] }} · {{ $card['period_name'] }}</small>
                        <h2>{{ $card['fee_type_name'] }}</h2>
                        <p>{{ __('finance.invoices.fields.due_date') }} · {{ $card['due_date_label'] }}</p>
                    </div>
                    <div class="tools">
                        <x-filament::badge :color="$card['status_color']">{{ $card['status_label'] }}</x-filament::badge>
                        <x-filament::badge :color="$card['blocking_stage_color']">{{ $card['blocking_stage_label'] }}</x-filament::badge>
                        <small>{{ $card['installment_label'] }}</small>
                    </div>
                </div>
                <div class="entry">
                    <div>
                        <small>{{ __('finance.invoices.fields.total_payable') }}</small>
                        <h3>{{ $card['total_payable_label'] }}</h3>
                    </div>
                    <div class="tools">
                        @if ($card['can_manual_transfer'])
                            <button type="button" class="action light" wire:loading.attr="disabled" wire:click="mountAction('uploadManualProof', { invoice_id: {{ $card['id'] }} })">{{ __('finance.actions.upload_manual_proof') }}</button>
                        @endif
                        @if ($card['can_pay_midtrans'])
                            <button type="button" class="action" wire:loading.attr="disabled" wire:click="payInvoice({{ $card['id'] }})">{{ __('finance.actions.pay_now') }}</button>
                        @endif
                    </div>
                </div>
                <details>
                    <summary>{{ __('student_home.bill_detail') }}</summary>
                    <div class="facts">
                        @foreach (['gross_amount' => 'gross_label', 'discount_amount' => 'discount_label', 'admin_fee' => 'admin_fee_label'] as $field => $amount)
                            <div><small>{{ __('finance.invoices.fields.'.$field) }}</small><b>{{ $card[$amount] }}</b></div>
                        @endforeach
                    </div>
                </details>
                @if ($card['snap_token'])
                    <details>
                        <summary>{{ __('student_home.payment_info') }}</summary>
                        <p>{{ __('finance.notifications.snap_token_body', ['order_id' => $card['snap_order_id'], 'token' => $card['snap_token']]) }}</p>
                    </details>
                @endif
            </article>
        @empty
            <p class="campus-card">{{ __('finance.student_portal.billing.empty_invoices') }}</p>
        @endforelse
    </main>
    <x-filament-actions::modals />
</div>
