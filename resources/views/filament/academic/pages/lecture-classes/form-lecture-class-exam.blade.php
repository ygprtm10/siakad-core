<!-- Shared logic-free Add/Edit Exam Schedule page inside Kelas Kuliah > Jadwal Ujian -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <form wire:submit="save" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </form>
    </div>
</x-filament-panels::page>
