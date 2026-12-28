<div class="tools">
    <h2>{{ __('academic.lecturer_portal.grading.grid_heading') }}</h2>
    @foreach ($this->getCachedHeaderActions() as $action)
        {{ $action }}
    @endforeach
</div>
@if ($this->gridRows)
    <details>
        <summary style="cursor:pointer;font-weight:650">{{ __('lecturer_home.excel') }}</summary>
        <p style="margin:12px 0">{{ __('lecturer_home.excel_hint') }}</p>
        <form class="tools" wire:submit="previewGrades">
            <button type="button" wire:click="downloadGrades" wire:loading.attr="disabled">{{ __('lecturer_home.export') }}</button>
            <input type="file" accept=".xlsx" wire:model="workbook" aria-label="{{ __('lecturer_home.excel') }}">
            <button class="primary" wire:loading.attr="disabled">{{ __('lecturer_home.preview') }}</button>
        </form>
    </details>
    @if ($importCount !== null)
        <p role="status">{{ __('lecturer_home.import_count', ['count' => $importCount]) }}</p>
    @endif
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
                                @if ($row['is_locked'])
                                    {{ $gradeRows[$row['item_id']][$key.'_score'] !== '' ? $gradeRows[$row['item_id']][$key.'_score'] : '—' }}
                                @else
                                    <input type="number" min="0" max="100" step="0.01"
                                        aria-label="{{ __('academic.grades.components.'.$key) }} · {{ $row['student_name'] }}"
                                        wire:model.live.debounce.300ms="gradeRows.{{ $row['item_id'] }}.{{ $key }}_score">
                                @endif
                            </td>
                        @endforeach
                        <td>{{ $row['preview_numeric'] }}</td>
                        <td class="{{ $row['preview_passing'] ? 'summary' : '' }}">{{ $row['preview_letter'] }}</td>
                        <td>{{ $row['preview_point'] }}</td>
                        <td>{{ __('academic.lecturer_portal.grading.'.($row['is_locked'] ? 'status_finalized' : 'status_draft')) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if (collect($this->gridRows)->contains('is_locked', false))
        <small>{{ __('lecturer_home.score_hint') }}</small>
        <div class="tools">
            <button class="primary" wire:loading.attr="disabled" wire:click="saveDraftGrades">{{ __('academic.lecturer_portal.grading.save_draft') }}</button>
            <button wire:loading.attr="disabled" wire:confirm="{{ __('lecturer_home.lock_confirm') }}" wire:click="finalizeGrades">
                {{ __('academic.actions.finalize_grades') }}
            </button>
        </div>
    @endif
@else
    <p>{{ __('lecturer_home.no_students') }}</p>
@endif
