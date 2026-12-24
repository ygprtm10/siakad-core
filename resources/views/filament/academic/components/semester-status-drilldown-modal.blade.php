<!-- Logic-free student drilldown modal content for Status Semester matrix cells -->
<div style="display: grid; gap: 0.75rem; min-width: 0; width: 100%; max-width: 100%;">
    @if (! empty($subtitle))
        <div style="font-size: 0.8125rem; opacity: 0.8;">
            {{ $subtitle }} · {{ __('academic.administrasi.semester_status.detail_modal.total_students', ['count' => count($students)]) }}
        </div>
    @endif

    <div style="width: 100%; max-width: 100%; overflow-x: auto; border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.5rem;">
        <table style="width: 100%; min-width: 820px; border-collapse: collapse; font-size: 0.8125rem;">
            <thead>
                <tr style="background-color: #0E4D82; color: #FFFFFF;">
                    <th style="padding: 0.55rem 0.65rem; text-align: center; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.no') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: left; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.nim') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: left; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.name') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: left; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.study_program') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: center; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.entry_year') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: center; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.status') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: center; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.krs') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: right; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.credits') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: right; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.ips') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: right; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.ipk') }}
                    </th>
                    <th style="padding: 0.55rem 0.65rem; text-align: right; font-weight: 700; white-space: nowrap;">
                        {{ __('academic.administrasi.semester_status.detail_modal.columns.max_credit_limit') }}
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $student)
                    <tr style="border-top: 1px solid rgba(148, 163, 184, 0.22);">
                        <td style="padding: 0.5rem 0.65rem; text-align: center; font-variant-numeric: tabular-nums;">
                            {{ $student['no'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: left; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            {{ $student['nim'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: left; font-weight: 600;">
                            {{ $student['name'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: left;">
                            {{ $student['study_program_label'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: center; font-variant-numeric: tabular-nums;">
                            {{ $student['entry_year'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: center; white-space: nowrap;">
                            {{ $student['status_label'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: center; white-space: nowrap;">
                            {{ $student['krs_status_label'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: right; font-variant-numeric: tabular-nums;">
                            {{ $student['semester_credits'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: right; font-variant-numeric: tabular-nums;">
                            {{ $student['ips_formatted'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: right; font-variant-numeric: tabular-nums;">
                            {{ $student['ipk_formatted'] }}
                        </td>
                        <td style="padding: 0.5rem 0.65rem; text-align: right; font-variant-numeric: tabular-nums;">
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
