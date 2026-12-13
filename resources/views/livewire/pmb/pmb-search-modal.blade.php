<!-- SEVIMA-style command-palette search dialog powered by native Filament modal -->
<div
    x-data="{
        activeIndex: 0,
        focusInput() {
            this.activeIndex = 0;
            this.$nextTick(() => {
                if (this.$refs.searchInput) {
                    this.$refs.searchInput.focus();
                }
            });
        },
        getItems() {
            return Array.from(this.$el.querySelectorAll('[data-search-item]'));
        },
        moveSelection(step) {
            const items = this.getItems();
            if (items.length === 0) {
                return;
            }
            this.activeIndex = (this.activeIndex + step + items.length) % items.length;
            items[this.activeIndex]?.scrollIntoView({ block: 'nearest' });
        },
        openSelected() {
            const items = this.getItems();
            const target = items[this.activeIndex] ?? items[0];
            if (target && target.getAttribute('href')) {
                window.location.href = target.getAttribute('href');
            }
        }
    }"
    x-on:open-modal.window="if ($event.detail?.id === 'pmb-search-modal') { focusInput(); }"
    x-on:keydown.window="
        const tag = ($event.target?.tagName || '').toLowerCase();
        const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select' || $event.target?.isContentEditable;
        if ((($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') || (!isTyping && $event.key === '/')) {
            $event.preventDefault();
            $dispatch('open-modal', { id: 'pmb-search-modal' });
        }
    "
>
    <x-filament::modal
        id="pmb-search-modal"
        width="xl"
        :close-button="false"
        :autofocus="false"
    >
        <div
            class="-m-6 overflow-hidden rounded-xl bg-white text-gray-950 dark:bg-gray-900 dark:text-white"
            x-on:keydown.arrow-down.prevent="moveSelection(1)"
            x-on:keydown.arrow-up.prevent="moveSelection(-1)"
            x-on:keydown.enter.prevent="openSelected()"
        >
            <!-- Top command-palette search input bar -->
            <div class="flex items-center gap-3 border-b border-gray-200 px-4 py-3.5 dark:border-white/10">
                <x-filament::icon
                    icon="heroicon-o-magnifying-glass"
                    class="h-5 w-5 shrink-0 text-gray-400 dark:text-gray-500"
                />

                <input
                    x-ref="searchInput"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    x-on:input="activeIndex = 0"
                    placeholder="{{ __('pmb.search_modal.placeholder') }}"
                    aria-label="{{ __('pmb.search_modal.placeholder') }}"
                    class="w-full border-0 bg-transparent text-sm text-gray-950 placeholder:text-gray-400 focus:outline-none focus:ring-0 dark:text-white dark:placeholder:text-gray-500"
                />

                @if ($this->hasQuery)
                    <button
                        type="button"
                        wire:click="clearSearch"
                        class="rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10 dark:hover:text-gray-300"
                        aria-label="Clear search"
                    >
                        <x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" />
                    </button>
                @endif

                <button
                    type="button"
                    x-on:click="$dispatch('close-modal', { id: 'pmb-search-modal' })"
                    class="shrink-0 rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 font-mono text-[11px] font-medium text-gray-500 hover:bg-gray-100 dark:border-white/15 dark:bg-white/5 dark:text-gray-400 dark:hover:bg-white/10"
                >
                    esc
                </button>
            </div>

            <!-- Scrollable results or default category shortcuts -->
            <div class="max-h-96 overflow-y-auto p-3">
                @if (! $this->hasQuery)
                    <p class="px-3 pb-2 pt-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        {{ __('pmb.search_modal.browse_heading') }}
                    </p>

                    <div class="space-y-1">
                        @foreach ($this->categoryShortcuts as $shortcut)
                            <a
                                href="{{ $shortcut['url'] }}"
                                data-search-item
                                x-on:mouseenter="activeIndex = {{ $loop->index }}"
                                :class="activeIndex === {{ $loop->index }} ? 'bg-primary-50/80 dark:bg-primary-500/10' : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                                class="group flex items-center justify-between gap-3 rounded-xl px-3 py-3 transition"
                            >
                                <div class="flex items-center gap-3.5">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                                        <x-filament::icon :icon="$shortcut['icon']" class="h-5 w-5" />
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-950 group-hover:text-primary-600 dark:text-white dark:group-hover:text-primary-400">
                                            {{ $shortcut['title'] }}
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $shortcut['subtitle'] }}
                                        </p>
                                    </div>
                                </div>

                                <x-filament::icon
                                    icon="heroicon-m-chevron-right"
                                    class="h-4 w-4 shrink-0 text-gray-400 transition group-hover:translate-x-0.5 group-hover:text-primary-600 dark:text-gray-500 dark:group-hover:text-primary-400"
                                />
                            </a>
                        @endforeach
                    </div>
                @elseif ($this->hasResults)
                    <div class="space-y-4">
                        @if ($this->matchingPrograms !== [])
                            <div>
                                <p class="px-3 pb-1.5 pt-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    {{ __('pmb.search_modal.results_programs_heading') }}
                                </p>
                                <div class="space-y-1">
                                    @foreach ($this->matchingPrograms as $program)
                                        <a
                                            href="{{ $program['url'] }}"
                                            data-search-item
                                            class="group flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 transition hover:bg-primary-50/70 dark:hover:bg-primary-500/10"
                                        >
                                            <div class="flex items-center gap-3 min-w-0">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                                                    <x-filament::icon icon="heroicon-o-academic-cap" class="h-4 w-4" />
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-semibold text-gray-950 group-hover:text-primary-600 dark:text-white dark:group-hover:text-primary-400">
                                                        {{ $program['degree_level'] }} {{ $program['name'] }}
                                                    </p>
                                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                                        {{ $program['faculty_name'] }}
                                                        @if ($program['accreditation'])
                                                            &middot; {{ $program['accreditation'] }}
                                                        @endif
                                                    </p>
                                                </div>
                                            </div>
                                            <x-filament::icon
                                                icon="heroicon-m-chevron-right"
                                                class="h-4 w-4 shrink-0 text-gray-400 group-hover:text-primary-600 dark:text-gray-500 dark:group-hover:text-primary-400"
                                            />
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($this->matchingTracks !== [])
                            <div>
                                <p class="px-3 pb-1.5 pt-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    {{ __('pmb.search_modal.results_tracks_heading') }}
                                </p>
                                <div class="space-y-1">
                                    @foreach ($this->matchingTracks as $track)
                                        <a
                                            href="{{ $track['url'] }}"
                                            data-search-item
                                            class="group flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 transition hover:bg-primary-50/70 dark:hover:bg-primary-500/10"
                                        >
                                            <div class="flex items-center gap-3 min-w-0">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                                    <x-filament::icon icon="heroicon-o-clipboard-document-list" class="h-4 w-4" />
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2">
                                                        <p class="truncate text-sm font-semibold text-gray-950 group-hover:text-primary-600 dark:text-white dark:group-hover:text-primary-400">
                                                            {{ $track['name'] }}
                                                        </p>
                                                        <x-filament::badge color="primary" size="sm">
                                                            {{ $track['degree_level'] }}
                                                        </x-filament::badge>
                                                    </div>
                                                    @if ($track['summary'])
                                                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                                            {{ $track['summary'] }}
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>
                                            <x-filament::icon
                                                icon="heroicon-m-chevron-right"
                                                class="h-4 w-4 shrink-0 text-gray-400 group-hover:text-primary-600 dark:text-gray-500 dark:group-hover:text-primary-400"
                                            />
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="px-4 py-8 text-center">
                        <x-filament::icon
                            icon="heroicon-o-magnifying-glass"
                            class="mx-auto h-8 w-8 text-gray-300 dark:text-gray-600"
                        />
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            {{ __('pmb.search_modal.empty_results', ['query' => $search]) }}
                        </p>
                    </div>
                @endif
            </div>

            <!-- Subtle bottom keyboard hint bar -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 bg-gray-50 px-4 py-2.5 text-xs text-gray-500 dark:border-white/10 dark:bg-gray-950/60 dark:text-gray-400">
                <div class="flex flex-wrap items-center gap-4">
                    <span class="inline-flex items-center gap-1.5">
                        <kbd class="rounded border border-gray-300 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-gray-700 shadow-2xs dark:border-white/15 dark:bg-gray-900 dark:text-gray-300">&uarr;&darr;</kbd>
                        <span>{{ __('pmb.search_modal.hint_select') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <kbd class="rounded border border-gray-300 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-gray-700 shadow-2xs dark:border-white/15 dark:bg-gray-900 dark:text-gray-300">&crarr;</kbd>
                        <span>{{ __('pmb.search_modal.hint_open') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <kbd class="rounded border border-gray-300 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-gray-700 shadow-2xs dark:border-white/15 dark:bg-gray-900 dark:text-gray-300">esc</kbd>
                        <span>{{ __('pmb.search_modal.hint_close') }}</span>
                    </span>
                </div>
            </div>
        </div>
    </x-filament::modal>
</div>
