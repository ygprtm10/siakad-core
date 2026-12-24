<!-- Logic-free dashboard view for SIM Akademik Perkuliahan > Administrasi > Status Semester (set-semester) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- 1. Top 3-Column Native Filament 5 Filter Card -->
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>

        <!-- 2. Amber Permendikbudristek No. 53/2023 Policy Callout -->
        <div
            style="
                display: flex;
                align-items: flex-start;
                gap: 0.75rem;
                padding: 0.9rem 1.1rem;
                border-radius: 0.625rem;
                border: 1px solid rgba(217, 119, 6, 0.45);
                background-color: rgba(245, 158, 11, 0.12);
                min-width: 0;
                width: 100%;
                max-width: 100%;
            "
        >
            <x-filament::icon
                icon="heroicon-o-exclamation-triangle"
                style="width: 1.35rem; height: 1.35rem; color: #D97706; flex-shrink: 0; margin-top: 0.1rem;"
            />
            <div style="display: grid; gap: 0.2rem; font-size: 0.875rem; line-height: 1.45; min-width: 0;">
                <span style="font-weight: 700;">
                    {{ __('academic.administrasi.semester_status.callout.title') }}
                </span>
                <span style="opacity: 0.9;">
                    {{ __('academic.administrasi.semester_status.callout.description') }}
                </span>
            </div>
        </div>

        <!-- 3. Four KPI Trend Cards (Dark & Light Mode Compatible) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
            @foreach ($this->dashboard['kpi_cards'] ?? [] as $card)
                <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
                    <div style="display: grid; gap: 0.5rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                            <span style="font-size: 0.8125rem; font-weight: 600; opacity: 0.8;">
                                {{ $card['label'] }}
                            </span>
                            <x-filament::badge
                                :color="$card['trend_is_positive'] ? 'success' : 'danger'"
                                size="sm"
                            >
                                @if ($card['trend_direction'] === 'up')
                                    ↑ {{ $card['trend_pct_formatted'] }}
                                @elseif ($card['trend_direction'] === 'down')
                                    ↓ {{ $card['trend_pct_formatted'] }}
                                @else
                                    • {{ $card['trend_pct_formatted'] }}
                                @endif
                            </x-filament::badge>
                        </div>

                        <div style="font-size: 1.75rem; font-weight: 700; line-height: 1.15; font-variant-numeric: tabular-nums;">
                            {{ $card['formatted_count'] }}
                        </div>

                        <div style="font-size: 0.78rem; opacity: 0.75; line-height: 1.35;">
                            {{ $card['summary_text'] }}
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>

        <!-- 4. Action Bar & Expandable Hierarchical 17-Column Matrix Table -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <!-- Toolbar Above Matrix Table -->
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.9rem;">
                <div style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.8125rem; opacity: 0.78;">
                    <x-filament::icon
                        icon="heroicon-o-information-circle"
                        style="width: 1rem; height: 1rem; flex-shrink: 0;"
                    />
                    <span>{{ __('academic.administrasi.semester_status.toolbar.click_hint') }}</span>
                </div>

                <div style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <!-- 1. Amber Generate Status Semester -->
                    {{ $this->generateSemesterStatusAction }}

                    <!-- 2. Green Hitung Ulang Dropdown -->
                    <x-filament::dropdown placement="bottom-end">
                        <x-slot name="trigger">
                            <x-filament::button
                                type="button"
                                color="success"
                                icon="heroicon-o-arrow-path"
                            >
                                {{ __('academic.administrasi.semester_status.actions.recalculate_group') }}
                            </x-filament::button>
                        </x-slot>

                        <x-filament::dropdown.list>
                            <x-filament::dropdown.list.item
                                icon="heroicon-o-calculator"
                                wire:click="mountAction('recalculateGradesAndGpa')"
                            >
                                {{ __('academic.administrasi.semester_status.actions.recalc_grades_gpa') }}
                            </x-filament::dropdown.list.item>

                            <x-filament::dropdown.list.item
                                icon="heroicon-o-scale"
                                wire:click="mountAction('recalculateCreditLimits')"
                            >
                                {{ __('academic.administrasi.semester_status.actions.recalc_credit_limits') }}
                            </x-filament::dropdown.list.item>

                            <x-filament::dropdown.list.item
                                icon="heroicon-o-book-open"
                                wire:click="mountAction('recalculateSemesterCredits')"
                            >
                                {{ __('academic.administrasi.semester_status.actions.recalc_semester_credits') }}
                            </x-filament::dropdown.list.item>
                        </x-filament::dropdown.list>
                    </x-filament::dropdown>

                    <!-- 3. Cyan Cetak Dropdown -->
                    <x-filament::dropdown placement="bottom-end">
                        <x-slot name="trigger">
                            <x-filament::button
                                type="button"
                                color="info"
                                icon="heroicon-o-printer"
                            >
                                {{ __('academic.administrasi.semester_status.actions.print_group') }}
                            </x-filament::button>
                        </x-slot>

                        <x-filament::dropdown.list>
                            <x-filament::dropdown.list.item
                                tag="a"
                                :href="$this->printUrls['semester_status']"
                                target="_blank"
                                rel="noopener noreferrer"
                                icon="heroicon-o-document-text"
                            >
                                {{ __('academic.administrasi.semester_status.actions.print_semester_status') }}
                            </x-filament::dropdown.list.item>

                            <x-filament::dropdown.list.item
                                tag="a"
                                :href="$this->printUrls['program_recap']"
                                target="_blank"
                                rel="noopener noreferrer"
                                icon="heroicon-o-chart-bar"
                            >
                                {{ __('academic.administrasi.semester_status.actions.print_program_recap') }}
                            </x-filament::dropdown.list.item>

                            <x-filament::dropdown.list.item
                                tag="a"
                                :href="$this->printUrls['academic_status']"
                                target="_blank"
                                rel="noopener noreferrer"
                                icon="heroicon-o-users"
                            >
                                {{ __('academic.administrasi.semester_status.actions.print_academic_status') }}
                            </x-filament::dropdown.list.item>
                        </x-filament::dropdown.list>
                    </x-filament::dropdown>
                </div>
            </div>

            <!-- Overflow-Safe 17-Column Hierarchical Matrix Container -->
            <div style="width: 100%; max-width: 100%; overflow-x: auto; border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.5rem;">
                <table style="width: 100%; min-width: 1320px; border-collapse: collapse; font-size: 0.8125rem;">
                    <thead>
                        <tr style="background-color: #0E4D82; color: #FFFFFF;">
                            <th
                                rowspan="2"
                                style="padding: 0.65rem 0.75rem; text-align: left; font-weight: 700; min-width: 240px; border-bottom: 1px solid rgba(255, 255, 255, 0.2);"
                            >
                                {{ __('academic.administrasi.semester_status.matrix.unit_column') }}
                            </th>
                            <th
                                colspan="6"
                                style="padding: 0.5rem 0.5rem; text-align: center; font-weight: 700; border-left: 1px solid rgba(255, 255, 255, 0.18); border-bottom: 1px solid rgba(255, 255, 255, 0.2);"
                            >
                                {{ __('academic.administrasi.semester_status.matrix.groups.semester_status') }}
                            </th>
                            <th
                                colspan="3"
                                style="padding: 0.5rem 0.5rem; text-align: center; font-weight: 700; border-left: 1px solid rgba(255, 255, 255, 0.18); border-bottom: 1px solid rgba(255, 255, 255, 0.2);"
                            >
                                {{ __('academic.administrasi.semester_status.matrix.groups.krs_status') }}
                            </th>
                            <th
                                colspan="3"
                                style="padding: 0.5rem 0.5rem; text-align: center; font-weight: 700; border-left: 1px solid rgba(255, 255, 255, 0.18); border-bottom: 1px solid rgba(255, 255, 255, 0.2);"
                            >
                                {{ __('academic.administrasi.semester_status.matrix.groups.graduation_status') }}
                            </th>
                            <th
                                colspan="2"
                                style="padding: 0.5rem 0.5rem; text-align: center; font-weight: 700; border-left: 1px solid rgba(255, 255, 255, 0.18); border-bottom: 1px solid rgba(255, 255, 255, 0.2);"
                            >
                                {{ __('academic.administrasi.semester_status.matrix.groups.akm_mismatch') }}
                            </th>
                            <th
                                colspan="2"
                                style="padding: 0.5rem 0.5rem; text-align: center; font-weight: 700; border-left: 1px solid rgba(255, 255, 255, 0.18); border-bottom: 1px solid rgba(255, 255, 255, 0.2);"
                            >
                                {{ __('academic.administrasi.semester_status.matrix.groups.exceeding_study_limit') }}
                            </th>
                        </tr>
                        <tr style="background-color: #0E4D82; color: #FFFFFF;">
                            @foreach ($this->metricColumns as $col)
                                <th
                                    style="padding: 0.5rem 0.45rem; text-align: center; font-weight: 600; font-size: 0.75rem; white-space: nowrap; border-left: 1px solid rgba(255, 255, 255, 0.15); border-bottom: 1px solid rgba(255, 255, 255, 0.22);"
                                >
                                    {{ $col['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->visibleMatrixRows as $row)
                            <tr
                                wire:key="akm-row-{{ $row['unit_key'] }}"
                                style="border-top: 1px solid rgba(148, 163, 184, 0.22); {{ $row['is_bold'] ? 'background-color: rgba(148, 163, 184, 0.08);' : '' }}"
                            >
                                <td style="padding: 0.55rem 0.75rem; padding-left: {{ $row['indent_px'] }}px; font-weight: {{ $row['is_bold'] ? '700' : '500' }}; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                        @if ($row['has_children'])
                                            <button
                                                type="button"
                                                wire:click="toggleUnitCollapse('{{ $row['unit_key'] }}')"
                                                style="display: inline-flex; align-items: center; justify-content: center; width: 1.25rem; height: 1.25rem; border: none; background: transparent; cursor: pointer; padding: 0; color: inherit;"
                                                aria-label="{{ __('academic.administrasi.semester_status.matrix.toggle_node') }}"
                                            >
                                                @if ($row['is_collapsed'])
                                                    <x-filament::icon icon="heroicon-m-chevron-right" style="width: 1rem; height: 1rem;" />
                                                @else
                                                    <x-filament::icon icon="heroicon-m-chevron-down" style="width: 1rem; height: 1rem;" />
                                                @endif
                                            </button>
                                        @else
                                            <span style="display: inline-block; width: 1.25rem;"></span>
                                        @endif
                                        <span>{{ $row['label'] }}</span>
                                    </div>
                                </td>

                                @foreach ($this->metricColumns as $col)
                                    <td
                                        style="padding: 0.5rem 0.45rem; text-align: center; font-variant-numeric: tabular-nums; border-left: 1px solid rgba(148, 163, 184, 0.16);"
                                    >
                                        <button
                                            type="button"
                                            wire:click="openMetricDetail('{{ $row['unit_key'] }}', '{{ $col['key'] }}', {{ \Illuminate\Support\Js::from($row['label']) }}, {{ \Illuminate\Support\Js::from($col['label']) }})"
                                            style="
                                                border: none;
                                                background: transparent;
                                                padding: 0.15rem 0.4rem;
                                                border-radius: 0.25rem;
                                                cursor: pointer;
                                                font-weight: {{ ($row['metrics'][$col['key']] ?? 0) > 0 ? '700' : '400' }};
                                                color: {{ ($row['metrics'][$col['key']] ?? 0) > 0 ? '#0284C7' : 'inherit' }};
                                                opacity: {{ ($row['metrics'][$col['key']] ?? 0) > 0 ? '1' : '0.55' }};
                                                text-decoration: {{ ($row['metrics'][$col['key']] ?? 0) > 0 ? 'underline' : 'none' }};
                                            "
                                        >
                                            {{ $row['metrics'][$col['key']] ?? 0 }}
                                        </button>
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="17" style="padding: 1.75rem 1rem; text-align: center; opacity: 0.75;">
                                    {{ __('academic.administrasi.semester_status.matrix.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
