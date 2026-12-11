<!-- Public Study Program Detail view with 3 stat cards, Alpine.js content tabs, and sticky right CTA card -->
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <!-- Breadcrumb trail -->
    <nav class="flex items-center gap-2 text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('pmb.home') }}" class="hover:text-indigo-600 transition">
            {{ __('pmb.programs.detail.breadcrumb_home') }}
        </a>
        <span>/</span>
        <a href="{{ route('pmb.programs') }}" class="hover:text-indigo-600 transition">
            {{ __('pmb.programs.detail.breadcrumb_programs') }}
        </a>
        <span>/</span>
        <span class="font-semibold text-slate-900">{{ $this->detail['program']->name }}</span>
    </nav>

    <!-- Program hero header -->
    <section class="mt-5 rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-indigo-900 p-7 text-white sm:p-10">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center rounded-lg bg-white/15 px-3 py-1 text-xs font-bold text-white">
                {{ $this->detail['degree_label'] }}
            </span>

            @if ($this->detail['program']->accreditation)
                <span class="inline-flex items-center rounded-full bg-emerald-400/20 px-3 py-1 text-xs font-semibold text-emerald-200 ring-1 ring-inset ring-emerald-300/30">
                    {{ __('pmb.home.accreditation_prefix') }} {{ $this->detail['program']->accreditation }}
                </span>
            @endif

            @if ($this->detail['program']->learning_system)
                <span class="inline-flex items-center rounded-full bg-sky-400/20 px-3 py-1 text-xs font-medium text-sky-100 ring-1 ring-inset ring-sky-300/30">
                    {{ $this->detail['program']->learning_system }}
                </span>
            @endif
        </div>

        <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
            {{ $this->detail['program']->name }}
        </h1>
        <p class="mt-2 text-sm font-medium text-indigo-200 sm:text-base">
            {{ $this->detail['program']->faculty?->name }}
        </p>

        <!-- 3 prominent stat cards: Degree Title, Study Duration, Credit Load (SKS) -->
        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            @foreach ($this->detail['stat_cards'] as $stat)
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-xs font-medium text-indigo-200">{{ $stat['label'] }}</p>
                    <p class="mt-1.5 text-xl font-extrabold text-white">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Main 2-column content + sticky right CTA -->
    <div class="mt-10 grid gap-8 lg:grid-cols-12 lg:items-start">
        <!-- Left interactive Alpine.js tabs column -->
        <div class="lg:col-span-8" x-data="{ activeTab: 'about' }">
            <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                <button
                    type="button"
                    x-on:click="activeTab = 'about'"
                    x-bind:class="activeTab === 'about' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:text-slate-900'"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                >
                    {{ __('pmb.programs.detail.tabs.about') }}
                </button>
                <button
                    type="button"
                    x-on:click="activeTab = 'curriculum'"
                    x-bind:class="activeTab === 'curriculum' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:text-slate-900'"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                >
                    {{ __('pmb.programs.detail.tabs.curriculum') }}
                </button>
                <button
                    type="button"
                    x-on:click="activeTab = 'career'"
                    x-bind:class="activeTab === 'career' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:text-slate-900'"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                >
                    {{ __('pmb.programs.detail.tabs.career') }}
                </button>
                <button
                    type="button"
                    x-on:click="activeTab = 'requirements'"
                    x-bind:class="activeTab === 'requirements' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:text-slate-900'"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                >
                    {{ __('pmb.programs.detail.tabs.requirements') }}
                </button>
                <button
                    type="button"
                    x-on:click="activeTab = 'tuition'"
                    x-bind:class="activeTab === 'tuition' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:text-slate-900'"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                >
                    {{ __('pmb.programs.detail.tabs.tuition') }}
                </button>
            </div>

            <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
                <div x-show="activeTab === 'about'">
                    <h2 class="text-lg font-bold text-slate-900">{{ __('pmb.programs.detail.tabs.about') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">
                        {{ $this->detail['tabs']['about'] }}
                    </div>
                </div>

                <div x-show="activeTab === 'curriculum'" x-cloak>
                    <h2 class="text-lg font-bold text-slate-900">{{ __('pmb.programs.detail.tabs.curriculum') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">
                        {{ $this->detail['tabs']['curriculum'] }}
                    </div>
                </div>

                <div x-show="activeTab === 'career'" x-cloak>
                    <h2 class="text-lg font-bold text-slate-900">{{ __('pmb.programs.detail.tabs.career') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">
                        {{ $this->detail['tabs']['career'] }}
                    </div>
                </div>

                <div x-show="activeTab === 'requirements'" x-cloak>
                    <h2 class="text-lg font-bold text-slate-900">{{ __('pmb.programs.detail.tabs.requirements') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">
                        {{ $this->detail['tabs']['requirements'] }}
                    </div>

                    @if ($this->detail['offerings'] !== [])
                        <div class="mt-6 border-t border-slate-100 pt-6">
                            <h3 class="text-sm font-bold text-slate-900">{{ __('pmb.programs.detail.active_schedules_title') }}</h3>
                            <div class="mt-3 space-y-2.5">
                                @foreach ($this->detail['offerings'] as $offering)
                                    <div class="flex flex-col gap-1 rounded-xl bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">{{ $offering['track_name'] }}</p>
                                            <p class="text-xs text-slate-500">{{ $offering['wave_name'] }} &middot; {{ $offering['schedule_label'] }}</p>
                                        </div>
                                        <span class="text-sm font-bold {{ $offering['is_free'] ? 'text-emerald-600' : 'text-indigo-700' }}">
                                            {{ $offering['effective_fee_label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div x-show="activeTab === 'tuition'" x-cloak>
                    <h2 class="text-lg font-bold text-slate-900">{{ __('pmb.programs.detail.tabs.tuition') }}</h2>
                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">
                        {{ $this->detail['tabs']['tuition'] }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky right-side registration CTA card -->
        <aside class="lg:col-span-4 lg:sticky lg:top-24">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">
                    {{ __('pmb.programs.detail.cta_eyebrow') }}
                </p>

                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xs font-medium text-slate-500">{{ __('pmb.programs.detail.cta_starting_from') }}</span>
                    <span class="text-2xl font-extrabold text-slate-900">{{ $this->detail['starting_fee_label'] }}</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $this->detail['fee_range_label'] }}
                </p>

                <div class="mt-5 border-t border-slate-100 pt-5">
                    <p class="text-xs font-semibold text-slate-800">
                        {{ __('pmb.programs.detail.cta_benefits_title') }}
                    </p>
                    <ul class="mt-3 space-y-2.5 text-xs text-slate-600">
                        @foreach ($this->detail['benefits'] as $benefit)
                            <li class="flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                <span>{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="mt-6 space-y-2.5">
                    <a
                        href="{{ $this->detail['register_url'] }}"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-xs hover:bg-indigo-700 transition"
                    >
                        <span>{{ __('pmb.programs.detail.cta_register_button') }}</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>

                    @if ($this->detail['brochure_url'])
                        <a
                            href="{{ $this->detail['brochure_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            <span>{{ __('pmb.programs.detail.cta_brochure_button') }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </aside>
    </div>
</div>
