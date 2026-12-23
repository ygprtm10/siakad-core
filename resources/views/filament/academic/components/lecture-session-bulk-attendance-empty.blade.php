<!-- Empty-state bordered table inside Presensi Dosen modal when no checked session has status Selesai, logic-free Blade template -->
<x-filament::section compact>
    <div style="overflow-x: auto;">
        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th class="fi-ta-header-cell" style="width: 2.75rem; text-align: center; padding: 0.6rem 0.75rem;">
                        <input type="checkbox" disabled aria-label="{{ __('academic.class_data.lecture_sessions.bulk_modal.select_all') }}" />
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_sessions.bulk_modal.columns.class_name') }}
                    </th>
                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_sessions.bulk_modal.columns.lecturer_name') }}
                    </th>
                    <th class="fi-ta-header-cell" style="width: 8rem; text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                        {{ __('academic.class_data.lecture_sessions.bulk_modal.columns.attendance') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                    <td colspan="4" style="padding: 1.25rem 0.75rem; text-align: center; font-size: 0.875rem; opacity: 0.78;">
                        {{ __('academic.class_data.lecture_sessions.bulk_modal.no_completed_sessions') }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-filament::section>
