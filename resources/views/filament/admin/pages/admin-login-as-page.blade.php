<x-filament-panels::page>
    <!-- Native Filament 5 Admin Login As page (/admin/set-loginas) -->
    <div class="space-y-6">
        <x-filament::callout
            color="warning"
            icon="heroicon-o-information-circle"
            :heading="__('gate.admin_login_as.notice_heading')"
            :description="$this->noticeDescription"
        />

        <form wire:submit="loginAs">
            <x-filament::section
                :heading="__('gate.admin_login_as.section_heading')"
                :description="__('gate.admin_login_as.section_description')"
            >
                {{ $this->form }}

                <x-slot name="footer">
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <x-filament::button
                            type="submit"
                            color="primary"
                            icon="heroicon-o-arrow-right-on-rectangle"
                            wire:loading.attr="disabled"
                        >
                            {{ __('gate.admin_login_as.actions.login') }}
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        </form>
    </div>
</x-filament-panels::page>
