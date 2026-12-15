<x-filament-panels::page>
    <!-- Parameter-only User Login Log Report filter card routing to standalone report output -->
    <form wire:submit="showReport">
        <x-filament::section
            :heading="__('gate.login_log_report.sections.filters')"
            :description="__('gate.login_log_report.sections.filters_description')"
        >
            {{ $this->form }}

            <x-slot name="footer">
                <div class="flex flex-wrap items-center gap-3">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-document-text"
                        color="primary"
                    >
                        {{ __('gate.login_log_report.actions.preview') }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="$this->outputUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        icon="heroicon-o-arrow-top-right-on-square"
                        color="info"
                    >
                        {{ __('gate.login_log_report.actions.open_new_tab') }}
                    </x-filament::button>
                </div>
            </x-slot>
        </x-filament::section>
    </form>
</x-filament-panels::page>
