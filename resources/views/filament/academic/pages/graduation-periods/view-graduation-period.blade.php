<!-- Logic-free Detail Wisuda (ViewGraduationPeriod) page -->
<x-filament-panels::page>
    <x-filament::section style="min-width: 0; width: 100%;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem 2rem; font-size: 0.875rem;">
            <dl style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0;">
                <dt style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.fields.name') }}</dt>
                <dd style="margin: 0; font-weight: 600; overflow-wrap: break-word;">{{ $this->detail['name'] ?? '-' }}</dd>
            </dl>

            <dl style="display: grid; grid-template-columns: minmax(9.5rem, 11.5rem) minmax(0, 1fr); gap: 0.625rem 0.75rem; margin: 0;">
                <dt style="font-weight: 600; opacity: 0.75;">{{ __('graduation_period.fields.academic_period') }}</dt>
                <dd style="margin: 0; font-weight: 500; overflow-wrap: break-word;">{{ $this->detail['academic_period_name'] ?? '-' }}</dd>
            </dl>
        </div>
    </x-filament::section>
</x-filament-panels::page>
