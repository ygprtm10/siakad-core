<!-- Native Filament 5 Re-Registration page (Registrasi Ulang) -->
<x-filament-panels::page>
    {{ $this->selectorForm }}

    @if ($this->selectedApplicant !== null)
        {{ $this->reregistrationSummaryInfolist }}
        {{ $this->table }}
    @endif
</x-filament-panels::page>
