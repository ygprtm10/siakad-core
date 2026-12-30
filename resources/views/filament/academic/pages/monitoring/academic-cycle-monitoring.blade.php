<x-filament-panels::page>
    <!-- SIM Akademik Monitoring > Siklus Akademik (monitoring-siklusakademik); 100% native Filament 5 surfaces, logic-free Blade, zero raw form inputs -->
    <style>
        .cycle-stepper-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (min-width: 640px) {
            .cycle-stepper-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .cycle-stepper-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }
        .cycle-stepper-card {
            text-align: left;
            padding: 0.875rem 0.95rem;
            border-radius: 0.75rem;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.5rem;
            border: 1px solid rgba(128, 128, 128, 0.22);
            transition: background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease;
        }
        .cycle-stepper-card:not(.cycle-stepper-card--active):hover {
            border-color: var(--primary-500);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }
        .cycle-stepper-card--active {
            background-color: var(--primary-600) !important;
            border: 2px solid var(--primary-500) !important;
            color: #FFFFFF !important;
            box-shadow: 0 4px 14px color-mix(in srgb, var(--primary-600) 32%, transparent) !important;
        }
        .cycle-stepper-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.6rem;
            height: 1.6rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 800;
            flex-shrink: 0;
            background: rgba(128, 128, 128, 0.14);
        }
        .cycle-stepper-card--active .cycle-stepper-circle {
            background: rgba(255, 255, 255, 0.22);
            color: #FFFFFF;
        }
        .cycle-stepper-pill-active {
            display: inline-flex;
            align-items: center;
            padding: 0.125rem 0.45rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.2);
            color: #FFFFFF;
            white-space: nowrap;
        }
        .cycle-filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.8rem;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid rgba(128, 128, 128, 0.28);
            background: transparent;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
        }
        .cycle-filter-pill:not(.cycle-filter-pill--active):hover {
            border-color: var(--primary-500);
        }
        .cycle-filter-pill--active {
            background-color: var(--primary-600) !important;
            border-color: var(--primary-600) !important;
            color: #FFFFFF !important;
        }
        .cycle-score-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 3rem;
            padding: 0.18rem 0.55rem;
            border-radius: 0.45rem;
            font-size: 0.78rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            border: 1px solid rgba(128, 128, 128, 0.28);
        }
    </style>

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
            <div class="cycle-stepper-grid">
                @foreach ($this->viewData['stepper_cards'] as $card)
                    <button
                        type="button"
                        wire:key="stepper-{{ $card['tab'] }}"
                        wire:click="switchTab('{{ $card['tab'] }}')"
                        aria-label="{{ $card['aria_label'] }}"
                        aria-pressed="{{ $this->activeTab === $card['tab'] ? 'true' : 'false' }}"
                        class="fi-section cycle-stepper-card {{ $this->activeTab === $card['tab'] ? 'cycle-stepper-card--active' : '' }}"
                    >
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem;">
                            <div style="display: inline-flex; align-items: center; gap: 0.5rem; min-width: 0;">
                                <span class="cycle-stepper-circle">
                                    @if ($card['step'] === null)
                                        <x-filament::icon icon="heroicon-o-calendar-days" style="width: 0.95rem; height: 0.95rem;" />
                                    @else
                                        {{ $card['step'] }}
                                    @endif
                                </span>
                                <span style="font-size: 0.875rem; font-weight: 700; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $card['title'] }}
                                </span>
                            </div>

                            @if ($this->activeTab === $card['tab'])
                                <span class="cycle-stepper-pill-active">
                                    {{ $card['badge_text'] }}
                                </span>
                            @else
                                <x-filament::badge :color="$card['badge_color']" size="sm">
                                    {{ $card['badge_text'] }}
                                </x-filament::badge>
                            @endif
                        </div>

                        <div style="display: grid; gap: 0.2rem;">
                            <span style="font-size: 0.72rem; {{ $this->activeTab === $card['tab'] ? 'color: rgba(255, 255, 255, 0.86);' : 'opacity: 0.68;' }}">
                                {{ $card['schedule_line'] }}
                            </span>
                            <span style="font-size: 0.75rem; font-weight: 600; {{ $this->activeTab === $card['tab'] ? 'color: #FFFFFF;' : ($card['summary_tone'] === 'danger' ? 'color: #DC2626;' : ($card['summary_tone'] === 'warning' ? 'color: #D97706;' : ($card['summary_tone'] === 'success' ? 'color: #16A34A;' : 'opacity: 0.72;'))) }}">
                                {{ $card['summary_line'] }}
                            </span>
                        </div>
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
                            <div style="position: absolute; left: 0; width: {{ $this->viewData['timeline']['today_pct'] }}%; top: 1.75rem; height: 4px; border-radius: 9999px; background: var(--primary-500);"></div>

                            <!-- Today vertical indicator -->
                            <div
                                style="position: absolute; left: {{ $this->viewData['timeline']['today_pct'] }}%; top: 0.35rem; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; pointer-events: none;"
                            >
                                <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 9999px; background: var(--primary-600); color: #FFFFFF; white-space: nowrap;">
                                    {{ $this->viewData['timeline']['today_pill'] }}
                                </span>
                                <span style="width: 2px; height: 2rem; background: var(--primary-600);"></span>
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
                <!-- TABS 1..4: SEVIMA-ALIGNED STAGE PANEL (FILTER PILLS, CALLOUT, ACTION BUTTON, COLLAPSIBLE FACULTY TABLE) -->
                <div style="display: grid; gap: 1rem;">
                    <!-- Top Action & Deadline Strip -->
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                            @if (! empty($this->activeStagePanel['deadline_strip']))
                                <!-- Tab 3 Perkuliahan Deadline Pill + Modal Trigger -->
                                <span style="font-size: 0.8rem; font-weight: 600; opacity: 0.78;">
                                    {{ __('academic_cycle.stage_tabs.deadline_prefix') }}
                                </span>
                                <x-filament::badge color="success" icon="heroicon-o-check-circle" size="md">
                                    {{ $this->activeStagePanel['deadline_strip']['primary_label'] }}
                                </x-filament::badge>
                                <x-filament::button
                                    type="button"
                                    size="xs"
                                    color="gray"
                                    wire:click="openLectureDeadlinesModal"
                                >
                                    {{ __('academic_cycle.stage_tabs.more_deadlines', ['count' => $this->activeStagePanel['deadline_strip']['more_count']]) }}
                                </x-filament::button>
                            @endif
                        </div>

                        <!-- Top-Right Primary Action Button -->
                        @if (! empty($this->activeStagePanel['action_button']['label']))
                            @if (! empty($this->activeStagePanel['action_button']['url']))
                                <x-filament::button
                                    tag="a"
                                    :href="$this->activeStagePanel['action_button']['url']"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    color="primary"
                                    size="sm"
                                    icon="heroicon-o-arrow-top-right-on-square"
                                    icon-position="after"
                                >
                                    {{ $this->activeStagePanel['action_button']['label'] }}
                                </x-filament::button>
                            @else
                                <x-filament::button
                                    type="button"
                                    color="primary"
                                    size="sm"
                                    icon="heroicon-o-arrow-top-right-on-square"
                                    icon-position="after"
                                    wire:click="openUnavailableMonitoringNotice('{{ $this->activeStagePanel['action_button']['unavailable_menu'] }}')"
                                >
                                    {{ $this->activeStagePanel['action_button']['label'] }}
                                </x-filament::button>
                            @endif
                        @endif
                    </div>

                    <!-- Filter Pills: Semua / Bermasalah / Lolos -->
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                        <button
                            type="button"
                            wire:click="setStageFilter('all')"
                            class="cycle-filter-pill {{ $this->stageFilter === 'all' ? 'cycle-filter-pill--active' : '' }}"
                        >
                            <span>{{ __('academic_cycle.stage_tabs.filters.all') }}</span>
                            <span>({{ $this->activeStagePanel['counts']['all'] ?? 0 }})</span>
                        </button>

                        <button
                            type="button"
                            wire:click="setStageFilter('problem')"
                            class="cycle-filter-pill {{ $this->stageFilter === 'problem' ? 'cycle-filter-pill--active' : '' }}"
                        >
                            <span>{{ __('academic_cycle.stage_tabs.filters.problem') }}</span>
                            <span>({{ $this->activeStagePanel['counts']['problem'] ?? 0 }})</span>
                        </button>

                        <button
                            type="button"
                            wire:click="setStageFilter('passed')"
                            class="cycle-filter-pill {{ $this->stageFilter === 'passed' ? 'cycle-filter-pill--active' : '' }}"
                        >
                            <span>{{ __('academic_cycle.stage_tabs.filters.passed') }}</span>
                            <span>({{ $this->activeStagePanel['counts']['passed'] ?? 0 }})</span>
                        </button>
                    </div>

                    <!-- Conditional Warning Callout: Masalah di banyak program studi -->
                    @if (! empty($this->activeStagePanel['common_issues']))
                        <x-filament::callout
                            color="warning"
                            icon="heroicon-o-exclamation-triangle"
                            :heading="__('academic_cycle.stage_tabs.common_issues_heading')"
                        >
                            <ul style="margin: 0.35rem 0 0 0; padding-left: 0; list-style: none; display: grid; gap: 0.25rem; font-size: 0.8125rem;">
                                @foreach ($this->activeStagePanel['common_issues'] as $issueText)
                                    <li style="display: flex; align-items: flex-start; gap: 0.4rem;">
                                        <span style="font-weight: 800; color: #D97706;">!</span>
                                        <span>{{ $issueText }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </x-filament::callout>
                    @endif

                    <!-- Collapsible Faculty-Grouped Neutral Filament fi-ta-* Table -->
                    <x-filament::section compact>
                        <div style="overflow-x: auto;">
                            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr>
                                        @foreach ($this->activeStagePanel['columns'] as $col)
                                            <th
                                                class="fi-ta-header-cell"
                                                style="text-align: {{ $col['align'] ?? 'center' }}; padding: 0.7rem 0.75rem; font-size: 0.78rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.22); vertical-align: bottom; {{ ($col['key'] ?? '') === 'program' ? 'min-width: 15rem;' : 'min-width: 8rem;' }}"
                                            >
                                                <div style="display: inline-flex; flex-direction: column; align-items: {{ ($col['align'] ?? 'center') === 'left' ? 'flex-start' : 'center' }}; gap: 0.2rem;">
                                                    @if (! empty($col['mandatory']))
                                                        <span style="display: inline-block; padding: 0.05rem 0.4rem; border-radius: 9999px; font-size: 0.65rem; font-weight: 700; background: rgba(220, 38, 38, 0.12); color: #DC2626; text-transform: lowercase;">
                                                            {{ __('academic_cycle.stage_tabs.mandatory_tag') }}
                                                        </span>
                                                    @endif
                                                    <span>{{ $col['label'] }}</span>
                                                    @if (! empty($col['sublabel']))
                                                        <span style="font-size: 0.68rem; font-weight: 500; {{ ($col['sublabel_tone'] ?? 'muted') === 'danger' ? 'color: #DC2626;' : 'opacity: 0.65;' }}">
                                                            {{ $col['sublabel'] }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>

                                @forelse ($this->activeStagePanel['filtered_faculty_groups'] as $group)
                                    <tbody
                                        wire:key="stage-fac-{{ $this->activeTab }}-{{ $this->stageFilter }}-{{ $group['faculty_id'] }}"
                                        x-data="{ open: true }"
                                    >
                                        <!-- Collapsible Faculty Header Row -->
                                        <tr
                                            @click="open = !open"
                                            style="cursor: pointer; background: rgba(128, 128, 128, 0.07); border-top: 1px solid rgba(128, 128, 128, 0.2);"
                                        >
                                            <td colspan="{{ count($this->activeStagePanel['columns']) }}" style="padding: 0.55rem 0.75rem;">
                                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
                                                    <div style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; font-weight: 700; letter-spacing: 0.02em;">
                                                        <span
                                                            x-bind:style="open ? 'transform: rotate(0deg);' : 'transform: rotate(-90deg);'"
                                                            style="display: inline-flex; transition: transform 150ms ease;"
                                                        >
                                                            <x-filament::icon icon="heroicon-o-chevron-down" style="width: 0.95rem; height: 0.95rem;" />
                                                        </span>
                                                        <span>{{ $group['faculty_name'] }}</span>
                                                    </div>
                                                    <span style="font-size: 0.75rem; opacity: 0.75;">
                                                        {{ $group['filtered_prodi_count_label'] ?? $group['prodi_count_label'] }} · {{ $group['status_summary'] }}
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Study Program Rows -->
                                        @foreach ($group['rows'] as $row)
                                            <tr
                                                class="fi-ta-row"
                                                wire:key="stage-row-{{ $this->activeTab }}-{{ $row['study_program_id'] }}"
                                                x-show="open"
                                                style="border-top: 1px solid rgba(128, 128, 128, 0.14);"
                                            >
                                                <!-- Column 1: Program Studi -->
                                                <td style="padding: 0.7rem 0.75rem; font-size: 0.8125rem; font-weight: 600; vertical-align: middle;">
                                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.4rem;">
                                                        <span>{{ $row['program_name'] }}</span>
                                                        @if (! empty($row['stage3_incomplete_badge']))
                                                            <span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 600; background: rgba(220, 38, 38, 0.12); color: #DC2626;">
                                                                {{ __('academic_cycle.stage_tabs.stage3_incomplete_pill') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if (! empty($row['overdue_note']))
                                                        <div style="margin-top: 0.2rem; font-size: 0.72rem; font-weight: 500; color: #DC2626;">
                                                            {{ $row['overdue_note'] }}
                                                        </div>
                                                    @endif
                                                </td>

                                                <!-- Middle Checkpoint Group Columns -->
                                                @foreach ($row['cells'] as $cell)
                                                    <td style="padding: 0.7rem 0.6rem; text-align: center; font-size: 0.8rem; vertical-align: middle;">
                                                        <div style="display: inline-flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 0.3rem;">
                                                            @if ($cell['kind'] === 'check')
                                                                <span style="display: inline-flex; align-items: center; gap: 0.25rem; color: #16A34A; font-weight: 600;">
                                                                    <x-filament::icon icon="heroicon-o-check-circle" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                                                    @if (filled($cell['text']))
                                                                        <span>{{ $cell['text'] }}</span>
                                                                    @endif
                                                                </span>
                                                            @elseif ($cell['kind'] === 'warn')
                                                                <span style="display: inline-flex; align-items: center; gap: 0.25rem; color: #D97706; font-weight: 600;">
                                                                    <x-filament::icon icon="heroicon-o-exclamation-circle" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                                                    <span>{{ $cell['text'] }}</span>
                                                                </span>
                                                            @elseif ($cell['kind'] === 'fail')
                                                                <span style="display: inline-flex; align-items: center; gap: 0.25rem; color: #DC2626; font-weight: 600;">
                                                                    <x-filament::icon icon="heroicon-o-x-circle" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                                                    <span>{{ $cell['text'] }}</span>
                                                                </span>
                                                            @elseif ($cell['kind'] === 'early')
                                                                <span style="display: inline-flex; align-items: center; gap: 0.25rem; color: var(--primary-600); font-weight: 600;">
                                                                    <x-filament::icon icon="heroicon-o-arrow-up-right" style="width: 1rem; height: 1rem; flex-shrink: 0;" />
                                                                    @if (filled($cell['text']))
                                                                        <span>{{ $cell['text'] }}</span>
                                                                    @endif
                                                                </span>
                                                            @elseif ($cell['kind'] === 'clock')
                                                                <span style="display: inline-flex; align-items: center; opacity: 0.55;">
                                                                    <x-filament::icon icon="heroicon-o-clock" style="width: 1rem; height: 1rem;" />
                                                                </span>
                                                            @elseif ($cell['kind'] === 'muted_circle')
                                                                <span style="display: inline-flex; align-items: center; opacity: 0.45;">
                                                                    <x-filament::icon icon="heroicon-o-minus-circle" style="width: 1rem; height: 1rem;" />
                                                                </span>
                                                            @else
                                                                <span style="opacity: 0.82;">{{ $cell['text'] }}</span>
                                                            @endif

                                                            @if (! empty($cell['extra_chip']))
                                                                <span style="display: inline-flex; align-items: center; padding: 0.05rem 0.35rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; background: rgba(128, 128, 128, 0.16);">
                                                                    {{ $cell['extra_chip'] }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                @endforeach

                                                <!-- Last Column: Skor -->
                                                <td style="padding: 0.7rem 0.6rem; text-align: center; vertical-align: middle;">
                                                    @if ($row['score_display'] === '–')
                                                        <span style="opacity: 0.55; font-weight: 600;">–</span>
                                                    @else
                                                        <span class="cycle-score-pill">
                                                            {{ $row['score_display'] }}
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @empty
                                    <tbody>
                                        <tr class="fi-ta-row">
                                            <td colspan="{{ max(1, count($this->activeStagePanel['columns'])) }}" style="padding: 2rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75;">
                                                {{ __('academic_cycle.stage_tabs.no_matching_rows') }}
                                            </td>
                                        </tr>
                                    </tbody>
                                @endforelse
                            </table>
                        </div>
                        <div style="margin-top: 0.75rem; font-size: 0.75rem; opacity: 0.72;">
                            {{ __('academic_cycle.columns.mandatory_footnote') }}
                        </div>
                    </x-filament::section>
                </div>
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
                    <div style="width: {{ $this->refreshProgress }}%; height: 100%; background: var(--primary-600); transition: width 180ms ease;"></div>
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

    <!-- MODAL 5: DAFTAR TENGGAT PERKULIAHAN SEMESTER (TAB 3) -->
    <x-filament::modal id="cycle-lecture-deadlines-modal" width="2xl">
        <x-slot name="heading">
            {{ __('academic_cycle.stage_tabs.lecture_deadlines_modal_heading') }}
        </x-slot>
        <x-slot name="description">
            {{ __('academic_cycle.stage_tabs.lecture_deadlines_modal_description', ['period' => $this->viewData['period_name'] ?? '-']) }}
        </x-slot>

        @if (! empty($this->viewData['stage_panels']['perkuliahan']['deadline_strip']['all_deadlines']))
            <div style="overflow-x: auto;">
                <table class="fi-ta-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.report.appendix_b.cols.deadline') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.report.appendix_b.cols.stage') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: center; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.report.appendix_b.cols.date_majority') }}
                            </th>
                            <th class="fi-ta-header-cell" style="text-align: left; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 700; border-bottom: 1px solid rgba(128, 128, 128, 0.2);">
                                {{ __('academic_cycle.report.appendix_b.cols.notes') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->viewData['stage_panels']['perkuliahan']['deadline_strip']['all_deadlines'] as $dlRow)
                            <tr class="fi-ta-row" style="border-top: 1px solid rgba(128, 128, 128, 0.16);">
                                <td style="padding: 0.55rem 0.75rem; font-size: 0.8125rem; font-weight: 600;">
                                    {{ $dlRow['deadline'] }}
                                </td>
                                <td style="padding: 0.55rem 0.75rem; font-size: 0.8125rem;">
                                    {{ $dlRow['stage'] }}
                                </td>
                                <td style="padding: 0.55rem 0.75rem; text-align: center; font-size: 0.8125rem; font-weight: 600; white-space: nowrap;">
                                    {{ $dlRow['date_label'] }}
                                </td>
                                <td style="padding: 0.55rem 0.75rem; font-size: 0.78rem; opacity: 0.82;">
                                    {{ $dlRow['notes'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <x-slot name="footerActions">
            <x-filament::button type="button" color="gray" wire:click="closeLectureDeadlinesModal">
                {{ __('academic_cycle.actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
