<!-- Logic-free Bimbingan Tugas Akhir list sub-navigation page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @if (! $this->hasAnySupervisions())
            <x-filament::section :heading="__('academic.final_theses.supervisions.section_heading')" style="min-width: 0; width: 100%; max-width: 100%;">
                <x-filament::callout
                    color="gray"
                    icon="heroicon-o-information-circle"
                    :description="__('academic.final_theses.supervisions.empty_callout')"
                />
            </x-filament::section>
        @else
            <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
                {{ $this->table }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
