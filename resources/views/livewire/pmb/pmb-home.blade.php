<!-- Public PMB Home storefront aligned with SEVIMA layout and native Filament 5 tokens -->
<div>
    <!-- Minimalist solid-primary hero section (Heading, Subheading, Register CTA, Download Brochure CTA) -->
    <section class="bg-primary-600 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div class="max-w-3xl space-y-6">
                <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-5xl">
                    {{ $this->branding['hero_headline'] }}
                </h1>

                <p class="text-base leading-relaxed text-white/90 sm:text-lg">
                    {{ $this->branding['hero_subheadline'] }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a
                        href="{{ route('pmb.register') }}"
                        class="inline-flex items-center justify-center rounded-xl bg-white px-6 py-3 text-sm font-semibold text-primary-700 shadow-xs transition hover:bg-white/95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                    >
                        {{ __('pmb.home.register_cta') }}
                    </a>

                    <a
                        href="{{ $this->brochureHref }}"
                        @if ($this->hasExternalBrochure) target="_blank" rel="noopener noreferrer" @endif
                        class="inline-flex items-center justify-center rounded-xl border border-white/80 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                    >
                        {{ __('pmb.home.brochure_cta') }}
                    </a>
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

        <!-- SEVIMA-exact Registration Track cards -->
        @if ($this->featuredTrackOfferings !== [])
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->featuredTrackOfferings as $offering)
                    <x-pmb.track-card :offering="$offering" />
                @endforeach
            </div>

            <div class="mt-6 flex justify-end">
                <x-filament::button
                    tag="a"
                    :href="route('pmb.tracks')"
                    color="gray"
                    outlined
                    size="sm"
                    icon="heroicon-o-arrow-right"
                    icon-position="after"
                >
                    {{ __('pmb.promo.cards.tracks_cta') }}
                </x-filament::button>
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

    <!-- SEVIMA-style horizontal row list for Available Study Programs -->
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

        <!-- Desktop column headers for horizontal study program rows -->
        <div class="mt-7 hidden grid-cols-12 items-center gap-4 px-6 pb-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 lg:grid">
            <div class="col-span-4">{{ __('pmb.home.table_program') }}</div>
            <div class="col-span-4">{{ __('pmb.home.table_career') }}</div>
            <div class="col-span-2">{{ __('pmb.home.table_accreditation') }}</div>
            <div class="col-span-2 text-right"></div>
        </div>

        <!-- Horizontal study program row cards -->
        <div class="mt-4 space-y-3 lg:mt-0">
            @foreach ($this->previewPrograms as $program)
                <div class="grid grid-cols-1 items-center gap-4 rounded-xl bg-white p-4 shadow-xs ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40 sm:px-6 sm:py-4 lg:grid-cols-12">
                    <!-- Left: primary-tinted square icon container beside bold Program Name & muted Faculty -->
                    <div class="flex items-center gap-4 lg:col-span-4">
                        <div class="shrink-0 rounded-xl bg-primary-50 p-3 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                            <x-filament::icon icon="heroicon-o-academic-cap" class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="truncate text-base font-bold text-gray-950 dark:text-white">
                                <a href="{{ $program['detail_url'] }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">
                                    {{ $program['degree_level'] }} {{ $program['name'] }}
                                </a>
                            </h3>
                            <p class="mt-0.5 truncate text-xs font-medium text-gray-500 dark:text-gray-400">
                                {{ $program['faculty_name'] }}
                            </p>
                        </div>
                    </div>

                    <!-- Center: 2-line clamped Career Prospects summary -->
                    <div class="lg:col-span-4">
                        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400 lg:hidden">
                            {{ __('pmb.home.table_career') }}
                        </p>
                        <p class="line-clamp-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                            {{ $program['short_career_summary'] ?: __('pmb.home.career_fallback') }}
                        </p>
                    </div>

                    <!-- Right-center: clean Accreditation label -->
                    <div class="lg:col-span-2">
                        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400 lg:hidden">
                            {{ __('pmb.home.table_accreditation') }}
                        </p>
                        <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-800 dark:text-gray-200">
                            <x-filament::icon icon="heroicon-m-check-badge" class="h-4 w-4 text-primary-600 dark:text-primary-400" />
                            <span>{{ $program['accreditation'] ?: __('pmb.home.accreditation_fallback') }}</span>
                        </span>
                    </div>

                    <!-- Right action: solid primary Filament button linking to /pmb/programs/{slug} -->
                    <div class="flex lg:col-span-2 lg:justify-end">
                        <x-filament::button
                            tag="a"
                            :href="$program['detail_url']"
                            color="primary"
                            size="sm"
                            class="w-full lg:w-auto"
                        >
                            {{ __('pmb.home.select_program') }}
                        </x-filament::button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Minimalist solid-primary consultation CTA section (Header, Subheader, Free Consultation, Interest & Aptitude Test) -->
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-primary-600 p-8 text-white dark:bg-primary-900 dark:text-white sm:p-10 lg:p-12">
            <div class="max-w-3xl space-y-4">
                <h2 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    {{ __('pmb.home.cta_banner_heading') }}
                </h2>

                <p class="text-sm leading-relaxed text-white/90 sm:text-base">
                    {{ __('pmb.home.cta_banner_subheading') }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a
                        href="{{ $this->consultationWhatsappUrl }}"
                        @if ($this->hasWhatsappUrl) target="_blank" rel="noopener noreferrer" @endif
                        class="inline-flex items-center justify-center rounded-xl bg-white px-6 py-3 text-sm font-semibold text-primary-700 shadow-xs transition hover:bg-white/95 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                    >
                        {{ __('pmb.home.cta_banner_consult') }}
                    </a>

                    <a
                        href="{{ route('pmb.tracks') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-white/80 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80"
                    >
                        {{ __('pmb.home.cta_banner_interest_test') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Interactive FAQ accordion section below the Consultation CTA banner -->
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
                    {{ __('pmb.home.faq_heading') }}
                </h2>
                <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400 sm:text-base">
                    {{ __('pmb.home.faq_subheading') }}
                </p>
            </div>

            <x-filament::button
                tag="a"
                :href="route('pmb.faq')"
                color="gray"
                outlined
                size="sm"
                icon="heroicon-o-arrow-right"
                icon-position="after"
            >
                {{ __('pmb.home.faq_view_all') }}
            </x-filament::button>
        </div>

        <div class="mt-7 space-y-3" x-data="{ openIndex: 0 }">
            @foreach ($this->featuredFaqs as $faq)
                <div class="overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <button
                        type="button"
                        x-on:click="openIndex = openIndex === {{ $loop->index }} ? null : {{ $loop->index }}"
                        :aria-expanded="openIndex === {{ $loop->index }}"
                        class="flex w-full cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-gray-50 dark:hover:bg-white/5"
                    >
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                                <x-filament::icon icon="heroicon-o-question-mark-circle" class="h-5 w-5" />
                            </span>
                            <span class="text-sm font-semibold text-gray-950 dark:text-white sm:text-base">
                                {{ $faq['question'] }}
                            </span>
                        </div>

                        <div class="flex shrink-0 items-center gap-2.5">
                            <x-filament::badge color="gray" size="sm" class="hidden sm:inline-flex">
                                {{ $faq['category_label'] }}
                            </x-filament::badge>
                            <span
                                class="text-gray-400 transition-transform duration-200 dark:text-gray-500"
                                :class="{ 'rotate-180': openIndex === {{ $loop->index }} }"
                            >
                                <x-filament::icon icon="heroicon-m-chevron-down" class="h-5 w-5" />
                            </span>
                        </div>
                    </button>

                    <div
                        x-show="openIndex === {{ $loop->index }}"
                        x-cloak
                        class="border-t border-gray-100 px-5 py-4 pl-16 text-sm leading-relaxed text-gray-600 dark:border-white/10 dark:text-gray-300"
                    >
                        {{ $faq['answer'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Latest Information / Announcements section below FAQ -->
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
                    {{ __('pmb.home.news_heading') }}
                </h2>
                <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400 sm:text-base">
                    {{ __('pmb.home.news_subheading') }}
                </p>
            </div>

            <x-filament::button
                tag="a"
                :href="route('pmb.news')"
                color="gray"
                outlined
                size="sm"
                icon="heroicon-o-arrow-right"
                icon-position="after"
            >
                {{ __('pmb.home.news_view_all') }}
            </x-filament::button>
        </div>

        <div class="mt-7 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->latestAnnouncements as $announcement)
                <article class="flex h-full flex-col overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40">
                    <a href="{{ $announcement['action_url'] }}" class="block">
                        <x-pmb.announcement-thumbnail
                            :thumbnail-url="$announcement['thumbnail_url']"
                            :title="$announcement['title']"
                            rounded="rounded-t-xl"
                        />
                    </a>

                    <div class="flex flex-1 flex-col justify-between p-6">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-filament::badge :color="$announcement['badge_color']" size="sm">
                                    {{ $announcement['category_label'] }}
                                </x-filament::badge>
                                <x-filament::badge color="gray" size="sm" icon="heroicon-o-calendar">
                                    {{ $announcement['date_label'] }}
                                </x-filament::badge>
                            </div>

                            <h3 class="mt-4 text-base font-bold leading-snug text-gray-950 dark:text-white sm:text-lg">
                                <a href="{{ $announcement['action_url'] }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">
                                    {{ $announcement['title'] }}
                                </a>
                            </h3>

                            <p class="mt-2.5 line-clamp-3 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                                {{ $announcement['summary'] }}
                            </p>
                        </div>

                        <div class="mt-5 border-t border-gray-100 pt-4 dark:border-white/10">
                            <a
                                href="{{ $announcement['action_url'] }}"
                                class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary-600 transition hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300"
                            >
                                <span>{{ __('pmb.home.news_read_more') }}</span>
                                <x-filament::icon icon="heroicon-m-arrow-right" class="h-4 w-4" />
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
