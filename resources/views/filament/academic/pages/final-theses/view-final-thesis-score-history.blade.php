<!-- Logic-free Riwayat Nilai child page under Nilai per Tahap (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.final-thesis-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        @if (! empty($this->historyViewData['tabs']))
            <div style="min-width: 0; width: 100%; overflow-x: auto;">
                <x-filament::tabs>
                    @foreach ($this->historyViewData['tabs'] as $tab)
                        <x-filament::tabs.item
                            :active="$tab['key'] === ($this->historyViewData['stage_key'] ?? '')"
                            wire:click="selectStageTab('{{ $tab['key'] }}')"
                            :badge="__('academic.final_theses.exam_requirements.stage_weight_badge', ['weight' => $tab['weight_label']])"
                            badge-color="info"
                        >
                            {{ $tab['label'] }}
                        </x-filament::tabs.item>
                    @endforeach
                </x-filament::tabs>
            </div>
        @endif

        @if (empty($this->historyViewData['has_exams']))
            <x-filament::callout
                color="warning"
                icon="heroicon-o-information-circle"
                :description="__('academic.final_theses.score_history.select_dropdown_notice')"
            />

            <x-filament::callout
                color="warning"
                icon="heroicon-o-exclamation-triangle"
                :description="__('academic.final_theses.score_history.empty_stage_exam')"
            />
        @elseif (empty($this->historyViewData['snapshot']))
            <x-filament::callout
                color="warning"
                icon="heroicon-o-information-circle"
                :description="__('academic.final_theses.score_history.select_dropdown_notice')"
            />
        @else
            <!-- Exam Info Card -->
            <x-filament::section :heading="__('academic.final_theses.score_history.sections.exam_info')" style="min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem 1.25rem; font-size: 0.875rem;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.exams.fields.stage') }}</div>
                        <div style="font-weight: 600; margin-top: 0.15rem;">
                            {{ $this->historyViewData['snapshot']['stage_name'] }}
                            ({{ __('academic.final_theses.exams.attempt_label', ['number' => $this->historyViewData['snapshot']['attempt_number']]) }})
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.score_history.fields.attempt_type') }}</div>
                        <div style="margin-top: 0.2rem;">
                            <x-filament::badge color="info" size="sm">
                                {{ $this->historyViewData['snapshot']['attempt_type_label'] }}
                            </x-filament::badge>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.exams.fields.exam_date') }}</div>
                        <div style="font-weight: 500; margin-top: 0.15rem;">
                            {{ $this->historyViewData['snapshot']['exam_date_formatted'] }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.score_history.fields.time_range') }}</div>
                        <div style="font-weight: 500; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                            {{ $this->historyViewData['snapshot']['time_range'] }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.exams.fields.room_type') }}</div>
                        <div style="font-weight: 500; margin-top: 0.15rem;">
                            {{ $this->historyViewData['snapshot']['room_type_label'] }} — {{ $this->historyViewData['snapshot']['room_label'] }}
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 600; opacity: 0.72;">{{ __('academic.final_theses.score_history.fields.exam_average') }}</div>
                        <div style="font-weight: 700; font-size: 1rem; font-variant-numeric: tabular-nums; margin-top: 0.15rem;">
                            {{ $this->historyViewData['snapshot']['overall_average_formatted'] }}
                        </div>
                    </div>
                </div>
            </x-filament::section>

            <!-- Read-only Examiner x Component Score Snapshot -->
            <x-filament::section :heading="__('academic.final_theses.score_history.sections.score_snapshot')" style="min-width: 0; width: 100%; max-width: 100%;">
                @if (! empty($this->historyViewData['snapshot']['matrix']['has_lecturers']))
                    <div class="fi-ta-ctn">
                        <div class="fi-ta-main">
                            <div class="fi-ta-content-ctn" style="overflow-x: auto;">
                                <table class="fi-ta-table siakad-ta-table" style="min-width: 40rem; width: 100%;">
                                    <thead>
                                        <tr>
                                            <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                                {{ __('academic.final_theses.stage_grades.columns.component') }}
                                            </th>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 8rem;">
                                                {{ __('academic.final_theses.stage_grades.columns.percentage') }}
                                            </th>
                                            @foreach ($this->historyViewData['snapshot']['matrix']['lecturers'] as $lecturer)
                                                <th class="fi-ta-header-cell fi-align-center" style="min-width: 11rem;">
                                                    <div style="font-weight: 600;">{{ $lecturer['role_label'] }}</div>
                                                    <div style="font-size: 0.75rem; font-weight: 400; opacity: 0.78; white-space: normal;">
                                                        {{ $lecturer['name'] }}
                                                    </div>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($this->historyViewData['snapshot']['matrix']['rows'] as $row)
                                            <tr class="fi-ta-row">
                                                <td style="font-weight: 500; white-space: normal;">{{ $row['label'] }}</td>
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['weight_formatted'] }}</td>
                                                @foreach ($this->historyViewData['snapshot']['matrix']['lecturers'] as $lecturer)
                                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                        {{ $row['scores_formatted'][$lecturer['employee_id']] ?? __('academic.final_theses.stage_grades.not_graded') }}
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="siakad-ta-footer-row">
                                            <td colspan="2" style="text-align: right; font-weight: 600;">
                                                {{ __('academic.final_theses.stage_grades.total_lecturer_score') }}
                                            </td>
                                            @foreach ($this->historyViewData['snapshot']['matrix']['lecturers'] as $lecturer)
                                                <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                    {{ $this->historyViewData['snapshot']['matrix']['lecturer_totals_formatted'][$lecturer['employee_id']] ?? '-' }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                @else
                    <x-filament::callout
                        color="gray"
                        icon="heroicon-o-information-circle"
                        :description="__('academic.final_theses.stage_grades.empty_examiners_on_exam')"
                    />
                @endif
            </x-filament::section>

            <!-- Examiner Notes -->
            <x-filament::section :heading="__('academic.final_theses.score_history.sections.examiner_notes')" style="min-width: 0; width: 100%; max-width: 100%;">
                <div style="display: grid; gap: 0.75rem;">
                    @forelse ($this->historyViewData['snapshot']['examiner_notes'] ?? [] as $note)
                        <div style="border: 1px solid rgba(148, 163, 184, 0.35); border-radius: 0.5rem; padding: 0.85rem 1rem;">
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
                                <span style="font-weight: 600; font-size: 0.875rem;">{{ $note['lecturer_name'] }}</span>
                                <x-filament::badge color="info" size="sm">{{ $note['role_label'] }}</x-filament::badge>
                            </div>
                            <p style="margin: 0; font-size: 0.875rem; white-space: pre-line; overflow-wrap: break-word;">{{ $note['note'] }}</p>
                        </div>
                    @empty
                        <x-filament::callout
                            color="gray"
                            icon="heroicon-o-information-circle"
                            :description="__('academic.final_theses.exams.modals.empty_examiner_notes')"
                        />
                    @endforelse
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
