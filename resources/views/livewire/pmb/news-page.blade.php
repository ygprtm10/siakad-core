<!-- Public Admission News & Announcements page built with native Filament 5 Blade UI components -->
<div>
    <!-- Hero header -->
    <section class="bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 py-14 text-white">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-primary-200" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="hover:text-white transition">{{ __('pmb.programs.detail.breadcrumb_home') }}</a>
                <span>/</span>
                <span class="font-semibold text-white">{{ __('pmb.nav.news') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
                {{ __('pmb.news.title') }}
            </h1>
            <p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-primary-100 sm:text-base">
                {{ __('pmb.news.subtitle') }}
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
        <!-- Category filter tabs -->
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

        <!-- Announcement cards -->
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($this->announcements as $item)
                <x-filament::section>
                    <div class="flex h-full flex-col justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-filament::badge :color="$item['badge_color']" size="sm">
                                    {{ $item['category_label'] }}
                                </x-filament::badge>
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    {{ $item['date_label'] }}
                                </span>
                            </div>

                            <h2 class="mt-3 text-lg font-bold text-gray-950 dark:text-white">
                                {{ $item['title'] }}
                            </h2>

                            <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                                {{ $item['summary'] }}
                            </p>
                        </div>

                        <div class="border-t border-gray-200 pt-4 dark:border-white/10">
                            <x-filament::button
                                tag="a"
                                :href="$item['action_url']"
                                color="primary"
                                outlined
                                size="sm"
                                icon="heroicon-o-arrow-right"
                                icon-position="after"
                            >
                                {{ $item['action_label'] }}
                            </x-filament::button>
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    </div>
</div>

