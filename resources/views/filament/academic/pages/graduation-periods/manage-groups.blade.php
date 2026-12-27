<!-- Logic-free Kelompok Wisuda (ManageGraduationGroups) sub-navigation page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.graduation-period-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
