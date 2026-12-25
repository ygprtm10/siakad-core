<!-- Logic-free Kartu Hasil Studi (KHS Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Native Filament 5 Permendikbudristek No. 53/2023 Callout -->
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :heading="__('academic.student_khs.permendikbud_notice.title')"
            :description="__('academic.student_khs.permendikbud_notice.body')"
        />

        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Native Filament 5 Grade Announcement Status Callout -->
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="$this->khsViewData['announcement_message'] ?? __('academic.student_khs.banners.announcement_closed')"
        />

        <!-- Native Filament 5 KHS Course Grades Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        <!-- Summary Strip: Total SKS, Total Bobot, IPS -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 1.25rem; font-size: 0.875rem;">
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_khs.footer.total_sks') }}</span>
                    <x-filament::badge color="primary" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->khsViewData['total_sks'] ?? 0 }}
                    </x-filament::badge>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_khs.columns.bobot') }}</span>
                    <x-filament::badge color="gray" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->khsViewData['total_bobot_formatted'] ?? '0.00' }}
                    </x-filament::badge>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_khs.footer.ips') }}</span>
                    <x-filament::badge color="success" size="lg" style="font-variant-numeric: tabular-nums;">
                        {{ $this->khsViewData['ips_formatted'] ?? '0.00' }}
                    </x-filament::badge>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
