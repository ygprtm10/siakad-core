<x-filament-panels::page>
    <!-- Filter page for Laporan > Laporan Manual > Cetak Laporan Manual; logic-free Blade template -->
    <div
        class="space-y-4"
        x-data
        x-on:open-report-tab.window="if ($event.detail && $event.detail.url) { window.open($event.detail.url, '_blank', 'noopener,noreferrer'); }"
    >
        @if (! $this->hasManualTemplates)
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :heading="__('academic_reports.manual_report.empty_heading')"
            >
                {{ __('academic_reports.manual_report.empty_description') }}
            </x-filament::callout>
        @endif

        <form wire:submit="showReport">
            <x-filament::section>
                {{ $this->form }}

                @if ($this->selectedTemplateName !== null)
                    <div class="mt-4">
                        <x-filament::callout
                            color="success"
                            icon="heroicon-o-document-text"
                            :heading="__('academic_reports.manual_report.selected_info_heading')"
                        >
                            {{ __('academic_reports.manual_report.selected_info_description', ['name' => $this->selectedTemplateName]) }}
                        </x-filament::callout>
                    </div>
                @endif

                <x-slot name="footer">
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <x-filament::button
                            type="submit"
                            color="primary"
                            icon="heroicon-o-eye"
                            :disabled="! $this->canSubmitReport"
                        >
                            {{ __('academic_reports.common.actions.show') }}
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            color="info"
                            icon="heroicon-o-arrow-top-right-on-square"
                            wire:click="openInNewTab"
                            :disabled="! $this->canSubmitReport"
                        >
                            {{ __('academic_reports.common.actions.open_new_tab') }}
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
