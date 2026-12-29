<!-- Logic-free Create/Edit Pengaturan Periode Yudisium page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @if ($this->hasParticipants)
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('yudisium.periods.participant_lock_notice')"
            />
        @endif

        <form wire:submit="savePeriod" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%;">
            {{ $this->form }}

            <x-filament::section
                :heading="__('yudisium.periods.sections.select_study_programs')"
                :description="__('yudisium.periods.sections.select_study_programs_desc')"
                style="min-width: 0; width: 100%;"
            >
                <div style="display: flex; flex-direction: column; gap: 0.875rem;">
                    @if (filled($this->studyProgramError))
                        <x-filament::callout
                            color="danger"
                            icon="heroicon-o-exclamation-circle"
                            :description="$this->studyProgramError"
                        />
                    @endif

                    @include('filament.academic.components.yudisium-period-study-program-tree', [
                        'tree' => $this->programTreeView,
                    ])
                </div>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
