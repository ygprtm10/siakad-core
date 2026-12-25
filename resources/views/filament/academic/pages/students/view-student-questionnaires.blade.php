<!-- Logic-free Kuesioner (Kuesioner Perkuliahan) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Native Filament 5 Questionnaire Period Status Callout -->
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="$this->questionnairesViewData['banner_message'] ?? __('academic.student_questionnaires.banners.closed')"
        />

        <!-- Native Filament 5 Kuesioner Dosen Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
