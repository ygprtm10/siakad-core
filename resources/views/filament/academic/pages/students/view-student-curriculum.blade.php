<!-- Logic-free Kurikulum Mahasiswa (Nilai Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- 4-Row Summary Card: Ringkasan SKS Kuliah Sesuai Kurikulum Prodi Mahasiswa {year} -->
        <x-filament::section
            :heading="__('academic.student_curriculum.summary.heading', ['year' => $this->curriculumViewData['curriculum_year'] ?? '2026'])"
            compact
            style="min-width: 0; width: 100%; max-width: 100%;"
        >
            <div style="display: grid; gap: 0.5rem; font-size: 0.875rem; max-width: 560px;">
                <div style="display: grid; grid-template-columns: minmax(0, 1fr) 6rem; gap: 0.75rem; padding: 0.35rem 0; border-bottom: 1px solid rgba(148, 163, 184, 0.22);">
                    <span style="font-weight: 500;">{{ __('academic.student_curriculum.summary.min_credits') }}</span>
                    <span style="font-weight: 700; text-align: right; font-variant-numeric: tabular-nums;">
                        {{ $this->curriculumViewData['summary']['min_credits'] ?? 145 }}
                    </span>
                </div>
                <div style="display: grid; grid-template-columns: minmax(0, 1fr) 6rem; gap: 0.75rem; padding: 0.35rem 0; border-bottom: 1px solid rgba(148, 163, 184, 0.22);">
                    <span style="font-weight: 500;">{{ __('academic.student_curriculum.summary.passed_credits') }}</span>
                    <span style="font-weight: 700; text-align: right; color: var(--success-600); font-variant-numeric: tabular-nums;">
                        {{ $this->curriculumViewData['summary']['passed_credits'] ?? 0 }}
                    </span>
                </div>
                <div style="display: grid; grid-template-columns: minmax(0, 1fr) 6rem; gap: 0.75rem; padding: 0.35rem 0; border-bottom: 1px solid rgba(148, 163, 184, 0.22);">
                    <span style="font-weight: 500;">{{ __('academic.student_curriculum.summary.unpassed_credits') }}</span>
                    <span style="font-weight: 700; text-align: right; color: var(--danger-600); font-variant-numeric: tabular-nums;">
                        {{ $this->curriculumViewData['summary']['unpassed_credits'] ?? 0 }}
                    </span>
                </div>
                <div style="display: grid; grid-template-columns: minmax(0, 1fr) 6rem; gap: 0.75rem; padding: 0.35rem 0;">
                    <span style="font-weight: 500;">{{ __('academic.student_curriculum.summary.remaining_mandatory') }}</span>
                    <span style="font-weight: 700; text-align: right; font-variant-numeric: tabular-nums;">
                        {{ $this->curriculumViewData['summary']['remaining_mandatory_courses'] ?? 0 }}
                    </span>
                </div>
            </div>
        </x-filament::section>

        <!-- 2 Native Filament 5 Live Filters (Status MK & Wajib/Pilihan) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Split Comparison Table Grouped by Semester (Native Filament 5 fi-ta-*) -->
        <div class="fi-ta-ctn">
            <div class="fi-ta-main">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table siakad-ta-table" style="min-width: 1040px;">
                        <thead>
                            <tr class="fi-ta-table-head-groups-row">
                                <th colspan="5" class="fi-ta-header-group-cell fi-align-center">
                                    {{ __('academic.student_curriculum.columns.history_group') }}
                                </th>
                                <th colspan="6" class="fi-ta-header-group-cell fi-align-center">
                                    {{ __('academic.student_curriculum.columns.curriculum_group', ['year' => $this->curriculumViewData['curriculum_year'] ?? '2026']) }}
                                </th>
                            </tr>
                            <tr>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.origin') }}</th>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.period') }}</th>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.grade') }}</th>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.grade_point') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="border-right: 1px solid rgba(148, 163, 184, 0.25);">{{ __('academic.student_curriculum.columns.lock_status') }}</th>
                                <th class="fi-ta-header-cell">{{ __('academic.student_curriculum.columns.course_code') }}</th>
                                <th class="fi-ta-header-cell">{{ __('academic.student_curriculum.columns.course_name') }}</th>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.credits') }}</th>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.mandatory') }}</th>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.min_grade') }}</th>
                                <th class="fi-ta-header-cell fi-align-center">{{ __('academic.student_curriculum.columns.passed') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->curriculumViewData['semester_groups'] ?? [] as $group)
                                <tr wire:key="curr-sem-header-{{ $group['semester'] }}" class="siakad-ta-group-row">
                                    <td colspan="11" style="padding: 0.6rem 0.9rem; font-weight: 700;">
                                        {{ $group['heading'] }}
                                    </td>
                                </tr>

                                @forelse ($group['rows'] as $row)
                                    <tr wire:key="curr-row-{{ $group['semester'] }}-{{ $row['course_code'] }}" class="fi-ta-row">
                                        @if ($row['has_history'])
                                            <td style="text-align: center; white-space: nowrap;">
                                                <x-filament::badge color="info">{{ $row['origin_label'] }}</x-filament::badge>
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; white-space: nowrap;">{{ $row['period_code'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['grade_point_formatted'] }}</td>
                                            <td style="text-align: center; white-space: nowrap; border-right: 1px solid rgba(148, 163, 184, 0.2);">
                                                @if ($row['is_locked'])
                                                    <x-filament::badge color="success">{{ $row['lock_label'] }}</x-filament::badge>
                                                @else
                                                    <x-filament::badge color="warning">{{ $row['lock_label'] }}</x-filament::badge>
                                                @endif
                                            </td>
                                        @else
                                            <td colspan="5" style="text-align: center; font-style: italic; opacity: 0.68; border-right: 1px solid rgba(148, 163, 184, 0.2);">
                                                {{ __('academic.student_curriculum.not_taken') }}
                                            </td>
                                        @endif

                                        <td style="font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                        <td style="white-space: normal;">{{ $row['course_name'] }}</td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            @if ($row['is_mandatory'])
                                                <x-filament::badge color="info">{{ $row['mandatory_label'] }}</x-filament::badge>
                                            @else
                                                <x-filament::badge color="gray">{{ $row['mandatory_label'] }}</x-filament::badge>
                                            @endif
                                        </td>
                                        <td style="text-align: center; font-weight: 600;">{{ $row['min_grade'] }}</td>
                                        <td style="text-align: center;">
                                            @if ($row['is_passed'])
                                                <x-filament::badge color="success" icon="heroicon-m-check">{{ __('academic.student_curriculum.badges.passed') }}</x-filament::badge>
                                            @else
                                                <x-filament::badge color="danger" icon="heroicon-m-x-mark">{{ __('academic.student_curriculum.badges.not_passed') }}</x-filament::badge>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr wire:key="curr-sem-empty-{{ $group['semester'] }}">
                                        <td colspan="11" style="text-align: center; font-style: italic; opacity: 0.68;">
                                            {{ __('academic.student_curriculum.empty') }}
                                        </td>
                                    </tr>
                                @endforelse

                                <tr wire:key="curr-sem-footer-{{ $group['semester'] }}" class="siakad-ta-footer-row">
                                    <td colspan="7" style="text-align: right;">
                                        {{ __('academic.student_curriculum.total_sks_semester') }}
                                    </td>
                                    <td style="text-align: center; font-variant-numeric: tabular-nums;">
                                        {{ $group['total_sks'] }}
                                    </td>
                                    <td colspan="3"></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" style="padding: 1.5rem 0.75rem; text-align: center; opacity: 0.72;">
                                        {{ __('academic.student_curriculum.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
