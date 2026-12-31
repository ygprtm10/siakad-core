<x-filament-panels::page>
    <!-- SIM Akademik Proyeksi Kelas (proyeksikelas); 100% native Filament 5 surfaces, logic-free Blade -->
    <style>
        .cp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.65rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        @media (min-width: 640px) {
            .cp-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .cp-kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        @media (min-width: 1280px) {
            .cp-kpi-grid {
                grid-template-columns: repeat(7, minmax(0, 1fr));
            }
        }
        .cp-kpi-card {
            border-radius: 0.6rem;
            border: 1px solid rgba(128, 128, 128, 0.2);
            padding: 0.72rem 0.82rem;
            display: grid;
            gap: 0.22rem;
            align-content: start;
            min-width: 0;
            background: rgba(148, 163, 184, 0.05);
        }
        .cp-text-success {
            color: #15803D;
        }
        .dark .cp-text-success {
            color: #4ADE80;
        }
        .cp-text-danger {
            color: #DC2626;
        }
        .dark .cp-text-danger {
            color: #F87171;
        }
        .cp-prodi-table-wrap {
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            box-sizing: border-box;
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
        }
        .cp-prodi-table-wrap table {
            display: table;
            width: 100%;
            min-width: 100%;
            border-collapse: collapse;
        }
        .cp-prodi-table-wrap th {
            padding: 0.55rem 0.75rem;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            border-bottom: 1px solid rgba(128, 128, 128, 0.2);
            background: rgba(148, 163, 184, 0.08);
            text-align: left;
        }
        .cp-prodi-table-wrap td {
            padding: 0.55rem 0.75rem;
            font-size: 0.8125rem;
            border-top: 1px solid rgba(128, 128, 128, 0.14);
            vertical-align: middle;
        }
        /* Scoped full-width table geometry strictly for Kuota per Program Studi modal */
        .proj-quota-modal,
        .proj-quota-modal * {
            box-sizing: border-box;
        }
        .proj-quota-modal {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.9rem;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        .proj-quota-modal .proj-quota-table-wrap {
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            border-radius: 0.65rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
        }
        .proj-quota-modal table {
            display: table;
            width: 100%;
            min-width: 100%;
            border-collapse: collapse;
        }
        .proj-quota-modal th {
            padding: 0.55rem 0.65rem;
            font-size: 0.71rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            border-bottom: 1px solid rgba(128, 128, 128, 0.2);
            background: rgba(148, 163, 184, 0.08);
        }
        .proj-quota-modal td {
            padding: 0.55rem 0.65rem;
            font-size: 0.8rem;
            border-top: 1px solid rgba(128, 128, 128, 0.14);
            vertical-align: middle;
        }
        .proj-quota-modal tfoot td {
            background: rgba(148, 163, 184, 0.1);
            font-weight: 700;
            border-top: 1px solid rgba(128, 128, 128, 0.28);
        }
        .proj-shared-tag {
            display: inline-block;
            margin-left: 0.25rem;
            padding: 0.08rem 0.38rem;
            border-radius: 9999px;
            font-size: 0.66rem;
            font-weight: 600;
            border: 1px solid rgba(100, 116, 139, 0.35);
            background: rgba(148, 163, 184, 0.14);
            opacity: 0.85;
            white-space: nowrap;
        }
    </style>

    <div class="min-w-0 w-full max-w-full" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- Top 2x3 Reactive Filter Card -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- Banner: Hasil Proyeksi Kelas (Neutral Semantic Filament 5 Surface, Light & Dark Safe) -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-filament::section compact>
                <div class="min-w-0 w-full max-w-full" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.85rem;">
                    <div style="display: grid; gap: 0.25rem; min-width: 0;">
                        <h2 style="margin: 0; font-size: 1.05rem; font-weight: 700; line-height: 1.3;">
                            {{ __('class_projection.banner.heading') }}
                        </h2>
                        <div style="font-size: 0.8rem; opacity: 0.78;">
                            {{ $this->pageViewData['banner_subtitle'] }}
                        </div>
                    </div>

                    <div class="shrink-0" style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                        <x-filament::button
                            type="button"
                            size="sm"
                            color="gray"
                            icon="heroicon-o-document-text"
                            wire:click="openSummaryModal"
                        >
                            {{ __('class_projection.actions.summary') }}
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
                            {{ __('class_projection.actions.print_report') }}
                        </x-filament::button>

                        <x-filament::button
                            type="button"
                            size="sm"
                            color="primary"
                            icon="heroicon-o-arrow-path"
                            wire:click="openRefreshConfirmModal"
                        >
                            {{ __('class_projection.actions.refresh_data') }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        </div>

        <!-- Section 1: Kesiapan KRS Mahasiswa (7 KPI Mini-Cards + 5-Col Per-Prodi Full-Width Table) -->
        <div class="min-w-0 w-full max-w-full" style="min-width: 0; width: 100%; max-width: 100%;">
            <x-filament::section compact>
                <div style="display: grid; gap: 1rem; min-width: 0; width: 100%;">
                    <!-- Section Header + 2 Disabled Placeholder Buttons -->
                    <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 0.75rem;">
                        <div style="display: grid; gap: 0.2rem; min-width: 0;">
                            <h3 style="margin: 0; font-size: 0.96rem; font-weight: 700;">
                                {{ __('class_projection.readiness.heading') }}
                            </h3>
                            <span style="font-size: 0.78rem; opacity: 0.74;">
                                {{ __('class_projection.readiness.sublabel') }}
                            </span>
                        </div>

                        <div class="shrink-0" style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                            @if (filled($this->shortcutUrls['study_program_setting'] ?? null))
                                <x-filament::button
                                    tag="a"
                                    :href="$this->shortcutUrls['study_program_setting']"
                                    target="_blank"
                                    rel="noopener"
                                    size="sm"
                                    color="gray"
                                    icon="heroicon-o-arrow-top-right-on-square"
                                >
                                    {{ __('class_projection.actions.study_program_setting') }}
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    size="sm"
                                    color="gray"
                                    icon="heroicon-o-arrow-top-right-on-square"
                                    disabled
                                    :tooltip="__('class_projection.disabled_tooltip')"
                                >
                                    {{ __('class_projection.actions.study_program_setting') }}
                                </x-filament::button>
                            @endif

                            @if (filled($this->shortcutUrls['advisor_setting'] ?? null))
                                <x-filament::button
                                    tag="a"
                                    :href="$this->shortcutUrls['advisor_setting']"
                                    target="_blank"
                                    rel="noopener"
                                    size="sm"
                                    color="gray"
                                    icon="heroicon-o-arrow-top-right-on-square"
                                >
                                    {{ __('class_projection.actions.advisor_setting') }}
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    size="sm"
                                    color="gray"
                                    icon="heroicon-o-arrow-top-right-on-square"
                                    disabled
                                    :tooltip="__('class_projection.disabled_tooltip')"
                                >
                                    {{ __('class_projection.actions.advisor_setting') }}
                                </x-filament::button>
                            @endif
                        </div>
                    </div>

                    <!-- 7 KPI Mini-Cards -->
                    <div class="cp-kpi-grid">
                        <div class="cp-kpi-card">
                            <span style="font-size: 1.2rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->pageViewData['kpis']['projected_students'] }}
                            </span>
                            <span style="font-size: 0.74rem; opacity: 0.78; line-height: 1.3;">
                                {{ __('class_projection.readiness.kpi_projected') }}
                            </span>
                        </div>

                        <div class="cp-kpi-card">
                            <span class="cp-text-success" style="font-size: 1.12rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->pageViewData['kpis']['ready_students'] }} ({{ $this->pageViewData['kpis']['ready_pct_label'] }})
                            </span>
                            <span style="font-size: 0.74rem; opacity: 0.78; line-height: 1.3;">
                                {{ __('class_projection.readiness.kpi_ready') }}
                            </span>
                        </div>

                        <div class="cp-kpi-card">
                            <span
                                class="{{ $this->pageViewData['kpis']['no_akm'] > 0 ? 'cp-text-danger' : '' }}"
                                style="font-size: 1.2rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;"
                            >
                                {{ $this->pageViewData['kpis']['no_akm'] }}
                            </span>
                            <span style="font-size: 0.74rem; opacity: 0.78; line-height: 1.3;">
                                {{ __('class_projection.readiness.kpi_no_akm') }}
                            </span>
                        </div>

                        <div class="cp-kpi-card">
                            <span
                                class="{{ $this->pageViewData['kpis']['no_advisor'] > 0 ? 'cp-text-danger' : '' }}"
                                style="font-size: 1.2rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;"
                            >
                                {{ $this->pageViewData['kpis']['no_advisor'] }}
                            </span>
                            <span style="font-size: 0.74rem; opacity: 0.78; line-height: 1.3;">
                                {{ __('class_projection.readiness.kpi_no_advisor') }}
                            </span>
                        </div>

                        <div class="cp-kpi-card">
                            <span
                                class="{{ $this->pageViewData['kpis']['blocked_academic'] > 0 ? 'cp-text-danger' : '' }}"
                                style="font-size: 1.2rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;"
                            >
                                {{ $this->pageViewData['kpis']['blocked_academic'] }}
                            </span>
                            <span style="font-size: 0.74rem; opacity: 0.78; line-height: 1.3;">
                                {{ __('class_projection.readiness.kpi_blocked_academic') }}
                            </span>
                        </div>

                        <div class="cp-kpi-card">
                            <span style="font-size: 1.2rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->pageViewData['kpis']['prereq_blocked'] }}
                            </span>
                            <span style="font-size: 0.74rem; opacity: 0.78; line-height: 1.3;">
                                {{ __('class_projection.readiness.kpi_prereq_blocked') }}
                            </span>
                        </div>

                        <div class="cp-kpi-card">
                            <span style="font-size: 1.2rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums;">
                                {{ $this->pageViewData['kpis']['krs_filled'] }} / {{ $this->pageViewData['kpis']['krs_approved'] }}
                            </span>
                            <span style="font-size: 0.74rem; opacity: 0.78; line-height: 1.3;">
                                {{ __('class_projection.readiness.kpi_krs_filled_approved') }}
                            </span>
                        </div>
                    </div>

                    <!-- Readiness Rule Explanation Note -->
                    <p style="margin: 0; font-size: 0.78rem; opacity: 0.78; line-height: 1.5;">
                        {{ __('class_projection.readiness.note') }}
                    </p>

                    <!-- Full-Width 5-Column Per-Prodi Readiness Table -->
                    @if (! empty($this->pageViewData['prodi_rows']))
                        <div class="cp-prodi-table-wrap">
                            <table>
                                <colgroup>
                                    <col style="width: 34%;">
                                    <col style="width: 12%;">
                                    <col style="width: 14%;">
                                    <col style="width: 20%;">
                                    <col style="width: 20%;">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th style="width: 34%;">{{ __('class_projection.readiness.col_prodi') }}</th>
                                        <th style="width: 12%; text-align: center;">{{ __('class_projection.readiness.col_students') }}</th>
                                        <th style="width: 14%; text-align: center;">{{ __('class_projection.readiness.col_krs_setting') }}</th>
                                        <th style="width: 20%;">{{ __('class_projection.readiness.col_krs_dates') }}</th>
                                        <th style="width: 20%;">{{ __('class_projection.readiness.col_krs_validation') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->pageViewData['prodi_rows'] as $row)
                                        <tr wire:key="cp-prodi-row-{{ $row['study_program_id'] }}">
                                            <td style="font-weight: 600;">{{ $row['prodi_label'] }}</td>
                                            <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                {{ $row['students_count'] }}
                                            </td>
                                            <td style="text-align: center;">
                                                <x-filament::badge
                                                    :color="$row['krs_is_open'] ? 'success' : 'danger'"
                                                    size="sm"
                                                >
                                                    {{ $row['krs_is_open'] ? __('class_projection.readiness.krs_open') : __('class_projection.readiness.krs_closed') }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="font-size: 0.78rem;">{{ $row['krs_dates_label'] }}</td>
                                            <td style="font-size: 0.78rem;">{{ $row['krs_validation_dates_label'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <x-filament::callout
                            color="gray"
                            icon="heroicon-o-information-circle"
                            :description="__('class_projection.readiness.empty_prodi')"
                        />
                    @endif

                    @if ($this->pageViewData['closed_krs_prodi_count'] > 0)
                        <x-filament::callout
                            color="warning"
                            icon="heroicon-o-exclamation-triangle"
                            :description="__('class_projection.readiness.closed_warning', ['count' => $this->pageViewData['closed_krs_prodi_count']])"
                        />
                    @endif
                </div>
            </x-filament::section>
        </div>

        <!-- Section 2: Proyeksi per Mata Kuliah (16-Col Native Filament 5 Table + Disabled Kelas Kuliah Button) -->
        <div class="min-w-0 w-full max-w-full" style="display: grid; gap: 0.75rem; min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                <h3 style="margin: 0; font-size: 0.98rem; font-weight: 700;">
                    {{ __('class_projection.table.heading') }}
                </h3>

                @if (filled($this->shortcutUrls['lecture_classes'] ?? null))
                    <x-filament::button
                        tag="a"
                        :href="$this->shortcutUrls['lecture_classes']"
                        target="_blank"
                        rel="noopener"
                        size="sm"
                        color="gray"
                        icon="heroicon-o-arrow-top-right-on-square"
                    >
                        {{ __('class_projection.actions.lecture_classes') }}
                    </x-filament::button>
                @else
                    <x-filament::button
                        type="button"
                        size="sm"
                        color="gray"
                        icon="heroicon-o-arrow-top-right-on-square"
                        disabled
                        :tooltip="__('class_projection.disabled_tooltip')"
                    >
                        {{ __('class_projection.actions.lecture_classes') }}
                    </x-filament::button>
                @endif
            </div>

            <div class="min-w-0 w-full max-w-full" data-class-projection-table style="min-width: 0; width: 100%; max-width: 100%;">
                {{ $this->table }}
            </div>
        </div>
    </div>

    <!-- MODAL 1: RINGKASAN PROYEKSI KELAS -->
    <x-filament::modal id="class-projection-summary-modal" width="2xl">
        <x-slot name="heading">
            {{ $this->summaryModalData['title'] }}
        </x-slot>

        <x-slot name="description">
            {{ $this->summaryModalData['subtitle'] }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <x-filament::section compact :heading="__('class_projection.summary_modal.conditions_heading')">
                <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                    @foreach ($this->summaryModalData['conditions'] as $condition)
                        <li wire:key="cp-summary-cond-{{ $loop->index }}">{{ $condition }}</li>
                    @endforeach
                </ul>
            </x-filament::section>

            <x-filament::section compact :heading="$this->summaryModalData['shortage_heading']">
                @if (! empty($this->summaryModalData['shortage_courses']))
                    <ol style="margin: 0; padding-left: 1.35rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                        @foreach ($this->summaryModalData['shortage_courses'] as $item)
                            <li wire:key="cp-summary-short-{{ $loop->index }}">{{ $item }}</li>
                        @endforeach
                    </ol>
                @else
                    <p style="margin: 0; font-size: 0.875rem; opacity: 0.78;">
                        {{ $this->summaryModalData['shortage_empty'] }}
                    </p>
                @endif
            </x-filament::section>

            <x-filament::section compact :heading="__('class_projection.summary_modal.recommendations_heading')">
                @if (! empty($this->summaryModalData['recommendations']))
                    <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem; line-height: 1.55;">
                        @foreach ($this->summaryModalData['recommendations'] as $recommendation)
                            <li wire:key="cp-summary-rec-{{ $loop->index }}">{{ $recommendation }}</li>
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
                    {{ __('class_projection.actions.copy') }}
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    :href="$this->summaryModalData['print_summary_url']"
                    target="_blank"
                    rel="noopener"
                    color="info"
                    icon="heroicon-o-printer"
                >
                    {{ __('class_projection.actions.print') }}
                </x-filament::button>

                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="closeSummaryModal"
                >
                    {{ __('class_projection.actions.close') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 2A: KONFIRMASI PERBARUI DATA PROYEKSI KELAS -->
    <x-filament::modal
        id="class-projection-refresh-confirm-modal"
        width="md"
        alignment="center"
        icon="heroicon-o-arrow-path"
        icon-color="primary"
    >
        <x-slot name="heading">
            {{ __('class_projection.refresh_confirm_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('class_projection.refresh_confirm_modal.description') }}
        </x-slot>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeRefreshConfirmModal"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('class_projection.actions.cancel') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                wire:click="confirmAndStartRefresh"
                wire:loading.attr="disabled"
                wire:target="confirmAndStartRefresh"
            >
                {{ __('class_projection.actions.continue') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 2: PERBARUI DATA PROYEKSI KELAS (1 STEP) -->
    <x-filament::modal id="class-projection-refresh-modal" width="lg" :close-by-clicking-away="false">
        <x-slot name="heading">
            {{ __('class_projection.refresh_modal.heading') }}
        </x-slot>

        <x-slot name="description">
            {{ __('class_projection.refresh_modal.description') }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <!-- Live Progress Bar (0% -> 100%, green when completed) -->
            <div style="display: grid; gap: 0.35rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8125rem; font-weight: 600;">
                    <span>{{ __('class_projection.refresh_modal.progress_label') }}</span>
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
                        wire:key="cp-refresh-step-{{ $step['index'] }}"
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
                    :heading="__('class_projection.refresh_modal.completed_summary', ['seconds' => $this->refreshTotalSeconds])"
                    :description="__('class_projection.refresh_modal.total_time_initiator', [
                        'seconds' => $this->refreshTotalSeconds,
                        'user' => $this->refreshInitiatorName ?: __('class_projection.system_user'),
                    ])"
                />
            @elseif ($this->isRefreshing)
                <div style="font-size: 0.78rem; opacity: 0.75;">
                    {{ __('class_projection.refresh_modal.running_footer_hint', [
                        'user' => $this->refreshInitiatorName ?: __('class_projection.system_user'),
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
                {{ __('class_projection.actions.close') }}
            </x-filament::button>

            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-o-arrow-path"
                :disabled="$this->isRefreshing"
                wire:click="reloadMonitoringPage"
            >
                {{ __('class_projection.actions.reload_data') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 3: KUOTA PER PROGRAM STUDI (8-COLUMN FULL-WIDTH TABLE) -->
    <x-filament::modal id="class-projection-quota-modal" width="5xl">
        <x-slot name="heading">
            {{ $this->selectedQuotaModalData['title'] ?? __('class_projection.quota_modal.title') }}
        </x-slot>

        <x-slot name="description">
            {{ $this->selectedQuotaModalData['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->selectedQuotaModalData['found'] ?? false)
            <div class="proj-quota-modal">
                <x-filament::callout
                    :color="$this->selectedQuotaModalData['callout_color']"
                    :icon="$this->selectedQuotaModalData['callout_icon']"
                    :description="$this->selectedQuotaModalData['callout_message']"
                />

                <div class="proj-quota-table-wrap">
                    <table>
                        <colgroup>
                            <col style="width: 24%;">
                            <col style="width: 6%;">
                            <col style="width: 11%;">
                            <col style="width: 10%;">
                            <col style="width: 12%;">
                            <col style="width: 13%;">
                            <col style="width: 10%;">
                            <col style="width: 14%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th style="width: 24%; text-align: left;">{{ __('class_projection.quota_modal.col_prodi') }}</th>
                                <th style="width: 6%; text-align: center;">{{ __('class_projection.quota_modal.col_sem') }}</th>
                                <th style="width: 11%; text-align: center;">{{ __('class_projection.quota_modal.col_students') }}</th>
                                <th style="width: 10%; text-align: center;">{{ __('class_projection.quota_modal.col_krs_taken') }}</th>
                                <th style="width: 12%; text-align: center;">{{ __('class_projection.quota_modal.col_usable_classes') }}</th>
                                <th style="width: 13%; text-align: center;">{{ __('class_projection.quota_modal.col_capacity') }}</th>
                                <th style="width: 10%; text-align: center;">{{ __('class_projection.quota_modal.col_shortage') }}</th>
                                <th style="width: 14%; text-align: left;">{{ __('class_projection.quota_modal.col_classes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->selectedQuotaModalData['rows'] as $row)
                                <tr wire:key="proj-quota-row-{{ $loop->index }}">
                                    <td style="font-weight: 600;">{{ $row['prodi_name'] }}</td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['semester'] }}</td>
                                    <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $row['students'] }}</td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['krs_taken'] }}</td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['usable_classes'] }}</td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                        <span>{{ $row['capacity'] }}</span>
                                        @if ($row['is_shared'])
                                            <span class="proj-shared-tag">{{ __('class_projection.quota_modal.shared_tag') }}</span>
                                        @endif
                                    </td>
                                    <td
                                        class="{{ $row['shortage'] > 0 ? 'cp-text-danger' : '' }}"
                                        style="text-align: center; font-weight: {{ $row['shortage'] > 0 ? '700' : '500' }}; font-variant-numeric: tabular-nums;"
                                    >
                                        {{ $row['shortage_label'] }}
                                    </td>
                                    <td>{{ $row['class_names'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">{{ __('class_projection.quota_modal.total_label') }}</td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedQuotaModalData['totals']['students'] }}
                                </td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedQuotaModalData['totals']['krs_taken'] }}
                                </td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedQuotaModalData['totals']['usable_classes'] }}
                                </td>
                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                    {{ $this->selectedQuotaModalData['totals']['capacity'] }}
                                </td>
                                <td
                                    class="{{ $this->selectedQuotaModalData['totals']['shortage'] > 0 ? 'cp-text-danger' : '' }}"
                                    style="text-align: center; font-variant-numeric: tabular-nums;"
                                >
                                    {{ $this->selectedQuotaModalData['totals']['shortage_label'] }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <p style="margin: 0; font-size: 0.75rem; opacity: 0.76; line-height: 1.5;">
                    {{ $this->selectedQuotaModalData['note'] }}
                </p>
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="closeQuotaModal"
            >
                {{ __('class_projection.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
