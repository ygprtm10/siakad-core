<!-- Public Registration Invoice & Credentials Summary with Direct-Channel Midtrans Snap Payment Selector -->
<div
    class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8"
    x-data="{
        openSnap(detail) {
            const token = detail?.token ?? null;
            if (!token) {
                return;
            }
            if (window.snap && typeof window.snap.pay === 'function') {
                window.snap.pay(token, {
                    onSuccess: () => $wire.$refresh(),
                    onPending: () => $wire.$refresh(),
                    onError: () => {},
                    onClose: () => {}
                });
            }
        }
    }"
    x-on:open-midtrans-snap.window="openSnap($event.detail)"
>
    @if ($this->invoiceSummary['is_midtrans_configured'] && $this->invoiceSummary['midtrans_client_key'])
        <script
            src="{{ $this->invoiceSummary['midtrans_snap_js_url'] }}"
            data-client-key="{{ $this->invoiceSummary['midtrans_client_key'] }}"
        ></script>
    @endif

    <!-- Top confirmation banner -->
    <x-filament::section
        :heading="__('pmb.invoice.heading')"
        :description="__('pmb.invoice.email_sent_notice', ['email' => $this->invoiceSummary['email']])"
        :icon="$this->invoiceSummary['is_settled'] ? 'heroicon-o-check-circle' : 'heroicon-o-envelope-open'"
        :icon-color="$this->invoiceSummary['is_settled'] ? 'success' : 'primary'"
    >
        <x-slot name="afterHeader">
            <x-filament::badge :color="$this->invoiceSummary['is_settled'] ? 'success' : 'warning'">
                {{ $this->invoiceSummary['is_settled'] ? __('pmb.invoice.active_badge') : __('pmb.invoice.awaiting_payment_badge') }}
            </x-filament::badge>
        </x-slot>

        @if ($this->invoiceSummary['registration_proof_info'])
            <div class="prose prose-sm max-w-none text-gray-700 dark:prose-invert dark:text-gray-300">
                {!! $this->invoiceSummary['registration_proof_info'] !!}
            </div>
        @endif
    </x-filament::section>

    <!-- Two-column Credentials & Invoice Breakdown -->
    <div class="grid gap-6 lg:grid-cols-5">
        <!-- Applicant Credentials Card (ID Pendaftar & PIN ddmmyyyy) -->
        <div class="lg:col-span-2">
            <x-filament::section
                :heading="__('pmb.invoice.credentials_title')"
                :description="__('pmb.invoice.credentials_subtitle')"
                icon="heroicon-o-key"
                icon-color="primary"
            >
                <div class="space-y-4">
                    <div class="rounded-xl bg-primary-50 p-4 ring-1 ring-primary-200 dark:bg-primary-950/40 dark:ring-primary-800">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-primary-700 dark:text-primary-300">
                            {{ __('pmb.invoice.id_pendaftar_label') }}
                        </p>
                        <p class="mt-1 font-mono text-xl font-extrabold tracking-wide text-gray-950 dark:text-white">
                            {{ $this->invoiceSummary['registration_number'] }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-warning-50 p-4 ring-1 ring-warning-200 dark:bg-warning-950/40 dark:ring-warning-800">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-warning-800 dark:text-warning-300">
                            {{ __('pmb.invoice.pin_label') }}
                        </p>
                        <p class="mt-1 font-mono text-xl font-extrabold tracking-widest text-gray-950 dark:text-white">
                            {{ $this->invoiceSummary['initial_pin'] }}
                        </p>
                        <p class="mt-1.5 text-xs text-warning-800 dark:text-warning-300">
                            {{ __('pmb.invoice.pin_instruction') }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 space-y-1.5 border-t border-gray-200 pt-4 text-xs text-gray-600 dark:border-white/10 dark:text-gray-300">
                    <p><span class="font-semibold text-gray-950 dark:text-white">{{ __('pmb.wizard.fields.full_name') }}:</span> {{ $this->invoiceSummary['full_name'] }}</p>
                    <p><span class="font-semibold text-gray-950 dark:text-white">{{ __('pmb.journey.program_label') }}:</span> {{ $this->invoiceSummary['program_name'] }}</p>
                    <p><span class="font-semibold text-gray-950 dark:text-white">{{ __('pmb.journey.wave_track_label') }}:</span> {{ $this->invoiceSummary['wave_name'] }} &middot; {{ $this->invoiceSummary['track_name'] }}</p>
                </div>

                <div class="mt-5">
                    <x-filament::button
                        tag="a"
                        :href="$this->invoiceSummary['login_url']"
                        color="primary"
                        icon="heroicon-o-arrow-right"
                        icon-position="after"
                        class="w-full"
                    >
                        {{ __('pmb.invoice.login_portal_cta') }}
                    </x-filament::button>

                    @if ($this->invoiceSummary['is_unpaid'])
                        <p class="mt-2 text-center text-[11px] text-warning-700 dark:text-warning-400">
                            {{ __('pmb.invoice.login_blocked_hint') }}
                        </p>
                    @endif
                </div>
            </x-filament::section>
        </div>

        <!-- Admission Form Fee Invoice Breakdown & Direct-Channel Payment Selector -->
        <div class="lg:col-span-3">
            <x-filament::section
                :heading="__('pmb.invoice.payment_title')"
                :description="$this->invoiceSummary['invoice_number']"
                icon="heroicon-o-credit-card"
                icon-color="primary"
            >
                <x-slot name="afterHeader">
                    <x-filament::badge :color="$this->invoiceSummary['is_settled'] ? 'success' : 'warning'">
                        {{ $this->invoiceSummary['status_label'] }}
                    </x-filament::badge>
                </x-slot>

                <dl class="divide-y divide-gray-200 rounded-xl bg-gray-50 px-4 text-sm dark:divide-white/10 dark:bg-white/5">
                    <div class="flex items-center justify-between py-3">
                        <dt class="text-gray-600 dark:text-gray-400">{{ __('admission.payments.fields.gross_amount') }}</dt>
                        <dd class="font-semibold text-gray-950 dark:text-white">{{ $this->invoiceSummary['gross_label'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3">
                        <dt class="text-gray-600 dark:text-gray-400">{{ __('admission.payments.fields.discount_amount') }}</dt>
                        <dd class="font-semibold text-success-600 dark:text-success-400">{{ $this->invoiceSummary['discount_label'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3">
                        <dt class="text-gray-600 dark:text-gray-400">{{ __('admission.payments.fields.admin_fee') }}</dt>
                        <dd class="font-semibold text-gray-950 dark:text-white">{{ $this->invoiceSummary['admin_fee_label'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5 text-base">
                        <dt class="font-bold text-gray-950 dark:text-white">{{ __('admission.payments.fields.total_payable') }}</dt>
                        <dd class="font-extrabold text-primary-600 dark:text-primary-400">{{ $this->invoiceSummary['total_payable_label'] }}</dd>
                    </div>
                </dl>

                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    {{ __('finance.invoices.fields.due_date') }}:
                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $this->invoiceSummary['due_date_label'] }}</span>
                </p>

                @if ($feedbackMessage)
                    <div class="mt-4 rounded-xl bg-success-50 p-3.5 text-xs font-medium text-success-800 ring-1 ring-success-200 dark:bg-success-950/40 dark:text-success-300 dark:ring-success-800">
                        {{ $feedbackMessage }}
                    </div>
                @endif

                @if ($errorMessage)
                    <div class="mt-4 rounded-xl bg-danger-50 p-3.5 text-xs font-medium text-danger-700 ring-1 ring-danger-200 dark:bg-danger-950/40 dark:text-danger-300 dark:ring-danger-800">
                        {{ $errorMessage }}
                    </div>
                @endif

                @if ($this->invoiceSummary['is_waived'])
                    <div class="mt-5 rounded-xl bg-success-50 p-4 text-sm text-success-900 ring-1 ring-success-200 dark:bg-success-950/40 dark:text-success-200 dark:ring-success-800">
                        <p class="font-bold">{{ __('pmb.journey.payment_card.waived_title') }}</p>
                        <p class="mt-1 text-xs">{{ $this->invoiceSummary['waived_reason'] ?: __('pmb.invoice.ready_to_login_desc') }}</p>
                    </div>
                @elseif ($this->invoiceSummary['is_paid'])
                    <div class="mt-5 rounded-xl bg-success-50 p-4 text-sm text-success-900 ring-1 ring-success-200 dark:bg-success-950/40 dark:text-success-200 dark:ring-success-800">
                        <p class="font-bold">{{ __('pmb.journey.payment_card.settled_title') }}</p>
                        <p class="mt-1 text-xs">{{ __('pmb.invoice.ready_to_login_desc') }}</p>
                    </div>
                @endif

                @if ($this->invoiceSummary['snap_token'])
                    <div class="mt-5 rounded-xl bg-primary-50 p-4 text-xs text-primary-900 ring-1 ring-primary-200 dark:bg-primary-950/40 dark:text-primary-200 dark:ring-primary-800">
                        <p class="font-bold">{{ __('pmb.journey.payment_card.snap_ready_label') }}</p>
                        <p class="mt-1 font-mono break-all">
                            {{ __('admission.notifications.snap_token_body', ['order_id' => $this->invoiceSummary['snap_order_id'], 'token' => $this->invoiceSummary['snap_token']]) }}
                        </p>
                    </div>
                @endif

                <!-- Direct-Channel Midtrans Snap Payment Method Selector -->
                @if ($this->invoiceSummary['can_pay_midtrans'])
                    <div class="mt-6 border-t border-gray-200 pt-5 dark:border-white/10">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-gray-950 dark:text-white">
                                    {{ __('pmb.invoice.select_payment_method') }}
                                </h3>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('pmb.invoice.select_payment_method_hint') }}
                                </p>
                            </div>
                        </div>

                        @if (! $this->invoiceSummary['is_midtrans_configured'])
                            <div class="mt-4 rounded-xl bg-warning-50 p-4 text-xs text-warning-900 ring-1 ring-warning-200 dark:bg-warning-950/40 dark:text-warning-200 dark:ring-warning-800">
                                <p class="font-semibold">{{ __('pmb.invoice.midtrans_unconfigured_title') }}</p>
                                <p class="mt-1 leading-relaxed">{{ __('pmb.invoice.midtrans_unconfigured_body') }}</p>

                                @if ($this->invoiceSummary['can_simulate_local'])
                                    <div class="mt-3">
                                        <x-filament::button
                                            type="button"
                                            wire:click="simulateLocalPayment"
                                            color="warning"
                                            size="sm"
                                            icon="heroicon-o-bolt"
                                        >
                                            {{ __('pmb.invoice.local_simulation_cta') }}
                                        </x-filament::button>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="mt-4 grid gap-2.5">
                            @foreach ($this->paymentChannels as $channel)
                                <button
                                    type="button"
                                    wire:click="payWithChannel('{{ $channel['code'] }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="payWithChannel('{{ $channel['code'] }}')"
                                    data-payment-channel="{{ $channel['code'] }}"
                                    @class([
                                        'group flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl bg-white p-3.5 text-left ring-1 transition hover:bg-primary-50/50 hover:ring-primary-500 disabled:cursor-wait disabled:opacity-70 dark:bg-gray-900 dark:hover:bg-primary-950/30',
                                        'ring-primary-600 dark:ring-primary-400' => $activeChannel === $channel['code'],
                                        'ring-gray-200 dark:ring-white/10' => $activeChannel !== $channel['code'],
                                    ])
                                >
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                                            <x-filament::icon :icon="$channel['icon']" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-bold text-gray-950 group-hover:text-primary-700 dark:text-white dark:group-hover:text-primary-400">
                                                    {{ $channel['name'] }}
                                                </span>
                                                <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-bold tracking-wider text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                                    {{ $channel['badge'] }}
                                                </span>
                                            </div>
                                            <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                                {{ $channel['hint'] }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="shrink-0">
                                        <span wire:loading.remove wire:target="payWithChannel('{{ $channel['code'] }}')">
                                            <x-filament::icon
                                                icon="heroicon-m-chevron-right"
                                                class="h-4 w-4 text-gray-400 transition group-hover:translate-x-0.5 group-hover:text-primary-600 dark:text-gray-500 dark:group-hover:text-primary-400"
                                            />
                                        </span>
                                        <span wire:loading wire:target="payWithChannel('{{ $channel['code'] }}')">
                                            <x-filament::loading-indicator class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                                        </span>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($this->invoiceSummary['is_unpaid'] && $this->invoiceSummary['manual_bank_accounts'] !== [])
                    <div class="mt-6 rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200 dark:bg-white/5 dark:ring-white/10">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                            {{ __('pmb.invoice.manual_transfer_heading') }}
                        </p>
                        <ul class="mt-2 space-y-1 text-xs text-gray-700 dark:text-gray-300">
                            @foreach ($this->invoiceSummary['manual_bank_accounts'] as $bank)
                                <li>
                                    <span class="font-semibold">{{ $bank['bank_name'] ?? '-' }}</span>:
                                    <span class="font-mono">{{ $bank['account_number'] ?? '-' }}</span>
                                    ({{ $bank['account_holder'] ?? '-' }})
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-filament::section>
        </div>
    </div>
</div>
