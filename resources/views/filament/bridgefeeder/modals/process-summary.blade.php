<!-- Modal showing BridgeFeeder sync process summary across all reporting entities -->
<div style="overflow-x: auto;">
    <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
        <thead>
            <tr style="border-bottom: 1px solid rgba(156, 163, 175, 0.25); text-align: left;">
                <th style="padding: 0.5rem;">{{ __('bridgefeeder.dashboard.columns.entity') }}</th>
                <th style="padding: 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.feeder_data') }}</th>
                <th style="padding: 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.ready') }}</th>
                <th style="padding: 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.invalid') }}</th>
                <th style="padding: 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.siakad_total') }}</th>
                <th style="padding: 0.5rem; text-align: center;">{{ __('bridgefeeder.dashboard.columns.progress') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($matrix as $row)
                <tr style="border-bottom: 1px solid rgba(156, 163, 175, 0.15);">
                    <td style="padding: 0.5rem; font-weight: 600;">{{ $row['label'] }}</td>
                    <td style="padding: 0.5rem; text-align: center;">
                        <x-filament::badge color="success">{{ number_format($row['synced']) }}</x-filament::badge>
                    </td>
                    <td style="padding: 0.5rem; text-align: center;">
                        <x-filament::badge color="warning">{{ number_format($row['ready']) }}</x-filament::badge>
                    </td>
                    <td style="padding: 0.5rem; text-align: center;">
                        <x-filament::badge color="danger">{{ number_format($row['invalid']) }}</x-filament::badge>
                    </td>
                    <td style="padding: 0.5rem; text-align: center;">
                        <x-filament::badge color="info">{{ number_format($row['siakad_total']) }}</x-filament::badge>
                    </td>
                    <td style="padding: 0.5rem; text-align: center; font-weight: 600;">{{ $row['progress_percent'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
