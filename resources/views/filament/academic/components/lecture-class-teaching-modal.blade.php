<!-- Modal content for Lihat Pengajaran displaying same-period SKS load and taught classes, logic-free Blade template -->
<div style="display: grid; gap: 1rem;">
    <!-- SKS Summary Callout -->
    <x-filament::callout
        :color="$summary['is_over_limit'] ? 'warning' : 'info'"
        :icon="$summary['is_over_limit'] ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-information-circle'"
        :description="__('academic.class_data.lecture_classes.teaching_modal.summary', [
            'taught' => $summary['taught_sks_display'],
            'after' => $summary['after_this_class_sks_display'],
            'max' => $summary['max_sks_display'],
        ])"
    >
        @if ($summary['is_over_limit'])
            <x-slot name="controls">
                <x-filament::badge color="warning" size="sm" style="white-space: nowrap; min-width: max-content;">
                    {{ __('academic.class_data.lecture_classes.sks_banner.over_limit_badge') }}
                </x-filament::badge>
            </x-slot>
        @endif
    </x-filament::callout>

    <!-- 4-Column Taught Classes Table -->
    <x-filament::section compact>
        <div style="overflow-x: auto;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.class_data.lecture_classes.teaching_modal.columns.course') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.class_data.lecture_classes.teaching_modal.columns.class') }}
                        </th>
                        <th class="fi-ta-header-cell" style="width: 5.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.class_data.lecture_classes.teaching_modal.columns.sks') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.class_data.lecture_classes.teaching_modal.columns.schedule') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary['classes'] as $item)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                                {{ $item['course_label'] }}
                            </td>
                            <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                {{ $item['class_name'] }}
                            </td>
                            <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $item['sks'] }}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem; white-space: pre-line;">
                                {{ $item['schedule'] }}
                            </td>
                        </tr>
                    @empty
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td colspan="4" style="padding: 1rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                                {{ __('academic.class_data.lecture_classes.teaching_modal.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</div>
