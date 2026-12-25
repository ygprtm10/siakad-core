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

        <!-- Blue Grade Announcement Status Banner -->
        <div style="border-radius: 0.5rem; border: 1px solid rgba(2, 132, 199, 0.35); background: rgba(14, 165, 233, 0.10); padding: 0.75rem 1rem; font-size: 0.875rem; font-weight: 600; color: #0C4A6E; min-width: 0; width: 100%; box-sizing: border-box;">
            {{ $this->gradesViewData['announcement_message'] ?? __('academic.student_lecture_grades.banners.announcement_closed') }}
        </div>

        <!-- Grouped-Header Lecture Grades Table with Crisp Dark Course Separators (Overflow-Safe) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 820px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th rowspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.curriculum') }}</th>
                            <th rowspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 6.5rem; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.course_code') }}</th>
                            <th rowspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.course_name') }}</th>
                            <th rowspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 6.5rem; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.class_name') }}</th>
                            <th colspan="3" style="padding: 0.5rem 0.75rem; border: 1px solid #0C3E69; text-align: center; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.component_group') }}</th>
                            <th rowspan="2" style="padding: 0.6rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 7.5rem; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.final_grade') }}</th>
                        </tr>
                        <tr style="background: #145B96; color: #FFFFFF;">
                            <th style="padding: 0.45rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 12rem; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.component_name') }}</th>
                            <th style="padding: 0.45rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5rem; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.weight_pct') }}</th>
                            <th style="padding: 0.45rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_lecture_grades.columns.score') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->gradesViewData['courses'] ?? [] as $course)
                            @foreach ($course['components'] as $component)
                                <tr>
                                    @if ($loop->first)
                                        <td rowspan="{{ $course['component_count'] }}" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; vertical-align: middle; font-variant-numeric: tabular-nums;">
                                            {{ $course['curriculum_year'] }}
                                        </td>
                                        <td rowspan="{{ $course['component_count'] }}" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; vertical-align: middle; font-weight: 600; white-space: nowrap;">
                                            {{ $course['course_code'] }}
                                        </td>
                                        <td rowspan="{{ $course['component_count'] }}" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; vertical-align: middle;">
                                            {{ $course['course_name'] }}
                                        </td>
                                        <td rowspan="{{ $course['component_count'] }}" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; vertical-align: middle; font-weight: 500;">
                                            {{ $course['class_name'] }}
                                        </td>
                                    @endif

                                    <td style="padding: 0.5rem 0.75rem; border: 1px solid #E4E4E7;">{{ $component['name'] }}</td>
                                    <td style="padding: 0.5rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $component['weight_pct'] }}</td>
                                    <td style="padding: 0.5rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $component['score_formatted'] }}</td>

                                    @if ($loop->first)
                                        <td rowspan="{{ $course['component_count'] }}" style="padding: 0.6rem 0.75rem; border: 1px solid #D4D4D8; text-align: center; vertical-align: middle; font-weight: 700; white-space: nowrap;">
                                            {{ $course['final_grade_label'] }}
                                        </td>
                                    @endif
                                </tr>
                            @endforeach

                            @if (! $loop->last)
                                <tr style="background: #18181B; height: 4px;">
                                    <td colspan="8" style="padding: 0; border: 1px solid #18181B; height: 4px; line-height: 4px;"></td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.72;">
                                    {{ __('academic.student_lecture_grades.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
