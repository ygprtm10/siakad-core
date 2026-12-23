<!-- Logic-free Lecture Schedules sub-navigation page for Kelas Kuliah > Jadwal Perkuliahan -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        @if ($this->isBulkEditing)
            <!-- Inline Edit Massal Card -->
            <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
                @if (empty($this->bulkDisplayRows))
                    <div style="padding: 2.5rem 1rem; text-align: center;">
                        <p style="margin: 0; font-size: 0.9375rem; font-weight: 600;">
                            {{ __('academic.class_data.class_schedules.empty.table') }}
                        </p>
                    </div>
                @else
                    <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.65rem 0.5rem; font-weight: 600; white-space: nowrap;">
                                        {{ __('academic.class_data.class_schedules.columns.session') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 15.5rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                        {{ __('academic.class_data.class_schedules.columns.day_and_time') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="min-width: 13.5rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                        {{ __('academic.class_data.class_schedules.columns.method_and_room') }}
                                    </th>
                                    @if (! $this->compactMode)
                                        <th class="fi-ta-header-cell" style="min-width: 9.5rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                            {{ __('academic.class_data.class_schedules.columns.meeting_type') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 14rem; text-align: left; padding: 0.65rem 0.5rem; font-weight: 600;">
                                            {{ __('academic.class_data.class_schedules.columns.lecturers') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 8rem; text-align: center; padding: 0.65rem 0.5rem; font-weight: 600;">
                                            {{ __('academic.class_data.class_schedules.columns.group') }}
                                        </th>
                                    @endif
                                    <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.65rem 0.5rem; font-weight: 600; white-space: nowrap;">
                                        {{ __('academic.class_data.class_schedules.columns.status') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->bulkDisplayRows as $row)
                                    <tr
                                        class="fi-ta-row"
                                        wire:key="bulk-schedule-row-{{ $row['id'] }}"
                                        style="border-top: 1px solid rgba(128, 128, 128, 0.18); {{ ! $row['is_editable'] ? 'background: rgba(148, 163, 184, 0.06);' : '' }}"
                                    >
                                        <!-- Sesi -->
                                        <td style="text-align: center; padding: 0.65rem 0.5rem; vertical-align: top; font-weight: 600; font-variant-numeric: tabular-nums;">
                                            <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 2rem; height: 2rem; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.4); padding: 0 0.4rem;">
                                                {{ $row['session_number'] }}
                                            </span>
                                        </td>

                                        @if ($row['is_editable'])
                                            <!-- Editable Hari & Waktu -->
                                            <td style="padding: 0.65rem 0.5rem; vertical-align: top;">
                                                <div style="display: grid; gap: 0.45rem;">
                                                    <input
                                                        type="date"
                                                        wire:model.live="bulkRows.{{ $row['id'] }}.session_date"
                                                        style="width: 100%; min-width: 0; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.55); padding: 0.35rem 0.5rem; font-size: 0.8125rem; background: transparent;"
                                                    >

                                                    <div style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 0.35rem;">
                                                        <select
                                                            wire:model.live="bulkRows.{{ $row['id'] }}.start_time"
                                                            style="width: 100%; min-width: 0; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.55); padding: 0.35rem 0.4rem; font-size: 0.8125rem; background: transparent;"
                                                        >
                                                            @foreach ($this->bulkOptions['time_slots'] ?? [] as $slotValue => $slotLabel)
                                                                <option value="{{ $slotValue }}">{{ $slotLabel }}</option>
                                                            @endforeach
                                                        </select>

                                                        <select
                                                            wire:model.live="bulkRows.{{ $row['id'] }}.end_time"
                                                            style="width: 100%; min-width: 0; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.55); padding: 0.35rem 0.4rem; font-size: 0.8125rem; background: transparent;"
                                                        >
                                                            @foreach ($this->bulkOptions['time_slots'] ?? [] as $slotValue => $slotLabel)
                                                                <option value="{{ $slotValue }}">{{ $slotLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>

                                                    <div>
                                                        <button
                                                            type="button"
                                                            wire:click="mountAction('findAvailableRoom', { session_id: {{ $row['id'] }} })"
                                                            style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.3rem 0.6rem; border-radius: 0.4rem; border: none; background: #0284C7; color: #FFFFFF; font-size: 0.75rem; font-weight: 600; cursor: pointer;"
                                                        >
                                                            <x-filament::icon icon="heroicon-m-magnifying-glass" style="width: 0.85rem; height: 0.85rem; flex-shrink: 0;" />
                                                            <span>{{ __('academic.class_data.class_schedules.actions.find_room') }}</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Editable Metode Pembelajaran & Ruang Kuliah -->
                                            <td style="padding: 0.65rem 0.5rem; vertical-align: top;">
                                                <div style="display: grid; gap: 0.45rem;">
                                                    <select
                                                        wire:model.live="bulkRows.{{ $row['id'] }}.learning_method"
                                                        style="width: 100%; min-width: 0; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.55); padding: 0.35rem 0.45rem; font-size: 0.8125rem; background: transparent;"
                                                    >
                                                        @foreach ($this->bulkOptions['learning_methods'] ?? [] as $methodValue => $methodLabel)
                                                            <option value="{{ $methodValue }}">{{ $methodLabel }}</option>
                                                        @endforeach
                                                    </select>

                                                    <select
                                                        wire:model.live="bulkRows.{{ $row['id'] }}.room_id"
                                                        style="width: 100%; min-width: 0; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.55); padding: 0.35rem 0.45rem; font-size: 0.8125rem; background: transparent;"
                                                    >
                                                        <option value="">{{ __('academic.class_data.class_schedules.placeholders.select_room') }}</option>
                                                        @foreach ($this->bulkOptions['rooms'] ?? [] as $roomId => $roomLabel)
                                                            <option value="{{ $roomId }}">{{ $roomLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </td>

                                            @if (! $this->compactMode)
                                                <!-- Editable Jenis Jadwal -->
                                                <td style="padding: 0.65rem 0.5rem; vertical-align: top;">
                                                    <select
                                                        wire:model.live="bulkRows.{{ $row['id'] }}.meeting_type_id"
                                                        style="width: 100%; min-width: 0; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.55); padding: 0.35rem 0.45rem; font-size: 0.8125rem; background: transparent;"
                                                    >
                                                        <option value="">{{ __('academic.class_data.class_schedules.placeholders.select_meeting_type') }}</option>
                                                        @foreach ($this->bulkOptions['meeting_types'] ?? [] as $mtId => $mtLabel)
                                                            <option value="{{ $mtId }}">{{ $mtLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>

                                                <!-- Editable Dosen Pengajar Checkboxes -->
                                                <td style="padding: 0.65rem 0.5rem; vertical-align: top;">
                                                    <div style="display: grid; gap: 0.35rem;">
                                                        @foreach ($this->bulkOptions['lecturers'] ?? [] as $empId => $empLabel)
                                                            <label style="display: flex; align-items: flex-start; gap: 0.4rem; font-size: 0.8rem; line-height: 1.35; cursor: pointer;">
                                                                <input
                                                                    type="checkbox"
                                                                    value="{{ $empId }}"
                                                                    wire:model.live="bulkRows.{{ $row['id'] }}.employee_ids"
                                                                    style="margin-top: 0.15rem; flex-shrink: 0;"
                                                                >
                                                                <span style="min-width: 0; white-space: normal; overflow-wrap: break-word;">{{ $empLabel }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </td>

                                                <!-- Editable Kelompok -->
                                                <td style="padding: 0.65rem 0.5rem; vertical-align: top;">
                                                    <select
                                                        wire:model.live="bulkRows.{{ $row['id'] }}.group_number"
                                                        style="width: 100%; min-width: 0; border-radius: 0.45rem; border: 1px solid rgba(148, 163, 184, 0.55); padding: 0.35rem 0.45rem; font-size: 0.8125rem; background: transparent;"
                                                    >
                                                        <option value="">{{ __('academic.class_data.class_schedules.placeholders.select_group') }}</option>
                                                        @foreach ($this->bulkOptions['groups'] ?? [] as $groupValue => $groupLabel)
                                                            <option value="{{ $groupValue }}">{{ $groupLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            @endif
                                        @else
                                            <!-- Read-Only Hari & Waktu -->
                                            <td style="padding: 0.65rem 0.5rem; vertical-align: top; opacity: 0.82;">
                                                <div style="font-weight: 600;">{{ $row['date_display'] }}</div>
                                                <div style="font-size: 0.8rem; opacity: 0.85;">{{ $row['time_display'] }}</div>
                                            </td>

                                            <!-- Read-Only Metode & Ruang -->
                                            <td style="padding: 0.65rem 0.5rem; vertical-align: top; opacity: 0.82; white-space: normal; overflow-wrap: break-word;">
                                                <div style="font-weight: 500;">{{ $row['learning_method_label'] }}</div>
                                                <div style="font-size: 0.8rem; opacity: 0.85;">
                                                    {{ $row['room_display'] ?? __('academic.class_data.class_schedules.empty.room_unset') }}
                                                </div>
                                            </td>

                                            @if (! $this->compactMode)
                                                <!-- Read-Only Jenis Jadwal -->
                                                <td style="padding: 0.65rem 0.5rem; vertical-align: top; opacity: 0.82;">
                                                    {{ $row['meeting_type_label'] }}
                                                </td>

                                                <!-- Read-Only Dosen Pengajar -->
                                                <td style="padding: 0.65rem 0.5rem; vertical-align: top; opacity: 0.82; white-space: normal; overflow-wrap: break-word;">
                                                    @if (! empty($row['lecturer_names']))
                                                        <div style="display: grid; gap: 0.2rem;">
                                                            @foreach ($row['lecturer_names'] as $lecturerName)
                                                                <div>{{ $lecturerName }}</div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span>-</span>
                                                    @endif
                                                </td>

                                                <!-- Read-Only Kelompok -->
                                                <td style="text-align: center; padding: 0.65rem 0.5rem; vertical-align: top; opacity: 0.82;">
                                                    {{ $row['group_display'] }}
                                                </td>
                                            @endif
                                        @endif

                                        <!-- Status Badge -->
                                        <td style="text-align: center; padding: 0.65rem 0.5rem; vertical-align: top; white-space: nowrap;">
                                            <x-filament::badge :color="$row['status_color']" size="sm">
                                                {{ $row['status_label'] }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Sticky Bottom Bulk-Edit Action Bar -->
                    <div
                        style="position: sticky; bottom: 0; z-index: 10; margin-top: 1rem; padding: 0.85rem 1rem; border-top: 1px solid rgba(148, 163, 184, 0.3); background: var(--fi-body-bg, rgba(255, 255, 255, 0.96)); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; border-radius: 0 0 0.75rem 0.75rem;"
                    >
                        <div style="font-size: 0.875rem; font-weight: 500; opacity: 0.82;">
                            @if ($this->changedSessionsCount > 0)
                                {{ __('academic.class_data.class_schedules.bulk_bar.changes_ready', ['count' => $this->changedSessionsCount]) }}
                            @else
                                {{ __('academic.class_data.class_schedules.bulk_bar.no_changes') }}
                            @endif
                        </div>

                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                            <label style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.85rem; cursor: pointer;">
                                <input type="checkbox" wire:model.live="compactMode">
                                <span>{{ __('academic.class_data.class_schedules.bulk_bar.compact_mode') }}</span>
                            </label>

                            <x-filament::button
                                type="button"
                                color="warning"
                                icon="heroicon-o-x-mark"
                                wire:click="cancelBulkEditMode"
                            >
                                {{ __('academic.class_data.class_schedules.actions.cancel') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                color="success"
                                icon="heroicon-o-check"
                                wire:click="saveBulkEdit"
                            >
                                {{ __('academic.class_data.class_schedules.actions.save') }}
                            </x-filament::button>
                        </div>
                    </div>
                @endif
            </x-filament::section>
        @else
            <!-- Native Filament 5 Per-Class Session Schedule Table -->
            <div style="min-width: 0; width: 100%; max-width: 100%;">
                {{ $this->table }}
            </div>
        @endif
    </div>
</x-filament-panels::page>
