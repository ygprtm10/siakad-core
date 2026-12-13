<!-- Public SEVIMA-style Registration Tracks Directory built with native Filament 5 Blade UI components -->
<div>
    <!-- Solid-primary hero header with breadcrumb -->
    <section class="bg-primary-600 pb-20 pt-10 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="hover:text-white transition">
                    {{ __('pmb.programs.detail.breadcrumb_home') }}
                </a>
                <span>/</span>
                <span class="font-semibold text-white">{{ __('pmb.tracks.title') }}</span>
            </nav>

            <div class="mt-4 max-w-3xl">
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
                    {{ __('pmb.tracks.title') }}
                </h1>
                <p class="mt-2.5 text-sm leading-relaxed text-white/90 sm:text-base">
                    {{ __('pmb.tracks.subtitle') }}
                </p>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 pb-12 sm:px-6 lg:px-8">
        <!-- Overlapping 4-column white Filament section filter bar (Degree, Track, Program, Status + Apply) -->
        <div class="-mt-12 relative z-10">
            <x-filament::section>
                <form wire:submit="applyFilters" class="grid gap-4 md:grid-cols-2 lg:grid-cols-5 lg:items-end">
                    <div>
                        <label for="tracks-filter-degree" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.tracks.filter_degree') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select id="tracks-filter-degree" wire:model="filterDegree">
                                @foreach ($this->degreeTabs as $degreeKey => $degreeLabel)
                                    <option value="{{ $degreeKey }}">{{ $degreeLabel }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label for="tracks-filter-track" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.tracks.filter_track') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select id="tracks-filter-track" wire:model="filterTrackId">
                                <option value="">{{ __('pmb.home.filter_all_tracks') }}</option>
                                @foreach ($this->trackOptions as $trackOption)
                                    <option value="{{ $trackOption['id'] }}">{{ $trackOption['label'] }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label for="tracks-filter-program" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.tracks.filter_program') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select id="tracks-filter-program" wire:model="filterProgramId">
                                <option value="">{{ __('pmb.tracks.filter_all_programs') }}</option>
                                @foreach ($this->programOptions as $programOption)
                                    <option value="{{ $programOption['id'] }}">{{ $programOption['label'] }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label for="tracks-filter-status" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            {{ __('pmb.tracks.filter_status') }}
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select id="tracks-filter-status" wire:model="filterStatus">
                                @foreach ($this->statusOptions as $statusKey => $statusLabel)
                                    <option value="{{ $statusKey }}">{{ $statusLabel }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-filament::button
                            type="submit"
                            color="primary"
                            icon="heroicon-o-funnel"
                            class="flex-1"
                        >
                            {{ __('pmb.tracks.apply_filter') }}
                        </x-filament::button>
                        <x-filament::button
                            type="button"
                            wire:click="resetFilters"
                            color="gray"
                            outlined
                        >
                            {{ __('pmb.tracks.reset_filter') }}
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        </div>

        <!-- Degree-grouped collapsible Filament sections -->
        @if ($this->groupedSections !== [])
            <div class="mt-8 space-y-6">
                @foreach ($this->groupedSections as $section)
                    <x-filament::section
                        collapsible
                        :heading="$section['degree_label']"
                        icon="heroicon-o-academic-cap"
                        icon-color="primary"
                    >
                        <x-slot name="afterHeader">
                            <x-filament::badge color="primary" size="sm">
                                {{ $section['count'] }} {{ __('pmb.nav.tracks') }}
                            </x-filament::badge>
                        </x-slot>

                        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                            @foreach ($section['offerings'] as $offering)
                                <x-pmb.track-card :offering="$offering" />
                            @endforeach
                        </div>
                    </x-filament::section>
                @endforeach
            </div>
        @else
            <div class="mt-8">
                <x-filament::section>
                    <div class="py-10 text-center">
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('pmb.tracks.empty_heading') }}</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.empty_description') }}</p>
                    </div>
                </x-filament::section>
            </div>
        @endif
    </div>
</div>
