<!-- Public Study Program Catalog built with native Filament 5 Blade UI components -->
<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <!-- Page header -->
    <div class="max-w-3xl">
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white sm:text-4xl">
            {{ __('pmb.programs.title') }}
        </h1>
        <p class="mt-2.5 text-base text-gray-600 dark:text-gray-400">
            {{ __('pmb.programs.subtitle') }}
        </p>
    </div>

    <!-- Native Filament degree tabs and live search input wrapper -->
    <div class="mt-8 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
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

    <!-- Program listing cards -->
    @if ($this->programs !== [])
        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->programs as $program)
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

                            <h2 class="mt-4 text-xl font-bold text-gray-950 dark:text-white">
                                <a href="{{ $program['detail_url'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
                                    {{ $program['name'] }}
                                </a>
                            </h2>
                            <p class="mt-1 text-sm font-medium text-gray-500 dark:text-gray-400">
                                {{ $program['faculty_name'] }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <span class="inline-flex items-center gap-1">
                                    <x-filament::icon icon="heroicon-m-book-open" class="h-4 w-4 text-gray-400" />
                                    {{ $program['total_credits'] }} {{ __('pmb.home.credits_suffix') }}
                                </span>
                                @if ($program['study_duration'])
                                    <span>&bull;</span>
                                    <span class="inline-flex items-center gap-1">
                                        <x-filament::icon icon="heroicon-m-clock" class="h-4 w-4 text-gray-400" />
                                        {{ $program['study_duration'] }}
                                    </span>
                                @endif
                            </div>

                            @if ($program['short_career_summary'])
                                <div class="mt-4 rounded-xl bg-gray-50 p-3.5 dark:bg-white/5">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        {{ __('pmb.programs.career_heading') }}
                                    </p>
                                    <p class="mt-1 text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                        {{ $program['short_career_summary'] }}
                                    </p>
                                </div>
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
