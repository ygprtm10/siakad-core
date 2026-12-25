<div style="min-width: 0; width: 100%; max-width: 100%;">
    @if (empty($batches))
        <div style="padding: 1.5rem; text-align: center; color: #64748b; font-size: 0.875rem;">
            {{ __('academic.administrasi.student_exit.modals.collective_history.empty') }}
        </div>
    @else
        <div style="width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 0.5rem;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem; min-width: 44rem;">
                <thead>
                    <tr style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.administrasi.student_exit.modals.collective_history.columns.batch_code') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.administrasi.student_exit.modals.collective_history.columns.created_at') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.administrasi.student_exit.modals.collective_history.columns.exit_status') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.administrasi.student_exit.modals.collective_history.columns.sk_number') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.administrasi.student_exit.modals.collective_history.columns.exit_date') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; text-align: right; white-space: nowrap;">
                            {{ __('academic.administrasi.student_exit.modals.collective_history.columns.total_students') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.administrasi.student_exit.modals.collective_history.columns.operator') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($batches as $batch)
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ $batch['batch_code'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; white-space: nowrap;">
                                {{ $batch['created_at_display'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; white-space: nowrap;">
                                {{ $batch['exit_status_label'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem;">
                                {{ $batch['sk_number'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; white-space: nowrap;">
                                {{ $batch['exit_date_display'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; text-align: right; font-weight: 600; white-space: nowrap;">
                                {{ $batch['total_students'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem;">
                                {{ $batch['operator'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
