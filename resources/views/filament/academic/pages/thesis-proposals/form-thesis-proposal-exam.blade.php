<!-- Shared logic-free Add/Edit Jadwal Ujian Proposal page with reactive unmet-requirements alert -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @if ($this->hasUnmetRequirements)
            <x-filament::callout
                color="danger"
                icon="heroicon-o-exclamation-triangle"
                :description="__('academic.thesis_proposals.exams.unmet_requirements_banner', ['stage' => $this->unmetStageName])"
            />
        @endif

        <form wire:submit="save" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </form>
    </div>
</x-filament-panels::page>
