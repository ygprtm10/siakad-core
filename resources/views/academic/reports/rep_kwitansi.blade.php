@extends('academic.reports._layout')

<!-- Printable A4 KWITANSI PEMBAYARAN; logic-free Blade template -->
@section('content')
    <div class="sheet">
        @include('academic.reports._kop', ['report' => $report])

        <div class="report-title">{{ $report['heading'] }}</div>

        <!-- 2-Column Payment & Student Metadata -->
        <table class="meta-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 20%; font-weight: 700;">{{ __('academic.student_finance.receipt.meta.payment_code') }}</td>
                <td style="width: 30%;">: {{ $report['meta']['payment_code'] ?? '-' }}</td>
                <td style="width: 20%; font-weight: 700;">{{ __('academic.student_finance.receipt.meta.nim') }}</td>
                <td style="width: 30%;">: {{ $report['meta']['nim'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_finance.receipt.meta.paid_at') }}</td>
                <td>: {{ $report['meta']['paid_at'] ?? '-' }}</td>
                <td style="font-weight: 700;">{{ __('academic.student_finance.receipt.meta.student_name') }}</td>
                <td>: {{ $report['meta']['student_name'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_finance.receipt.meta.payment_method') }}</td>
                <td>: {{ $report['meta']['payment_method'] ?? '-' }} ({{ $report['meta']['channel_mode'] ?? '-' }})</td>
                <td style="font-weight: 700;">{{ __('academic.student_finance.receipt.meta.study_program') }}</td>
                <td>: {{ $report['meta']['study_program'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.student_finance.receipt.meta.payment_channel') }}</td>
                <td>: {{ $report['meta']['payment_channel'] ?? '-' }}</td>
                <td style="font-weight: 700;">{{ __('academic.student_finance.receipt.meta.period') }}</td>
                <td>: {{ $report['meta']['period'] ?? '-' }}</td>
            </tr>
        </table>

        <!-- Paid Bill Items Table -->
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic.student_finance.receipt.columns.no') }}</th>
                    <th style="width: 17%;">{{ __('academic.student_finance.receipt.columns.bill_code') }}</th>
                    <th>{{ __('academic.student_finance.receipt.columns.bill_type') }}</th>
                    <th style="width: 8%;">{{ __('academic.student_finance.receipt.columns.installment') }}</th>
                    <th style="width: 10%;">{{ __('academic.student_finance.receipt.columns.bill_month') }}</th>
                    <th style="width: 11%;">{{ __('academic.student_finance.receipt.columns.amount') }}</th>
                    <th style="width: 9%;">{{ __('academic.student_finance.receipt.columns.fine') }}</th>
                    <th style="width: 9%;">{{ __('academic.student_finance.receipt.columns.discount') }}</th>
                    <th style="width: 12%;">{{ __('academic.student_finance.receipt.columns.paid') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['items'] ?? [] as $item)
                    <tr>
                        <td class="text-center">{{ $item['no'] }}</td>
                        <td class="text-left">{{ $item['bill_code'] }}</td>
                        <td class="text-left">{{ $item['bill_type_label'] }}</td>
                        <td class="text-center">{{ $item['installment_number'] }}</td>
                        <td class="text-center">{{ $item['bill_month'] }}</td>
                        <td class="text-right">{{ $item['amount_formatted'] }}</td>
                        <td class="text-right">{{ $item['fine_formatted'] }}</td>
                        <td class="text-right">{{ $item['discount_formatted'] }}</td>
                        <td class="text-right" style="font-weight: 600;">{{ $item['paid_formatted'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 10px;">
                            {{ __('academic.student_finance.receipt.empty_items') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background: #E6F2F8; font-weight: 700;">
                    <td colspan="5" class="text-right">{{ __('academic.student_finance.receipt.total') }}</td>
                    <td class="text-right">{{ $report['totals']['amount_formatted'] ?? '0' }}</td>
                    <td class="text-right">{{ $report['totals']['fine_formatted'] ?? '0' }}</td>
                    <td class="text-right">{{ $report['totals']['discount_formatted'] ?? '0' }}</td>
                    <td class="text-right">{{ $report['totals']['paid_formatted'] ?? '0' }}</td>
                </tr>
            </tfoot>
        </table>

        <!-- Right-Aligned Date & Operator Signature -->
        <table class="signature-table">
            <tr>
                <td style="width: 58%;"></td>
                <td style="width: 42%;">
                    <div>{{ $report['signature']['date_label'] ?? '' }}</div>
                    <div style="font-weight: 600; margin-top: 2px;">{{ $report['signature']['operator_title'] ?? '' }}</div>
                    <div style="height: 54px;"></div>
                    <div style="font-weight: 700; text-decoration: underline;">{{ $report['signature']['operator_name'] ?? '' }}</div>
                </td>
            </tr>
        </table>
    </div>
@endsection
