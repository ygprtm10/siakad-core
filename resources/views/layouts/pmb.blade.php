<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ $pmbBranding['institution_name'] }} | {{ __('pmb.meta.site_suffix') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">
    <!-- Shared minimalist public PMB navigation bar -->
    <header x-data="{ mobileMenuOpen: false }" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <!-- Campus brand logo and institution name -->
                <a href="{{ route('pmb.home') }}" class="flex items-center gap-3 group">
                    @if ($pmbBranding['logo_url'])
                        <img
                            src="{{ $pmbBranding['logo_url'] }}"
                            alt="{{ $pmbBranding['institution_name'] }}"
                            class="h-10 w-10 rounded-xl object-contain ring-1 ring-slate-200 bg-white p-1"
                        >
                    @else
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold tracking-tight text-white shadow-sm group-hover:bg-indigo-700 transition">
                            {{ $pmbBranding['institution_initials'] }}
                        </span>
                    @endif
                    <div class="leading-tight">
                        <span class="block text-sm font-bold tracking-tight text-slate-900 sm:text-base">
                            {{ $pmbBranding['institution_name'] }}
                        </span>
                        <span class="block text-xs font-medium text-slate-500">
                            {{ __('pmb.meta.site_suffix') }}
                        </span>
                    </div>
                </a>

                <!-- Primary desktop navigation links -->
                <nav class="hidden md:flex items-center gap-1" aria-label="Primary Navigation">
                    <a
                        href="{{ route('pmb.home') }}"
                        class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('pmb.home') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        {{ __('pmb.nav.home') }}
                    </a>
                    <a
                        href="{{ route('pmb.programs') }}"
                        class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('pmb.programs*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        {{ __('pmb.nav.programs') }}
                    </a>
                    <a
                        href="{{ route('pmb.tracks') }}"
                        class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('pmb.tracks') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        {{ __('pmb.nav.tracks') }}
                    </a>
                </nav>

                <!-- Right utility actions: bilingual locale toggle and SSO Login CTA -->
                <div class="hidden md:flex items-center gap-3">
                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-semibold">
                        <a
                            href="{{ route('pmb.locale', ['locale' => 'id']) }}"
                            class="rounded-md px-2.5 py-1 transition {{ $pmbBranding['current_locale'] === 'id' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                        >
                            {{ __('pmb.nav.language_id') }}
                        </a>
                        <a
                            href="{{ route('pmb.locale', ['locale' => 'en']) }}"
                            class="rounded-md px-2.5 py-1 transition {{ $pmbBranding['current_locale'] === 'en' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                        >
                            {{ __('pmb.nav.language_en') }}
                        </a>
                    </div>

                    @if ($pmbBranding['is_authenticated'])
                        <a
                            href="{{ $pmbBranding['portal_url'] }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 transition"
                        >
                            {{ __('pmb.nav.applicant_portal') }}
                        </a>
                    @endif

                    <a
                        href="{{ $pmbBranding['login_url'] }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition"
                    >
                        <span>{{ __('pmb.nav.login') }}</span>
                    </a>
                </div>

                <!-- Mobile navigation toggle button -->
                <button
                    type="button"
                    x-on:click="mobileMenuOpen = !mobileMenuOpen"
                    class="inline-flex md:hidden items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                    aria-label="Toggle menu"
                >
                    <svg x-show="!mobileMenuOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Collapsible mobile drawer -->
        <div x-show="mobileMenuOpen" x-cloak class="border-t border-slate-200 bg-white px-4 py-4 md:hidden">
            <div class="flex flex-col gap-1.5">
                <a href="{{ route('pmb.home') }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs('pmb.home') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    {{ __('pmb.nav.home') }}
                </a>
                <a href="{{ route('pmb.programs') }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs('pmb.programs*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    {{ __('pmb.nav.programs') }}
                </a>
                <a href="{{ route('pmb.tracks') }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs('pmb.tracks') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    {{ __('pmb.nav.tracks') }}
                </a>
                <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-3">
                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-semibold">
                        <a href="{{ route('pmb.locale', ['locale' => 'id']) }}" class="rounded-md px-2.5 py-1 {{ $pmbBranding['current_locale'] === 'id' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-500' }}">
                            {{ __('pmb.nav.language_id') }}
                        </a>
                        <a href="{{ route('pmb.locale', ['locale' => 'en']) }}" class="rounded-md px-2.5 py-1 {{ $pmbBranding['current_locale'] === 'en' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-500' }}">
                            {{ __('pmb.nav.language_en') }}
                        </a>
                    </div>
                    <a href="{{ $pmbBranding['login_url'] }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">
                        {{ __('pmb.nav.login') }}
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Primary page content slot -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- Minimalist public footer -->
    <footer class="border-t border-slate-200 bg-white mt-16">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 md:grid-cols-3">
                <div>
                    <p class="text-base font-bold text-slate-900">{{ $pmbBranding['institution_name'] }}</p>
                    <p class="mt-2 text-sm text-slate-500 leading-relaxed">{{ __('pmb.footer.tagline') }}</p>
                    @if ($pmbBranding['foundation_name'])
                        <p class="mt-2 text-xs font-medium text-slate-400">{{ $pmbBranding['foundation_name'] }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('pmb.footer.quick_links') }}</p>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600">
                        <li><a href="{{ route('pmb.home') }}" class="hover:text-indigo-600 transition">{{ __('pmb.nav.home') }}</a></li>
                        <li><a href="{{ route('pmb.programs') }}" class="hover:text-indigo-600 transition">{{ __('pmb.nav.programs') }}</a></li>
                        <li><a href="{{ route('pmb.tracks') }}" class="hover:text-indigo-600 transition">{{ __('pmb.nav.tracks') }}</a></li>
                        <li><a href="{{ route('pmb.register') }}" class="hover:text-indigo-600 transition">{{ __('pmb.nav.register') }}</a></li>
                    </ul>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('pmb.footer.contact') }}</p>
                    <ul class="mt-3 space-y-1.5 text-sm text-slate-600">
                        @if ($pmbBranding['email'])
                            <li>{{ $pmbBranding['email'] }}</li>
                        @endif
                        @if ($pmbBranding['phone'])
                            <li>{{ $pmbBranding['phone'] }}</li>
                        @endif
                        @if ($pmbBranding['address'])
                            <li class="text-slate-500">{{ $pmbBranding['address'] }}</li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="mt-8 border-t border-slate-100 pt-6 text-xs text-slate-400 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <span>&copy; {{ $pmbBranding['current_year'] }} {{ $pmbBranding['institution_name'] }}. {{ __('pmb.footer.rights') }}</span>
                <a href="{{ $pmbBranding['login_url'] }}" class="font-medium text-slate-500 hover:text-indigo-600 transition">
                    {{ __('pmb.nav.login') }} &rarr;
                </a>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Admissions Support action -->
    @if ($pmbBranding['whatsapp_url'])
        <a
            href="{{ $pmbBranding['whatsapp_url'] }}"
            target="_blank"
            rel="noopener noreferrer"
            class="fixed bottom-5 right-5 z-50 inline-flex items-center gap-2.5 rounded-full bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 hover:bg-emerald-700 hover:scale-[1.02] focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
        >
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.77 14.08c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.93-4.37-.14-.19-1.18-1.57-1.18-3 0-1.43.75-2.13 1.01-2.42.26-.29.58-.36.77-.36.19 0 .39 0 .56.01.18.01.42-.07.66.5.24.58.83 2.02.9 2.17.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.3.38-.43.51-.14.14-.29.3-.12.59.17.29.74 1.22 1.59 1.98 1.09.97 2.01 1.27 2.3 1.42.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.19-.29.39-.24.65-.14.26.1 1.67.79 1.95.93.29.14.48.22.55.34.07.12.07.7-.17 1.38z"/>
            </svg>
            <span class="hidden sm:inline">{{ __('pmb.nav.whatsapp_help') }}</span>
        </a>
    @endif

    @livewireScripts
</body>
</html>
