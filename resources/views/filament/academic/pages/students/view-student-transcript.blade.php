<!-- Logic-free Transkrip (Transkrip Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Official Transcript Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        <!-- Summary Strip: Total SKS, Total Bobot, IPK -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 1.25rem; font-size: 0.875rem;">
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_transcript.footer.total') }} ({{ __('academic.student_transcript.columns.credits') }})</span>
                    <x-filament::badge color="primary" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->transcriptViewData['total_sks'] ?? 0 }}
                    </x-filament::badge>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_transcript.columns.bobot') }}</span>
                    <x-filament::badge color="gray" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->transcriptViewData['total_bobot_formatted'] ?? '0,00' }}
                    </x-filament::badge>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_transcript.footer.ipk') }}</span>
                    <x-filament::badge color="success" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->transcriptViewData['ipk_formatted'] ?? '0,00' }}
                    </x-filament::badge>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
