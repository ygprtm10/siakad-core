@extends('academic.reports._layout')

@section('content')
    <!-- Printable A4 LAPORAN NILAI TUGAS AKHIR (/academic/rep-nilaita/{finalThesis}); logic-free Blade template -->
    <div class="sheet">
        @include('academic.reports._kop')

        <h1 class="report-title">{{ $report['title'] }}</h1>

        <!-- Bordered Status Box (STATUS: BELUM FINAL / STATUS: FINAL) -->
        <div style="border: 1px solid #18181B; padding: 8px 10px; margin-bottom: 10px; background: {{ ! empty($report['data']['status_final']['is_final']) ? '#ECFDF5' : '#FEF2F2' }};">
            <div style="font-weight: 700; font-size: 10.5px; color: {{ ! empty($report['data']['status_final']['is_final']) ? '#065F46' : '#991B1B' }};">
                {{ $report['data']['status_final']['label'] ?? '' }}
            </div>
            @if (! empty($report['data']['status_final']['pending_reasons']))
                <ul style="margin: 4px 0 0 0; padding-left: 18px; font-size: 9.5px; color: #18181B;">
                    @foreach ($report['data']['status_final']['pending_reasons'] as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- 2-Column Student & Thesis Metadata -->
        <table class="meta-table" style="margin-bottom: 10px;">
            <tr>
                <td style="width: 12%; font-weight: 700;">{{ __('academic.final_theses.final_grades.print.meta.nim') }}</td>
                <td style="width: 34%;">: {{ $report['thesis']['nim'] }}</td>
                <td style="width: 16%; font-weight: 700;">{{ __('academic.final_theses.final_grades.print.meta.study_program') }}</td>
                <td style="width: 38%;">: {{ $report['thesis']['study_program'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700;">{{ __('academic.final_theses.final_grades.print.meta.name') }}</td>
                <td>: {{ $report['thesis']['student_name'] }}</td>
                <td style="font-weight: 700;">{{ __('academic.final_theses.final_grades.print.meta.title') }}</td>
                <td>: {{ $report['thesis']['title'] }}</td>
            </tr>
        </table>

        @if (! empty($report['data']['is_fallback_scheme']))
            <div class="notice-box">
                {{ __('academic.final_theses.final_grades.print.scheme_note') }}
            </div>
        @endif

        <!-- Nilai Komponen Table -->
        <h2 style="font-size: 11px; font-weight: 700; margin: 10px 0 5px 0;">
            {{ __('academic.final_theses.final_grades.sections.component_grades') }}
        </h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 22%;">{{ __('academic.final_theses.final_grades.columns.exam_stage') }}</th>
                    <th style="width: 32%;">{{ __('academic.final_theses.final_grades.columns.evaluator') }}</th>
                    <th style="width: 10%;">{{ __('academic.final_theses.final_grades.columns.score') }}</th>
                    <th style="width: 11%;">{{ __('academic.final_theses.final_grades.columns.stage_average') }}</th>
                    <th style="width: 11%;">{{ __('academic.final_theses.final_grades.columns.stage_weight') }}</th>
                    <th style="width: 14%;">{{ __('academic.final_theses.final_grades.columns.weighted_score') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['data']['component_rows'] ?? [] as $row)
                    <tr>
                        <td class="text-left" style="vertical-align: top;">
                            <strong>{{ $row['stage_label'] }}</strong>
                            @if (empty($row['is_complete']))
                                <div style="font-size: 8.5px; color: #991B1B; margin-top: 2px;">
                                    {{ __('academic.final_theses.final_grades.stage_incomplete_warning') }}
                                </div>
                            @endif
                        </td>
                        <td class="text-left" style="vertical-align: top;">
                            @if (! empty($row['composition_empty']))
                                <em>{{ __('academic.final_theses.final_grades.composition_empty') }}</em>
                            @elseif (! empty($row['scorers']))
                                @foreach ($row['scorers'] as $scorer)
                                    <div style="margin-bottom: 2px;">
                                        {{ $scorer['name'] }} ({{ $scorer['role_label'] }})
                                    </div>
                                @endforeach
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-center" style="vertical-align: top;">
                            @if (! empty($row['scorers']))
                                @foreach ($row['scorers'] as $scorer)
                                    <div style="margin-bottom: 2px;">{{ $scorer['score_formatted'] }}</div>
                                @endforeach
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-center">{{ $row['rerata_formatted'] }}</td>
                        <td class="text-center">{{ $row['bobot_formatted'] }}</td>
                        <td class="text-center"><strong>{{ $row['weighted_formatted'] }}</strong></td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="5" class="text-right">
                        <strong>{{ __('academic.final_theses.final_grades.total_final_score') }}</strong>
                    </td>
                    <td class="text-center">
                        <strong>{{ $report['data']['total_final_score_formatted'] ?? '-' }}</strong>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Nilai Mata Kuliah Table -->
        <h2 style="font-size: 11px; font-weight: 700; margin: 12px 0 5px 0;">
            {{ __('academic.final_theses.final_grades.sections.course_grades') }}
        </h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 5%;">{{ __('academic.final_theses.final_grades.columns.no') }}</th>
                    <th style="width: 13%;">{{ __('academic.final_theses.final_grades.columns.period') }}</th>
                    <th style="width: 24%;">{{ __('academic.final_theses.final_grades.columns.course') }}</th>
                    <th style="width: 8%;">{{ __('academic.final_theses.final_grades.columns.score') }}</th>
                    <th style="width: 6%;">{{ __('academic.final_theses.final_grades.columns.grade') }}</th>
                    <th style="width: 6%;">{{ __('academic.final_theses.final_grades.columns.passed') }}</th>
                    <th style="width: 7%;">{{ __('academic.final_theses.final_grades.columns.course_origin') }}</th>
                    <th style="width: 6%;">{{ __('academic.final_theses.final_grades.columns.locked') }}</th>
                    <th style="width: 6%;">{{ __('academic.final_theses.final_grades.columns.deferred') }}</th>
                    <th style="width: 19%;">{{ __('academic.final_theses.final_grades.columns.notes') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['data']['course_rows'] ?? [] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-left">{{ $row['period_name'] }}</td>
                        <td class="text-left">{{ $row['course_label'] }}</td>
                        <td class="text-center">{{ $row['score_formatted'] }}</td>
                        <td class="text-center"><strong>{{ $row['grade_letter'] }}</strong></td>
                        <td class="text-center">
                            @if (! empty($row['has_grade']))
                                {{ ! empty($row['is_passed']) ? __('academic.final_theses.final_grades.yes') : __('academic.final_theses.final_grades.no') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-center">{{ $row['origin_label'] }}</td>
                        <td class="text-center">
                            {{ ! empty($row['is_locked']) ? __('academic.final_theses.final_grades.yes') : __('academic.final_theses.final_grades.no') }}
                        </td>
                        <td class="text-center">
                            {{ ! empty($row['is_deferred']) ? __('academic.final_theses.final_grades.yes') : '-' }}
                        </td>
                        <td class="text-left">{{ $row['notes'] !== '' ? $row['notes'] : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">{{ __('academic.final_theses.final_grades.empty_courses') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-meta">
            {{ __('academic.reports.common.printed_footer', ['user' => $report['kop']['printed_by'], 'time' => $report['kop']['printed_at']]) }}
        </div>
    </div>
@endsection
