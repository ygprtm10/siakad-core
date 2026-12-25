<!-- Logic-free Nilai Kuliah (Nilai Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Native Filament 5 Live Periode Filter -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </x-filament::section>

        <!-- Native Filament 5 Grade Announcement Status Callout -->
        <x-filament::callout
            color="info"
            icon="heroicon-o-information-circle"
            :description="$this->gradesViewData['announcement_message'] ?? __('academic.student_lecture_grades.banners.announcement_closed')"
        />

        <!-- Grouped-Header Lecture Grades Table (Native Filament 5 fi-ta-*) -->
        <div class="fi-ta-ctn">
            <div class="fi-ta-main">
                <div class="fi-ta-content-ctn">
                    <table class="fi-ta-table siakad-ta-table" style="min-width: 820px;">
                        <thead>
                            <tr class="fi-ta-table-head-groups-row">
                                <th rowspan="2" class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">{{ __('academic.student_lecture_grades.columns.curriculum') }}</th>
                                <th rowspan="2" class="fi-ta-header-cell" style="width: 6.5rem;">{{ __('academic.student_lecture_grades.columns.course_code') }}</th>
                                <th rowspan="2" class="fi-ta-header-cell">{{ __('academic.student_lecture_grades.columns.course_name') }}</th>
                                <th rowspan="2" class="fi-ta-header-cell fi-align-center" style="width: 6.5rem;">{{ __('academic.student_lecture_grades.columns.class_name') }}</th>
                                <th colspan="3" class="fi-ta-header-group-cell fi-align-center">{{ __('academic.student_lecture_grades.columns.component_group') }}</th>
                                <th rowspan="2" class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">{{ __('academic.student_lecture_grades.columns.final_grade') }}</th>
                            </tr>
                            <tr>
                                <th class="fi-ta-header-cell" style="width: 12rem;">{{ __('academic.student_lecture_grades.columns.component_name') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 5rem;">{{ __('academic.student_lecture_grades.columns.weight_pct') }}</th>
                                <th class="fi-ta-header-cell fi-align-center" style="width: 5.5rem;">{{ __('academic.student_lecture_grades.columns.score') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->gradesViewData['courses'] ?? [] as $course)
                                @foreach ($course['components'] as $component)
                                    <tr class="fi-ta-row" style="{{ $loop->first && ! $loop->parent->first ? 'border-top: 2px solid rgba(148, 163, 184, 0.4);' : '' }}">
                                        @if ($loop->first)
                                            <td rowspan="{{ $course['component_count'] }}" style="text-align: center; vertical-align: middle; font-variant-numeric: tabular-nums; border-right: 1px solid rgba(148, 163, 184, 0.16);">
                                                {{ $course['curriculum_year'] }}
                                            </td>
                                            <td rowspan="{{ $course['component_count'] }}" style="vertical-align: middle; font-weight: 600; white-space: nowrap; border-right: 1px solid rgba(148, 163, 184, 0.16);">
                                                {{ $course['course_code'] }}
                                            </td>
                                            <td rowspan="{{ $course['component_count'] }}" style="vertical-align: middle; white-space: normal; border-right: 1px solid rgba(148, 163, 184, 0.16);">
                                                {{ $course['course_name'] }}
                                            </td>
                                            <td rowspan="{{ $course['component_count'] }}" style="text-align: center; vertical-align: middle; font-weight: 500; border-right: 1px solid rgba(148, 163, 184, 0.16);">
                                                {{ $course['class_name'] }}
                                            </td>
                                        @endif

                                        <td>{{ $component['name'] }}</td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $component['weight_pct'] }}</td>
                                        <td style="text-align: center; font-variant-numeric: tabular-nums;">{{ $component['score_formatted'] }}</td>

                                        @if ($loop->first)
                                            <td rowspan="{{ $course['component_count'] }}" style="text-align: center; vertical-align: middle; font-weight: 700; white-space: nowrap; border-left: 1px solid rgba(148, 163, 184, 0.16);">
                                                {{ $course['final_grade_label'] }}
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="8" style="padding: 1.5rem 0.75rem; text-align: center; opacity: 0.72;">
                                        {{ __('academic.student_lecture_grades.empty') }}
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
