<!-- Native Filament 5 One Day Service (ODS) Custom Page on /spmb/one-day-service -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Top 4-column filter bar -->
        <x-filament::section
            :heading="__('spmb.ods.filters.heading')"
            icon="heroicon-o-funnel"
            icon-color="primary"
        >
            @if ($this->hasActiveFilters)
                <x-slot name="afterHeader">
                    <x-filament::button
                        wire:click="resetFilters"
                        size="xs"
                        color="gray"
                        outlined
                        icon="heroicon-o-arrow-path"
                    >
                        {{ __('spmb.ods.filters.reset') }}
                    </x-filament::button>
                </x-slot>
            @endif

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: 1rem;">
                <div>
                    <label for="ods-period-filter" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('spmb.ods.filters.period') }}
                    </label>
                    <select
                        id="ods-period-filter"
                        wire:model.live="selectedPeriodId"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        <option value="">{{ __('spmb.ods.filters.all_periods') }}</option>
                        @foreach ($this->periodOptions as $period)
                            <option value="{{ $period['id'] }}">{{ $period['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ods-wave-filter" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('spmb.ods.filters.wave') }}
                    </label>
                    <select
                        id="ods-wave-filter"
                        wire:model.live="selectedWaveId"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        <option value="">{{ __('spmb.ods.filters.all_waves') }}</option>
                        @foreach ($this->waveOptions as $wave)
                            <option value="{{ $wave['id'] }}">{{ $wave['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ods-track-filter" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('spmb.ods.filters.track') }}
                    </label>
                    <select
                        id="ods-track-filter"
                        wire:model.live="selectedTrackId"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        <option value="">{{ __('spmb.ods.filters.all_tracks') }}</option>
                        @foreach ($this->trackOptions as $track)
                            <option value="{{ $track['id'] }}">{{ $track['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ods-learning-system-filter" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('spmb.ods.filters.learning_system') }}
                    </label>
                    <select
                        id="ods-learning-system-filter"
                        wire:model.live="selectedLearningSystem"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        <option value="">{{ __('spmb.ods.filters.all_learning_systems') }}</option>
                        @foreach ($this->learningSystemOptions as $system)
                            <option value="{{ $system }}">{{ $system }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-filament::section>

        <!-- 4 Clickable Stage Cards showing live filtered counts and pending warning badges -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem;">
            @foreach ($this->stageCards as $card)
                <button
                    type="button"
                    wire:key="ods-stage-card-{{ $card['key'] }}"
                    wire:click="selectStage('{{ $card['key'] }}')"
                    style="text-align: left; border-radius: 0.875rem; padding: 1.125rem 1.25rem; border: 1.5px solid {{ $card['is_active'] ? 'rgb(79, 70, 229)' : 'rgba(148, 163, 184, 0.35)' }}; background: {{ $card['is_active'] ? 'rgba(79, 70, 229, 0.08)' : 'transparent' }}; cursor: pointer; display: flex; flex-direction: column; gap: 0.75rem; transition: border-color 150ms ease;"
                >
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                        <span style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 700;">
                            <x-filament::icon :icon="$card['icon']" :size="\Filament\Support\Enums\IconSize::Medium" />
                            <span>{{ $card['title'] }}</span>
                        </span>
                        <span style="font-size: 1.5rem; font-weight: 800; line-height: 1;">
                            {{ number_format($card['count']) }}
                        </span>
                    </div>

                    <div>
                        <x-filament::badge :color="$card['badge_color']" size="sm">
                            {{ $card['badge_label'] }}
                        </x-filament::badge>
                    </div>
                </button>
            @endforeach
        </div>

        <!-- Stage Workspace Section with native Filament Tabs, Search, and Stage-Specific Table -->
        <x-filament::section>
            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <!-- Sub-tabs + Search + Stage 1 CSV Export -->
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
                    <x-filament::tabs>
                        @foreach ($this->subTabs as $tab)
                            <x-filament::tabs.item
                                wire:key="ods-subtab-{{ $activeStage }}-{{ $tab['key'] }}"
                                :active="$tab['is_active']"
                                :badge="$tab['count']"
                                :badge-color="$tab['color']"
                                wire:click="selectSubTab('{{ $tab['key'] }}')"
                            >
                                {{ $tab['label'] }}
                            </x-filament::tabs.item>
                        @endforeach
                    </x-filament::tabs>

                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="{{ __('spmb.ods.search_placeholder') }}"
                            style="min-width: 16rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.45rem 0.75rem; font-size: 0.85rem; background: transparent;"
                        >

                        @if ($activeStage === 'interests')
                            <x-filament::button
                                wire:click="exportContactsCsv"
                                color="success"
                                outlined
                                size="sm"
                                icon="heroicon-o-arrow-down-tray"
                            >
                                {{ __('spmb.ods.export_contacts') }}
                            </x-filament::button>
                        @endif
                    </div>
                </div>

                <!-- STAGE 1: Peminat (Prospective Leads) -->
                @if ($activeStage === 'interests')
                    @if ($this->interestRows === [])
                        <x-filament::empty-state
                            icon="heroicon-o-user-group"
                            :heading="__('spmb.ods.stages.interests.title')"
                            :description="__('spmb.ods.empty_state')"
                        />
                    @else
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                                <thead>
                                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.name') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.contact') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.school') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.channel') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.program') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.status') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->interestRows as $row)
                                        <tr wire:key="ods-interest-{{ $row['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="font-weight: 700;">{{ $row['full_name'] }}</div>
                                                <div style="font-size: 0.75rem; opacity: 0.7;">{{ $row['created_at_label'] }}</div>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="font-weight: 600;">{{ $row['whatsapp_number'] }}</div>
                                                <div style="font-size: 0.75rem; opacity: 0.75;">{{ $row['email'] }}</div>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">{{ $row['school_origin'] }}</td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="font-weight: 600;">{{ $row['track_name'] }}</div>
                                                <div style="font-size: 0.75rem; opacity: 0.75;">{{ $row['degree_level'] }} • {{ $row['planned_entry_year'] }}</div>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div>{{ $row['first_program'] }}</div>
                                                @if ($row['second_program'])
                                                    <div style="font-size: 0.75rem; opacity: 0.75;">{{ $row['second_program'] }}</div>
                                                @endif
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <x-filament::badge :color="$row['is_contacted'] ? 'success' : 'warning'" size="sm">
                                                    {{ $row['is_contacted'] ? __('spmb.ods.badges.contacted') : __('spmb.ods.badges.uncontacted') }}
                                                </x-filament::badge>
                                                @if ($row['contacted_at_label'])
                                                    <div style="font-size: 0.72rem; opacity: 0.7; margin-top: 0.25rem;">{{ $row['contacted_at_label'] }}</div>
                                                @endif
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <x-filament::button
                                                    wire:click="toggleInterestContacted({{ $row['id'] }})"
                                                    :color="$row['is_contacted'] ? 'gray' : 'success'"
                                                    size="sm"
                                                    :icon="$row['is_contacted'] ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle'"
                                                    :tooltip="$row['is_contacted'] ? __('spmb.ods.actions.mark_uncontacted') : __('spmb.ods.actions.mark_contacted')"
                                                    label-sr-only
                                                >
                                                    {{ $row['is_contacted'] ? __('spmb.ods.actions.mark_uncontacted') : __('spmb.ods.actions.mark_contacted') }}
                                                </x-filament::button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif

                <!-- STAGE 2: Pendaftar (Quick Registration Verification) -->
                @if ($activeStage === 'applicants')
                    @if ($this->applicantRows === [])
                        <x-filament::empty-state
                            icon="heroicon-o-document-check"
                            :heading="__('spmb.ods.stages.applicants.title')"
                            :description="__('spmb.ods.empty_state')"
                        />
                    @else
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                                <thead>
                                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.name') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.channel') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.program') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.documents') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.status') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->applicantRows as $row)
                                        <tr wire:key="ods-applicant-{{ $row['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="display: flex; align-items: center; gap: 0.6rem;">
                                                    <x-filament::badge color="primary" size="sm">{{ $row['initials'] }}</x-filament::badge>
                                                    <div>
                                                        <div style="font-weight: 700;">{{ $row['full_name'] }}</div>
                                                        <div style="font-size: 0.75rem; font-family: monospace; opacity: 0.75;">{{ $row['registration_number'] }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">{{ $row['channel'] ?: '-' }}</td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div>{{ $row['first_program'] }}</div>
                                                @if ($row['second_program'])
                                                    <div style="font-size: 0.75rem; opacity: 0.75;">{{ $row['second_program'] }}</div>
                                                @endif
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">{{ $row['docs_label'] }}</td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <x-filament::badge :color="$row['status_color']" size="sm">
                                                    {{ $row['status_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                @if ($row['can_verify'])
                                                    <x-filament::button
                                                        wire:click="mountAction('verifyApplicant', { applicant_id: {{ $row['id'] }} })"
                                                        color="success"
                                                        size="sm"
                                                        icon="heroicon-o-check-badge"
                                                        :tooltip="__('spmb.ods.actions.verify_applicant')"
                                                        label-sr-only
                                                    >
                                                        {{ __('spmb.ods.actions.verify_applicant') }}
                                                    </x-filament::button>
                                                @else
                                                    <x-filament::badge color="success" size="sm">
                                                        {{ $row['status_label'] }}
                                                    </x-filament::badge>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif

                <!-- STAGE 3: Peserta Seleksi (Quick One-Click Pass/Fail) -->
                @if ($activeStage === 'selection')
                    @if ($this->selectionRows === [])
                        <x-filament::empty-state
                            icon="heroicon-o-clipboard-document-check"
                            :heading="__('spmb.ods.stages.selection.title')"
                            :description="__('spmb.ods.empty_state')"
                        />
                    @else
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                                <thead>
                                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.name') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.channel') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.program') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.status') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->selectionRows as $row)
                                        <tr wire:key="ods-selection-{{ $row['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="display: flex; align-items: center; gap: 0.6rem;">
                                                    <x-filament::badge color="primary" size="sm">{{ $row['initials'] }}</x-filament::badge>
                                                    <div>
                                                        <div style="font-weight: 700;">{{ $row['full_name'] }}</div>
                                                        <div style="font-size: 0.75rem; font-family: monospace; opacity: 0.75;">{{ $row['registration_number'] }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">{{ $row['channel'] ?: '-' }}</td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div>{{ $row['accepted_program'] ?? $row['first_program'] }}</div>
                                                @if ($row['second_program'])
                                                    <div style="font-size: 0.75rem; opacity: 0.75;">{{ $row['second_program'] }}</div>
                                                @endif
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <x-filament::badge :color="$row['status_color']" size="sm">
                                                    {{ $row['status_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                @if ($row['can_decide'])
                                                    <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                                        <x-filament::button
                                                            wire:click="quickPassApplicant({{ $row['id'] }})"
                                                            color="success"
                                                            size="sm"
                                                            icon="heroicon-o-check-circle"
                                                            :tooltip="__('spmb.ods.actions.quick_pass')"
                                                            label-sr-only
                                                        >
                                                            {{ __('spmb.ods.actions.quick_pass') }}
                                                        </x-filament::button>
                                                        <x-filament::button
                                                            wire:click="quickFailApplicant({{ $row['id'] }})"
                                                            color="danger"
                                                            size="sm"
                                                            icon="heroicon-o-x-circle"
                                                            :tooltip="__('spmb.ods.actions.quick_fail')"
                                                            label-sr-only
                                                        >
                                                            {{ __('spmb.ods.actions.quick_fail') }}
                                                        </x-filament::button>
                                                    </div>
                                                @else
                                                    <x-filament::badge color="success" size="sm">
                                                        {{ $row['status_label'] }}
                                                    </x-filament::badge>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif

                <!-- STAGE 4: Daftar Ulang (Re-Registration Verification & Fast ODS NIM Generation) -->
                @if ($activeStage === 'reregistration')
                    @if ($this->reregistrationRows === [])
                        <x-filament::empty-state
                            icon="heroicon-o-academic-cap"
                            :heading="__('spmb.ods.stages.reregistration.title')"
                            :description="__('spmb.ods.empty_state')"
                        />
                    @else
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                                <thead>
                                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.name') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.program') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.payment') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.documents') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.nim') }}</th>
                                        <th style="padding: 0.65rem 0.5rem;">{{ __('spmb.ods.columns.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->reregistrationRows as $row)
                                        <tr wire:key="ods-rereg-{{ $row['id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="display: flex; align-items: center; gap: 0.6rem;">
                                                    <x-filament::badge color="primary" size="sm">{{ $row['initials'] }}</x-filament::badge>
                                                    <div>
                                                        <div style="font-weight: 700;">{{ $row['full_name'] }}</div>
                                                        <div style="font-size: 0.75rem; font-family: monospace; opacity: 0.75;">{{ $row['registration_number'] }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="font-weight: 600;">{{ $row['accepted_program'] }}</div>
                                                <div style="font-size: 0.75rem; opacity: 0.75;">{{ $row['channel'] }}</div>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <x-filament::badge :color="$row['fee_color']" size="sm">
                                                    {{ $row['fee_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">{{ $row['docs_label'] }}</td>
                                            <td style="padding: 0.65rem 0.5rem; font-family: monospace; font-weight: 700;">
                                                {{ $row['nim'] ?: '-' }}
                                            </td>
                                            <td style="padding: 0.65rem 0.5rem;">
                                                <div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">
                                                    @if ($row['can_verify_docs'])
                                                        <x-filament::button
                                                            wire:click="mountAction('verifyReregistration', { applicant_id: {{ $row['id'] }} })"
                                                            color="info"
                                                            size="sm"
                                                            icon="heroicon-o-document-check"
                                                            :tooltip="__('spmb.ods.actions.verify_reregistration')"
                                                            label-sr-only
                                                        >
                                                            {{ __('spmb.ods.actions.verify_reregistration') }}
                                                        </x-filament::button>
                                                    @endif

                                                    @if ($row['can_generate_nim'])
                                                        <x-filament::button
                                                            wire:click="quickGenerateNim({{ $row['id'] }})"
                                                            color="success"
                                                            size="sm"
                                                            icon="heroicon-o-identification"
                                                            :tooltip="__('spmb.ods.actions.generate_nim')"
                                                            label-sr-only
                                                        >
                                                            {{ __('spmb.ods.actions.generate_nim') }}
                                                        </x-filament::button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif
            </div>
        </x-filament::section>
    </div>

    <!-- Native Filament Modal Container for Stage 2 & Stage 4 Verification Modals -->
    <x-filament-actions::modals />
</x-filament-panels::page>
