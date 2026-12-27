<div class="campus lecturer-workspace">
    @include('filament.student.home-styles')
    @php
        $links = \App\Filament\Academic\LecturerServices::links();
    @endphp
    @include('filament.academic.pages.lecturer-header', ['inClasses' => false])
    <style>
        .lecturer-workspace main{display:grid;grid-template-columns:minmax(0,1fr);gap:20px}
        .service-head{padding:24px;border-radius:20px;background:linear-gradient(115deg,#103553,#12596a 62%,#197671);color:white}
        .service-head h1{font-size:clamp(22px,3vw,30px);font-weight:750;margin:6px 0 18px}
        .service-head nav,.service-tools{display:flex;align-items:center;flex-wrap:wrap;gap:10px}
        .service-head nav a{display:flex;align-items:center;gap:7px;padding:9px 13px;border:1px solid #ffffff55;border-radius:12px;font-weight:600}
        .service-head nav a:is([aria-current],:hover){background:white;color:#12596a}
        .service-head svg{width:18px;height:18px}
        .service-tools{justify-content:space-between}
        .service-tools :is(select,input),.service-panel textarea,.service-button{padding:10px 13px;border:1px solid var(--line);border-radius:10px;background:var(--paper);color:var(--ink);max-width:100%}
        .service-button{font-weight:600;cursor:pointer;color:var(--accent)}
        .service-button.primary{background:#007467;color:white}
        .service-panel{display:grid;grid-template-columns:minmax(0,1fr);gap:16px}
        .service-panel small{display:block;color:var(--muted)}
        .service-panel .entry{padding:14px 0;border-top:1px solid var(--line)}
        .service-panel .entry p{white-space:pre-wrap}
        .lecturer-workspace .fi-ta-ctn{max-width:100%;overflow:hidden}
        .lecturer-workspace .fi-ta-content{overflow-x:auto}
        .lecturer-workspace .fi-ta-table{min-width:100%}
        @media(max-width:760px){.lecturer-workspace .campus-nav{overflow-x:auto;justify-content:safe space-around;gap:2px}.lecturer-workspace .campus-nav a{flex-shrink:0}.lecturer-workspace main{padding-bottom:110px}.service-head{padding:18px}.service-head nav a{font-size:12px;padding:8px}}
    </style>
    <main class="campus-width">
        <header class="service-head">
            <a href="{{ url('/academic') }}#services">← {{ __('lecturer_home.services') }}</a>
            <h1>{{ $this->getTitle() }}</h1>
            <nav aria-label="{{ __('lecturer_home.services') }}">
                @foreach (['tasks', 'advising', 'consult', 'thesis'] as $key)
                    @isset($links[$key])
                        <a href="{{ $links[$key]['url'] }}" @if (get_class($this) === $links[$key]['page']) aria-current="page" @endif>
                            <x-dynamic-component :component="$links[$key]['icon']" />{{ __('lecturer_home.'.$key) }}
                        </a>
                    @endisset
                @endforeach
            </nav>
        </header>
        @if ($this instanceof \App\Filament\Academic\Pages\AcademicAdvisoryPage)
            @include('filament.academic.pages.lecturer-advising')
        @elseif ($this instanceof \App\Filament\Academic\Pages\LecturerConsultations)
            @include('filament.academic.pages.lecturer-consultations')
        @else
            @if ($this instanceof \App\Filament\Academic\Pages\GradeAssignments)
                @include('filament.academic.pages.lecturer-tasks')
            @endif
            {{ $this->table }}
        @endif
    </main>
    <x-filament-actions::modals />
</div>
