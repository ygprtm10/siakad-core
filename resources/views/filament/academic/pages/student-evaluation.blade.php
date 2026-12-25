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

        <!-- Flat Solid #0E4D82 Hero KPI Banner (No Gradients) -->
        <div style="background: #0E4D82; color: #FFFFFF; border-radius: 0.75rem; padding: 1.25rem 1.5rem; min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
            <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem;">
                <div style="min-width: 0;">
                    <h2 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #FFFFFF;">
                        {{ __('academic.administrasi.student_evaluation.hero.title') }}
                    </h2>
                    <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: rgba(255, 255, 255, 0.86);">
                        {{ $this->pageData['unit_label'] ?? '-' }} · {{ $this->pageData['period_name'] ?? '-' }}
                        @if (! empty($this->pageData['computed_at_label']))
                            · {{ __('academic.administrasi.student_evaluation.hero.updated_at', ['time' => $this->pageData['computed_at_label']]) }}
                        @endif
                    </p>
                </div>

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
            </div>

            <!-- 4 KPI Counters -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.85rem; width: 100%; min-width: 0;">
                <div style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.20); border-radius: 0.5rem; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 600; color: rgba(255, 255, 255, 0.88);">
                        {{ __('academic.administrasi.student_evaluation.kpi.dropout_risk') }}
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.25rem; font-variant-numeric: tabular-nums; color: #FECACA;">
                        {{ $this->pageData['kpi']['dropout_risk'] ?? 0 }}
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.20); border-radius: 0.5rem; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 600; color: rgba(255, 255, 255, 0.88);">
                        {{ __('academic.administrasi.student_evaluation.kpi.not_on_time') }}
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.25rem; font-variant-numeric: tabular-nums; color: #FED7AA;">
                        {{ $this->pageData['kpi']['not_on_time'] ?? 0 }}
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.20); border-radius: 0.5rem; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 600; color: rgba(255, 255, 255, 0.88);">
                        {{ __('academic.administrasi.student_evaluation.kpi.needs_attention') }}
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.25rem; font-variant-numeric: tabular-nums; color: #FDE68A;">
                        {{ $this->pageData['kpi']['needs_attention'] ?? 0 }}
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.20); border-radius: 0.5rem; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 600; color: rgba(255, 255, 255, 0.88);">
                        {{ __('academic.administrasi.student_evaluation.kpi.on_track') }}
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; margin-top: 0.25rem; font-variant-numeric: tabular-nums; color: #BBF7D0;">
                        {{ $this->pageData['kpi']['on_track'] ?? 0 }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Evaluation Table -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%; box-sizing: border-box;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; min-width: 980px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.administrasi.student_evaluation.columns.student') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.administrasi.student_evaluation.columns.study_program') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.entry_period') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.study_duration') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.semester') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.passed_credits') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.ipk') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.attendance') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.status') }}</th>
                            <th style="padding: 0.6rem 0.65rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600; white-space: nowrap;">{{ __('academic.administrasi.student_evaluation.columns.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (! ($this->pageData['has_data'] ?? false))
                            <tr>
                                <td colspan="10" style="padding: 2rem 1rem; text-align: center; border: 1px solid #E4E4E7; opacity: 0.8; font-weight: 500;">
                                    {{ __('academic.administrasi.student_evaluation.empty_table') }}
                                </td>
                            </tr>
                        @elseif (empty($this->pageData['rows']))
                            <tr>
                                <td colspan="10" style="padding: 1.5rem 1rem; text-align: center; border: 1px solid #E4E4E7; opacity: 0.8;">
                                    {{ __('academic.administrasi.student_evaluation.empty_filtered') }}
                                </td>
                            </tr>
                        @else
                            @foreach ($this->pageData['rows'] as $row)
                                <tr wire:key="eval-row-{{ $row['snapshot_id'] }}">
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7;">
                                        <div style="font-weight: 600;">{{ $row['name'] }}</div>
                                        <div style="font-size: 0.78rem; opacity: 0.75; font-variant-numeric: tabular-nums;">{{ $row['nim'] }}</div>
                                    </td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7;">{{ $row['study_program_label'] }}</td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">{{ $row['entry_period_label'] }}</td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['study_duration'] }}</td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['semester'] }}</td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['passed_credits'] }}</td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 600; font-variant-numeric: tabular-nums;">{{ $row['ipk_formatted'] }}</td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['attendance_formatted'] }}</td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">
                                        <x-filament::badge :color="$row['status_color']">
                                            {{ $row['status_label'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td style="padding: 0.55rem 0.65rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">
                                        <x-filament::icon-button
                                            tag="a"
                                            :href="$row['detail_url']"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            icon="heroicon-o-eye"
                                            color="info"
                                            :label="__('academic.administrasi.student_evaluation.actions.view_progress')"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
