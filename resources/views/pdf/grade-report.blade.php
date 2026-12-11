@extends('pdf.layouts.official')

@section('content')
    <!-- Student and academic period metadata -->
    <table class="info-table">
        <tr>
            <td class="info-label">{{ __('academic.pdf.labels.nim') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['nim'] }}</td>
            <td class="info-label">{{ __('academic.pdf.labels.academic_period') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['period']['name'] }} ({{ $document['period']['code'] }})</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.pdf.labels.student_name') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['full_name'] }}</td>
            <td class="info-label">{{ __('academic.pdf.labels.faculty') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['faculty'] }}</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.pdf.labels.study_program') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['study_program'] }} ({{ $document['student']['degree_level'] }})</td>
            <td class="info-label">{{ __('academic.pdf.labels.advisor') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['advisor_name'] }}</td>
        </tr>
    </table>

    <!-- Semester course grades table -->
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">{{ __('academic.pdf.labels.no') }}</th>
                <th style="width: 13%;">{{ __('academic.courses.fields.code') }}</th>
                <th style="width: 34%;">{{ __('academic.courses.fields.name') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.courses.fields.total_credits') }}</th>
                <th class="text-center" style="width: 10%;">{{ __('academic.grades.fields.numeric_score') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.grades.fields.grade_letter') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.grades.fields.grade_point') }}</th>
                <th class="text-center" style="width: 14%;">{{ __('academic.grades.fields.quality_points') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($document['rows'] as $row)
                <tr>
                    <td class="text-center">{{ $row['number'] }}</td>
                    <td>{{ $row['course_code'] }}</td>
                    <td>{{ $row['course_name'] }}</td>
                    <td class="text-center">{{ $row['credits'] }}</td>
                    <td class="text-center">{{ $row['numeric_score'] }}</td>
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

    <!-- Pre-computed IPS / IPK standing summary -->
    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>{{ __('academic.student_activities.fields.semester_credits') }}:</strong> {{ $document['summary']['semester_credits'] }} SKS</td>
                <td><strong>{{ __('academic.grades.fields.quality_points') }}:</strong> {{ $document['summary']['total_quality_points'] }}</td>
                <td><strong>{{ __('academic.student_activities.fields.semester_gpa') }}:</strong> {{ $document['summary']['semester_gpa'] }}</td>
            </tr>
            <tr>
                <td><strong>{{ __('academic.student_activities.fields.total_credits') }}:</strong> {{ $document['summary']['cumulative_earned_credits'] }} SKS</td>
                <td><strong>{{ __('academic.pdf.labels.semester_earned_credits') }}:</strong> {{ $document['summary']['earned_credits'] }} SKS</td>
                <td><strong>{{ __('academic.student_activities.fields.cumulative_gpa') }}:</strong> {{ $document['summary']['cumulative_gpa'] }}</td>
            </tr>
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
