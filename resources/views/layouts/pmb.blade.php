<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="fi scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ $pmbBranding['institution_name'] }} | {{ __('pmb.meta.site_suffix') }}</title>

    @filamentStyles
    {!! $pmbBranding['filament_theme_html'] !!}
    {!! $pmbBranding['filament_font_html'] !!}

    <style>
        :root {
            --font-family: '{{ $pmbBranding['filament_font_family'] }}';
            --default-theme-mode: {{ $pmbBranding['default_theme_mode'] }};
        }

        [x-cloak] {
            display: none !important;
        }
    </style>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <script>
        const loadPmbTheme = () => {
            const theme = localStorage.getItem('filament:theme:mode') ?? '{{ $pmbBranding['default_theme_mode'] }}';
            if (theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        };
        loadPmbTheme();
        document.addEventListener('livewire:navigated', loadPmbTheme);
    </script>
</head>
<body class="fi-body min-h-screen flex flex-col bg-gray-50 text-gray-950 antialiased dark:bg-gray-950 dark:text-white">
    <!-- Shared SEVIMA-style public PMB navigation bar styled with native Filament 5 UI components -->
    <header
        x-data="{ mobileMenuOpen: false, searchOpen: false }"
        class="sticky top-0 z-40 border-b border-gray-200 bg-white/95 backdrop-blur-md dark:border-white/10 dark:bg-gray-900/95"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <!-- Campus brand logo, title, and New Student Admission subtitle -->
                <a href="{{ route('pmb.home') }}" class="flex items-center gap-3 group shrink-0">
                    @if ($pmbBranding['logo_url'])
                        <img
                            src="{{ $pmbBranding['logo_url'] }}"
                            alt="{{ $pmbBranding['institution_name'] }}"
                            class="h-10 w-10 rounded-xl object-contain ring-1 ring-gray-200 bg-white p-1 dark:ring-white/15"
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

                <!-- Primary desktop navigation links with Filament dropdown for More -->
                <nav class="hidden lg:flex items-center gap-1" aria-label="Primary Navigation">
                    <x-filament::button
                        tag="a"
                        :href="route('pmb.home')"
                        size="sm"
                        :color="request()->routeIs('pmb.home') ? 'primary' : 'gray'"
                        :outlined="! request()->routeIs('pmb.home')"
                    >
                        {{ __('pmb.nav.home') }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="route('pmb.programs')"
                        size="sm"
                        :color="request()->routeIs('pmb.programs*') ? 'primary' : 'gray'"
                        :outlined="! request()->routeIs('pmb.programs*')"
                    >
                        {{ __('pmb.nav.programs') }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="route('pmb.tracks')"
                        size="sm"
                        :color="request()->routeIs('pmb.tracks*') ? 'primary' : 'gray'"
                        :outlined="! request()->routeIs('pmb.tracks*')"
                    >
                        {{ __('pmb.nav.tracks') }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="route('pmb.promo')"
                        size="sm"
                        :color="request()->routeIs('pmb.promo') ? 'primary' : 'gray'"
                        :outlined="! request()->routeIs('pmb.promo')"
                    >
                        {{ __('pmb.nav.promo') }}
                    </x-filament::button>

                    <x-filament::dropdown placement="bottom-start">
                        <x-slot name="trigger">
                            <x-filament::button
                                size="sm"
                                :color="(request()->routeIs('pmb.news') || request()->routeIs('pmb.faq')) ? 'primary' : 'gray'"
                                :outlined="! (request()->routeIs('pmb.news') || request()->routeIs('pmb.faq'))"
                                icon="heroicon-m-chevron-down"
                                icon-position="after"
                            >
                                {{ __('pmb.nav.more') }}
                            </x-filament::button>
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

                <!-- Right utility actions: search trigger, ID/EN language switcher, and primary Filament Login button -->
                <div class="hidden lg:flex items-center gap-2.5">
                    <x-filament::icon-button
                        icon="heroicon-o-magnifying-glass"
                        color="gray"
                        :label="__('pmb.nav.search')"
                        x-on:click="searchOpen = !searchOpen"
                    />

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

                <!-- Mobile actions: search trigger and menu drawer toggle -->
                <div class="flex items-center gap-1.5 lg:hidden">
                    <x-filament::icon-button
                        icon="heroicon-o-magnifying-glass"
                        color="gray"
                        :label="__('pmb.nav.search')"
                        x-on:click="searchOpen = !searchOpen"
                    />
                    <x-filament::icon-button
                        icon="heroicon-o-bars-3"
                        color="gray"
                        label="Toggle menu"
                        x-on:click="mobileMenuOpen = !mobileMenuOpen"
                    />
                </div>
            </div>

            <!-- Collapsible quick search bar using native Filament input wrapper -->
            <div x-show="searchOpen" x-cloak class="border-t border-gray-200 py-3 dark:border-white/10">
                <form action="{{ route('pmb.programs') }}" method="GET" class="flex items-center gap-2">
                    <div class="flex-1">
                        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                            <x-filament::input
                                type="search"
                                name="q"
                                :placeholder="__('pmb.nav.search_placeholder')"
                            />
                        </x-filament::input.wrapper>
                    </div>
                    <x-filament::button type="submit" color="primary" size="sm">
                        {{ __('pmb.nav.search') }}
                    </x-filament::button>
                </form>
            </div>
        </div>

        <!-- Collapsible mobile drawer -->
        <div x-show="mobileMenuOpen" x-cloak class="border-t border-gray-200 bg-white px-4 py-4 dark:border-white/10 dark:bg-gray-900 lg:hidden">
            <div class="flex flex-col gap-2">
                <x-filament::button tag="a" :href="route('pmb.home')" :color="request()->routeIs('pmb.home') ? 'primary' : 'gray'" :outlined="! request()->routeIs('pmb.home')" size="sm">
                    {{ __('pmb.nav.home') }}
                </x-filament::button>
                <x-filament::button tag="a" :href="route('pmb.programs')" :color="request()->routeIs('pmb.programs*') ? 'primary' : 'gray'" :outlined="! request()->routeIs('pmb.programs*')" size="sm">
                    {{ __('pmb.nav.programs') }}
                </x-filament::button>
                <x-filament::button tag="a" :href="route('pmb.tracks')" :color="request()->routeIs('pmb.tracks*') ? 'primary' : 'gray'" :outlined="! request()->routeIs('pmb.tracks*')" size="sm">
                    {{ __('pmb.nav.tracks') }}
                </x-filament::button>
                <x-filament::button tag="a" :href="route('pmb.promo')" :color="request()->routeIs('pmb.promo') ? 'primary' : 'gray'" :outlined="! request()->routeIs('pmb.promo')" size="sm">
                    {{ __('pmb.nav.promo') }}
                </x-filament::button>
                <x-filament::button tag="a" :href="route('pmb.news')" :color="request()->routeIs('pmb.news') ? 'primary' : 'gray'" :outlined="! request()->routeIs('pmb.news')" size="sm">
                    {{ __('pmb.nav.news') }}
                </x-filament::button>
                <x-filament::button tag="a" :href="route('pmb.faq')" :color="request()->routeIs('pmb.faq') ? 'primary' : 'gray'" :outlined="! request()->routeIs('pmb.faq')" size="sm">
                    {{ __('pmb.nav.faq') }}
                </x-filament::button>

                <div class="mt-2 flex items-center justify-between border-t border-gray-200 pt-3 dark:border-white/10">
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

    <!-- Primary page content slot -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- Unified Filament-styled public footer -->
    <footer class="mt-16 border-t border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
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
                        <li><a href="{{ route('pmb.home') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">{{ __('pmb.nav.home') }}</a></li>
                        <li><a href="{{ route('pmb.programs') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">{{ __('pmb.nav.programs') }}</a></li>
                        <li><a href="{{ route('pmb.tracks') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">{{ __('pmb.nav.tracks') }}</a></li>
                        <li><a href="{{ route('pmb.promo') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">{{ __('pmb.nav.promo') }}</a></li>
                        <li><a href="{{ route('pmb.news') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">{{ __('pmb.nav.news') }}</a></li>
                        <li><a href="{{ route('pmb.faq') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">{{ __('pmb.nav.faq') }}</a></li>
                        <li><a href="{{ route('pmb.register') }}" class="hover:text-primary-600 dark:hover:text-primary-400 transition">{{ __('pmb.nav.register') }}</a></li>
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
