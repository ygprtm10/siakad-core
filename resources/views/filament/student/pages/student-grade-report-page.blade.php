<!-- Student Portal KHS & Inline EDOM Custom Page (/student) -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Period Selector, IPS/IPK Summary, and PDF Download Actions -->
        <x-filament::section
            :heading="__('academic.student_portal.khs.period_section')"
            icon="heroicon-o-document-chart-bar"
            icon-color="primary"
        >
            <x-slot name="afterHeader">
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    @if ($this->gradeSummary['khs_pdf_url'])
                        <x-filament::button
                            tag="a"
                            :href="$this->gradeSummary['khs_pdf_url']"
                            target="_blank"
                            color="primary"
                            size="sm"
                            icon="heroicon-o-printer"
                        >
                            {{ __('academic.actions.print_khs_pdf') }}
                        </x-filament::button>
                    @endif

                    @if ($this->gradeSummary['transcript_pdf_url'])
                        <x-filament::button
                            tag="a"
                            :href="$this->gradeSummary['transcript_pdf_url']"
                            target="_blank"
                            color="gray"
                            outlined
                            size="sm"
                            icon="heroicon-o-academic-cap"
                        >
                            {{ __('academic.actions.print_transcript_pdf') }}
                        </x-filament::button>
                    @endif
                </div>
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem; align-items: end;">
                <div>
                    <label for="khs-period-select" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.fields.academic_period') }}
                    </label>
                    <select
                        id="khs-period-select"
                        wire:model.live="selectedPeriodId"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        @foreach ($this->periodOptions as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('academic.student_portal.khs.edom_gate_status') }}</div>
                    <div style="margin-top: 0.35rem;">
                        <x-filament::badge :color="$this->gradeSummary['is_unlocked'] ? 'success' : 'warning'">
                            @if ($this->gradeSummary['is_unlocked'])
                                {{ __('academic.student_portal.khs.unlocked') }}
                            @else
                                {{ __('academic.student_portal.khs.locked_badge', ['completed' => $this->gradeSummary['completed_classes'], 'total' => $this->gradeSummary['total_classes']]) }}
                            @endif
                        </x-filament::badge>
                    </div>
                </div>

                <div>
                    <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('academic.student_activities.fields.semester_gpa') }}</div>
                    <div style="margin-top: 0.2rem; font-size: 1.35rem; font-weight: 800;">{{ $this->gradeSummary['semester_gpa'] }}</div>
                </div>

                <div>
                    <div style="font-size: 0.75rem; opacity: 0.7;">{{ __('academic.student_activities.fields.cumulative_gpa') }}</div>
                    <div style="margin-top: 0.2rem; font-size: 1.35rem; font-weight: 800;">{{ $this->gradeSummary['cumulative_gpa'] }}</div>
                </div>
            </div>
        </x-filament::section>

        <!-- Inline Likert 1-5 EDOM Gate Section when KHS is locked -->
        @if (! $this->gradeSummary['is_unlocked'])
            <x-filament::section
                :heading="__('academic.student_portal.khs.locked_heading')"
                :description="__('academic.errors.khs_locked_pending_edom', ['pending' => $this->gradeSummary['pending_count'], 'total' => $this->gradeSummary['total_classes']])"
                icon="heroicon-o-star"
                icon-color="warning"
            >
                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    @foreach ($this->pendingEdomCards as $card)
                        <div
                            wire:key="inline-edom-{{ $card['class_id'] }}"
                            style="border-radius: 0.875rem; border: 1px solid rgba(148, 163, 184, 0.35); padding: 1rem 1.25rem;"
                        >
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.85rem;">
                                <div>
                                    <div style="font-weight: 700; font-size: 0.95rem;">
                                        {{ $card['course_code'] }} — {{ $card['course_name'] }} ({{ $card['class_name'] }})
                                    </div>
                                    <div style="font-size: 0.8rem; opacity: 0.75;">
                                        {{ __('academic.lecturers.label') }}: {{ $card['lecturer_name'] }}
                                    </div>
                                </div>
                                <x-filament::badge color="warning" size="sm">
                                    {{ __('academic.edom.status_pending') }}
                                </x-filament::badge>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                                @foreach ($this->evaluationQuestions as $question)
                                    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                                        <div style="font-size: 0.85rem; font-weight: 600;">
                                            {{ $question['order'] }}. {{ $question['text'] }}
                                        </div>
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; font-size: 0.8rem;">
                                            @foreach ($this->likertOptions as $likert)
                                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                                    <input
                                                        type="radio"
                                                        name="edom_{{ $card['class_id'] }}_{{ $question['id'] }}"
                                                        value="{{ $likert['value'] }}"
                                                        wire:model="edomAnswers.{{ $card['class_id'] }}.{{ $question['id'] }}"
                                                    >
                                                    <span>{{ $likert['label'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach

                                <div>
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">
                                        {{ __('academic.edom.fields.comment') }}
                                    </label>
                                    <textarea
                                        rows="2"
                                        wire:model="edomComments.{{ $card['class_id'] }}"
                                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.45rem 0.65rem; font-size: 0.85rem; background: transparent;"
                                    ></textarea>
                                </div>

                                <div>
                                    <x-filament::button
                                        wire:click="submitInlineEdom({{ $card['class_id'] }})"
                                        color="primary"
                                        size="sm"
                                        icon="heroicon-o-check"
                                    >
                                        {{ __('academic.actions.fill_edom') }}
                                    </x-filament::button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @else
            <!-- Unlocked KHS Grade Table -->
            <x-filament::section
                :heading="__('academic.student_portal.khs.title')"
                icon="heroicon-o-academic-cap"
            >
                @if ($this->gradeRows === [])
                    <p style="font-size: 0.875rem; opacity: 0.75;">
                        {{ __('academic.student_portal.khs.empty_description') }}
                    </p>
                @else
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                    <th style="padding: 0.6rem 0.5rem;">{{ __('academic.courses.fields.code') }}</th>
                                    <th style="padding: 0.6rem 0.5rem;">{{ __('academic.courses.fields.name') }}</th>
                                    <th style="padding: 0.6rem 0.5rem;">{{ __('academic.course_classes.fields.name') }}</th>
                                    <th style="padding: 0.6rem 0.5rem;">SKS</th>
                                    <th style="padding: 0.6rem 0.5rem;">{{ __('academic.grades.fields.numeric_score') }}</th>
                                    <th style="padding: 0.6rem 0.5rem;">{{ __('academic.grades.fields.grade_letter') }}</th>
                                    <th style="padding: 0.6rem 0.5rem;">{{ __('academic.grades.fields.grade_point') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->gradeRows as $row)
                                    <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                        <td style="padding: 0.6rem 0.5rem; font-family: monospace; font-weight: 600;">{{ $row['course_code'] }}</td>
                                        <td style="padding: 0.6rem 0.5rem; font-weight: 600;">{{ $row['course_name'] }}</td>
                                        <td style="padding: 0.6rem 0.5rem;">{{ $row['class_name'] }}</td>
                                        <td style="padding: 0.6rem 0.5rem;">{{ $row['credits'] }}</td>
                                        <td style="padding: 0.6rem 0.5rem;">{{ $row['numeric_score'] }}</td>
                                        <td style="padding: 0.6rem 0.5rem;">
                                            <x-filament::badge :color="$row['grade_letter'] === '-' ? 'gray' : ($row['is_passing'] ? 'success' : 'danger')">
                                                {{ $row['grade_letter'] }}
                                            </x-filament::badge>
                                        </td>
                                        <td style="padding: 0.6rem 0.5rem;">{{ $row['grade_point'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

