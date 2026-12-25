<!-- Logic-free Sunting KRS (Daftar KRS Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="max-width: 420px; min-width: 0;">
                {{ $this->form }}
            </div>
        </x-filament::section>

        <!-- Overflow-Safe Daftar KRS Mahasiswa Table -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 1040px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; width: 3rem; font-weight: 600;">{{ __('academic.student_krs_edits.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; width: 4.5rem; font-weight: 600;">{{ __('academic.student_krs_edits.columns.curriculum') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_krs_edits.columns.course_code') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_krs_edits.columns.course_name') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_krs_edits.columns.class_name') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; width: 4rem; font-weight: 600;">{{ __('academic.student_krs_edits.columns.credits') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_krs_edits.columns.numeric_score') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_krs_edits.columns.grade_letter') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_krs_edits.columns.grade_point') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_krs_edits.columns.is_valid_locked') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_krs_edits.columns.is_passed') }}</th>
                            <th style="padding: 0.65rem 0.6rem; border: 1px solid #0C3E69; text-align: center; width: 6.5rem; font-weight: 600;">{{ __('academic.student_krs_edits.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->krsEditViewData['rows'] ?? [] as $row)
                            <tr wire:key="sunting-krs-row-{{ $row['id'] }}">
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">{{ $row['curriculum_year'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7;">{{ $row['course_name'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">{{ $row['class_name'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['numeric_score_formatted'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['grade_point_formatted'] }}</td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center;">
                                    @if ($row['is_valid_locked'])
                                        <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                                    @endif
                                </td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center;">
                                    @if ($row['is_passed'])
                                        <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_krs_edits.badges.yes') }}</x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_krs_edits.badges.no') }}</x-filament::badge>
                                    @endif
                                </td>
                                <td style="padding: 0.55rem 0.6rem; border: 1px solid #E4E4E7; text-align: center; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                        <x-filament::icon-button
                                            tag="a"
                                            :href="$row['view_url']"
                                            color="info"
                                            size="sm"
                                            icon="heroicon-m-eye"
                                            :label="__('academic.student_krs_edits.actions.detail')"
                                            :tooltip="__('academic.student_krs_edits.actions.detail')"
                                        />
                                        @if ($this->canManage())
                                            <x-filament::icon-button
                                                type="button"
                                                color="danger"
                                                size="sm"
                                                icon="heroicon-m-trash"
                                                wire:click="mountAction('deleteEnrollment', { enrollmentId: {{ $row['id'] }} })"
                                                :label="__('academic.student_krs_edits.actions.delete')"
                                                :tooltip="__('academic.student_krs_edits.actions.delete')"
                                            />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_krs_edits.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: rgba(14, 77, 130, 0.08); font-weight: 700;">
                            <td colspan="5" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: right;">
                                {{ __('academic.student_krs_edits.total_sks') }}
                            </td>
                            <td style="padding: 0.6rem 0.6rem; border: 1px solid #D4D4D8; text-align: center; font-variant-numeric: tabular-nums;">
                                {{ $this->krsEditViewData['total_sks'] ?? 0 }}
                            </td>
                            <td colspan="6" style="padding: 0.6rem 0.6rem; border: 1px solid #D4D4D8;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
