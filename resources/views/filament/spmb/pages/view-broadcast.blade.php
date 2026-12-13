<!-- Native Filament 5 2-Column SPMB Broadcast Workspace (Select Recipients + Broadcast Detail & Dispatch) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(22rem, 1fr)); gap: 1.5rem; align-items: start;">
        <!-- Left Column: Select Recipients (Pilih Penerima) -->
        <x-filament::section
            :heading="__('spmb.broadcasts.view.select_recipients_heading')"
            icon="heroicon-o-user-plus"
            icon-color="primary"
        >
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <!-- Filter Controls -->
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <div>
                        <label for="broadcast-recipient-type" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                            {{ __('spmb.broadcasts.filters.recipient_type') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select
                                id="broadcast-recipient-type"
                                wire:model.live="recipientType"
                            >
                                @foreach ($this->recipientTypeOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label for="broadcast-track-filter" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                            {{ __('spmb.broadcasts.filters.registration_period') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select
                                id="broadcast-track-filter"
                                wire:model.live="selectedTrackId"
                            >
                                <option value="">{{ __('spmb.broadcasts.filters.all_periods') }}</option>
                                @foreach ($this->trackOptions as $track)
                                    <option value="{{ $track['id'] }}">{{ $track['label'] }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label for="broadcast-status-filter" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                            {{ __('spmb.broadcasts.filters.applicant_status') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select
                                id="broadcast-status-filter"
                                wire:model.live="selectedStatus"
                            >
                                <option value="">{{ __('spmb.broadcasts.filters.all') }}</option>
                                @foreach ($this->statusOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label for="broadcast-search-input" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                            {{ __('spmb.broadcasts.filters.search_label') }}
                        </label>
                        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                            <x-filament::input
                                id="broadcast-search-input"
                                type="search"
                                wire:model.live.debounce.300ms="search"
                                :placeholder="__('spmb.broadcasts.filters.search_placeholder')"
                            />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <!-- Scrollable Candidate Checklist with Select All -->
                <div style="border: 1px solid rgba(148, 163, 184, 0.35); border-radius: 0.75rem; overflow: hidden;">
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.85rem; border-bottom: 1px solid rgba(148, 163, 184, 0.3); background: rgba(148, 163, 184, 0.08);">
                        <label style="display: inline-flex; align-items: center; gap: 0.55rem; font-size: 0.825rem; font-weight: 700; cursor: pointer;">
                            <x-filament::input.checkbox wire:model.live="selectAll" />
                            <span>{{ __('spmb.broadcasts.view.select_all') }}</span>
                        </label>
                        <x-filament::badge color="gray" size="sm">
                            {{ count($selectedCandidateIds) }} {{ __('spmb.broadcasts.view.selected_suffix') }}
                        </x-filament::badge>
                    </div>

                    @if ($this->candidateRows === [])
                        <div style="padding: 1.5rem;">
                            <x-filament::empty-state
                                icon="heroicon-o-users"
                                :heading="__('spmb.broadcasts.view.empty_candidates_heading')"
                                :description="__('spmb.broadcasts.view.empty_candidates_description')"
                            />
                        </div>
                    @else
                        <div style="max-height: 22rem; overflow-y: auto; display: flex; flex-direction: column;">
                            @foreach ($this->candidateRows as $candidate)
                                <label
                                    wire:key="broadcast-candidate-{{ $candidate['type'] }}-{{ $candidate['id'] }}"
                                    style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; padding: 0.65rem 0.85rem; border-bottom: 1px solid rgba(148, 163, 184, 0.2); cursor: pointer;"
                                >
                                    <span style="display: flex; align-items: flex-start; gap: 0.6rem;">
                                        <x-filament::input.checkbox
                                            wire:model.live="selectedCandidateIds"
                                            value="{{ $candidate['id'] }}"
                                        />
                                        <span>
                                            <span style="display: block; font-size: 0.84rem; font-weight: 600; line-height: 1.35;">
                                                {{ $candidate['display_label'] }}
                                            </span>
                                            <span style="display: block; font-size: 0.75rem; opacity: 0.72; margin-top: 0.1rem;">
                                                {{ $candidate['email'] ?: __('spmb.broadcasts.view.no_email') }}
                                            </span>
                                        </span>
                                    </span>

                                    @if ($candidate['is_added'])
                                        <x-filament::badge color="success" size="xs">
                                            {{ __('spmb.broadcasts.view.already_added') }}
                                        </x-filament::badge>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Search Summary Footer + Add to Recipients Button -->
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding-top: 0.25rem;">
                    <span style="font-size: 0.84rem; font-weight: 600;">
                        {{ __('spmb.broadcasts.view.search_results_count', ['count' => $this->candidateTotalCount]) }}
                    </span>

                    <x-filament::button
                        wire:click="addSelectedRecipients"
                        color="primary"
                        size="sm"
                        icon="heroicon-o-plus"
                    >
                        {{ __('spmb.broadcasts.actions.add_to_recipients') }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        <!-- Right Column: Broadcast Detail & Dispatch -->
        <x-filament::section
            :heading="__('spmb.broadcasts.view.detail_heading')"
            icon="heroicon-o-megaphone"
            icon-color="primary"
        >
            <x-slot name="afterHeader">
                <x-filament::badge :color="$this->broadcastStatusColor" size="sm">
                    {{ $this->broadcastStatusLabel }}
                </x-filament::badge>
            </x-slot>

            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <!-- Key-Value Title & Body Summary -->
                <dl style="display: flex; flex-direction: column; gap: 0.9rem; margin: 0;">
                    <div style="border-bottom: 1px solid rgba(148, 163, 184, 0.25); padding-bottom: 0.75rem;">
                        <dt style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.7; margin-bottom: 0.25rem;">
                            {{ __('spmb.broadcasts.fields.title') }}
                        </dt>
                        <dd style="margin: 0; font-size: 0.95rem; font-weight: 700;">
                            {{ $this->record->title }}
                        </dd>
                    </div>

                    <div style="border-bottom: 1px solid rgba(148, 163, 184, 0.25); padding-bottom: 0.75rem;">
                        <dt style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.7; margin-bottom: 0.35rem;">
                            {{ __('spmb.broadcasts.fields.body') }}
                        </dt>
                        <dd style="margin: 0; font-size: 0.875rem; line-height: 1.65; white-space: pre-line;">{{ $this->record->body }}</dd>
                    </div>
                </dl>

                <!-- Delivery Summary Section (Pengiriman) -->
                <div style="border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.75rem; padding: 0.9rem 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.75; margin-bottom: 0.65rem;">
                        {{ __('spmb.broadcasts.sections.delivery') }}
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                            <span style="font-size: 0.84rem;">{{ __('spmb.broadcasts.fields.send_email') }}</span>
                            <x-filament::badge :color="$this->record->send_email ? 'success' : 'gray'" size="sm">
                                <span style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                    <x-filament::icon
                                        :icon="$this->record->send_email ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle'"
                                        :size="\Filament\Support\Enums\IconSize::Small"
                                    />
                                    <span>{{ $this->record->send_email ? __('spmb.broadcasts.view.yes') : __('spmb.broadcasts.view.no') }}</span>
                                </span>
                            </x-filament::badge>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                            <span style="font-size: 0.84rem;">{{ __('spmb.broadcasts.view.emails_sent') }}</span>
                            <x-filament::badge color="info" size="sm">
                                {{ number_format((int) $this->record->sent_count) }}
                            </x-filament::badge>
                        </div>
                    </div>
                </div>

                <!-- Total Recipients Section (Total) -->
                <div style="border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.75rem; padding: 0.9rem 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.75; margin-bottom: 0.5rem;">
                        {{ __('spmb.broadcasts.sections.total') }}
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                        <span style="font-size: 0.875rem; font-weight: 600;">
                            {{ __('spmb.broadcasts.columns.total_recipients') }}
                        </span>
                        <span style="font-size: 1.35rem; font-weight: 800;">
                            {{ number_format((int) $this->record->total_recipients) }}
                        </span>
                    </div>
                </div>

                <!-- Bottom Action Buttons (View Recipients + Send / Resend Broadcast) -->
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.75rem; padding-top: 0.35rem;">
                    {{ $this->viewRecipientsAction }}

                    @if ($this->hasUnsentRecipients || ! $this->hasSentRecipients)
                        {{ $this->sendBroadcastAction }}
                    @endif

                    @if ($this->hasSentRecipients)
                        {{ $this->resendBroadcastAction }}
                    @endif
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
