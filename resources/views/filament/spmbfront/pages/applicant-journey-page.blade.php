<!-- Focused 5-Step Applicant Journey Custom Page on /spmbfront -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Applicant overview summary header -->
        <x-filament::section
            :heading="$this->summaryHeader['registration_number']"
            :description="$this->summaryHeader['wave_track'] ?: __('pmb.journey.no_applicant_title')"
            icon="heroicon-o-identification"
            icon-color="primary"
        >
            <x-slot name="afterHeader">
                <x-filament::badge :color="$this->summaryHeader['status_color']">
                    {{ $this->summaryHeader['status_label'] }}
                </x-filament::badge>
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem;">
                <div>
                    <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                        {{ __('pmb.journey.program_label') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.95rem; font-weight: 700;">
                        {{ $this->summaryHeader['program_name'] }}
                    </div>
                </div>

                <div>
                    <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                        {{ __('pmb.journey.wave_track_label') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.95rem; font-weight: 600;">
                        {{ $this->summaryHeader['wave_track'] ?: '-' }}
                    </div>
                </div>

                <div>
                    <div style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.65;">
                        {{ __('pmb.journey.status_label') }}
                    </div>
                    <div style="margin-top: 0.25rem; font-size: 0.95rem; font-weight: 700;">
                        {{ $this->summaryHeader['status_label'] }}
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Visual 5-Step Interactive Progress Stepper -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 0.75rem;">
            @foreach ($this->stepperItems as $step)
                <button
                    type="button"
                    wire:click="selectStep({{ $step['number'] }})"
                    style="text-align: left; border-radius: 0.875rem; padding: 0.875rem 1rem; border: 1.5px solid {{ $step['is_active'] ? 'rgb(79, 70, 229)' : ($step['is_completed'] ? 'rgba(16, 185, 129, 0.45)' : 'rgba(148, 163, 184, 0.35)') }}; background: {{ $step['is_active'] ? 'rgba(79, 70, 229, 0.08)' : ($step['is_completed'] ? 'rgba(16, 185, 129, 0.06)' : 'transparent') }}; cursor: pointer; display: flex; flex-direction: column; gap: 0.5rem;"
                >
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; background: {{ $step['is_completed'] ? 'rgb(16, 185, 129)' : ($step['is_active'] ? 'rgb(79, 70, 229)' : 'rgba(148, 163, 184, 0.25)') }}; color: {{ ($step['is_completed'] || $step['is_active']) ? '#ffffff' : 'inherit' }};">
                            {{ $step['number'] }}
                        </span>
                        <x-filament::badge :color="$step['badge_color']" size="sm">
                            {{ $step['badge_label'] }}
                        </x-filament::badge>
                    </div>
                    <div style="font-size: 0.875rem; font-weight: 700; line-height: 1.3;">
                        {{ $step['title'] }}
                    </div>
                </button>
            @endforeach
        </div>

        <!-- STEP 1: Admission Form Payment -->
        @if ($activeStep === 1)
            <x-filament::section
                :heading="__('pmb.journey.steps.payment.title')"
                :description="__('pmb.journey.steps.payment.description')"
                icon="heroicon-o-credit-card"
                icon-color="primary"
            >
                <x-slot name="afterHeader">
                    <x-filament::badge :color="$this->formInvoiceSummary['status_color']">
                        {{ $this->formInvoiceSummary['status_label'] }}
                    </x-filament::badge>
                </x-slot>

                @if ($this->formInvoiceSummary['has_invoice'])
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem;">
                            <div>
                                <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('admission.payments.fields.invoice_number') }}</div>
                                <div style="font-weight: 700; margin-top: 0.2rem;">{{ $this->formInvoiceSummary['invoice_number'] }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('admission.payments.fields.gross_amount') }}</div>
                                <div style="font-weight: 600; margin-top: 0.2rem;">{{ $this->formInvoiceSummary['gross_label'] }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('admission.payments.fields.discount_amount') }}</div>
                                <div style="font-weight: 600; margin-top: 0.2rem;">{{ $this->formInvoiceSummary['discount_label'] }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('admission.payments.fields.total_payable') }}</div>
                                <div style="font-size: 1.125rem; font-weight: 800; margin-top: 0.2rem;">{{ $this->formInvoiceSummary['total_payable_label'] }}</div>
                            </div>
                        </div>

                        @if ($this->formInvoiceSummary['is_waived'])
                            <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; background: rgba(16, 185, 129, 0.1); font-size: 0.875rem;">
                                <strong>{{ __('pmb.journey.payment_card.waived_title') }}</strong>
                                @if ($this->formInvoiceSummary['waived_reason'])
                                    <div style="margin-top: 0.25rem; opacity: 0.85;">{{ $this->formInvoiceSummary['waived_reason'] }}</div>
                                @endif
                            </div>
                        @elseif ($this->formInvoiceSummary['is_paid'])
                            <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; background: rgba(16, 185, 129, 0.1); font-size: 0.875rem;">
                                <strong>{{ __('pmb.journey.payment_card.settled_title') }}</strong>
                            </div>
                        @endif

                        @if ($this->formInvoiceSummary['has_pending_manual_proof'])
                            <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; background: rgba(245, 158, 11, 0.12); font-size: 0.875rem;">
                                {{ __('pmb.journey.payment_card.manual_pending_note') }}
                            </div>
                        @endif

                        @if ($this->formInvoiceSummary['snap_token'])
                            <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; border: 1px solid rgba(79, 70, 229, 0.35); background: rgba(79, 70, 229, 0.06); font-size: 0.85rem;">
                                <div style="font-weight: 700;">{{ __('pmb.journey.payment_card.snap_ready_label') }}</div>
                                <div style="margin-top: 0.25rem;">
                                    {{ __('admission.notifications.snap_token_body', ['order_id' => $this->formInvoiceSummary['snap_order_id'], 'token' => $this->formInvoiceSummary['snap_token']]) }}
                                </div>
                            </div>
                        @endif

                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                            @if ($this->formInvoiceSummary['can_pay_midtrans'])
                                <x-filament::button
                                    wire:click="payInvoiceWithMidtrans({{ $this->formInvoiceSummary['invoice_id'] }})"
                                    color="primary"
                                    icon="heroicon-o-credit-card"
                                >
                                    {{ __('pmb.journey.payment_card.pay_now') }}
                                </x-filament::button>
                            @endif

                            @if ($this->formInvoiceSummary['can_manual_transfer'])
                                <x-filament::button
                                    wire:click="mountAction('uploadManualProof', { invoice_id: {{ $this->formInvoiceSummary['invoice_id'] }} })"
                                    color="gray"
                                    outlined
                                    icon="heroicon-o-arrow-up-tray"
                                >
                                    {{ __('pmb.journey.payment_card.upload_proof') }}
                                </x-filament::button>
                            @endif

                            <x-filament::button
                                wire:click="selectStep(2)"
                                color="{{ $this->formInvoiceSummary['is_settled'] ? 'success' : 'gray' }}"
                                icon="heroicon-o-arrow-right"
                                icon-position="after"
                            >
                                {{ __('pmb.journey.payment_card.proceed_biodata') }}
                            </x-filament::button>
                        </div>
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <p style="font-size: 0.9rem; opacity: 0.85;">
                            <strong>{{ __('pmb.journey.payment_card.no_invoice_title') }}</strong> — {{ __('pmb.journey.payment_card.no_invoice_desc') }}
                        </p>
                        <div>
                            <x-filament::button wire:click="selectStep(2)" color="primary" icon="heroicon-o-arrow-right" icon-position="after">
                                {{ __('pmb.journey.payment_card.proceed_biodata') }}
                            </x-filament::button>
                        </div>
                    </div>
                @endif
            </x-filament::section>
        @endif

        <!-- STEP 2: Complete Biodata & Cascading ref_regions -->
        @if ($activeStep === 2)
            <x-filament::section
                :heading="__('pmb.journey.steps.biodata.title')"
                :description="__('pmb.journey.steps.biodata.description')"
                icon="heroicon-o-user-circle"
                icon-color="primary"
            >
                @if (! $this->canEditBiodata)
                    <div style="margin-bottom: 1rem; border-radius: 0.75rem; padding: 0.875rem 1rem; background: rgba(59, 130, 246, 0.1); font-size: 0.875rem;">
                        {{ $this->periodGuidance['biodata_lock_message'] }}
                    </div>
                @endif

                @if ($this->periodGuidance['program_change_locked'])
                    <div style="margin-bottom: 1rem; border-radius: 0.75rem; padding: 0.75rem 1rem; background: rgba(245, 158, 11, 0.12); font-size: 0.825rem;">
                        {{ __('pmb.journey.dynamic_rules.program_change_locked') }}
                    </div>
                @endif

                <form wire:submit="saveBiodata" style="display: flex; flex-direction: column; gap: 1.5rem;">
                    {{ $this->form }}

                    @if ($this->periodGuidance['finalization_info'])
                        <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; border: 1px solid rgba(79, 70, 229, 0.25); background: rgba(79, 70, 229, 0.05); font-size: 0.85rem;">
                            <div style="font-weight: 700; margin-bottom: 0.35rem;">{{ __('pmb.journey.dynamic_rules.finalization_info_heading') }}</div>
                            <div class="prose prose-sm max-w-none dark:prose-invert">{!! $this->periodGuidance['finalization_info'] !!}</div>
                        </div>
                    @endif

                    @if ($this->canEditBiodata || $this->canFinalizeApplication)
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; border-top: 1px solid rgba(148, 163, 184, 0.25); padding-top: 1.25rem;">
                            <p style="font-size: 0.8rem; opacity: 0.75;">
                                {{ __('pmb.journey.biodata_card.finalize_hint') }}
                            </p>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                                @if ($this->canEditBiodata)
                                    <x-filament::button type="submit" color="primary" icon="heroicon-o-check">
                                        {{ __('pmb.journey.biodata_card.save_button') }}
                                    </x-filament::button>
                                @endif

                                <x-filament::button
                                    type="button"
                                    wire:click="selectStep(3)"
                                    color="gray"
                                    outlined
                                    icon="heroicon-o-arrow-right"
                                    icon-position="after"
                                >
                                    {{ __('pmb.journey.steps.documents.short') }}
                                </x-filament::button>

                                @if ($this->summaryHeader['has_applicant'] && $this->canFinalizeApplication)
                                    <x-filament::button
                                        type="button"
                                        wire:click="finalizeApplication"
                                        color="success"
                                        icon="heroicon-o-paper-airplane"
                                    >
                                        {{ __('pmb.journey.biodata_card.finalize_button') }}
                                    </x-filament::button>
                                @endif
                            </div>
                        </div>
                    @endif
                </form>
            </x-filament::section>
        @endif

        <!-- STEP 3: Upload Required Documents with Live Verification Status -->
        @if ($activeStep === 3)
            <x-filament::section
                :heading="__('pmb.journey.steps.documents.title')"
                :description="__('pmb.journey.steps.documents.description')"
                icon="heroicon-o-document-arrow-up"
                icon-color="primary"
            >
                @if (! $this->summaryHeader['has_applicant'])
                    <div style="border-radius: 0.75rem; padding: 1rem; background: rgba(245, 158, 11, 0.12); font-size: 0.875rem;">
                        {{ __('pmb.journey.documents_card.save_biodata_first') }}
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <div>
                            <h3 style="font-size: 0.9rem; font-weight: 700; margin-bottom: 0.75rem;">
                                {{ __('pmb.journey.documents_card.registration_group') }}
                            </h3>

                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                @foreach ($this->registrationDocumentRows as $doc)
                                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3); padding: 0.875rem 1rem;">
                                        <div>
                                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                <span style="font-weight: 700; font-size: 0.9rem;">{{ $doc['name'] }}</span>
                                                <x-filament::badge :color="$doc['is_required'] ? 'warning' : 'gray'" size="sm">
                                                    {{ $doc['is_required'] ? __('pmb.journey.documents_card.required_badge') : __('pmb.journey.documents_card.optional_badge') }}
                                                </x-filament::badge>
                                                <x-filament::badge :color="$doc['status_color']" size="sm">
                                                    {{ $doc['status_label'] }}
                                                </x-filament::badge>
                                            </div>

                                            @if ($doc['file_name'])
                                                <div style="font-size: 0.78rem; opacity: 0.7; margin-top: 0.25rem;">
                                                    {{ $doc['file_name'] }}
                                                </div>
                                            @endif

                                            @if ($doc['rejection_note'])
                                                <div style="font-size: 0.8rem; color: rgb(225, 29, 72); margin-top: 0.25rem;">
                                                    {{ __('pmb.journey.documents_card.rejection_reason', ['note' => $doc['rejection_note']]) }}
                                                </div>
                                            @endif
                                        </div>

                                        @if ($doc['can_upload'])
                                            <x-filament::button
                                                wire:click="mountAction('uploadDocument', { document_type_id: {{ $doc['type_id'] }} })"
                                                size="sm"
                                                :color="$doc['is_uploaded'] ? 'gray' : 'primary'"
                                                icon="heroicon-o-arrow-up-tray"
                                            >
                                                {{ $doc['is_uploaded'] ? __('pmb.journey.documents_card.reupload_button') : __('pmb.journey.documents_card.upload_button') }}
                                            </x-filament::button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @if ($this->reregistrationDocumentRows !== [])
                            <div>
                                <h3 style="font-size: 0.9rem; font-weight: 700; margin-bottom: 0.75rem;">
                                    {{ __('pmb.journey.documents_card.reregistration_group') }}
                                </h3>

                                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                    @foreach ($this->reregistrationDocumentRows as $doc)
                                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3); padding: 0.875rem 1rem;">
                                            <div>
                                                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                    <span style="font-weight: 700; font-size: 0.9rem;">{{ $doc['name'] }}</span>
                                                    <x-filament::badge :color="$doc['status_color']" size="sm">
                                                        {{ $doc['status_label'] }}
                                                    </x-filament::badge>
                                                </div>
                                                @if ($doc['rejection_note'])
                                                    <div style="font-size: 0.8rem; color: rgb(225, 29, 72); margin-top: 0.25rem;">
                                                        {{ __('pmb.journey.documents_card.rejection_reason', ['note' => $doc['rejection_note']]) }}
                                                    </div>
                                                @endif
                                            </div>

                                            @if ($doc['can_upload'])
                                                <x-filament::button
                                                    wire:click="mountAction('uploadDocument', { document_type_id: {{ $doc['type_id'] }} })"
                                                    size="sm"
                                                    :color="$doc['is_uploaded'] ? 'gray' : 'primary'"
                                                    icon="heroicon-o-arrow-up-tray"
                                                >
                                                    {{ $doc['is_uploaded'] ? __('pmb.journey.documents_card.reupload_button') : __('pmb.journey.documents_card.upload_button') }}
                                                </x-filament::button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($this->periodGuidance['finalization_info'])
                            <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; border: 1px solid rgba(79, 70, 229, 0.25); background: rgba(79, 70, 229, 0.05); font-size: 0.85rem;">
                                <div style="font-weight: 700; margin-bottom: 0.35rem;">{{ __('pmb.journey.dynamic_rules.finalization_info_heading') }}</div>
                                <div class="prose prose-sm max-w-none dark:prose-invert">{!! $this->periodGuidance['finalization_info'] !!}</div>
                            </div>
                        @endif

                        @if ($this->periodGuidance['finalization_closed_message'])
                            <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; background: rgba(244, 63, 94, 0.1); font-size: 0.85rem;">
                                {{ $this->periodGuidance['finalization_closed_message'] }}
                            </div>
                        @endif

                        @if ($this->canFinalizeApplication)
                            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; border-top: 1px solid rgba(148, 163, 184, 0.25); padding-top: 1rem;">
                                <x-filament::button
                                    wire:click="finalizeApplication"
                                    color="success"
                                    icon="heroicon-o-paper-airplane"
                                >
                                    {{ __('pmb.journey.biodata_card.finalize_button') }}
                                </x-filament::button>
                            </div>
                        @endif
                    </div>
                @endif
            </x-filament::section>
        @endif

        <!-- STEP 4: Selection Result & Re-Registration -->
        @if ($activeStep === 4)
            <x-filament::section
                :heading="__('pmb.journey.steps.selection.title')"
                :description="__('pmb.journey.steps.selection.description')"
                icon="heroicon-o-trophy"
                icon-color="primary"
            >
                @if ($this->selectionSummary['stage'] === 'passed')
                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <div style="border-radius: 0.875rem; padding: 1.25rem; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35);">
                            <div style="font-size: 1.05rem; font-weight: 800;">
                                {{ __('pmb.journey.selection_card.passed_title') }}
                            </div>
                            <p style="margin-top: 0.35rem; font-size: 0.9rem;">
                                {{ __('pmb.journey.selection_card.passed_desc', ['program' => $this->selectionSummary['accepted_program_name']]) }}
                            </p>
                            @if ($this->selectionSummary['score'])
                                <div style="margin-top: 0.5rem; font-size: 0.85rem; font-weight: 600;">
                                    {{ __('pmb.journey.selection_card.score_label') }}: {{ $this->selectionSummary['score'] }}
                                </div>
                            @endif
                            @if ($this->selectionSummary['accepted_info'])
                                <div class="prose prose-sm max-w-none dark:prose-invert" style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid rgba(16, 185, 129, 0.3);">
                                    {!! $this->selectionSummary['accepted_info'] !!}
                                </div>
                            @endif
                        </div>

                        @if ($this->periodGuidance['reregistration_closed_message'])
                            <div style="border-radius: 0.75rem; padding: 0.875rem 1rem; background: rgba(245, 158, 11, 0.14); font-size: 0.875rem;">
                                {{ $this->periodGuidance['reregistration_closed_message'] }}
                            </div>
                        @endif

                        <div>
                            <h3 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 0.75rem;">
                                {{ __('pmb.journey.selection_card.rereg_heading') }}
                            </h3>

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem;">
                                <div style="border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3); padding: 1rem;">
                                    <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('pmb.journey.selection_card.rereg_payment_label') }}</div>
                                    <div style="margin-top: 0.35rem; font-weight: 700;">{{ $this->reregInvoiceSummary['total_payable_label'] }}</div>
                                    <div style="margin-top: 0.5rem;">
                                        <x-filament::badge :color="$this->reregInvoiceSummary['status_color']">
                                            {{ $this->reregInvoiceSummary['status_label'] }}
                                        </x-filament::badge>
                                    </div>
                                </div>

                                <div style="border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3); padding: 1rem;">
                                    <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('pmb.journey.selection_card.rereg_docs_label') }}</div>
                                    <div style="margin-top: 0.35rem; font-weight: 700;">
                                        {{ $this->selectionSummary['rereg_docs_verified'] }} / {{ $this->selectionSummary['rereg_docs_required'] }}
                                    </div>
                                    <div style="margin-top: 0.5rem;">
                                        <x-filament::button size="xs" color="gray" outlined wire:click="selectStep(3)">
                                            {{ __('pmb.journey.steps.documents.short') }}
                                        </x-filament::button>
                                    </div>
                                </div>

                                <div style="border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3); padding: 1rem;">
                                    <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('pmb.journey.selection_card.rereg_overall_label') }}</div>
                                    <div style="margin-top: 0.5rem;">
                                        <x-filament::badge :color="$this->selectionSummary['is_reregistered'] ? 'success' : 'warning'">
                                            {{ $this->selectionSummary['is_reregistered'] ? __('pmb.journey.selection_card.rereg_complete') : __('pmb.journey.selection_card.rereg_incomplete') }}
                                        </x-filament::badge>
                                    </div>
                                </div>
                            </div>

                            @if ($this->reregInvoiceSummary['can_pay_midtrans'] || $this->reregInvoiceSummary['can_manual_transfer'])
                                <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1rem;">
                                    @if ($this->reregInvoiceSummary['can_pay_midtrans'])
                                        <x-filament::button
                                            wire:click="payInvoiceWithMidtrans({{ $this->reregInvoiceSummary['invoice_id'] }})"
                                            color="primary"
                                            icon="heroicon-o-credit-card"
                                        >
                                            {{ __('pmb.journey.payment_card.pay_now') }}
                                        </x-filament::button>
                                    @endif

                                    @if ($this->reregInvoiceSummary['can_manual_transfer'])
                                        <x-filament::button
                                            wire:click="mountAction('uploadManualProof', { invoice_id: {{ $this->reregInvoiceSummary['invoice_id'] }} })"
                                            color="gray"
                                            outlined
                                            icon="heroicon-o-arrow-up-tray"
                                        >
                                            {{ __('pmb.journey.payment_card.upload_proof') }}
                                        </x-filament::button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @elseif ($this->selectionSummary['stage'] === 'failed')
                    <div style="border-radius: 0.875rem; padding: 1.25rem; background: rgba(244, 63, 94, 0.1); border: 1px solid rgba(244, 63, 94, 0.3);">
                        <div style="font-weight: 800;">{{ __('pmb.journey.selection_card.failed_title') }}</div>
                        <p style="margin-top: 0.35rem; font-size: 0.9rem;">{{ __('pmb.journey.selection_card.failed_desc') }}</p>
                        @if ($this->selectionSummary['notes'])
                            <p style="margin-top: 0.5rem; font-size: 0.85rem; opacity: 0.85;">{{ $this->selectionSummary['notes'] }}</p>
                        @endif
                        @if ($this->selectionSummary['rejected_info'])
                            <div class="prose prose-sm max-w-none dark:prose-invert" style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid rgba(244, 63, 94, 0.25);">
                                {!! $this->selectionSummary['rejected_info'] !!}
                            </div>
                        @endif
                    </div>
                @elseif ($this->selectionSummary['stage'] === 'awaiting_announcement')
                    <div style="border-radius: 0.875rem; padding: 1.25rem; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.35);">
                        <div style="font-weight: 800;">{{ __('pmb.journey.dynamic_rules.awaiting_announcement_title') }}</div>
                        <p style="margin-top: 0.35rem; font-size: 0.9rem;">
                            {{ __('pmb.journey.dynamic_rules.awaiting_announcement_desc', ['datetime' => $this->selectionSummary['announcement_at_label']]) }}
                        </p>
                    </div>
                @elseif ($this->selectionSummary['stage'] === 'review')
                    <div style="border-radius: 0.875rem; padding: 1.25rem; background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.3);">
                        <div style="font-weight: 800;">{{ __('pmb.journey.selection_card.review_title') }}</div>
                        <p style="margin-top: 0.35rem; font-size: 0.9rem;">{{ __('pmb.journey.selection_card.review_desc') }}</p>
                    </div>
                @else
                    <div style="border-radius: 0.875rem; padding: 1.25rem; background: rgba(148, 163, 184, 0.12);">
                        <div style="font-weight: 700;">{{ __('pmb.journey.selection_card.pending_title') }}</div>
                        <p style="margin-top: 0.35rem; font-size: 0.9rem;">{{ __('pmb.journey.selection_card.pending_desc') }}</p>
                    </div>
                @endif

                @if ($this->periodGuidance['has_exam_card_notices'] && in_array($this->selectionSummary['stage'], ['review', 'awaiting_announcement', 'passed'], true))
                    <div style="margin-top: 1.25rem; border-radius: 0.875rem; padding: 1.25rem; border: 1px solid rgba(148, 163, 184, 0.35); display: flex; flex-direction: column; gap: 0.875rem;">
                        <div style="font-size: 0.95rem; font-weight: 800;">
                            {{ __('pmb.journey.dynamic_rules.exam_card_heading') }}
                        </div>

                        @if ($this->periodGuidance['exam_card_location_info'])
                            <div>
                                <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; opacity: 0.7;">
                                    {{ __('pmb.journey.dynamic_rules.exam_card_location') }}
                                </div>
                                <div class="prose prose-sm max-w-none dark:prose-invert" style="margin-top: 0.25rem;">
                                    {!! $this->periodGuidance['exam_card_location_info'] !!}
                                </div>
                            </div>
                        @endif

                        @if ($this->periodGuidance['exam_card_lateness_info'])
                            <div>
                                <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; opacity: 0.7;">
                                    {{ __('pmb.journey.dynamic_rules.exam_card_lateness') }}
                                </div>
                                <div class="prose prose-sm max-w-none dark:prose-invert" style="margin-top: 0.25rem;">
                                    {!! $this->periodGuidance['exam_card_lateness_info'] !!}
                                </div>
                            </div>
                        @endif

                        @if ($this->periodGuidance['exam_card_notes_info'])
                            <div>
                                <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; opacity: 0.7;">
                                    {{ __('pmb.journey.dynamic_rules.exam_card_notes') }}
                                </div>
                                <div class="prose prose-sm max-w-none dark:prose-invert" style="margin-top: 0.25rem;">
                                    {!! $this->periodGuidance['exam_card_notes_info'] !!}
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </x-filament::section>
        @endif

        <!-- STEP 5: Enrollment Status & Official NIM -->
        @if ($activeStep === 5)
            <x-filament::section
                :heading="__('pmb.journey.steps.enrollment.title')"
                :description="__('pmb.journey.steps.enrollment.description')"
                icon="heroicon-o-academic-cap"
                icon-color="primary"
            >
                @if ($this->enrollmentSummary['stage'] === 'enrolled')
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <div style="border-radius: 0.875rem; padding: 1.5rem; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35);">
                            <div style="font-size: 1.1rem; font-weight: 800;">
                                {{ __('pmb.journey.enrollment_card.enrolled_title') }}
                            </div>
                            <p style="margin-top: 0.35rem; font-size: 0.9rem;">
                                {{ __('pmb.journey.enrollment_card.enrolled_desc') }}
                            </p>

                            <div style="margin-top: 1.25rem; display: inline-flex; flex-direction: column; border-radius: 0.75rem; padding: 0.875rem 1.25rem; background: rgba(255, 255, 255, 0.75); color: #0f172a;">
                                <span style="font-size: 0.75rem; font-weight: 600; text-transform: uppercase; opacity: 0.7;">
                                    {{ __('pmb.journey.enrollment_card.nim_label') }}
                                </span>
                                <span style="font-size: 1.75rem; font-weight: 800; letter-spacing: 0.04em;">
                                    {{ $this->enrollmentSummary['nim'] }}
                                </span>
                                <span style="font-size: 0.8rem; font-weight: 600; margin-top: 0.15rem;">
                                    {{ $this->enrollmentSummary['program_name'] }}
                                </span>
                            </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                            <x-filament::button
                                tag="a"
                                :href="$this->enrollmentSummary['student_portal_url']"
                                color="success"
                                icon="heroicon-o-academic-cap"
                            >
                                {{ __('pmb.journey.enrollment_card.open_student_portal') }}
                            </x-filament::button>

                            <x-filament::button
                                tag="a"
                                :href="$this->enrollmentSummary['gate_url']"
                                color="gray"
                                outlined
                                icon="heroicon-o-squares-2x2"
                            >
                                {{ __('pmb.journey.enrollment_card.open_gate_launcher') }}
                            </x-filament::button>
                        </div>
                    </div>
                @elseif ($this->enrollmentSummary['stage'] === 'nim_draft')
                    <div style="border-radius: 0.875rem; padding: 1.5rem; background: rgba(79, 70, 229, 0.08); border: 1px solid rgba(79, 70, 229, 0.3);">
                        <div style="font-size: 1.05rem; font-weight: 800;">
                            {{ __('pmb.journey.enrollment_card.nim_draft_title') }}
                        </div>
                        <p style="margin-top: 0.35rem; font-size: 0.9rem;">
                            {{ __('pmb.journey.enrollment_card.nim_draft_desc') }}
                        </p>
                        <div style="margin-top: 1rem; font-size: 1.5rem; font-weight: 800; letter-spacing: 0.04em;">
                            {{ $this->enrollmentSummary['nim'] }}
                        </div>
                    </div>
                @else
                    <div style="border-radius: 0.875rem; padding: 1.25rem; background: rgba(148, 163, 184, 0.12);">
                        <div style="font-weight: 700;">{{ __('pmb.journey.enrollment_card.waiting_title') }}</div>
                        <p style="margin-top: 0.35rem; font-size: 0.9rem;">{{ __('pmb.journey.enrollment_card.waiting_desc') }}</p>
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
