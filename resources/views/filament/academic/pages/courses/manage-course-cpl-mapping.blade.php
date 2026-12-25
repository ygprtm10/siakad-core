<x-filament-panels::page>
    <!-- Course Summary Header shared across Pemetaan CPL, Data CPMK, and Detail RPS -->
    <div style="display: grid; gap: 1rem;">
        @include('filament.academic.components.course-summary-strip', $this->getSummaryStripData())

        @if (! $this->isEditing)
            @if (! $this->hasMappings())
                <x-filament::callout
                    color="warning"
                    icon="heroicon-o-exclamation-triangle"
                    :description="__('academic.curriculum_management.courses.cpl.empty.callout')"
                />
            @endif

            {{ $this->table }}
        @else
            <form wire:submit="saveMappings">
                {{ $this->form }}
            </form>
        @endif
    </div>
</x-filament-panels::page>
