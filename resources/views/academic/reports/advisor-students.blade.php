@extends('academic.reports._layout')

@section('content')
    <!-- Printable Mahasiswa Bimbingan per Dosen Pembimbing report (rep-dpa); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 16%; font-weight: 600;">{{ __('academic.reports.advisor_students.fields.guidance_type') }}</td>
                <td style="width: 34%;">: {{ $report['meta']['guidance_type'] }}</td>
                <td style="width: 14%; font-weight: 600;">{{ __('academic.reports.advisor_students.fields.unit') }}</td>
                <td style="width: 36%;">: {{ $report['meta']['unit'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 600;">{{ __('academic.reports.advisor_students.fields.period') }}</td>
                <td>: {{ $report['meta']['period'] }}</td>
                <td style="font-weight: 600;">{{ __('academic.reports.advisor_students.fields.lecturer') }}</td>
                <td>: {{ $report['meta']['lecturer'] }}</td>
            </tr>
        </table>

        @forelse ($report['groups'] as $group)
            <div style="margin-top: 10px; margin-bottom: 4px; font-weight: 700; font-size: 10.5px; color: #18181B;">
                {{ __('academic.reports.advisor_students.group_header', ['nip' => $group['nip'], 'name' => $group['name']]) }}
            </div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">{{ __('academic.reports.advisor_students.columns.no') }}</th>
                        <th style="width: 10%;">{{ __('academic.reports.advisor_students.columns.nim') }}</th>
                        <th style="width: 18%;">{{ __('academic.reports.advisor_students.columns.student_name') }}</th>
                        <th style="width: 16%;">{{ __('academic.reports.advisor_students.columns.study_program') }}</th>
                        <th style="width: 7%;">{{ __('academic.reports.advisor_students.columns.entry_year') }}</th>
                        <th style="width: 6%;">{{ __('academic.reports.advisor_students.columns.status_short') }}</th>
                        <th style="width: 5%;">{{ __('academic.reports.advisor_students.columns.semester') }}</th>
                        <th style="width: 5%;">{{ __('academic.reports.advisor_students.columns.sks') }}</th>
                        <th style="width: 5%;">{{ __('academic.reports.advisor_students.columns.ips') }}</th>
                        <th style="width: 5%;">{{ __('academic.reports.advisor_students.columns.ipk') }}</th>
                        <th style="width: 11%;">{{ __('academic.reports.advisor_students.columns.sk_number') }}</th>
                        <th style="width: 8%;">{{ __('academic.reports.advisor_students.columns.sk_date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['students'] as $studentRow)
                        <tr>
                            <td class="text-center">{{ $studentRow['no'] }}</td>
                            <td class="text-center">{{ $studentRow['nim'] }}</td>
                            <td class="text-left">{{ $studentRow['name'] }}</td>
                            <td class="text-left">{{ $studentRow['study_program'] }}</td>
                            <td class="text-center">{{ $studentRow['entry_year'] }}</td>
                            <td class="text-center">{{ $studentRow['status_short'] }}</td>
                            <td class="text-center">{{ $studentRow['semester_number'] }}</td>
                            <td class="text-right">{{ $studentRow['semester_credits'] }}</td>
                            <td class="text-right">{{ $studentRow['ips'] }}</td>
                            <td class="text-right">{{ $studentRow['ipk'] }}</td>
                            <td class="text-left">{{ $studentRow['sk_number'] }}</td>
                            <td class="text-center">{{ $studentRow['sk_date'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <div class="notice-box text-center">
                {{ __('academic.reports.advisor_students.empty') }}
            </div>
        @endforelse

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
