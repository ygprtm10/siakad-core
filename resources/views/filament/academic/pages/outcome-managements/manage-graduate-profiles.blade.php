<x-filament-panels::page>
    <!-- Manajemen PL (Graduate Profiles) workspace inside OutcomeManagementResource, logic-free Blade template -->
    <div style="display: grid; gap: 1.25rem;">
        <!-- Top Curriculum Summary Strip -->
        @include('filament.academic.components.curriculum-summary-strip', $this->getSummaryStripData())

        <!-- Native Filament 5 Table -->
        {{ $this->table }}
    </div>
</x-filament-panels::page>
