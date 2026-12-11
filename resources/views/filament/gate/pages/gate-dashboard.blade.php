<!-- Native Filament Gate module launcher dashboard displaying user scope context and role-filtered module cards -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Authenticated user profile summary, assigned roles, and unit scopes -->
        <x-filament::section
            :heading="$this->currentUserName"
            :description="$this->currentUserIdentifier"
            icon="heroicon-o-building-library"
            icon-color="primary"
        >
            @if ($this->activePeriodLabel)
                <x-slot name="afterHeader">
                    <x-filament::badge color="primary" icon="heroicon-o-calendar-days">
                        {{ __('gate.launcher.active_period', ['period' => $this->activePeriodLabel]) }}
                    </x-filament::badge>
                </x-slot>
            @endif

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1rem;">
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.375rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.75;">
                        <x-filament::icon icon="heroicon-o-shield-check" :size="\Filament\Support\Enums\IconSize::Small" />
                        <span>{{ __('gate.launcher.roles_label') }}</span>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        @foreach ($this->roleBadges as $roleBadge)
                            <x-filament::badge :color="$roleBadge['color']">
                                {{ $roleBadge['label'] }}
                            </x-filament::badge>
                        @endforeach
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.375rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.75;">
                        <x-filament::icon icon="heroicon-o-academic-cap" :size="\Filament\Support\Enums\IconSize::Small" />
                        <span>{{ __('gate.launcher.unit_scopes_label') }}</span>
                    </div>

                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        @foreach ($this->unitScopeBadges as $scopeBadge)
                            <x-filament::badge :color="$scopeBadge['color']">
                                {{ $scopeBadge['label'] }}
                            </x-filament::badge>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Role-filtered application module cards -->
        @if ($this->modules !== [])
            <x-filament::section
                :heading="__('gate.launcher.available_modules_heading')"
                :description="__('gate.launcher.available_modules_description')"
                icon="heroicon-o-squares-2x2"
                icon-color="gray"
            >
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(19rem, 1fr)); gap: 1.25rem;">
                    @foreach ($this->modules as $module)
                        <x-filament::section
                            :heading="$module['title']"
                            :icon="$module['icon']"
                            :icon-color="$module['color']"
                            secondary
                        >
                            <x-slot name="afterHeader">
                                <x-filament::badge :color="$module['color']">
                                    {{ $module['badge'] }}
                                </x-filament::badge>
                            </x-slot>

                            <p style="font-size: 0.875rem; line-height: 1.5; opacity: 0.85;">
                                {{ $module['description'] }}
                            </p>

                            <x-slot name="footer">
                                <x-filament::button
                                    tag="a"
                                    :href="$module['url']"
                                    :color="$module['color']"
                                    icon="heroicon-o-arrow-right"
                                    icon-position="after"
                                    style="width: 100%;"
                                >
                                    {{ __('gate.launcher.open_module') }}
                                </x-filament::button>
                            </x-slot>
                        </x-filament::section>
                    @endforeach
                </div>
            </x-filament::section>
        @else
            <x-filament::empty-state
                icon="heroicon-o-squares-2x2"
                :heading="__('gate.launcher.empty_heading')"
                :description="__('gate.launcher.empty_description')"
            />
        @endif
    </div>
</x-filament-panels::page>
