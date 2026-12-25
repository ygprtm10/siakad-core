<!-- Bulk Attendance & Meeting Session (BAP) Custom Page on /academic -->
<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <!-- Class Selector & Existing Sessions Strip -->
        <x-filament::section
            :heading="__('academic.lecturer_portal.attendance.select_class_heading')"
            icon="heroicon-o-calendar-days"
            icon-color="primary"
        >
            <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: end; justify-content: space-between;">
                <div style="flex: 1; min-width: 16rem;">
                    <label for="attendance-class-select" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.course_classes.label') }}
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select
                            id="attendance-class-select"
                            wire:model.live="selectedClassId"
                        >
                            @foreach ($this->classOptions as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <x-filament::button
                    wire:click="prepareNewMeeting"
                    color="primary"
                    size="sm"
                    icon="heroicon-o-plus-circle"
                >
                    {{ __('academic.lecturer_portal.attendance.new_meeting_button') }}
                </x-filament::button>
            </div>

            @if ($this->meetings !== [])
                <div style="margin-top: 1rem; display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    @foreach ($this->meetings as $meeting)
                        <button
                            type="button"
                            wire:click="selectMeeting({{ $meeting['id'] }})"
                            style="border-radius: 0.65rem; padding: 0.5rem 0.75rem; text-align: left; font-size: 0.8rem; cursor: pointer; border: 1.5px solid {{ $meeting['is_selected'] ? 'var(--primary-600)' : 'rgba(148, 163, 184, 0.35)' }}; background: {{ $meeting['is_selected'] ? 'rgba(59, 130, 246, 0.08)' : 'transparent' }};"
                        >
                            <div style="font-weight: 700;">#{{ $meeting['number'] }} &middot; {{ $meeting['date_label'] }}</div>
                            <div style="opacity: 0.75;">{{ \Illuminate\Support\Str::limit($meeting['topic'], 32) }} ({{ $meeting['present_summary'] }})</div>
                        </button>
                    @endforeach
                </div>
            @endif
        </x-filament::section>

        <!-- BAP Session Form & Bulk Attendance Matrix -->
        <x-filament::section
            :heading="$selectedMeetingId ? __('academic.lecturer_portal.attendance.edit_meeting_heading') : __('academic.lecturer_portal.attendance.create_meeting_heading')"
            icon="heroicon-o-check-badge"
        >
            <x-slot name="afterHeader">
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    <x-filament::button
                        wire:click="markAllPresent"
                        color="success"
                        outlined
                        size="sm"
                        icon="heroicon-o-check-circle"
                    >
                        {{ __('academic.lecturer_portal.attendance.mark_all_present') }}
                    </x-filament::button>
                    <x-filament::button
                        wire:click="saveMeetingAndAttendance"
                        color="primary"
                        size="sm"
                        icon="heroicon-o-cloud-arrow-up"
                    >
                        {{ __('academic.lecturer_portal.attendance.save_bap_button') }}
                    </x-filament::button>
                </div>
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <label for="bap-date" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.attendance.fields.meeting_date') }}
                    </label>
                    <x-filament::input.wrapper :valid="! $errors->has('meetingDate')">
                        <x-filament::input
                            id="bap-date"
                            type="date"
                            wire:model="meetingDate"
                        />
                    </x-filament::input.wrapper>
                    @error('meetingDate')
                        <div style="margin-top: 0.25rem; font-size: 0.75rem; color: var(--danger-600);">{{ $message }}</div>
                    @enderror
                </div>

                <div style="grid-column: span 2;">
                    <label for="bap-topic" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.attendance.fields.topic') }}
                    </label>
                    <x-filament::input.wrapper :valid="! $errors->has('topic')">
                        <x-filament::input
                            id="bap-topic"
                            type="text"
                            wire:model="topic"
                            :placeholder="__('academic.lecturer_portal.attendance.topic_placeholder')"
                        />
                    </x-filament::input.wrapper>
                    @error('topic')
                        <div style="margin-top: 0.25rem; font-size: 0.75rem; color: var(--danger-600);">{{ $message }}</div>
                    @enderror
                </div>

                <div style="grid-column: 1 / -1;">
                    <label for="bap-notes" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.attendance.fields.notes') }}
                    </label>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            id="bap-notes"
                            type="text"
                            wire:model="notes"
                        />
                    </x-filament::input.wrapper>
                </div>
            </div>

            @if ($this->studentRows === [])
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ __('academic.lecturer_portal.grading.empty_students') }}
                </p>
            @else
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table siakad-ta-table">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell">{{ __('admission.applicants.fields.nim') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('admission.applicants.fields.full_name') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.attendance.fields.status') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.attendance.fields.present_count') }}</th>
                                        <th class="fi-ta-header-cell">{{ __('academic.attendance.fields.percentage') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->studentRows as $student)
                                        <tr class="fi-ta-row" wire:key="att-student-{{ $student['student_id'] }}">
                                            <td style="font-family: monospace; font-weight: 600;">{{ $student['nim'] }}</td>
                                            <td style="font-weight: 600;">{{ $student['full_name'] }}</td>
                                            <td>
                                                <x-filament::input.wrapper>
                                                    <x-filament::input.select wire:model="attendanceStatuses.{{ $student['student_id'] }}">
                                                        @foreach ($this->statusOptions as $opt)
                                                            <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                                        @endforeach
                                                    </x-filament::input.select>
                                                </x-filament::input.wrapper>
                                            </td>
                                            <td style="font-variant-numeric: tabular-nums;">{{ $student['present_ratio'] }}</td>
                                            <td>
                                                <x-filament::badge :color="$student['is_eligible'] ? 'success' : 'danger'">
                                                    {{ $student['percentage_label'] }}
                                                </x-filament::badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
