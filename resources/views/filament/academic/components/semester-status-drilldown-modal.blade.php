<!-- Logic-free student drilldown modal content for Status Semester matrix cells -->
<div style="display: grid; gap: 0.75rem; min-width: 0; width: 100%; max-width: 100%;">
    @if (! empty($subtitle))
        <div style="font-size: 0.8125rem; opacity: 0.8;">
            {{ $subtitle }} · {{ __('academic.administrasi.semester_status.detail_modal.total_students', ['count' => count($students)]) }}
        </div>
    @endif

    <div class="fi-ta-ctn">
        <div class="fi-ta-main">
            <div class="fi-ta-content-ctn">
                <table class="fi-ta-table siakad-ta-table" style="min-width: 820px;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell fi-align-center">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.no') }}
                            </th>
                            <th class="fi-ta-header-cell">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.nim') }}
                            </th>
                            <th class="fi-ta-header-cell">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.name') }}
                            </th>
                            <th class="fi-ta-header-cell">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.study_program') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.entry_year') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.status') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-center">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.krs') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-end">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.credits') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-end">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.ips') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-end">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.ipk') }}
                            </th>
                            <th class="fi-ta-header-cell fi-align-end">
                                {{ __('academic.administrasi.semester_status.detail_modal.columns.max_credit_limit') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr class="fi-ta-row">
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    {{ $student['no'] }}
                                </td>
                                <td style="font-variant-numeric: tabular-nums; white-space: nowrap;">
                                    {{ $student['nim'] }}
                                </td>
                                <td style="font-weight: 600;">
                                    {{ $student['name'] }}
                                </td>
                                <td>
                                    {{ $student['study_program_label'] }}
                                </td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    {{ $student['entry_year'] }}
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    {{ $student['status_label'] }}
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    {{ $student['krs_status_label'] }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                    {{ $student['semester_credits'] }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                    {{ $student['ips_formatted'] }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                    {{ $student['ipk_formatted'] }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                    {{ $student['max_credit_limit'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" style="padding: 1.5rem 1rem; text-align: center; opacity: 0.75;">
                                    {{ __('academic.administrasi.semester_status.detail_modal.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
