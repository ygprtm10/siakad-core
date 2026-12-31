<x-filament-panels::page>
    <!-- SIM Akademik Monitoring > Perkuliahan (monitoring-perkuliahan); 100% native Filament 5 surfaces, logic-free Blade -->
    <style>
        .lec-mon-root,
        .lec-mon-root * {
            box-sizing: border-box;
        }
        .lec-mon-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 640px) {
            .lec-mon-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .lec-mon-kpi-grid--3 {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            .lec-mon-kpi-grid--4 {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .lec-mon-kpi-card {
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.2);
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            min-width: 0;
            width: 100%;
            background: rgba(148, 163, 184, 0.05);
        }
        .lec-mon-tabs-wrap {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: auto;
            padding-bottom: 0.15rem;
        }
        .lec-mon-tabs-wrap .fi-tabs {
            width: max-content;
            min-width: 100%;
        }
        .lec-mon-tabs-wrap .fi-tabs-item.fi-active {
            background-color: color-mix(in srgb, var(--primary-600) 12%, transparent);
            color: var(--primary-600);
            box-shadow: inset 0 -2px 0 var(--primary-600);
        }
        .dark .lec-mon-tabs-wrap .fi-tabs-item.fi-active {
            background-color: color-mix(in srgb, var(--primary-400) 18%, transparent);
            color: var(--primary-400);
            box-shadow: inset 0 -2px 0 var(--primary-400);
        }
        .lec-mon-summary-wrap {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: auto;
            border-radius: 0.75rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
            background: rgba(148, 163, 184, 0.04);
        }
        .lec-mon-summary-table {
            display: table;
            width: 100%;
            min-width: 100%;
            border-collapse: collapse;
        }
        .lec-mon-summary-table th.fi-ta-header-cell {
            padding: 0.5rem 0.75rem;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            border-bottom: 1px solid rgba(128, 128, 128, 0.2);
            background: rgba(148, 163, 184, 0.09);
            vertical-align: middle;
        }
        .lec-mon-summary-table td {
            padding: 0.6rem 0.75rem;
            font-size: 0.84rem;
            vertical-align: middle;
            font-variant-numeric: tabular-nums;
        }
        .lec-mon-danger-text {
            color: #DC2626;
            font-weight: 700;
        }
        .dark .lec-mon-danger-text {
            color: #F87171;
        }
    </style>

    <div class="lec-mon-root min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Dynamic 2x2 Top Filter Card (Native Filament 5 Form Controls) -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- Summary Header Banner (Neutral/Semantic Filament 5 Surface, Dark & Light Mode Safe) -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-filament::section compact>
                <div class="min-w-0 w-full max-w-full" style="display: grid; gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
                    <!-- Banner Top Row: Title & Subtitle (Left) + 3 Disabled Placeholder Buttons (Right) -->
                    <div class="min-w-0 w-full max-w-full" style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 0.85rem; min-width: 0; width: 100%; max-width: 100%;">
                        <div class="min-w-0 flex-1" style="display: grid; gap: 0.25rem; min-width: 0; flex: 1 1 18rem;">
                            <h2 style="margin: 0; font-size: 1.05rem; font-weight: 700; line-height: 1.3;">
                                {{ __('lecture_monitoring.banner.heading') }}
                            </h2>
                            <p style="margin: 0; font-size: 0.8125rem; opacity: 0.78; line-height: 1.45;">
                                {{ $this->bannerMeta['subtitle'] }}
                            </p>
                        </div>

                        <div class="shrink-0" style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                            <x-filament::button
                                type="button"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-document-text"
                                disabled
                                :tooltip="__('lecture_monitoring.disabled_tooltip')"
                            >
                                {{ __('lecture_monitoring.actions.summary') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-printer"
                                disabled
                                :tooltip="__('lecture_monitoring.disabled_tooltip')"
                            >
                                {{ __('lecture_monitoring.actions.print_report') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                size="sm"
                                color="primary"
                                icon="heroicon-o-arrow-path"
                                disabled
                                :tooltip="__('lecture_monitoring.disabled_tooltip')"
                            >
                                {{ __('lecture_monitoring.actions.refresh_data') }}
                            </x-filament::button>
                        </div>
                    </div>

                    <!-- Dynamic KPI Strip (3 or 4 Cards matching Active Tab) -->
                    <div
                        class="lec-mon-kpi-grid {{ count($this->summaryKpis) === 4 ? 'lec-mon-kpi-grid--4' : 'lec-mon-kpi-grid--3' }}"
                        data-lecture-monitoring-kpis="{{ $this->activeTab }}"
                    >
                        @foreach ($this->summaryKpis as $kpi)
                            <div class="lec-mon-kpi-card" wire:key="lec-kpi-{{ $this->activeTab }}-{{ $kpi['key'] }}">
                                <x-filament::badge :color="$kpi['color']" size="lg" :icon="$kpi['icon']" />
                                <div style="display: grid; gap: 0.15rem; min-width: 0;">
                                    <span style="font-size: 1.35rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                        {{ $kpi['value'] }}
                                    </span>
                                    <span style="font-size: 0.8rem; opacity: 0.78; line-height: 1.3;">
                                        {{ $kpi['label'] }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-filament::section>
        </div>

        <!-- 5 Horizontal Native Filament 5 Tabs (Active Tab Highlighted in Panel Primary Token) -->
        <div class="lec-mon-tabs-wrap">
            <x-filament::tabs>
                @foreach ($this->tabItems as $tabItem)
                    <x-filament::tabs.item
                        wire:key="lec-tab-{{ $tabItem['key'] }}"
                        :active="$tabItem['active']"
                        :icon="$tabItem['icon']"
                        wire:click="switchTab('{{ $tabItem['key'] }}')"
                    >
                        {{ $tabItem['label'] }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        </div>

        <!-- University / Active Unit Summary Bar Directly Above Table on Tabs 1 & 2 -->
        @if ($this->institutionSummaryRow !== null)
            <div class="lec-mon-summary-wrap" data-lecture-monitoring-summary-bar="{{ $this->activeTab }}">
                @if ($this->institutionSummaryRow['tab'] === \App\Filament\Academic\Pages\MonitoringPerkuliahanPage::TAB_PERKULIAHAN)
                    <table class="fi-ta-table lec-mon-summary-table">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="text-align: left;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_unit') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_classes') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_scheduled') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_completed') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_manual') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_edlink') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_recorded') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.perkuliahan.summary_on_time') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="fi-ta-row">
                                <td style="text-align: left; font-weight: 700;">
                                    {{ $this->institutionSummaryRow['unit_label'] }}
                                </td>
                                <td style="text-align: center; opacity: 0.7;">
                                    {{ $this->institutionSummaryRow['score_display'] }}
                                </td>
                                <td style="text-align: center; font-weight: 700;">
                                    {{ $this->institutionSummaryRow['class_count'] }}
                                </td>
                                <td style="text-align: center; font-weight: 600;">
                                    {{ $this->institutionSummaryRow['scheduled_sessions'] }}
                                </td>
                                <td style="text-align: center; font-weight: 600;">
                                    {{ $this->institutionSummaryRow['completed_sessions'] }}
                                </td>
                                <td style="text-align: center; font-weight: 600;">
                                    {{ $this->institutionSummaryRow['manual_completed_sessions'] }}
                                </td>
                                <td style="text-align: center; font-weight: 600;">
                                    {{ $this->institutionSummaryRow['edlink_completed_sessions'] }}
                                </td>
                                <td style="text-align: center;">
                                    <x-filament::badge :color="$this->institutionSummaryRow['attendance_recorded_color']" size="sm">
                                        {{ $this->institutionSummaryRow['attendance_recorded_label'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="text-align: center;">
                                    <x-filament::badge :color="$this->institutionSummaryRow['attendance_on_time_color']" size="sm">
                                        {{ $this->institutionSummaryRow['attendance_on_time_label'] }}
                                    </x-filament::badge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                @else
                    <table class="fi-ta-table lec-mon-summary-table">
                        <thead>
                            <tr>
                                <th class="fi-ta-header-cell" style="text-align: left;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_unit') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_score') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_classes') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_locked') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_krs') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_graded') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_ungraded') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_edited') }}
                                </th>
                                <th class="fi-ta-header-cell" style="text-align: center;">
                                    {{ __('lecture_monitoring.columns.penilaian.summary_on_time') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="fi-ta-row">
                                <td style="text-align: left; font-weight: 700;">
                                    {{ $this->institutionSummaryRow['unit_label'] }}
                                </td>
                                <td style="text-align: center; opacity: 0.7;">
                                    {{ $this->institutionSummaryRow['score_display'] }}
                                </td>
                                <td style="text-align: center; font-weight: 700;">
                                    {{ $this->institutionSummaryRow['class_count'] }}
                                </td>
                                <td style="text-align: center;">
                                    <x-filament::badge :color="$this->institutionSummaryRow['locked_pct_color']" size="sm">
                                        {{ $this->institutionSummaryRow['locked_pct_label'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="text-align: center; font-weight: 600;">
                                    {{ $this->institutionSummaryRow['total_krs'] }}
                                </td>
                                <td style="text-align: center;">
                                    <x-filament::badge :color="$this->institutionSummaryRow['graded_krs_pct_color']" size="sm">
                                        {{ $this->institutionSummaryRow['graded_krs_pct_label'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="text-align: center;">
                                    <span class="{{ $this->institutionSummaryRow['ungraded_krs'] > 0 ? 'lec-mon-danger-text' : '' }}">
                                        {{ $this->institutionSummaryRow['ungraded_krs'] }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <x-filament::badge :color="$this->institutionSummaryRow['edited_after_lock_color']" size="sm">
                                        {{ $this->institutionSummaryRow['edited_after_lock_label'] }}
                                    </x-filament::badge>
                                </td>
                                <td style="text-align: center;">
                                    <x-filament::badge :color="$this->institutionSummaryRow['on_time_color']" size="sm">
                                        {{ $this->institutionSummaryRow['on_time_label'] }}
                                    </x-filament::badge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </div>
        @endif

        <!-- Native Filament 5 Table (Active Tab Dataset) -->
        <div class="min-w-0 w-full max-w-full" data-lecture-monitoring-table="{{ $this->activeTab }}" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        @if ($this->isQuestionnaireTabEmpty)
            <p style="margin: 0; font-size: 0.76rem; opacity: 0.7; line-height: 1.45;">
                {{ __('lecture_monitoring.table.questionnaire_inferred_caption') }}
            </p>
        @endif
    </div>
</x-filament-panels::page>
