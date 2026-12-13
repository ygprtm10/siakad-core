<!-- Public PMB Home storefront built with native Filament 5 Blade UI components -->
<div>
    <!-- Hero banner section -->
    <section class="relative overflow-hidden bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 text-white">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div class="max-w-3xl space-y-6">
                <x-filament::badge color="success" icon="heroicon-m-sparkles" size="sm">
                    {{ __('pmb.home.badge') }}
                </x-filament::badge>

                <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-5xl leading-tight">
                    {{ $this->branding['hero_headline'] }}
                </h1>

                <p class="max-w-2xl text-base leading-relaxed text-primary-100 sm:text-lg">
                    {{ $this->branding['hero_subheadline'] }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <x-filament::button
                        tag="a"
                        :href="route('pmb.register')"
                        color="primary"
                        size="lg"
                        icon="heroicon-o-arrow-right"
                        icon-position="after"
                    >
                        {{ __('pmb.home.register_cta') }}
                    </x-filament::button>

                    @if ($this->branding['brochure_url'])
                        <x-filament::button
                            tag="a"
                            :href="$this->branding['brochure_url']"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="gray"
                            size="lg"
                            icon="heroicon-o-arrow-down-tray"
                        >
                            {{ __('pmb.home.brochure_cta') }}
                        </x-filament::button>
                    @endif
                </div>

                <!-- Trust metrics bar -->
                <div class="grid max-w-lg grid-cols-3 gap-4 border-t border-white/15 pt-6">
                    <div>
                        <p class="text-2xl font-extrabold text-white">{{ $this->heroCounts['program_count'] }}+</p>
                        <p class="text-xs text-primary-200">{{ __('pmb.home.stats_accredited') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-white">{{ $this->heroCounts['track_count'] }}</p>
                        <p class="text-xs text-primary-200">{{ __('pmb.home.stats_tracks') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-white">100%</p>
                        <p class="text-xs text-primary-200">{{ __('pmb.home.stats_online') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Registration Tracks section with Academic Year & Track Filament select filters -->
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
                    {{ __('pmb.home.tracks_heading') }}
                </h2>
                <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400 sm:text-base">
                    {{ __('pmb.home.tracks_subheading') }}
                </p>
            </div>

            <!-- Live Academic Period & Track filters using native Filament input wrappers -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:min-w-[28rem]">
                <div>
                    <label for="pmb-home-period" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        {{ __('pmb.home.filter_period') }}
                    </label>
                    <x-filament::input.wrapper prefix-icon="heroicon-o-calendar">
                        <x-filament::input.select id="pmb-home-period" wire:model.live="selectedPeriodId">
                            <option value="">{{ __('pmb.home.filter_all_periods') }}</option>
                            @foreach ($this->periodOptions as $periodOption)
                                <option value="{{ $periodOption['id'] }}">{{ $periodOption['label'] }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div>
                    <label for="pmb-home-track" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        {{ __('pmb.home.filter_track') }}
                    </label>
                    <x-filament::input.wrapper prefix-icon="heroicon-o-tag">
                        <x-filament::input.select id="pmb-home-track" wire:model.live="selectedTrackId">
                            <option value="">{{ __('pmb.home.filter_all_tracks') }}</option>
                            @foreach ($this->trackOptions as $trackOption)
                                <option value="{{ $trackOption['id'] }}">{{ $trackOption['label'] }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            </div>
        </div>

        <!-- Degree-grouped Registration Track cards (Undergraduate, RPL, Master) -->
        @if ($this->groupedTrackCards !== [])
            <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->groupedTrackCards as $card)
                    <x-filament::section
                        :heading="$card['degree_label']"
                        :description="$card['summary']"
                        icon="heroicon-o-academic-cap"
                        icon-color="primary"
                    >
                        <x-slot name="afterHeader">
                            <x-filament::badge color="primary" size="sm">
                                {{ $card['degree_level'] }}
                            </x-filament::badge>
                        </x-slot>

                        <div class="space-y-4">
                            <div class="grid grid-cols-1 gap-3 rounded-xl bg-gray-50 p-3.5 dark:bg-white/5 sm:grid-cols-2">
                                <div>
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.home.fee_label') }}</p>
                                    <p class="mt-0.5 text-sm font-bold text-gray-950 dark:text-white">{{ $card['fee_range_label'] }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.home.schedule_label') }}</p>
                                    <p class="mt-0.5 text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $card['date_range_label'] }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($card['track_names'] as $trackName)
                                    <x-filament::badge color="gray" size="sm">
                                        {{ $trackName }}
                                    </x-filament::badge>
                                @endforeach
                            </div>

                            <div class="pt-1">
                                <x-filament::button
                                    tag="a"
                                    :href="$card['tracks_url']"
                                    color="primary"
                                    size="sm"
                                    icon="heroicon-o-chevron-right"
                                    icon-position="after"
                                    class="w-full"
                                >
                                    {{ $card['cta_label'] }}
                                </x-filament::button>
                            </div>
                        </div>
                    </x-filament::section>
                @endforeach
            </div>
        @else
            <div class="mt-8">
                <x-filament::section>
                    <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('pmb.home.no_tracks_found') }}
                    </p>
                </x-filament::section>
            </div>
        @endif
    </section>

    <!-- Available Study Programs preview with native Filament tabs -->
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
                    {{ __('pmb.home.programs_heading') }}
                </h2>
                <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400 sm:text-base">
                    {{ __('pmb.home.programs_subheading') }}
                </p>
            </div>

            <x-filament::button
                tag="a"
                :href="route('pmb.programs')"
                color="gray"
                outlined
                size="sm"
                icon="heroicon-o-arrow-right"
                icon-position="after"
            >
                {{ __('pmb.home.view_all_programs') }}
            </x-filament::button>
        </div>

        <!-- Native Filament degree filter tabs -->
        <div class="mt-6">
            <x-filament::tabs>
                @foreach ($this->degreeTabs as $degreeKey => $degreeLabel)
                    <x-filament::tabs.item
                        :active="$activeDegreeTab === $degreeKey"
                        wire:click="selectDegreeTab('{{ $degreeKey }}')"
                    >
                        {{ $degreeLabel }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        </div>

        <!-- Study Program preview cards -->
        <div class="mt-7 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->previewPrograms as $program)
                <x-filament::section>
                    <div class="flex h-full flex-col justify-between gap-5">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-filament::badge color="primary" size="sm">
                                    {{ $program['degree_level'] }}
                                    @if ($program['degree_title'])
                                        &middot; {{ $program['degree_title'] }}
                                    @endif
                                </x-filament::badge>

                                @if ($program['accreditation'])
                                    <x-filament::badge color="success" size="sm" icon="heroicon-m-check-badge">
                                        {{ __('pmb.home.accreditation_prefix') }} {{ $program['accreditation'] }}
                                    </x-filament::badge>
                                @endif
                            </div>

                            <h3 class="mt-4 text-lg font-bold text-gray-950 dark:text-white">
                                <a href="{{ $program['detail_url'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
                                    {{ $program['name'] }}
                                </a>
                            </h3>
                            <p class="mt-1 text-xs font-medium text-gray-500 dark:text-gray-400">
                                {{ $program['faculty_name'] }} &middot; {{ $program['total_credits'] }} {{ __('pmb.home.credits_suffix') }}
                            </p>

                            @if ($program['short_career_summary'])
                                <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-gray-300 line-clamp-3">
                                    {{ $program['short_career_summary'] }}
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 border-t border-gray-200 pt-4 dark:border-white/10">
                            <x-filament::button
                                tag="a"
                                :href="$program['detail_url']"
                                color="gray"
                                outlined
                                size="sm"
                                class="flex-1"
                            >
                                {{ __('pmb.home.view_detail') }}
                            </x-filament::button>
                            <x-filament::button
                                tag="a"
                                :href="$program['register_url']"
                                color="primary"
                                size="sm"
                                class="flex-1"
                            >
                                {{ __('pmb.home.select_program') }}
                            </x-filament::button>
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    </section>

    <!-- Bottom consultation, promo, and FAQ callout cards -->
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
                {{ __('pmb.home.consultation_heading') }}
            </h2>
            <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">
                {{ __('pmb.home.consultation_subheading') }}
            </p>
        </div>

        <div class="mt-6 grid gap-6 md:grid-cols-3">
            @foreach ($this->consultationCallouts as $callout)
                <x-filament::section
                    :heading="$callout['title']"
                    :icon="$callout['icon']"
                    :icon-color="$callout['color']"
                >
                    <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ $callout['description'] }}
                    </p>

                    <div class="mt-4">
                        <x-filament::button
                            tag="a"
                            :href="$callout['url']"
                            :target="$callout['external'] ? '_blank' : null"
                            :rel="$callout['external'] ? 'noopener noreferrer' : null"
                            :color="$callout['color']"
                            size="sm"
                            icon="heroicon-o-arrow-right"
                            icon-position="after"
                        >
                            {{ $callout['cta'] }}
                        </x-filament::button>
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    </section>
</div>
