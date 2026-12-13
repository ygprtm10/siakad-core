<!-- Public Admission Track Detail view built with native Filament 5 Blade UI components -->
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <!-- Breadcrumb trail -->
    <nav class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400" aria-label="Breadcrumb">
        <a href="{{ route('pmb.home') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
            {{ __('pmb.programs.detail.breadcrumb_home') }}
        </a>
        <span>/</span>
        <a href="{{ route('pmb.tracks') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">
            {{ __('pmb.track_detail.breadcrumb_tracks') }}
        </a>
        <span>/</span>
        <span class="font-semibold text-gray-950 dark:text-white">{{ $this->detail['track']->name }}</span>
    </nav>

    <!-- Track hero banner -->
    <section class="mt-5 rounded-2xl bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 p-7 text-white shadow-sm sm:p-10">
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::badge color="primary" size="sm">
                {{ $this->detail['degree_label'] }}
            </x-filament::badge>

            @if ($this->detail['selected_offering'])
                <x-filament::badge :color="$this->detail['selected_offering']['status_color']" size="sm">
                    {{ $this->detail['selected_offering']['status_label'] }}
                </x-filament::badge>
            @endif

            @if ($this->detail['is_kipk'])
                <x-filament::badge color="info" size="sm" icon="heroicon-m-sparkles">
                    {{ __('pmb.tracks.kipk_badge') }}
                </x-filament::badge>
            @endif

            @if ($this->detail['is_promo'])
                <x-filament::badge color="warning" size="sm" icon="heroicon-m-tag">
                    {{ $this->detail['promo_label'] ?: __('pmb.tracks.promo_badge') }}
                </x-filament::badge>
            @elseif ($this->detail['has_scholarship'])
                <x-filament::badge color="warning" size="sm">
                    {{ $this->detail['scholarship_name'] }}
                </x-filament::badge>
            @endif
        </div>

        <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
            {{ $this->detail['track']->name }}
        </h1>
        <p class="mt-2 max-w-3xl text-sm leading-relaxed text-primary-100 sm:text-base">
            {{ $this->detail['description'] }}
        </p>
    </section>

    <!-- Main two-column layout: Details left, Sticky CTA right -->
    <div class="mt-8 grid gap-8 lg:grid-cols-12 lg:items-start">
        <div class="space-y-6 lg:col-span-8">
            <!-- Requirements & Terms -->
            <x-filament::section
                :heading="__('pmb.track_detail.requirements_heading')"
                icon="heroicon-o-clipboard-document-check"
                icon-color="primary"
            >
                <ul class="space-y-2.5 text-sm text-gray-600 dark:text-gray-300">
                    @foreach ($this->detail['requirements'] as $item)
                        <li class="flex items-start gap-2.5">
                            <x-filament::icon icon="heroicon-m-check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-primary-500" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>

            <!-- Scholarship & Tuition Benefits -->
            <x-filament::section
                :heading="__('pmb.track_detail.benefits_heading')"
                icon="heroicon-o-sparkles"
                icon-color="success"
            >
                <ul class="space-y-2.5 text-sm text-gray-600 dark:text-gray-300">
                    @foreach ($this->detail['benefits'] as $benefit)
                        <li class="flex items-start gap-2.5">
                            <x-filament::icon icon="heroicon-m-star" class="mt-0.5 h-4 w-4 shrink-0 text-success-500" />
                            <span>{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>

            <!-- Selection Timeline & Schedule -->
            <x-filament::section
                :heading="__('pmb.track_detail.timeline_heading')"
                icon="heroicon-o-calendar-days"
                icon-color="info"
            >
                <ol class="space-y-2.5 text-sm text-gray-600 dark:text-gray-300">
                    @foreach ($this->detail['timeline'] as $stage)
                        <li class="flex items-start gap-2.5 rounded-xl bg-gray-50 px-3.5 py-2.5 dark:bg-white/5">
                            <x-filament::icon icon="heroicon-m-clock" class="mt-0.5 h-4 w-4 shrink-0 text-info-500" />
                            <span>{{ $stage }}</span>
                        </li>
                    @endforeach
                </ol>

                @if ($this->detail['offerings'] !== [])
                    <div class="mt-6 border-t border-gray-200 pt-5 dark:border-white/10">
                        <h3 class="text-sm font-bold text-gray-950 dark:text-white">
                            {{ __('pmb.track_detail.open_waves_heading') }}
                        </h3>
                        <div class="mt-3 space-y-2.5">
                            @foreach ($this->detail['offerings'] as $offering)
                                <div class="flex flex-col gap-2 rounded-xl bg-gray-50 px-4 py-3 dark:bg-white/5 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $offering['wave_name'] }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $offering['schedule_label'] }} &middot; {{ __('pmb.tracks.start_lecture_label') }}: {{ $offering['start_lecture_label'] }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <x-filament::badge :color="$offering['is_free'] ? 'success' : 'primary'">
                                            {{ $offering['effective_fee_label'] }}
                                        </x-filament::badge>
                                        <x-filament::button tag="a" :href="$offering['register_url']" size="xs" color="primary">
                                            {{ __('pmb.tracks.register_now') }}
                                        </x-filament::button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-filament::section>

            <!-- Eligible Study Programs -->
            @if ($this->detail['eligible_programs'] !== [])
                <x-filament::section
                    :heading="__('pmb.track_detail.eligible_programs_heading')"
                    icon="heroicon-o-academic-cap"
                    icon-color="primary"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($this->detail['eligible_programs'] as $program)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 p-3.5 dark:bg-white/5">
                                <div>
                                    <a href="{{ $program['detail_url'] }}" class="text-sm font-bold text-gray-950 hover:text-primary-600 dark:text-white dark:hover:text-primary-400">
                                        {{ $program['name'] }}
                                    </a>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $program['faculty_name'] }}</p>
                                </div>
                                <x-filament::button tag="a" :href="$program['register_url']" size="xs" color="primary" outlined>
                                    {{ __('pmb.home.select_program') }}
                                </x-filament::button>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif
        </div>

        <!-- Sticky right CTA card -->
        <aside class="lg:col-span-4 lg:sticky lg:top-24">
            <x-filament::section
                :heading="__('pmb.home.fee_label')"
                icon="heroicon-o-ticket"
                icon-color="primary"
            >
                @if ($this->detail['selected_offering'])
                    <p class="text-2xl font-extrabold {{ $this->detail['selected_offering']['is_free'] ? 'text-success-600 dark:text-success-400' : 'text-gray-950 dark:text-white' }}">
                        {{ $this->detail['selected_offering']['effective_fee_label'] }}
                    </p>
                    <dl class="mt-4 space-y-2.5 border-t border-gray-200 pt-4 text-xs dark:border-white/10">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.wave_label') }}</dt>
                            <dd class="font-semibold text-gray-950 dark:text-white text-right">{{ $this->detail['selected_offering']['wave_name'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.home.schedule_label') }}</dt>
                            <dd class="font-semibold text-gray-950 dark:text-white text-right">{{ $this->detail['selected_offering']['schedule_label'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.start_lecture_label') }}</dt>
                            <dd class="font-semibold text-gray-950 dark:text-white text-right">{{ $this->detail['selected_offering']['start_lecture_label'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.learning_system_label') }}</dt>
                            <dd class="font-semibold text-gray-950 dark:text-white text-right">{{ $this->detail['learning_system'] }}</dd>
                        </div>
                    </dl>
                @endif

                <div class="mt-6 space-y-2.5">
                    <x-filament::button
                        tag="a"
                        :href="$this->detail['register_url']"
                        color="primary"
                        size="md"
                        icon="heroicon-o-arrow-right"
                        icon-position="after"
                        class="w-full"
                    >
                        {{ __('pmb.track_detail.register_cta') }}
                    </x-filament::button>

                    @if ($this->detail['brochure_url'])
                        <x-filament::button
                            tag="a"
                            :href="$this->detail['brochure_url']"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="gray"
                            outlined
                            size="sm"
                            icon="heroicon-o-document-arrow-down"
                            class="w-full"
                        >
                            {{ __('pmb.programs.detail.cta_brochure_button') }}
                        </x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        </aside>
    </div>
</div>

