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
                    <select
                        id="attendance-class-select"
                        wire:model.live="selectedClassId"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.55rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                        @foreach ($this->classOptions as $option)
                            <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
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
                            style="border-radius: 0.65rem; padding: 0.5rem 0.75rem; text-align: left; font-size: 0.8rem; cursor: pointer; border: 1.5px solid {{ $meeting['is_selected'] ? 'rgb(37, 99, 235)' : 'rgba(148, 163, 184, 0.35)' }}; background: {{ $meeting['is_selected'] ? 'rgba(37, 99, 235, 0.08)' : 'transparent' }};"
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
                    <input
                        id="bap-date"
                        type="date"
                        wire:model="meetingDate"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                    @error('meetingDate')
                        <div style="margin-top: 0.25rem; font-size: 0.75rem; color: rgb(225, 29, 72);">{{ $message }}</div>
                    @enderror
                </div>

                <div style="grid-column: span 2;">
                    <label for="bap-topic" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.attendance.fields.topic') }}
                    </label>
                    <input
                        id="bap-topic"
                        type="text"
                        wire:model="topic"
                        placeholder="{{ __('academic.lecturer_portal.attendance.topic_placeholder') }}"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                    @error('topic')
                        <div style="margin-top: 0.25rem; font-size: 0.75rem; color: rgb(225, 29, 72);">{{ $message }}</div>
                    @enderror
                </div>

                <div style="grid-column: 1 / -1;">
                    <label for="bap-notes" style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.35rem;">
                        {{ __('academic.attendance.fields.notes') }}
                    </label>
                    <input
                        id="bap-notes"
                        type="text"
                        wire:model="notes"
                        style="width: 100%; border-radius: 0.5rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.5rem 0.75rem; font-size: 0.875rem; background: transparent;"
                    >
                </div>
            </div>

            @if ($this->studentRows === [])
                <p style="font-size: 0.875rem; opacity: 0.75;">
                    {{ __('academic.lecturer_portal.grading.empty_students') }}
                </p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); text-align: left;">
                                <th style="padding: 0.65rem 0.5rem;">{{ __('admission.applicants.fields.nim') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('admission.applicants.fields.full_name') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.attendance.fields.status') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.attendance.fields.present_count') }}</th>
                                <th style="padding: 0.65rem 0.5rem;">{{ __('academic.attendance.fields.percentage') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->studentRows as $student)
                                <tr wire:key="att-student-{{ $student['student_id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.2);">
                                    <td style="padding: 0.6rem 0.5rem; font-family: monospace; font-weight: 600;">{{ $student['nim'] }}</td>
                                    <td style="padding: 0.6rem 0.5rem; font-weight: 600;">{{ $student['full_name'] }}</td>
                                    <td style="padding: 0.5rem;">
                                        <select
                                            wire:model="attendanceStatuses.{{ $student['student_id'] }}"
                                            style="border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.45); padding: 0.35rem 0.6rem; font-size: 0.85rem; background: transparent;"
                                        >
                                            @foreach ($this->statusOptions as $opt)
                                                <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td style="padding: 0.6rem 0.5rem;">{{ $student['present_ratio'] }}</td>
                                    <td style="padding: 0.6rem 0.5rem;">
                                        <x-filament::badge :color="$student['is_eligible'] ? 'success' : 'danger'">
                                            {{ $student['percentage_label'] }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>

