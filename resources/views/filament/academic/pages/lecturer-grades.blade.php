@php($prefix = 'academic.lecturer_portal.grading.')
<div class="tools">
    <h2>{{ __($prefix.'grid_heading') }}</h2>
    @foreach ($this->getCachedHeaderActions() as $action)
        {{ $action }}
    @endforeach
</div>
@if ($this->gridRows)
    <div class="matrix">
        <table>
            <thead><tr>
                <th>{{ __('admission.applicants.fields.full_name') }}</th>
                @foreach ($this->effectiveWeights as $key => $weight)
                    <th>{{ __('academic.grades.components.'.$key) }}<small>{{ $weight }}%</small></th>
                @endforeach
                @foreach (['numeric_score', 'grade_letter', 'grade_point', 'is_locked'] as $field)
                    <th>{{ __('academic.grades.fields.'.$field) }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach ($this->gridRows as $row)
                    <tr wire:key="grade-{{ $row['item_id'] }}">
                        <th scope="row">{{ $row['student_name'] }}<small>{{ $row['nim'] }}</small></th>
                        @foreach ($this->effectiveWeights as $key => $weight)
                            <td>
                                <input type="number" min="0" max="100" step="0.01" @disabled($row['is_locked'])
                                    aria-label="{{ __('academic.grades.components.'.$key) }} · {{ $row['student_name'] }}"
                                    wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.{{ $key }}_score">
                            </td>
                        @endforeach
                        <td>{{ $row['preview_numeric'] }}</td>
                        <td class="{{ $row['preview_passing'] ? 'summary' : '' }}">{{ $row['preview_letter'] }}</td>
                        <td>{{ $row['preview_point'] }}</td>
                        <td>{{ __($prefix.($row['is_locked'] ? 'status_finalized' : 'status_draft')) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if (collect($this->gridRows)->contains('is_locked', false))
        <small>{{ __('lecturer_home.score_hint') }}</small>
        <div class="tools">
            <button class="primary" wire:loading.attr="disabled" wire:click="saveDraftGrades">{{ __($prefix.'save_draft') }}</button>
            <button wire:loading.attr="disabled" wire:confirm="{{ __('lecturer_home.lock_confirm') }}" wire:click="finalizeGrades">
                {{ __('academic.actions.finalize_grades') }}
            </button>
        </div>
    @endif
@else
    <p>{{ __('lecturer_home.no_students') }}</p>
@endif
