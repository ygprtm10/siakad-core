@extends('pdf.layouts.official')

@section('content')
    <!-- Student identity and exam period metadata -->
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
            <td class="info-label">{{ __('academic.pdf.exam_card.min_attendance') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['summary']['min_attendance_percentage'] }}</td>
        </tr>
    </table>

    <!-- Eligible exam courses with attendance verification and proctor signature column -->
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">{{ __('academic.pdf.labels.no') }}</th>
                <th style="width: 12%;">{{ __('academic.courses.fields.code') }}</th>
                <th style="width: 28%;">{{ __('academic.courses.fields.name') }}</th>
                <th class="text-center" style="width: 7%;">{{ __('academic.course_classes.fields.name') }}</th>
                <th class="text-center" style="width: 6%;">{{ __('academic.courses.fields.total_credits') }}</th>
                <th style="width: 16%;">{{ __('academic.course_classes.sections.schedule') }}</th>
                <th class="text-center" style="width: 12%;">{{ __('academic.attendance.fields.percentage') }}</th>
                <th class="text-center" style="width: 14%;">{{ __('academic.pdf.exam_card.proctor_signature') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($document['rows'] as $row)
                <tr>
                    <td class="text-center">{{ $row['number'] }}</td>
                    <td>{{ $row['course_code'] }}</td>
                    <td>{{ $row['course_name'] }}</td>
                    <td class="text-center">{{ $row['class_name'] }}</td>
                    <td class="text-center">{{ $row['credits'] }}</td>
                    <td>{{ $row['schedule'] }} ({{ $row['room'] }})</td>
                    <td class="text-center">{{ $row['attendance_percentage'] }}</td>
                    <td class="text-center">&nbsp;</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">{{ __('academic.pdf.labels.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Exam clearance summary -->
    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>{{ __('academic.pdf.labels.total_courses') }}:</strong> {{ $document['summary']['total_courses'] }}</td>
                <td><strong>{{ __('academic.study_plans.fields.total_credits') }}:</strong> {{ $document['summary']['total_credits'] }} SKS</td>
                <td><strong>{{ __('academic.pdf.exam_card.clearance_verified') }}</strong></td>
            </tr>
        </table>
    </div>

    <!-- Official campus signatory block -->
    <table class="signatory-table">
        <tr>
            <td class="signatory-cell">
                <p>{{ __('academic.pdf.exam_card.student_signature') }}</p>
                <div class="signatory-space"></div>
                <p class="signatory-name">{{ $document['student']['full_name'] }}</p>
                <p class="signatory-id">{{ $document['student']['nim'] }}</p>
            </td>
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
