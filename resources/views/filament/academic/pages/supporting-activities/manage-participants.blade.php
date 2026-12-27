<!-- Logic-free Peserta Kegiatan (ManageSupportingActivityParticipants) sub-navigation page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.supporting-activity-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::callout
            color="warning"
            icon="heroicon-o-exclamation-triangle"
            :heading="__('supporting_activity.participants.warning_title')"
            :description="__('supporting_activity.participants.warning_body')"
        />

        <div style="min-width: 0; width: 100%; max-width: 100%; overflow-x: auto;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
