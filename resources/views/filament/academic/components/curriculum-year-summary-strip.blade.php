<!-- Reusable compact Tahun Kurikulum Summary Header for CPL Umum detail page (logic-free Blade template) -->
<div style="width: 100%; max-width: 100%; min-width: 0;">
    <x-filament::section compact>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr)); gap: 0.75rem 1.5rem; border-left: 3px solid #2563EB; padding-left: 0.875rem; width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box;">
            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.5rem; min-width: 0;">
                <div style="display: grid; grid-template-columns: minmax(7.5rem, 10.5rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline; min-width: 0;">
                    <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['year'] }}</span>
                    <span style="font-size: 0.875rem; font-weight: 600; word-break: break-word;">{{ $summary['year'] }}</span>
                </div>
                <div style="display: grid; grid-template-columns: minmax(7.5rem, 10.5rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline; min-width: 0;">
                    <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['description'] }}</span>
                    <span style="font-size: 0.875rem; font-weight: 600; word-break: break-word;">{{ $summary['description'] }}</span>
                </div>
                <div style="display: grid; grid-template-columns: minmax(7.5rem, 10.5rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline; min-width: 0;">
                    <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['effective_period'] }}</span>
                    <span style="font-size: 0.875rem; font-weight: 600; word-break: break-word;">{{ $summary['effective_period'] }}</span>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.5rem; align-content: start; min-width: 0;">
                <div style="display: grid; grid-template-columns: minmax(7.5rem, 10.5rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline; min-width: 0;">
                    <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['start_date'] }}</span>
                    <span style="font-size: 0.875rem; font-weight: 600; word-break: break-word;">{{ $summary['start_date'] }}</span>
                </div>
                <div style="display: grid; grid-template-columns: minmax(7.5rem, 10.5rem) minmax(0, 1fr); gap: 0.5rem; align-items: baseline; min-width: 0;">
                    <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ $labels['end_date'] }}</span>
                    <span style="font-size: 0.875rem; font-weight: 600; word-break: break-word;">{{ $summary['end_date'] }}</span>
                </div>
            </div>
        </div>
    </x-filament::section>
</div>
