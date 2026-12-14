<!-- Native Filament 5 Applicant Score Entry page (Pengisian Nilai) -->
<x-filament-panels::page>
    {{ $this->selectorForm }}

    @if ($this->selectedApplicant !== null)
        {{ $this->applicantSummaryInfolist }}
        {{ $this->table }}
    @endif
</x-filament-panels::page>
