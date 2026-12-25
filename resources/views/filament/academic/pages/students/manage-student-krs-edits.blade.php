<!-- Logic-free Sunting KRS (Daftar KRS Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="max-width: 420px; min-width: 0;">
                {{ $this->form }}
            </div>
        </x-filament::section>

        <!-- Native Filament 5 Daftar KRS Mahasiswa Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        <!-- Summary Strip: Total SKS -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.75rem; font-size: 0.875rem;">
                <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_krs_edits.total_sks') }}</span>
                <x-filament::badge color="primary" size="lg" style="font-variant-numeric: tabular-nums;">
                    {{ $this->krsEditViewData['total_sks'] ?? 0 }}
                </x-filament::badge>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
