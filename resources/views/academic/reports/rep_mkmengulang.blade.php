@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .report-title-stack {
            text-align: center;
            margin: 4px 0 12px 0;
        }

        .report-title-stack h1 {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 2px 0;
            letter-spacing: 0.02em;
        }

        .report-title-stack p {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 1px 0;
        }

        .btn-detail-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            font-size: 8.5px;
            font-weight: 600;
            color: #FFFFFF;
            background: #0284C7;
            border: 1px solid #0369A1;
            border-radius: 3px;
            text-decoration: none;
        }

        .btn-detail-link:hover {
            background: #0369A1;
        }

        @media print {
            .btn-detail-link {
                display: none !important;
            }
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Laporan Daftar Mata Kuliah Mengulang (rep-mkmengulang); logic-free Blade template -->
    @foreach ($report['sections'] as $section)
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @include('academic.reports._kop')

            <div class="report-title-stack">
                <h1>{{ $report['heading'] }}</h1>
                <p>{{ $section['study_program_upper'] }}</p>
                <p>{{ $section['period_upper'] }}</p>
            </div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">{{ __('academic_reports.repeating_courses.columns.no') }}</th>
                        <th style="width: 13%;">{{ __('academic_reports.repeating_courses.columns.curriculum') }}</th>
                        <th style="width: 14%;">{{ __('academic_reports.repeating_courses.columns.code') }}</th>
                        <th class="text-left">{{ __('academic_reports.repeating_courses.columns.course_name') }}</th>
                        <th style="width: 13%;">{{ __('academic_reports.repeating_courses.columns.student_count') }}</th>
                        <th style="width: 11%;">{{ __('academic_reports.repeating_courses.columns.link') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($section['rows'] as $row)
                        <tr>
                            <td class="text-center">{{ $row['no'] }}</td>
                            <td class="text-center">{{ $row['curriculum_year'] }}</td>
                            <td class="text-center">{{ $row['course_code'] }}</td>
                            <td class="text-left">{{ $row['course_name'] }}</td>
                            <td class="text-center" style="font-weight: 700;">{{ $row['student_count'] }}</td>
                            <td class="text-center">
                                <a
                                    href="{{ $row['detail_url'] }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="btn-detail-link"
                                >
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                        <polyline points="15 3 21 3 21 9"></polyline>
                                        <line x1="10" y1="14" x2="21" y2="3"></line>
                                    </svg>
                                    <span>{{ __('academic_reports.repeating_courses.detail_button') }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 12px;">
                                {{ __('academic_reports.repeating_courses.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @endforeach
@endsection
