<x-filament-panels::page>
    @include('filament.academic.components.lecture-class-summary-strip', [
        'summary' => $this->summaryViewData,
        'showParticipantsRatio' => false,
    ])
    {{ $this->table }}
</x-filament-panels::page>
