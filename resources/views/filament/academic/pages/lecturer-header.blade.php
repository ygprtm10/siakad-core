<header class="campus-top">
    <div class="campus-width">
        <a href="{{ url('/academic') }}" class="campus-brand">
            <x-heroicon-s-academic-cap />
            <span>SIAKAD<small>{{ __('lecturer_home.portal') }}</small></span>
        </a>
        <nav class="campus-nav" aria-label="{{ __('lecturer_home.portal') }}">
            <a href="{{ url('/academic') }}"><x-heroicon-o-home />{{ __('lecturer_home.home') }}</a>
            <a href="{{ url('/academic') }}?classes=1" @if($inClasses) aria-current="page" @endif><x-heroicon-o-book-open />{{ __('lecturer_home.classes') }}</a>
            <a href="{{ url('/academic') }}#schedule"><x-heroicon-o-calendar-days />{{ __('lecturer_home.schedule') }}</a>
            @foreach (['attendance', 'grades'] as $key)
                @isset($links[$key])
                    <a @if(($active ?? null) === $key) aria-current="page" @endif href="{{ $links[$key]['url'] }}">
                        <x-dynamic-component :component="$links[$key]['icon']" />{{ __('lecturer_home.'.$key) }}
                    </a>
                @endisset
            @endforeach
            <a href="{{ url('/academic') }}?modules=1"><x-heroicon-o-squares-2x2 />{{ __('lecturer_home.modules') }}</a>
        </nav>
        <div class="campus-user">
            @include('filament.components.switch-module-action')
            <x-filament-panels::user-menu />
        </div>
    </div>
</header>
