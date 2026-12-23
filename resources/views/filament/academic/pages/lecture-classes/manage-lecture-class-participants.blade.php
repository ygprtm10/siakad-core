<!-- Logic-free Participants Roster Page for Kelas Kuliah > Peserta Kelas -->
<x-filament-panels::page>
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => true,
        ])

        <!-- Native Filament 5 Participants Table -->
        {{ $this->table }}
    </div>
</x-filament-panels::page>
