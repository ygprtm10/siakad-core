@extends('academic.reports._layout')

@section('content')
<!-- Printable Laporan Daftar Mahasiswa Pindahan (rep-daftarmhstransfer); logic-free Blade template -->
<div class="sheet">
    @include('academic.reports._kop')

    <h1 class="report-title">{{ $report['title'] }}</h1>

    <table class="meta-table">
        <tr>
            <td style="width: 16%; font-weight: 700;">{{ __('academic.reports.transfer_students.fields.unit') }}</td>
            <td style="width: 34%;">: {{ $report['meta']['unit'] ?? '-' }}</td>
            <td style="width: 18%; font-weight: 700;">{{ __('academic.reports.transfer_students.fields.entry_year') }}</td>
            <td style="width: 32%;">: {{ $report['meta']['entry_year'] ?? '-' }}</td>
        </tr>
        <tr>
            <td style="font-weight: 700;">{{ __('academic.reports.transfer_students.fields.registration_type') }}</td>
            <td colspan="3">: {{ $report['meta']['registration_type'] ?? '-' }}</td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 4%;">{{ __('academic.reports.admin_reports.columns.no') }}</th>
                <th style="width: 10%;">{{ __('academic.administrasi.transfer_student.columns.nim') }}</th>
                <th style="width: 16%;">{{ __('academic.administrasi.transfer_student.columns.name') }}</th>
                <th style="width: 10%;">{{ __('academic.administrasi.transfer_student.columns.entry_period') }}</th>
                <th style="width: 6%;">{{ __('academic.administrasi.transfer_student.columns.degree_level') }}</th>
                <th style="width: 13%;">{{ __('academic.administrasi.transfer_student.columns.study_program') }}</th>
                <th style="width: 10%;">{{ __('academic.administrasi.transfer_student.columns.transfer_type') }}</th>
                <th style="width: 12%;">{{ __('academic.administrasi.transfer_student.columns.origin_university') }}</th>
                <th style="width: 10%;">{{ __('academic.administrasi.transfer_student.columns.origin_study_program') }}</th>
                <th style="width: 4%;">{{ __('academic.administrasi.transfer_student.columns.origin_ipk') }}</th>
                <th style="width: 5%;">{{ __('academic.administrasi.transfer_student.columns.recognized_credits') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] ?? [] as $row)
                <tr>
                    <td class="text-center">{{ $row['no'] }}</td>
                    <td>{{ $row['nim'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td class="text-center">{{ $row['entry_period'] }}</td>
                    <td class="text-center">{{ $row['degree_level'] }}</td>
                    <td>{{ $row['study_program'] }}</td>
                    <td class="text-center">{{ $row['transfer_type'] }}</td>
                    <td>{{ $row['origin_university'] }}</td>
                    <td>{{ $row['origin_study_program'] }}</td>
                    <td class="text-center">{{ $row['origin_ipk'] }}</td>
                    <td class="text-center">{{ $row['recognized_credits'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center">{{ __('academic.administrasi.transfer_student.empty_table') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-meta">
        {{ __('academic.reports.common.printed_footer', [
            'user' => auth()->user()?->name ?? '-',
            'time' => now()->locale(app()->getLocale())->translatedFormat('d F Y, H:i'),
        ]) }}
    </div>
</div>
@endsection
