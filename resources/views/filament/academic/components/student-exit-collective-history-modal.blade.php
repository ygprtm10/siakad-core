<div style="min-width: 0; width: 100%; max-width: 100%;">
    @if (empty($batches))
        <div style="padding: 1.5rem; text-align: center; opacity: 0.72; font-size: 0.875rem;">
            {{ __('academic.administrasi.student_exit.modals.collective_history.empty') }}
        </div>
    @else
        <div class="fi-ta-ctn">
            <div class="fi-ta-main">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table siakad-ta-table" style="min-width: 44rem;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.administrasi.student_exit.modals.collective_history.columns.batch_code') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.administrasi.student_exit.modals.collective_history.columns.created_at') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.administrasi.student_exit.modals.collective_history.columns.exit_status') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.administrasi.student_exit.modals.collective_history.columns.sk_number') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.administrasi.student_exit.modals.collective_history.columns.exit_date') }}
                                </th>
                                <th class="fi-ta-header-cell fi-align-end">
                                    {{ __('academic.administrasi.student_exit.modals.collective_history.columns.total_students') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.administrasi.student_exit.modals.collective_history.columns.operator') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($batches as $batch)
                                <tr class="fi-ta-row">
                                    <td style="font-weight: 600; white-space: nowrap;">
                                        {{ $batch['batch_code'] }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        {{ $batch['created_at_display'] }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        {{ $batch['exit_status_label'] }}
                                    </td>
                                    <td>
                                        {{ $batch['sk_number'] }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        {{ $batch['exit_date_display'] }}
                                    </td>
                                    <td style="text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        {{ $batch['total_students'] }}
                                    </td>
                                    <td>
                                        {{ $batch['operator'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
