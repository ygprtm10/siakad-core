<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="fi scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ $pmbBranding['institution_name'] }} | {{ __('pmb.meta.site_suffix') }}</title>

    <!-- Load Inter font family (400-800) matching native Filament panels -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @filamentStyles
    {!! $pmbBranding['filament_theme_html'] !!}

    <style>
        :root {
            --font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            --default-theme-mode: {{ $pmbBranding['default_theme_mode'] }};
            {!! $pmbBranding['filament_color_variables_css'] !!}
        }

        [x-cloak] {
            display: none !important;
        }
    </style>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <!-- Sync light/dark theme with Filament localStorage keys before first paint -->
    <script>
        const loadPmbTheme = () => {
            const theme = localStorage.theme ?? localStorage.getItem('filament:theme:mode') ?? '{{ $pmbBranding['default_theme_mode'] }}';
            const isDark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
        };
        loadPmbTheme();
        document.addEventListener('livewire:navigated', loadPmbTheme);
    </script>
</head>
<body class="fi-body font-sans min-h-screen flex flex-col bg-gray-50 text-gray-950 antialiased dark:bg-gray-950 dark:text-white">
    <!-- Shared SEVIMA-style public PMB navigation bar aligned with native Filament palette -->
    <header
        x-data="{
            mobileMenuOpen: false,
            isDark: document.documentElement.classList.contains('dark'),
            toggleTheme() {
                this.isDark = !this.isDark;
                const nextTheme = this.isDark ? 'dark' : 'light';
                localStorage.theme = nextTheme;
                localStorage.setItem('filament:theme:mode', nextTheme);
                document.documentElement.classList.toggle('dark', this.isDark);
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: nextTheme }));
            }
        }"
        x-on:theme-changed.window="isDark = document.documentElement.classList.contains('dark')"
        class="sticky top-0 z-40 bg-white/95 ring-1 ring-gray-950/5 backdrop-blur-md dark:bg-gray-900/95 dark:ring-white/10"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <!-- Campus brand logo, title, and New Student Admission subtitle -->
                <a href="{{ route('pmb.home') }}" class="group flex shrink-0 items-center gap-3">
                    @if ($pmbBranding['logo_url'])
                        <img
                            src="{{ $pmbBranding['logo_url'] }}"
                            alt="{{ $pmbBranding['institution_name'] }}"
                            class="h-10 w-10 rounded-xl bg-white object-contain p-1 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
                        >
                    @else
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-600 text-sm font-bold tracking-tight text-white shadow-xs">
                            {{ $pmbBranding['institution_initials'] }}
                        </span>
                    @endif
                    <div class="leading-tight">
                        <span class="block text-sm font-bold tracking-tight text-gray-950 dark:text-white sm:text-base">
                            {{ $pmbBranding['institution_name'] }}
                        </span>
                        <span class="block text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ __('pmb.meta.site_suffix') }}
                        </span>
                    </div>
                </a>

                <!-- Primary desktop navigation links with underline-only active and hover states -->
                <nav class="hidden items-center gap-6 lg:flex" aria-label="Primary Navigation">
                    <a
                        href="{{ route('pmb.home') }}"
                        @class([
                            'inline-flex items-center py-2 text-sm transition',
                            'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['home'],
                            'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['home'],
                        ])
                    >
                        {{ __('pmb.nav.home') }}
                    </a>

                    <a
                        href="{{ route('pmb.programs') }}"
                        @class([
                            'inline-flex items-center py-2 text-sm transition',
                            'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['programs'],
                            'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['programs'],
                        ])
                    >
                        {{ __('pmb.nav.programs') }}
                    </a>

                    <a
                        href="{{ route('pmb.tracks') }}"
                        @class([
                            'inline-flex items-center py-2 text-sm transition',
                            'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['tracks'],
                            'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['tracks'],
                        ])
                    >
                        {{ __('pmb.nav.tracks') }}
                    </a>

                    <a
                        href="{{ route('pmb.promo') }}"
                        @class([
                            'inline-flex items-center py-2 text-sm transition',
                            'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['promo'],
                            'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['promo'],
                        ])
                    >
                        {{ __('pmb.nav.promo') }}
                    </a>

                    <x-filament::dropdown placement="bottom-start">
                        <x-slot name="trigger">
                            <button
                                type="button"
                                @class([
                                    'inline-flex cursor-pointer items-center gap-1 py-2 text-sm transition focus:outline-none',
                                    'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['more'],
                                    'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['more'],
                                ])
                            >
                                <span>{{ __('pmb.nav.more') }}</span>
                                <x-filament::icon icon="heroicon-m-chevron-down" class="h-4 w-4" />
                            </button>
                        </x-slot>

                        <x-filament::dropdown.list>
                            <x-filament::dropdown.list.item
                                tag="a"
                                :href="route('pmb.news')"
                                icon="heroicon-o-newspaper"
                            >
                                {{ __('pmb.nav.news') }}
                            </x-filament::dropdown.list.item>

                            <x-filament::dropdown.list.item
                                tag="a"
                                :href="route('pmb.faq')"
                                icon="heroicon-o-question-mark-circle"
                            >
                                {{ __('pmb.nav.faq') }}
                            </x-filament::dropdown.list.item>
                        </x-filament::dropdown.list>
                    </x-filament::dropdown>
                </nav>

                <!-- Right utility actions: command-palette search trigger, light/dark toggle, ID/EN switcher, and Login CTA -->
                <div class="hidden items-center gap-2 lg:flex">
                    <x-filament::icon-button
                        icon="heroicon-o-magnifying-glass"
                        color="gray"
                        :label="__('pmb.nav.search')"
                        x-on:click="$dispatch('open-modal', { id: 'pmb-search-modal' })"
                    />

                    <button
                        type="button"
                        x-on:click="toggleTheme()"
                        aria-label="{{ __('pmb.nav.toggle_theme') }}"
                        title="{{ __('pmb.nav.toggle_theme') }}"
                        data-pmb-theme-toggle
                        class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-200"
                    >
                        <span x-show="isDark" x-cloak>
                            <x-filament::icon icon="heroicon-o-sun" class="h-5 w-5" />
                        </span>
                        <span x-show="!isDark">
                            <x-filament::icon icon="heroicon-o-moon" class="h-5 w-5" />
                        </span>
                    </button>

                    <div class="inline-flex items-center gap-1 rounded-lg bg-gray-100 p-0.5 dark:bg-white/10">
                        <x-filament::button
                            tag="a"
                            :href="route('pmb.locale', ['locale' => 'id'])"
                            size="xs"
                            :color="$pmbBranding['current_locale'] === 'id' ? 'primary' : 'gray'"
                            :outlined="$pmbBranding['current_locale'] !== 'id'"
                        >
                            {{ __('pmb.nav.language_id') }}
                        </x-filament::button>
                        <x-filament::button
                            tag="a"
                            :href="route('pmb.locale', ['locale' => 'en'])"
                            size="xs"
                            :color="$pmbBranding['current_locale'] === 'en' ? 'primary' : 'gray'"
                            :outlined="$pmbBranding['current_locale'] !== 'en'"
                        >
                            {{ __('pmb.nav.language_en') }}
                        </x-filament::button>
                    </div>

                    <x-filament::button
                        tag="a"
                        :href="$pmbBranding['applicant_login_url']"
                        color="primary"
                        size="sm"
                        icon="heroicon-o-arrow-right-end-on-rectangle"
                    >
                        {{ __('pmb.nav.login') }}
                    </x-filament::button>
                </div>

                <!-- Mobile actions: search trigger, theme toggle, and menu drawer button -->
                <div class="flex items-center gap-1 lg:hidden">
                    <x-filament::icon-button
                        icon="heroicon-o-magnifying-glass"
                        color="gray"
                        :label="__('pmb.nav.search')"
                        x-on:click="$dispatch('open-modal', { id: 'pmb-search-modal' })"
                    />
                    <button
                        type="button"
                        x-on:click="toggleTheme()"
                        aria-label="{{ __('pmb.nav.toggle_theme') }}"
                        class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-200"
                    >
                        <span x-show="isDark" x-cloak>
                            <x-filament::icon icon="heroicon-o-sun" class="h-5 w-5" />
                        </span>
                        <span x-show="!isDark">
                            <x-filament::icon icon="heroicon-o-moon" class="h-5 w-5" />
                        </span>
                    </button>
                    <x-filament::icon-button
                        icon="heroicon-o-bars-3"
                        color="gray"
                        :label="__('pmb.nav.toggle_menu')"
                        x-on:click="mobileMenuOpen = !mobileMenuOpen"
                    />
                </div>
            </div>
        </div>

        <!-- Collapsible mobile drawer -->
        <div x-show="mobileMenuOpen" x-cloak class="border-t border-gray-200 bg-white px-4 py-4 dark:border-white/10 dark:bg-gray-900 lg:hidden">
            <div class="flex flex-col gap-1">
                <a
                    href="{{ route('pmb.home') }}"
                    @class([
                        'px-2 py-2 text-sm transition',
                        'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['home'],
                        'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['home'],
                    ])
                >
                    {{ __('pmb.nav.home') }}
                </a>
                <a
                    href="{{ route('pmb.programs') }}"
                    @class([
                        'px-2 py-2 text-sm transition',
                        'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['programs'],
                        'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['programs'],
                    ])
                >
                    {{ __('pmb.nav.programs') }}
                </a>
                <a
                    href="{{ route('pmb.tracks') }}"
                    @class([
                        'px-2 py-2 text-sm transition',
                        'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['tracks'],
                        'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['tracks'],
                    ])
                >
                    {{ __('pmb.nav.tracks') }}
                </a>
                <a
                    href="{{ route('pmb.promo') }}"
                    @class([
                        'px-2 py-2 text-sm transition',
                        'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['promo'],
                        'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['promo'],
                    ])
                >
                    {{ __('pmb.nav.promo') }}
                </a>
                <a
                    href="{{ route('pmb.news') }}"
                    @class([
                        'px-2 py-2 text-sm transition',
                        'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['news'],
                        'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['news'],
                    ])
                >
                    {{ __('pmb.nav.news') }}
                </a>
                <a
                    href="{{ route('pmb.faq') }}"
                    @class([
                        'px-2 py-2 text-sm transition',
                        'font-semibold border-b-2 border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $pmbBranding['nav_active']['faq'],
                        'font-medium text-gray-700 dark:text-gray-300 border-b-2 border-transparent hover:border-primary-500 hover:text-primary-600 dark:hover:text-primary-400' => ! $pmbBranding['nav_active']['faq'],
                    ])
                >
                    {{ __('pmb.nav.faq') }}
                </a>

                <div class="mt-3 flex items-center justify-between border-t border-gray-200 pt-3 dark:border-white/10">
                    <div class="inline-flex items-center gap-1">
                        <x-filament::button tag="a" :href="route('pmb.locale', ['locale' => 'id'])" size="xs" :color="$pmbBranding['current_locale'] === 'id' ? 'primary' : 'gray'" :outlined="$pmbBranding['current_locale'] !== 'id'">
                            {{ __('pmb.nav.language_id') }}
                        </x-filament::button>
                        <x-filament::button tag="a" :href="route('pmb.locale', ['locale' => 'en'])" size="xs" :color="$pmbBranding['current_locale'] === 'en' ? 'primary' : 'gray'" :outlined="$pmbBranding['current_locale'] !== 'en'">
                            {{ __('pmb.nav.language_en') }}
                        </x-filament::button>
                    </div>
                    <x-filament::button tag="a" :href="$pmbBranding['applicant_login_url']" color="primary" size="sm">
                        {{ __('pmb.nav.login') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </header>

    <!-- Native Filament command-palette search modal -->
    <livewire:pmb.pmb-search-modal />

    <!-- Primary page content slot -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- Unified Filament-styled public footer -->
    <footer class="mt-16 bg-white ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 md:grid-cols-4">
                <div class="md:col-span-2">
                    <p class="text-base font-bold text-gray-950 dark:text-white">{{ $pmbBranding['institution_name'] }}</p>
                    <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ __('pmb.footer.tagline') }}</p>
                    @if ($pmbBranding['foundation_name'])
                        <p class="mt-2 text-xs font-medium text-gray-500 dark:text-gray-400">{{ $pmbBranding['foundation_name'] }}</p>
                    @endif
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('pmb.footer.quick_links') }}</p>
                    <ul class="mt-3 space-y-2 text-sm text-gray-600 dark:text-gray-300">
                        <li><a href="{{ route('pmb.home') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ __('pmb.nav.home') }}</a></li>
                        <li><a href="{{ route('pmb.programs') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ __('pmb.nav.programs') }}</a></li>
                        <li><a href="{{ route('pmb.tracks') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ __('pmb.nav.tracks') }}</a></li>
                        <li><a href="{{ route('pmb.promo') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ __('pmb.nav.promo') }}</a></li>
                        <li><a href="{{ route('pmb.news') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ __('pmb.nav.news') }}</a></li>
                        <li><a href="{{ route('pmb.faq') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ __('pmb.nav.faq') }}</a></li>
                        <li><a href="{{ route('pmb.register') }}" class="transition hover:text-primary-600 dark:hover:text-primary-400">{{ __('pmb.nav.register') }}</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ __('pmb.footer.contact') }}</p>
                    <ul class="mt-3 space-y-1.5 text-sm text-gray-600 dark:text-gray-300">
                        @if ($pmbBranding['email'])
                            <li>{{ $pmbBranding['email'] }}</li>
                        @endif
                        @if ($pmbBranding['phone'])
                            <li>{{ $pmbBranding['phone'] }}</li>
                        @endif
                        @if ($pmbBranding['address'])
                            <li class="text-gray-500 dark:text-gray-400">{{ $pmbBranding['address'] }}</li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="mt-8 flex flex-col gap-3 border-t border-gray-200 pt-6 text-xs text-gray-500 dark:border-white/10 dark:text-gray-400 sm:flex-row sm:items-center sm:justify-between">
                <span>&copy; {{ $pmbBranding['current_year'] }} {{ $pmbBranding['institution_name'] }}. {{ __('pmb.footer.rights') }}</span>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ $pmbBranding['applicant_login_url'] }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">
                        {{ __('pmb.nav.applicant_portal') }}
                    </a>
                    <a href="{{ $pmbBranding['login_url'] }}" class="font-medium text-gray-600 hover:text-primary-600 dark:text-gray-300 dark:hover:text-primary-400">
                        {{ __('pmb.nav.staff_sso_login') }} &rarr;
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating bottom-right Quick FAQ trigger & WhatsApp consultation button -->
    <div class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-2.5">
        <x-filament::button
            tag="a"
            :href="route('pmb.faq')"
            color="gray"
            size="sm"
            icon="heroicon-o-question-mark-circle"
            class="shadow-lg"
        >
            {{ __('pmb.nav.faq_quick') }}
        </x-filament::button>

        @if ($pmbBranding['whatsapp_url'])
            <x-filament::button
                tag="a"
                :href="$pmbBranding['whatsapp_url']"
                target="_blank"
                rel="noopener noreferrer"
                color="success"
                size="md"
                icon="heroicon-o-chat-bubble-left-right"
                class="shadow-lg"
            >
                {{ __('pmb.nav.whatsapp_help') }}
            </x-filament::button>
        @endif
    </div>

    @filamentScripts
</body>
</html>
