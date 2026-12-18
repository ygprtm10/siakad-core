<x-filament-panels::page>
    <!-- Reusable compact Employee Summary Strip (native Filament section) -->
    @include('filament.academic.components.employee-summary-strip', $summaryStrip)

    <!-- Active Monday-Sunday week window and session count badges -->
    <x-filament::section compact>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 600;">
                <span>{{ $labels['week_period'] }}:</span>
                <x-filament::badge color="info">
                    {{ $weekRangeLabel }}
                </x-filament::badge>
            </div>
            <x-filament::badge color="gray">
                {{ $labels['sessions_count'] }}
            </x-filament::badge>
        </div>
    </x-filament::section>

    <!-- Native Filament 5 Table grouped by lecture session date (no Aksi column) -->
    {{ $this->table }}
</x-filament-panels::page>
