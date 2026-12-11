<!-- Public Admission Tracks & Schedules Directory view -->
<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <!-- Page header -->
    <div class="max-w-3xl">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
            {{ __('pmb.tracks.title') }}
        </h1>
        <p class="mt-3 text-base text-slate-600">
            {{ __('pmb.tracks.subtitle') }}
        </p>
    </div>

    <!-- Filter bar: degree tabs, period selector, track selector, search -->
    <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex flex-wrap gap-2">
            @foreach ($this->degreeTabs as $degreeKey => $degreeLabel)
                <button
                    type="button"
                    wire:click="selectDegree('{{ $degreeKey }}')"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition {{ $activeDegree === $degreeKey ? 'bg-indigo-600 text-white shadow-xs' : 'border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                >
                    {{ $degreeLabel }}
                </button>
            @endforeach
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <select
                wire:model.live="selectedPeriodId"
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">{{ __('pmb.home.filter_all_periods') }}</option>
                @foreach ($this->periodOptions as $periodOption)
                    <option value="{{ $periodOption['id'] }}">{{ $periodOption['label'] }}</option>
                @endforeach
            </select>

            <select
                wire:model.live="selectedTrackId"
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
                <option value="">{{ __('pmb.home.filter_all_tracks') }}</option>
                @foreach ($this->trackOptions as $trackOption)
                    <option value="{{ $trackOption['id'] }}">{{ $trackOption['label'] }}</option>
                @endforeach
            </select>

            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('pmb.programs.search_placeholder') }}"
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
        </div>
    </div>

    <!-- Track offering cards -->
    @if ($this->offerings !== [])
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            @foreach ($this->offerings as $offering)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs hover:border-indigo-200 hover:shadow-md transition">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">
                                    {{ $offering['degree_label'] }}
                                </span>
                                @if ($offering['is_free'])
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        {{ __('pmb.tracks.waived_badge') }}
                                    </span>
                                @elseif ($offering['has_scholarship'])
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">
                                        {{ $offering['scholarship_name'] }}
                                    </span>
                                @endif
                            </div>

                            <span class="text-base font-extrabold {{ $offering['is_free'] ? 'text-emerald-600' : 'text-slate-900' }}">
                                {{ $offering['effective_fee_label'] }}
                            </span>
                        </div>

                        <h2 class="mt-4 text-xl font-bold text-slate-900">
                            {{ $offering['track_name'] }}
                        </h2>
                        <p class="mt-1 text-xs font-medium text-slate-500">
                            {{ $offering['wave_name'] }} &middot; {{ $offering['academic_period_name'] }}
                        </p>

                        @if ($offering['summary'])
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                                {{ $offering['summary'] }}
                            </p>
                        @endif

                        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                            <div>
                                <span class="font-semibold text-slate-500">{{ __('pmb.home.schedule_label') }}:</span>
                                <span class="ml-1 font-semibold text-slate-800">{{ $offering['schedule_label'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        @if ($offering['brochure_url'])
                            <a
                                href="{{ $offering['brochure_url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600 transition"
                            >
                                <span>{{ __('pmb.tracks.brochure') }}</span>
                            </a>
                        @else
                            <span></span>
                        @endif

                        <a
                            href="{{ $offering['register_url'] }}"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-700 transition"
                        >
                            <span>{{ __('pmb.tracks.register_via_track') }}</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">{{ __('pmb.tracks.empty_heading') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('pmb.tracks.empty_description') }}</p>
        </div>
    @endif
</div>
