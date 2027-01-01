@extends('academic.reports._layout')

@push('styles')
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .warning-banner {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #92400E;
            padding: 10px 14px;
            font-size: 10.5px;
            font-weight: 600;
            text-align: center;
            margin: 12px 0;
        }

        .book-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
            table-layout: fixed;
        }

        .book-grid-cell {
            width: 50%;
            vertical-align: top;
            border: 1px solid #D4D4D8;
            padding: 6px;
            background: #FFFFFF;
        }

        .book-grid-cell-empty {
            width: 50%;
            border: none;
            padding: 6px;
        }

        .photo-grid-cell {
            width: 33.33%;
            vertical-align: top;
            border: 1px solid #D4D4D8;
            padding: 8px 6px;
            text-align: center;
            background: #FFFFFF;
        }

        .photo-grid-cell-empty {
            width: 33.33%;
            border: none;
            padding: 8px 6px;
        }

        .card-inner-table {
            width: 100%;
            border-collapse: collapse;
        }

        .card-photo-cell {
            width: 24mm;
            max-width: 24mm;
            text-align: center;
            vertical-align: top;
            padding-right: 6px;
        }

        .book-photo-img {
            display: block;
            margin: 0 auto;
            width: auto;
            height: auto;
            max-width: 22mm;
            max-height: 30mm;
        }

        .card-bio-table {
            width: 100%;
            border-collapse: collapse;
        }

        .card-bio-table td {
            font-size: 8px;
            line-height: 1.3;
            padding: 1px 2px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .card-bio-label {
            width: 34%;
            font-weight: 700;
            color: #3F3F46;
        }

        .photo-caption-name {
            font-size: 9px;
            font-weight: 700;
            margin-top: 6px;
            color: #18181B;
        }

        .photo-caption-meta {
            font-size: 8px;
            color: #3F3F46;
            margin-top: 2px;
        }
    </style>
@endpush

@section('content')
    <!-- Printable A4 Portrait Buku Wisuda / Foto Peserta Wisuda (rep-bukuwisuda); DomPDF-safe table grid, proportional non-stretched photo, logic-free Blade template -->
    @if (! $report['has_data'])
        <div class="sheet">
            @include('academic.reports._kop')

            <h1 class="report-title">{{ $report['heading'] }}</h1>

            <table class="meta-table">
                <tr>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.graduation_book.meta.study_program') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['study_program_label'] }}</td>
                    <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.graduation_book.meta.graduation_period') }}</td>
                    <td style="width: 32%;">: {{ $report['meta']['graduation_period_label'] }}</td>
                </tr>
            </table>

            <div class="warning-banner">
                {{ __('academic_reports.graduation_book.empty') }}
            </div>

            <div class="footer-meta">
                {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
            </div>
        </div>
    @else
        @foreach ($report['pages'] as $page)
            <div class="sheet {{ $page['is_last'] ? '' : 'page-break' }}">
                @include('academic.reports._kop')

                <h1 class="report-title">{{ $report['heading'] }}</h1>

                <table class="meta-table">
                    <tr>
                        <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.graduation_book.meta.study_program') }}</td>
                        <td style="width: 32%;">: {{ $report['meta']['study_program_label'] }}</td>
                        <td style="width: 18%; font-weight: 700;">{{ __('academic_reports.graduation_book.meta.graduation_period') }}</td>
                        <td style="width: 32%;">: {{ $report['meta']['graduation_period_label'] }}</td>
                    </tr>
                </table>

                @if ($report['report_type'] === 'photo')
                    <table class="book-grid">
                        @foreach ($page['grid_rows'] as $gridRow)
                            <tr>
                                @foreach ($gridRow as $cell)
                                    @if ($cell['is_empty'])
                                        <td class="photo-grid-cell-empty"></td>
                                    @else
                                        <td class="photo-grid-cell">
                                            <img
                                                src="{{ $cell['photo_data_uri'] }}"
                                                alt="{{ $cell['name'] }}"
                                                class="book-photo-img"
                                                style="display: block; margin: 0 auto; width: auto; height: auto; max-width: 22mm; max-height: 30mm;"
                                            >
                                            <div class="photo-caption-name">{{ $cell['name'] }}</div>
                                            <div class="photo-caption-meta">{{ $cell['nim'] }}</div>
                                            <div class="photo-caption-meta">{{ $cell['study_program_label'] }}</div>
                                            <div class="photo-caption-meta">
                                                {{ __('academic_reports.graduation_book.card.gpa') }}: {{ $cell['gpa_label'] }} ({{ $cell['predicate_label'] }})
                                            </div>
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </table>
                @else
                    <table class="book-grid">
                        @foreach ($page['grid_rows'] as $gridRow)
                            <tr>
                                @foreach ($gridRow as $cell)
                                    @if ($cell['is_empty'])
                                        <td class="book-grid-cell-empty"></td>
                                    @else
                                        <td class="book-grid-cell">
                                            <table class="card-inner-table">
                                                <tr>
                                                    <td class="card-photo-cell" style="width: 24mm; max-width: 24mm;">
                                                        <img
                                                            src="{{ $cell['photo_data_uri'] }}"
                                                            alt="{{ $cell['name'] }}"
                                                            class="book-photo-img"
                                                            style="display: block; margin: 0 auto; width: auto; height: auto; max-width: 22mm; max-height: 30mm;"
                                                        >
                                                    </td>
                                                    <td style="vertical-align: top;">
                                                        <table class="card-bio-table">
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.nim') }}</td>
                                                                <td>: {{ $cell['nim'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.name') }}</td>
                                                                <td style="font-weight: 700;">: {{ $cell['name'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.birth_info') }}</td>
                                                                <td>: {{ $cell['birth_info'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.study_program') }}</td>
                                                                <td>: {{ $cell['study_program_label'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.faculty') }}</td>
                                                                <td>: {{ $cell['faculty_name'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.gpa') }}</td>
                                                                <td>: {{ $cell['gpa_label'] }} ({{ $cell['predicate_label'] }})</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.yudisium_date') }}</td>
                                                                <td>: {{ $cell['yudisium_date_label'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.thesis_title') }}</td>
                                                                <td>: {{ $cell['thesis_title'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.phone') }}</td>
                                                                <td>: {{ $cell['phone'] }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="card-bio-label">{{ __('academic_reports.graduation_book.card.email') }}</td>
                                                                <td>: {{ $cell['email'] }}</td>
                                                            </tr>
                                                        </table>
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </table>
                @endif

                <div class="footer-meta">
                    {{ __('academic_reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
                </div>
            </div>
        @endforeach
    @endif
@endsection
