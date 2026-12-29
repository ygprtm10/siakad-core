<!-- Logic-free Create/Edit Supporting Activity page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <form wire:submit="saveActivity" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%;">
            {{ $this->form }}

            <x-filament::section
                :heading="__('supporting_activity.sections.study_programs_distribution')"
                :description="__('supporting_activity.sections.study_programs_distribution_desc')"
                style="min-width: 0; width: 100%;"
            >
                @include('filament.academic.components.yudisium-period-study-program-tree', [
                    'tree' => $this->programTreeView,
                ])
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
