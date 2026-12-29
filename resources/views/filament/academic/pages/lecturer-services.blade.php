<div class="campus lecturer-workspace">
    @include('filament.student.home-styles')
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
        @media(max-width:760px){.lecturer-workspace main{padding-bottom:110px}.service-head{padding:18px}.service-head nav a{font-size:12px;padding:8px}}
        .lecturer-workspace .fi-ta-actions{flex-wrap:wrap}
        @media(min-width:1001px){
            .lecturer-workspace .fi-ta-table :is(th,td){padding-inline:6px}
            .lecturer-workspace .fi-ta-table .fi-ta-actions{flex-direction:column;align-items:flex-start;gap:6px}
            .lecturer-workspace .fi-ta-table .fi-ta-col{padding-inline:0;white-space:normal;overflow-wrap:anywhere}
            .lecturer-workspace .fi-ta-table .fi-ta-header-cell-label{white-space:normal}
        }
        @media(max-width:1000px){
            .lecturer-workspace .fi-ta-table,
            .lecturer-workspace .fi-ta-table tbody{display:block;width:100%}
            .lecturer-workspace .fi-ta-table thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
            .lecturer-workspace .fi-ta-table .fi-ta-row{display:grid;grid-template-columns:minmax(0,1fr);gap:9px;padding:16px;background:var(--paper)}
            .lecturer-workspace .fi-ta-row .fi-ta-cell{display:block;padding:0;min-width:0}
            .lecturer-workspace .fi-ta-row .fi-ta-cell[data-label]{display:grid;grid-template-columns:36% minmax(0,1fr);align-items:center;gap:8px}
            .lecturer-workspace .fi-ta-cell[data-label]::before{content:attr(data-label);color:var(--muted);font-size:12px}
            .lecturer-workspace .fi-ta-cell .fi-ta-col{padding:0;white-space:normal;overflow-wrap:anywhere}
            .lecturer-workspace .fi-ta-cell .fi-ta-text-item{white-space:normal}
            .lecturer-workspace .fi-ta-cell .fi-ta-actions{justify-content:flex-start;padding:12px 0 0;border-top:1px solid var(--line)}
        }
        @media(max-width:600px){
            .service-head nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
            .service-head nav svg{flex:none}
            .service-tools :is(select,input,.service-button){width:100%;min-height:44px}
            .service-panel .entry .service-tools{align-items:stretch;flex-direction:column}
        }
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
        @elseif ($this instanceof \App\Filament\Academic\Pages\ThesisSupervisionPage)
            @livewire(\App\Livewire\Academic\LecturerThesisWorkspace::class)
        @else
            @if ($this instanceof \App\Filament\Academic\Pages\GradeAssignments)
                @include('filament.academic.pages.lecturer-tasks')
                @livewire(\App\Livewire\Academic\LecturerSubmissionGrader::class, ['classId' => $taskClassId, 'taskId' => $taskId], key('submission-grader-'.($taskClassId ?? 'all').'-'.($taskId ?? 'all')))
            @else
                {{ $this->table }}
            @endif
        @endif
    </main>
    <x-filament-actions::modals />
</div>
