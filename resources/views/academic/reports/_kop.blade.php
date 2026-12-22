<!-- Conditional University KOP letterhead header for SIM Akademik reports; logic-free Blade template -->
@if ($report['use_kop'] ?? true)
    <table class="kop-table">
        <tr>
            @if (! empty($report['kop']['logo_src']))
                <td style="width: 60px; text-align: left;">
                    <img src="{{ $report['kop']['logo_src'] }}" alt="Logo" class="kop-logo">
                </td>
            @endif
            <td>
                <p class="kop-title">{{ $report['kop']['institution_name'] }}</p>
                @if (! empty($report['kop']['subtitle']))
                    <p class="kop-sub">{{ $report['kop']['subtitle'] }}</p>
                @endif
                @if (! empty($report['kop']['address']))
                    <p class="kop-sub">{{ $report['kop']['address'] }}</p>
                @endif
                @if (! empty($report['kop']['contact']))
                    <p class="kop-sub">{{ $report['kop']['contact'] }}</p>
                @endif
            </td>
            @if (! empty($report['kop']['logo_src']))
                <td style="width: 60px;"></td>
            @endif
        </tr>
    </table>
@endif
