@include('filament.student.home-styles')
    <header class="campus-top">
        <div class="campus-width">
            <a href="{{ url('/student') }}" class="campus-brand">
                <x-heroicon-s-academic-cap />
                <span>SIAKAD<small>{{ __('student_home.portal') }}</small></span>
            </a>
            <nav class="campus-nav" aria-label="{{ __('student_home.portal') }}">
                <a href="{{ url('/student') }}" @if ($active === 'home') aria-current="page" @endif><x-heroicon-o-home />{{ __('student_home.home') }}</a>
                @foreach (['schedule', 'tasks', 'billing'] as $key)
                    @isset($this->shortcuts[$key])
                        <a @if ($active === $key) aria-current="page" @endif href="{{ $this->shortcuts[$key]['url'] }}">
                            <x-dynamic-component :component="$this->shortcuts[$key]['icon']" />
                            {{ __('student_home.'.$key) }}
                        </a>
                    @endisset
                @endforeach
                <a href="{{ url('/student') }}#services"><x-heroicon-o-squares-2x2 />{{ __('student_home.more') }}</a>
            </nav>
            <div class="campus-user"><x-filament-panels::user-menu /></div>
        </div>
    </header>
