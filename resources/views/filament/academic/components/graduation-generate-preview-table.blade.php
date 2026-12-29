<!-- Logic-free neutral Filament 5 fi-ta-* preview table for Generate Peserta modal -->
<div class="fi-ta-ctn" style="overflow-x: auto; border-radius: 0.75rem; border: 1px solid rgba(148, 163, 184, 0.3);">
    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
        <thead>
            <tr class="fi-ta-header-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.3);">
                <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: center; width: 4rem; font-weight: 600;">
                    {{ __('graduation_participant.modals.generate.col_no') }}
                </th>
                <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: left; font-weight: 600;">
                    {{ __('graduation_participant.modals.generate.col_study_program') }}
                </th>
                <th class="fi-ta-header-cell" style="padding: 0.625rem 0.75rem; text-align: right; width: 12rem; font-weight: 600;">
                    {{ __('graduation_participant.modals.generate.col_count') }}
                </th>
            </tr>
        </thead>
        <tbody>
            @forelse ($preview['rows'] ?? [] as $row)
                <tr class="fi-ta-row" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                    <td class="fi-ta-cell" style="padding: 0.55rem 0.75rem; text-align: center;">
                        {{ $row['no'] }}
                    </td>
                    <td class="fi-ta-cell" style="padding: 0.55rem 0.75rem; text-align: left;">
                        {{ $row['study_program_name'] }}
                    </td>
                    <td class="fi-ta-cell" style="padding: 0.55rem 0.75rem; text-align: right; font-weight: 500;">
                        {{ $row['count'] }}
                    </td>
                </tr>
            @empty
                <tr class="fi-ta-row">
                    <td colspan="3" class="fi-ta-cell" style="padding: 1rem; text-align: center; opacity: 0.75;">
                        {{ __('graduation_participant.modals.generate.empty_preview') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="fi-ta-row" style="border-top: 2px solid rgba(148, 163, 184, 0.35); font-weight: 700;">
                <td colspan="2" class="fi-ta-cell" style="padding: 0.65rem 0.75rem; text-align: right;">
                    {{ __('graduation_participant.modals.generate.total_label') }}
                </td>
                <td class="fi-ta-cell" style="padding: 0.65rem 0.75rem; text-align: right;">
                    {{ (int) ($preview['total'] ?? 0) }}
                </td>
            </tr>
        </tfoot>
    </table>
</div>
