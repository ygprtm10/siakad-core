<!-- Reusable SEVIMA ProFeeder 4-box reporting page layout with native Filament table -->
<x-filament-panels::page>
    @include('filament.bridgefeeder.components.summary-cards', ['counts' => $this->summaryCounts])

    {{ $this->table }}
</x-filament-panels::page>
