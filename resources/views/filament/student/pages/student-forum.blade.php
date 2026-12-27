<div class="campus">
    @include('filament.student.navigation', ['active' => 'forum'])
    <main class="campus-width portal">
        <section class="campus-card">
            <h2>{{ __('student_home.forum') }}</h2>
            <select style="max-width:100%;background:var(--paper);padding:12px" wire:model.live="lectureId" aria-label="{{ __('lecturer_home.classes') }}">
                <option value="">— {{ __('lecturer_home.classes') }} —</option>
                @foreach ($this->classes as $class)
                    <option value="{{ $class->id }}">{{ $class->academicPeriod?->name }} · {{ $class->course?->name }} · {{ $class->name }}</option>
                @endforeach
            </select>
            @if ($lectureId && $this->classes->find($lectureId))
                @livewire(\App\Livewire\Academic\ClassForum::class, ['lectureId' => $lectureId], key('student-forum-'.$lectureId))
            @endif
        </section>
    </main>
</div>
