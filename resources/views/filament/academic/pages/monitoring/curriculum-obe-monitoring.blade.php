<x-filament-panels::page>
    <!-- SIM Akademik Monitoring > Kurikulum OBE (monitoring-kurikulum); 100% native Filament 5 surfaces, logic-free Blade -->
    <style>
        .obe-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 768px) {
            .obe-kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .obe-four-col-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 640px) {
            .obe-four-col-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .obe-four-col-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .obe-two-col-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 1024px) {
            .obe-two-col-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .obe-kpi-card {
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.2);
            padding: 0.85rem 1rem;
            display: grid;
            gap: 0.25rem;
            min-width: 0;
            background: rgba(148, 163, 184, 0.05);
        }
        .obe-surface-card {
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.2);
            padding: 0.9rem 1rem;
            min-width: 0;
            width: 100%;
            max-width: 100%;
            background: rgba(148, 163, 184, 0.04);
        }
        .obe-muted-link-btn {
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
        .obe-modal-tabs-scroll {
            overflow-x: auto;
            max-width: 100%;
            min-width: 0;
            width: 100%;
            padding-bottom: 0.15rem;
        }
        .obe-modal-tabs-scroll .fi-tabs {
            width: max-content;
            min-width: 100%;
        }
        .obe-modal-tabs-scroll .fi-tabs-item.fi-active {
            background-color: rgba(37, 99, 235, 0.12);
            color: var(--primary-600);
        }
        .dark .obe-modal-tabs-scroll .fi-tabs-item.fi-active {
            background-color: rgba(59, 130, 246, 0.2);
            color: var(--primary-400);
        }
        .obe-ext-link {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            color: var(--primary-600);
            font-weight: 600;
            text-decoration: none;
            line-height: 1.35;
        }
        .obe-ext-link:hover {
            text-decoration: underline;
        }
        .dark .obe-ext-link {
            color: var(--primary-400);
        }
        .obe-kv-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.45rem 0;
            border-bottom: 1px solid rgba(128, 128, 128, 0.14);
            font-size: 0.8125rem;
        }
        .obe-kv-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .obe-kv-row:first-child {
            padding-top: 0;
        }
        .obe-bar-track {
            width: 100%;
            height: 0.55rem;
            border-radius: 9999px;
            background: rgba(148, 163, 184, 0.22);
            overflow: hidden;
        }
        .obe-bar-fill {
            height: 100%;
            border-radius: 9999px;
            background: #64748B;
        }
        .obe-bar-fill-primary {
            background: #2563EB;
        }
        /* Scoped full-width layout & table geometry strictly for Detail Kurikulum modal (overrides Filament .fi-ta-ctn flex shrinking without affecting outer Filament tables) */
        .obe-detail-modal,
        .obe-detail-modal * {
            box-sizing: border-box;
        }
        .obe-detail-modal {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        .obe-detail-modal .obe-surface-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        .obe-detail-modal .fi-ta-ctn {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
            overflow: hidden;
        }
        .obe-detail-modal .fi-ta-content-ctn {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            overflow-x: auto;
        }
        .obe-detail-modal table.fi-ta-table {
            display: table !important;
            width: 100% !important;
            min-width: 100% !important;
            border-collapse: collapse !important;
            table-layout: auto;
        }
        .obe-detail-modal table.fi-ta-table th.fi-ta-header-cell {
            padding: 0.55rem 0.75rem !important;
            font-size: 0.73rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            vertical-align: middle;
            border-bottom: 1px solid rgba(128, 128, 128, 0.2);
            background: rgba(148, 163, 184, 0.08);
        }
        .obe-detail-modal table.fi-ta-table td {
            padding: 0.55rem 0.75rem;
            vertical-align: middle;
        }
        .obe-detail-modal table.fi-ta-table tr.fi-ta-row {
            border-top: 1px solid rgba(128, 128, 128, 0.14);
        }
        .obe-detail-modal .fi-callout {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
    </style>

    <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Top 2x2 Reactive Filter Card -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- Summary Header Banner (Clean Neutral/Semantic Filament 5 Surface, Light & Dark Mode Safe) -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-filament::section compact>
                <div class="min-w-0 w-full max-w-full" style="display: grid; gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
                    <!-- Banner Top Row: Title & Subtitle (Left) + 3 Disabled Action Buttons (Right) -->
                    <div class="min-w-0 w-full max-w-full" style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 0.85rem; min-width: 0; width: 100%; max-width: 100%;">
                        <div class="min-w-0 flex-1" style="display: grid; gap: 0.3rem; min-width: 0; flex: 1 1 18rem;">
                            <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.45rem;">
                                <h2 style="margin: 0; font-size: 1.05rem; font-weight: 700; line-height: 1.3;">
                                    {{ __('curriculum_obe.banner.heading') }}
                                </h2>
                                <span
                                    title="{{ __('curriculum_obe.banner.help_tooltip') }}"
                                    aria-label="{{ __('curriculum_obe.banner.help_tooltip') }}"
                                    style="display: inline-flex; align-items: center; justify-content: center; width: 1.15rem; height: 1.15rem; border-radius: 9999px; border: 1px solid rgba(128, 128, 128, 0.38); font-size: 0.7rem; font-weight: 700; opacity: 0.75; cursor: help;"
                                >
                                    ?
                                </span>
                            </div>

                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; font-size: 0.8rem; opacity: 0.78; line-height: 1.45;">
                                <span>{{ __('curriculum_obe.banner.subtitle_prefix') }}</span>
                                <span>·</span>
                                <button
                                    type="button"
                                    disabled
                                    title="{{ __('curriculum_obe.disabled_tooltip') }}"
                                    class="obe-muted-link-btn"
                                >
                                    {{ __('curriculum_obe.banner.scoring_rules_link') }}
                                </button>
                                <span>·</span>
                                <span>
                                    {{ __('curriculum_obe.banner.data_as_of', ['timestamp' => $this->summaryStats['data_timestamp']]) }}
                                </span>
                            </div>
                        </div>

                        <!-- Outer Banner Action Buttons: Ringkasan (active), Cetak Laporan (active overview report), Perbarui Data (active) -->
                        <div class="shrink-0" style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                            <x-filament::button
                                type="button"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-document-text"
                                wire:click="openSummaryModal"
                            >
                                {{ __('curriculum_obe.actions.summary') }}
                            </x-filament::button>

                            <x-filament::button
                                tag="a"
                                :href="$this->overviewPrintReportUrl"
                                target="_blank"
                                rel="noopener"
                                size="sm"
                                color="info"
                                icon="heroicon-o-printer"
                            >
                                {{ __('curriculum_obe.actions.print_report') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                size="sm"
                                color="primary"
                                icon="heroicon-o-arrow-path"
                                wire:click="openRefreshConfirmModal"
                            >
                                {{ __('curriculum_obe.actions.refresh_data') }}
                            </x-filament::button>
                        </div>
                    </div>

                    <!-- 3 KPI Blocks -->
                    <div class="obe-kpi-grid">
                        <div class="obe-kpi-card">
                            <span style="font-size: 1.5rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->summaryStats['avg_readiness_pct'] }}
                            </span>
                            <span style="font-size: 0.8rem; opacity: 0.78;">
                                {{ __('curriculum_obe.banner.kpi_avg_readiness') }}
                            </span>
                        </div>

                        <div class="obe-kpi-card">
                            <span style="font-size: 1.5rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->summaryStats['obe_prodi_count'] }}/{{ $this->summaryStats['total_prodi_count'] }}
                            </span>
                            <span style="font-size: 0.8rem; opacity: 0.78;">
                                {{ __('curriculum_obe.banner.kpi_obe_prodi') }}
                            </span>
                        </div>

                        <div class="obe-kpi-card">
                            <span style="font-size: 1.5rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->summaryStats['prodi_without_curriculum_count'] }}
                            </span>
                            <span style="font-size: 0.8rem; opacity: 0.78;">
                                {{ __('curriculum_obe.banner.kpi_without_curriculum') }}
                            </span>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        </div>

        <!-- Native Filament 5 Grouped Table (Exact 8 Columns, Row-Click Opens Detail Kurikulum Modal) -->
        <div class="min-w-0 w-full max-w-full" data-curriculum-obe-table style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>

        <div class="min-w-0 w-full max-w-full" style="font-size: 0.76rem; opacity: 0.7; min-width: 0; width: 100%; max-width: 100%;">
            {{ __('curriculum_obe.table.row_click_hint') }}
        </div>
    </div>

    <!-- ROW-CLICK MODAL: DETAIL KURIKULUM (ALL 7 HORIZONTAL NATIVE TABS, FULL-WIDTH ZERO BLANK SPACE) -->
    <x-filament::modal id="curriculum-obe-detail-modal" width="7xl">
        <x-slot name="heading">
            {{ $this->selectedCurriculumDetail['title'] ?? __('curriculum_obe.modal.default_title') }}
        </x-slot>

        <x-slot name="description">
            {{ $this->selectedCurriculumDetail['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->selectedCurriculumDetail['found'] ?? false)
            <div class="obe-detail-modal min-w-0 w-full max-w-full">
                <!-- Modal Status Row + Disabled Cetak Laporan Placeholder Button -->
                <div class="min-w-0 w-full max-w-full" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 0.9rem; border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); background: rgba(148, 163, 184, 0.05);">
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; min-width: 0;">
                        <x-filament::badge :color="$this->selectedCurriculumDetail['obe_color']" size="sm">
                            {{ $this->selectedCurriculumDetail['obe_label'] }}
                        </x-filament::badge>

                        <x-filament::badge :color="$this->selectedCurriculumDetail['stage_color']" size="sm">
                            {{ $this->selectedCurriculumDetail['stage_label'] }}
                        </x-filament::badge>

                        <span style="font-size: 0.8125rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                            {{ $this->selectedCurriculumDetail['score_summary'] }}
                        </span>
                    </div>

                    <div class="shrink-0">
                        <x-filament::button
                            tag="a"
                            :href="$this->selectedCurriculumDetail['print_report_url']"
                            target="_blank"
                            rel="noopener"
                            size="sm"
                            color="info"
                            icon="heroicon-o-printer"
                        >
                            {{ __('curriculum_obe.actions.print_report') }}
                        </x-filament::button>
                    </div>
                </div>

                <!-- 7 Responsive Horizontal Native Filament 5 Tabs -->
                <div class="obe-modal-tabs-scroll">
                    <x-filament::tabs>
                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_KESIAPAN"
                            wire:click="switchModalTab('kesiapan')"
                        >
                            {{ __('curriculum_obe.modal.tabs.kesiapan') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_PER_SEMESTER"
                            wire:click="switchModalTab('per_semester')"
                        >
                            {{ __('curriculum_obe.modal.tabs.per_semester') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_CPL"
                            wire:click="switchModalTab('capaian_cpl')"
                        >
                            {{ __('curriculum_obe.modal.tabs.capaian_cpl') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_PENGUKURAN_CPL"
                            wire:click="switchModalTab('pengukuran_cpl')"
                        >
                            {{ __('curriculum_obe.modal.tabs.pengukuran_cpl') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_PL"
                            wire:click="switchModalTab('capaian_pl')"
                        >
                            {{ __('curriculum_obe.modal.tabs.capaian_pl') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_ANALISIS_LENGKAP"
                            wire:click="switchModalTab('analisis_lengkap')"
                        >
                            {{ __('curriculum_obe.modal.tabs.analisis_lengkap') }}
                        </x-filament::tabs.item>

                        <x-filament::tabs.item
                            :active="$this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_TEMUAN_TINDAKAN"
                            :badge="$this->selectedCurriculumDetail['findings_count']"
                            :badge-color="($this->selectedCurriculumDetail['findings_count'] ?? 0) > 0 ? 'warning' : 'success'"
                            wire:click="switchModalTab('temuan_tindakan')"
                        >
                            {{ __('curriculum_obe.modal.tabs.temuan_tindakan') }}
                        </x-filament::tabs.item>
                    </x-filament::tabs>
                </div>

                <!-- ====================================================================== -->
                <!-- TAB 1: KESIAPAN (Full-Width 5-Column Flat Table, Real Links) -->
                <!-- ====================================================================== -->
                @if ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_KESIAPAN)
                    <div data-obe-tab="kesiapan" class="fi-ta-ctn min-w-0 w-full max-w-full">
                        <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                            <table class="fi-ta-table w-full">
                                <colgroup>
                                    <col style="width: 34%;">
                                    <col style="width: 11%;">
                                    <col style="width: 10%;">
                                    <col style="width: 15%;">
                                    <col style="width: 30%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 34%; text-align: left;">
                                            {{ __('curriculum_obe.modal.readiness.col_indicator') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 11%; text-align: center;">
                                            {{ __('curriculum_obe.modal.readiness.col_fulfilled') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">
                                            {{ __('curriculum_obe.modal.readiness.col_total') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 15%; text-align: center;">
                                            {{ __('curriculum_obe.modal.readiness.col_percentage') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 30%; text-align: right;">
                                            {{ __('curriculum_obe.modal.readiness.col_source_page') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->selectedCurriculumDetail['kesiapan'] as $group)
                                        <tr
                                            wire:key="kesiapan-group-{{ $group['key'] }}"
                                            style="background: rgba(148, 163, 184, 0.11); border-top: 1px solid rgba(128, 128, 128, 0.2);"
                                        >
                                            <td colspan="3" style="padding: 0.55rem 0.9rem; font-size: 0.8125rem; font-weight: 700;">
                                                {{ $group['title'] }}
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
                                                wire:key="kesiapan-row-{{ $group['key'] }}-{{ $loop->index }}"
                                                class="fi-ta-row"
                                                style="border-top: 1px solid rgba(128, 128, 128, 0.14);"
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
                                                    <x-filament::badge :color="$row['percentage_color']" size="sm">
                                                        {{ $row['percentage_label'] }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="text-align: right; padding: 0.6rem 0.9rem; font-size: 0.8rem;">
                                                    <div style="display: inline-flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 0.35rem;">
                                                        @foreach ($row['links'] as $link)
                                                            @if (! $loop->first)
                                                                <span style="opacity: 0.5;">·</span>
                                                            @endif

                                                            @if (filled($link['url'] ?? null))
                                                                <a
                                                                    href="{{ $link['url'] }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="obe-ext-link"
                                                                >
                                                                    <span>{{ $link['label'] }}</span>
                                                                    <x-filament::icon
                                                                        icon="heroicon-m-arrow-top-right-on-square"
                                                                        class="h-3.5 w-3.5 shrink-0"
                                                                    />
                                                                </a>
                                                            @else
                                                                <span style="opacity: 0.65;">{{ $link['label'] }}</span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                <!-- ====================================================================== -->
                <!-- TAB 2: PER SEMESTER (Summary Strip, 2 Analisa Callouts, 2 Charts, 10-Col Table) -->
                <!-- ====================================================================== -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_PER_SEMESTER)
                    <div data-obe-tab="per-semester" class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; width: 100%; min-width: 0;">
                        <!-- Summary Strip -->
                        <div class="obe-four-col-grid">
                            <div class="obe-kpi-card">
                                <span style="font-size: 0.72rem; opacity: 0.72;">
                                    {{ __('curriculum_obe.modal.per_semester.summary_consecutive_label') }}
                                </span>
                                <span style="font-size: 1.05rem; font-weight: 700;">
                                    {{ $this->selectedCurriculumDetail['per_semester']['consecutive_ready_label'] }}
                                </span>
                            </div>

                            <div class="obe-kpi-card">
                                <span style="font-size: 0.72rem; opacity: 0.72;">
                                    {{ __('curriculum_obe.modal.per_semester.summary_threshold_label') }}
                                </span>
                                <span style="font-size: 1.05rem; font-weight: 700; font-variant-numeric: tabular-nums;">
                                    ≥ {{ $this->selectedCurriculumDetail['per_semester']['threshold_pct'] }}%
                                </span>
                            </div>

                            <div class="obe-kpi-card">
                                <span style="font-size: 0.72rem; opacity: 0.72;">
                                    {{ __('curriculum_obe.modal.per_semester.summary_total_semesters_label') }}
                                </span>
                                <span style="font-size: 1.05rem; font-weight: 700; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedCurriculumDetail['per_semester']['total_semesters'] }}
                                </span>
                            </div>

                            <div class="obe-kpi-card">
                                <span style="font-size: 0.72rem; opacity: 0.72;">
                                    {{ __('curriculum_obe.modal.per_semester.summary_running_semesters_label') }}
                                </span>
                                <span style="font-size: 1.05rem; font-weight: 700; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedCurriculumDetail['per_semester']['running_semesters_count'] }}
                                </span>
                            </div>
                        </div>

                        <!-- Analisa (2 Native Filament 5 Callouts) -->
                        <div class="min-w-0 w-full max-w-full" style="display: grid; gap: 0.65rem;">
                            <h3 style="margin: 0; font-size: 0.9rem; font-weight: 700;">
                                {{ __('curriculum_obe.modal.per_semester.analysis_heading') }}
                            </h3>

                            <x-filament::callout
                                :color="$this->selectedCurriculumDetail['per_semester']['analysis_warnings_color']"
                                icon="heroicon-o-exclamation-triangle"
                                :description="$this->selectedCurriculumDetail['per_semester']['analysis_warnings']"
                            />

                            <x-filament::callout
                                color="info"
                                icon="heroicon-o-information-circle"
                                :description="$this->selectedCurriculumDetail['per_semester']['analysis_info']"
                            />
                        </div>

                        <!-- 2 Side-by-Side Native Filament 5 ChartWidgets -->
                        <div class="obe-two-col-grid grid grid-cols-1 lg:grid-cols-2 gap-4 min-w-0">
                            <div class="min-w-0 w-full max-w-full">
                                @livewire(
                                    \App\Filament\Academic\Widgets\Monitoring\CurriculumReadinessPerSemesterChart::class,
                                    [
                                        'labels' => $this->selectedCurriculumDetail['per_semester']['semester_chart']['labels'],
                                        'runningValues' => $this->selectedCurriculumDetail['per_semester']['semester_chart']['running_values'],
                                        'inactiveValues' => $this->selectedCurriculumDetail['per_semester']['semester_chart']['inactive_values'],
                                        'thresholdValues' => $this->selectedCurriculumDetail['per_semester']['semester_chart']['threshold_line'],
                                    ],
                                    key('obe-sem-chart-' . $this->selectedCurriculumDetail['curriculum_id'])
                                )
                            </div>

                            <div class="min-w-0 w-full max-w-full">
                                @livewire(
                                    \App\Filament\Academic\Widgets\Monitoring\CurriculumComponentCompletenessChart::class,
                                    [
                                        'labels' => $this->selectedCurriculumDetail['per_semester']['component_chart']['labels'],
                                        'values' => $this->selectedCurriculumDetail['per_semester']['component_chart']['values'],
                                    ],
                                    key('obe-comp-chart-' . $this->selectedCurriculumDetail['curriculum_id'])
                                )
                            </div>
                        </div>

                        <!-- 10-Column Rincian per Semester Table -->
                        <div class="min-w-0 w-full max-w-full" style="display: grid; gap: 0.5rem;">
                            <h3 style="margin: 0; font-size: 0.9rem; font-weight: 700;">
                                {{ __('curriculum_obe.modal.per_semester.table_heading') }}
                            </h3>

                            @if ($this->selectedCurriculumDetail['per_semester']['rows'] === [])
                                <x-filament::callout
                                    color="gray"
                                    icon="heroicon-o-calendar-days"
                                    :heading="__('curriculum_obe.modal.per_semester.empty_heading')"
                                    :description="__('curriculum_obe.modal.per_semester.empty_description')"
                                />
                            @else
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 13%;">
                                                <col style="width: 12%;">
                                                <col style="width: 9%;">
                                                <col style="width: 6%;">
                                                <col style="width: 10%;">
                                                <col style="width: 8%;">
                                                <col style="width: 11%;">
                                                <col style="width: 8%;">
                                                <col style="width: 12%;">
                                                <col style="width: 11%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 13%; text-align: left;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_semester') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 12%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_status') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 9%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_mk_mandatory') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 6%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_credits') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_mk_to_cpl') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 8%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_cpmk') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 11%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_cpmk_to_cpl') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 8%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_rps') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 12%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_eval_plan') }}
                                                    </th>
                                                    <th class="fi-ta-header-cell" style="width: 11%; text-align: center;">
                                                        {{ __('curriculum_obe.modal.per_semester.col_readiness') }}
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['per_semester']['rows'] as $sem)
                                                    <tr wire:key="sem-row-{{ $sem['semester'] }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                        <td style="padding: 0.55rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                                            {{ $sem['semester_label'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem;">
                                                            <x-filament::badge :color="$sem['status_color']" size="sm">
                                                                {{ $sem['status_label'] }}
                                                            </x-filament::badge>
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                                            {{ $sem['mk_summary'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                                            {{ $sem['total_sks'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                                            {{ $sem['mk_to_cpl_done'] }}/{{ $sem['mk_to_cpl_total'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                                            {{ $sem['cpmk_done'] }}/{{ $sem['cpmk_total'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                                            {{ $sem['cpmk_to_cpl_done'] }}/{{ $sem['cpmk_to_cpl_total'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                                            {{ $sem['rps_done'] }}/{{ $sem['rps_total'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                                            {{ $sem['eval_plan_done'] }}/{{ $sem['eval_plan_total'] }}
                                                        </td>
                                                        <td style="text-align: center; padding: 0.55rem 0.7rem;">
                                                            <x-filament::badge :color="$sem['readiness_color']" size="sm">
                                                                {{ $sem['readiness_label'] }}
                                                            </x-filament::badge>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            <p style="margin: 0.25rem 0 0; font-size: 0.74rem; opacity: 0.72; line-height: 1.45;">
                                {{ $this->selectedCurriculumDetail['per_semester']['footnote'] }}
                            </p>
                        </div>
                    </div>

                <!-- ====================================================================== -->
                <!-- TAB 3: CAPAIAN CPL (Info Callout, 2-Col Summary 5+6 Metrics, Table / Empty) -->
                <!-- ====================================================================== -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_CPL)
                    <div data-obe-tab="capaian-cpl" class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem;">
                        <x-filament::callout
                            color="info"
                            icon="heroicon-o-information-circle"
                            :heading="__('curriculum_obe.modal.capaian_cpl.notice_heading')"
                            :description="$this->selectedCurriculumDetail['capaian_cpl']['notice_text']"
                        />

                        <!-- 2-Column Summary Card (Exact 5 Left + 6 Right Metrics) -->
                        <div class="obe-two-col-grid">
                            <div class="obe-surface-card">
                                @foreach ($this->selectedCurriculumDetail['capaian_cpl']['left_metrics'] as $metric)
                                    <div wire:key="cpl-left-metric-{{ $loop->index }}" class="obe-kv-row">
                                        <span style="opacity: 0.78;">{{ $metric['label'] }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums; text-align: right;">{{ $metric['value'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="obe-surface-card">
                                @foreach ($this->selectedCurriculumDetail['capaian_cpl']['right_metrics'] as $metric)
                                    <div wire:key="cpl-right-metric-{{ $loop->index }}" class="obe-kv-row">
                                        <span style="opacity: 0.78;">{{ $metric['label'] }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums; text-align: right;">{{ $metric['value'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- CPL Attainment Table or Clean Empty State -->
                        @if ($this->selectedCurriculumDetail['capaian_cpl']['cpl_rows'] === [])
                            <x-filament::callout
                                color="gray"
                                icon="heroicon-o-clipboard-document-list"
                                :description="$this->selectedCurriculumDetail['capaian_cpl']['empty_message']"
                            />
                        @else
                            <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                    <table class="fi-ta-table w-full">
                                        <colgroup>
                                            <col style="width: 11%;">
                                            <col style="width: 33%;">
                                            <col style="width: 11%;">
                                            <col style="width: 10%;">
                                            <col style="width: 10%;">
                                            <col style="width: 11%;">
                                            <col style="width: 14%;">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell" style="width: 11%; text-align: left;">
                                                    {{ __('curriculum_obe.modal.capaian_cpl.col_code') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 33%; text-align: left;">
                                                    {{ __('curriculum_obe.modal.capaian_cpl.col_description') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 11%; text-align: center;">
                                                    {{ __('curriculum_obe.modal.capaian_cpl.col_mk_count') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">
                                                    {{ __('curriculum_obe.modal.capaian_cpl.col_target') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">
                                                    {{ __('curriculum_obe.modal.capaian_cpl.col_attainment') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 11%; text-align: center;">
                                                    {{ __('curriculum_obe.modal.capaian_cpl.col_students_passed') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">
                                                    {{ __('curriculum_obe.modal.capaian_cpl.col_status') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($this->selectedCurriculumDetail['capaian_cpl']['cpl_rows'] as $cpl)
                                                <tr wire:key="cpl-row-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                    <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 700;">{{ $cpl['code'] }}</td>
                                                    <td style="padding: 0.55rem 0.85rem; font-size: 0.8rem; line-height: 1.45;">{{ $cpl['description'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">{{ $cpl['mapped_mk_count'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">{{ $cpl['target_display'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $cpl['attainment_display'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $cpl['students_passed_label'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem;">
                                                        <x-filament::badge :color="$cpl['status_color']" size="sm">{{ $cpl['status_label'] }}</x-filament::badge>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>

                <!-- ====================================================================== -->
                <!-- TAB 4: PENGUKURAN CPL (Filterable Summary, Student Matrix, MK Sources / Empty) -->
                <!-- ====================================================================== -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_PENGUKURAN_CPL)
                    <div data-obe-tab="pengukuran-cpl" class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem;">
                        @if (! ($this->selectedCurriculumDetail['pengukuran_cpl']['has_data'] ?? false))
                            <x-filament::callout
                                color="gray"
                                icon="heroicon-o-chart-bar"
                                :description="$this->selectedCurriculumDetail['pengukuran_cpl']['empty_message']"
                            />
                        @else
                            <!-- Native Filament 5 CPL Filter -->
                            <div style="max-width: 24rem;">
                                <label style="display: block; font-size: 0.78rem; font-weight: 600; margin-bottom: 0.35rem;">
                                    {{ __('curriculum_obe.modal.pengukuran_cpl.filter_cpl_label') }}
                                </label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:model.live="measurementCplFilter">
                                        <option value="">{{ __('curriculum_obe.modal.pengukuran_cpl.filter_cpl_all') }}</option>
                                        @foreach ($this->selectedCurriculumDetail['pengukuran_cpl']['cpl_filter_options'] as $cplCode => $cplLabel)
                                            <option value="{{ $cplCode }}">{{ $cplLabel }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </div>

                            <!-- Summary per CPL -->
                            <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.5rem;">
                                <h3 style="margin: 0; font-size: 0.9rem; font-weight: 700;">
                                    {{ __('curriculum_obe.modal.pengukuran_cpl.summary_heading') }}
                                </h3>
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 11%;">
                                                <col style="width: 35%;">
                                                <col style="width: 10%;">
                                                <col style="width: 10%;">
                                                <col style="width: 10%;">
                                                <col style="width: 10%;">
                                                <col style="width: 14%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 11%; text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_cpl') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 35%; text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_description') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_students') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_avg') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_min') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_max') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_passed') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['pengukuran_cpl']['summary_rows'] as $row)
                                                    <tr wire:key="meas-sum-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem; font-weight: 700;">{{ $row['code'] }}</td>
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem;">{{ $row['description'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['student_count'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['avg_score'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['min_score'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['max_score'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['passed_label'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Student x CPL Matrix -->
                            <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.5rem;">
                                <h3 style="margin: 0; font-size: 0.9rem; font-weight: 700;">
                                    {{ __('curriculum_obe.modal.pengukuran_cpl.matrix_heading') }}
                                </h3>
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_nim') }}</th>
                                                    <th class="fi-ta-header-cell" style="text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_student_name') }}</th>
                                                    <th class="fi-ta-header-cell" style="text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_cohort') }}</th>
                                                    @foreach ($this->selectedCurriculumDetail['pengukuran_cpl']['student_matrix_headers'] as $cplHeader)
                                                        <th class="fi-ta-header-cell" style="text-align: center;">{{ $cplHeader }}</th>
                                                    @endforeach
                                                    <th class="fi-ta-header-cell" style="text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_avg') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['pengukuran_cpl']['student_matrix_rows'] as $stu)
                                                    <tr wire:key="meas-stu-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $stu['nim'] }}</td>
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem; font-weight: 600;">{{ $stu['name'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem;">{{ $stu['cohort'] }}</td>
                                                        @foreach ($stu['scores'] as $val)
                                                            <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $val }}</td>
                                                        @endforeach
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $stu['average'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Contributing MK / CPMK Sources -->
                            <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.5rem;">
                                <h3 style="margin: 0; font-size: 0.9rem; font-weight: 700;">
                                    {{ __('curriculum_obe.modal.pengukuran_cpl.sources_heading') }}
                                </h3>
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 12%;">
                                                <col style="width: 28%;">
                                                <col style="width: 10%;">
                                                <col style="width: 18%;">
                                                <col style="width: 10%;">
                                                <col style="width: 22%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 12%; text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_course_code') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 28%; text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_course_name') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_class_name') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 18%; text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_period') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 10%; text-align: center;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_cpmk_count') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 22%; text-align: left;">{{ __('curriculum_obe.modal.pengukuran_cpl.col_cpl_codes') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['pengukuran_cpl']['source_courses'] as $src)
                                                    <tr wire:key="meas-src-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem; font-weight: 600;">{{ $src['course_code'] }}</td>
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem;">{{ $src['course_name'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem;">{{ $src['class_name'] }}</td>
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem;">{{ $src['period_name'] }}</td>
                                                        <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem;">{{ $src['cpmk_count'] }}</td>
                                                        <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem;">{{ $src['cpl_codes'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                <!-- ====================================================================== -->
                <!-- TAB 5: CAPAIAN PL (2-Col Summary 2+2 Metrics, Table or Clean Empty State) -->
                <!-- ====================================================================== -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_PL)
                    <div data-obe-tab="capaian-pl" class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem;">
                        <div class="obe-two-col-grid">
                            <div class="obe-surface-card">
                                @foreach ($this->selectedCurriculumDetail['capaian_pl']['left_metrics'] as $metric)
                                    <div wire:key="pl-left-metric-{{ $loop->index }}" class="obe-kv-row">
                                        <span style="opacity: 0.78;">{{ $metric['label'] }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums; text-align: right;">{{ $metric['value'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="obe-surface-card">
                                @foreach ($this->selectedCurriculumDetail['capaian_pl']['right_metrics'] as $metric)
                                    <div wire:key="pl-right-metric-{{ $loop->index }}" class="obe-kv-row">
                                        <span style="opacity: 0.78;">{{ $metric['label'] }}</span>
                                        <span style="font-weight: 700; font-variant-numeric: tabular-nums; text-align: right;">{{ $metric['value'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @if ($this->selectedCurriculumDetail['capaian_pl']['pl_rows'] === [])
                            <x-filament::callout
                                color="gray"
                                icon="heroicon-o-user-group"
                                :description="$this->selectedCurriculumDetail['capaian_pl']['empty_message']"
                            />
                        @else
                            <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                    <table class="fi-ta-table w-full">
                                        <colgroup>
                                            <col style="width: 12%;">
                                            <col style="width: 36%;">
                                            <col style="width: 14%;">
                                            <col style="width: 12%;">
                                            <col style="width: 12%;">
                                            <col style="width: 14%;">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell" style="width: 12%; text-align: left;">{{ __('curriculum_obe.modal.capaian_pl.col_code') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 36%; text-align: left;">{{ __('curriculum_obe.modal.capaian_pl.col_name') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.capaian_pl.col_mapped_cpl') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 12%; text-align: center;">{{ __('curriculum_obe.modal.capaian_pl.col_target') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 12%; text-align: center;">{{ __('curriculum_obe.modal.capaian_pl.col_attainment') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.capaian_pl.col_status') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($this->selectedCurriculumDetail['capaian_pl']['pl_rows'] as $pl)
                                                <tr wire:key="pl-row-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                    <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 700;">{{ $pl['code'] }}</td>
                                                    <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">{{ $pl['name'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem;">{{ $pl['mapped_cpl_count'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem;">{{ $pl['target_display'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-weight: 700;">{{ $pl['attainment_display'] }}</td>
                                                    <td style="text-align: center; padding: 0.55rem 0.7rem;">
                                                        <x-filament::badge :color="$pl['status_color']" size="sm">{{ $pl['status_label'] }}</x-filament::badge>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>

                <!-- ====================================================================== -->
                <!-- TAB 6: ANALISIS LENGKAP (ALL 8 NUMBERED SECTIONS + BENCHMARK + TRACER) -->
                <!-- ====================================================================== -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_ANALISIS_LENGKAP)
                    <div data-obe-tab="analisis-lengkap" class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem;">
                        <!-- Section 1: Analisis Capaian CPL per Angkatan -->
                        <div class="obe-surface-card" style="gap: 0.65rem;">
                            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['cohort_analysis']['heading'] }}
                            </h3>

                            @if (! $this->selectedCurriculumDetail['analisis_lengkap']['cohort_analysis']['has_data'])
                                <x-filament::callout
                                    color="gray"
                                    icon="heroicon-o-information-circle"
                                    :description="$this->selectedCurriculumDetail['analisis_lengkap']['cohort_analysis']['empty_message']"
                                />
                            @else
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 25%;">
                                                <col style="width: 25%;">
                                                <col style="width: 25%;">
                                                <col style="width: 25%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 25%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_cohort') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 25%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_students') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 25%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_avg') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 25%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_1_col_passed') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['cohort_analysis']['rows'] as $row)
                                                    <tr wire:key="an-sec1-{{ $loop->index }}" class="fi-ta-row">
                                                        <td style="font-size: 0.8rem; font-weight: 600;">{{ $row['cohort'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['students'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['avg_label'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['passed_label'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Section 2: Cakupan Pengukuran Lulusan -->
                        <div class="obe-surface-card" style="gap: 0.65rem;">
                            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['graduate_coverage']['heading'] }}
                            </h3>
                            <p style="margin: 0; font-size: 0.8rem; opacity: 0.78; line-height: 1.45;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['graduate_coverage']['intro'] }}
                            </p>

                            @if ($this->selectedCurriculumDetail['analisis_lengkap']['graduate_coverage']['rows'] === [])
                                <x-filament::callout
                                    color="gray"
                                    icon="heroicon-o-information-circle"
                                    :description="$this->selectedCurriculumDetail['analisis_lengkap']['graduate_coverage']['empty_message']"
                                />
                            @else
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 16%;">
                                                <col style="width: 14%;">
                                                <col style="width: 14%;">
                                                <col style="width: 14%;">
                                                <col style="width: 14%;">
                                                <col style="width: 14%;">
                                                <col style="width: 14%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 16%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_cohort') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_registered') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_active') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_graduated') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_exited') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_measured') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_2_col_coverage') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['graduate_coverage']['rows'] as $row)
                                                    <tr wire:key="an-sec2-{{ $loop->index }}" class="fi-ta-row">
                                                        <td style="font-size: 0.8rem; font-weight: 600;">{{ $row['cohort'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['registered'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['active'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['graduated'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['exited'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['measured'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['coverage_label'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            <p style="margin: 0; font-size: 0.74rem; opacity: 0.72; line-height: 1.45;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['graduate_coverage']['graduate_cpl_note'] }}
                            </p>
                        </div>

                        <!-- Section 3: Tren Capaian Tahunan -->
                        <div class="obe-surface-card" style="gap: 0.65rem;">
                            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['yearly_trend']['heading'] }}
                            </h3>
                            @if (! $this->selectedCurriculumDetail['analisis_lengkap']['yearly_trend']['has_data'])
                                <x-filament::callout
                                    color="gray"
                                    icon="heroicon-o-information-circle"
                                    :description="$this->selectedCurriculumDetail['analisis_lengkap']['yearly_trend']['empty_message']"
                                />
                            @else
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 40%;">
                                                <col style="width: 30%;">
                                                <col style="width: 30%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 40%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_3_col_period') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 30%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_3_col_students') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 30%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_3_col_avg') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['yearly_trend']['rows'] as $row)
                                                    <tr wire:key="an-sec3-{{ $loop->index }}" class="fi-ta-row">
                                                        <td style="font-size: 0.8rem; font-weight: 600;">{{ $row['period'] ?? '-' }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['students'] ?? 0 }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['avg_label'] ?? '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Section 4: Distribusi Nilai CPL -->
                        <div class="obe-surface-card" style="gap: 0.65rem;">
                            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['grade_distribution']['heading'] }}
                            </h3>
                            @if (! $this->selectedCurriculumDetail['analisis_lengkap']['grade_distribution']['has_data'])
                                <x-filament::callout
                                    color="gray"
                                    icon="heroicon-o-information-circle"
                                    :description="$this->selectedCurriculumDetail['analisis_lengkap']['grade_distribution']['empty_message']"
                                />
                            @else
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 44%;">
                                                <col style="width: 28%;">
                                                <col style="width: 28%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 44%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_4_col_range') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 28%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_4_col_count') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 28%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_4_col_pct') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['grade_distribution']['buckets'] as $bucket)
                                                    <tr wire:key="an-sec4-{{ $loop->index }}" class="fi-ta-row">
                                                        <td style="font-size: 0.8rem; font-weight: 600;">{{ $bucket['range'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $bucket['count'] }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $bucket['pct_label'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Section 5: Akar Masalah CPMK -->
                        <div class="obe-surface-card" style="gap: 0.65rem;">
                            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['cpmk_root_cause']['heading'] }}
                            </h3>
                            @if (! $this->selectedCurriculumDetail['analisis_lengkap']['cpmk_root_cause']['has_data'])
                                <x-filament::callout
                                    color="gray"
                                    icon="heroicon-o-information-circle"
                                    :description="$this->selectedCurriculumDetail['analisis_lengkap']['cpmk_root_cause']['empty_message']"
                                />
                            @else
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 34%;">
                                                <col style="width: 34%;">
                                                <col style="width: 16%;">
                                                <col style="width: 16%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 34%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_5_col_course') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 34%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_5_col_cpmk') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 16%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_5_col_avg') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 16%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_5_col_target') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['cpmk_root_cause']['rows'] as $row)
                                                    <tr wire:key="an-sec5-{{ $loop->index }}" class="fi-ta-row">
                                                        <td style="font-size: 0.8rem; font-weight: 600;">{{ $row['course'] ?? '-' }}</td>
                                                        <td style="font-size: 0.8rem;">{{ $row['cpmk'] ?? '-' }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['avg_label'] ?? '-' }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['target_label'] ?? '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Section 6: Mahasiswa Perlu Perhatian / Remedial -->
                        <div class="obe-surface-card" style="gap: 0.65rem;">
                            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['remedial_students']['heading'] }}
                            </h3>
                            @if (! $this->selectedCurriculumDetail['analisis_lengkap']['remedial_students']['has_data'])
                                <x-filament::callout
                                    color="gray"
                                    icon="heroicon-o-information-circle"
                                    :description="$this->selectedCurriculumDetail['analisis_lengkap']['remedial_students']['empty_message']"
                                />
                            @else
                                <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                    <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                        <table class="fi-ta-table w-full">
                                            <colgroup>
                                                <col style="width: 16%;">
                                                <col style="width: 34%;">
                                                <col style="width: 14%;">
                                                <col style="width: 18%;">
                                                <col style="width: 18%;">
                                            </colgroup>
                                            <thead>
                                                <tr>
                                                    <th class="fi-ta-header-cell" style="width: 16%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_6_col_nim') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 34%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_6_col_name') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 14%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_6_col_cohort') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 18%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_6_col_below_count') }}</th>
                                                    <th class="fi-ta-header-cell" style="width: 18%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_6_col_avg') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['remedial_students']['rows'] as $row)
                                                    <tr wire:key="an-sec6-{{ $loop->index }}" class="fi-ta-row">
                                                        <td style="font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['nim'] ?? '-' }}</td>
                                                        <td style="font-size: 0.8rem; font-weight: 600;">{{ $row['name'] ?? '-' }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem;">{{ $row['cohort'] ?? '-' }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['below_count'] ?? 0 }}</td>
                                                        <td style="text-align: center; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['avg_label'] ?? '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Section 7: Perbandingan (Benchmark) + Faculty Bar Comparison -->
                        <div class="obe-surface-card" style="gap: 0.85rem;">
                            <div style="display: grid; gap: 0.25rem;">
                                <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                    {{ $this->selectedCurriculumDetail['analisis_lengkap']['benchmark']['heading'] }}
                                </h3>
                                <p style="margin: 0; font-size: 0.8rem; opacity: 0.78; line-height: 1.45;">
                                    {{ $this->selectedCurriculumDetail['analisis_lengkap']['benchmark']['description'] }}
                                </p>
                            </div>

                            <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                    <table class="fi-ta-table w-full">
                                        <colgroup>
                                            <col style="width: 35%;">
                                            <col style="width: 13%;">
                                            <col style="width: 13%;">
                                            <col style="width: 13%;">
                                            <col style="width: 13%;">
                                            <col style="width: 13%;">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell" style="width: 35%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_indicator') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 13%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_current') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 13%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_faculty_avg') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 13%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_faculty_rank') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 13%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_university_avg') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 13%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_7_col_university_rank') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['benchmark']['comparison_rows'] as $row)
                                                <tr wire:key="bench-row-{{ $loop->index }}" class="fi-ta-row">
                                                    <td style="font-size: 0.8rem; font-weight: 600;">{{ $row['indicator'] }}</td>
                                                    <td style="text-align: center; font-size: 0.8rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['current'] }}</td>
                                                    <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['faculty_avg'] }}</td>
                                                    <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['faculty_rank'] }}</td>
                                                    <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['university_avg'] }}</td>
                                                    <td style="text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $row['university_rank'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Faculty Horizontal Bar Comparison -->
                            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.55rem; width: 100%; min-width: 0;">
                                <div style="font-size: 0.82rem; font-weight: 700;">
                                    {{ $this->selectedCurriculumDetail['analisis_lengkap']['benchmark']['faculty_bars_heading'] }}
                                </div>

                                <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.55rem; width: 100%; min-width: 0;">
                                    @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['benchmark']['faculty_bars'] as $bar)
                                        <div wire:key="fac-bar-{{ $loop->index }}" style="display: grid; gap: 0.25rem; width: 100%; min-width: 0;">
                                            <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 0.5rem; font-size: 0.78rem;">
                                                <span style="{{ $bar['is_current'] ? 'font-weight: 700; color: var(--primary-600);' : 'opacity: 0.85;' }}">
                                                    {{ $bar['display_name'] }}
                                                </span>
                                                <span style="font-weight: 700; font-variant-numeric: tabular-nums;">
                                                    {{ $bar['score_label'] }}
                                                </span>
                                            </div>
                                            <div class="obe-bar-track">
                                                <div
                                                    class="obe-bar-fill {{ $bar['is_current'] ? 'obe-bar-fill-primary' : '' }}"
                                                    style="width: {{ $bar['bar_width'] }}%;"
                                                ></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Section 8: Ukuran Tidak Langsung + Tracer Study Lulusan -->
                        <div class="obe-surface-card" style="gap: 0.9rem;">
                            <h3 style="margin: 0; font-size: 0.92rem; font-weight: 700;">
                                {{ $this->selectedCurriculumDetail['analisis_lengkap']['indirect_measures']['heading'] }}
                            </h3>

                            <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                    <table class="fi-ta-table w-full">
                                        <colgroup>
                                            <col style="width: 30%;">
                                            <col style="width: 18%;">
                                            <col style="width: 52%;">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell" style="width: 30%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_8_col_instrument') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 18%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_8_col_status') }}</th>
                                                <th class="fi-ta-header-cell" style="width: 52%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.sec_8_col_detail') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['indirect_measures']['rows'] as $row)
                                                <tr wire:key="ind-row-{{ $loop->index }}" class="fi-ta-row">
                                                    <td style="font-size: 0.8rem; font-weight: 600;">{{ $row['instrument'] }}</td>
                                                    <td style="text-align: center;">
                                                        <x-filament::badge :color="$row['status_color']" size="sm">{{ $row['status_label'] }}</x-filament::badge>
                                                    </td>
                                                    <td style="font-size: 0.8rem; opacity: 0.82;">{{ $row['detail'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Tracer Study Lulusan Sub-Card -->
                            <div style="border-radius: 0.55rem; border: 1px solid rgba(128, 128, 128, 0.2); padding: 0.85rem 0.95rem; display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.85rem; width: 100%; min-width: 0;">
                                <div style="display: grid; gap: 0.2rem;">
                                    <h4 style="margin: 0; font-size: 0.86rem; font-weight: 700;">
                                        {{ $this->selectedCurriculumDetail['analisis_lengkap']['tracer_study']['heading'] }}
                                    </h4>
                                    <p style="margin: 0; font-size: 0.78rem; opacity: 0.76; line-height: 1.45;">
                                        {{ $this->selectedCurriculumDetail['analisis_lengkap']['tracer_study']['description'] }}
                                    </p>
                                </div>

                                <div class="obe-two-col-grid">
                                    <!-- 5 Status Kebekerjaan Bars -->
                                    <div style="display: grid; grid-template-columns: minmax(0, 1fr); align-content: start; gap: 0.5rem; width: 100%; min-width: 0;">
                                        <div style="font-size: 0.78rem; font-weight: 700;">
                                            {{ __('curriculum_obe.modal.analisis_lengkap.tracer_status_heading') }}
                                        </div>
                                        @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['tracer_study']['status_bars'] as $statusBar)
                                            <div wire:key="tracer-st-{{ $statusBar['key'] }}" style="display: grid; gap: 0.2rem;">
                                                <div style="display: flex; justify-content: space-between; font-size: 0.76rem;">
                                                    <span>{{ $statusBar['label'] }}</span>
                                                    <span style="font-weight: 600; font-variant-numeric: tabular-nums;">{{ $statusBar['count'] }} ({{ $statusBar['percentage_label'] }})</span>
                                                </div>
                                                <div class="obe-bar-track">
                                                    <div class="obe-bar-fill obe-bar-fill-primary" style="width: {{ $statusBar['bar_width'] }}%;"></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- 5 Kesesuaian Bidang Kerja Full-Width 3-Column Table -->
                                    <div style="display: grid; grid-template-columns: minmax(0, 1fr); align-content: start; gap: 0.5rem; width: 100%; min-width: 0;">
                                        <div style="font-size: 0.78rem; font-weight: 700;">
                                            {{ __('curriculum_obe.modal.analisis_lengkap.tracer_alignment_heading') }}
                                        </div>
                                        <div class="fi-ta-ctn min-w-0 w-full max-w-full">
                                            <div class="fi-ta-content-ctn w-full min-w-0 overflow-x-auto">
                                                <table class="fi-ta-table w-full">
                                                    <colgroup>
                                                        <col style="width: 56%;">
                                                        <col style="width: 22%;">
                                                        <col style="width: 22%;">
                                                    </colgroup>
                                                    <thead>
                                                        <tr>
                                                            <th class="fi-ta-header-cell" style="width: 56%; text-align: left;">{{ __('curriculum_obe.modal.analisis_lengkap.tracer_col_alignment') }}</th>
                                                            <th class="fi-ta-header-cell" style="width: 22%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.tracer_col_graduates') }}</th>
                                                            <th class="fi-ta-header-cell" style="width: 22%; text-align: center;">{{ __('curriculum_obe.modal.analisis_lengkap.tracer_col_percent') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['tracer_study']['field_alignment'] as $alignRow)
                                                            <tr wire:key="tracer-al-{{ $alignRow['key'] }}" class="fi-ta-row">
                                                                <td style="font-size: 0.78rem; font-weight: 500;">{{ $alignRow['label'] }}</td>
                                                                <td style="text-align: center; font-size: 0.78rem; font-variant-numeric: tabular-nums;">{{ $alignRow['count'] }}</td>
                                                                <td style="text-align: center; font-size: 0.78rem; font-weight: 600; font-variant-numeric: tabular-nums;">{{ $alignRow['percentage_label'] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- ====================================================================== -->
                <!-- TAB 7: TEMUAN & TINDAKAN (Tindakan yang Dibutuhkan + Warning Callouts) -->
                <!-- ====================================================================== -->
                @else
                    <div data-obe-tab="temuan-tindakan" class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.85rem; width: 100%; min-width: 0;">
                        <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700;">
                            {{ __('curriculum_obe.modal.temuan_tindakan.heading') }}
                        </h3>

                        @if ($this->selectedCurriculumDetail['temuan_tindakan'] === [])
                            <x-filament::callout
                                color="success"
                                icon="heroicon-o-check-circle"
                                :heading="__('curriculum_obe.modal.temuan_tindakan.empty_heading')"
                                :description="__('curriculum_obe.modal.temuan_tindakan.empty_description')"
                            />
                        @else
                            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.75rem; width: 100%; min-width: 0;">
                                @foreach ($this->selectedCurriculumDetail['temuan_tindakan'] as $finding)
                                    <div wire:key="finding-card-{{ $finding['number'] }}" style="width: 100%; min-width: 0;">
                                        <x-filament::callout
                                            color="warning"
                                            icon="heroicon-o-exclamation-triangle"
                                            :heading="$finding['numbered_title']"
                                            :description="$finding['description']"
                                        >
                                            @if ($finding['links'] !== [])
                                                <x-slot name="footer">
                                                    <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.65rem; font-size: 0.8rem;">
                                                        @foreach ($finding['links'] as $link)
                                                            @if (filled($link['url'] ?? null))
                                                                <a
                                                                    href="{{ $link['url'] }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="obe-ext-link"
                                                                >
                                                                    <span>{{ $link['label'] }}</span>
                                                                    <x-filament::icon
                                                                        icon="heroicon-m-arrow-top-right-on-square"
                                                                        class="h-3.5 w-3.5 shrink-0"
                                                                    />
                                                                </a>
                                                            @else
                                                                <span style="opacity: 0.7;">{{ $link['label'] }}</span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </x-slot>
                                            @endif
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
                {{ __('curriculum_obe.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 2: RINGKASAN KURIKULUM OBE -->
    <x-filament::modal id="curriculum-obe-summary-modal" width="2xl">
        <x-slot name="heading">
            {{ $this->summaryModalData['title'] }}
        </x-slot>

        <x-slot name="description">
            {{ $this->summaryModalData['subtitle'] }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <x-filament::section compact :heading="__('curriculum_obe.summary_modal.conditions_heading')">
                <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                    @foreach ($this->summaryModalData['conditions'] as $condition)
                        <li wire:key="obe-summary-cond-{{ $loop->index }}">{{ $condition }}</li>
                    @endforeach
                </ul>
            </x-filament::section>

            <x-filament::section compact :heading="$this->summaryModalData['attention_heading']">
                @if (! empty($this->summaryModalData['attention_items']))
                    <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                        @foreach ($this->summaryModalData['attention_items'] as $item)
                            <li wire:key="obe-summary-attn-{{ $loop->index }}">{{ $item }}</li>
                        @endforeach
                    </ul>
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
                    {{ __('curriculum_obe.actions.copy') }}
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    :href="$this->summaryModalData['print_summary_url']"
                    target="_blank"
                    rel="noopener"
                    color="info"
                    icon="heroicon-o-printer"
                >
                    {{ __('curriculum_obe.actions.print') }}
                </x-filament::button>

                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="closeSummaryModal"
                >
                    {{ __('curriculum_obe.actions.close') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 3A: KONFIRMASI PERBARUI DATA KURIKULUM OBE -->
    <x-filament::modal
        id="curriculum-obe-refresh-confirm-modal"
        width="md"
        alignment="center"
        icon="heroicon-o-arrow-path"
        icon-color="primary"
    >
        <x-slot name="heading">
            {{ __('curriculum_obe.refresh_confirm_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('curriculum_obe.refresh_confirm_modal.description') }}
        </x-slot>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeRefreshConfirmModal"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('curriculum_obe.actions.cancel') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                wire:click="confirmAndStartRefresh"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('curriculum_obe.actions.continue') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 3: PERBARUI DATA MONITORING KURIKULUM OBE (5 SEQUENTIAL STEPS) -->
    <x-filament::modal id="curriculum-obe-refresh-modal" width="lg" :close-by-clicking-away="false">
        <x-slot name="heading">
            {{ __('curriculum_obe.refresh_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('curriculum_obe.refresh_modal.description') }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <!-- Live Progress Bar (0% -> 100%) -->
            <div style="display: grid; gap: 0.35rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8125rem; font-weight: 600;">
                    <span>{{ __('curriculum_obe.refresh_modal.progress_label') }}</span>
                    <span style="font-variant-numeric: tabular-nums;">{{ $this->refreshProgress }}%</span>
                </div>
                <div style="width: 100%; height: 0.625rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                    <div style="width: {{ $this->refreshProgress }}%; height: 100%; background: var(--primary-600); transition: width 180ms ease;"></div>
                </div>
            </div>

            <!-- 5 Steps Checklist with Spinning Active Icon & Green Check + Duration -->
            <div style="display: grid; gap: 0.5rem;">
                @foreach ($this->refreshStepsView as $step)
                    <div
                        wire:key="obe-refresh-step-{{ $step['index'] }}"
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
                    :heading="__('curriculum_obe.refresh_modal.completed_summary', ['seconds' => $this->refreshTotalSeconds])"
                    :description="__('curriculum_obe.refresh_modal.total_time_initiator', [
                        'seconds' => $this->refreshTotalSeconds,
                        'user' => $this->refreshInitiatorName ?: __('curriculum_obe.system_user'),
                    ])"
                />
            @elseif ($this->isRefreshing)
                <div style="font-size: 0.78rem; opacity: 0.75;">
                    {{ __('curriculum_obe.refresh_modal.running_footer_hint', [
                        'user' => $this->refreshInitiatorName ?: __('curriculum_obe.system_user'),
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
                {{ __('curriculum_obe.actions.close') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                :disabled="$this->isRefreshing"
                wire:click="reloadMonitoringPage"
            >
                {{ __('curriculum_obe.actions.reload_data') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
