<!-- Logic-free Teaching Lecturers sub-navigation page for Kelas Kuliah > Dosen Pengajar -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->viewData['summary'] ?? [],
            'showParticipantsRatio' => false,
        ])

        <!-- Warning / Info Banner -->
        @if ($this->viewData['has_running_or_completed_sessions'] ?? false)
            <x-filament::section compact style="background: rgba(245, 158, 11, 0.10); border-color: rgba(245, 158, 11, 0.35); min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: flex; align-items: flex-start; gap: 0.65rem; font-size: 0.875rem; min-width: 0;">
                    <x-filament::icon
                        icon="heroicon-o-exclamation-triangle"
                        style="width: 1.25rem; height: 1.25rem; color: #D97706; flex-shrink: 0; margin-top: 0.1rem;"
                    />
                    <span style="min-width: 0; white-space: normal; overflow-wrap: break-word;">{!! __('academic.class_data.class_lecturers.warning_sessions_started') !!}</span>
                </div>
            </x-filament::section>
        @else
            <x-filament::section compact style="background: rgba(14, 165, 233, 0.06); border-color: rgba(14, 165, 233, 0.25); min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: flex; align-items: flex-start; gap: 0.65rem; font-size: 0.875rem; min-width: 0;">
                    <x-filament::icon
                        icon="heroicon-o-information-circle"
                        style="width: 1.2rem; height: 1.2rem; color: #0284C7; flex-shrink: 0; margin-top: 0.1rem;"
                    />
                    <span style="min-width: 0; white-space: normal; overflow-wrap: break-word;">{{ __('academic.class_data.class_lecturers.info_no_sessions_started') }}</span>
                </div>
            </x-filament::section>
        @endif

        @if ($this->isEditing)
            <!-- Edit Mode Form -->
            <x-filament::section compact>
                <form wire:submit="saveLecturers">
                    {{ $this->form }}
                </form>
            </x-filament::section>
        @else
            <!-- View Mode 7-Column Table -->
            <x-filament::section compact>
                @if (empty($this->viewData['rows']))
                    <div style="padding: 2.5rem 1rem; text-align: center;">
                        <div style="display: inline-flex; align-items: center; justify-content: center; width: 3rem; height: 3rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.14); margin-bottom: 0.75rem;">
                            <x-filament::icon icon="heroicon-o-user-group" style="width: 1.5rem; height: 1.5rem; opacity: 0.7;" />
                        </div>
                        <p style="margin: 0; font-size: 0.9375rem; font-weight: 600;">
                            {{ __('academic.class_data.class_lecturers.empty.heading') }}
                        </p>
                        <p style="margin: 0.35rem 0 0 0; font-size: 0.875rem; opacity: 0.72;">
                            {{ __('academic.class_data.class_lecturers.empty.description') }}
                        </p>
                    </div>
                @else
                    <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="width: 3rem; text-align: center; padding: 0.65rem 0.5rem; font-weight: 600; white-space: nowrap;">
                                        {{ __('academic.class_data.class_lecturers.columns.no') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 12rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                        {{ __('academic.class_data.class_lecturers.columns.lecturer') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.5rem; font-weight: 600; white-space: nowrap;">
                                        {{ __('academic.class_data.class_lecturers.columns.sks') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 9rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                        {{ __('academic.class_data.class_lecturers.columns.status') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 10rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                        {{ __('academic.class_data.class_lecturers.columns.schedule') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 8rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                        {{ __('academic.class_data.class_lecturers.columns.sessions') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="width: 4rem; text-align: center; padding: 0.65rem 0.5rem; font-weight: 600; white-space: nowrap;">
                                        {{ __('academic.class_data.class_lecturers.columns.actions') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->viewData['rows'] as $row)
                                    <tr class="fi-ta-row" wire:key="lecturer-view-row-{{ $row['id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                        <td style="text-align: center; padding: 0.7rem 0.5rem; font-variant-numeric: tabular-nums; vertical-align: top;">
                                            {{ $row['no'] }}
                                        </td>
                                        <td style="padding: 0.7rem 0.5rem; vertical-align: top; white-space: normal; overflow-wrap: break-word;">
                                            <div style="font-weight: 600; white-space: normal; overflow-wrap: break-word;">{{ $row['employee_label'] }}</div>
                                            @if (! empty($row['reporting_substitute_label']))
                                                <div style="margin-top: 0.2rem; font-size: 0.8rem; opacity: 0.72; white-space: normal; overflow-wrap: break-word;">
                                                    {{ __('academic.class_data.class_lecturers.labels.reporting_substitute_prefix', ['name' => $row['reporting_substitute_label']]) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="text-align: center; padding: 0.7rem 0.5rem; font-weight: 500; font-variant-numeric: tabular-nums; vertical-align: top; white-space: nowrap;">
                                            {{ $row['sks_display'] }}
                                        </td>
                                        <td style="padding: 0.7rem 0.5rem; vertical-align: top; white-space: normal; overflow-wrap: break-word;">
                                            <div style="display: grid; gap: 0.3rem;">
                                                @if ($row['is_primary'])
                                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem; color: #16A34A; font-size: 0.8125rem; font-weight: 500;">
                                                        <x-filament::icon icon="heroicon-m-check" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                                        <span>{{ __('academic.class_data.class_lecturers.labels.is_primary') }}</span>
                                                    </div>
                                                @endif
                                                @if ($row['is_questionnaire_active'])
                                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem; color: #16A34A; font-size: 0.8125rem; font-weight: 500;">
                                                        <x-filament::icon icon="heroicon-m-check" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                                        <span>{{ __('academic.class_data.class_lecturers.labels.is_questionnaire_active') }}</span>
                                                    </div>
                                                @endif
                                                @if (! $row['is_primary'] && ! $row['is_questionnaire_active'])
                                                    <span style="opacity: 0.6;">{{ __('academic.class_data.class_lecturers.labels.no_status') }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td style="padding: 0.7rem 0.5rem; vertical-align: top; white-space: normal; overflow-wrap: break-word;">
                                            @if (! empty($row['assigned_schedules']))
                                                <div style="display: grid; gap: 0.3rem;">
                                                    @foreach ($row['assigned_schedules'] as $scheduleLabel)
                                                        <div style="display: inline-flex; align-items: center; gap: 0.35rem; color: #16A34A; font-size: 0.8125rem; font-weight: 500;">
                                                            <x-filament::icon icon="heroicon-m-check" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                                            <span>{{ $scheduleLabel }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span style="opacity: 0.6;">-</span>
                                            @endif
                                        </td>
                                        <td style="padding: 0.7rem 0.5rem; vertical-align: top; white-space: normal; overflow-wrap: break-word;">
                                            {{ $row['sessions_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.6rem 0.5rem; vertical-align: top;">
                                            {{ ($this->viewTeachingAction)(['employee_id' => $row['employee_id'], 'sks' => $row['sks_numeric']]) }}
                                        </td>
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
