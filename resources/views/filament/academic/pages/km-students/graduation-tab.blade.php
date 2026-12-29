<!-- Logic-free Kelulusan tab view for Kampus Berdampak > Mahasiswa -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0;">
        @include('filament.academic.components.km-student-summary-strip', [
            'summary' => $this->summaryStrip,
        ])

        <form wire:submit="saveGraduation">
            {{ $this->form }}
        </form>
    </div>
</x-filament-panels::page>
