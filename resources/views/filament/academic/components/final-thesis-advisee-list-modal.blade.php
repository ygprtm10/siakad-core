<!-- Logic-free Daftar Bimbingan Dosen modal showing lecturer quota and scrollable advisee table -->
<div style="display: grid; gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
    @if (empty($adviseeData['has_lecturer']))
        <x-filament::callout
            color="gray"
            icon="heroicon-o-information-circle"
            :description="__('academic.final_theses.advisee_modal.select_lecturer_first')"
        />
    @else
        <div
            style="
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                gap: 0.75rem 1.25rem;
                padding: 0.875rem 1rem;
                border-radius: 0.75rem;
                border: 1px solid rgba(148, 163, 184, 0.25);
                background: rgba(148, 163, 184, 0.06);
            "
        >
            <div style="min-width: 0;">
                <div style="font-size: 0.7rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; opacity: 0.68;">
                    {{ __('academic.final_theses.advisee_modal.lecturer_heading') }}
                </div>
                <div style="font-size: 0.9rem; font-weight: 600; margin-top: 0.25rem; overflow-wrap: break-word;">
                    {{ $adviseeData['lecturer_label'] }}
                </div>
            </div>

            <div style="min-width: 0;">
                <div style="font-size: 0.7rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; opacity: 0.68;">
                    {{ __('academic.final_theses.advisee_modal.quota_heading') }}
                </div>
                <div style="margin-top: 0.3rem;">
                    <x-filament::badge color="info">
                        {{ $adviseeData['quota_label'] }}
                    </x-filament::badge>
                </div>
            </div>
        </div>

        @if (empty($adviseeData['rows']))
            <x-filament::callout
                color="gray"
                icon="heroicon-o-information-circle"
                :description="__('academic.final_theses.advisee_modal.empty')"
            />
        @else
            <div class="fi-ta-ctn">
                <div class="fi-ta-main">
                    <div class="fi-ta-content-ctn" style="max-height: 22rem; overflow-y: auto; overflow-x: auto;">
                        <table class="fi-ta-table siakad-ta-table" style="min-width: 44rem; width: 100%;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell fi-align-center" style="width: 3rem;">
                                        {{ __('academic.final_theses.advisee_modal.columns.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.advisee_modal.columns.student') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.advisee_modal.columns.study_program') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.advisee_modal.columns.submission_date') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.advisee_modal.columns.thesis_type') }}
                                    </th>
                                    <th class="fi-ta-header-cell">
                                        {{ __('academic.final_theses.advisee_modal.columns.title') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($adviseeData['rows'] as $row)
                                    <tr class="fi-ta-row">
                                        <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            {{ $row['no'] }}
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <div style="font-weight: 600;">{{ $row['student_name'] }}</div>
                                            <div style="font-size: 0.75rem; opacity: 0.72; font-variant-numeric: tabular-nums;">{{ $row['nim'] }}</div>
                                        </td>
                                        <td>
                                            {{ $row['study_program'] }}
                                        </td>
                                        <td style="white-space: nowrap;">
                                            {{ $row['submission_date_formatted'] }}
                                        </td>
                                        <td style="white-space: nowrap;">
                                            {{ $row['thesis_type_label'] }}
                                        </td>
                                        <td style="white-space: normal;">
                                            {{ $row['title_plain'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div style="font-size: 0.75rem; opacity: 0.68; text-align: center;">
                {{ __('academic.final_theses.advisee_modal.scroll_hint') }}
            </div>
        @endif
    @endif
</div>
