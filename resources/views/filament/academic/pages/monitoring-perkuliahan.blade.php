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

        /* Full-width scoped layout & table geometry for all 3 Detail modals (.lm-detail-modal) */
        .lm-detail-modal,
        .lm-detail-modal * {
            box-sizing: border-box;
        }
        .lm-detail-modal {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        .lm-detail-two-col {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 768px) {
            .lm-detail-two-col {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .lm-detail-modal .lm-surface-card {
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
            padding: 0.85rem 1rem;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            background: rgba(148, 163, 184, 0.04);
        }
        .lm-detail-modal .lm-table-wrap {
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            box-sizing: border-box;
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
        }
        .lm-detail-modal table {
            display: table;
            width: 100%;
            min-width: 100%;
            border-collapse: collapse;
        }
        .lm-detail-modal table th.fi-ta-header-cell {
            padding: 0.52rem 0.75rem;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            vertical-align: middle;
            border-bottom: 1px solid rgba(128, 128, 128, 0.2);
            background: rgba(148, 163, 184, 0.09);
        }
        .lm-detail-modal table td {
            padding: 0.52rem 0.75rem;
            font-size: 0.8125rem;
            vertical-align: middle;
            font-variant-numeric: tabular-nums;
        }
        .lm-detail-modal table tr.fi-ta-row {
            border-top: 1px solid rgba(128, 128, 128, 0.14);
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
                    <!-- Banner Top Row: Title & Subtitle (Left) + 3 Active Action Buttons (Right) -->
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
                                wire:click="openSummaryModal"
                            >
                                {{ __('lecture_monitoring.actions.summary') }}
                            </x-filament::button>

                            <x-filament::button
                                tag="a"
                                :href="$this->printReportUrl"
                                target="_blank"
                                rel="noopener"
                                size="sm"
                                color="info"
                                icon="heroicon-o-printer"
                            >
                                {{ __('lecture_monitoring.actions.print_report') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                size="sm"
                                color="primary"
                                icon="heroicon-o-arrow-path"
                                wire:click="openRefreshConfirmModal"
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

    <!-- ====================================================================== -->
    <!-- MODAL 1: RINGKASAN PERKULIAHAN -->
    <!-- ====================================================================== -->
    <x-filament::modal id="lecture-monitoring-summary-modal" width="2xl">
        <x-slot name="heading">
            {{ $this->summaryModalData['title'] }}
        </x-slot>

        <x-slot name="description">
            {{ $this->summaryModalData['subtitle'] }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <x-filament::section compact :heading="__('lecture_monitoring.summary_modal.conditions_heading')">
                <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                    @foreach ($this->summaryModalData['conditions'] as $condition)
                        <li wire:key="lm-summary-cond-{{ $loop->index }}">{{ $condition }}</li>
                    @endforeach
                </ul>
            </x-filament::section>

            <x-filament::section compact :heading="$this->summaryModalData['attention_heading']">
                @if (! empty($this->summaryModalData['attention_items']))
                    <ol style="margin: 0; padding-left: 1.35rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                        @foreach ($this->summaryModalData['attention_items'] as $item)
                            <li wire:key="lm-summary-attn-{{ $loop->index }}">{{ $item }}</li>
                        @endforeach
                    </ol>
                @else
                    <p style="margin: 0; font-size: 0.875rem; opacity: 0.78;">
                        {{ $this->summaryModalData['attention_empty'] }}
                    </p>
                @endif
            </x-filament::section>
        </div>

        <x-slot name="footerActions">
            <div
                x-data="{
                    copyText: @js($this->summaryModalData['copy_text'] ?? ''),
                    copyToClipboard() {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(this.copyText)
                                .then(() => $wire.notifySummaryCopied())
                                .catch(() => this.fallbackCopy());
                        } else {
                            this.fallbackCopy();
                        }
                    },
                    fallbackCopy() {
                        const ta = document.createElement('textarea');
                        ta.value = this.copyText;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        try { document.execCommand('copy'); } catch (e) {}
                        document.body.removeChild(ta);
                        $wire.notifySummaryCopied();
                    }
                }"
                style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;"
            >
                <x-filament::button
                    type="button"
                    color="primary"
                    icon="heroicon-o-clipboard-document"
                    x-on:click="copyToClipboard()"
                >
                    {{ __('lecture_monitoring.actions.copy') }}
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    :href="$this->summaryModalData['print_summary_url']"
                    target="_blank"
                    rel="noopener"
                    color="info"
                    icon="heroicon-o-printer"
                >
                    {{ __('lecture_monitoring.actions.print') }}
                </x-filament::button>

                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="closeSummaryModal"
                >
                    {{ __('lecture_monitoring.actions.close') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    <!-- ====================================================================== -->
    <!-- MODAL 2A: KONFIRMASI PERBARUI DATA PERKULIAHAN -->
    <!-- ====================================================================== -->
    <x-filament::modal
        id="lecture-monitoring-refresh-confirm-modal"
        width="md"
        alignment="center"
        icon="heroicon-o-arrow-path"
        icon-color="primary"
    >
        <x-slot name="heading">
            {{ __('lecture_monitoring.refresh_confirm_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('lecture_monitoring.refresh_confirm_modal.description') }}
        </x-slot>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeRefreshConfirmModal"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('lecture_monitoring.actions.cancel') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                wire:click="confirmAndStartRefresh"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('lecture_monitoring.actions.continue') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- ====================================================================== -->
    <!-- MODAL 2: PERBARUI DATA PERKULIAHAN (1 STEP) -->
    <!-- ====================================================================== -->
    <x-filament::modal id="lecture-monitoring-refresh-modal" width="lg" :close-by-clicking-away="false">
        <x-slot name="heading">
            {{ __('lecture_monitoring.refresh_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('lecture_monitoring.refresh_modal.description') }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <!-- Live Progress Bar (0% -> 100%, green when done) -->
            <div style="display: grid; gap: 0.35rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8125rem; font-weight: 600;">
                    <span>{{ __('lecture_monitoring.refresh_modal.progress_label') }}</span>
                    <span style="font-variant-numeric: tabular-nums;">{{ $this->refreshProgress }}%</span>
                </div>
                <div style="width: 100%; height: 0.625rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                    <div style="width: {{ $this->refreshProgress }}%; height: 100%; background: {{ $this->refreshCompleted ? '#16A34A' : 'var(--primary-600)' }}; transition: width 180ms ease;"></div>
                </div>
            </div>

            <!-- 1 Step Checklist -->
            <div style="display: grid; gap: 0.5rem;">
                @foreach ($this->refreshStepsView as $step)
                    <div
                        wire:key="lm-refresh-step-{{ $step['index'] }}"
                        style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.55rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(128, 128, 128, 0.2);"
                    >
                        <div style="display: inline-flex; align-items: center; gap: 0.5rem; min-width: 0;">
                            @if ($step['status'] === 'done')
                                <x-filament::icon
                                    icon="heroicon-o-check-circle"
                                    class="h-4 w-4 shrink-0"
                                    style="color: #16A34A;"
                                />
                            @elseif ($step['status'] === 'running')
                                <x-filament::icon
                                    icon="heroicon-o-arrow-path"
                                    class="h-4 w-4 shrink-0 animate-spin"
                                    style="color: var(--primary-600);"
                                />
                            @else
                                <x-filament::icon
                                    icon="heroicon-o-clock"
                                    class="h-4 w-4 shrink-0"
                                    style="opacity: 0.5;"
                                />
                            @endif

                            <span style="font-size: 0.8125rem; font-weight: {{ $step['status'] === 'running' ? '700' : '500' }};">
                                {{ $step['label'] }}
                            </span>
                        </div>

                        <span style="font-size: 0.75rem; font-variant-numeric: tabular-nums; white-space: nowrap; opacity: {{ $step['status'] === 'pending' ? '0.6' : '0.85' }};">
                            {{ $step['duration_label'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            @if ($this->refreshCompleted)
                <x-filament::callout
                    color="success"
                    icon="heroicon-o-check-circle"
                    :heading="__('lecture_monitoring.refresh_modal.completed_summary', [
                        'duration' => $this->refreshDurationLabel ?: __('lecture_monitoring.refresh_modal.duration_under_one'),
                        'total' => $this->refreshDurationLabel ?: __('lecture_monitoring.refresh_modal.duration_under_one'),
                        'user' => $this->refreshInitiatorName ?: __('lecture_monitoring.system_user'),
                    ])"
                />
            @elseif ($this->isRefreshing)
                <div style="font-size: 0.78rem; opacity: 0.75;">
                    {{ __('lecture_monitoring.refresh_modal.running_footer_hint', [
                        'user' => $this->refreshInitiatorName ?: __('lecture_monitoring.system_user'),
                    ]) }}
                </div>
            @endif
        </div>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                :disabled="$this->isRefreshing"
                wire:click="closeRefreshModal"
            >
                {{ __('lecture_monitoring.actions.close') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                :disabled="$this->isRefreshing"
                wire:click="reloadMonitoringPage"
            >
                {{ __('lecture_monitoring.actions.reload_data') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- ====================================================================== -->
    <!-- MODAL 3: DETAIL PERKULIAHAN (TAB 1) -->
    <!-- ====================================================================== -->
    <x-filament::modal id="lecture-monitoring-lecture-detail-modal" width="5xl">
        <x-slot name="heading">
            {{ $this->lectureDetailPayload['title'] ?? __('lecture_monitoring.detail_modals.lecture.default_title') }}
        </x-slot>

        <x-slot name="description">
            {{ $this->lectureDetailPayload['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->lectureDetailPayload['found'] ?? false)
            <div class="lm-detail-modal" data-lm-detail-modal="perkuliahan">
                <!-- Status Strip -->
                <div class="lm-surface-card" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                    <span style="font-size: 0.85rem; font-weight: 700;">
                        {{ __('lecture_monitoring.columns.readiness_score') }}
                    </span>
                    <x-filament::badge :color="$this->lectureDetailPayload['status_color']" size="md">
                        {{ $this->lectureDetailPayload['score_display'] }}
                    </x-filament::badge>
                </div>

                <!-- Classes & Lecturers + Attendance Recorded -->
                <div class="lm-detail-two-col">
                    <div style="display: grid; gap: 0.45rem; align-content: start;">
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecture.classes_lecturers_heading') }}
                        </h3>
                        <div class="lm-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 60%;">
                                    <col style="width: 20%;">
                                    <col style="width: 20%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 60%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 20%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_count') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 20%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_pct') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->lectureDetailPayload['classes_lecturers'] as $row)
                                        <tr wire:key="lm-lec-cl-{{ $row['key'] }}" class="fi-ta-row">
                                            <td>{{ $row['label'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $row['count'] }}</td>
                                            <td style="text-align: center;">
                                                @if ($row['pct_label'] !== '-')
                                                    <x-filament::badge :color="$row['color']" size="sm">{{ $row['pct_label'] }}</x-filament::badge>
                                                @else
                                                    <span style="opacity: 0.6;">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.45rem; align-content: start;">
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecture.attendance_heading') }}
                        </h3>
                        <div class="lm-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 60%;">
                                    <col style="width: 20%;">
                                    <col style="width: 20%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 60%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 20%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_count') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 20%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_pct') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->lectureDetailPayload['attendance_recorded'] as $row)
                                        <tr wire:key="lm-lec-att-{{ $row['key'] }}" class="fi-ta-row">
                                            <td>{{ $row['label'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $row['count'] }}</td>
                                            <td style="text-align: center;">
                                                @if ($row['pct_label'] !== '-')
                                                    <x-filament::badge :color="$row['color']" size="sm">{{ $row['pct_label'] }}</x-filament::badge>
                                                @else
                                                    <span style="opacity: 0.6;">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 6 Session Status Rows + 5 Timeliness Buckets -->
                <div class="lm-detail-two-col">
                    <div style="display: grid; gap: 0.45rem; align-content: start;">
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecture.sessions_heading') }}
                        </h3>
                        <div class="lm-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 75%;">
                                    <col style="width: 25%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 75%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 25%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_count') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->lectureDetailPayload['sessions'] as $row)
                                        <tr wire:key="lm-lec-sess-{{ $row['key'] }}" class="fi-ta-row">
                                            <td>{{ $row['label'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $row['count'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.45rem; align-content: start;">
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecture.timeliness_heading') }}
                        </h3>
                        <div class="lm-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 60%;">
                                    <col style="width: 18%;">
                                    <col style="width: 22%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 60%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 18%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_count') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 22%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_pct') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->lectureDetailPayload['attendance_timeliness'] as $row)
                                        <tr wire:key="lm-lec-time-{{ $row['key'] }}" class="fi-ta-row">
                                            <td>{{ $row['label'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $row['count'] }}</td>
                                            <td style="text-align: center;">
                                                <x-filament::badge :color="$row['color']" size="sm">{{ $row['pct_label'] }}</x-filament::badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Notes & Follow-Ups -->
                <div class="lm-detail-two-col">
                    <x-filament::callout
                        color="info"
                        icon="heroicon-o-information-circle"
                        :heading="__('lecture_monitoring.detail_modals.notes_heading')"
                    >
                        @if (! empty($this->lectureDetailPayload['notes']))
                            <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.25rem; font-size: 0.8125rem;">
                                @foreach ($this->lectureDetailPayload['notes'] as $note)
                                    <li>{{ $note }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p style="margin: 0; font-size: 0.8125rem;">{{ __('lecture_monitoring.detail_modals.no_notes') }}</p>
                        @endif
                    </x-filament::callout>

                    <x-filament::callout
                        :color="! empty($this->lectureDetailPayload['follow_ups']) ? 'warning' : 'success'"
                        :icon="! empty($this->lectureDetailPayload['follow_ups']) ? 'heroicon-o-clipboard-document-list' : 'heroicon-o-check-circle'"
                        :heading="__('lecture_monitoring.detail_modals.follow_ups_heading')"
                    >
                        @if (! empty($this->lectureDetailPayload['follow_ups']))
                            <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.25rem; font-size: 0.8125rem;">
                                @foreach ($this->lectureDetailPayload['follow_ups'] as $followUp)
                                    <li>{{ $followUp }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p style="margin: 0; font-size: 0.8125rem;">{{ __('lecture_monitoring.detail_modals.no_follow_ups') }}</p>
                        @endif
                    </x-filament::callout>
                </div>
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeLectureDetailModal"
            >
                {{ __('lecture_monitoring.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- ====================================================================== -->
    <!-- MODAL 4: DETAIL PENILAIAN (TAB 2) -->
    <!-- ====================================================================== -->
    <x-filament::modal id="lecture-monitoring-grading-detail-modal" width="5xl">
        <x-slot name="heading">
            {{ $this->gradingDetailPayload['title'] ?? __('lecture_monitoring.detail_modals.grading.default_title') }}
        </x-slot>

        <x-slot name="description">
            {{ $this->gradingDetailPayload['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->gradingDetailPayload['found'] ?? false)
            <div class="lm-detail-modal" data-lm-detail-modal="penilaian">
                <!-- Status Strip -->
                <div class="lm-surface-card" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                    <span style="font-size: 0.85rem; font-weight: 700;">
                        {{ __('lecture_monitoring.columns.grading_score') }}
                    </span>
                    <x-filament::badge :color="$this->gradingDetailPayload['status_color']" size="md">
                        {{ $this->gradingDetailPayload['score_display'] }}
                    </x-filament::badge>
                </div>

                <!-- 6 Classes & Grades Rows + Schedule -->
                <div class="lm-detail-two-col">
                    <div style="display: grid; gap: 0.45rem; align-content: start;">
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.grading.classes_grades_heading') }}
                        </h3>
                        <div class="lm-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 60%;">
                                    <col style="width: 18%;">
                                    <col style="width: 22%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 60%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 18%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_count') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 22%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_pct') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->gradingDetailPayload['classes_grades'] as $row)
                                        <tr wire:key="lm-grd-cg-{{ $row['key'] }}" class="fi-ta-row">
                                            <td>{{ $row['label'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $row['count'] }}</td>
                                            <td style="text-align: center;">
                                                @if ($row['pct_label'] !== '-')
                                                    <x-filament::badge :color="$row['color']" size="sm">{{ $row['pct_label'] }}</x-filament::badge>
                                                @else
                                                    <span style="opacity: 0.6;">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div style="display: grid; gap: 1rem; align-content: start;">
                        <!-- Grading Schedule -->
                        <div style="display: grid; gap: 0.45rem;">
                            <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                                {{ __('lecture_monitoring.detail_modals.grading.schedule_heading') }}
                            </h3>
                            <div class="lm-table-wrap">
                                <table class="fi-ta-table">
                                    <colgroup>
                                        <col style="width: 48%;">
                                        <col style="width: 52%;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="width: 48%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                            <th class="fi-ta-header-cell" style="width: 52%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_value') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="fi-ta-row">
                                            <td>{{ __('lecture_monitoring.detail_modals.grading.row_grading_schedule') }}</td>
                                            <td style="font-weight: 600;">{{ $this->gradingDetailPayload['grading_schedule']['schedule_label'] }}</td>
                                        </tr>
                                        <tr class="fi-ta-row">
                                            <td>{{ __('lecture_monitoring.detail_modals.grading.row_locked_dates') }}</td>
                                            <td style="font-weight: 600;">{{ $this->gradingDetailPayload['grading_schedule']['locked_dates_label'] }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Grade Distribution -->
                        <div style="display: grid; gap: 0.45rem;">
                            <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                                {{ __('lecture_monitoring.detail_modals.grading.distribution_heading') }}
                            </h3>
                            <div class="lm-table-wrap">
                                <table class="fi-ta-table">
                                    <colgroup>
                                        <col style="width: 34%;">
                                        <col style="width: 33%;">
                                        <col style="width: 33%;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="width: 34%; text-align: center;">{{ __('lecture_monitoring.detail_modals.grading.col_letter') }}</th>
                                            <th class="fi-ta-header-cell" style="width: 33%; text-align: center;">{{ __('lecture_monitoring.detail_modals.grading.col_students') }}</th>
                                            <th class="fi-ta-header-cell" style="width: 33%; text-align: center;">{{ __('lecture_monitoring.detail_modals.grading.col_share') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($this->gradingDetailPayload['grade_distribution']['rows'] as $gRow)
                                            <tr wire:key="lm-grd-letter-{{ $gRow['letter'] }}" class="fi-ta-row">
                                                <td style="text-align: center; font-weight: 700;">{{ $gRow['letter'] }}</td>
                                                <td style="text-align: center;">{{ $gRow['count'] }}</td>
                                                <td style="text-align: center;">{{ $gRow['percentage_label'] }}</td>
                                            </tr>
                                        @empty
                                            <tr class="fi-ta-row">
                                                <td colspan="3" style="text-align: center; opacity: 0.72;">
                                                    {{ __('lecture_monitoring.detail_modals.grading.distribution_empty') }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <p style="margin: 0; font-size: 0.75rem; opacity: 0.75;">
                                {{ $this->gradingDetailPayload['grade_distribution']['distribution_note'] }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Notes & Follow-Ups -->
                <div class="lm-detail-two-col">
                    <x-filament::callout
                        color="info"
                        icon="heroicon-o-information-circle"
                        :heading="__('lecture_monitoring.detail_modals.notes_heading')"
                    >
                        @if (! empty($this->gradingDetailPayload['notes']))
                            <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.25rem; font-size: 0.8125rem;">
                                @foreach ($this->gradingDetailPayload['notes'] as $note)
                                    <li>{{ $note }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p style="margin: 0; font-size: 0.8125rem;">{{ __('lecture_monitoring.detail_modals.no_notes') }}</p>
                        @endif
                    </x-filament::callout>

                    <x-filament::callout
                        :color="! empty($this->gradingDetailPayload['follow_ups']) ? 'warning' : 'success'"
                        :icon="! empty($this->gradingDetailPayload['follow_ups']) ? 'heroicon-o-clipboard-document-list' : 'heroicon-o-check-circle'"
                        :heading="__('lecture_monitoring.detail_modals.follow_ups_heading')"
                    >
                        @if (! empty($this->gradingDetailPayload['follow_ups']))
                            <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.25rem; font-size: 0.8125rem;">
                                @foreach ($this->gradingDetailPayload['follow_ups'] as $followUp)
                                    <li>{{ $followUp }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p style="margin: 0; font-size: 0.8125rem;">{{ __('lecture_monitoring.detail_modals.no_follow_ups') }}</p>
                        @endif
                    </x-filament::callout>
                </div>
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeGradingDetailModal"
            >
                {{ __('lecture_monitoring.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- ====================================================================== -->
    <!-- MODAL 5: DETAIL KEAKTIFAN DOSEN (TAB 4 — INCLUDES TUTUP FOOTER BUTTON) -->
    <!-- ====================================================================== -->
    <x-filament::modal id="lecture-monitoring-lecturer-detail-modal" width="5xl">
        <x-slot name="heading">
            {{ $this->lecturerDetailPayload['title'] ?? __('lecture_monitoring.detail_modals.lecturer.default_title') }}
        </x-slot>

        <x-slot name="description">
            {{ $this->lecturerDetailPayload['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->lecturerDetailPayload['found'] ?? false)
            <div class="lm-detail-modal" data-lm-detail-modal="keaktifandosen">
                <!-- Lecturer Activity Score Strip -->
                <div class="lm-surface-card" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                    <div style="display: grid; gap: 0.15rem;">
                        <span style="font-size: 0.85rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecturer.activity_score_label') }}
                        </span>
                        <span style="font-size: 0.78rem; opacity: 0.75;">
                            {{ $this->lecturerDetailPayload['study_program_label'] }}
                            @if (filled($this->lecturerDetailPayload['lecturer_identifier'] ?? null))
                                · {{ $this->lecturerDetailPayload['lecturer_identifier'] }}
                            @endif
                        </span>
                    </div>
                    <x-filament::badge :color="$this->lecturerDetailPayload['status_color']" size="md">
                        {{ $this->lecturerDetailPayload['activity_score_label'] }} · {{ $this->lecturerDetailPayload['status_label'] }}
                    </x-filament::badge>
                </div>

                <!-- Lecture Sessions (5 Rows) + Edlink Usage (2 Rows) -->
                <div class="lm-detail-two-col">
                    <div style="display: grid; gap: 0.45rem; align-content: start;">
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecturer.sessions_heading') }}
                        </h3>
                        <div class="lm-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 58%;">
                                    <col style="width: 20%;">
                                    <col style="width: 22%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 58%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 20%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_count') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 22%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_pct') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->lecturerDetailPayload['lecture_sessions'] as $row)
                                        <tr wire:key="lm-dsn-sess-{{ $row['key'] }}" class="fi-ta-row">
                                            <td>{{ $row['label'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $row['count'] }}</td>
                                            <td style="text-align: center;">
                                                @if ($row['pct_label'] !== '-')
                                                    <x-filament::badge :color="$row['color']" size="sm">{{ $row['pct_label'] }}</x-filament::badge>
                                                @else
                                                    <span style="opacity: 0.6;">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div style="display: grid; gap: 0.45rem; align-content: start;">
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecturer.edlink_heading') }}
                        </h3>
                        <div class="lm-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 62%;">
                                    <col style="width: 38%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 62%; text-align: left;">{{ __('lecture_monitoring.detail_modals.col_indicator') }}</th>
                                        <th class="fi-ta-header-cell" style="width: 38%; text-align: center;">{{ __('lecture_monitoring.detail_modals.col_value') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="fi-ta-row">
                                        <td>{{ __('lecture_monitoring.detail_modals.lecturer.row_edlink_closed') }}</td>
                                        <td style="text-align: center; font-weight: 700;">
                                            {{ $this->lecturerDetailPayload['edlink_usage']['closed_count'] }}
                                            <span style="opacity: 0.72; font-weight: 500;">
                                                ({{ $this->lecturerDetailPayload['edlink_usage']['closed_pct_label'] }})
                                            </span>
                                        </td>
                                    </tr>
                                    <tr class="fi-ta-row">
                                        <td>{{ __('lecture_monitoring.detail_modals.lecturer.row_edlink_active') }}</td>
                                        <td style="text-align: center;">
                                            <x-filament::badge :color="$this->lecturerDetailPayload['edlink_usage']['active_color']" size="sm">
                                                {{ $this->lecturerDetailPayload['edlink_usage']['active_label'] }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Taught Classes Full-Width 7-Column Table -->
                <div style="display: grid; gap: 0.45rem;">
                    <div>
                        <h3 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                            {{ __('lecture_monitoring.detail_modals.lecturer.taught_classes_heading') }}
                        </h3>
                        <p style="margin: 0.15rem 0 0 0; font-size: 0.78rem; opacity: 0.75;">
                            {{ $this->lecturerDetailPayload['taught_classes_subtitle'] }}
                        </p>
                    </div>

                    <div class="lm-table-wrap">
                        <table class="fi-ta-table">
                            <colgroup>
                                <col style="width: 34%;">
                                <col style="width: 9%;">
                                <col style="width: 8%;">
                                <col style="width: 14%;">
                                <col style="width: 12%;">
                                <col style="width: 12%;">
                                <col style="width: 11%;">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="width: 34%; text-align: left;">{{ __('lecture_monitoring.detail_modals.lecturer.col_course') }}</th>
                                    <th class="fi-ta-header-cell" style="width: 9%; text-align: center;">{{ __('lecture_monitoring.detail_modals.lecturer.col_class') }}</th>
                                    <th class="fi-ta-header-cell" style="width: 8%; text-align: center;">{{ __('lecture_monitoring.detail_modals.lecturer.col_credits') }}</th>
                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('lecture_monitoring.detail_modals.lecturer.col_sessions') }}</th>
                                    <th class="fi-ta-header-cell" style="width: 12%; text-align: center;">{{ __('lecture_monitoring.detail_modals.lecturer.col_self_closed') }}</th>
                                    <th class="fi-ta-header-cell" style="width: 12%; text-align: center;">{{ __('lecture_monitoring.detail_modals.lecturer.col_attendance') }}</th>
                                    <th class="fi-ta-header-cell" style="width: 11%; text-align: center;">{{ __('lecture_monitoring.detail_modals.lecturer.col_edlink') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->lecturerDetailPayload['taught_classes'] as $cRow)
                                    <tr wire:key="lm-dsn-cls-{{ $cRow['class_id'] }}" class="fi-ta-row">
                                        <td>
                                            <div style="font-weight: 600;">{{ $cRow['course_name'] }}</div>
                                            <div style="font-size: 0.74rem; opacity: 0.72;">{{ $cRow['course_code'] }}</div>
                                        </td>
                                        <td style="text-align: center; font-weight: 600;">{{ $cRow['class_name'] }}</td>
                                        <td style="text-align: center;">{{ $cRow['credits'] }}</td>
                                        <td style="text-align: center;">
                                            <div style="font-weight: 600;">{{ $cRow['sessions_label'] }}</div>
                                            <div style="font-size: 0.74rem; opacity: 0.72;">{{ $cRow['sessions_pct'] }}</div>
                                        </td>
                                        <td style="text-align: center;">
                                            <x-filament::badge :color="$cRow['self_closed_color']" size="sm">{{ $cRow['self_closed_pct'] }}</x-filament::badge>
                                        </td>
                                        <td style="text-align: center;">
                                            <x-filament::badge :color="$cRow['attendance_color']" size="sm">{{ $cRow['attendance_pct'] }}</x-filament::badge>
                                        </td>
                                        <td style="text-align: center;">{{ $cRow['edlink_label'] }}</td>
                                    </tr>
                                @empty
                                    <tr class="fi-ta-row">
                                        <td colspan="7" style="text-align: center; opacity: 0.72;">
                                            {{ __('lecture_monitoring.detail_modals.lecturer.empty_classes') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeLecturerDetailModal"
            >
                {{ __('lecture_monitoring.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
