<!-- Native Filament 5 Applicant Requirement Checklist page (Kelengkapan Syarat) -->
<x-filament-panels::page>
    {{ $this->selectorForm }}

    @if ($this->selectedApplicant !== null)
        {{ $this->applicantSummaryInfolist }}
        {{ $this->table }}
    @endif
</x-filament-panels::page>
