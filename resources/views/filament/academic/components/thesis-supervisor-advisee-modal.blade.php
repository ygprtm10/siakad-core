<!-- Read-only modal listing active/approved thesis proposal advisees for a selected supervisor; logic-free Blade template -->
<div style="min-width: 0; width: 100%; max-width: 100%;">
    @if (! $hasLecturer)
        <div style="padding: 1.25rem; text-align: center; color: #64748b; font-size: 0.875rem;">
            {{ __('academic.thesis_proposals.modals.advisees.select_lecturer_first') }}
        </div>
    @elseif (empty($rows))
        <div style="padding: 1.25rem; text-align: center; color: #64748b; font-size: 0.875rem;">
            {{ __('academic.thesis_proposals.modals.advisees.empty') }}
        </div>
    @else
        <div style="width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 0.5rem;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem; min-width: 44rem;">
                <thead>
                    <tr style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap; text-align: center;">
                            {{ __('academic.thesis_proposals.modals.advisees.columns.no') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.thesis_proposals.modals.advisees.columns.nim') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.thesis_proposals.modals.advisees.columns.name') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.thesis_proposals.modals.advisees.columns.study_program') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600;">
                            {{ __('academic.thesis_proposals.modals.advisees.columns.title') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.thesis_proposals.modals.advisees.columns.role') }}
                        </th>
                        <th style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                            {{ __('academic.thesis_proposals.modals.advisees.columns.status') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.625rem 0.75rem; text-align: center; white-space: nowrap;">
                                {{ $row['no'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; font-weight: 600; white-space: nowrap;">
                                {{ $row['nim'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; white-space: nowrap;">
                                {{ $row['student_name'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem;">
                                {{ $row['study_program'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem;">
                                {{ $row['title'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; white-space: nowrap;">
                                {{ $row['role_label'] }}
                            </td>
                            <td style="padding: 0.625rem 0.75rem; white-space: nowrap;">
                                {{ $row['status_label'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
