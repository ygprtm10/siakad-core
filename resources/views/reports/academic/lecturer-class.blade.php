<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('lecturer_home.report_'.$report) }} · {{ $class->course?->code }}</title>
    <style>
        body{font:14px/1.5 system-ui;color:#193540;max-width:1150px;margin:32px auto;padding:0 18px}
        button{float:right;background:#007467;color:white;border:0;border-radius:8px;padding:12px;cursor:pointer}
        .report-actions{display:flex;align-items:center;justify-content:flex-end;gap:12px}
        .report-actions a{color:#007467;font-weight:600}
        table{border-collapse:collapse;width:100%;font-variant-numeric:tabular-nums}
        th,td{padding:9px;border:1px solid #bacbce;text-align:center}
        th{background:#e8f4f1}td:first-child{text-align:left}tr{break-inside:avoid}
        @page{size:A4 landscape;margin:12mm}
        @media print{.report-actions{display:none}body{margin:0;padding:0;font-size:10pt}th,td{padding:5px}}
    </style>
</head>
<body>
@unless ($isPdf ?? false)
    <div class="report-actions">
        <button onclick="window.print()">{{ __('lecturer_home.print') }}</button>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}">PDF</a>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx']) }}">Excel</a>
    </div>
@endunless
<h1>{{ __('lecturer_home.report_'.$report) }}</h1>
<p>{{ $period->name }} · {{ $class->course?->code }} · {{ $class->course?->name }} · {{ $class->name }}</p>
@if ($report === 'attendance')
    <p>{{ __('lecturer_home.meetings') }} · {{ $meetings->count() }}</p>
@endif
@if ($items->isEmpty() && $report !== 'meetings')
    <p>{{ __('lecturer_home.no_students') }}</p>
@elseif ($report === 'meetings')
    <p>{{ __('lecturer_home.meetings') }} · {{ $meetings->count() }}</p>
    <table>
        <thead><tr>
            <th>{{ __('lecturer_home.meetings') }}</th>
            <th>{{ __('academic.attendance.fields.meeting_date') }}</th>
            <th>{{ __('academic.attendance.fields.topic') }}</th>
            <th>{{ __('academic.attendance.fields.notes') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($meetings as $meeting)
                <tr>
                    <td>{{ $meeting->meeting_number }}</td>
                    <td>{{ $meeting->meeting_date?->format('d/m/Y') }}</td>
                    <td>{{ $meeting->topic }}</td>
                    <td>{{ $meeting->notes }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@elseif ($report === 'students')
    <p>{{ __('lecturer_home.students') }} · {{ $items->count() }}</p>
    <table>
        <thead><tr><th>No.</th><th>NIM</th><th>{{ __('lecturer_home.students') }}</th></tr></thead>
        <tbody>
            @foreach ($items as $item)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $item->studyPlan->student?->nim }}</td><td>{{ $item->studyPlan->student?->full_name }}</td></tr>
            @endforeach
        </tbody>
    </table>
@elseif ($report === 'blocked')
    <p>{{ __('lecturer_home.checked') }} · {{ count($blocked) }} / {{ $items->count() }}</p>
    @if ($blocked)
        <table>
            <thead><tr>
                <th>{{ __('lecturer_home.students') }}</th>
                <th>{{ __('lecturer_home.attendance') }}</th>
                <th>{{ __('lecturer_home.missing') }}</th>
                <th>{{ __('lecturer_home.cause') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($blocked as $row)
                    <tr>
                        <td>{{ $row['student']?->full_name }}<br>{{ $row['student']?->nim }}</td>
                        <td>{{ $meetings->isEmpty() ? '—' : $row['summary']['attendance_percentage'].'%' }}</td>
                        <td>{{ $row['missing'] }}</td>
                        <td>
                            @unless ($row['summary']['is_exam_eligible'])
                                <div>{{ __('lecturer_home.low_attendance', ['minimum' => $row['summary']['min_required_percentage']]) }}</div>
                            @endunless
                            @if ($row['hold'])
                                <div>{{ __('lecturer_home.card_hold') }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>{{ __('lecturer_home.all_clear') }}</p>
    @endif
@else
<table>
    <thead><tr>
        <th>{{ __('lecturer_home.students') }}</th>
        @if ($report === 'attendance')
            @foreach ($statuses as $status)
                <th>{{ $status->getLabel() }}</th>
            @endforeach
            <th>{{ __('lecturer_home.missing') }}</th>
        @else
            @foreach (['attendance', 'assignment', 'midterm', 'final'] as $key)
                <th>{{ __('academic.grades.components.'.$key) }}</th>
            @endforeach
            @foreach (['numeric_score', 'grade_letter', 'is_locked'] as $key)
                <th>{{ __('academic.grades.fields.'.$key) }}</th>
            @endforeach
        @endif
    </tr></thead>
    <tbody>
        @foreach ($items as $item)
            <tr>
                <td>{{ $item->studyPlan->student?->full_name }}<br>{{ $item->studyPlan->student?->nim }}</td>
                @if ($report === 'attendance')
                    @foreach ($statuses as $status)
                        <td>{{ $totals->get($item->studyPlan->student_id, collect())->get($status->value, 0) }}</td>
                    @endforeach
                    <td>{{ $meetings->count() - $totals->get($item->studyPlan->student_id, collect())->sum() }}</td>
                @else
                    @foreach (['attendance_score','assignment_score','midterm_score','final_score','numeric_score','grade_letter'] as $field)
                        <td>{{ $item->$field ?? '—' }}</td>
                    @endforeach
                    <td>{{ __('academic.lecturer_portal.grading.'.($item->is_grade_locked ? 'status_finalized' : 'status_draft')) }}</td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>
@endif
</body>
</html>
