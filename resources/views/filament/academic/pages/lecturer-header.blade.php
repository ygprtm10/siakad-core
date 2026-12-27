<style>
    .campus .lecturer-top .short-label{display:none}
    @media(max-width:1000px){
        .campus .lecturer-top .campus-nav{display:grid;grid-auto-columns:minmax(0,1fr);grid-auto-flow:column;gap:0}
        .campus .lecturer-top .campus-nav a{min-width:0;padding:7px 1px;justify-content:center;line-height:1.25;text-align:center}
    }
    @media(max-width:480px){
        .campus .lecturer-top .long-label{display:none}
        .campus .lecturer-top .short-label{display:inline}
        .campus .lecturer-top .campus-nav a{font-size:clamp(10px,3vw,11px)}
    }
</style>
<header class="campus-top lecturer-top">
    <div class="campus-width">
        <a href="{{ url('/academic') }}" class="campus-brand">
            <x-heroicon-s-academic-cap />
            <span>SIAKAD<small>{{ __('lecturer_home.portal') }}</small></span>
        </a>
        <nav class="campus-nav" aria-label="{{ __('lecturer_home.portal') }}">
            <a href="{{ url('/academic') }}" @if ($onHome ?? false) aria-current="page" @endif><x-heroicon-o-home />{{ __('lecturer_home.home') }}</a>
            <a href="{{ url('/academic') }}?classes=1" @if($inClasses) aria-current="page" @endif><x-heroicon-o-book-open />{{ __('lecturer_home.classes') }}</a>
            <a href="{{ url('/academic') }}#schedule"><x-heroicon-o-calendar-days />{{ __('lecturer_home.schedule') }}</a>
            @foreach (['attendance', 'grades'] as $key)
                @isset($links[$key])
                    <a @if(($active ?? null) === $key) aria-current="page" @endif href="{{ $links[$key]['url'] }}">
                        <x-dynamic-component :component="$links[$key]['icon']" />{{ __('lecturer_home.'.$key) }}
                    </a>
                @endisset
            @endforeach
            <a href="{{ url('/academic') }}?modules=1"><x-heroicon-o-squares-2x2 /><span class="long-label">{{ __('lecturer_home.modules') }}</span><span class="short-label">Menu</span></a>
        </nav>
        <div class="campus-user">
            @include('filament.components.switch-module-action')
            <x-filament-panels::user-menu />
        </div>
    </div>
</header>
