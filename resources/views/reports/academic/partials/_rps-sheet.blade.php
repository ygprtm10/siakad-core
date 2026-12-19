<!-- Shared formal A4 RPS sheet partial used by single-course rep-rps and batch curriculum rep-silabus -->
<div class="sheet {{ $hasPageBreak ? 'sheet-break' : '' }}">
    <!-- Formal Institutional Header & Course Metadata -->
    <table class="rps-table">
        <tr class="header-band">
            <td class="logo-cell" rowspan="2">
                @if ($report['logo_url'])
                    <img src="{{ $report['logo_url'] }}" alt="{{ $report['university_name'] }}" class="logo-img">
                @endif
            </td>
            <td colspan="5" class="center">
                <p class="institution-title">{{ $report['university_name'] }}</p>
                <p class="faculty-title">{{ $report['faculty_name'] }}</p>
                <p class="prodi-title">{{ $report['study_program_name'] }}</p>
            </td>
        </tr>
        <tr class="header-band">
            <td colspan="5" class="center doc-title">
                {{ $report['labels']['rps_heading'] }}
            </td>
        </tr>
        <tr class="sub-band center">
            <td style="width: 24%;">{{ $report['labels']['course'] }}</td>
            <td style="width: 13%;">{{ $report['labels']['code'] }}</td>
            <td style="width: 19%;">{{ $report['labels']['cluster'] }}</td>
            <td style="width: 17%;">{{ $report['labels']['credits'] }}</td>
            <td style="width: 10%;">{{ $report['labels']['semester'] }}</td>
            <td style="width: 17%;">{{ $report['labels']['compiled_date'] }}</td>
        </tr>
        <tr>
            <td>
                <div class="bold">{{ $report['course_name'] }}</div>
                @if ($report['course_name_en'])
                    <div class="muted">{{ $report['course_name_en'] }}</div>
                @endif
            </td>
            <td class="center bold">{{ $report['course_code'] }}</td>
            <td>{{ $report['course_cluster'] }}</td>
            <td class="center">{{ $report['credits_display'] }}</td>
            <td class="center">{{ $report['semester_display'] }}</td>
            <td class="center">{{ $report['compiled_date'] }}</td>
        </tr>
        <tr>
            <td class="bold sub-band" rowspan="2" style="vertical-align: middle;">
                {{ $report['labels']['authorization'] }}
            </td>
            <td colspan="2" class="center sub-band">{{ $report['labels']['coordinator'] }}</td>
            <td colspan="3" class="center sub-band">{{ $report['labels']['head_of_program'] }}</td>
        </tr>
        <tr>
            <td colspan="2" class="center">
                <div class="signature-box"></div>
                <div class="bold">{{ $report['coordinator_name'] }}</div>
                @if ($report['coordinator_nip'])
                    <div class="muted">{{ $report['coordinator_nip'] }}</div>
                @endif
            </td>
            <td colspan="3" class="center">
                <div class="signature-box"></div>
                <div class="bold">{{ $report['head_of_program_name'] }}</div>
            </td>
        </tr>
    </table>

    <!-- Capaian Pembelajaran (CPL & CPMK) -->
    <table class="rps-table">
        <tr class="header-band">
            <td colspan="3" class="bold">{{ $report['labels']['learning_outcomes'] }}</td>
        </tr>
        <tr class="sub-band">
            <td colspan="3">{{ $report['labels']['cpl_heading'] }}</td>
        </tr>
        @forelse ($report['cpls'] as $cpl)
            <tr>
                <td class="code-col">{{ $cpl['code'] }}</td>
                <td colspan="2">
                    <div>{{ $cpl['description_id'] }}</div>
                    @if ($cpl['description_en'])
                        <div class="muted">{{ $cpl['description_en'] }}</div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="center muted">{{ $report['labels']['no_data'] }}</td>
            </tr>
        @endforelse
        <tr class="sub-band">
            <td colspan="3">{{ $report['labels']['cpmk_heading'] }}</td>
        </tr>
        @forelse ($report['cpmks'] as $cpmk)
            <tr>
                <td class="code-col">{{ $cpmk['code'] }}</td>
                <td colspan="2">
                    <div>{{ $cpmk['description_id'] }}</div>
                    @if ($cpmk['description_en'])
                        <div class="muted">{{ $cpmk['description_en'] }}</div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="center muted">{{ $report['labels']['no_data'] }}</td>
            </tr>
        @endforelse
    </table>

    <!-- RPS Narrative Details, References, Media, Lecturers, Prerequisites -->
    <table class="rps-table">
        <tr>
            <td class="section-label sub-band">{{ $report['labels']['short_description'] }}</td>
            <td colspan="2" class="rich-content">
                @if ($report['description_id'])
                    {!! $report['description_id'] !!}
                    @if ($report['description_en'])
                        <div class="muted" style="margin-top: 6px;">{!! $report['description_en'] !!}</div>
                    @endif
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
        @if ($report['objectives'])
            <tr>
                <td class="section-label sub-band">{{ $report['labels']['objectives'] }}</td>
                <td colspan="2" class="rich-content">{!! $report['objectives'] !!}</td>
            </tr>
        @endif
        <tr>
            <td class="section-label sub-band">{{ $report['labels']['study_materials'] }}</td>
            <td colspan="2" class="rich-content">
                @if ($report['learning_materials'])
                    {!! $report['learning_materials'] !!}
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="section-label sub-band" rowspan="2">{{ $report['labels']['references'] }}</td>
            <td class="sub-label">{{ $report['labels']['primary_ref'] }}</td>
            <td class="rich-content">
                @if ($report['primary_references'])
                    {!! $report['primary_references'] !!}
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="sub-label">{{ $report['labels']['secondary_ref'] }}</td>
            <td class="rich-content">
                @if ($report['secondary_references'])
                    {!! $report['secondary_references'] !!}
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="section-label sub-band" rowspan="2">{{ $report['labels']['learning_media'] }}</td>
            <td class="sub-label">{{ $report['labels']['software'] }}</td>
            <td class="rich-content">
                @if ($report['software_media'])
                    {!! $report['software_media'] !!}
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="sub-label">{{ $report['labels']['hardware'] }}</td>
            <td class="rich-content">
                @if ($report['hardware_media'])
                    {!! $report['hardware_media'] !!}
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="section-label sub-band">{{ $report['labels']['lecturers'] }}</td>
            <td colspan="2">
                @if ($report['lecturers'] !== [])
                    <ol class="item-list">
                        @foreach ($report['lecturers'] as $lecturer)
                            <li>{{ $lecturer }}</li>
                        @endforeach
                    </ol>
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="section-label sub-band">{{ $report['labels']['prerequisites'] }}</td>
            <td colspan="2">
                @if ($report['prerequisites'] !== [])
                    <ol class="item-list">
                        @foreach ($report['prerequisites'] as $prerequisite)
                            <li>{{ $prerequisite }}</li>
                        @endforeach
                    </ol>
                @else
                    <span class="muted">{{ $report['labels']['no_data'] }}</span>
                @endif
            </td>
        </tr>
    </table>

    <!-- Rencana Pembelajaran (Live 8-Column Weekly Plan Section) -->
    <table class="rps-table">
        <tr class="header-band">
            <td colspan="8" class="bold">{{ $report['labels']['learning_plan_heading'] }}</td>
        </tr>
        <tr class="sub-band center">
            <td style="width: 7%;">{{ $report['labels']['lp_col_1'] }}</td>
            <td style="width: 15%;">{{ $report['labels']['lp_col_2'] }}</td>
            <td style="width: 15%;">{{ $report['labels']['lp_col_3'] }}</td>
            <td style="width: 13%;">{{ $report['labels']['lp_col_4'] }}</td>
            <td style="width: 13%;">{{ $report['labels']['lp_col_5'] }}</td>
            <td style="width: 13%;">{{ $report['labels']['lp_col_6'] }}</td>
            <td style="width: 16%;">{{ $report['labels']['lp_col_7'] }}</td>
            <td style="width: 8%;">{{ $report['labels']['lp_col_8'] }}</td>
        </tr>
        <tr class="sub-band center">
            <td>(1)</td>
            <td>(2)</td>
            <td>(3)</td>
            <td>(4)</td>
            <td>(5)</td>
            <td>(6)</td>
            <td>(7)</td>
            <td>(8)</td>
        </tr>
        @forelse ($report['learning_plans'] as $plan)
            <tr>
                <td class="center">
                    <div class="bold">{{ $plan['session_number'] }}</div>
                    @if ($plan['meeting_type'])
                        <div class="muted">{{ $plan['meeting_type'] }}</div>
                    @endif
                </td>
                <td>
                    @if ($plan['cpmks'] !== [])
                        @foreach ($plan['cpmks'] as $cpmk)
                            <div style="margin-bottom: 4px;">
                                <span class="bold">{{ $cpmk['code'] }}:</span>
                                <span>{{ $cpmk['description_id'] }}</span>
                            </div>
                        @endforeach
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td class="rich-content">
                    @if ($plan['assessment_indicator'])
                        {!! $plan['assessment_indicator'] !!}
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td class="rich-content">
                    @if ($plan['assessment_criteria'])
                        {!! $plan['assessment_criteria'] !!}
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td class="rich-content">
                    @if ($plan['offline_method'])
                        {!! $plan['offline_method'] !!}
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td class="rich-content">
                    @if ($plan['online_method'])
                        {!! $plan['online_method'] !!}
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td class="rich-content">
                    @if ($plan['material_id'])
                        {!! $plan['material_id'] !!}
                        @if ($plan['material_en'])
                            <div class="muted" style="margin-top: 4px;">{!! $plan['material_en'] !!}</div>
                        @endif
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td class="center">
                    {{ $plan['assessment_weight'] ?? '' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="center muted">{{ $report['labels']['no_data'] }}</td>
            </tr>
        @endforelse
    </table>

    <!-- Rencana Evaluasi (Live Evaluation Plan Section) -->
    <table class="rps-table">
        <tr class="header-band">
            <td colspan="3" class="bold">{{ $report['labels']['evaluation_plan_heading'] }}</td>
        </tr>
        <tr class="sub-band center">
            <td style="width: 34%;">{{ $report['labels']['eval_component'] }}</td>
            <td style="width: 46%;">{{ $report['labels']['eval_method'] }}</td>
            <td style="width: 20%;">{{ $report['labels']['eval_total'] }}</td>
        </tr>
        @forelse ($report['evaluation_rows'] as $evalRow)
            <tr>
                <td style="padding-left: {{ $evalRow['is_child'] ? '22px' : '8px' }}; font-weight: {{ $evalRow['is_child'] ? '400' : '600' }};">
                    {{ $evalRow['grade_element'] }}
                </td>
                <td>{{ $evalRow['evaluation_method'] }}</td>
                <td class="center" style="font-weight: {{ $evalRow['is_child'] ? '400' : '600' }};">
                    {{ $evalRow['total'] }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="center muted">{{ $report['labels']['no_data'] }}</td>
            </tr>
        @endforelse
        @if ($report['evaluation_rows'] !== [])
            <tr class="sub-band">
                <td colspan="2" style="text-align: right;">{{ $report['labels']['eval_total_percentage'] }}</td>
                <td class="center bold">{{ $report['evaluation_total'] }}</td>
            </tr>
        @endif
    </table>
</div>
