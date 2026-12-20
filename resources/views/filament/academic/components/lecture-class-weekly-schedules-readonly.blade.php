<!-- Read-only weekly schedules table for ViewLectureClass Tab 1, logic-free Blade template -->
<div style="display: grid; gap: 0.75rem;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; font-size: 0.8125rem;">
        <span style="font-weight: 600;">
            {{ __('academic.class_data.lecture_classes.fields.schedule_frequency') }}:
        </span>
        @if ($is_biweekly_schedule)
            <x-filament::badge color="info" size="sm">
                {{ __('academic.class_data.lecture_classes.fields.is_biweekly_schedule') }}
            </x-filament::badge>
        @else
            <span style="opacity: 0.8;">
                {{ __('academic.class_data.lecture_classes.labels.weekly_standard') }}
            </span>
        @endif
    </div>

    <div style="overflow-x: auto;">
        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.schedule_columns.no') }}
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.schedule_columns.day') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.schedule_columns.start_time') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.schedule_columns.end_time') }}
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.schedule_columns.meeting_type') }}
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.schedule_columns.learning_method') }}
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.schedule_columns.room') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schedules as $slot)
                    <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                        <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                            {{ $slot['number'] }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                            {{ $slot['day'] }}
                        </td>
                        <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                            {{ $slot['start_time'] }}
                        </td>
                        <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                            {{ $slot['end_time'] }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                            {{ $slot['meeting_type'] }}
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                            <x-filament::badge color="gray" size="sm">
                                {{ $slot['learning_method'] }}
                            </x-filament::badge>
                        </td>
                        <td style="padding: 0.6rem 0.75rem; font-size: 0.875rem;">
                            {{ $slot['room'] }}
                        </td>
                    </tr>
                @empty
                    <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                        <td colspan="7" style="padding: 1rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.72;">
                            {{ __('academic.class_data.lecture_classes.empty.schedules') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
