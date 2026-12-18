<!-- Reusable compact Employee Summary Strip shared across EmployeeResource schedule sub-pages -->
<x-filament::section compact>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.75rem 1.25rem; border-left: 3px solid #477AE3; padding-left: 0.875rem;">
        <div>
            <div style="font-size: 0.75rem; font-weight: 500; opacity: 0.72; margin-bottom: 0.15rem;">
                {{ $labels['nip'] }}
            </div>
            <div style="font-size: 0.875rem; font-weight: 600; word-break: keep-all; overflow-wrap: normal; white-space: nowrap; font-variant-numeric: tabular-nums;">
                {{ $summary['nip'] }}
            </div>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 500; opacity: 0.72; margin-bottom: 0.15rem;">
                {{ $labels['name'] }}
            </div>
            <div style="font-size: 0.875rem; font-weight: 600;">
                {{ $summary['name'] }}
            </div>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 500; opacity: 0.72; margin-bottom: 0.15rem;">
                {{ $labels['employee_type'] }}
            </div>
            <div style="font-size: 0.875rem; font-weight: 500;">
                {{ $summary['employee_type'] }}
            </div>
        </div>
        <div>
            <div style="font-size: 0.75rem; font-weight: 500; opacity: 0.72; margin-bottom: 0.15rem;">
                {{ $labels['email'] }}
            </div>
            <div style="font-size: 0.875rem; font-weight: 500; overflow-wrap: anywhere;">
                {{ $summary['email'] }}
            </div>
        </div>
    </div>
</x-filament::section>
