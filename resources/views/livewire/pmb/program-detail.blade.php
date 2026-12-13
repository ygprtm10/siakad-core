<!-- Public Study Program Detail view built with native Filament 5 Blade UI components -->
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <!-- Breadcrumb trail -->
    <nav class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400" aria-label="Breadcrumb">
        <a href="{{ route('pmb.home') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
            {{ __('pmb.programs.detail.breadcrumb_home') }}
        </a>
        <span>/</span>
        <a href="{{ route('pmb.programs') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
            {{ __('pmb.programs.detail.breadcrumb_programs') }}
        </a>
        <span>/</span>
        <span class="font-semibold text-gray-950 dark:text-white">{{ $this->detail['program']->name }}</span>
    </nav>

    <!-- Program hero header -->
    <section class="mt-5 rounded-2xl bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 p-7 text-white shadow-sm sm:p-10">
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::badge color="primary" size="sm">
                {{ $this->detail['degree_label'] }}
            </x-filament::badge>

            @if ($this->detail['program']->accreditation)
                <x-filament::badge color="success" size="sm" icon="heroicon-m-check-badge">
                    {{ __('pmb.home.accreditation_prefix') }} {{ $this->detail['program']->accreditation }}
                </x-filament::badge>
            @endif

            @if ($this->detail['program']->learning_system)
                <x-filament::badge color="info" size="sm">
                    {{ $this->detail['program']->learning_system }}
                </x-filament::badge>
            @endif
        </div>

        <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
            {{ $this->detail['program']->name }}
        </h1>
        <p class="mt-2 text-sm font-medium text-primary-200 sm:text-base">
            {{ $this->detail['program']->faculty?->name }}
        </p>
    </section>

    <!-- 3 prominent Filament section stat cards: Degree Title, Study Duration, Credit Load (SKS) -->
    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach ($this->detail['stat_cards'] as $stat)
            <x-filament::section :icon="$stat['icon']" icon-color="primary" compact>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                <p class="mt-1 text-xl font-extrabold text-gray-950 dark:text-white">{{ $stat['value'] }}</p>
            </x-filament::section>
        @endforeach
    </div>

    <!-- Main 2-column content with native Filament tabs + sticky right CTA section -->
    <div class="mt-8 grid gap-8 lg:grid-cols-12 lg:items-start">
        <div class="space-y-6 lg:col-span-8" x-data="{ activeTab: 'about' }">
            <x-filament::tabs>
                <x-filament::tabs.item alpine-active="activeTab === 'about'" x-on:click="activeTab = 'about'">
                    {{ __('pmb.programs.detail.tabs.about') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item alpine-active="activeTab === 'curriculum'" x-on:click="activeTab = 'curriculum'">
                    {{ __('pmb.programs.detail.tabs.curriculum') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item alpine-active="activeTab === 'career'" x-on:click="activeTab = 'career'">
                    {{ __('pmb.programs.detail.tabs.career') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item alpine-active="activeTab === 'requirements'" x-on:click="activeTab = 'requirements'">
                    {{ __('pmb.programs.detail.tabs.requirements') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item alpine-active="activeTab === 'tuition'" x-on:click="activeTab = 'tuition'">
                    {{ __('pmb.programs.detail.tabs.tuition') }}
                </x-filament::tabs.item>
            </x-filament::tabs>

            <x-filament::section>
                <div x-show="activeTab === 'about'">
                    <h2 class="text-lg font-bold text-gray-950 dark:text-white">{{ __('pmb.programs.detail.tabs.about') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-gray-600 dark:text-gray-300">
                        {{ $this->detail['tabs']['about'] }}
                    </div>
                </div>

                <div x-show="activeTab === 'curriculum'" x-cloak>
                    <h2 class="text-lg font-bold text-gray-950 dark:text-white">{{ __('pmb.programs.detail.tabs.curriculum') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-gray-600 dark:text-gray-300">
                        {{ $this->detail['tabs']['curriculum'] }}
                    </div>
                </div>

                <div x-show="activeTab === 'career'" x-cloak>
                    <h2 class="text-lg font-bold text-gray-950 dark:text-white">{{ __('pmb.programs.detail.tabs.career') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-gray-600 dark:text-gray-300">
                        {{ $this->detail['tabs']['career'] }}
                    </div>
                </div>

                <div x-show="activeTab === 'requirements'" x-cloak>
                    <h2 class="text-lg font-bold text-gray-950 dark:text-white">{{ __('pmb.programs.detail.tabs.requirements') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-gray-600 dark:text-gray-300">
                        {{ $this->detail['tabs']['requirements'] }}
                    </div>

                    @if ($this->detail['offerings'] !== [])
                        <div class="mt-6 border-t border-gray-200 pt-6 dark:border-white/10">
                            <h3 class="text-sm font-bold text-gray-950 dark:text-white">{{ __('pmb.programs.detail.active_schedules_title') }}</h3>
                            <div class="mt-3 space-y-2.5">
                                @foreach ($this->detail['offerings'] as $offering)
                                    <div class="flex flex-col gap-2 rounded-xl bg-gray-50 px-4 py-3 dark:bg-white/5 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <a href="{{ $offering['detail_url'] }}" class="text-sm font-semibold text-gray-950 hover:text-primary-600 dark:text-white dark:hover:text-primary-400">
                                                {{ $offering['track_name'] }}
                                            </a>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $offering['wave_name'] }} &middot; {{ $offering['schedule_label'] }}</p>
                                        </div>
                                        <x-filament::badge :color="$offering['is_free'] ? 'success' : 'primary'">
                                            {{ $offering['effective_fee_label'] }}
                                        </x-filament::badge>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div x-show="activeTab === 'tuition'" x-cloak>
                    <h2 class="text-lg font-bold text-gray-950 dark:text-white">{{ __('pmb.programs.detail.tabs.tuition') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-gray-600 dark:text-gray-300">
                        {{ $this->detail['tabs']['tuition'] }}
                    </div>
                </div>
            </x-filament::section>
        </div>

        <!-- Sticky right-side Filament CTA card -->
        <aside class="lg:col-span-4 lg:sticky lg:top-24">
            <x-filament::section
                :heading="__('pmb.programs.detail.cta_eyebrow')"
                icon="heroicon-o-ticket"
                icon-color="primary"
            >
                <div class="flex items-baseline gap-2">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.programs.detail.cta_starting_from') }}</span>
                    <span class="text-2xl font-extrabold text-gray-950 dark:text-white">{{ $this->detail['starting_fee_label'] }}</span>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $this->detail['fee_range_label'] }}
                </p>

                <div class="mt-5 border-t border-gray-200 pt-5 dark:border-white/10">
                    <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                        {{ __('pmb.programs.detail.cta_benefits_title') }}
                    </p>
                    <ul class="mt-3 space-y-2.5 text-xs text-gray-600 dark:text-gray-300">
                        @foreach ($this->detail['benefits'] as $benefit)
                            <li class="flex items-start gap-2">
                                <x-filament::icon icon="heroicon-m-check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-success-500" />
                                <span>{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-6 space-y-2.5">
                    <x-filament::button
                        tag="a"
                        :href="$this->detail['register_url']"
                        color="primary"
                        size="md"
                        icon="heroicon-o-arrow-right"
                        icon-position="after"
                        class="w-full"
                    >
                        {{ __('pmb.programs.detail.cta_register_button') }}
                    </x-filament::button>

                    @if ($this->detail['brochure_url'])
                        <x-filament::button
                            tag="a"
                            :href="$this->detail['brochure_url']"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="gray"
                            outlined
                            size="sm"
                            icon="heroicon-o-document-arrow-down"
                            class="w-full"
                        >
                            {{ __('pmb.programs.detail.cta_brochure_button') }}
                        </x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        </aside>
    </div>
</div>
