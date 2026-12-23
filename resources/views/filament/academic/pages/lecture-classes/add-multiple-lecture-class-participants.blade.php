<!-- Logic-free Multi-Add Participants Page for Kelas Kuliah > Peserta Kelas > Banyak Peserta -->
<x-filament-panels::page>
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => true,
        ])

        <!-- Collapsible 6-Field Filter Section -->
        <form wire:submit="applyFilters">
            {{ $this->form }}
        </form>

        <!-- Selectable Students Table -->
        {{ $this->table }}
    </div>
</x-filament-panels::page>
