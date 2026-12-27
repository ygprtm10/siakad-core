<!-- Logic-free Create / Edit Kelompok Wisuda page inside GraduationPeriodResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.graduation-period-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <form wire:submit="saveGroup" style="display: flex; flex-direction: column; gap: 1.25rem;">
            {{ $this->form }}

            <x-filament::section :heading="__('graduation_period.groups.sections.study_programs')">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    @if (! empty($this->studyProgramError))
                        <x-filament::callout
                            color="danger"
                            icon="heroicon-o-exclamation-circle"
                            :description="$this->studyProgramError"
                        />
                    @endif

                    @include('filament.academic.components.graduation-group-study-program-tree', [
                        'tree' => $this->programTreeView,
                    ])

                    <x-filament::callout
                        color="info"
                        icon="heroicon-o-calculator"
                        :heading="__('graduation_period.groups.counters.selected_graduates', [
                            'count' => (int) ($this->countersView['selected_graduates'] ?? 0),
                        ])"
                        :description="__('graduation_period.groups.counters.total_guests', [
                            'count' => (int) ($this->countersView['total_guests'] ?? 0),
                        ])"
                    />
                </div>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
