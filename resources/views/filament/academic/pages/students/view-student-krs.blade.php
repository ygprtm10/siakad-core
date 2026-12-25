<!-- Logic-free Kartu Rencana Studi (Riwayat KRS) sub-navigation page inside StudentResource -->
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

        <!-- Native Filament 5 KRS Period & Validation Status Callout -->
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :heading="$this->krsViewData['period_banner_line'] ?? '-'"
            :description="$this->krsViewData['validation_banner_line'] ?? '-'"
        />

        <!-- Native Filament 5 Enrolled Courses Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        <!-- Summary Strip: Total SKS & Batas SKS -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 1.25rem; font-size: 0.875rem;">
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_krs.footer.total_sks') }}</span>
                    <x-filament::badge color="primary" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->krsViewData['total_sks'] ?? 0 }}
                    </x-filament::badge>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_krs.footer.credit_limit') }}</span>
                    <x-filament::badge color="gray" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->krsViewData['credit_limit'] ?? 24 }}
                    </x-filament::badge>
                </div>
            </div>
        </x-filament::section>

        <!-- Native Filament 5 Permendikbudristek No. 53/2023 Regulatory Callout -->
        <x-filament::callout
            color="warning"
            icon="heroicon-o-exclamation-triangle"
            :heading="__('academic.student_krs.permendikbud_notice.title')"
            :description="__('academic.student_krs.permendikbud_notice.body')"
        />
    </div>
</x-filament-panels::page>
