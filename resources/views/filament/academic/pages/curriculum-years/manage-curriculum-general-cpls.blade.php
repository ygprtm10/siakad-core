<x-filament-panels::page>
    <!-- CPL Umum (General CPL) workspace inside CurriculumYearResource, logic-free Blade template -->
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Curriculum Year Summary Strip -->
        @include('filament.academic.components.curriculum-year-summary-strip', $this->getSummaryStripData())

        <!-- Native Filament 5 Table -->
        {{ $this->table }}
    </div>
</x-filament-panels::page>
