<!-- Logic-free Jadwal Ujian Proposal list sub-navigation page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
