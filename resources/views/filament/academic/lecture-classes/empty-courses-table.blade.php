<!-- Empty-state curriculum table for Generate Kelas modal preserving exact column headers, logic-free Blade template -->
<x-filament::section compact>
    <div style="overflow-x: auto;">
        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th class="fi-ta-header-cell" style="width: 2.75rem; text-align: center; padding: 0.6rem 0.75rem;">
                        <x-filament::input.checkbox disabled :aria-label="__('class_batch.select_all')" />
                    </th>
                    <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('class_batch.number') }}
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('class_batch.code') }}
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('class_batch.course_name') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('class_batch.credits') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 6rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('class_batch.status') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 10rem; text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_classes.fields.lecture_system') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 6rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('class_batch.class_count') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 7rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('class_batch.capacity') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                    <td colspan="9" style="padding: 1.5rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                        {{ __('class_batch.empty_courses') }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-filament::section>
