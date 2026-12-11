@extends('pdf.layouts.official')

@section('content')
    <!-- Student identity and graduation decree metadata -->
    <table class="info-table">
        <tr>
            <td class="info-label">{{ __('academic.pdf.labels.nim') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['nim'] }}</td>
            <td class="info-label">{{ __('academic.pdf.labels.faculty') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['faculty'] }}</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.pdf.labels.student_name') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['full_name'] }}</td>
            <td class="info-label">{{ __('academic.pdf.labels.study_program') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['study_program'] }} ({{ $document['student']['degree_level'] }})</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.pdf.labels.birth_info') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['birth_info'] }}</td>
            <td class="info-label">{{ __('academic.pdf.labels.entry_period') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['entry_period'] }}</td>
        </tr>
        @if ($document['graduation']['is_graduated'])
            <tr>
                <td class="info-label">{{ __('academic.graduations.fields.graduation_date') }}</td>
                <td class="info-sep">:</td>
                <td class="info-value">{{ $document['graduation']['graduation_date'] }}</td>
                <td class="info-label">{{ __('academic.graduations.fields.national_diploma_number') }}</td>
                <td class="info-sep">:</td>
                <td class="info-value">{{ $document['graduation']['national_diploma_number'] }}</td>
            </tr>
            <tr>
                <td class="info-label">{{ __('academic.graduations.fields.decree_number') }}</td>
                <td class="info-sep">:</td>
                <td class="info-value">{{ $document['graduation']['decree_number'] }}</td>
                <td class="info-label">{{ __('academic.pdf.transcript.predicate') }}</td>
                <td class="info-sep">:</td>
                <td class="info-value"><strong>{{ $document['graduation']['predicate'] }}</strong></td>
            </tr>
        @endif
    </table>

    <!-- Deduplicated cumulative courses table -->
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">{{ __('academic.pdf.labels.no') }}</th>
                <th class="text-center" style="width: 11%;">{{ __('academic.fields.academic_period') }}</th>
                <th style="width: 13%;">{{ __('academic.courses.fields.code') }}</th>
                <th style="width: 39%;">{{ __('academic.courses.fields.name') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.courses.fields.total_credits') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.grades.fields.grade_letter') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.grades.fields.grade_point') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.grades.fields.quality_points') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($document['rows'] as $row)
                <tr>
                    <td class="text-center">{{ $row['number'] }}</td>
                    <td class="text-center">{{ $row['period_code'] }}</td>
                    <td>{{ $row['course_code'] }}</td>
                    <td>{{ $row['course_name'] }}</td>
                    <td class="text-center">{{ $row['credits'] }}</td>
                    <td class="text-center"><strong>{{ $row['grade_letter'] }}</strong></td>
                    <td class="text-center">{{ $row['grade_point'] }}</td>
                    <td class="text-center">{{ $row['quality_points'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">{{ __('academic.pdf.labels.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Cumulative GPA, credits, and thesis title summary -->
    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>{{ __('academic.pdf.labels.total_courses') }}:</strong> {{ $document['summary']['total_courses'] }}</td>
                <td><strong>{{ __('academic.student_portal.transcript.earned_credits') }}:</strong> {{ $document['summary']['earned_credits'] }} SKS</td>
                <td><strong>{{ __('academic.grades.fields.quality_points') }}:</strong> {{ $document['summary']['total_quality_points'] }}</td>
                <td><strong>{{ __('academic.student_activities.fields.cumulative_gpa') }}:</strong> {{ $document['summary']['cumulative_gpa'] }}</td>
            </tr>
            @if ($document['graduation']['thesis_title'])
                <tr>
                    <td colspan="4" style="padding-top: 6px;">
                        <strong>{{ __('academic.final_projects.fields.title') }}:</strong> {{ $document['graduation']['thesis_title'] }}
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <!-- Official campus signatory block -->
    <table class="signatory-table">
        <tr>
            <td class="signatory-cell"></td>
            <td class="signatory-cell">
                <p>{{ $document['campus']['printed_date'] }}</p>
                <p>{{ $document['campus']['signatory_title'] }}</p>
                <div class="signatory-space"></div>
                <p class="signatory-name">{{ $document['campus']['signatory_name'] }}</p>
                <p class="signatory-id">{{ __('academic.pdf.labels.id_number') }}: {{ $document['campus']['signatory_id_number'] }}</p>
            </td>
        </tr>
    </table>
@endsection
