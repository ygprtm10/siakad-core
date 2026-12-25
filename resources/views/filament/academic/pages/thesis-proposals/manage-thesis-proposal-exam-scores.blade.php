<!-- Logic-free Nilai Ujian Proposal sub-navigation page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        @if (! $this->hasExams)
            <x-filament::callout
                color="danger"
                icon="heroicon-o-exclamation-triangle"
                :description="__('academic.thesis_proposals.exam_scores.empty_banner')"
            />
        @else
            @foreach ($this->examsMatrix as $exam)
                <div class="fi-ta-ctn fi-ta-ctn-with-header" wire:key="exam-score-section-{{ $exam['exam_id'] }}">
                    <div class="fi-ta-main">
                        <div class="fi-ta-header">
                            <h3 class="fi-ta-header-heading">{{ $exam['section_heading'] }}</h3>
                        </div>
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table siakad-ta-table">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 3.5rem;">
                                            {{ __('academic.thesis_proposals.scores.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 15rem;">
                                            {{ __('academic.thesis_proposals.exam_scores.columns.examiner') }}
                                        </th>
                                        @foreach ($this->components as $gradeComp)
                                            <th class="fi-ta-header-cell fi-align-center" style="min-width: 8.5rem;">
                                                {{ $gradeComp['header_label'] }}
                                            </th>
                                        @endforeach
                                        <th class="fi-ta-header-cell fi-align-center" style="min-width: 7rem;">
                                            {{ __('academic.thesis_proposals.scores.columns.weighted_total') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($exam['examiners'] as $examiner)
                                        <tr class="fi-ta-row" wire:key="exam-{{ $exam['exam_id'] }}-examiner-{{ $examiner['employee_id'] }}">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                {{ $examiner['no'] }}
                                            </td>
                                            <td style="font-weight: 500; white-space: normal;">
                                                {{ $examiner['label'] }}
                                            </td>
                                            @foreach ($this->components as $gradeComp)
                                                <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                                    @if ($this->isEditing)
                                                        <x-filament::input.wrapper :valid="! $errors->has('scoreInputs.' . $exam['exam_id'] . '.' . $examiner['employee_id'] . '.' . $gradeComp['id'])">
                                                            <x-filament::input
                                                                type="number"
                                                                min="0"
                                                                max="100"
                                                                step="0.01"
                                                                placeholder="0.00"
                                                                wire:model.live.debounce.300ms="scoreInputs.{{ $exam['exam_id'] }}.{{ $examiner['employee_id'] }}.{{ $gradeComp['id'] }}"
                                                                :aria-label="$examiner['label'] . ' - ' . $gradeComp['name']"
                                                                style="text-align: right; font-variant-numeric: tabular-nums;"
                                                            />
                                                        </x-filament::input.wrapper>
                                                        @error('scoreInputs.' . $exam['exam_id'] . '.' . $examiner['employee_id'] . '.' . $gradeComp['id'])
                                                            <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--danger-600); text-align: left;">{{ $message }}</p>
                                                        @enderror
                                                    @else
                                                        <span>{{ $examiner['scores_formatted'][$gradeComp['id']] ?? '-' }}</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                {{ $examiner['weighted_total_formatted'] }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ count($this->components) + 3 }}" style="padding: 1.25rem; text-align: center; opacity: 0.75;">
                                                {{ __('academic.thesis_proposals.exam_scores.empty_examiners') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if (! empty($exam['examiners']))
                                    <tfoot>
                                        <tr class="siakad-ta-footer-row">
                                            <td colspan="{{ count($this->components) + 2 }}" style="text-align: right; font-weight: 600;">
                                                {{ __('academic.thesis_proposals.exam_scores.average_label') }}
                                            </td>
                                            <td style="text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                {{ $exam['exam_average_formatted'] }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</x-filament-panels::page>
