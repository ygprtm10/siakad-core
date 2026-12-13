<!-- Public Study Program Catalog rendered with solid-primary hero and SEVIMA horizontal row cards -->
<div>
    <!-- Solid-primary hero header matching other public PMB pages -->
    <section class="bg-primary-600 py-14 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="transition hover:text-white">
                    {{ __('pmb.programs.detail.breadcrumb_home') }}
                </a>
                <span>&gt;</span>
                <span class="font-semibold text-white">{{ __('pmb.nav.programs') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                {{ __('pmb.nav.programs') }}
            </h1>
            <p class="mt-2.5 max-w-3xl text-sm leading-relaxed text-white/90 sm:text-base">
                {{ __('pmb.programs.subtitle') }}
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <!-- Native Filament degree tabs and live search input wrapper -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <x-filament::tabs>
            @foreach ($this->degreeTabs as $degreeKey => $degreeLabel)
                <x-filament::tabs.item
                    :active="$activeDegree === $degreeKey"
                    wire:click="selectDegree('{{ $degreeKey }}')"
                >
                    {{ $degreeLabel }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        <div class="w-full lg:w-80">
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    :placeholder="__('pmb.programs.search_placeholder')"
                />
            </x-filament::input.wrapper>
        </div>
    </div>

    <!-- SEVIMA-style horizontal program row list -->
    @if ($this->programs !== [])
        <div class="mt-8 hidden grid-cols-12 items-center gap-4 px-6 pb-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 lg:grid">
            <div class="col-span-4">{{ __('pmb.home.table_program') }}</div>
            <div class="col-span-4">{{ __('pmb.home.table_career') }}</div>
            <div class="col-span-2">{{ __('pmb.home.table_accreditation') }}</div>
            <div class="col-span-2 text-right"></div>
        </div>

        <div class="mt-6 space-y-3 lg:mt-0">
            @foreach ($this->programs as $program)
                <div class="grid grid-cols-1 items-center gap-4 rounded-xl bg-white p-4 shadow-xs ring-1 ring-gray-950/5 transition hover:ring-primary-500/40 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-primary-400/40 sm:px-6 sm:py-4 lg:grid-cols-12">
                    <!-- Left: primary-tinted square icon container beside bold Program Name & muted Faculty -->
                    <div class="flex items-center gap-4 lg:col-span-4">
                        <div class="shrink-0 rounded-xl bg-primary-50 p-3 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                            <x-filament::icon icon="heroicon-o-academic-cap" class="h-6 w-6" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="truncate text-base font-bold text-gray-950 dark:text-white">
                                <a href="{{ $program['detail_url'] }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">
                                    {{ $program['degree_level'] }} {{ $program['name'] }}
                                </a>
                            </h2>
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
    @else
        <div class="mt-10">
            <x-filament::section>
                <div class="py-8 text-center">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('pmb.programs.empty_heading') }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('pmb.programs.empty_description') }}</p>
                </div>
            </x-filament::section>
        </div>
    @endif
    </div>
</div>
