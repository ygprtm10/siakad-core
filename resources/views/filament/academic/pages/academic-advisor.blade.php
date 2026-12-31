<x-filament-panels::page>
    <!-- SIM Akademik Pembimbing Akademik (/academic/set-dpa); 100% native Filament 5 surfaces, logic-free Blade -->
    <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Top 2-Column Reactive Filter Card -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- Read-Only Native Filament 5 Table (Actions Disabled per Scope) -->
        <div class="min-w-0 w-full max-w-full" data-academic-advisor-table style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
