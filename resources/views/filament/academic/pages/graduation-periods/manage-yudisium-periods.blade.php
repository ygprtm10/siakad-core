<!-- Logic-free Periode Peserta Yudisium (ManageGraduationYudisiumPeriods) sub-navigation page -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.graduation-period-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section compact style="min-width: 0; width: 100%;">
            <div style="max-width: 24rem;">
                {{ $this->form }}
            </div>
        </x-filament::section>

        <x-filament::section
            :heading="__('graduation_period.yudisium_periods.section_heading')"
            style="min-width: 0; width: 100%;"
        >
            @if (count($this->yudisiumItems) === 0)
                <x-filament::callout
                    color="gray"
                    icon="heroicon-o-information-circle"
                    :description="__('graduation_period.yudisium_periods.empty_year')"
                />
            @else
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.75rem;">
                    @foreach ($this->yudisiumItems as $item)
                        <label
                            wire:key="grad-yp-{{ $item['id'] }}"
                            style="display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 0.9rem; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.28); cursor: pointer;"
                        >
                            <x-filament::input.checkbox
                                :checked="$item['is_attached']"
                                :disabled="! $this->canManage()"
                                wire:click="toggleYudisiumPeriod({{ $item['id'] }}, {{ $item['is_attached'] ? 'false' : 'true' }})"
                            />
                            <div style="display: grid; gap: 0.15rem; min-width: 0;">
                                <span style="font-size: 0.875rem; font-weight: 600; overflow-wrap: break-word;">
                                    {{ $item['name'] }}
                                </span>
                                <span style="font-size: 0.75rem; opacity: 0.72;">
                                    {{ $item['academic_period_name'] }}
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
