@extends('academic.reports._layout')

@section('content')
    <!-- Printable A4 Rekap Percakapan Bimbingan Tugas Akhir (/academic/rep-bimbingan-ta/{finalThesis}); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 22%; font-weight: 700;">{{ __('academic.final_theses.supervisions.print.meta.title') }}</td>
                <td>: {{ $report['thesis']['title'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.final_theses.supervisions.print.meta.student') }}</td>
                <td>: {{ $report['thesis']['student_display'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.final_theses.supervisions.print.meta.supervisors') }}</td>
                <td>: {{ $report['thesis']['supervisors_display'] }}</td>
            </tr>
        </table>

        @if (empty($report['has_conversations']))
            <div style="border: 1px solid #18181B; padding: 14px 12px; text-align: center; font-weight: 600; margin-top: 8px;">
                {{ __('academic.final_theses.supervisions.print.no_conversations') }}
            </div>
        @else
            @foreach ($report['supervisions'] as $session)
                <div style="margin-bottom: 14px;">
                    <div class="notice-box" style="margin-bottom: 6px;">
                        <strong>{{ __('academic.final_theses.supervisions.print.session_heading', ['number' => $session['number'], 'date' => $session['date']]) }}</strong>
                        &nbsp;|&nbsp;
                        {{ __('academic.final_theses.supervisions.print.stage') }}: {{ $session['stage_name'] }}
                        &nbsp;|&nbsp;
                        {{ __('academic.final_theses.supervisions.print.supervisor') }}: {{ $session['lecturer_name'] }}
                        &nbsp;|&nbsp;
                        {{ __('academic.final_theses.supervisions.print.status') }}: {{ $session['approval_label'] }}
                    </div>

                    <table class="meta-table" style="margin-bottom: 6px;">
                        <tr>
                            <td style="width: 20%; font-weight: 700;">{{ __('academic.final_theses.supervisions.print.topic') }}</td>
                            <td>: {{ $session['topic'] }}</td>
                        </tr>
                        @if ($session['description'] !== '')
                            <tr>
                                <td style="font-weight: 700;">{{ __('academic.final_theses.supervisions.print.description') }}</td>
                                <td style="white-space: pre-line;">: {{ $session['description'] }}</td>
                            </tr>
                        @endif
                        @if (! empty($session['supporting_links']))
                            <tr>
                                <td style="font-weight: 700;">{{ __('academic.final_theses.supervisions.print.links') }}</td>
                                <td>: {{ implode(', ', $session['supporting_links']) }}</td>
                            </tr>
                        @endif
                        @if (! empty($session['supporting_attachments']))
                            <tr>
                                <td style="font-weight: 700;">{{ __('academic.final_theses.supervisions.print.attachments') }}</td>
                                <td>: {{ implode(', ', $session['supporting_attachments']) }}</td>
                            </tr>
                        @endif
                    </table>

                    <table class="report-table">
                        <thead>
                            <tr>
                                <th style="width: 6%;">{{ __('academic.final_theses.supervisions.print.columns.no') }}</th>
                                <th style="width: 16%;">{{ __('academic.final_theses.supervisions.print.columns.time') }}</th>
                                <th style="width: 22%;">{{ __('academic.final_theses.supervisions.print.columns.sender') }}</th>
                                <th style="width: 16%;">{{ __('academic.final_theses.supervisions.print.columns.role') }}</th>
                                <th style="width: 40%;">{{ __('academic.final_theses.supervisions.print.columns.message') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($session['messages'] as $msg)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="text-center">{{ $msg['sent_at'] }}</td>
                                    <td class="text-left">{{ $msg['sender_name'] }}</td>
                                    <td class="text-center">{{ $msg['sender_role_label'] }}</td>
                                    <td class="text-left" style="white-space: pre-line;">{{ $msg['message'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center">{{ __('academic.final_theses.supervisions.print.no_conversations') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        @endif

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
