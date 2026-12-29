<!-- Logic-free shared table tab view for Kampus Berdampak > Kelas Kuliah (Dosen Pengajar & Peserta Kelas) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0;">
        @include('filament.academic.components.km-class-summary-strip', [
            'summary' => $this->summaryStrip,
        ])

        {{ $this->table }}
    </div>
</x-filament-panels::page>
