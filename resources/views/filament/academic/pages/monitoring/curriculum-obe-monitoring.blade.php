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
        .obe-kpi-card {
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.2);
            padding: 0.85rem 1rem;
            display: grid;
            gap: 0.25rem;
            min-width: 0;
            background: rgba(148, 163, 184, 0.05);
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
            padding-bottom: 0.15rem;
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

                        <!-- 3 Visually Accurate Disabled Placeholder Buttons -->
                        <div class="shrink-0" style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; flex-shrink: 0;">
                            <x-filament::button
                                type="button"
                                size="sm"
                                color="gray"
                                icon="heroicon-o-document-text"
                                disabled
                                :tooltip="__('curriculum_obe.disabled_tooltip')"
                            >
                                {{ __('curriculum_obe.actions.summary') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                size="sm"
                                color="info"
                                icon="heroicon-o-printer"
                                disabled
                                :tooltip="__('curriculum_obe.disabled_tooltip')"
                            >
                                {{ __('curriculum_obe.actions.print_report') }}
                            </x-filament::button>

                            <x-filament::button
                                type="button"
                                size="sm"
                                color="primary"
                                icon="heroicon-o-arrow-path"
                                disabled
                                :tooltip="__('curriculum_obe.disabled_tooltip')"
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

    <!-- ROW-CLICK MODAL: DETAIL KURIKULUM (7 HORIZONTAL NATIVE TABS) -->
    <x-filament::modal id="curriculum-obe-detail-modal" width="6xl">
        <x-slot name="heading">
            {{ $this->selectedCurriculumDetail['title'] ?? __('curriculum_obe.modal.default_title') }}
        </x-slot>

        <x-slot name="description">
            {{ $this->selectedCurriculumDetail['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->selectedCurriculumDetail['found'] ?? false)
            <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
                <!-- Modal Status Row + Disabled Cetak Laporan Button -->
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
                            type="button"
                            size="sm"
                            color="info"
                            icon="heroicon-o-printer"
                            disabled
                            :tooltip="__('curriculum_obe.disabled_tooltip')"
                        >
                            {{ __('curriculum_obe.actions.print_report') }}
                        </x-filament::button>
                    </div>
                </div>

                <!-- 7 Horizontal Native Filament 5 Tabs -->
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

                <!-- TAB 1: KESIAPAN (3 Groups & 12 Indicator Rows) -->
                @if ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_KESIAPAN)
                    <div class="min-w-0 w-full max-w-full" style="display: grid; gap: 0.9rem; min-width: 0; width: 100%; max-width: 100%;">
                        @foreach ($this->selectedCurriculumDetail['readiness_groups'] as $group)
                            <div
                                wire:key="readiness-group-{{ $group['key'] }}"
                                class="fi-ta-ctn min-w-0 w-full max-w-full"
                                style="border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); overflow: hidden;"
                            >
                                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.65rem 0.9rem; border-bottom: 1px solid rgba(128, 128, 128, 0.18); background: rgba(148, 163, 184, 0.08);">
                                    <span style="font-size: 0.85rem; font-weight: 700;">
                                        {{ $group['title'] }}
                                    </span>
                                    <x-filament::badge :color="$group['score_color']" size="sm">
                                        {{ $group['score_label'] }}
                                    </x-filament::badge>
                                </div>

                                <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                    <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                        <thead>
                                            <tr>
                                                <th class="fi-ta-header-cell" style="text-align: left; padding: 0.5rem 0.85rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                    {{ __('curriculum_obe.modal.readiness.col_indicator') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 7rem; text-align: center; padding: 0.5rem 0.75rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                    {{ __('curriculum_obe.modal.readiness.col_coverage') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 7.5rem; text-align: center; padding: 0.5rem 0.75rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                    {{ __('curriculum_obe.modal.readiness.col_percentage') }}
                                                </th>
                                                <th class="fi-ta-header-cell" style="width: 14rem; text-align: right; padding: 0.5rem 0.85rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                    {{ __('curriculum_obe.modal.readiness.col_source_page') }}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($group['rows'] as $row)
                                                <tr
                                                    wire:key="readiness-row-{{ $group['key'] }}-{{ $loop->index }}"
                                                    class="fi-ta-row"
                                                    style="border-top: 1px solid rgba(128, 128, 128, 0.14);"
                                                >
                                                    <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 500;">
                                                        {{ $row['label'] }}
                                                    </td>
                                                    <td style="text-align: center; padding: 0.55rem 0.75rem; font-size: 0.8rem; font-variant-numeric: tabular-nums; opacity: 0.8;">
                                                        {{ $row['ratio_display'] }}
                                                    </td>
                                                    <td style="text-align: center; padding: 0.55rem 0.75rem;">
                                                        <x-filament::badge :color="$row['chip_color']" size="sm">
                                                            {{ $row['pct_display'] }}
                                                        </x-filament::badge>
                                                    </td>
                                                    <td style="text-align: right; padding: 0.55rem 0.85rem; font-size: 0.78rem; opacity: 0.65;">
                                                        <span title="{{ __('curriculum_obe.disabled_tooltip') }}">
                                                            {{ $row['source_page'] }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>

                <!-- TAB 2: PER SEMESTER -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_PER_SEMESTER)
                    @if ($this->selectedCurriculumDetail['per_semester'] === [])
                        <x-filament::callout
                            color="gray"
                            icon="heroicon-o-calendar-days"
                            :heading="__('curriculum_obe.modal.per_semester.empty_heading')"
                            :description="__('curriculum_obe.modal.per_semester.empty_description')"
                        />
                    @else
                        <div class="fi-ta-ctn" style="border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); overflow: hidden;">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.85rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.per_semester.col_semester') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.per_semester.col_mandatory') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.per_semester.col_elective') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.per_semester.col_credits') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.per_semester.col_cpl') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.per_semester.col_cpmk') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.per_semester.col_rps') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->selectedCurriculumDetail['per_semester'] as $sem)
                                            <tr wire:key="sem-row-{{ $sem['semester'] }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ $sem['semester_label'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $sem['mandatory_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $sem['elective_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                                    {{ $sem['total_credits'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $sem['cpl_mapped_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $sem['cpmk_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $sem['rps_count'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                <!-- TAB 3: CAPAIAN CPL -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_CPL)
                    @if ($this->selectedCurriculumDetail['capaian_cpl'] === [])
                        <x-filament::callout
                            color="gray"
                            icon="heroicon-o-clipboard-document-list"
                            :heading="__('curriculum_obe.modal.capaian_cpl.empty_heading')"
                            :description="__('curriculum_obe.modal.capaian_cpl.empty_description')"
                        />
                    @else
                        <div class="fi-ta-ctn" style="border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); overflow: hidden;">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="width: 7rem; text-align: left; padding: 0.55rem 0.85rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_cpl.col_code') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.85rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_cpl.col_description') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 7rem; text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_cpl.col_mk_count') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_cpl.col_target') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_cpl.col_attainment') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 8rem; text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_cpl.col_status') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->selectedCurriculumDetail['capaian_cpl'] as $cpl)
                                            <tr wire:key="cpl-row-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 700;">
                                                    {{ $cpl['code'] }}
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.8rem; line-height: 1.45;">
                                                    {{ $cpl['description'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $cpl['mapped_mk_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $cpl['target_display'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                                    {{ $cpl['attainment_display'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem;">
                                                    <x-filament::badge :color="$cpl['status_color']" size="sm">
                                                        {{ $cpl['status_label'] }}
                                                    </x-filament::badge>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                <!-- TAB 4: PENGUKURAN CPL -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_PENGUKURAN_CPL)
                    @if ($this->selectedCurriculumDetail['pengukuran_cpl'] === [])
                        <x-filament::callout
                            color="gray"
                            icon="heroicon-o-chart-bar"
                            :heading="__('curriculum_obe.modal.pengukuran_cpl.empty_heading')"
                            :description="__('curriculum_obe.modal.pengukuran_cpl.empty_description')"
                        />
                    @else
                        <div class="fi-ta-ctn" style="border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); overflow: hidden;">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_code') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_course') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_semester') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_credits') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_cpl') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_cpmk') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_rps') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_eval') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.pengukuran_cpl.col_students') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->selectedCurriculumDetail['pengukuran_cpl'] as $mk)
                                            <tr wire:key="mk-row-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem; font-weight: 600;">
                                                    {{ $mk['code'] }}
                                                </td>
                                                <td style="padding: 0.5rem 0.75rem; font-size: 0.8rem;">
                                                    {{ $mk['name'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem;">
                                                    {{ $mk['semester'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem;">
                                                    {{ $mk['credits'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem;">
                                                    {{ $mk['cpl_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem;">
                                                    {{ $mk['cpmk_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.5rem 0.6rem;">
                                                    <x-filament::badge :color="$mk['rps_ready'] ? 'success' : 'gray'" size="sm">
                                                        {{ $mk['rps_ready'] ? __('curriculum_obe.modal.pengukuran_cpl.yes') : __('curriculum_obe.modal.pengukuran_cpl.no') }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="text-align: center; padding: 0.5rem 0.6rem;">
                                                    <x-filament::badge :color="$mk['eval_ready'] ? 'success' : 'gray'" size="sm">
                                                        {{ $mk['eval_ready'] ? __('curriculum_obe.modal.pengukuran_cpl.yes') : __('curriculum_obe.modal.pengukuran_cpl.no') }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="text-align: center; padding: 0.5rem 0.6rem; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                                    {{ $mk['evaluated_students'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                <!-- TAB 5: CAPAIAN PL -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_CAPAIAN_PL)
                    @if ($this->selectedCurriculumDetail['capaian_pl'] === [])
                        <x-filament::callout
                            color="gray"
                            icon="heroicon-o-user-group"
                            :heading="__('curriculum_obe.modal.capaian_pl.empty_heading')"
                            :description="__('curriculum_obe.modal.capaian_pl.empty_description')"
                        />
                    @else
                        <div class="fi-ta-ctn" style="border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); overflow: hidden;">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: left; padding: 0.55rem 0.85rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_pl.col_code') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.85rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_pl.col_name') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.85rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_pl.col_profession') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 8rem; text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_pl.col_mapped_cpl') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 7.5rem; text-align: center; padding: 0.55rem 0.7rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.capaian_pl.col_attainment') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->selectedCurriculumDetail['capaian_pl'] as $pl)
                                            <tr wire:key="pl-row-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 700;">
                                                    {{ $pl['code'] }}
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 600;">
                                                    {{ $pl['name'] }}
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.8rem; opacity: 0.82;">
                                                    {{ $pl['profession'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem;">
                                                    {{ $pl['mapped_cpl_count'] }}
                                                </td>
                                                <td style="text-align: center; padding: 0.55rem 0.7rem; font-size: 0.8125rem;">
                                                    {{ $pl['attainment_display'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                <!-- TAB 6: ANALISIS LENGKAP -->
                @elseif ($this->activeModalTab === \App\Filament\Academic\Pages\Monitoring\CurriculumObeMonitoringPage::MODAL_TAB_ANALISIS_LENGKAP)
                    <div style="display: grid; gap: 0.9rem;">
                        <div class="obe-kpi-grid">
                            <div class="obe-kpi-card">
                                <span style="font-size: 0.75rem; opacity: 0.72;">
                                    {{ __('curriculum_obe.modal.analisis_lengkap.design_heading') }}
                                </span>
                                <span style="font-size: 1.35rem; font-weight: 800; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedCurriculumDetail['analisis_lengkap']['design_formatted'] }}
                                </span>
                            </div>

                            <div class="obe-kpi-card">
                                <span style="font-size: 0.75rem; opacity: 0.72;">
                                    {{ __('curriculum_obe.modal.analisis_lengkap.assessment_heading') }}
                                </span>
                                <span style="font-size: 1.35rem; font-weight: 800; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedCurriculumDetail['analisis_lengkap']['assessment_formatted'] }}
                                </span>
                            </div>

                            <div class="obe-kpi-card">
                                <span style="font-size: 0.75rem; opacity: 0.72;">
                                    {{ __('curriculum_obe.modal.analisis_lengkap.implementation_heading') }}
                                </span>
                                <span style="font-size: 1.35rem; font-weight: 800; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedCurriculumDetail['analisis_lengkap']['readiness_formatted'] }}
                                </span>
                            </div>
                        </div>

                        <div class="fi-ta-ctn" style="border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); overflow: hidden;">
                            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                <tbody>
                                    @foreach ($this->selectedCurriculumDetail['analisis_lengkap']['summary_metrics'] as $item)
                                        <tr wire:key="analysis-metric-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                            <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem; opacity: 0.8;">
                                                {{ $item['label'] }}
                                            </td>
                                            <td style="text-align: right; padding: 0.55rem 0.85rem; font-size: 0.8125rem; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                {{ $item['value'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <x-filament::callout
                            color="info"
                            icon="heroicon-o-information-circle"
                            :heading="__('curriculum_obe.modal.analisis_lengkap.notes_heading')"
                            :description="$this->selectedCurriculumDetail['analisis_lengkap']['note']"
                        />
                    </div>

                <!-- TAB 7: TEMUAN & TINDAKAN -->
                @else
                    @if ($this->selectedCurriculumDetail['temuan_tindakan'] === [])
                        <x-filament::callout
                            color="success"
                            icon="heroicon-o-check-circle"
                            :heading="__('curriculum_obe.modal.temuan_tindakan.empty_heading')"
                            :description="__('curriculum_obe.modal.temuan_tindakan.empty_description')"
                        />
                    @else
                        <div class="fi-ta-ctn" style="border-radius: 0.65rem; border: 1px solid rgba(128, 128, 128, 0.2); overflow: hidden;">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="width: 6.5rem; text-align: center; padding: 0.55rem 0.75rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.temuan_tindakan.col_severity') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 9rem; text-align: left; padding: 0.55rem 0.75rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.temuan_tindakan.col_category') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.85rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.temuan_tindakan.col_finding') }}
                                            </th>
                                            <th class="fi-ta-header-cell" style="width: 13rem; text-align: right; padding: 0.55rem 0.85rem; font-size: 0.74rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.16);">
                                                {{ __('curriculum_obe.modal.temuan_tindakan.col_source') }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->selectedCurriculumDetail['temuan_tindakan'] as $finding)
                                            <tr wire:key="finding-row-{{ $loop->index }}" class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.14);">
                                                <td style="text-align: center; padding: 0.55rem 0.75rem;">
                                                    <x-filament::badge :color="$finding['severity_color']" size="sm">
                                                        {{ $finding['severity_label'] }}
                                                    </x-filament::badge>
                                                </td>
                                                <td style="padding: 0.55rem 0.75rem; font-size: 0.78rem; font-weight: 600;">
                                                    {{ $finding['category'] }}
                                                </td>
                                                <td style="padding: 0.55rem 0.85rem; font-size: 0.8125rem;">
                                                    <div style="font-weight: 600;">{{ $finding['title'] }}</div>
                                                    <div style="font-size: 0.76rem; opacity: 0.75; margin-top: 0.15rem;">
                                                        {{ $finding['description'] }}
                                                    </div>
                                                </td>
                                                <td style="text-align: right; padding: 0.55rem 0.85rem; font-size: 0.76rem; opacity: 0.65;">
                                                    <span title="{{ __('curriculum_obe.disabled_tooltip') }}">
                                                        {{ $finding['source_page'] }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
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
</x-filament-panels::page>
