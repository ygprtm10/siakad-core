<!-- Public Admission News & Announcements page built with native Filament 5 Blade UI components -->
<div>
    <!-- Solid-primary hero header -->
    <section class="bg-primary-600 py-14 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="hover:text-white transition">{{ __('pmb.programs.detail.breadcrumb_home') }}</a>
                <span>/</span>
                <span class="font-semibold text-white">{{ __('pmb.nav.news') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
                {{ __('pmb.news.title') }}
            </h1>
            <p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-white/90 sm:text-base">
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

        <!-- Dynamic Information & News cards -->
        @if ($this->announcements !== [])
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($this->announcements as $item)
                    <article class="flex h-full flex-col overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                        <a href="{{ $item['action_url'] }}" class="block">
                            <x-pmb.announcement-thumbnail
                                :thumbnail-url="$item['thumbnail_url']"
                                :title="$item['title']"
                                rounded="rounded-t-xl"
                            />
                        </a>

                        <div class="flex flex-1 flex-col justify-between gap-4 p-6">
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
                                    <a href="{{ $item['action_url'] }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">
                                        {{ $item['title'] }}
                                    </a>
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
                    </article>
                @endforeach
            </div>
        @else
            <x-filament::section>
                <div class="py-10 text-center">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('pmb.news.empty_heading') }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('pmb.news.empty_description') }}</p>
                </div>
            </x-filament::section>
        @endif
    </div>
</div>

