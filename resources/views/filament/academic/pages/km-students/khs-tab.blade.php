<!-- Logic-free KHS Mahasiswa tab view for Kampus Berdampak > Mahasiswa -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0;">
        @include('filament.academic.components.km-student-summary-strip', [
            'summary' => $this->summaryStrip,
        ])

        {{ $this->table }}

        <x-filament::section compact>
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 1.5rem; font-size: 0.9rem;">
                <div>
                    <span style="opacity: 0.75;">{{ __('kampus_berdampak.students.khs.total_credits') }}:</span>
                    <strong style="margin-left: 0.35rem;">{{ $this->khsSummary['total_credits'] }}</strong>
                </div>
                <div>
                    <span style="opacity: 0.75;">{{ __('kampus_berdampak.students.khs.total_weighted') }}:</span>
                    <strong style="margin-left: 0.35rem;">{{ $this->khsSummary['total_weighted'] }}</strong>
                </div>
                <div>
                    <span style="opacity: 0.75;">{{ __('kampus_berdampak.students.khs.ips') }}:</span>
                    <x-filament::badge color="primary" size="sm" style="margin-left: 0.35rem;">
                        {{ $this->khsSummary['ips'] }}
                    </x-filament::badge>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
