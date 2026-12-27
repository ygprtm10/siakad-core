<!-- Logic-free Tambah / Ubah SK Yudisium page (100% native Filament 5 components & neutral fi-ta-* surfaces) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <form wire:submit="saveDecree" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%;">
            {{ $this->form }}

            <x-filament::section
                :heading="__('yudisium.decree.form.participants_section', ['count' => count($this->selectedApplicationIds)])"
                style="min-width: 0; width: 100%;"
            >
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <x-filament::callout
                        color="info"
                        icon="heroicon-o-information-circle"
                        :description="__('yudisium.decree.form.participants_notice')"
                    />

                    @if (filled($this->participantError))
                        <x-filament::callout
                            color="danger"
                            icon="heroicon-o-exclamation-circle"
                            :description="$this->participantError"
                        />
                    @endif

                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                        <div style="width: 100%; max-width: 22rem;">
                            <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                                <x-filament::input
                                    type="search"
                                    wire:model.live.debounce.300ms="participantSearch"
                                    :placeholder="__('yudisium.decree.form.search_participants_placeholder')"
                                    :aria-label="__('yudisium.decree.form.search_participants_placeholder')"
                                />
                            </x-filament::input.wrapper>
                        </div>

                        <div style="font-size: 0.8125rem; opacity: 0.75;">
                            {{ __('yudisium.decree.form.pagination.showing', [
                                'from' => $this->participantPagination['from'],
                                'to' => $this->participantPagination['to'],
                                'total' => $this->participantPagination['total'],
                            ]) }}
                        </div>
                    </div>

                    @if (! empty($this->participantRows))
                        <div class="fi-ta-ctn">
                            <div class="fi-ta-main">
                                <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                    <table class="fi-ta-table siakad-ta-table" style="min-width: 52rem; width: 100%;">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 3rem;">
                                                    <x-filament::input.checkbox
                                                        wire:click="toggleSelectAllVisible"
                                                        :checked="$this->allVisibleSelected"
                                                        :aria-label="__('yudisium.decree.form.participants_section', ['count' => count($this->selectedApplicationIds)])"
                                                    />
                                                </th>
                                                <th class="fi-ta-header-cell fi-align-center" style="width: 3.5rem;">
                                                    {{ __('yudisium.decree.form.columns.no') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 8.5rem;">
                                                    {{ __('yudisium.decree.form.columns.nim') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                                    {{ __('yudisium.decree.form.columns.student_name') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 12rem;">
                                                    {{ __('yudisium.decree.form.columns.study_program') }}
                                                </th>
                                                <th class="fi-ta-header-cell fi-align-center" style="min-width: 8rem;">
                                                    {{ __('yudisium.decree.form.columns.entry_period') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="min-width: 13rem;">
                                                    {{ __('yudisium.decree.form.columns.yudisium_period') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($this->participantRows as $row)
                                                <tr class="fi-ta-row" wire:key="decree-participant-row-{{ $row['id'] }}">
                                                    <td style="text-align: center; vertical-align: middle;">
                                                        <x-filament::input.checkbox
                                                            wire:click="toggleApplicationSelection({{ $row['id'] }})"
                                                            :checked="(bool) $row['selected']"
                                                            :aria-label="$row['nim'] . ' - ' . $row['student_name']"
                                                        />
                                                    </td>
                                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                        {{ $row['no'] }}
                                                    </td>
                                                    <td style="font-variant-numeric: tabular-nums; font-weight: 500;">
                                                        {{ $row['nim'] }}
                                                    </td>
                                                    <td style="font-weight: 600; white-space: normal;">
                                                        {{ $row['student_name'] }}
                                                    </td>
                                                    <td style="white-space: normal;">
                                                        {{ $row['study_program'] }}
                                                    </td>
                                                    <td style="text-align: center;">
                                                        {{ $row['entry_period'] }}
                                                    </td>
                                                    <td style="white-space: normal;">
                                                        {{ $row['yudisium_period'] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        @if ($this->participantPagination['last_page'] > 1)
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding-top: 0.25rem;">
                                <span style="font-size: 0.8125rem; opacity: 0.75;">
                                    {{ __('yudisium.decree.form.pagination.page_of', [
                                        'page' => $this->participantPagination['current_page'],
                                        'last' => $this->participantPagination['last_page'],
                                    ]) }}
                                </span>

                                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="gray"
                                        :disabled="$this->participantPagination['current_page'] <= 1"
                                        wire:click="previousParticipantPage"
                                    >
                                        {{ __('yudisium.decree.form.pagination.previous') }}
                                    </x-filament::button>

                                    <x-filament::button
                                        type="button"
                                        size="sm"
                                        color="gray"
                                        :disabled="$this->participantPagination['current_page'] >= $this->participantPagination['last_page']"
                                        wire:click="nextParticipantPage"
                                    >
                                        {{ __('yudisium.decree.form.pagination.next') }}
                                    </x-filament::button>
                                </div>
                            </div>
                        @endif
                    @else
                        <x-filament::callout
                            color="gray"
                            icon="heroicon-o-users"
                            :description="__('yudisium.decree.form.no_participants')"
                        />
                    @endif
                </div>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
