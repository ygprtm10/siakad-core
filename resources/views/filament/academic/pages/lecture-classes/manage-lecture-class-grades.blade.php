<!-- Logic-free Grading Matrix Page for Kelas Kuliah > Nilai Perkuliahan -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->viewData['summary'] ?? [],
            'showParticipantsRatio' => false,
        ])

        <!-- Locked / Published Notice Callouts -->
        @if ($this->viewData['summary']['is_grade_locked'] ?? false)
            <x-filament::section compact style="background: rgba(245, 158, 11, 0.08); border-color: rgba(245, 158, 11, 0.32); min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: flex; align-items: flex-start; gap: 0.65rem; font-size: 0.875rem; min-width: 0;">
                    <x-filament::icon
                        icon="heroicon-o-lock-closed"
                        style="width: 1.2rem; height: 1.2rem; color: #D97706; flex-shrink: 0; margin-top: 0.1rem;"
                    />
                    <span style="min-width: 0; white-space: normal; overflow-wrap: break-word;">{{ __('academic.class_data.class_grades.locked_banner') }}</span>
                </div>
            </x-filament::section>
        @endif

        @if ($this->viewData['summary']['is_grade_published'] ?? false)
            <x-filament::section compact style="background: rgba(14, 165, 233, 0.08); border-color: rgba(14, 165, 233, 0.32); min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: flex; align-items: flex-start; gap: 0.65rem; font-size: 0.875rem; min-width: 0;">
                    <x-filament::icon
                        icon="heroicon-o-eye"
                        style="width: 1.2rem; height: 1.2rem; color: #0284C7; flex-shrink: 0; margin-top: 0.1rem;"
                    />
                    <span style="min-width: 0; white-space: normal; overflow-wrap: break-word;">{{ __('academic.class_data.class_grades.published_banner') }}</span>
                </div>
            </x-filament::section>
        @endif

        <!-- Action Bar Above Grading Matrix -->
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                @if (! $this->isEditing)
                    {{ $this->startEditingAction }}
                    {{ $this->toggleGradeLockAction }}
                    {{ $this->gradeHistoryAction }}
                    {{ $this->gradeCompositionAction }}
                @else
                    {{ $this->saveGradesAction }}
                    {{ $this->cancelEditingAction }}
                @endif
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                @if ($this->viewData['summary']['is_grade_published'] ?? false)
                    <x-filament::badge color="info" icon="heroicon-m-eye">
                        {{ __('academic.class_data.lecture_classes.grade_publish_status.published') }}
                    </x-filament::badge>
                @else
                    <x-filament::badge color="gray" icon="heroicon-m-eye-slash">
                        {{ __('academic.class_data.lecture_classes.grade_publish_status.hidden') }}
                    </x-filament::badge>
                @endif

                @if ($this->viewData['summary']['is_grade_locked'] ?? false)
                    <x-filament::badge color="success" icon="heroicon-m-lock-closed">
                        {{ __('academic.class_data.lecture_classes.grade_lock_status.locked') }}
                    </x-filament::badge>
                @else
                    <x-filament::badge color="danger" icon="heroicon-m-lock-open">
                        {{ __('academic.class_data.lecture_classes.grade_lock_status.unlocked') }}
                    </x-filament::badge>
                @endif
            </div>
        </div>

        <!-- Grading Matrix Table -->
        <x-filament::section compact>
            @if (empty($this->viewData['rows']))
                <div style="padding: 2.5rem 1rem; text-align: center;">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 3rem; height: 3rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.14); margin-bottom: 0.75rem;">
                        <x-filament::icon icon="heroicon-o-users" style="width: 1.5rem; height: 1.5rem; opacity: 0.7;" />
                    </div>
                    <p style="margin: 0; font-size: 0.9375rem; font-weight: 600;">
                        {{ __('academic.class_data.class_grades.empty.heading') }}
                    </p>
                    <p style="margin: 0.35rem 0 0 0; font-size: 0.875rem; opacity: 0.72;">
                        {{ __('academic.class_data.class_grades.empty.description') }}
                    </p>
                </div>
            @else
                <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 3rem; text-align: center; padding: 0.65rem 0.6rem; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.columns.no') }}
                                </th>
                                <th class="fi-ta-header-cell" style="min-width: 7.5rem; text-align: left; padding: 0.65rem 0.6rem; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.columns.nim') }}
                                </th>
                                <th class="fi-ta-header-cell" style="min-width: 12rem; text-align: left; padding: 0.65rem 0.6rem; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.columns.name') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 5.5rem; text-align: center; padding: 0.65rem 0.6rem; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.columns.attendance') }}
                                </th>
                                @foreach ($this->viewData['components'] ?? [] as $evalComponent)
                                    <th class="fi-ta-header-cell" style="min-width: 7.5rem; text-align: center; padding: 0.65rem 0.6rem; font-weight: 600;">
                                        {{ $evalComponent['header_label'] }}
                                    </th>
                                @endforeach
                                <th class="fi-ta-header-cell" style="width: 5.5rem; text-align: center; padding: 0.65rem 0.6rem; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.columns.final_score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.6rem; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.columns.grade') }}
                                </th>
                                <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.6rem; font-weight: 600; white-space: nowrap;">
                                    {{ __('academic.class_data.class_grades.columns.passed') }}
                                </th>
                                <th class="fi-ta-header-cell" style="min-width: 14rem; text-align: left; padding: 0.65rem 0.6rem; font-weight: 600;">
                                    {{ __('academic.class_data.class_grades.columns.notes') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->viewData['rows'] as $row)
                                <tr class="fi-ta-row" wire:key="grade-matrix-row-{{ $row['enrollment_id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                    <td style="text-align: center; padding: 0.6rem; font-variant-numeric: tabular-nums;">
                                        {{ $row['no'] }}
                                    </td>
                                    <td style="padding: 0.6rem; font-family: monospace; font-weight: 600; white-space: nowrap;">
                                        {{ $row['nim'] }}
                                    </td>
                                    <td style="padding: 0.6rem; font-weight: 500;">
                                        {{ $row['name'] }}
                                    </td>
                                    <td style="text-align: center; padding: 0.6rem; white-space: nowrap;">
                                        <x-filament::badge color="gray" size="sm">
                                            {{ $row['attendance_pct_formatted'] }}
                                        </x-filament::badge>
                                    </td>
                                    @foreach ($this->viewData['components'] ?? [] as $evalComponent)
                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-variant-numeric: tabular-nums;">
                                            @if ($this->isEditing)
                                                <div style="width: 5.5rem; margin: 0 auto;">
                                                    <x-filament::input.wrapper>
                                                        <x-filament::input
                                                            type="number"
                                                            min="0"
                                                            max="100"
                                                            step="0.01"
                                                            wire:model="scoreMatrix.{{ $row['enrollment_id'] }}.{{ $evalComponent['id'] }}"
                                                            style="text-align: center;"
                                                        />
                                                    </x-filament::input.wrapper>
                                                </div>
                                            @else
                                                <span>{{ $row['scores_by_component'][$evalComponent['id']]['display'] ?? '' }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td style="text-align: center; padding: 0.6rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        {{ $row['final_score_formatted'] }}
                                    </td>
                                    <td style="text-align: center; padding: 0.6rem; white-space: nowrap;">
                                        @if ($row['grade_letter'] !== '')
                                            <x-filament::badge :color="$row['is_default_grade'] ? 'warning' : 'info'" size="sm">
                                                {{ $row['grade_letter'] }}
                                            </x-filament::badge>
                                        @endif
                                    </td>
                                    <td style="text-align: center; padding: 0.6rem; white-space: nowrap;">
                                        @if ($row['is_passed'] === true)
                                            <span style="display: inline-flex; justify-content: center; align-items: center;">
                                                <x-filament::icon icon="heroicon-m-check-circle" style="width: 1.25rem; height: 1.25rem; color: #16A34A;" />
                                            </span>
                                        @elseif ($row['is_passed'] === false)
                                            <span style="display: inline-flex; justify-content: center; align-items: center;">
                                                <x-filament::icon icon="heroicon-m-x-circle" style="width: 1.25rem; height: 1.25rem; color: #DC2626;" />
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.6rem; font-size: 0.8125rem; line-height: 1.45;">
                                        <div style="display: grid; gap: 0.25rem;">
                                            @if ($this->viewData['summary']['is_grade_locked'] ?? false)
                                                <div style="display: flex; align-items: flex-start; gap: 0.35rem; opacity: 0.85;">
                                                    <span style="font-weight: 700;">&bull;</span>
                                                    <span>{{ __('academic.class_data.class_grades.notes.krs_grade_locked') }}</span>
                                                </div>
                                            @endif
                                            @if ($row['is_krs_edited'] ?? false)
                                                <div style="display: flex; align-items: flex-start; gap: 0.35rem; color: #B45309;">
                                                    <span style="font-weight: 700;">&bull;</span>
                                                    <span>{{ __('academic.class_data.class_grades.notes.krs_edited') }}</span>
                                                </div>
                                            @endif
                                            @if ($row['missing_components_note'])
                                                <div style="display: flex; align-items: flex-start; gap: 0.35rem; opacity: 0.85;">
                                                    <span style="font-weight: 700;">&bull;</span>
                                                    <span>{{ $row['missing_components_note'] }}</span>
                                                </div>
                                            @endif
                                            @if ($row['is_default_grade'])
                                                <div style="display: flex; align-items: flex-start; gap: 0.35rem; color: #B45309;">
                                                    <span style="font-weight: 700;">&bull;</span>
                                                    <span>{{ __('academic.class_data.class_grades.notes.default_grade_applied') }}</span>
                                                </div>
                                            @endif
                                            @if ($row['custom_notes'])
                                                <div style="display: flex; align-items: flex-start; gap: 0.35rem; opacity: 0.85;">
                                                    <span style="font-weight: 700;">&bull;</span>
                                                    <span>{{ $row['custom_notes'] }}</span>
                                                </div>
                                            @endif
                                        </div>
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
