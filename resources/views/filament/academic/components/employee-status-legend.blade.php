<!-- Dynamic employee status code legend footer rendered from ref_employee_active_statuses -->
@if (! empty($statuses))
    <x-filament::callout
        color="info"
        icon="heroicon-o-information-circle"
        :heading="$heading"
    >
        <x-slot name="footer">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.35rem 1rem; font-size: 0.8125rem; line-height: 1.45; width: 100%;">
                @foreach ($statuses as $status)
                    <div style="display: flex; align-items: baseline; gap: 0.375rem;">
                        <strong style="font-weight: 600; white-space: nowrap;">{{ $status['code'] }}</strong>
                        <span style="opacity: 0.55;">:</span>
                        <span>{{ $status['name'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-slot>
    </x-filament::callout>
@endif
