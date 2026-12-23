<!-- Logic-free Multi-Add Participants Page for Kelas Kuliah > Peserta Kelas > Banyak Peserta -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => true,
        ])

        <!-- Collapsible 6-Field Filter Section -->
        <form wire:submit="applyFilters" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </form>

        <!-- Selectable Students Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
