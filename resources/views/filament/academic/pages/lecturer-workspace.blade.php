<div class="campus lecturer-workspace">
    @include('filament.student.home-styles')
    @php
        $grading = $this instanceof \App\Filament\Academic\Pages\ClassGridGradingPage;
        $class = $this->selectedClass;
        $query = $class ? ['class' => $class->id] : [];
        $links = [
            'attendance' => ['url' => \App\Filament\Academic\Pages\BulkAttendanceBapPage::getUrl($query, panel: 'academic'), 'icon' => 'heroicon-o-clipboard-document-check'],
            'grades' => ['url' => \App\Filament\Academic\Pages\ClassGridGradingPage::getUrl($query, panel: 'academic'), 'icon' => 'heroicon-o-chart-bar'],
        ];
    @endphp
    @include('filament.academic.pages.lecturer-header', ['inClasses' => false, 'active' => $grading ? 'grades' : 'attendance'])
    <style>
        .lecturer-workspace main{display:grid;gap:20px;min-width:0;grid-template-columns:minmax(0,1fr)}
        .lecturer-workspace .tools{display:flex;align-items:center;flex-wrap:wrap;gap:12px;justify-content:space-between}
        .lecturer-workspace .banner{padding:24px;border-radius:20px;background:linear-gradient(115deg,#103553,#12596a 62%,#197671);color:white}
        .banner h1{font-size:clamp(21px,3vw,30px);font-weight:750;margin:5px 0}
        .lecturer-workspace .sheet{display:grid;gap:18px;min-width:0;grid-template-columns:minmax(0,1fr)}
        .sheet :is(input,select,textarea),.sheet button,.tools .picker{border:1px solid var(--line);background:var(--paper);color:var(--ink);padding:10px 12px;border-radius:10px;max-width:100%}
        .tools .picker{width:min(100%,460px)}
        .sheet label{display:grid;gap:6px;font-weight:600;min-width:0}
        .sheet button{cursor:pointer;font-weight:600}
        .sheet button:is(:hover,[aria-pressed=true]){border-color:var(--accent);color:var(--accent)}
        .sheet button.primary{background:#007467;color:white}
        .sheet button:disabled{opacity:.55;cursor:wait}
        .sheet .strip{display:flex;gap:10px;overflow-x:auto;padding:4px}
        .sheet .strip button{flex:none;text-align:left}
        .sheet small{display:block;font-weight:400;color:var(--muted)}
        .sheet .matrix{overflow:auto;max-height:62vh}
        .matrix table{width:100%;text-align:left;font-variant-numeric:tabular-nums;border-collapse:separate;border-spacing:0}
        .matrix :is(th,td){padding:12px 9px;border-bottom:1px solid var(--line);vertical-align:middle}
        .matrix thead th{position:sticky;top:0;background:var(--bg);font-size:13px;z-index:2}
        .matrix tbody th{position:sticky;left:0;background:var(--paper);min-width:145px;max-width:220px}
        .matrix input{width:84px}
        .matrix select{min-width:125px}
        .matrix tr:hover td{background:var(--bg)}
        .sheet .summary{color:var(--accent);font-weight:700}
        .sheet .error{color:var(--danger-600)}
        @media(max-width:760px){.lecturer-workspace .campus-nav{overflow-x:auto;justify-content:safe space-around;gap:2px}.lecturer-workspace .campus-nav a{flex-shrink:0}.lecturer-workspace main{padding-bottom:110px}.matrix tbody th{min-width:112px}}
    </style>
    <main class="campus-width">
        <div class="tools banner">
            <div>
                <a href="{{ url('/academic') }}?classes=1">← {{ __('lecturer_home.list') }}</a>
                <h1>{{ $this->getTitle() }}</h1>
                @if ($class)
                    <p>{{ $class->academicPeriod?->name }} · {{ $class->schedule_label }} · {{ $class->room?->name ?? '—' }}</p>
                @endif
            </div>
            <select class="picker" aria-label="{{ __('academic.course_classes.label') }}" wire:model.live="selectedClassId">
                <option value="" disabled>{{ __('academic.course_classes.label') }}</option>
                @foreach ($this->classOptions as $option)
                    <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                @endforeach
            </select>
        </div>
        @if ($class)
            <section class="campus-card sheet" wire:key="sheet-{{ $class->id }}">
                @if ($errors->any())
                    <div role="alert" class="error">{{ $errors->first() }}</div>
                @endif
                @include($grading ? 'filament.academic.pages.lecturer-grades' : 'filament.academic.pages.lecturer-attendance')
            </section>
        @else
            <p class="campus-card">{{ $this->classOptions ? __('academic.course_classes.label') : __('lecturer_home.no_classes') }}</p>
        @endif
    </main>
    <x-filament-actions::modals />
</div>
