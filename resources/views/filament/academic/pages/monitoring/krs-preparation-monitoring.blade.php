<x-filament-panels::page>
    <!-- SIM Akademik Monitoring > Persiapan KRS (monitoring-krs); 100% native Filament 5 surfaces, logic-free Blade -->
    <style>
        .krs-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 640px) {
            .krs-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .krs-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .krs-two-col-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 1024px) {
            .krs-two-col-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .krs-kpi-card {
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.2);
            padding: 0.85rem 1rem;
            display: grid;
            gap: 0.25rem;
            min-width: 0;
            background: rgba(148, 163, 184, 0.05);
        }
        .krs-surface-card {
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.2);
            padding: 0.9rem 1rem;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            background: rgba(148, 163, 184, 0.04);
        }
        .krs-muted-link-btn {
            background: transparent;
            border: none;
            padding: 0;
            font: inherit;
            color: inherit;
            text-decoration: underline;
            text-decoration-style: dotted;
            opacity: 0.65;
            cursor: not-allowed;
        }
        .krs-modal-tabs-scroll {
            overflow-x: auto;
            max-width: 100%;
            min-width: 0;
            width: 100%;
            padding-bottom: 0.15rem;
        }
        .krs-modal-tabs-scroll .fi-tabs {
            width: max-content;
            min-width: 100%;
        }
        .krs-modal-tabs-scroll .fi-tabs-item.fi-active {
            background-color: rgba(37, 99, 235, 0.12);
            color: var(--primary-600);
        }
        .dark .krs-modal-tabs-scroll .fi-tabs-item.fi-active {
            background-color: rgba(59, 130, 246, 0.2);
            color: var(--primary-400);
        }
        .krs-ext-link {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            color: var(--primary-600);
            font-weight: 600;
            text-decoration: none;
            line-height: 1.35;
        }
        .krs-ext-link:hover {
            text-decoration: underline;
        }
        .dark .krs-ext-link {
            color: var(--primary-400);
        }
        .dark .krs-todo-chips span {
            color: #FBBF24 !important;
            border-color: rgba(251, 191, 36, 0.45) !important;
            background: rgba(245, 158, 11, 0.14) !important;
        }
        .krs-kv-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.48rem 0;
            border-bottom: 1px solid rgba(128, 128, 128, 0.14);
            font-size: 0.8125rem;
        }
        .krs-kv-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .krs-kv-row:first-child {
            padding-top: 0;
        }
        .krs-funnel-track {
            width: 100%;
            height: 0.62rem;
            border-radius: 9999px;
            background: rgba(148, 163, 184, 0.22);
            overflow: hidden;
        }
        .krs-funnel-fill {
            height: 100%;
            border-radius: 9999px;
            background: var(--primary-600, #2563EB);
        }
        .dark .krs-funnel-fill {
            background: var(--primary-400, #60A5FA);
        }
        .krs-text-danger {
            color: #DC2626;
        }
        .dark .krs-text-danger {
            color: #F87171;
        }
        /* Scoped full-width layout & table geometry strictly for Detail Persiapan KRS modal */
        .krs-detail-modal,
        .krs-detail-modal * {
            box-sizing: border-box;
        }
        .krs-detail-modal {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        .krs-detail-modal .krs-table-wrap {
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            box-sizing: border-box;
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
        }
        .krs-detail-modal table {
            display: table;
            width: 100%;
            min-width: 100%;
            border-collapse: collapse;
        }
        .krs-detail-modal table th.fi-ta-header-cell {
            padding: 0.55rem 0.75rem;
            font-size: 0.73rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            vertical-align: middle;
            border-bottom: 1px solid rgba(128, 128, 128, 0.2);
            background: rgba(148, 163, 184, 0.08);
        }
        .krs-detail-modal table td {
            padding: 0.55rem 0.75rem;
            vertical-align: middle;
        }
        .krs-detail-modal table tr.fi-ta-row {
            border-top: 1px solid rgba(128, 128, 128, 0.14);
        }
    </style>

    <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Top 2-Column Reactive Filter Card -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- Summary Header Banner (Clean Neutral/Semantic Filament 5 Surface, Light & Dark Safe) -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-filament::section compact>
                <div class="min-w-0 w-full max-w-full" style="display: grid; gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
                    <!-- Banner Top Row: Title & Subtitle (Left) + 4 Disabled Placeholder Action Buttons (Right) -->
                    <div class="min-w-0 w-full max-w-full" style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 0.85rem; min-width: 0; width: 100%; max-width: 100%;">
                        <div class="min-w-0 flex-1" style="display: grid; gap: 0.3rem; min-width: 0; flex: 1 1 18rem;">
                            <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.45rem;">
                                <h2 style="margin: 0; font-size: 1.05rem; font-weight: 700; line-height: 1.3;">
                                    {{ __('krs_preparation.banner.heading') }}
                                </h2>
                                <span
                                    title="{{ __('krs_preparation.banner.help_tooltip') }}"
                                    aria-label="{{ __('krs_preparation.banner.help_tooltip') }}"
                                    style="display: inline-flex; align-items: center; justify-content: center; width: 1.15rem; height: 1.15rem; border-radius: 9999px; border: 1px solid rgba(128, 128, 128, 0.38); font-size: 0.7rem; font-weight: 700; opacity: 0.75; cursor: help;"
                                >
                                    ?
                                </span>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; font-size: 0.8rem; opacity: 0.78; line-height: 1.45;">
                                <span>{{ __('krs_preparation.banner.subtitle_period', ['code' => $this->summaryStats['period_code']]) }}</span>
                                <span>·</span>
                                <span>{{ __('krs_preparation.banner.subtitle_threshold') }}</span>
                                <span>·</span>
                                <button
                                    type="button"
                                    disabled
                                    title="{{ __('krs_preparation.disabled_tooltip') }}"
                                    class="krs-muted-link-btn"
                                >
                                    {{ __('krs_preparation.banner.scoring_rules_link') }}
                                </button>
                                <span>·</span>
                                <span>
                                    {{ __('krs_preparation.banner.data_as_of', ['timestamp' => $this->summaryStats['data_timestamp']]) }}
                                </span>
                            </div>
                        </div>

                        <!-- Banner Action Buttons: Ringkasan, Proyeksi Kelas, Cetak Laporan, Perbarui Data active -->
                        <div class="shrink-0" style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                            <x-filament::button
                                type="button"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-document-text"
                                wire:click="openSummaryModal"
                            >
                                {{ __('krs_preparation.actions.summary') }}
                            </x-filament::button>

                            <x-filament::button
                                tag="a"
                                :href="$this->classProjectionUrl"
                                target="_blank"
                                rel="noopener"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-presentation-chart-bar"
                            >
                                {{ __('krs_preparation.actions.class_projection') }}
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
                                {{ __('krs_preparation.actions.print_report') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                size="sm"
                                color="primary"
                                icon="heroicon-o-arrow-path"
                                wire:click="openRefreshConfirmModal"
                            >
                                {{ __('krs_preparation.actions.refresh_data') }}
                            </x-filament::button>
                        </div>
                    </div>

                    <!-- 4 KPI Blocks -->
                    <div class="krs-kpi-grid">
                        <div class="krs-kpi-card">
                            <span style="font-size: 1.5rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->summaryStats['progress_pct'] }}
                            </span>
                            <span style="font-size: 0.8rem; opacity: 0.78;">
                                {{ __('krs_preparation.banner.kpi_progress') }}
                            </span>
                        </div>

                        <div class="krs-kpi-card">
                            <span style="font-size: 1.5rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->summaryStats['total_prodi_count'] }}
                            </span>
                            <span style="font-size: 0.8rem; opacity: 0.78;">
                                {{ __('krs_preparation.banner.kpi_total_prodi') }}
                            </span>
                        </div>

                        <div class="krs-kpi-card">
                            <span style="font-size: 1.5rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums; color: #D97706;">
                                {{ $this->summaryStats['less_ready_count'] }}
                            </span>
                            <span style="font-size: 0.8rem; opacity: 0.78;">
                                {{ __('krs_preparation.banner.kpi_less_ready') }}
                            </span>
                        </div>

                        <div class="krs-kpi-card">
                            <span style="font-size: 1.5rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums; color: #DC2626;">
                                {{ $this->summaryStats['not_ready_count'] }}
                            </span>
                            <span style="font-size: 0.8rem; opacity: 0.78;">
                                {{ __('krs_preparation.banner.kpi_not_ready') }}
                            </span>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        </div>

        <!-- Native Filament 5 11-Column Collapsible Faculty-Grouped Table -->
        <div class="min-w-0 w-full max-w-full" data-krs-preparation-table style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        <div class="min-w-0 w-full max-w-full" style="font-size: 0.76rem; opacity: 0.7; min-width: 0; width: 100%; max-width: 100%;">
            {{ __('krs_preparation.table.row_click_hint') }}
        </div>
    </div>

    <!-- ROW-CLICK MODAL: DETAIL PERSIAPAN KRS (4 HORIZONTAL NATIVE TABS, FULL-WIDTH SCOPED CSS) -->
    <x-filament::modal id="krs-preparation-detail-modal" width="6xl">
        <x-slot name="heading">
            {{ $this->selectedProgramDetail['title'] ?? __('krs_preparation.modal.default_title') }}
        </x-slot>

        <x-slot name="description">
            {{ $this->selectedProgramDetail['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->selectedProgramDetail['found'] ?? false)
            <div class="krs-detail-modal min-w-0 w-full max-w-full">
                <!-- Modal Summary Status Strip -->
                <div class="min-w-0 w-full max-w-full" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 0.9rem; border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); background: rgba(148, 163, 184, 0.05);">
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.55rem; min-width: 0;">
                        <x-filament::badge :color="$this->selectedProgramDetail['conclusion_color']" size="sm">
                            {{ $this->selectedProgramDetail['conclusion_label'] }}
                        </x-filament::badge>

                        <span style="font-size: 0.8125rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                            {{ $this->selectedProgramDetail['summary_inline'] }}
                        </span>
                    </div>
                </div>

                <!-- 4 Horizontal Native Filament 5 Tabs -->
                <div class="krs-modal-tabs-scroll">
                    <x-filament::tabs>
                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_KESIAPAN"
                            wire:click="switchModalTab('kesiapan')"
                        >
                            {{ __('krs_preparation.modal.tabs.kesiapan') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_MAHASISWA"
                            wire:click="switchModalTab('mahasiswa')"
                        >
                            {{ __('krs_preparation.modal.tabs.mahasiswa') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_KELAS_KURIKULUM"
                            wire:click="switchModalTab('kelas_kurikulum')"
                        >
                            {{ __('krs_preparation.modal.tabs.kelas_kurikulum') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_TINDAKAN"
                            :badge="$this->selectedProgramDetail['action_count']"
                            :badge-color="($this->selectedProgramDetail['action_count'] ?? 0) > 0 ? 'warning' : 'success'"
                            wire:click="switchModalTab('tindakan')"
                        >
                            {{ __('krs_preparation.modal.tabs.tindakan') }}
                        </x-filament::tabs.item>
                    </x-filament::tabs>
                </div>

                <!-- ================================================================ -->
                <!-- TAB 1: KESIAPAN (Full-Width 5-Column Flat Table) -->
                <!-- ================================================================ -->
                @if ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_KESIAPAN)
                    <div data-krs-tab="kesiapan" style="display: grid; gap: 0.65rem; min-width: 0; width: 100%;">
                        <div class="krs-table-wrap">
                            <table class="fi-ta-table">
                                <colgroup>
                                    <col style="width: 40%;">
                                    <col style="width: 11%;">
                                    <col style="width: 10%;">
                                    <col style="width: 13%;">
                                    <col style="width: 26%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 40%; text-align: left;">
                                            {{ __('krs_preparation.modal.kesiapan.col_indicator') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 11%; text-align: center;">
                                            {{ __('krs_preparation.modal.kesiapan.col_fulfilled') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">
                                            {{ __('krs_preparation.modal.kesiapan.col_total') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 13%; text-align: center;">
                                            {{ __('krs_preparation.modal.kesiapan.col_percentage') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 26%; text-align: right;">
                                            {{ __('krs_preparation.modal.kesiapan.col_source_page') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->selectedProgramDetail['kesiapan']['groups'] as $group)
                                        <tr
                                            wire:key="krs-kesiapan-group-{{ $group['key'] }}"
                                            style="background: rgba(148, 163, 184, 0.11); border-top: 1px solid rgba(128, 128, 128, 0.2);"
                                        >
                                            <td colspan="3" style="padding: 0.55rem 0.9rem; font-size: 0.8125rem; font-weight: 700;">
                                                <span>{{ $group['title'] }}</span>
                                                @if (filled($group['note'] ?? null))
                                                    <span style="font-weight: 400; font-size: 0.76rem; opacity: 0.72; margin-left: 0.25rem;">
                                                        {{ $group['note'] }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td style="text-align: center; padding: 0.55rem 0.75rem;">
                                                <x-filament::badge :color="$group['score_color']" size="sm">
                                                    {{ $group['score_label'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="padding: 0.55rem 0.9rem;"></td>
                                        </tr>

                                        @foreach ($group['rows'] as $row)
                                            <tr
                                                wire:key="krs-kesiapan-row-{{ $group['key'] }}-{{ $loop->index }}"
                                                class="fi-ta-row"
                                            >
                                                <td style="padding: 0.6rem 0.9rem; font-size: 0.8125rem; font-weight: 500;">
                                                    {{ $row['indicator'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                                    {{ $row['fulfilled'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; opacity: 0.8; font-variant-numeric: tabular-nums;">
                                                    {{ $row['total'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.6rem 0.75rem;">
                                                    <x-filament::badge :color="$row['pct_color']" size="sm">
                                                        {{ $row['pct_label'] }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="text-align: right; padding: 0.6rem 0.9rem; font-size: 0.8rem;">
                                                    @if (filled($row['link_url'] ?? null))
                                                        <a
                                                            href="{{ $row['link_url'] }}"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="krs-ext-link"
                                                        >
                                                            <span>{{ $row['link_label'] }}</span>
                                                            <x-filament::icon
                                                                icon="heroicon-m-arrow-top-right-on-square"
                                                                class="h-3.5 w-3.5 shrink-0"
                                                            />
                                                        </a>
                                                    @else
                                                        <span style="opacity: 0.65;">{{ $row['link_label'] }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <p style="margin: 0; font-size: 0.75rem; opacity: 0.74; line-height: 1.45;">
                            {{ $this->selectedProgramDetail['kesiapan']['footnote'] }}
                        </p>
                    </div>

                <!-- ================================================================ -->
                <!-- TAB 2: MAHASISWA (6-Step Funnel, AKM Status, Advisor & Blocks, Prev Table) -->
                <!-- ================================================================ -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_MAHASISWA)
                    <div data-krs-tab="mahasiswa" style="display: grid; gap: 1rem; min-width: 0; width: 100%;">
                        <!-- 6-Step Horizontal Progress Funnel -->
                        <div class="krs-surface-card" style="display: grid; gap: 0.7rem;">
                            <h3 style="margin: 0; font-size: 0.88rem; font-weight: 700;">
                                {{ __('krs_preparation.modal.mahasiswa.funnel_heading') }}
                            </h3>

                            <div style="display: grid; gap: 0.6rem;">
                                @foreach ($this->selectedProgramDetail['mahasiswa']['funnel_steps'] as $step)
                                    <div wire:key="krs-funnel-{{ $loop->index }}" style="display: grid; gap: 0.25rem;">
                                        <div style="display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 0.5rem; font-size: 0.8rem;">
                                            <span style="font-weight: 600;">{{ $step['label'] }}</span>
                                            <div style="display: inline-flex; align-items: baseline; gap: 0.45rem; font-variant-numeric: tabular-nums;">
                                                <span style="font-weight: 700;">{{ $step['count'] }}</span>
                                                <span style="opacity: 0.72;">({{ $step['pct_label'] }})</span>
                                                @if ($step['has_negative_delta'])
                                                    <span class="krs-text-danger" style="font-size: 0.74rem; font-weight: 700;">
                                                        {{ $step['delta'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="krs-funnel-track">
                                            <div class="krs-funnel-fill" style="width: {{ $step['bar_width_pct'] }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 2-Column Details: Status AKM + Dosen PA & Cekal -->
                        <div class="krs-two-col-grid">
                            <div class="krs-surface-card" style="display: grid; gap: 0.5rem; align-content: start;">
                                <h3 style="margin: 0; font-size: 0.88rem; font-weight: 700;">
                                    {{ __('krs_preparation.modal.mahasiswa.akm_status_heading') }}
                                </h3>

                                <div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.akm_active') }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->selectedProgramDetail['mahasiswa']['akm_status']['active'] }}
                                        </span>
                                    </div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.akm_inactive') }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->selectedProgramDetail['mahasiswa']['akm_status']['inactive'] }}
                                        </span>
                                    </div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.akm_leave') }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->selectedProgramDetail['mahasiswa']['akm_status']['leave'] }}
                                        </span>
                                    </div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.akm_active_without') }}</span>
                                        <span
                                            class="{{ $this->selectedProgramDetail['mahasiswa']['akm_status']['active_without_akm'] > 0 ? 'krs-text-danger' : '' }}"
                                            style="font-weight: 700; font-variant-numeric: tabular-nums;"
                                        >
                                            {{ $this->selectedProgramDetail['mahasiswa']['akm_status']['active_without_akm'] }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="krs-surface-card" style="display: grid; gap: 0.5rem; align-content: start;">
                                <h3 style="margin: 0; font-size: 0.88rem; font-weight: 700;">
                                    {{ __('krs_preparation.modal.mahasiswa.advisor_blocks_heading') }}
                                </h3>

                                <div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.advisor_count') }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->selectedProgramDetail['mahasiswa']['advisor_and_blocks']['advisor_count'] }}
                                        </span>
                                    </div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.advisor_avg') }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->selectedProgramDetail['mahasiswa']['advisor_and_blocks']['avg_students_per_advisor'] }}
                                        </span>
                                    </div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.advisor_max') }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $this->selectedProgramDetail['mahasiswa']['advisor_and_blocks']['max_advisor_load'] }}
                                        </span>
                                    </div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.blocked_finance') }}</span>
                                        <span
                                            class="{{ $this->selectedProgramDetail['mahasiswa']['advisor_and_blocks']['blocked_finance'] > 0 ? 'krs-text-danger' : '' }}"
                                            style="font-weight: 700; font-variant-numeric: tabular-nums;"
                                        >
                                            {{ $this->selectedProgramDetail['mahasiswa']['advisor_and_blocks']['blocked_finance'] }}
                                        </span>
                                    </div>
                                    <div class="krs-kv-row">
                                        <span style="opacity: 0.78;">{{ __('krs_preparation.modal.mahasiswa.blocked_academic') }}</span>
                                        <span
                                            class="{{ $this->selectedProgramDetail['mahasiswa']['advisor_and_blocks']['blocked_academic'] > 0 ? 'krs-text-danger' : '' }}"
                                            style="font-weight: 700; font-variant-numeric: tabular-nums;"
                                        >
                                            {{ $this->selectedProgramDetail['mahasiswa']['advisor_and_blocks']['blocked_academic'] }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Dibanding Periode Lalu (4-Column Full-Width Table: 52% / 16% / 16% / 16%) -->
                        <div style="display: grid; gap: 0.5rem; min-width: 0; width: 100%;">
                            <h3 style="margin: 0; font-size: 0.88rem; font-weight: 700;">
                                {{ __('krs_preparation.modal.mahasiswa.prev_heading') }}
                            </h3>

                            <div class="krs-table-wrap">
                                <table class="fi-ta-table">
                                    <colgroup>
                                        <col style="width: 52%;">
                                        <col style="width: 16%;">
                                        <col style="width: 16%;">
                                        <col style="width: 16%;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="width: 52%; text-align: left;">
                                                {{ __('krs_preparation.modal.mahasiswa.col_indicator') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 16%; text-align: center;">
                                                {{ __('krs_preparation.modal.mahasiswa.col_prev') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 16%; text-align: center;">
                                                {{ __('krs_preparation.modal.mahasiswa.col_curr') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 16%; text-align: center;">
                                                {{ __('krs_preparation.modal.mahasiswa.col_ratio') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->selectedProgramDetail['mahasiswa']['prev_comparison'] as $comp)
                                            <tr wire:key="krs-prev-comp-{{ $loop->index }}" class="fi-ta-row">
                                                <td style="padding: 0.6rem 0.9rem; font-size: 0.8125rem; font-weight: 500;">
                                                    {{ $comp['indicator'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums; opacity: 0.8;">
                                                    {{ $comp['prev'] }}
                                                </td>
                                                <td
                                                    class="{{ $comp['increased'] ? 'krs-text-danger' : '' }}"
                                                    style="text-align: center; padding: 0.6rem 0.75rem; font-size: 0.8125rem; font-weight: 700; font-variant-numeric: tabular-nums;"
                                                >
                                                    {{ $comp['curr'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.6rem 0.75rem;">
                                                    <x-filament::badge :color="$comp['ratio_color']" size="sm">
                                                        {{ $comp['ratio_label'] }}
                                                    </x-filament::badge>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <!-- ================================================================ -->
                <!-- TAB 3: KELAS & KURIKULUM (2-Column Surface Cards) -->
                <!-- ================================================================ -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_KELAS_KURIKULUM)
                    <div data-krs-tab="kelas-kurikulum" class="krs-two-col-grid">
                        <!-- Left Card: Kelas -->
                        <div class="krs-surface-card" style="display: grid; gap: 0.5rem; align-content: start;">
                            <h3 style="margin: 0; font-size: 0.88rem; font-weight: 700;">
                                {{ __('krs_preparation.modal.kelas_kurikulum.class_heading') }}
                            </h3>

                            <div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.classes_prev_curr') }}</span>
                                    <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kelas']['classes_prev_curr'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.classes_ratio') }}</span>
                                    <x-filament::badge :color="$this->selectedProgramDetail['kelas_kurikulum']['kelas']['classes_ratio_color']" size="sm">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kelas']['classes_ratio_pct'] }}
                                    </x-filament::badge>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.classes_without_lecturer') }}</span>
                                    <span
                                        class="{{ $this->selectedProgramDetail['kelas_kurikulum']['kelas']['classes_without_lecturer'] > 0 ? 'krs-text-danger' : '' }}"
                                        style="font-weight: 700; font-variant-numeric: tabular-nums;"
                                    >
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kelas']['classes_without_lecturer'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.capacity_vs_akm') }}</span>
                                    <span style="font-weight: 700; font-variant-numeric: tabular-nums; text-align: right;">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kelas']['capacity_vs_akm'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.full_classes') }}</span>
                                    <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kelas']['full_classes'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.krs_date_range') }}</span>
                                    <span style="font-weight: 600; text-align: right;">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kelas']['krs_date_range'] }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Right Card: Kurikulum & Sistem Kuliah -->
                        <div class="krs-surface-card" style="display: grid; gap: 0.5rem; align-content: start;">
                            <h3 style="margin: 0; font-size: 0.88rem; font-weight: 700;">
                                {{ __('krs_preparation.modal.kelas_kurikulum.curriculum_heading') }}
                            </h3>

                            <div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.class_curricula') }}</span>
                                    <span style="font-weight: 700; text-align: right;">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kurikulum']['class_curricula'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.advised_student_curricula') }}</span>
                                    <span style="font-weight: 700; text-align: right;">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kurikulum']['advised_student_curricula'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.unmatched_student_curricula') }}</span>
                                    <span
                                        class="{{ $this->selectedProgramDetail['kelas_kurikulum']['kurikulum']['has_unmatched_student_curricula'] ? 'krs-text-danger' : '' }}"
                                        style="font-weight: 700; text-align: right;"
                                    >
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kurikulum']['unmatched_student_curricula'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.class_study_systems') }}</span>
                                    <span style="font-weight: 700; text-align: right;">
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kurikulum']['class_study_systems'] }}
                                    </span>
                                </div>
                                <div class="krs-kv-row">
                                    <span style="opacity: 0.78;">{{ __('krs_preparation.modal.kelas_kurikulum.unmatched_student_study_systems') }}</span>
                                    <span
                                        class="{{ $this->selectedProgramDetail['kelas_kurikulum']['kurikulum']['has_unmatched_student_study_systems'] ? 'krs-text-danger' : '' }}"
                                        style="font-weight: 700; text-align: right;"
                                    >
                                        {{ $this->selectedProgramDetail['kelas_kurikulum']['kurikulum']['unmatched_student_study_systems'] }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- ================================================================ -->
                <!-- TAB 4: TINDAKAN (Numbered Warning Action Cards or Green Callout) -->
                <!-- ================================================================ -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage::MODAL_TAB_TINDAKAN)
                    <div data-krs-tab="tindakan" style="display: grid; gap: 0.75rem; min-width: 0; width: 100%;">
                        <h3 style="margin: 0; font-size: 0.9rem; font-weight: 700;">
                            {{ __('krs_preparation.modal.tindakan.heading') }}
                        </h3>

                        @if ($this->selectedProgramDetail['tindakan'] === [])
                            <x-filament::callout
                                color="success"
                                icon="heroicon-o-check-circle"
                                :heading="__('krs_preparation.modal.tindakan.all_clear_heading')"
                                :description="__('krs_preparation.modal.tindakan.all_clear_description')"
                            />
                        @else
                            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.75rem; min-width: 0; width: 100%;">
                                @foreach ($this->selectedProgramDetail['tindakan'] as $actionItem)
                                    <div wire:key="krs-action-{{ $actionItem['number'] }}" style="width: 100%; min-width: 0;">
                                        <x-filament::callout
                                            color="warning"
                                            icon="heroicon-o-exclamation-triangle"
                                            :heading="$actionItem['numbered_title']"
                                            :description="$actionItem['description']"
                                        >
                                            <x-slot name="footer">
                                                <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; font-size: 0.8rem;">
                                                    @if (filled($actionItem['link_url'] ?? null))
                                                        <a
                                                            href="{{ $actionItem['link_url'] }}"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="krs-ext-link"
                                                        >
                                                            <span>{{ $actionItem['link_label'] }}</span>
                                                            <x-filament::icon
                                                                icon="heroicon-m-arrow-top-right-on-square"
                                                                class="h-3.5 w-3.5 shrink-0"
                                                            />
                                                        </a>
                                                    @else
                                                        <span style="opacity: 0.7;">{{ $actionItem['link_label'] }}</span>
                                                    @endif
                                                </div>
                                            </x-slot>
                                        </x-filament::callout>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeDetailModal"
            >
                {{ __('krs_preparation.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 2: RINGKASAN PERSIAPAN KRS -->
    <x-filament::modal id="krs-preparation-summary-modal" width="2xl">
        <x-slot name="heading">
            {{ $this->summaryModalData['title'] }}
        </x-slot>

        <x-slot name="description">
            {{ $this->summaryModalData['subtitle'] }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <x-filament::section compact :heading="__('krs_preparation.summary_modal.conditions_heading')">
                <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                    @foreach ($this->summaryModalData['conditions'] as $condition)
                        <li wire:key="krs-summary-cond-{{ $loop->index }}">{{ $condition }}</li>
                    @endforeach
                </ul>
            </x-filament::section>

            <x-filament::section compact :heading="$this->summaryModalData['attention_heading']">
                @if (! empty($this->summaryModalData['attention_items']))
                    <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                        @foreach ($this->summaryModalData['attention_items'] as $item)
                            <li wire:key="krs-summary-attn-{{ $loop->index }}">{{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p style="margin: 0; font-size: 0.875rem; opacity: 0.78;">
                        {{ $this->summaryModalData['attention_empty'] }}
                    </p>
                @endif
            </x-filament::section>

            <x-filament::section compact :heading="__('krs_preparation.summary_modal.recommendations_heading')">
                @if (! empty($this->summaryModalData['recommendations']))
                    <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                        @foreach ($this->summaryModalData['recommendations'] as $recommendation)
                            <li wire:key="krs-summary-rec-{{ $loop->index }}">{{ $recommendation }}</li>
                        @endforeach
                    </ul>
                @else
                    <p style="margin: 0; font-size: 0.875rem; opacity: 0.78;">
                        {{ $this->summaryModalData['recommendations_empty'] }}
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
                    {{ __('krs_preparation.actions.copy') }}
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    :href="$this->summaryModalData['print_summary_url']"
                    target="_blank"
                    rel="noopener"
                    color="info"
                    icon="heroicon-o-printer"
                >
                    {{ __('krs_preparation.actions.print') }}
                </x-filament::button>

                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="closeSummaryModal"
                >
                    {{ __('krs_preparation.actions.close') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 3A: KONFIRMASI PERBARUI DATA PERSIAPAN KRS -->
    <x-filament::modal
        id="krs-preparation-refresh-confirm-modal"
        width="md"
        alignment="center"
        icon="heroicon-o-arrow-path"
        icon-color="primary"
    >
        <x-slot name="heading">
            {{ __('krs_preparation.refresh_confirm_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('krs_preparation.refresh_confirm_modal.description') }}
        </x-slot>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeRefreshConfirmModal"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('krs_preparation.actions.cancel') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                wire:click="confirmAndStartRefresh"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('krs_preparation.actions.continue') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 3: PERBARUI DATA MONITORING PERSIAPAN KRS (2 SEQUENTIAL STEPS) -->
    <x-filament::modal id="krs-preparation-refresh-modal" width="lg" :close-by-clicking-away="false">
        <x-slot name="heading">
            {{ __('krs_preparation.refresh_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('krs_preparation.refresh_modal.description') }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <!-- Live Progress Bar (0% -> 50% -> 100%, green when completed) -->
            <div style="display: grid; gap: 0.35rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8125rem; font-weight: 600;">
                    <span>{{ __('krs_preparation.refresh_modal.progress_label') }}</span>
                    <span style="font-variant-numeric: tabular-nums;">{{ $this->refreshProgress }}%</span>
                </div>
                <div style="width: 100%; height: 0.625rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                    <div style="width: {{ $this->refreshProgress }}%; height: 100%; background: {{ $this->refreshCompleted ? '#16A34A' : 'var(--primary-600)' }}; transition: width 180ms ease;"></div>
                </div>
            </div>

            <!-- 2 Steps Checklist with Spinning Active Icon & Green Check + Duration -->
            <div style="display: grid; gap: 0.5rem;">
                @foreach ($this->refreshStepsView as $step)
                    <div
                        wire:key="krs-refresh-step-{{ $step['index'] }}"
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
                                {{ $step['number'] }}. {{ $step['label'] }}
                            </span>
                        </div>

                        <span style="font-size: 0.75rem; font-variant-numeric: tabular-nums; white-space: nowrap; opacity: {{ $step['status'] === 'pending' ? '0.6' : '0.85' }};">
                            {{ $step['duration_label'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            <!-- Completion / Running Meta Summary -->
            @if ($this->refreshCompleted)
                <x-filament::callout
                    color="success"
                    icon="heroicon-o-check-circle"
                    :heading="__('krs_preparation.refresh_modal.completed_summary', ['seconds' => $this->refreshTotalSeconds])"
                    :description="__('krs_preparation.refresh_modal.total_time_initiator', [
                        'seconds' => $this->refreshTotalSeconds,
                        'user' => $this->refreshInitiatorName ?: __('krs_preparation.system_user'),
                    ])"
                />
            @elseif ($this->isRefreshing)
                <div style="font-size: 0.78rem; opacity: 0.75;">
                    {{ __('krs_preparation.refresh_modal.running_footer_hint', [
                        'user' => $this->refreshInitiatorName ?: __('krs_preparation.system_user'),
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
                {{ __('krs_preparation.actions.close') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                :disabled="$this->isRefreshing"
                wire:click="reloadMonitoringPage"
            >
                {{ __('krs_preparation.actions.reload_data') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
