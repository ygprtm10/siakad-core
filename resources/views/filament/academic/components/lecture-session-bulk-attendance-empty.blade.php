<!-- Empty-state bordered table inside Presensi Dosen modal when no checked session has status Selesai, logic-free Blade template -->
<div class="fi-ta-ctn">
    <div class="fi-ta-main">
        <div class="fi-ta-content-ctn">
            <table class="fi-ta-table siakad-ta-table">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell fi-align-center" style="width: 2.75rem;">
                            <x-filament::input.checkbox disabled :aria-label="__('academic.class_data.lecture_sessions.bulk_modal.select_all')" />
                        </th>
                        <th class="fi-ta-header-cell">
                            {{ __('academic.class_data.lecture_sessions.bulk_modal.columns.class_name') }}
                        </th>
                        <th class="fi-ta-header-cell">
                            {{ __('academic.class_data.lecture_sessions.bulk_modal.columns.lecturer_name') }}
                        </th>
                        <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">
                            {{ __('academic.class_data.lecture_sessions.bulk_modal.columns.attendance') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="fi-ta-row">
                        <td colspan="4" style="padding: 1.25rem 0.75rem; text-align: center; opacity: 0.78;">
                            {{ __('academic.class_data.lecture_sessions.bulk_modal.no_completed_sessions') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
