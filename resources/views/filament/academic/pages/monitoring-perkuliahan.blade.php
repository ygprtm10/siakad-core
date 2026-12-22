<x-filament-panels::page>
    <!-- SIM Akademik Monitoring > Perkuliahan workspace with 2x2 filter card, flat deep-blue hero KPI card, and 5 native Filament tabs; logic-free Blade template -->
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- 2x2 Top Filter Card -->
        <div>
            {{ $this->form }}
        </div>

        <!-- Flat Solid Deep-Blue Hero Banner (#0E4D82, no heavy gradients) -->
        <div style="background-color: #0E4D82; color: #FFFFFF; border-radius: 0.75rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);">
            <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1rem; padding-bottom: 1.25rem; border-bottom: 1px solid rgba(255, 255, 255, 0.18);">
                <div style="display: grid; gap: 0.35rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                        <h2 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #FFFFFF; line-height: 1.3;">
                            {{ __('academic.monitoring.lectures.title') }}
                        </h2>
                        <x-filament::icon
                            icon="heroicon-o-information-circle"
                            style="width: 1.15rem; height: 1.15rem; color: rgba(255, 255, 255, 0.8);"
                        />
                    </div>
                    <p style="margin: 0; font-size: 0.875rem; color: rgba(255, 255, 255, 0.86);">
                        {{ __('academic.monitoring.lectures.hero.subtitle', [
                            'period' => $this->viewData['period_name'],
                            'unit' => $this->viewData['unit_label'],
                            'status' => $this->viewData['status_text'],
                        ]) }}
                    </p>
                </div>

                <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <x-filament::button
                        type="button"
                        color="gray"
                        icon="heroicon-o-document-text"
                        wire:click="mountAction('summary')"
                    >
                        {{ __('academic.monitoring.lectures.actions.summary') }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="$this->viewData['print_url']"
                        target="_blank"
                        rel="noopener noreferrer"
                        color="gray"
                        icon="heroicon-o-printer"
                    >
                        {{ __('academic.monitoring.lectures.actions.print_report') }}
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="warning"
                        icon="heroicon-o-arrow-path"
                        wire:click="refreshData"
                        wire:loading.attr="disabled"
                    >
                        {{ __('academic.monitoring.lectures.actions.refresh_data') }}
                    </x-filament::button>
                </div>
            </div>

            <!-- 3 Bottom KPI Columns -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem; padding-top: 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.875rem; padding-right: 1rem; border-right: 1px solid rgba(255, 255, 255, 0.16);">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 0.5rem; background-color: rgba(255, 255, 255, 0.14); flex-shrink: 0;">
                        <x-filament::icon
                            icon="heroicon-o-calendar-days"
                            style="width: 1.4rem; height: 1.4rem; color: #FFFFFF;"
                        />
                    </div>
                    <div style="display: grid; gap: 0.15rem;">
                        <span style="font-size: 1.375rem; font-weight: 700; color: #FFFFFF; line-height: 1.2; font-variant-numeric: tabular-nums;">
                            {{ $this->viewData['kpis']['completed_sessions'] }}
                        </span>
                        <span style="font-size: 0.8125rem; color: rgba(255, 255, 255, 0.85);">
                            {{ __('academic.monitoring.lectures.kpis.completed_sessions') }}
                        </span>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 0.875rem; padding-right: 1rem; border-right: 1px solid rgba(255, 255, 255, 0.16);">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 0.5rem; background-color: rgba(255, 255, 255, 0.14); flex-shrink: 0;">
                        <x-filament::icon
                            icon="heroicon-o-document-duplicate"
                            style="width: 1.4rem; height: 1.4rem; color: #FFFFFF;"
                        />
                    </div>
                    <div style="display: grid; gap: 0.15rem;">
                        <span style="font-size: 1.375rem; font-weight: 700; color: #FFFFFF; line-height: 1.2; font-variant-numeric: tabular-nums;">
                            {{ $this->viewData['kpis']['recorded_attendance'] }}
                        </span>
                        <span style="font-size: 0.8125rem; color: rgba(255, 255, 255, 0.85);">
                            {{ __('academic.monitoring.lectures.kpis.recorded_attendance') }}
                        </span>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 0.875rem;">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 0.5rem; background-color: rgba(255, 255, 255, 0.14); flex-shrink: 0;">
                        <x-filament::icon
                            icon="heroicon-o-exclamation-triangle"
                            style="width: 1.4rem; height: 1.4rem; color: #FCD34D;"
                        />
                    </div>
                    <div style="display: grid; gap: 0.15rem;">
                        <span style="font-size: 1.375rem; font-weight: 700; color: #FFFFFF; line-height: 1.2; font-variant-numeric: tabular-nums;">
                            {{ $this->viewData['kpis']['attention_programs_count'] }}
                        </span>
                        <span style="font-size: 0.8125rem; color: rgba(255, 255, 255, 0.85);">
                            {{ __('academic.monitoring.lectures.kpis.attention_programs') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5 Native Filament 5 Monitoring Tabs -->
        <x-filament::tabs>
            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Pages\MonitoringPerkuliahanPage::TAB_LECTURES"
                icon="heroicon-o-calendar"
                wire:click="switchTab('lectures')"
            >
                {{ __('academic.monitoring.lectures.tabs.lectures') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Pages\MonitoringPerkuliahanPage::TAB_GRADING"
                icon="heroicon-o-pencil-square"
                wire:click="switchTab('grading')"
            >
                {{ __('academic.monitoring.lectures.tabs.grading') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Pages\MonitoringPerkuliahanPage::TAB_MEETINGS"
                icon="heroicon-o-calendar-days"
                wire:click="switchTab('meetings')"
            >
                {{ __('academic.monitoring.lectures.tabs.meetings') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Pages\MonitoringPerkuliahanPage::TAB_LECTURERS"
                icon="heroicon-o-user"
                wire:click="switchTab('lecturers')"
            >
                {{ __('academic.monitoring.lectures.tabs.lecturers') }}
            </x-filament::tabs.item>

            <x-filament::tabs.item
                :active="$this->activeTab === \App\Filament\Academic\Pages\MonitoringPerkuliahanPage::TAB_QUESTIONNAIRES"
                icon="heroicon-o-chat-bubble-left-ellipsis"
                wire:click="switchTab('questionnaires')"
            >
                {{ __('academic.monitoring.lectures.tabs.questionnaires') }}
            </x-filament::tabs.item>
        </x-filament::tabs>

        <!-- TAB 1: PERKULIAHAN -->
        @if ($this->activeTab === 'lectures')
            <x-filament::section compact>
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" rowspan="2" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.unit') }}
                                </th>
                                <th class="fi-ta-header-cell" rowspan="2" style="width: 7rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.readiness') }}
                                </th>
                                <th class="fi-ta-header-cell" colspan="1" style="text-align: center; padding: 0.5rem 0.75rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.18);">
                                    {{ __('academic.monitoring.lectures.columns.group_class') }}
                                </th>
                                <th class="fi-ta-header-cell" colspan="4" style="text-align: center; padding: 0.5rem 0.75rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.18);">
                                    {{ __('academic.monitoring.lectures.columns.group_sessions') }}
                                </th>
                                <th class="fi-ta-header-cell" colspan="2" style="text-align: center; padding: 0.5rem 0.75rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.18);">
                                    {{ __('academic.monitoring.lectures.columns.group_attendance') }}
                                </th>
                                <th class="fi-ta-header-cell" rowspan="2" style="width: 4.5rem; text-align: center; padding: 0.65rem 0.75rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.actions') }}
                                </th>
                            </tr>
                            <tr>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.5rem 0.65rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.class_count') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.5rem 0.65rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.scheduled') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.5rem 0.65rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.completed') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.5rem 0.65rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.manual_completed') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.5rem 0.65rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.edlink_completed') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.5rem 0.65rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.attendance_recorded') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.5rem 0.65rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                    {{ __('academic.monitoring.lectures.columns.attendance_on_time') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (! $this->viewData['has_snapshot'])
                                <tr class="fi-ta-row">
                                    <td colspan="10" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                        {{ __('academic.monitoring.lectures.empty.no_snapshot') }}
                                    </td>
                                </tr>
                            @else
                                @forelse ($this->viewData['perkuliahan_rows'] as $row)
                                    <tr class="fi-ta-row" wire:key="mon-lecture-{{ $row['study_program_id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                            {{ $row['unit_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem;">
                                            <x-filament::badge :color="$row['readiness_color']" size="sm">
                                                {{ $row['readiness_display'] }}
                                            </x-filament::badge>
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['class_count'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['scheduled_sessions'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['completed_sessions'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['manual_completed_sessions'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['edlink_completed_sessions'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['attendance_recorded_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['attendance_on_time_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.65rem;">
                                            <x-filament::icon-button
                                                tag="a"
                                                :href="$row['classes_url']"
                                                icon="heroicon-o-eye"
                                                color="info"
                                                :label="__('academic.class_data.lecture_classes.actions.view')"
                                                :tooltip="__('academic.class_data.lecture_classes.actions.view')"
                                            />
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="fi-ta-row">
                                        <td colspan="10" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                            {{ __('academic.monitoring.lectures.empty.no_rows') }}
                                        </td>
                                    </tr>
                                @endforelse
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

        <!-- TAB 2: PENILAIAN -->
        @elseif ($this->activeTab === 'grading')
            <x-filament::section compact>
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.grading_columns.study_program') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.grading_columns.class_count') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.grading_columns.locked') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.grading_columns.unlocked') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.grading_columns.published') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.grading_columns.hidden') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (! $this->viewData['has_snapshot'])
                                <tr class="fi-ta-row">
                                    <td colspan="6" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                        {{ __('academic.monitoring.lectures.empty.no_snapshot') }}
                                    </td>
                                </tr>
                            @else
                                @forelse ($this->viewData['penilaian_rows'] as $row)
                                    <tr class="fi-ta-row" wire:key="mon-grade-{{ $row['study_program_id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                            {{ $row['unit_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['class_count'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem;">
                                            <x-filament::badge color="success" size="sm">{{ $row['locked_count'] }}</x-filament::badge>
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem;">
                                            <x-filament::badge color="danger" size="sm">{{ $row['unlocked_count'] }}</x-filament::badge>
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem;">
                                            <x-filament::badge color="info" size="sm">{{ $row['published_count'] }}</x-filament::badge>
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem;">
                                            <x-filament::badge color="gray" size="sm">{{ $row['hidden_count'] }}</x-filament::badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="fi-ta-row">
                                        <td colspan="6" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                            {{ __('academic.monitoring.lectures.empty.no_rows') }}
                                        </td>
                                    </tr>
                                @endforelse
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

        <!-- TAB 3: PERTEMUAN PER KELAS -->
        @elseif ($this->activeTab === 'meetings')
            <x-filament::section compact>
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.meeting_columns.course') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.meeting_columns.class') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.meeting_columns.study_program') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.meeting_columns.target') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.meeting_columns.scheduled') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.meeting_columns.completed') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.meeting_columns.progress') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (! $this->viewData['has_snapshot'])
                                <tr class="fi-ta-row">
                                    <td colspan="7" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                        {{ __('academic.monitoring.lectures.empty.no_snapshot') }}
                                    </td>
                                </tr>
                            @else
                                @forelse ($this->viewData['meeting_rows'] as $row)
                                    <tr class="fi-ta-row" wire:key="mon-meeting-{{ $row['class_id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                            {{ $row['course_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                            {{ $row['class_name'] }}
                                        </td>
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem;">
                                            {{ $row['study_program_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['target_meetings'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['scheduled_count'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['completed_count'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem;">
                                            <x-filament::badge color="info" size="sm">
                                                {{ number_format((float) $row['progress_pct'], 1) }}%
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="fi-ta-row">
                                        <td colspan="7" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                            {{ __('academic.monitoring.lectures.empty.no_rows') }}
                                        </td>
                                    </tr>
                                @endforelse
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

        <!-- TAB 4: KEAKTIFAN DOSEN -->
        @elseif ($this->activeTab === 'lecturers')
            <x-filament::section compact>
                <div style="overflow-x: auto;">
                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.lecturer_columns.lecturer') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.lecturer_columns.class_count') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.lecturer_columns.total_sks') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.lecturer_columns.scheduled_sessions') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ __('academic.monitoring.lectures.lecturer_columns.completed_sessions') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (! $this->viewData['has_snapshot'])
                                <tr class="fi-ta-row">
                                    <td colspan="5" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                        {{ __('academic.monitoring.lectures.empty.no_snapshot') }}
                                    </td>
                                </tr>
                            @else
                                @forelse ($this->viewData['lecturer_rows'] as $row)
                                    <tr class="fi-ta-row" wire:key="mon-lecturer-{{ $row['employee_id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.875rem; font-weight: 600;">
                                            {{ $row['employee_label'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['class_count'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['total_sks_display'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['scheduled_sessions'] }}
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.75rem; font-size: 0.875rem; font-variant-numeric: tabular-nums;">
                                            {{ $row['completed_sessions'] }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="fi-ta-row">
                                        <td colspan="5" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                            {{ __('academic.monitoring.lectures.empty.no_rows') }}
                                        </td>
                                    </tr>
                                @endforelse
                            @endif
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

        <!-- TAB 5: KUESIONER DOSEN -->
        @else
            <x-filament::section compact>
                <div style="padding: 2.25rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                    {{ __('academic.monitoring.lectures.empty.questionnaires') }}
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
