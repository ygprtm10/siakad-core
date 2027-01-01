<x-filament-panels::page>
    <!-- Filter-only report card with intentionally disabled output actions; logic-free Blade template -->
    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :heading="__('academic_reports.thesis_advisor_recap.deferred_heading')"
            :description="__('academic_reports.thesis_advisor_recap.deferred_description')"
        />

        <x-filament::section>
            {{ $this->form }}

            <x-slot name="footer">
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 0.75rem;">
                    <x-filament::button
                        type="button"
                        color="primary"
                        icon="heroicon-o-eye"
                        disabled
                        :tooltip="__('academic_reports.thesis_advisor_recap.disabled_tooltip')"
                    >
                        {{ __('academic_reports.common.actions.show') }}
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="info"
                        icon="heroicon-o-arrow-top-right-on-square"
                        disabled
                        :tooltip="__('academic_reports.thesis_advisor_recap.disabled_tooltip')"
                    >
                        {{ __('academic_reports.common.actions.open_new_tab') }}
                    </x-filament::button>
                </div>
            </x-slot>
        </x-filament::section>
    </div>
</x-filament-panels::page>
