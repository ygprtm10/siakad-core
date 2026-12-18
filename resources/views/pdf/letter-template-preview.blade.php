@extends('pdf.layouts.official')

@section('content')
    <!-- Template metadata and active numbering summary -->
    <table class="info-table">
        <tr>
            <td class="info-label">{{ __('academic.letter_templates.fields.name') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['template']['name'] }}</td>
            <td class="info-label">{{ __('academic.letter_templates.fields.module') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['template']['module_label'] }}</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.letter_templates.fields.page_file') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['template']['page_file_label'] }}</td>
            <td class="info-label">{{ __('academic.letter_templates.fields.unit_key') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['template']['unit_label'] }}</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.letter_templates.preview.active_number') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value"><strong>{{ $document['numbering']['preview_number'] }}</strong></td>
            <td class="info-label">{{ __('academic.letter_templates.numbering.fields.numbering_type') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['numbering']['type_label'] }} ({{ $document['numbering']['start_date'] }})</td>
        </tr>
        <tr>
            <td class="info-label">{{ __('academic.letter_templates.preview.period') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['period']['name'] }} ({{ $document['period']['code'] }})</td>
            <td class="info-label">{{ __('academic.letter_templates.fields.file_path') }}</td>
            <td class="info-sep">:</td>
            <td class="info-value">{{ $document['template']['original_filename'] ?: __('academic.letter_templates.preview.no_file_badge') }}</td>
        </tr>
    </table>

    <!-- Sample student context block for letter preview -->
    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td><strong>{{ __('academic.pdf.labels.student_name') }}:</strong> {{ $document['student']['full_name'] }}</td>
                <td><strong>{{ __('academic.pdf.labels.nim') }}:</strong> {{ $document['student']['nim'] }}</td>
            </tr>
            <tr>
                <td><strong>{{ __('academic.pdf.labels.study_program') }}:</strong> {{ $document['student']['study_program'] }}</td>
                <td><strong>{{ __('academic.letter_templates.variables.groups.faculty') }}:</strong> {{ $document['student']['faculty'] }}</td>
            </tr>
        </table>
    </div>

    <!-- Resolved dynamic variable preview table -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 34%;">{{ __('academic.letter_templates.preview.variable_column') }}</th>
                <th style="width: 66%;">{{ __('academic.letter_templates.preview.resolved_value_column') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($document['resolved_variables'] as $item)
                <tr>
                    <td><code>{{ $item['token'] }}</code></td>
                    <td>{{ $item['value'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Institutional signatory preview block -->
    <table class="signatory-table">
        <tr>
            <td class="signatory-cell"></td>
            <td class="signatory-cell">
                <p>{{ $document['signatory']['date_line'] }}</p>
                <p>{{ $document['signatory']['title'] }}</p>
                <div class="signatory-space"></div>
                <p class="signatory-name">{{ $document['signatory']['name'] }}</p>
            </td>
        </tr>
    </table>
@endsection
