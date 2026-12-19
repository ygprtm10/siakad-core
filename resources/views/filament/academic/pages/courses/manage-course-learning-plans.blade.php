<x-filament-panels::page>
    <!-- Course Summary Header shared across List Mode and Add/Edit Mode for Rencana Pembelajaran -->
    <div style="display: grid; gap: 1rem;">
        @include('filament.academic.components.course-summary-strip', $this->getSummaryStripData())

        @if ($this->mode === 'list')
            {{ $this->table }}
        @else
            <form wire:submit="saveLearningPlan">
                {{ $this->form }}
            </form>
        @endif
    </div>
</x-filament-panels::page>
