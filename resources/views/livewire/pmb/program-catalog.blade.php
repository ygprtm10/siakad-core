<!-- Public Study Program Catalog view with degree tabs and live search -->
<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <!-- Page header -->
    <div class="max-w-3xl">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
            {{ __('pmb.programs.title') }}
        </h1>
        <p class="mt-3 text-base text-slate-600">
            {{ __('pmb.programs.subtitle') }}
        </p>
    </div>

    <!-- Degree tabs and search bar -->
    <div class="mt-8 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap gap-2">
            @foreach ($this->degreeTabs as $degreeKey => $degreeLabel)
                <button
                    type="button"
                    wire:click="selectDegree('{{ $degreeKey }}')"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition {{ $activeDegree === $degreeKey ? 'bg-indigo-600 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900' }}"
                >
                    {{ $degreeLabel }}
                </button>
            @endforeach
        </div>

        <div class="relative w-full lg:w-80">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('pmb.programs.search_placeholder') }}"
                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
            >
        </div>
    </div>

    <!-- Program listing cards -->
    @if ($this->programs !== [])
        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->programs as $program)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs hover:border-indigo-200 hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">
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

                        <h2 class="mt-4 text-xl font-bold text-slate-900">
                            <a href="{{ $program['detail_url'] }}" class="hover:text-indigo-600 transition">
                                {{ $program['name'] }}
                            </a>
                        </h2>
                        <p class="mt-1 text-sm font-medium text-slate-500">
                            {{ $program['faculty_name'] }}
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-500">
                            <span>{{ $program['total_credits'] }} {{ __('pmb.home.credits_suffix') }}</span>
                            @if ($program['study_duration'])
                                <span>&bull;</span>
                                <span>{{ $program['study_duration'] }}</span>
                            @endif
                        </div>

                        @if ($program['short_career_summary'])
                            <div class="mt-4 rounded-xl bg-slate-50 p-3.5">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                    {{ __('pmb.programs.career_heading') }}
                                </p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                    {{ $program['short_career_summary'] }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 flex items-center gap-2.5 border-t border-slate-100 pt-4">
                        <a
                            href="{{ $program['detail_url'] }}"
                            class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            {{ __('pmb.home.view_detail') }}
                        </a>
                        <a
                            href="{{ $program['register_url'] }}"
                            class="flex-1 rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-xs font-semibold text-white hover:bg-indigo-700 transition"
                        >
                            {{ __('pmb.home.select_program') }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <h2 class="text-base font-semibold text-slate-900">{{ __('pmb.programs.empty_heading') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('pmb.programs.empty_description') }}</p>
        </div>
    @endif
</div>
