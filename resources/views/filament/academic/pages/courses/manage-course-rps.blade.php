<x-filament-panels::page>
    <!-- Course Summary Header and native Filament 5 Infolist/Edit Form toggle for Detail RPS -->
    <div style="display: grid; gap: 1rem;">
        @include('filament.academic.components.course-summary-strip', $this->getSummaryStripData())

        @if (! $this->isEditing)
            {{ $this->rpsInfolist }}
        @else
            <form wire:submit="saveRps">
                {{ $this->form }}
            </form>
        @endif
    </div>
</x-filament-panels::page>
