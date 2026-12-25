<!-- Shared logic-free Add/Edit Bimbingan Tugas Akhir page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <form wire:submit="save" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </form>
    </div>
</x-filament-panels::page>
