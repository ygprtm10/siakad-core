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
            <td class="info-label">{{ __('academic.pdf.labels.advisor') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['advisor_name'] }}</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.pdf.labels.study_program') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['student']['study_program'] }} ({{ $document['student']['degree_level'] }})</td>
            <td class="info-label">{{ __('academic.pdf.labels.status') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['summary']['status_label'] }}</td>
        </tr>
    </table>

    <!-- Approved enrolled courses table -->
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">{{ __('academic.pdf.labels.no') }}</th>
                <th style="width: 12%;">{{ __('academic.courses.fields.code') }}</th>
                <th style="width: 28%;">{{ __('academic.courses.fields.name') }}</th>
                <th class="text-center" style="width: 8%;">{{ __('academic.course_classes.fields.name') }}</th>
                <th class="text-center" style="width: 7%;">{{ __('academic.courses.fields.total_credits') }}</th>
                <th style="width: 18%;">{{ __('academic.course_classes.sections.schedule') }}</th>
                <th style="width: 8%;">{{ __('academic.rooms.label') }}</th>
                <th style="width: 14%;">{{ __('academic.course_classes.relations.lecturers') }}</th>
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
                    <td>{{ $row['schedule'] }}</td>
                    <td>{{ $row['room'] }}</td>
                    <td>{{ $row['lecturers'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">{{ __('academic.pdf.labels.no_records') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Credit totals summary -->
    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>{{ __('academic.pdf.labels.total_courses') }}:</strong> {{ $document['summary']['total_courses'] }}</td>
                <td><strong>{{ __('academic.study_plans.fields.total_credits') }}:</strong> {{ $document['summary']['total_credits'] }} SKS</td>
                <td><strong>{{ __('academic.study_plans.fields.max_credits_allowed') }}:</strong> {{ $document['summary']['max_credits_allowed'] }} SKS</td>
                <td><strong>{{ __('academic.study_plans.fields.approved_at') }}:</strong> {{ $document['summary']['approved_at'] }}</td>
            </tr>
        </table>
    </div>

    <!-- Dual signatory block for student advisor and official campus signatory -->
    <table class="signatory-table">
        <tr>
            <td class="signatory-cell">
                <p>{{ __('academic.pdf.labels.approved_by_advisor') }}</p>
                <div class="signatory-space"></div>
                <p class="signatory-name">{{ $document['summary']['approved_by'] }}</p>
                <p class="signatory-id">{{ __('academic.pdf.labels.advisor') }}</p>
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
