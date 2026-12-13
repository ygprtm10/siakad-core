<!-- Public SEVIMA-style Registration Tracks Directory built with native Filament 5 Blade UI components -->
<div>
    <!-- Hero header with breadcrumb -->
    <section class="bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 pb-20 pt-10 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-primary-200" aria-label="Breadcrumb">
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
                <p class="mt-2.5 text-sm leading-relaxed text-primary-100 sm:text-base">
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

                        <div class="grid gap-5 md:grid-cols-2">
                            @foreach ($section['offerings'] as $offering)
                                <x-filament::section secondary>
                                    <div class="flex h-full flex-col justify-between gap-4">
                                        <div>
                                            <!-- Status, Promo, KIP-K, and Fee badges -->
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <x-filament::badge :color="$offering['status_color']" size="sm">
                                                        {{ $offering['status_label'] }}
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
                                                    @elseif ($offering['has_scholarship'])
                                                        <x-filament::badge color="warning" size="sm">
                                                            {{ $offering['scholarship_name'] }}
                                                        </x-filament::badge>
                                                    @endif
                                                </div>

                                                <span class="text-base font-extrabold {{ $offering['is_free'] ? 'text-success-600 dark:text-success-400' : 'text-gray-950 dark:text-white' }}">
                                                    {{ $offering['effective_fee_label'] }}
                                                </span>
                                            </div>

                                            <h3 class="mt-3 text-lg font-bold text-gray-950 dark:text-white">
                                                <a href="{{ $offering['detail_url'] }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
                                                    {{ $offering['track_name'] }}
                                                </a>
                                            </h3>
                                            <p class="mt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400">
                                                {{ $offering['wave_name'] }} &middot; {{ $offering['academic_period_name'] }}
                                            </p>

                                            @if ($offering['summary'])
                                                <p class="mt-2.5 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                                                    {{ $offering['summary'] }}
                                                </p>
                                            @endif

                                            <!-- Wave dates, start lecture date, and learning system metadata -->
                                            <dl class="mt-4 grid grid-cols-1 gap-2 rounded-xl bg-white p-3.5 text-xs ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10 sm:grid-cols-3">
                                                <div>
                                                    <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.home.schedule_label') }}</dt>
                                                    <dd class="mt-0.5 font-semibold text-gray-950 dark:text-white">{{ $offering['schedule_label'] }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.start_lecture_label') }}</dt>
                                                    <dd class="mt-0.5 font-semibold text-gray-950 dark:text-white">{{ $offering['start_lecture_label'] }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.learning_system_label') }}</dt>
                                                    <dd class="mt-0.5 font-semibold text-gray-950 dark:text-white">{{ $offering['learning_system'] }}</dd>
                                                </div>
                                            </dl>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 pt-3.5 dark:border-white/10">
                                            <x-filament::button
                                                tag="a"
                                                :href="$offering['detail_url']"
                                                color="gray"
                                                outlined
                                                size="sm"
                                            >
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
