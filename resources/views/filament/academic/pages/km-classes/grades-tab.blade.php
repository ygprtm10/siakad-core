<!-- Logic-free Nilai Perkuliahan grading table for Kampus Berdampak > Kelas Kuliah -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0;">
        @include('filament.academic.components.km-class-summary-strip', [
            'summary' => $this->summaryStrip,
        ])

        @if ($this->isGradesLocked())
            <x-filament::callout
                color="warning"
                icon="heroicon-o-lock-closed"
                :description="__('kampus_berdampak.classes.grades.locked_callout')"
            />
        @else
            <x-filament::callout
                color="info"
                icon="heroicon-o-information-circle"
                :description="__('kampus_berdampak.classes.grades.unlocked_callout')"
            />
        @endif

        <x-filament::section compact>
            @if (empty($this->gradeRows))
                <div style="padding: 2.5rem 1rem; text-align: center;">
                    <p style="margin: 0; font-size: 0.9375rem; font-weight: 600;">
                        {{ __('kampus_berdampak.classes.grades.empty') }}
                    </p>
                </div>
            @else
                <div class="fi-ta-ctn" style="width: 100%; overflow-x: auto;">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell" style="width: 3.5rem; text-align: center; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 8rem; text-align: left; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.nim') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 13rem; text-align: left; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.name') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="min-width: 13rem; text-align: left; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.origin_university') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 8rem; text-align: center; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.numeric_score') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 6rem; text-align: center; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.letter_grade') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 5.5rem; text-align: center; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.grade_point') }}
                                        </th>
                                        <th class="fi-ta-header-cell" style="width: 7.5rem; text-align: center; padding: 0.7rem 0.65rem;">
                                            {{ __('kampus_berdampak.classes.grades.columns.is_passed') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->gradeRows as $row)
                                        <tr class="fi-ta-row" wire:key="km-grade-row-{{ $row['enrollment_id'] }}" style="border-top: 1px solid rgba(128, 128, 128, 0.18);">
                                            <td style="text-align: center; padding: 0.65rem; font-variant-numeric: tabular-nums;">
                                                {{ $row['no'] }}
                                            </td>
                                            <td style="padding: 0.65rem; font-family: monospace; font-weight: 600;">
                                                {{ $row['nim'] }}
                                            </td>
                                            <td style="padding: 0.65rem; font-weight: 500;">
                                                {{ $row['name'] }}
                                            </td>
                                            <td style="padding: 0.65rem;">
                                                {{ $row['origin_university'] }}
                                            </td>
                                            <td style="text-align: center; padding: 0.5rem 0.65rem;">
                                                <div style="width: 6.5rem; margin: 0 auto;">
                                                    <x-filament::input.wrapper :disabled="$this->isGradesLocked()">
                                                        <x-filament::input
                                                            type="number"
                                                            min="0"
                                                            max="100"
                                                            step="0.01"
                                                            wire:model="scores.{{ $row['enrollment_id'] }}"
                                                            :disabled="$this->isGradesLocked()"
                                                            style="text-align: center;"
                                                        />
                                                    </x-filament::input.wrapper>
                                                </div>
                                            </td>
                                            <td style="text-align: center; padding: 0.65rem;">
                                                <x-filament::badge color="primary" size="sm">
                                                    {{ $row['letter_grade'] }}
                                                </x-filament::badge>
                                            </td>
                                            <td style="text-align: center; padding: 0.65rem; font-variant-numeric: tabular-nums;">
                                                {{ $row['grade_point'] }}
                                            </td>
                                            <td style="text-align: center; padding: 0.65rem;">
                                                <x-filament::badge :color="$row['passed_color']" size="sm">
                                                    {{ $row['passed_label'] }}
                                                </x-filament::badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
