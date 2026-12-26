<div class="campus">
    @include('filament.student.navigation', ['active' => 'schedule'])
    @include('filament.student.schedule-styles')
    <main class="campus-width">
        <section class="campus-hero week-hero">
            <div>
                <span class="campus-period"><x-heroicon-o-calendar-days />{{ __('student_home.week') }}</span>
                <h1>{{ $this->getTitle() }}</h1>
            </div>
            @if ($this->examCard)
                <a href="{{ $this->examCard }}" target="_blank" rel="noopener">
                    <x-heroicon-o-arrow-down-tray />{{ __('academic.actions.print_exam_card_pdf') }}
                </a>
            @endif
        </section>
        <div class="week-body" wire:key="period-{{ $periodId }}" x-data="{ day: 0 }">
            <div class="week-controls">
                <select aria-label="{{ __('academic.fields.academic_period') }}" wire:model.live.number="periodId">
                    @foreach ($this->periods as $period)
                        <option value="{{ $period->id }}">{{ $period->name }}</option>
                    @endforeach
                </select>
                @if ($this->schedule->isNotEmpty())
                    <div class="week-days">
                        <button type="button" x-on:click="day = 0" x-bind:aria-pressed="day === 0">{{ __('student_home.days') }}</button>
                        @foreach ($this->schedule as $day => $classes)
                            <button type="button" x-on:click="day = {{ $day }}" x-bind:aria-pressed="day === {{ $day }}">
                                {{ $day === 8 ? __('student_home.unset') : __('academic.days.'.$day) }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div wire:loading.class="opacity-50" wire:target="periodId">
                @forelse ($this->schedule as $day => $classes)
                    <section x-show="day === 0 || day === {{ $day }}" wire:key="weekday-{{ $day }}">
                        <h2>{{ $day === 8 ? __('student_home.unset') : __('academic.days.'.$day) }}</h2>
                        @foreach ($classes as $row)
                            <article class="campus-card week-class" wire:key="class-{{ $row['id'] }}">
                                <div class="week-summary">
                                    <div class="week-time">
                                        <b>{{ $row['time'] }}</b>
                                        <small>{{ __('student_home.room') }} · {{ $row['room'] ?: '—' }}</small>
                                    </div>
                                    <div>
                                        <small>{{ $row['code'] }} · {{ __('student_home.class') }} {{ $row['name'] }}</small>
                                        <h3>{{ $row['course'] }}</h3>
                                        <p>{{ $row['lecturers'] }}</p>
                                    </div>
                                    @if ($row['summary']['total_meetings'])
                                        <div class="week-percent">
                                            <b>{{ number_format($row['summary']['attendance_percentage'], 2) }}%</b>
                                            <small>{{ __('student_home.present') }} · {{ $row['summary']['present_count'] }}/{{ $row['summary']['total_meetings'] }}</small>
                                            <progress aria-label="{{ __('academic.attendance.fields.percentage') }}" value="{{ $row['summary']['attendance_percentage'] }}" max="100"></progress>
                                        </div>
                                    @else
                                        <p>{{ __('student_home.none') }}</p>
                                    @endif
                                </div>
                                @if ($row['meetings']->isNotEmpty())
                                    <details>
                                        <summary>
                                            {{ __('student_home.history') }}
                                            <span @class(['week-badge', 'below' => ! $row['summary']['is_exam_eligible']])>
                                                {{ $row['summary']['is_exam_eligible'] ? __('academic.attendance.eligible') : __('academic.attendance.ineligible') }}
                                            </span>
                                        </summary>
                                        <p>{{ __('student_home.minimum') }} · {{ $row['summary']['min_required_percentage'] }}%</p>
                                        @foreach ($row['meetings'] as $meeting)
                                            <div class="week-meeting">
                                                <time>{{ $meeting->meeting_date?->translatedFormat('d M Y') }}</time>
                                                <span>{{ $meeting->topic }}</span>
                                                <b>{{ $meeting->attendances->first()?->status?->getLabel() ?? __('student_home.missing') }}</b>
                                            </div>
                                        @endforeach
                                    </details>
                                @endif
                            </article>
                        @endforeach
                    </section>
                @empty
                    <p class="campus-card">{{ __('student_home.empty_plan') }}</p>
                @endforelse
            </div>
        </div>
    </main>
    <x-filament-actions::modals />
</div>
