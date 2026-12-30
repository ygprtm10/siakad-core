<x-filament-panels::page>
    <!-- SIM Akademik Monitoring > Siklus Akademik (monitoring-siklusakademik); 100% native Filament 5 surfaces, logic-free Blade, zero raw form inputs -->
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; width: 100%; max-width: 100%; min-width: 0;">
        <!-- 3 Live Filters -->
        <div>
            {{ $this->form }}
        </div>

        @if (! $this->viewData['has_snapshot'])
            <!-- Empty State Before First Snapshot Computation -->
            <x-filament::section>
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 3rem 1.5rem; gap: 0.85rem;">
                    <x-filament::badge color="gray" size="lg" icon="heroicon-o-clock" />
                    <h2 style="margin: 0; font-size: 1.125rem; font-weight: 700;">
                        {{ $this->viewData['empty_title'] }}
                    </h2>
                    <p style="margin: 0; max-width: 34rem; font-size: 0.875rem; opacity: 0.78; line-height: 1.55;">
                        {{ $this->viewData['empty_description'] }}
                    </p>
                    <div style="margin-top: 0.5rem;">
                        <x-filament::button
                            type="button"
                            color="primary"
                            icon="heroicon-o-arrow-path"
                            wire:click="startRefresh"
                        >
                            {{ __('academic_cycle.actions.refresh_data') }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @else
            <!-- Snapshot Status Line -->
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; font-size: 0.8125rem; opacity: 0.8;">
                <span>
                    {{ __('academic_cycle.snapshot_meta.updated_at', [
                        'time' => $this->viewData['computed_at_label'],
                        'user' => $this->viewData['computed_by_name'],
                        'duration' => $this->viewData['duration_label'],
                    ]) }}
                </span>
                <span>
                    {{ __('academic_cycle.snapshot_meta.scope_summary', [
                        'unit' => $this->viewData['unit_label'],
                        'level' => $this->viewData['education_level_label'],
                        'count' => $this->viewData['prodi_count'],
                    ]) }}
                </span>
            </div>

            <!-- PDDIKTI Closure Info Strip -->
            @if (! empty($this->viewData['pddikti']))
                <x-filament::callout
                    color="info"
                    icon="heroicon-o-information-circle"
                    :heading="__('academic_cycle.pddikti.strip_heading', ['period' => $this->viewData['pddikti']['prev_period_name']])"
                    :description="$this->viewData['pddikti']['strip_message']"
                >
                    <x-slot name="controls">
                        <x-filament::button
                            type="button"
                            size="sm"
                            color="info"
                            icon="heroicon-o-building-library"
                            wire:click="openPddiktiModal"
                        >
                            {{ __('academic_cycle.pddikti.view_by_prodi') }}
                        </x-filament::button>
                    </x-slot>
                </x-filament::callout>
            @endif

            <!-- 5 Stepper Cards (Agenda, 1 Kurikulum, 2 Persiapan KRS, 3 Perkuliahan, 4 Penilaian) -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(11.5rem, 1fr)); gap: 0.75rem;">
                @foreach ($this->viewData['stepper_cards'] as $card)
                    <button
                        type="button"
                        wire:key="stepper-{{ $card['tab'] }}"
                        wire:click="switchTab('{{ $card['tab'] }}')"
                        class="fi-section"
                        style="text-align: left; padding: 0.875rem 1rem; border-radius: 0.75rem; cursor: pointer; display: grid; gap: 0.45rem; transition: border-color 150ms ease, box-shadow 150ms ease; border: {{ $this->activeTab === $card['tab'] ? '2px solid rgb(var(--primary-500, 59 130 246))' : '1px solid rgba(128, 128, 128, 0.22)' }};"
                    >
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                            <span style="font-size: 0.875rem; font-weight: 700;">
                                {{ $card['title'] }}
                            </span>
                            <x-filament::badge :color="$card['badge_color']" size="sm">
                                {{ $card['badge_text'] }}
                            </x-filament::badge>
                        </div>
                        <span style="font-size: 0.75rem; opacity: 0.72;">
                            {{ $card['subtitle'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- TAB 0: AGENDA -->
            @if ($this->activeTab === \App\Filament\Academic\Pages\Monitoring\AcademicCycleMonitoringPage::TAB_AGENDA)
                <!-- Horizontal Semester Timeline Card -->
                <x-filament::section
                    :heading="$this->viewData['timeline']['heading']"
                    :description="$this->viewData['timeline']['start_label'] . ' — ' . $this->viewData['timeline']['end_label']"
                    icon="heroicon-o-calendar-days"
                    icon-color="primary"
                >
                    <x-slot name="afterHeader">
                        <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span style="font-size: 0.8125rem; opacity: 0.8;">
                                {{ $this->viewData['timeline']['today_label'] }}
                            </span>
                            <x-filament::badge color="primary" size="sm">
                                {{ $this->viewData['timeline']['today_pill'] }}
                            </x-filament::badge>
                        </div>
                    </x-slot>

                    <!-- Timeline Track -->
                    <div style="padding: 1.5rem 0.5rem 0.5rem 0.5rem;">
                        <div style="position: relative; height: 4.5rem;">
                            <!-- Base horizontal rail -->
                            <div style="position: absolute; left: 0; right: 0; top: 1.75rem; height: 4px; border-radius: 9999px; background: rgba(148, 163, 184, 0.35);"></div>

                            <!-- Elapsed progress rail up to today -->
                            <div style="position: absolute; left: 0; width: {{ $this->viewData['timeline']['today_pct'] }}%; top: 1.75rem; height: 4px; border-radius: 9999px; background: rgb(var(--primary-500, 59 130 246));"></div>

                            <!-- Today vertical indicator -->
                            <div
                                style="position: absolute; left: {{ $this->viewData['timeline']['today_pct'] }}%; top: 0.35rem; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; pointer-events: none;"
                            >
                                <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 9999px; background: rgb(var(--primary-600, 37 99 235)); color: #FFFFFF; white-space: nowrap;">
                                    {{ $this->viewData['timeline']['today_pill'] }}
                                </span>
                                <span style="width: 2px; height: 2rem; background: rgb(var(--primary-600, 37 99 235));"></span>
                            </div>

                            <!-- Milestone dots -->
                            @foreach ($this->viewData['timeline']['milestones'] as $ms)
                                <button
                                    type="button"
                                    wire:key="ms-{{ $ms['id'] }}"
                                    wire:click="openDeadlineModal('{{ $ms['id'] }}')"
                                    title="{{ $ms['title'] }} ({{ $ms['date_label'] }})"
                                    style="position: absolute; left: {{ $ms['pct'] }}%; top: 1.38rem; transform: translateX(-50%); background: transparent; border: none; padding: 0; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 0.25rem;"
                                >
                                    @if ($ms['is_pddikti'])
                                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 1.25rem; height: 1.25rem; border-radius: 9999px; background: #DC2626; color: #FFFFFF; font-size: 0.65rem; font-weight: 800; box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.2);">
                                            !
                                        </span>
                                        <span style="font-size: 0.62rem; font-weight: 700; padding: 0.05rem 0.35rem; border-radius: 0.25rem; background: rgba(220, 38, 38, 0.14); color: #DC2626; white-space: nowrap;">
                                            PDDikti
                                        </span>
                                    @else
                                        <span style="display: inline-block; width: 0.875rem; height: 0.875rem; border-radius: 9999px; background: {{ $ms['dot_color'] }}; border: 2px solid #FFFFFF; box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.18);"></span>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        <!-- Monthly Ticks -->
                        <div style="position: relative; height: 1.5rem; border-top: 1px dashed rgba(148, 163, 184, 0.35); margin-top: 0.5rem;">
                            @foreach ($this->viewData['timeline']['ticks'] as $tick)
                                <span
                                    style="position: absolute; left: {{ $tick['pct'] }}%; top: 0.3rem; transform: translateX(-50%); font-size: 0.72rem; opacity: 0.72; white-space: nowrap;"
                                >
                                    {{ $tick['label'] }}
                                </span>
                            @endforeach
                        </div>

                        <!-- Timeline Legend -->
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem; margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid rgba(128, 128, 128, 0.16); font-size: 0.78rem;">
                            <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <span style="width: 0.65rem; height: 0.65rem; border-radius: 9999px; background: #16A34A;"></span>
                                {{ __('academic_cycle.timeline.legend.met') }}
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <span style="width: 0.65rem; height: 0.65rem; border-radius: 9999px; background: #DC2626;"></span>
                                {{ __('academic_cycle.timeline.legend.overdue') }}
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <span style="width: 0.65rem; height: 0.65rem; border-radius: 9999px; background: #94A3B8;"></span>
                                {{ __('academic_cycle.timeline.legend.upcoming') }}
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 0.95rem; height: 0.95rem; border-radius: 9999px; background: #DC2626; color: #FFFFFF; font-size: 0.6rem; font-weight: 800;">!</span>
                                {{ __('academic_cycle.timeline.legend.pddikti') }}
                            </span>
                        </div>
                    </div>
                </x-filament::section>

                <!-- 2-Column Bottom Grid: Overdue vs Upcoming 14 Days -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(20rem, 1fr)); gap: 1.25rem; align-items: start;">
                    <!-- Left: Overdue Deadlines -->
                    <x-filament::section
                        :heading="__('academic_cycle.agenda.overdue_heading', ['count' => count($this->viewData['overdue_deadlines'])])"
                        icon="heroicon-o-exclamation-triangle"
                        icon-color="danger"
                    >
                        @if ($this->viewData['overdue_deadlines'] === [])
                            <x-filament::callout
                                color="success"
                                icon="heroicon-o-check-circle"
                                :heading="__('academic_cycle.agenda.no_overdue')"
                            />
                        @else
                            <div style="display: grid; gap: 0.75rem;">
                                @foreach ($this->viewData['overdue_deadlines'] as $deadline)
                                    <button
                                        type="button"
                                        wire:key="overdue-{{ $deadline['id'] }}"
                                        wire:click="openDeadlineModal('{{ $deadline['id'] }}')"
                                        style="text-align: left; width: 100%; padding: 0.875rem 1rem; border-radius: 0.625rem; border: 1px solid rgba(220, 38, 38, 0.28); background: rgba(220, 38, 38, 0.04); cursor: pointer; display: grid; gap: 0.35rem;"
                                    >
                                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem;">
                                            <span style="font-size: 0.875rem; font-weight: 700;">
                                                {{ $deadline['title'] }}
                                            </span>
                                            <x-filament::badge color="danger" size="sm">
                                                {{ $deadline['days_label'] }}
                                            </x-filament::badge>
                                        </div>
                                        <span style="font-size: 0.8125rem; opacity: 0.8;">
                                            {{ $deadline['subtitle'] }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </x-filament::section>

                    <!-- Right: Upcoming 14 Days Deadlines -->
                    <x-filament::section
                        :heading="__('academic_cycle.agenda.upcoming_heading', ['count' => count($this->viewData['upcoming_deadlines'])])"
                        icon="heroicon-o-clock"
                        icon-color="warning"
                    >
                        @if ($this->viewData['upcoming_deadlines'] === [])
                            <x-filament::callout
                                color="gray"
                                icon="heroicon-o-calendar"
                                :heading="__('academic_cycle.agenda.no_upcoming')"
                            />
                        @else
                            <div style="display: grid; gap: 0.75rem;">
                                @foreach ($this->viewData['upcoming_deadlines'] as $deadline)
                                    <button
                                        type="button"
                                        wire:key="upcoming-{{ $deadline['id'] }}"
                                        wire:click="openDeadlineModal('{{ $deadline['id'] }}')"
                                        style="text-align: left; width: 100%; padding: 0.875rem 1rem; border-radius: 0.625rem; border: 1px solid rgba(217, 119, 6, 0.28); background: rgba(217, 119, 6, 0.04); cursor: pointer; display: grid; gap: 0.35rem;"
                                    >
                                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem;">
                                            <span style="font-size: 0.875rem; font-weight: 700;">
                                                {{ $deadline['title'] }}
                                            </span>
                                            <x-filament::badge color="warning" size="sm">
                                                {{ $deadline['days_label'] }}
                                            </x-filament::badge>
                                        </div>
                                        <span style="font-size: 0.8125rem; opacity: 0.8;">
                                            {{ $deadline['subtitle'] }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </x-filament::section>
                </div>
            @else
                <!-- TABS 1..4: PER-PRODI CHECKPOINT TABLE (NATIVE FILAMENT 5 NEUTRAL SURFACE) -->
                <x-filament::section compact>
                    <div style="overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.65rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.22); min-width: 12rem;">
                                        {{ __('academic_cycle.columns.study_program') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.6rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.22); width: 7.5rem;">
                                        {{ __('academic_cycle.columns.status') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.6rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.22); width: 4.5rem;">
                                        {{ __('academic_cycle.columns.score') }}
                                    </th>
                                    @foreach ($this->activeStageTable['columns'] as $col)
                                        <th class="fi-ta-header-cell" style="text-align: center; padding: 0.65rem 0.55rem; font-size: 0.72rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.22); min-width: 6.5rem;">
                                            {{ $col['label'] }}
                                        </th>
                                    @endforeach
                                </tr>
                                <tr style="background: rgba(128, 128, 128, 0.06);">
                                    <th style="text-align: left; padding: 0.45rem 0.75rem; font-size: 0.72rem; font-weight: 600; opacity: 0.8; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                        {{ __('academic_cycle.columns.target_row') }}
                                    </th>
                                    <th style="text-align: center; padding: 0.45rem 0.6rem; font-size: 0.72rem; opacity: 0.7; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                        Lolos
                                    </th>
                                    <th style="text-align: center; padding: 0.45rem 0.6rem; font-size: 0.72rem; opacity: 0.7; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                        &ge; 80
                                    </th>
                                    @foreach ($this->activeStageTable['columns'] as $col)
                                        <th style="text-align: center; padding: 0.45rem 0.55rem; font-size: 0.72rem; font-weight: 500; opacity: 0.75; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                            {{ $col['target'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->activeStageTable['rows'] as $row)
                                    <tr class="fi-ta-row" wire:key="stage-row-{{ $this->activeTab }}-{{ $row['study_program_id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                        <td style="padding: 0.65rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            <div>{{ $row['program_name'] }}</div>
                                            <div style="font-size: 0.72rem; font-weight: 400; opacity: 0.7;">{{ $row['faculty_name'] }}</div>
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.6rem;">
                                            <x-filament::badge :color="$row['status_color']" size="sm">
                                                {{ $row['status'] }}
                                            </x-filament::badge>
                                        </td>
                                        <td style="text-align: center; padding: 0.65rem 0.6rem; font-size: 0.875rem; font-weight: 700; font-variant-numeric: tabular-nums;">
                                            {{ $row['score'] }}
                                        </td>
                                        @foreach ($row['cells'] as $cell)
                                            <td style="text-align: center; padding: 0.65rem 0.5rem;">
                                                <x-filament::badge :color="$cell['badge_color']" size="sm">
                                                    {{ $cell['display'] }}
                                                </x-filament::badge>
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr class="fi-ta-row">
                                        <td colspan="{{ count($this->activeStageTable['columns']) + 3 }}" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                            {{ __('academic_cycle.empty.no_prodi_in_scope') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: 0.75rem; font-size: 0.75rem; opacity: 0.72;">
                        {{ __('academic_cycle.columns.mandatory_footnote') }}
                    </div>
                </x-filament::section>
            @endif
        @endif
    </div>

    <!-- MODAL 1: PERBARUI DATA SIKLUS AKADEMIK (8 SEQUENTIAL STEPS) -->
    <x-filament::modal id="cycle-refresh-modal" width="lg" :close-by-clicking-away="false">
        <x-slot name="heading">
            {{ __('academic_cycle.refresh_modal.heading') }}
        </x-slot>
        <x-slot name="description">
            {{ __('academic_cycle.refresh_modal.description', [
                'period' => $this->viewData['period_name'],
                'initiator' => $this->refreshInitiatorName ?: '-',
                'elapsed' => $this->refreshElapsedLabel,
            ]) }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <!-- Live Progress Bar -->
            <div style="display: grid; gap: 0.35rem;">
                <div style="display: flex; justify-content: space-between; font-size: 0.8125rem; font-weight: 600;">
                    <span>{{ __('academic_cycle.refresh_modal.progress_label') }}</span>
                    <span style="font-variant-numeric: tabular-nums;">{{ $this->refreshProgress }}%</span>
                </div>
                <div style="width: 100%; height: 0.625rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                    <div style="width: {{ $this->refreshProgress }}%; height: 100%; background: rgb(var(--primary-600, 37 99 235)); transition: width 180ms ease;"></div>
                </div>
            </div>

            <!-- 8 Steps Checklist -->
            <div style="display: grid; gap: 0.5rem;">
                @foreach ($this->refreshStepsView as $step)
                    <div
                        wire:key="refresh-step-{{ $step['step'] }}"
                        style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid rgba(128, 128, 128, 0.18);"
                    >
                        <span style="font-size: 0.8125rem; font-weight: {{ $step['status'] === 'running' ? '700' : '500' }};">
                            {{ $step['step'] }}. {{ $step['label'] }}
                        </span>
                        <x-filament::badge :color="$step['badge_color']" size="sm">
                            {{ $step['status_label'] }}
                        </x-filament::badge>
                    </div>
                @endforeach
            </div>
        </div>

        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                color="gray"
                :disabled="$this->isRefreshing"
                wire:click="closeRefreshModal"
            >
                {{ __('academic_cycle.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 2: RINGKASAN AGENDA -->
    <x-filament::modal id="cycle-summary-modal" width="2xl">
        <x-slot name="heading">
            {{ __('academic_cycle.summary_modal.heading') }}
        </x-slot>
        <x-slot name="description">
            {{ $this->viewData['summary']['subtitle'] ?? '' }}
        </x-slot>

        <div style="display: grid; gap: 1rem;">
            <x-filament::section compact :heading="__('academic_cycle.summary_modal.kondisi_umum_heading')">
                <p style="margin: 0; font-size: 0.875rem; line-height: 1.6;">
                    {{ $this->viewData['summary']['kondisi_umum'] ?? '' }}
                </p>
            </x-filament::section>

            <x-filament::section compact :heading="$this->viewData['summary']['perlu_perhatian_heading'] ?? ''">
                @if (! empty($this->viewData['summary']['perlu_perhatian']))
                    <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem;">
                        @foreach ($this->viewData['summary']['perlu_perhatian'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p style="margin: 0; font-size: 0.875rem; opacity: 0.78;">
                        {{ __('academic_cycle.summary_modal.no_attention_prodi') }}
                    </p>
                @endif
            </x-filament::section>

            <x-filament::section compact :heading="__('academic_cycle.summary_modal.saran_utama_heading')">
                <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; font-size: 0.875rem;">
                    @foreach (($this->viewData['summary']['saran_utama'] ?? []) as $rec)
                        <li>{{ $rec }}</li>
                    @endforeach
                </ul>
            </x-filament::section>
        </div>

        <x-slot name="footerActions">
            <div
                x-data="{
                    copyText: @js($this->viewData['summary']['copy_text'] ?? ''),
                    copyToClipboard() {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(this.copyText).then(() => $wire.notifyCopied('summary'));
                        } else {
                            $wire.notifyCopied('summary');
                        }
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
                    {{ __('academic_cycle.actions.copy') }}
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    :href="$this->viewData['print_summary_url']"
                    target="_blank"
                    rel="noopener noreferrer"
                    color="info"
                    icon="heroicon-o-printer"
                >
                    {{ __('academic_cycle.actions.print') }}
                </x-filament::button>

                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="closeSummaryModal"
                >
                    {{ __('academic_cycle.actions.close') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 3: DETAIL TENGGAT & PENGINGAT KAPRODI -->
    <x-filament::modal id="cycle-deadline-modal" width="2xl">
        <x-slot name="heading">
            {{ $this->selectedDeadline['title'] ?? __('academic_cycle.deadline_modal.heading') }}
        </x-slot>
        <x-slot name="description">
            {{ $this->selectedDeadline['subtitle'] ?? '' }}
        </x-slot>

        @if ($this->selectedDeadline !== null)
            <div style="display: grid; gap: 0.75rem;">
                @if (! empty($this->selectedDeadline['affected_programs']))
                    <div style="overflow-x: auto;">
                        <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                        {{ __('academic_cycle.columns.study_program') }}
                                    </th>
                                    <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                        {{ __('academic_cycle.deadline_modal.issue_detail') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->selectedDeadline['affected_programs'] as $prog)
                                    <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                        <td style="padding: 0.55rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                            {{ $prog['program_name'] }}
                                            <div style="font-size: 0.72rem; font-weight: 400; opacity: 0.7;">{{ $prog['faculty_name'] }}</div>
                                        </td>
                                        <td style="padding: 0.55rem 0.75rem; font-size: 0.8125rem;">
                                            {{ $prog['detail'] }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-filament::callout
                        color="success"
                        icon="heroicon-o-check-circle"
                        :heading="__('academic_cycle.deadline_modal.all_completed')"
                    />
                @endif
            </div>
        @endif

        <x-slot name="footerActions">
            <div
                x-data="{
                    copyReminder() {
                        const text = @js($this->selectedDeadline['whatsapp_reminder'] ?? '');
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(text).then(() => $wire.notifyCopied('reminder'));
                        } else {
                            $wire.notifyCopied('reminder');
                        }
                    }
                }"
                style="display: inline-flex; align-items: center; gap: 0.5rem;"
            >
                @if (! empty($this->selectedDeadline['affected_programs']))
                    <x-filament::button
                        type="button"
                        color="primary"
                        icon="heroicon-o-clipboard-document"
                        x-on:click="copyReminder()"
                    >
                        {{ __('academic_cycle.actions.copy') }}
                    </x-filament::button>
                @endif

                <x-filament::button
                    type="button"
                    color="gray"
                    wire:click="closeDeadlineModal"
                >
                    {{ __('academic_cycle.actions.close') }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    <!-- MODAL 4: PDDIKTI PER PROGRAM STUDI -->
    <x-filament::modal id="cycle-pddikti-modal" width="2xl">
        <x-slot name="heading">
            {{ __('academic_cycle.pddikti.modal_heading', ['period' => $this->viewData['pddikti']['prev_period_name'] ?? '-']) }}
        </x-slot>
        <x-slot name="description">
            {{ $this->viewData['pddikti']['strip_message'] ?? '' }}
        </x-slot>

        @if (! empty($this->viewData['pddikti']['by_prodi']))
            <div style="overflow-x: auto;">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.columns.study_program') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.pddikti.reported_col') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.pddikti.total_col') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.pddikti.pct_col') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.columns.status') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->viewData['pddikti']['by_prodi'] as $row)
                            <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                <td style="padding: 0.55rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ $row['program_name'] }}
                                    <div style="font-size: 0.72rem; font-weight: 400; opacity: 0.7;">{{ $row['faculty_name'] }}</div>
                                </td>
                                <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                    {{ $row['reported_count'] }}
                                </td>
                                <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8125rem; font-variant-numeric: tabular-nums;">
                                    {{ $row['total_akm_count'] }}
                                </td>
                                <td style="text-align: center; padding: 0.55rem 0.6rem; font-size: 0.8125rem; font-weight: 600; font-variant-numeric: tabular-nums;">
                                    {{ $row['percentage_formatted'] }}
                                </td>
                                <td style="text-align: center; padding: 0.55rem 0.6rem;">
                                    <x-filament::badge :color="$row['badge_color']" size="sm">
                                        {{ $row['status_label'] }}
                                    </x-filament::badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button type="button" color="gray" wire:click="closePddiktiModal">
                {{ __('academic_cycle.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
