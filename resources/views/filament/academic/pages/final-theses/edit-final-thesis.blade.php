<!-- Logic-free Edit Tugas Akhir (EditFinalThesis) page with selectable Progres Tahap stepper -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-stage-stepper', [
            'steps' => $this->stageSteps,
            'mode' => 'edit',
            'canManage' => true,
        ])

        {{ $this->content }}
    </div>
</x-filament-panels::page>
