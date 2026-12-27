<ol>
    @forelse ($logs as $log)
        <li style="border-left:3px solid #168477;padding:8px 16px;margin-bottom:14px">
            <strong>{{ $log->guidance_date?->format('d/m/Y') }}</strong>
            <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $log->notes }}</p>
        </li>
    @empty
        <li>{{ __('lecturer_home.no_history') }}</li>
    @endforelse
</ol>
