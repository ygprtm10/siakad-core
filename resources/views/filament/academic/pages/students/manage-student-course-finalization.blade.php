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
                            color="warning"
                            icon="heroicon-m-arrow-uturn-left"
                            wire:click="cancelEditing"
                            type="button"
                        >
                            {{ __('academic.student_finalization.actions.cancel') }}
                        </x-filament::button>
                    @endif
                </div>
            </div>
        </x-filament::section>

        <!-- Finalisasi MK Table with KRS Group Header (Overflow-Safe) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 920px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.25rem; font-weight: 600;">{{ __('academic.student_finalization.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_finalization.columns.period') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_finalization.columns.curriculum') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 6.5rem; font-weight: 600;">{{ __('academic.student_finalization.columns.course_code') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_finalization.columns.course_name') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.75rem; font-weight: 600;">{{ __('academic.student_finalization.columns.credits') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.75rem; font-weight: 600;">{{ __('academic.student_finalization.columns.mandatory_flag') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4.5rem; font-weight: 600;">{{ __('academic.student_finalization.columns.grade') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 8rem; font-weight: 600;">{{ __('academic.student_finalization.columns.status') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_finalization.columns.is_used') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 7.5rem; font-weight: 600;">{{ __('academic.student_finalization.columns.is_in_transcript') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background: rgba(14, 77, 130, 0.10);">
                            <td colspan="11" style="padding: 0.5rem 0.75rem; border: 1px solid #D4D4D8; font-weight: 700; color: #0E4D82;">
                                {{ __('academic.student_finalization.group_header_krs') }}
                            </td>
                        </tr>
                        @forelse ($this->finalizationViewData['rows'] ?? [] as $row)
                            <tr wire:key="finalization-row-{{ $row['id'] }}">
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">{{ $row['period_code'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['curriculum_year'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['course_name'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 600;">{{ $row['mandatory_code'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">
                                    @if ($row['is_grade_locked'])
                                        <x-filament::badge color="success">{{ $row['lock_status_label'] }}</x-filament::badge>
                                    @else
                                        <x-filament::badge color="warning">{{ $row['lock_status_label'] }}</x-filament::badge>
                                    @endif
                                </td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center;">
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
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center;">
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
                                <td colspan="11" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_finalization.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <!-- Light-Blue Bottom Indeks Prestasi Kumulatif Summary Card -->
        <div style="border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.35); background: rgba(14, 165, 233, 0.10); padding: 1rem 1.25rem; color: #0C4A6E; min-width: 0; width: 100%; box-sizing: border-box;">
            <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.25rem;">
                {{ __('academic.student_finalization.summary.heading') }}
            </div>
            <div style="font-size: 0.85rem; margin-bottom: 0.75rem; opacity: 0.9;">
                {{ __('academic.student_finalization.summary.description') }}
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 0.75rem; max-width: 540px;">
                <div style="background: rgba(255, 255, 255, 0.75); border: 1px solid rgba(2, 132, 199, 0.25); border-radius: 0.375rem; padding: 0.6rem 0.85rem;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.8;">{{ __('academic.student_finalization.summary.total_bobot') }}</div>
                    <div style="font-size: 1.125rem; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                        {{ $this->finalizationViewData['summary']['total_bobot_formatted'] ?? '0,00' }}
                    </div>
                </div>
                <div style="background: rgba(255, 255, 255, 0.75); border: 1px solid rgba(2, 132, 199, 0.25); border-radius: 0.375rem; padding: 0.6rem 0.85rem;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.8;">{{ __('academic.student_finalization.summary.passed_sks') }}</div>
                    <div style="font-size: 1.125rem; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                        {{ $this->finalizationViewData['summary']['passed_sks'] ?? 0 }}
                    </div>
                </div>
                <div style="background: rgba(255, 255, 255, 0.75); border: 1px solid rgba(2, 132, 199, 0.25); border-radius: 0.375rem; padding: 0.6rem 0.85rem;">
                    <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.8;">{{ __('academic.student_finalization.summary.passed_ipk') }}</div>
                    <div style="font-size: 1.125rem; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                        {{ $this->finalizationViewData['summary']['passed_ipk_formatted'] ?? '0,00' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
