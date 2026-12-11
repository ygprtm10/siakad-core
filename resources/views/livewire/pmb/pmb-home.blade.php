<!-- Public PMB Home storefront view with hero banner, filterable degree-grouped tracks, and study programs preview -->
<div>
    <!-- Hero banner section -->
    <section class="relative overflow-hidden bg-gradient-to-br from-indigo-950 via-indigo-900 to-slate-900 text-white">
        <div class="pointer-events-none absolute inset-0 opacity-20">
            <div class="absolute -top-24 -right-24 h-96 w-96 rounded-full bg-indigo-400 blur-3xl"></div>
            <div class="absolute -bottom-24 -left-24 h-96 w-96 rounded-full bg-sky-400 blur-3xl"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-500/20 px-3.5 py-1 text-xs font-semibold tracking-wide text-indigo-100">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                    {{ __('pmb.home.badge') }}
                </span>

                <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-white sm:text-5xl leading-[1.15]">
                    {{ $this->branding['hero_headline'] }}
                </h1>

                <p class="mt-5 text-base text-indigo-100/90 sm:text-lg leading-relaxed max-w-2xl">
                    {{ $this->branding['hero_subheadline'] }}
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3.5">
                    <a
                        href="{{ route('pmb.register') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-indigo-700 shadow-lg shadow-indigo-950/25 hover:bg-indigo-50 transition"
                    >
                        <span>{{ __('pmb.home.register_cta') }}</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>

                    @if ($this->branding['brochure_url'])
                        <a
                            href="{{ $this->branding['brochure_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-6 py-3.5 text-sm font-semibold text-white backdrop-blur-xs hover:bg-white/20 transition"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>{{ __('pmb.home.brochure_cta') }}</span>
                        </a>
                    @endif
                </div>

                <!-- Concise trust metrics -->
                <div class="mt-10 grid grid-cols-3 gap-4 border-t border-white/15 pt-8 max-w-lg">
                    <div>
                        <p class="text-2xl font-extrabold text-white">{{ $this->heroCounts['program_count'] }}+</p>
                        <p class="text-xs text-indigo-200">{{ __('pmb.home.stats_accredited') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-white">{{ $this->heroCounts['track_count'] }}</p>
                        <p class="text-xs text-indigo-200">{{ __('pmb.home.stats_tracks') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-white">100%</p>
                        <p class="text-xs text-indigo-200">{{ __('pmb.home.stats_online') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Registration Tracks section with live Academic Period & Track filters -->
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ __('pmb.home.tracks_heading') }}
                </h2>
                <p class="mt-2 text-sm text-slate-600 sm:text-base">
                    {{ __('pmb.home.tracks_subheading') }}
                </p>
            </div>

            <!-- Live filter bar -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:min-w-[28rem]">
                <div>
                    <label for="pmb-home-period" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        {{ __('pmb.home.filter_period') }}
                    </label>
                    <select
                        id="pmb-home-period"
                        wire:model.live="selectedPeriodId"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                        <option value="">{{ __('pmb.home.filter_all_periods') }}</option>
                        @foreach ($this->periodOptions as $periodOption)
                            <option value="{{ $periodOption['id'] }}">{{ $periodOption['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pmb-home-track" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        {{ __('pmb.home.filter_track') }}
                    </label>
                    <select
                        id="pmb-home-track"
                        wire:model.live="selectedTrackId"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                        <option value="">{{ __('pmb.home.filter_all_tracks') }}</option>
                        @foreach ($this->trackOptions as $trackOption)
                            <option value="{{ $trackOption['id'] }}">{{ $trackOption['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Grouped cards per degree level -->
        @if ($this->groupedTrackCards !== [])
            <div class="mt-8 grid gap-6 md:grid-cols-2">
                @foreach ($this->groupedTrackCards as $card)
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs hover:border-indigo-200 hover:shadow-md transition">
                        <div>
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <span class="inline-flex items-center rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">
                                        {{ $card['degree_level'] }}
                                    </span>
                                    <h3 class="mt-2.5 text-xl font-bold text-slate-900">
                                        {{ $card['degree_label'] }}
                                    </h3>
                                </div>
                                <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600">
                                    {{ $card['fee_range_label'] }}
                                </span>
                            </div>

                            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                                {{ $card['summary'] }}
                            </p>

                            <div class="mt-5 grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                                <div>
                                    <p class="text-xs font-medium text-slate-500">{{ __('pmb.home.fee_label') }}</p>
                                    <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $card['fee_range_label'] }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-slate-500">{{ __('pmb.home.schedule_label') }}</p>
                                    <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $card['date_range_label'] }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($card['track_names'] as $trackName)
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                        {{ $trackName }}
                                    </span>
                                @endforeach
                            </div>

                            <a
                                href="{{ $card['tracks_url'] }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition"
                            >
                                <span>{{ $card['cta_label'] }}</span>
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-medium text-slate-600">{{ __('pmb.home.no_tracks_found') }}</p>
            </div>
        @endif
    </section>

    <!-- Available Study Programs preview with degree tabs -->
    <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ __('pmb.home.programs_heading') }}
                </h2>
                <p class="mt-2 text-sm text-slate-600 sm:text-base">
                    {{ __('pmb.home.programs_subheading') }}
                </p>
            </div>

            <a
                href="{{ route('pmb.programs') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition"
            >
                <span>{{ __('pmb.home.view_all_programs') }}</span>
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        <!-- Degree level filter tabs -->
        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ($this->degreeTabs as $degreeKey => $degreeLabel)
                <button
                    type="button"
                    wire:click="selectDegreeTab('{{ $degreeKey }}')"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition {{ $activeDegreeTab === $degreeKey ? 'bg-indigo-600 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                >
                    {{ $degreeLabel }}
                </button>
            @endforeach
        </div>

        <!-- Study Program preview cards -->
        <div class="mt-7 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->previewPrograms as $program)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs hover:border-indigo-200 hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                                {{ $program['degree_level'] }}
                                @if ($program['degree_title'])
                                    &middot; {{ $program['degree_title'] }}
                                @endif
                            </span>

                            @if ($program['accreditation'])
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                    {{ __('pmb.home.accreditation_prefix') }} {{ $program['accreditation'] }}
                                </span>
                            @endif
                        </div>

                        <h3 class="mt-4 text-lg font-bold text-slate-900">
                            <a href="{{ $program['detail_url'] }}" class="hover:text-indigo-600 transition">
                                {{ $program['name'] }}
                            </a>
                        </h3>
                        <p class="mt-1 text-xs font-medium text-slate-500">
                            {{ $program['faculty_name'] }} &middot; {{ $program['total_credits'] }} {{ __('pmb.home.credits_suffix') }}
                        </p>

                        @if ($program['short_career_summary'])
                            <p class="mt-3 text-sm text-slate-600 leading-relaxed line-clamp-3">
                                {{ $program['short_career_summary'] }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-6 flex items-center gap-2.5 border-t border-slate-100 pt-4">
                        <a
                            href="{{ $program['detail_url'] }}"
                            class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            {{ __('pmb.home.view_detail') }}
                        </a>
                        <a
                            href="{{ $program['register_url'] }}"
                            class="flex-1 rounded-xl bg-indigo-600 px-3.5 py-2 text-center text-xs font-semibold text-white hover:bg-indigo-700 transition"
                        >
                            {{ __('pmb.home.select_program') }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
