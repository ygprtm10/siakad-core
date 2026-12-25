<!-- Logic-free Status Semester Detail page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <x-slot name="heading">
                {{ __('academic.semester_statuses.detail_subheading') }}
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem 2rem; min-width: 0; width: 100%;">
                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.semester_statuses.fields.period') }}</span>
                        <span style="font-weight: 600;">{{ $this->detailViewData['period'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: center;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.semester_statuses.fields.status_code') }}</span>
                        <div>
                            <x-filament::badge :color="$this->detailViewData['status_color'] ?? 'gray'" size="sm">
                                {{ $this->detailViewData['status_label'] ?? '-' }}
                            </x-filament::badge>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.semester_statuses.fields.semester_package') }}</span>
                        <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $this->detailViewData['semester_package'] ?? '-' }}</span>
                    </div>
                </div>

                <div style="display: grid; gap: 0.65rem; min-width: 0;">
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.semester_statuses.fields.sk_number') }}</span>
                        <span style="min-width: 0; overflow-wrap: break-word;">{{ $this->detailViewData['sk_number'] ?? '-' }}</span>
                    </div>
                    <div style="display: grid; grid-template-columns: minmax(8.5rem, 10rem) minmax(0, 1fr); gap: 0.5rem; font-size: 0.875rem; align-items: baseline;">
                        <span style="font-weight: 600; opacity: 0.78;">{{ __('academic.semester_statuses.fields.sk_date') }}</span>
                        <span style="font-variant-numeric: tabular-nums;">{{ $this->detailViewData['sk_date'] ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
