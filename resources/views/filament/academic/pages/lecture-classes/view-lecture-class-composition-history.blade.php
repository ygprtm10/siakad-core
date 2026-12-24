<!-- Logic-free Histori Komposisi Nilai Kelas dedicated page under Kelas Kuliah > Nilai Perkuliahan -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <!-- Native Filament 5 Checkbox Toggle + Diff Table -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: flex; align-items: center; justify-content: flex-start; margin-bottom: 0.9rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 500; cursor: pointer;">
                    <x-filament::input.checkbox wire:model.live="showAll" />
                    <span>{{ __('academic.class_data.class_grades.composition_history.show_all') }}</span>
                </label>
            </div>

            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="min-width: 11rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ __('academic.class_data.class_grades.composition_history.columns.time') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 13rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_history.columns.action') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 10rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_history.columns.user') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 12rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_history.columns.old_data') }}
                            </th>
                            <th class="fi-ta-header-cell" style="min-width: 12rem; text-align: left; padding: 0.65rem 0.75rem; font-weight: 600;">
                                {{ __('academic.class_data.class_grades.composition_history.columns.new_data') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->historyRows as $row)
                            <tr class="fi-ta-row" wire:key="composition-history-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18); vertical-align: top;">
                                <td style="padding: 0.65rem 0.75rem; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    {{ $row['time'] }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem; overflow-wrap: break-word;">
                                    {{ $row['action_label'] }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem; font-weight: 500;">
                                    {{ $row['user_name'] }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem; font-variant-numeric: tabular-nums;">
                                    @if (empty($row['old_items']))
                                        <span style="opacity: 0.65;">-</span>
                                    @else
                                        <div style="display: grid; gap: 0.2rem;">
                                            @foreach ($row['old_items'] as $item)
                                                <div>
                                                    <strong>{{ $item['name'] }}:</strong> {{ $item['weight'] }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.65rem 0.75rem; font-variant-numeric: tabular-nums;">
                                    @if (empty($row['new_items']))
                                        <span style="opacity: 0.65;">-</span>
                                    @else
                                        <div style="display: grid; gap: 0.2rem;">
                                            @foreach ($row['new_items'] as $item)
                                                <div>
                                                    <strong>{{ $item['name'] }}:</strong> {{ $item['weight'] }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 1.75rem 0.75rem; opacity: 0.72;">
                                    {{ __('academic.class_data.class_grades.composition_history.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
