<!-- Logic-free Nilai Akhir Proposal sub-navigation page (100% native Filament 5 components) -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        @include('filament.academic.components.thesis-proposal-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <x-filament::section
            :heading="__('academic.thesis_proposals.final_scores.section_heading')"
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(148, 163, 184, 0.35); background: rgba(148, 163, 184, 0.08);">
                            <th style="padding: 0.65rem 0.75rem; text-align: center; width: 3.5rem; white-space: nowrap;">
                                {{ __('academic.thesis_proposals.scores.columns.no') }}
                            </th>
                            <th style="padding: 0.65rem 0.75rem; text-align: left; min-width: 15rem;">
                                {{ __('academic.thesis_proposals.final_scores.columns.supervisor') }}
                            </th>
                            @foreach ($this->components as $gradeComp)
                                <th style="padding: 0.65rem 0.75rem; text-align: center; min-width: 8.5rem;">
                                    {{ $gradeComp['header_label'] }}
                                </th>
                            @endforeach
                            <th style="padding: 0.65rem 0.75rem; text-align: center; min-width: 7rem; white-space: nowrap;">
                                {{ __('academic.thesis_proposals.scores.columns.weighted_total') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->supervisorsMatrix as $supervisor)
                            <tr wire:key="final-score-supervisor-{{ $supervisor['employee_id'] }}" style="border-bottom: 1px solid rgba(148, 163, 184, 0.22);">
                                <td style="padding: 0.65rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums;">
                                    {{ $supervisor['no'] }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem; font-weight: 500;">
                                    {{ $supervisor['label'] }}
                                </td>
                                @foreach ($this->components as $gradeComp)
                                    <td style="padding: 0.55rem 0.65rem; text-align: center; font-variant-numeric: tabular-nums;">
                                        @if ($this->isEditing)
                                            <x-filament::input.wrapper :valid="! $errors->has('scoreInputs.' . $supervisor['employee_id'] . '.' . $gradeComp['id'])">
                                                <x-filament::input
                                                    type="number"
                                                    min="0"
                                                    max="100"
                                                    step="0.01"
                                                    placeholder="0.00"
                                                    wire:model.live.debounce.300ms="scoreInputs.{{ $supervisor['employee_id'] }}.{{ $gradeComp['id'] }}"
                                                    :aria-label="$supervisor['label'] . ' - ' . $gradeComp['name']"
                                                    style="text-align: right; font-variant-numeric: tabular-nums;"
                                                />
                                            </x-filament::input.wrapper>
                                            @error('scoreInputs.' . $supervisor['employee_id'] . '.' . $gradeComp['id'])
                                                <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: #DC2626; text-align: left;">{{ $message }}</p>
                                            @enderror
                                        @else
                                            <span>{{ $supervisor['scores_formatted'][$gradeComp['id']] ?? '-' }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td style="padding: 0.65rem 0.75rem; text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                    {{ $supervisor['weighted_total_formatted'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($this->components) + 3 }}" style="padding: 1.25rem; text-align: center; opacity: 0.75;">
                                    {{ __('academic.thesis_proposals.final_scores.empty_supervisors') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (! empty($this->supervisorsMatrix))
                        <tfoot>
                            <tr style="background: rgba(148, 163, 184, 0.08); border-top: 1px solid rgba(148, 163, 184, 0.35);">
                                <td colspan="{{ count($this->components) + 2 }}" style="padding: 0.65rem 0.75rem; text-align: right; font-weight: 600;">
                                    {{ __('academic.thesis_proposals.final_scores.average_label') }}
                                </td>
                                <td style="padding: 0.65rem 0.75rem; text-align: center; font-weight: 700; font-variant-numeric: tabular-nums;">
                                    {{ $this->overallAverageFormatted }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
