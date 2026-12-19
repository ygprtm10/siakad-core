<x-filament-panels::page>
    <!-- Course Summary Header and native Filament 5 Table/Repeater toggle for Data CPMK -->
    <div style="display: grid; gap: 1rem;">
        @include('filament.academic.components.course-summary-strip', $this->getSummaryStripData())

        @if (! $this->isEditing)
            @if (! $this->hasCpmks())
                <x-filament::section compact>
                    <div style="display: flex; align-items: center; gap: 0.75rem; border-left: 3px solid #D97706; padding-left: 0.875rem;">
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width: 1.25rem; height: 1.25rem; color: #D97706; flex-shrink: 0;" />
                        <span style="font-size: 0.875rem;">
                            {{ __('academic.curriculum_management.courses.cpmk.empty.callout') }}
                        </span>
                    </div>
                </x-filament::section>
            @endif

            {{ $this->table }}
        @else
            <form wire:submit="saveCpmks">
                {{ $this->form }}
            </form>
        @endif
    </div>
</x-filament-panels::page>
