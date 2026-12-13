<!-- SEVIMA-style Public Admission Track Detail view with overlapping summary cards and right-side Program Selector -->
<div>
    <!-- Solid-primary hero banner -->
    <section class="bg-primary-600 pb-20 pt-10 text-white dark:bg-primary-900 dark:text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-white/80" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="transition hover:text-white">
                    {{ __('pmb.programs.detail.breadcrumb_home') }}
                </a>
                <span>&gt;</span>
                <a href="{{ route('pmb.tracks') }}" class="transition hover:text-white">
                    {{ __('pmb.track_detail.breadcrumb_tracks') }}
                </a>
                <span>&gt;</span>
                <span class="font-semibold text-white">{{ $this->detail['track']->name }}</span>
            </nav>

            <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="max-w-3xl">
                    <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        {{ $this->detail['track']->name }}
                    </h1>
                    <p class="mt-2 text-sm font-medium text-white/90 sm:text-base">
                        @if ($this->detail['selected_offering'])
                            {{ $this->detail['selected_offering']['wave_name'] }} &middot;
                        @endif
                        {{ $this->detail['learning_system'] }}
                    </p>
                </div>

                <!-- Right-aligned status badge -->
                <div class="shrink-0">
                    <x-filament::badge :color="$this->detail['status_color']" size="lg">
                        {{ $this->detail['status_label'] }}
                    </x-filament::badge>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 pb-12 sm:px-6 lg:px-8">
        <!-- 3 overlapping summary cards: Period, Registration Dates, Degree Level -->
        <div class="relative z-10 -mt-12 grid gap-4 md:grid-cols-3">
            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                        <x-filament::icon icon="heroicon-o-calendar" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.track_detail.summary_period') }}</p>
                        <p class="truncate text-sm font-bold text-gray-950 dark:text-white">
                            {{ $this->detail['selected_offering']['academic_period_name'] ?? '-' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                        <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.track_detail.summary_registration_dates') }}</p>
                        <p class="truncate text-sm font-bold text-gray-950 dark:text-white">
                            {{ $this->detail['selected_offering']['schedule_label'] ?? '-' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                        <x-filament::icon icon="heroicon-o-academic-cap" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.track_detail.summary_degree') }}</p>
                        <p class="truncate text-sm font-bold text-gray-950 dark:text-white">
                            {{ $this->detail['degree_label'] }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two-column detail layout: Left track information, Right sticky Program Selector -->
        <div class="mt-8 grid gap-8 lg:grid-cols-12 lg:items-start">
            <div class="space-y-6 lg:col-span-8">
                <!-- Track Details description (renders dynamic track_detail_info rich text when configured) -->
                <x-filament::section
                    :heading="__('pmb.track_detail.detail_heading')"
                    icon="heroicon-o-information-circle"
                    icon-color="primary"
                >
                    @if ($this->detail['track_detail_info'])
                        <div class="prose prose-sm max-w-none text-gray-700 dark:prose-invert dark:text-gray-300">
                            {!! $this->detail['track_detail_info'] !!}
                        </div>
                    @else
                        <p class="whitespace-pre-line text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                            {{ $this->detail['description'] }}
                        </p>
                    @endif
                </x-filament::section>

                <!-- Numbered Registration Requirements list -->
                <x-filament::section
                    :heading="__('pmb.track_detail.requirements_heading')"
                    icon="heroicon-o-clipboard-document-list"
                    icon-color="primary"
                >
                    <ol class="space-y-3 text-sm text-gray-700 dark:text-gray-300">
                        @foreach ($this->detail['requirements'] as $item)
                            <li class="flex items-start gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-bold text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                                    {{ $loop->iteration }}
                                </span>
                                <span class="leading-relaxed">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ol>
                </x-filament::section>

                <!-- 2 side-by-side info cards: Wave and Start of Lectures -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.wave_label') }}</p>
                        <p class="mt-1 text-base font-bold text-gray-950 dark:text-white">
                            {{ $this->detail['selected_offering']['wave_name'] ?? '-' }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('pmb.tracks.start_lecture_label') }}</p>
                        <p class="mt-1 text-base font-bold text-gray-950 dark:text-white">
                            {{ $this->detail['selected_offering']['start_lecture_label'] ?? '-' }}
                        </p>
                    </div>
                </div>

                <!-- Track summary and scholarship/tuition benefits -->
                <x-filament::section
                    :heading="__('pmb.track_detail.benefits_heading')"
                    icon="heroicon-o-sparkles"
                    icon-color="success"
                >
                    @if ($this->detail['short_summary'])
                        <p class="mb-4 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                            {{ $this->detail['short_summary'] }}
                        </p>
                    @endif

                    <ul class="space-y-2.5 text-sm text-gray-700 dark:text-gray-300">
                        @foreach ($this->detail['benefits'] as $benefit)
                            <li class="flex items-start gap-2.5">
                                <x-filament::icon icon="heroicon-m-check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-success-600 dark:text-success-400" />
                                <span>{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-filament::section>

                <!-- Administrative Requirements (2-column document checklist) -->
                <x-filament::section
                    :heading="__('pmb.track_detail.admin_requirements_heading')"
                    icon="heroicon-o-document-check"
                    icon-color="primary"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($this->detail['admin_documents'] as $document)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 px-4 py-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <x-filament::icon icon="heroicon-m-check-circle" class="h-5 w-5 shrink-0 text-primary-600 dark:text-primary-400" />
                                    <span class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $document['name'] }}
                                    </span>
                                </div>
                                <x-filament::badge :color="$document['is_required'] ? 'primary' : 'gray'" size="sm">
                                    {{ $document['is_required'] ? __('pmb.journey.documents_card.required_badge') : __('pmb.journey.documents_card.optional_badge') }}
                                </x-filament::badge>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>

                <!-- Selection Schedule table (No, Selection Date, Stage, Study Program) -->
                <x-filament::section
                    :heading="__('pmb.track_detail.selection_schedule_heading')"
                    icon="heroicon-o-calendar-days"
                    icon-color="primary"
                >
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
                            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:bg-white/5 dark:text-gray-400">
                                <tr>
                                    <th scope="col" class="px-4 py-3">{{ __('pmb.track_detail.schedule_table.no') }}</th>
                                    <th scope="col" class="px-4 py-3">{{ __('pmb.track_detail.schedule_table.date') }}</th>
                                    <th scope="col" class="px-4 py-3">{{ __('pmb.track_detail.schedule_table.stage') }}</th>
                                    <th scope="col" class="px-4 py-3">{{ __('pmb.track_detail.schedule_table.program') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 text-gray-700 dark:divide-white/10 dark:text-gray-300">
                                @foreach ($this->detail['selection_schedule_rows'] as $row)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-gray-950 dark:text-white">{{ $row['number'] }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-xs font-medium text-gray-600 dark:text-gray-400">{{ $row['date_label'] }}</td>
                                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $row['stage'] }}</td>
                                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">{{ $row['program_scope'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            </div>

            <!-- Right sticky card: Form Fee + Study Program Selector + Continue CTA -->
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
                    @endif

                    @if ($this->detail['is_closed'])
                        <div class="mt-5 space-y-4 border-t border-gray-200 pt-5 dark:border-white/10">
                            <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                {{ __('pmb.interest.closed_notice') }}
                            </p>
                            <x-filament::button
                                tag="a"
                                :href="$this->detail['interest_url']"
                                color="warning"
                                size="md"
                                icon="heroicon-o-arrow-right"
                                icon-position="after"
                                class="w-full"
                            >
                                {{ __('pmb.tracks.register_as_interest') }}
                            </x-filament::button>
                        </div>
                    @else
                        <div class="mt-5 space-y-4 border-t border-gray-200 pt-5 dark:border-white/10">
                            <div>
                                <h2 class="text-sm font-bold text-gray-950 dark:text-white">
                                    {{ __('pmb.track_detail.program_selector_heading') }}
                                </h2>
                                <p class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                                    {{ __('pmb.track_detail.program_selector_hint') }}
                                </p>
                            </div>

                            <div>
                                <label for="track-detail-program-select" class="sr-only">
                                    {{ __('pmb.track_detail.program_selector_placeholder') }}
                                </label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select
                                        id="track-detail-program-select"
                                        wire:model.live="selectedProgramId"
                                    >
                                        <option value="">{{ __('pmb.track_detail.program_selector_placeholder') }}</option>
                                        @foreach ($this->detail['eligible_programs'] as $program)
                                            <option value="{{ $program['id'] }}">{{ $program['label'] }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </div>

                            <x-filament::button
                                type="button"
                                wire:click="proceedToRegistration"
                                :disabled="! $this->canProceed"
                                color="primary"
                                size="md"
                                icon="heroicon-o-arrow-right"
                                icon-position="after"
                                class="w-full"
                            >
                                {{ __('pmb.track_detail.continue_register_cta') }}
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
                    @endif
                </x-filament::section>
            </aside>
        </div>
    </div>
</div>
