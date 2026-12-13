<!-- Public Promo, Scholarships & Tuition page built with native Filament 5 Blade UI components -->
<div>
    <!-- Solid-primary hero header -->
    <section class="bg-primary-600 py-14 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="hover:text-white transition">{{ __('pmb.programs.detail.breadcrumb_home') }}</a>
                <span>/</span>
                <span class="font-semibold text-white">{{ __('pmb.nav.promo') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
                {{ __('pmb.promo.title') }}
            </h1>
            <p class="mt-2.5 max-w-3xl text-sm leading-relaxed text-white/90 sm:text-base">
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
                <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->showcase['offerings'] as $offering)
                        <x-pmb.track-card :offering="$offering" />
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

