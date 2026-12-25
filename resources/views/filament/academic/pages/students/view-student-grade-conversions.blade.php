<!-- Logic-free Nilai Konversi (Konversi Nilai / Mahasiswa Pindahan) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Transfer-Tailored 2-Column Student Summary Strip -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 1.75rem; width: 100%; min-width: 0;">
                <div style="display: grid; gap: 0.5rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.nim') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['nim'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.name') }}</span>
                        <span style="font-weight: 600;">{{ $this->conversionsViewData['header']['name'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.study_program') }}</span>
                        <span style="font-weight: 500;">{{ $this->conversionsViewData['header']['study_program'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.transfer_status') }}</span>
                        <span style="font-weight: 500;">{{ $this->conversionsViewData['header']['transfer_status'] ?? '-' }}</span>
                    </div>
                </div>

                <div style="display: grid; gap: 0.5rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.origin_nim') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['origin_nim'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.entry_year') }}</span>
                        <span style="font-weight: 500; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['entry_year'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.student_grade_conversions.header.curriculum_year') }}</span>
                        <span style="font-weight: 500; font-variant-numeric: tabular-nums;">{{ $this->conversionsViewData['header']['curriculum_year'] ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Native Filament 5 Empty Info Callout OR Native Filament 5 Conversion Table -->
        @if (! ($this->conversionsViewData['has_rows'] ?? false))
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('academic.student_grade_conversions.empty_banner')"
            />
        @else
            <div style="min-width: 0; width: 100%; max-width: 100%;">
                {{ $this->table }}
            </div>

            <!-- Summary Strip: Total SKS Asal & Tujuan -->
            <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 1.25rem; font-size: 0.875rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_grade_conversions.total_credits') }} ({{ __('academic.student_grade_conversions.columns.origin_group') }})</span>
                        <x-filament::badge color="gray" size="lg" style="font-variant-numeric: tabular-nums;">
                            {{ $this->conversionsViewData['total_origin_credits'] ?? 0 }}
                        </x-filament::badge>
                    </div>
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                        <span style="font-weight: 600; opacity: 0.8;">{{ __('academic.student_grade_conversions.total_credits') }} ({{ __('academic.student_grade_conversions.columns.target_group') }})</span>
                        <x-filament::badge color="primary" size="lg" style="font-variant-numeric: tabular-nums;">
                            {{ $this->conversionsViewData['total_target_credits'] ?? 0 }}
                        </x-filament::badge>
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
