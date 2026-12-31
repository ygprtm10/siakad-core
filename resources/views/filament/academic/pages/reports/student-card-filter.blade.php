<x-filament-panels::page>
    <!-- Parameter filter page for Laporan > Mahasiswa > KTM Per Mahasiswa (repp-ktm); logic-free Blade template -->
    <div
        class="space-y-4"
        x-data
        x-on:open-report-tab.window="if ($event.detail && $event.detail.url) { window.open($event.detail.url, '_blank', 'noopener,noreferrer'); }"
    >
        <x-filament::callout
            :color="$this->hasKtmBackground ? 'info' : 'warning'"
            icon="heroicon-o-photo"
            :heading="__('academic_reports.student_card.background_notice_heading')"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span>
                    {{ $this->hasKtmBackground
                        ? __('academic_reports.student_card.background_configured')
                        : __('academic_reports.student_card.background_missing') }}
                </span>

                <x-filament::link
                    :href="$this->appSettingsUrl"
                    icon="heroicon-o-cog-6-tooth"
                    color="primary"
                >
                    {{ __('academic_reports.student_card.background_settings_link') }}
                </x-filament::link>
            </div>
        </x-filament::callout>

        <form wire:submit="showReport">
            <x-filament::section>
                {{ $this->form }}

                <x-slot name="footer">
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <x-filament::button
                            type="submit"
                            color="primary"
                            icon="heroicon-o-eye"
                        >
                            {{ __('academic_reports.common.actions.show') }}
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            color="info"
                            icon="heroicon-o-arrow-top-right-on-square"
                            wire:click="openInNewTab"
                        >
                            {{ __('academic_reports.common.actions.open_new_tab') }}
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
