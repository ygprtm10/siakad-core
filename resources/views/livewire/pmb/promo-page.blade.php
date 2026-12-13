<!-- Public Promo, Scholarships & Tuition page built with native Filament 5 Blade UI components -->
<div>
    <!-- Hero header -->
    <section class="bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 py-14 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-primary-200" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="hover:text-white transition">{{ __('pmb.programs.detail.breadcrumb_home') }}</a>
                <span>/</span>
                <span class="font-semibold text-white">{{ __('pmb.nav.promo') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
                {{ __('pmb.promo.title') }}
            </h1>
            <p class="mt-2.5 max-w-3xl text-sm leading-relaxed text-primary-100 sm:text-base">
                {{ __('pmb.promo.subtitle') }}
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 space-y-10">
        <!-- Quick category cards: Study Programs, Registration Tracks, Tuition Brochure -->
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ($this->showcase['quick_categories'] as $card)
                <x-filament::section
                    :heading="$card['title']"
                    :icon="$card['icon']"
                    icon-color="primary"
                >
                    <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ $card['description'] }}
                    </p>
                    <div class="mt-4">
                        <x-filament::button
                            tag="a"
                            :href="$card['url']"
                            :target="$card['external'] ? '_blank' : null"
                            :rel="$card['external'] ? 'noopener noreferrer' : null"
                            color="primary"
                            outlined
                            size="sm"
                            icon="heroicon-o-arrow-right"
                            icon-position="after"
                        >
                            {{ $card['cta'] }}
                        </x-filament::button>
                    </div>
                </x-filament::section>
            @endforeach
        </div>

        <!-- Filter tabs for Scholarship / KIP-K / Voucher & Promo tracks -->
        <div>
            <x-filament::tabs>
                @foreach ($this->categoryTabs as $categoryKey => $categoryLabel)
                    <x-filament::tabs.item
                        :active="$activeCategory === $categoryKey"
                        wire:click="selectCategory('{{ $categoryKey }}')"
                    >
                        {{ $categoryLabel }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            @if ($this->showcase['offerings'] !== [])
                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    @foreach ($this->showcase['offerings'] as $offering)
                        <x-filament::section>
                            <div class="flex h-full flex-col justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-filament::badge color="primary" size="sm">
                                                {{ $offering['degree_label'] }}
                                            </x-filament::badge>
                                            @if ($offering['is_kipk'])
                                                <x-filament::badge color="info" size="sm" icon="heroicon-m-sparkles">
                                                    {{ __('pmb.tracks.kipk_badge') }}
                                                </x-filament::badge>
                                            @endif
                                            @if ($offering['is_promo'])
                                                <x-filament::badge color="warning" size="sm" icon="heroicon-m-tag">
                                                    {{ $offering['promo_label'] ?: __('pmb.tracks.promo_badge') }}
                                                </x-filament::badge>
                                            @endif
                                            @if ($offering['has_scholarship'])
                                                <x-filament::badge color="success" size="sm">
                                                    {{ $offering['scholarship_name'] }}
                                                </x-filament::badge>
                                            @endif
                                        </div>

                                        <span class="text-base font-extrabold {{ $offering['is_free'] ? 'text-success-600 dark:text-success-400' : 'text-gray-950 dark:text-white' }}">
                                            {{ $offering['effective_fee_label'] }}
                                        </span>
                                    </div>

                                    <h2 class="mt-4 text-xl font-bold text-gray-950 dark:text-white">
                                        <a href="{{ $offering['detail_url'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
                                            {{ $offering['track_name'] }}
                                        </a>
                                    </h2>
                                    <p class="mt-1 text-xs font-medium text-gray-500 dark:text-gray-400">
                                        {{ $offering['wave_name'] }} &middot; {{ $offering['schedule_label'] }}
                                    </p>

                                    @if ($offering['summary'])
                                        <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                                            {{ $offering['summary'] }}
                                        </p>
                                    @endif

                                    @if ($offering['benefits_list'] !== [])
                                        <ul class="mt-4 space-y-1.5 rounded-xl bg-gray-50 p-3.5 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-300">
                                            @foreach ($offering['benefits_list'] as $benefit)
                                                <li class="flex items-start gap-2">
                                                    <x-filament::icon icon="heroicon-m-check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-success-500" />
                                                    <span>{{ $benefit }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 pt-4 dark:border-white/10">
                                    <x-filament::button tag="a" :href="$offering['detail_url']" color="gray" outlined size="sm">
                                        {{ __('pmb.tracks.view_details') }}
                                    </x-filament::button>
                                    <x-filament::button
                                        tag="a"
                                        :href="$offering['register_url']"
                                        color="primary"
                                        size="sm"
                                        icon="heroicon-o-arrow-right"
                                        icon-position="after"
                                    >
                                        {{ __('pmb.tracks.register_now') }}
                                    </x-filament::button>
                                </div>
                            </div>
                        </x-filament::section>
                    @endforeach
                </div>
            @else
                <div class="mt-6">
                    <x-filament::section>
                        <div class="py-8 text-center">
                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('pmb.promo.empty_heading') }}</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('pmb.promo.empty_description') }}</p>
                        </div>
                    </x-filament::section>
                </div>
            @endif
        </div>
    </div>
</div>

