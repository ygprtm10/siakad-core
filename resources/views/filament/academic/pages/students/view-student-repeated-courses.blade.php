<!-- Logic-free MK Mengulang (Mata Kuliah Mengulang Mahasiswa) sub-navigation page inside StudentResource -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Shared 2-Column Student Summary Strip -->
        @include('filament.academic.components.student-summary-strip', [
            'summary' => $this->summaryViewData,
        ])

        <!-- Repeated Courses Table (Overflow-Safe) -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="width: 100%; max-width: 100%; overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem; min-width: 700px;">
                    <thead>
                        <tr style="background: #0E4D82; color: #FFFFFF;">
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 3.5rem; font-weight: 600;">{{ __('academic.student_repeated_courses.columns.no') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 7.5rem; font-weight: 600;">{{ __('academic.student_repeated_courses.columns.course_code') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; font-weight: 600;">{{ __('academic.student_repeated_courses.columns.course_name') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: left; width: 11rem; font-weight: 600;">{{ __('academic.student_repeated_courses.columns.period') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4.5rem; font-weight: 600;">{{ __('academic.student_repeated_courses.columns.credits') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 4.5rem; font-weight: 600;">{{ __('academic.student_repeated_courses.columns.semester') }}</th>
                            <th style="padding: 0.65rem 0.75rem; border: 1px solid #0C3E69; text-align: center; width: 5.5rem; font-weight: 600;">{{ __('academic.student_repeated_courses.columns.grade') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->repeatedCoursesViewData['rows'] ?? [] as $row)
                            <tr wire:key="repeat-row-{{ $row['id'] }}">
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['no'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; font-weight: 600; white-space: nowrap;">{{ $row['course_code'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7;">{{ $row['course_name'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; white-space: nowrap;">{{ $row['period_label'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['credits'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-variant-numeric: tabular-nums;">{{ $row['semester'] }}</td>
                                <td style="padding: 0.55rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; font-weight: 700;">{{ $row['grade_letter'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 1.25rem 0.75rem; border: 1px solid #E4E4E7; text-align: center; opacity: 0.78;">
                                    {{ __('academic.student_repeated_courses.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
