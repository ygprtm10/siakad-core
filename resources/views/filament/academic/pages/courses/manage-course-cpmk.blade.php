<x-filament-panels::page>
    <!-- Course Summary Header and native Filament 5 Table/Repeater toggle for Data CPMK -->
    <div style="display: grid; gap: 1rem;">
        @include('filament.academic.components.course-summary-strip', $this->getSummaryStripData())

        @if (! $this->isEditing)
            @if (! $this->hasCpmks())
                <x-filament::callout
                    color="warning"
                    icon="heroicon-o-exclamation-triangle"
                    :description="__('academic.curriculum_management.courses.cpmk.empty.callout')"
                />
            @endif

            {{ $this->table }}
        @else
            <form wire:submit="saveCpmks">
                {{ $this->form }}
            </form>
        @endif
    </div>
</x-filament-panels::page>
