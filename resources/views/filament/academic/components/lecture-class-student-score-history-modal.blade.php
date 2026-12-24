<!-- Logic-free Modal Content for Riwayat Nilai per Komponen -->
<div style="display: grid; gap: 1.15rem; font-size: 0.875rem; min-width: 0; width: 100%;">
    <!-- 2-Column Student Header -->
    <div style="padding: 0.85rem 1rem; border-radius: 0.5rem; background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(14, 165, 233, 0.28); display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.65rem 1.25rem;">
        <div style="display: grid; gap: 0.4rem;">
            <div style="display: grid; grid-template-columns: minmax(5rem, 6.5rem) minmax(0, 1fr); gap: 0.45rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.history_page.detail_modal.nim') }}</span>
                <span style="font-family: monospace; font-weight: 600;">{{ $payload['student']['nim'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(5rem, 6.5rem) minmax(0, 1fr); gap: 0.45rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.history_page.detail_modal.name') }}</span>
                <span style="font-weight: 600;">{{ $payload['student']['name'] ?? '-' }}</span>
            </div>
        </div>
        <div style="display: grid; gap: 0.4rem;">
            <div style="display: grid; grid-template-columns: minmax(7.5rem, 9rem) minmax(0, 1fr); gap: 0.45rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.history_page.detail_modal.class') }}</span>
                <span style="font-weight: 600;">{{ $payload['student']['class_name'] ?? '-' }}</span>
            </div>
            <div style="display: grid; grid-template-columns: minmax(7.5rem, 9rem) minmax(0, 1fr); gap: 0.45rem;">
                <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.class_data.class_grades.history_page.detail_modal.current_final') }}</span>
                <span style="font-weight: 700; font-variant-numeric: tabular-nums;">{{ $payload['student']['final_grade_label'] ?? '-' }}</span>
            </div>
        </div>
    </div>

    <!-- Per-Component History Tables -->
    <div style="display: grid; gap: 1rem; max-height: 26rem; overflow-y: auto; padding-right: 0.15rem;">
        @forelse ($payload['components'] ?? [] as $evalComponent)
            <div style="display: grid; gap: 0.4rem;">
                <div style="font-weight: 700; font-size: 0.875rem;">
                    {{ $evalComponent['header_label'] }}
                </div>
                <div style="width: 100%; overflow-x: auto; border: 1px solid rgba(128, 128, 128, 0.22); border-radius: 0.5rem;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.825rem;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="padding: 0.5rem 0.75rem; text-align: left; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.history_page.detail_modal.columns.time') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 6.5rem; padding: 0.5rem 0.75rem; text-align: center; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.history_page.detail_modal.columns.score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="padding: 0.5rem 0.75rem; text-align: left; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.history_page.detail_modal.columns.changed_by') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 8rem; padding: 0.5rem 0.75rem; text-align: center; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.history_page.detail_modal.columns.source') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($evalComponent['entries'] ?? [] as $entry)
                                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td style="padding: 0.5rem 0.75rem; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                        <div>{{ $entry['time'] }}</div>
                                        @if ($entry['is_latest'])
                                            <div style="font-size: 0.75rem; opacity: 0.65;">
                                                {{ __('academic.class_data.class_grades.history_page.detail_modal.latest_label') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 0.5rem 0.75rem; text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                        {{ $entry['score_display'] }}
                                    </td>
                                    <td style="padding: 0.5rem 0.75rem;">
                                        {{ $entry['changed_by_name'] }}
                                    </td>
                                    <td style="padding: 0.5rem 0.75rem; text-align: center;">
                                        <x-filament::badge color="gray" size="sm">
                                            {{ $entry['source'] }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" style="padding: 0.85rem 0.75rem; text-align: center; opacity: 0.65;">
                                        {{ __('academic.class_data.class_grades.history_page.detail_modal.empty_component') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div style="padding: 1.5rem; text-align: center; opacity: 0.7;">
                {{ __('academic.class_data.class_grades.history_page.empty') }}
            </div>
        @endforelse
    </div>
</div>
