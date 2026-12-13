<!-- Public Information & News Detail page (/pmb/news/{slug}) rendering RichEditor HTML content -->
<div>
    <!-- Solid-primary hero banner -->
    <section class="bg-primary-600 py-14 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="transition hover:text-white">
                    {{ __('pmb.programs.detail.breadcrumb_home') }}
                </a>
                <span>&gt;</span>
                <a href="{{ route('pmb.news') }}" class="transition hover:text-white">
                    {{ __('pmb.nav.news') }}
                </a>
                <span>&gt;</span>
                <span class="font-semibold text-white">{{ $this->detail['title'] }}</span>
            </nav>

            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                <x-filament::badge :color="$this->detail['badge_color']" size="sm">
                    {{ $this->detail['category_label'] }}
                </x-filament::badge>
                <span class="text-xs font-medium text-white/85">
                    {{ $this->detail['date_label'] }}
                </span>
            </div>

            <h1 class="mt-3 max-w-4xl text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                {{ $this->detail['title'] }}
            </h1>

            @if ($this->detail['excerpt'])
                <p class="mt-3 max-w-3xl text-sm leading-relaxed text-white/90 sm:text-base">
                    {{ $this->detail['excerpt'] }}
                </p>
            @endif
        </div>
    </section>

    <!-- Article body + related Information & News sidebar -->
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <article class="lg:col-span-8">
                <x-filament::section>
                    <div class="mb-6">
                        <x-pmb.announcement-thumbnail
                            :thumbnail-url="$this->detail['thumbnail_url']"
                            :title="$this->detail['title']"
                            rounded="rounded-xl"
                        />
                    </div>

                    <div class="space-y-4 text-sm leading-7 text-gray-700 dark:text-gray-200 [&_h2]:mt-6 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-gray-950 dark:[&_h2]:text-white [&_h3]:mt-4 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-gray-950 dark:[&_h3]:text-white [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:pl-5 [&_p]:leading-7 [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5">
                        {!! $this->detail['content'] !!}
                    </div>

                    <div class="mt-8 border-t border-gray-200 pt-5 dark:border-white/10">
                        <x-filament::button
                            tag="a"
                            :href="route('pmb.news')"
                            color="gray"
                            outlined
                            size="sm"
                            icon="heroicon-o-arrow-left"
                        >
                            {{ __('pmb.news.back_to_list') }}
                        </x-filament::button>
                    </div>
                </x-filament::section>
            </article>

            <!-- Related published Information & News -->
            <aside class="lg:col-span-4 lg:sticky lg:top-24">
                <x-filament::section
                    :heading="__('pmb.news.related_heading')"
                    icon="heroicon-o-newspaper"
                    icon-color="primary"
                >
                    @if ($this->relatedAnnouncements !== [])
                        <div class="space-y-4">
                            @foreach ($this->relatedAnnouncements as $related)
                                <a
                                    href="{{ $related['action_url'] }}"
                                    class="block rounded-xl bg-gray-50 p-3.5 transition hover:bg-primary-50/70 dark:bg-white/5 dark:hover:bg-primary-500/10"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <x-filament::badge :color="$related['badge_color']" size="sm">
                                            {{ $related['category_label'] }}
                                        </x-filament::badge>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                            {{ $related['date_label'] }}
                                        </span>
                                    </div>
                                    <p class="mt-2 text-sm font-bold text-gray-950 dark:text-white">
                                        {{ $related['title'] }}
                                    </p>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('pmb.news.empty_description') }}</p>
                    @endif
                </x-filament::section>
            </aside>
        </div>
    </div>
</div>
