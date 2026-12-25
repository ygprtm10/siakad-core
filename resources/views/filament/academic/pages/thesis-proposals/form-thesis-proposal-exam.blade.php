<!-- Shared logic-free Add/Edit Jadwal Ujian Proposal page with reactive unmet-requirements alert -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @if ($this->hasUnmetRequirements)
            <div style="background: #FEE2E2; border: 1px solid #FCA5A5; color: #991B1B; border-radius: 0.5rem; padding: 0.85rem 1.1rem; font-size: 0.875rem; font-weight: 600; display: flex; align-items: center; gap: 0.6rem;">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width: 1.2rem; height: 1.2rem; flex-shrink: 0;" />
                <span>{{ __('academic.thesis_proposals.exams.unmet_requirements_banner', ['stage' => $this->unmetStageName]) }}</span>
            </div>
        @endif

        <form wire:submit="save" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </form>
    </div>
</x-filament-panels::page>
