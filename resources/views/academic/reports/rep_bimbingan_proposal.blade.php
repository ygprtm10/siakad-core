@extends('academic.reports._layout')

@section('content')
    <!-- Printable A4 Rekap Percakapan Bimbingan Proposal report; 100% logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <table class="meta-table">
            <tr>
                <td style="width: 18%; font-weight: 700;">{{ __('academic.thesis_proposals.summary.nim') }}</td>
                <td style="width: 32%;">: {{ $report['proposal']['nim'] }}</td>
                <td style="width: 18%; font-weight: 700;">{{ __('academic.thesis_proposals.summary.student_name') }}</td>
                <td style="width: 32%;">: {{ $report['proposal']['student_name'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.thesis_proposals.summary.study_program') }}</td>
                <td>: {{ $report['proposal']['study_program'] }}</td>
                <td style="font-weight: 700;">{{ __('academic.thesis_proposals.summary.thesis_type') }}</td>
                <td>: {{ $report['proposal']['thesis_type'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.thesis_proposals.summary.submission_date') }}</td>
                <td>: {{ $report['proposal']['submission_date'] }}</td>
                <td style="font-weight: 700;">{{ __('academic.thesis_proposals.consultations.actions.print') }}</td>
                <td>: {{ $report['scope_label'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.thesis_proposals.fields.supervisors_section') }}</td>
                <td colspan="3">: {{ $report['proposal']['supervisors'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.thesis_proposals.summary.title') }}</td>
                <td colspan="3">: {{ $report['proposal']['title'] }}</td>
            </tr>
        </table>

        @forelse ($report['supervisions'] as $session)
            <div style="margin-bottom: 14px;">
                <div class="notice-box" style="margin-bottom: 6px;">
                    <strong>{{ __('academic.thesis_proposals.consultations.print.session_heading', ['number' => $session['number'], 'date' => $session['date']]) }}</strong>
                    &nbsp;|&nbsp;
                    {{ __('academic.thesis_proposals.consultations.print.supervisor') }}: {{ $session['lecturer_name'] }}
                    &nbsp;|&nbsp;
                    {{ __('academic.thesis_proposals.consultations.print.status') }}: {{ $session['approval_label'] }}
                </div>

                <table class="meta-table" style="margin-bottom: 6px;">
                    <tr>
                        <td style="width: 18%; font-weight: 700;">{{ __('academic.thesis_proposals.consultations.print.topic') }}</td>
                        <td>: {{ $session['topic'] }}</td>
                    </tr>
                    @if ($session['discussion'] !== '')
                        <tr>
                            <td style="font-weight: 700;">{{ __('academic.thesis_proposals.consultations.print.discussion') }}</td>
                            <td style="white-space: pre-line;">: {{ $session['discussion'] }}</td>
                        </tr>
                    @endif
                    @if (! empty($session['supporting_links']))
                        <tr>
                            <td style="font-weight: 700;">{{ __('academic.thesis_proposals.consultations.print.links') }}</td>
                            <td>: {{ implode(', ', $session['supporting_links']) }}</td>
                        </tr>
                    @endif
                    @if (! empty($session['supporting_attachments']))
                        <tr>
                            <td style="font-weight: 700;">{{ __('academic.thesis_proposals.consultations.print.attachments') }}</td>
                            <td>: {{ implode(', ', $session['supporting_attachments']) }}</td>
                        </tr>
                    @endif
                </table>

                <table class="report-table">
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ __('academic.thesis_proposals.consultations.print.columns.no') }}</th>
                            <th style="width: 16%;">{{ __('academic.thesis_proposals.consultations.print.columns.time') }}</th>
                            <th style="width: 22%;">{{ __('academic.thesis_proposals.consultations.print.columns.sender') }}</th>
                            <th style="width: 16%;">{{ __('academic.thesis_proposals.consultations.print.columns.role') }}</th>
                            <th style="width: 40%;">{{ __('academic.thesis_proposals.consultations.print.columns.message') }}</th>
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
                                <td colspan="5" class="text-center">{{ __('academic.thesis_proposals.consultations.print.no_messages') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @empty
            <div class="notice-box text-center">
                {{ __('academic.thesis_proposals.consultations.print.no_supervisions') }}
            </div>
        @endforelse

        <div class="footer-meta">
            {{ __('academic.thesis_proposals.consultations.print.printed_at') }}: {{ $report['printed_at'] }}
        </div>
    </div>
@endsection
