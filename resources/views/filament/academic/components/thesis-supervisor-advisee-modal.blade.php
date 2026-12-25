<!-- Read-only modal listing active/approved thesis proposal advisees for a selected supervisor; logic-free Blade template -->
<div style="min-width: 0; width: 100%; max-width: 100%;">
    @if (! $hasLecturer)
        <div style="padding: 1.25rem; text-align: center; opacity: 0.72; font-size: 0.875rem;">
            {{ __('academic.thesis_proposals.modals.advisees.select_lecturer_first') }}
        </div>
    @elseif (empty($rows))
        <div style="padding: 1.25rem; text-align: center; opacity: 0.72; font-size: 0.875rem;">
            {{ __('academic.thesis_proposals.modals.advisees.empty') }}
        </div>
    @else
        <div class="fi-ta-ctn">
            <div class="fi-ta-main">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table siakad-ta-table" style="min-width: 44rem;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell fi-align-center">
                                    {{ __('academic.thesis_proposals.modals.advisees.columns.no') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.thesis_proposals.modals.advisees.columns.nim') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.thesis_proposals.modals.advisees.columns.name') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.thesis_proposals.modals.advisees.columns.study_program') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.thesis_proposals.modals.advisees.columns.title') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.thesis_proposals.modals.advisees.columns.role') }}
                                </th>
                                <th class="fi-ta-header-cell">
                                    {{ __('academic.thesis_proposals.modals.advisees.columns.status') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr class="fi-ta-row">
                                    <td style="text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                        {{ $row['no'] }}
                                    </td>
                                    <td style="font-weight: 600; white-space: nowrap;">
                                        {{ $row['nim'] }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        {{ $row['student_name'] }}
                                    </td>
                                    <td>
                                        {{ $row['study_program'] }}
                                    </td>
                                    <td style="white-space: normal;">
                                        {{ $row['title'] }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        {{ $row['role_label'] }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        {{ $row['status_label'] }}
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
