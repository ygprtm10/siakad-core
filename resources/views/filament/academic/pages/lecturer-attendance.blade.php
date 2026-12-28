<div class="tools">
    <h2>{{ __('academic.lecturer_portal.attendance.'.($selectedMeetingId ? 'edit_meeting_heading' : 'create_meeting_heading')) }}</h2>
    <button wire:click="prepareNewMeeting" wire:loading.attr="disabled">+ {{ __('academic.lecturer_portal.attendance.new_meeting_button') }}</button>
</div>
@if ($this->meetings)
    <div class="strip">
        @foreach ($this->meetings as $meeting)
            <button wire:key="meeting-{{ $meeting['id'] }}" wire:click="selectMeeting({{ $meeting['id'] }})"
                    aria-pressed="{{ $meeting['is_selected'] ? 'true' : 'false' }}">
                #{{ $meeting['number'] }} · {{ $meeting['date_label'] }}
                <small>{{ Str::limit($meeting['topic'], 32) }} · {{ $meeting['present_summary'] }}</small>
            </button>
        @endforeach
    </div>
@endif
<label>{{ __('academic.attendance.fields.meeting_date') }}
    <input type="date" wire:model="meetingDate" required>
</label>
<label>{{ __('academic.attendance.fields.topic') }}
    <input wire:model="topic" maxlength="255" placeholder="{{ __('academic.lecturer_portal.attendance.topic_placeholder') }}" required>
</label>
<label>{{ __('academic.attendance.fields.notes') }}
    <textarea rows="2" maxlength="1000" wire:model="notes"></textarea>
</label>
<div class="tools">
    <h2>{{ __('lecturer_home.students') }} ({{ count($this->studentRows) }})</h2>
    @if ($this->studentRows)
        <button wire:click="markAllPresent">{{ __('academic.lecturer_portal.attendance.mark_all_present') }}</button>
    @endif
</div>
@if ($this->studentRows)
    <style>
        @media(max-width:600px){
            .attendance-list table,.attendance-list tbody{display:block}
            .attendance-list thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
            .attendance-list tr{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:12px 0;border-top:1px solid var(--line)}
            .matrix.attendance-list tr :is(th,td){position:static;padding:0;border:0;max-width:none;min-width:0}
            .attendance-list th,.attendance-list td:first-of-type{grid-column:1/-1}
            .attendance-list select{width:100%;min-height:44px}
            .attendance-list td:last-child{text-align:right}
        }
    </style>
    <div class="matrix attendance-list">
        <table>
            <thead><tr>
                <th>{{ __('admission.applicants.fields.full_name') }}</th>
                @foreach (['status', 'present_count', 'percentage'] as $field)
                    <th>{{ __('academic.attendance.fields.'.$field) }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach ($this->studentRows as $student)
                    <tr wire:key="att-{{ $selectedMeetingId }}-{{ $student['student_id'] }}">
                        <th scope="row">{{ $student['full_name'] }}<small>{{ $student['nim'] }}</small></th>
                        <td>
                            <select wire:model="attendanceStatuses.{{ $student['student_id'] }}" aria-label="{{ __('academic.attendance.fields.status') }} · {{ $student['full_name'] }}">
                                @foreach ($this->statusOptions as $opt)
                                    <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>{{ $student['present_ratio'] }}</td>
                        <td class="{{ $student['is_eligible'] ? 'summary' : 'error' }}">{{ $student['percentage_label'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p>{{ __('lecturer_home.no_students') }}</p>
@endif
<div class="tools">
    <button class="primary" wire:loading.attr="disabled" wire:click="saveMeetingAndAttendance">{{ __('academic.lecturer_portal.attendance.save_bap_button') }}</button>
</div>
