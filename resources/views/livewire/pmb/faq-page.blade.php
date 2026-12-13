<!-- Public Searchable Admissions FAQ page built with native Filament 5 Blade UI components -->
<div>
    <!-- Hero header -->
    <section class="bg-gradient-to-br from-primary-950 via-primary-900 to-gray-900 py-14 text-white">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-primary-200" aria-label="Breadcrumb">
                <a href="{{ route('pmb.home') }}" class="hover:text-white transition">{{ __('pmb.programs.detail.breadcrumb_home') }}</a>
                <span>/</span>
                <span class="font-semibold text-white">{{ __('pmb.nav.faq') }}</span>
            </nav>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
                {{ __('pmb.faq.title') }}
            </h1>
            <p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-primary-100 sm:text-base">
                {{ __('pmb.faq.subtitle') }}
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
        <!-- Search bar & topic category tabs -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <x-filament::tabs>
                @foreach ($this->categoryTabs as $categoryKey => $categoryLabel)
                    <x-filament::tabs.item
                        :active="$activeCategory === $categoryKey"
                        wire:click="selectCategory('{{ $categoryKey }}')"
                    >
                        {{ $categoryLabel }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            <div class="w-full lg:w-72">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                    <x-filament::input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        :placeholder="__('pmb.faq.search_placeholder')"
                    />
                </x-filament::input.wrapper>
            </div>
        </div>

        <!-- Collapsible Filament section accordions -->
        @if ($this->faqItems !== [])
            <div class="space-y-4">
                @foreach ($this->faqItems as $faq)
                    <x-filament::section
                        collapsible
                        :collapsed="$loop->index > 0"
                        :heading="$faq['question']"
                        icon="heroicon-o-question-mark-circle"
                        icon-color="primary"
                    >
                        <x-slot name="afterHeader">
                            <x-filament::badge color="gray" size="sm">
                                {{ $faq['category_label'] }}
                            </x-filament::badge>
                        </x-slot>

                        <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                            {{ $faq['answer'] }}
                        </p>
                    </x-filament::section>
                @endforeach
            </div>
        @else
            <x-filament::section>
                <div class="py-8 text-center">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('pmb.faq.empty_heading') }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('pmb.faq.empty_description') }}</p>
                </div>
            </x-filament::section>
        @endif
    </div>
</div>

