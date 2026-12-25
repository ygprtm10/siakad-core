<!-- Logic-free Finalisasi Mata Kuliah (Finalisasi MK Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Filter, Search & Edit-Mode Toolbar -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; width: 100%; min-width: 0;">
                <div style="flex: 1 1 320px; min-width: 0;">
                    {{ $this->form }}
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; padding-bottom: 0.125rem;">
                    @if (filled($this->searchQuery))
                        <x-filament::button
                            color="gray"
                            icon="heroicon-m-x-mark"
                            wire:click="resetSearch"
                            type="button"
                        >
                            {{ __('academic.student_finalization.actions.reset_search') }}
                        </x-filament::button>
                    @endif

                    @if (! $this->isEditing)
                        <x-filament::button
                            color="warning"
                            icon="heroicon-m-pencil-square"
                            wire:click="startEditing"
                            type="button"
                        >
                            {{ __('academic.student_finalization.actions.edit') }}
                        </x-filament::button>
                    @else
                        <x-filament::button
                            color="success"
                            icon="heroicon-m-check"
                            wire:click="saveFinalization"
                            type="button"
                        >
                            {{ __('academic.student_finalization.actions.save') }}
                        </x-filament::button>

                        <x-filament::button
                            color="gray"
                            icon="heroicon-o-arrow-uturn-left"
                            wire:click="cancelEditing"
                            type="button"
                        >
                            {{ __('academic.student_finalization.actions.cancel') }}
                        </x-filament::button>
                    @endif
                </div>
            </div>
        </x-filament::section>

        <!-- Finalisasi MK Table with KRS Group Header (Native Filament 5 fi-ta-*) -->
        <div class="fi-ta-ctn">
            <div class="fi-ta-main">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table siakad-ta-table" style="min-width: 920px;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 3.25rem;">{{ __('academic.student_finalization.columns.no') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">{{ __('academic.student_finalization.columns.period') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">{{ __('academic.student_finalization.columns.curriculum') }}</th>
                                <th class="fi-ta-header-cell" style="width: 6.5rem;">{{ __('academic.student_finalization.columns.course_code') }}</th>
                                <th class="fi-ta-header-cell">{{ __('academic.student_finalization.columns.course_name') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 3.75rem;">{{ __('academic.student_finalization.columns.credits') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 3.75rem;">{{ __('academic.student_finalization.columns.mandatory_flag') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 4.5rem;">{{ __('academic.student_finalization.columns.grade') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">{{ __('academic.student_finalization.columns.status') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">{{ __('academic.student_finalization.columns.is_used') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">{{ __('academic.student_finalization.columns.is_in_transcript') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="siakad-ta-group-row">
                                <td colspan="11" style="padding: 0.6rem 0.9rem; font-weight: 700;">
                                    {{ __('academic.student_finalization.group_header_krs') }}
                                </td>
                            </tr>
                            @forelse ($this->finalizationViewData['rows'] ?? [] as $row)
                                <tr class="fi-ta-row" wire:key="finalization-row-{{ $row['id'] }}">
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">{{ $row['period_code'] }}</td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['curriculum_year'] }}</td>
                                    <td style="font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                    <td style="white-space: normal;">{{ $row['course_name'] }}</td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                    <td style="text-align: center; font-weight: 600;">{{ $row['mandatory_code'] }}</td>
                                    <td style="text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                                    <td style="text-align: center; white-space: nowrap;">
                                        @if ($row['is_grade_locked'])
                                            <x-filament::badge color="success">{{ $row['lock_status_label'] }}</x-filament::badge>
                                        @else
                                            <x-filament::badge color="warning">{{ $row['lock_status_label'] }}</x-filament::badge>
                                        @endif
                                    </td>
                                    <td style="text-align: center;">
                                        @if ($this->isEditing)
                                            <div style="display: inline-flex; align-items: center; justify-content: center;">
                                                <x-filament::input.checkbox
                                                    wire:model="usedFlags.{{ $row['id'] }}"
                                                />
                                            </div>
                                        @elseif ($row['is_used_in_transcript'])
                                            <x-filament::badge color="success" icon="heroicon-m-check">
                                                {{ __('academic.student_finalization.status.yes') }}
                                            </x-filament::badge>
                                        @else
                                            <x-filament::badge color="danger" icon="heroicon-m-x-mark">
                                                {{ __('academic.student_finalization.status.no') }}
                                            </x-filament::badge>
                                        @endif
                                    </td>
                                    <td style="text-align: center;">
                                        @if ($row['is_in_transcript'])
                                            <x-filament::badge color="success" icon="heroicon-m-check">
                                                {{ __('academic.student_finalization.status.yes') }}
                                            </x-filament::badge>
                                        @else
                                            <x-filament::badge color="danger" icon="heroicon-m-x-mark">
                                                {{ __('academic.student_finalization.status.no') }}
                                            </x-filament::badge>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" style="padding: 1.5rem 0.75rem; text-align: center; opacity: 0.72;">
                                        {{ __('academic.student_finalization.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Native Filament 5 Indeks Prestasi Kumulatif Summary Section -->
        <x-filament::section
            :heading="__('academic.student_finalization.summary.heading')"
            :description="__('academic.student_finalization.summary.description')"
            icon="heroicon-o-academic-cap"
            icon-color="info"
            compact
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 0.75rem; max-width: 540px;">
                <x-filament::section compact>
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.78;">{{ __('academic.student_finalization.summary.total_bobot') }}</div>
                    <div style="font-size: 1.125rem; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                        {{ $this->finalizationViewData['summary']['total_bobot_formatted'] ?? '0,00' }}
                    </div>
                </x-filament::section>
                <x-filament::section compact>
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.78;">{{ __('academic.student_finalization.summary.passed_sks') }}</div>
                    <div style="font-size: 1.125rem; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                        {{ $this->finalizationViewData['summary']['passed_sks'] ?? 0 }}
                    </div>
                </x-filament::section>
                <x-filament::section compact>
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.78;">{{ __('academic.student_finalization.summary.passed_ipk') }}</div>
                    <div style="font-size: 1.125rem; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                        {{ $this->finalizationViewData['summary']['passed_ipk_formatted'] ?? '0,00' }}
                    </div>
                </x-filament::section>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
