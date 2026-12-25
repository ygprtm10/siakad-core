<!-- Logic-free Evaluasi Mahasiswa (list-evaluasimhs) page under Perkuliahan > Administrasi -->
<x-filament-panels::page>
    <div
        x-data
        x-on:copy-evaluation-summary.window="if ($event.detail && $event.detail.text && navigator.clipboard) { navigator.clipboard.writeText($event.detail.text); }"
        style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;"
    >
        <!-- 2x2 Native Filament 5 Filter Form -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- Native Filament 5 Hero KPI Section (Dark & Light Mode Compatible) -->
        <x-filament::section
            :heading="__('academic.administrasi.student_evaluation.hero.title')"
            icon="heroicon-o-clipboard-document-check"
            icon-color="primary"
            style="min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;"
        >
            <x-slot name="description">
                {{ $this->pageData['unit_label'] ?? '-' }} · {{ $this->pageData['period_name'] ?? '-' }}
                @if (! empty($this->pageData['computed_at_label']))
                    · {{ __('academic.administrasi.student_evaluation.hero.updated_at', ['time' => $this->pageData['computed_at_label']]) }}
                @endif
            </x-slot>

            <x-slot name="afterHeader">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <x-filament::button
                        type="button"
                        color="gray"
                        size="sm"
                        icon="heroicon-o-document-text"
                        wire:click="mountAction('openSummary')"
                    >
                        {{ __('academic.administrasi.student_evaluation.actions.summary') }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="$this->reportPrintUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        color="info"
                        size="sm"
                        icon="heroicon-o-printer"
                    >
                        {{ __('academic.administrasi.student_evaluation.actions.print_report') }}
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="warning"
                        size="sm"
                        icon="heroicon-o-arrow-path"
                        wire:click="mountAction('recomputeEvaluation')"
                    >
                        {{ __('academic.administrasi.student_evaluation.actions.recompute') }}
                    </x-filament::button>
                </div>
            </x-slot>

            <!-- 4 KPI Counters -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.85rem; width: 100%; min-width: 0;">
                <x-filament::section compact style="min-width: 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.8;">
                            {{ __('academic.administrasi.student_evaluation.kpi.dropout_risk') }}
                        </span>
                        <x-filament::badge color="danger" size="sm" icon="heroicon-m-exclamation-triangle" />
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
                        {{ $this->pageData['kpi']['dropout_risk'] ?? 0 }}
                    </div>
                </x-filament::section>

                <x-filament::section compact style="min-width: 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.8;">
                            {{ __('academic.administrasi.student_evaluation.kpi.not_on_time') }}
                        </span>
                        <x-filament::badge color="warning" size="sm" icon="heroicon-m-clock" />
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
                        {{ $this->pageData['kpi']['not_on_time'] ?? 0 }}
                    </div>
                </x-filament::section>

                <x-filament::section compact style="min-width: 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.8;">
                            {{ __('academic.administrasi.student_evaluation.kpi.needs_attention') }}
                        </span>
                        <x-filament::badge color="info" size="sm" icon="heroicon-m-eye" />
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
                        {{ $this->pageData['kpi']['needs_attention'] ?? 0 }}
                    </div>
                </x-filament::section>

                <x-filament::section compact style="min-width: 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.8;">
                            {{ __('academic.administrasi.student_evaluation.kpi.on_track') }}
                        </span>
                        <x-filament::badge color="success" size="sm" icon="heroicon-m-check-circle" />
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
                        {{ $this->pageData['kpi']['on_track'] ?? 0 }}
                    </div>
                </x-filament::section>
            </div>
        </x-filament::section>

        <!-- Native Filament 5 Evaluation Table -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
