<!-- Reactive live percentage indicator for Komponen Evaluasi and Sub Metode Evaluasi totals -->
<div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 0.5rem; border: 1px solid {{ $is_valid ? 'rgba(22, 163, 74, 0.35)' : 'rgba(220, 38, 38, 0.35)' }}; background: {{ $is_valid ? 'rgba(22, 163, 74, 0.08)' : 'rgba(220, 38, 38, 0.08)' }};">
    <span style="font-size: 0.875rem; font-weight: 700;">
        {{ $label }}
    </span>
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
        @if ($is_valid)
            <x-filament::badge color="success" icon="heroicon-o-check-circle" style="white-space: nowrap; min-width: max-content;">
                {{ $total_display }}
            </x-filament::badge>
        @else
            <x-filament::badge color="danger" icon="heroicon-o-exclamation-circle" style="white-space: nowrap; min-width: max-content;">
                {{ $total_display }}
            </x-filament::badge>
            <span style="font-size: 0.8125rem; font-weight: 600; color: #DC2626;">
                {{ $invalid_hint }}
            </span>
        @endif
    </div>
</div>
