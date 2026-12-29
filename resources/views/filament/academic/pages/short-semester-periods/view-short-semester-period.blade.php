<!-- Logic-free Detail Periode Semester Pendek view -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <x-filament::section :heading="__('short_semester.periods.sections.detail_period')">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem 2rem; font-size: 0.875rem;">
                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.code') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['code'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.academic_year') }}</span>
                    <span>{{ $this->detailViewData['academic_year'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.name') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['name'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.is_active') }}</span>
                    <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                        @if (! empty($this->detailViewData['is_active']))
                            <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem; color: #16a34a;" />
                            <span style="font-weight: 600;">{{ __('short_semester.boolean.yes') }}</span>
                        @else
                            <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem; color: #dc2626;" />
                            <span>{{ __('short_semester.boolean.no') }}</span>
                        @endif
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.short_name') }}</span>
                    <span>{{ $this->detailViewData['short_name'] ?? '-' }}</span>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('short_semester.periods.sections.detail_rules')">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.85rem 2rem; font-size: 0.875rem;">
                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.offering_start_date') }}</span>
                    <span>{{ $this->detailViewData['offering_start_date'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.lecture_start_date') }}</span>
                    <span>{{ $this->detailViewData['lecture_start_date'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.offering_end_date') }}</span>
                    <span>{{ $this->detailViewData['offering_end_date'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.lecture_end_date') }}</span>
                    <span>{{ $this->detailViewData['lecture_end_date'] ?? '-' }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.min_applicants') }}</span>
                    <span style="font-weight: 600;">{{ $this->detailViewData['min_applicants'] ?? 0 }}</span>
                </div>

                <div style="display: grid; grid-template-columns: minmax(10rem, 13rem) minmax(0, 1fr); gap: 0.5rem; align-items: center;">
                    <span style="font-weight: 600; opacity: 0.75;">{{ __('short_semester.periods.fields.show_fee_estimation') }}</span>
                    <div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                        @if (! empty($this->detailViewData['show_fee_estimation']))
                            <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem; color: #16a34a;" />
                            <span style="font-weight: 600;">{{ __('short_semester.boolean.yes') }}</span>
                        @else
                            <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem; color: #dc2626;" />
                            <span>{{ __('short_semester.boolean.no') }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
