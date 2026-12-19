<!-- Read-only Step 2 preview for Salin Batas SKS (Ketentuan Akademik), logic-free Blade template -->
<div style="display: grid; gap: 1rem;">
    <!-- Source -> Target Summary -->
    <x-filament::section compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #2563EB; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.preview_source') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $source_summary['level'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.curriculum_years.fields.year') }}: <strong>{{ $source_summary['year'] }}</strong>
                </span>
            </div>

            <div style="display: grid; gap: 0.35rem; border-left: 3px solid #16A34A; padding-left: 0.75rem;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; opacity: 0.72;">
                    {{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.preview_target') }}
                </span>
                <span style="font-size: 0.875rem; font-weight: 600;">{{ $target_summary['level'] }}</span>
                <span style="font-size: 0.8125rem; opacity: 0.85;">
                    {{ __('academic.curriculum_management.curriculum_years.fields.year') }}: <strong>{{ $target_summary['year'] }}</strong>
                </span>
            </div>
        </div>
    </x-filament::section>

    <!-- Overwrite Warning Notice -->
    <x-filament::section compact>
        <div style="display: flex; align-items: center; gap: 0.65rem; border-left: 3px solid #D97706; padding-left: 0.75rem;">
            <x-filament::icon
                icon="heroicon-o-exclamation-triangle"
                style="width: 1.15rem; height: 1.15rem; color: #D97706; flex-shrink: 0;"
            />
            <span style="font-size: 0.8125rem;">
                {{ __('academic.curriculum_management.curriculum_years.academic_provisions.copy_modal.overwrite_warning') }}
            </span>
        </div>
    </x-filament::section>

    <!-- 3-Column Credit Limit Preview Table -->
    <x-filament::section compact>
        <div style="overflow-x: auto;">
            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.min_ips') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.max_ips') }}
                        </th>
                        <th class="fi-ta-header-cell" style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                            {{ __('academic.curriculum_management.curriculum_years.academic_provisions.credit_limits.columns.max_credits') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                            <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $row['min_ips_display'] }}
                            </td>
                            <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                {{ $row['max_ips_display'] }}
                            </td>
                            <td style="text-align: right; padding: 0.6rem 0.75rem; font-size: 0.875rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                {{ $row['max_credits'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</div>
