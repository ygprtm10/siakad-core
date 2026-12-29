<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <!-- Logic-free Bilingual A4 Printable SKPI (Diploma Supplement) Report (rep-skpi/{student}) -->
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 16px;
            background: #F4F4F5;
            color: #18181B;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }

        .toolbar {
            max-width: 210mm;
            margin: 0 auto 12px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            border: 1px solid #D4D4D8;
            border-radius: 6px;
            padding: 10px 14px;
        }

        .toolbar-title {
            font-size: 13px;
            font-weight: 700;
            color: #18181B;
            margin: 0;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn {
            display: inline-block;
            background: #FFFFFF;
            color: #18181B;
            border: 1px solid #A1A1AA;
            border-radius: 5px;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .print-btn {
            background: #0284C7;
            color: #FFFFFF;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }

        .sheet {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            background: #FFFFFF;
            padding: 18px 22px;
            border: 1px solid #D4D4D8;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #18181B;
            margin-bottom: 12px;
        }

        .kop-table td {
            padding-bottom: 8px;
            vertical-align: middle;
        }

        .kop-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }

        .kop-title {
            font-size: 13.5px;
            font-weight: 700;
            margin: 0 0 2px 0;
            text-align: center;
        }

        .kop-sub {
            font-size: 9px;
            color: #3F3F46;
            margin: 1px 0;
            text-align: center;
        }

        .doc-header {
            text-align: center;
            margin: 8px 0 14px 0;
        }

        .doc-header h1 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .doc-header .en-subtitle {
            margin: 2px 0 6px 0;
            font-size: 12px;
            font-style: italic;
            font-weight: 600;
            color: #3F3F46;
            letter-spacing: 0.04em;
        }

        .doc-header .doc-number {
            margin: 0;
            font-size: 10.5px;
            font-weight: 700;
        }

        .intro-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 14px;
            padding: 8px 10px;
            border: 1px solid #D4D4D8;
            background: #FAFAFA;
            font-size: 9.25px;
        }

        .intro-grid .en-text {
            font-style: italic;
            color: #3F3F46;
        }

        .section-block {
            margin-bottom: 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .section-heading {
            border-bottom: 1.5px solid #18181B;
            padding-bottom: 3px;
            margin: 0 0 8px 0;
        }

        .section-heading .id-title {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
        }

        .section-heading .en-title {
            font-size: 9.25px;
            font-style: italic;
            color: #52525B;
            margin: 1px 0 0 0;
        }

        .two-col-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 14px;
        }

        .field-box {
            margin-bottom: 6px;
        }

        .field-label-id {
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #18181B;
            margin: 0;
        }

        .field-label-en {
            font-size: 8px;
            font-style: italic;
            color: #52525B;
            margin: 0 0 2px 0;
        }

        .field-value {
            border: 1px solid #71717A;
            padding: 4px 7px;
            min-height: 22px;
            font-size: 9.5px;
            background: #FFFFFF;
            word-break: break-word;
        }

        .field-value .value-en {
            display: block;
            font-style: italic;
            color: #52525B;
            font-size: 8.75px;
            margin-top: 1px;
        }

        .outcomes-table {
            width: 100%;
            border-collapse: collapse;
        }

        .outcomes-table th,
        .outcomes-table td {
            border: 1px solid #71717A;
            padding: 6px 8px;
            vertical-align: top;
            width: 50%;
            font-size: 9.25px;
        }

        .outcomes-table thead th {
            background: #F4F4F5;
            font-size: 9.75px;
            font-weight: 700;
            text-align: left;
        }

        .outcomes-subheading {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 4px 0;
            color: #18181B;
        }

        .rich-html p {
            margin: 0 0 4px 0;
        }

        .rich-html ul,
        .rich-html ol {
            margin: 0 0 4px 16px;
            padding: 0;
        }

        .rich-html li {
            margin-bottom: 2px;
        }

        .activity-list {
            margin: 0;
            padding-left: 16px;
        }

        .activity-list li {
            margin-bottom: 3px;
        }

        .kkni-chart-wrap {
            border: 1px solid #A1A1AA;
            padding: 8px;
            margin-bottom: 10px;
            background: #FFFFFF;
            text-align: center;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 9.75px;
            padding: 0 12px;
        }

        .signature-space {
            height: 54px;
        }

        .signature-name {
            font-weight: 700;
            text-decoration: underline;
        }

        @media print {
            body {
                padding: 0;
                background: #FFFFFF;
            }

            .toolbar {
                display: none !important;
            }

            .sheet {
                border: none;
                padding: 0;
                max-width: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Screen-only toolbar -->
    <div class="toolbar">
        <p class="toolbar-title">{{ __('skpi.print.toolbar_title') }}</p>
        <div class="toolbar-actions">
            @if (! empty($report['back_url']))
                <a href="{{ $report['back_url'] }}" class="back-btn">
                    {{ __('skpi.actions.back_to_list') }}
                </a>
            @endif
            <button type="button" class="print-btn" onclick="window.print()">
                {{ __('skpi.print.button_print') }}
            </button>
        </div>
    </div>

    <div class="sheet">
        <!-- Institution Letterhead (KOP) -->
        <table class="kop-table">
            <tr>
                @if (! empty($report['kop']['logo_src']))
                    <td style="width: 64px; text-align: center;">
                        <img src="{{ $report['kop']['logo_src'] }}" alt="Logo" class="kop-logo">
                    </td>
                @endif
                <td>
                    <p class="kop-title">{{ $report['kop']['institution_name'] }}</p>
                    @if (! empty($report['kop']['subtitle']))
                        <p class="kop-sub">{{ $report['kop']['subtitle'] }}</p>
                    @endif
                    @if (! empty($report['kop']['address']))
                        <p class="kop-sub">{{ $report['kop']['address'] }}</p>
                    @endif
                    @if (! empty($report['kop']['contact']))
                        <p class="kop-sub">{{ $report['kop']['contact'] }}</p>
                    @endif
                </td>
                @if (! empty($report['kop']['logo_src']))
                    <td style="width: 64px;"></td>
                @endif
            </tr>
        </table>

        <!-- Centered Formal Bilingual Header -->
        <div class="doc-header">
            <h1>{{ __('skpi.print.header_id') }}</h1>
            <p class="en-subtitle">{{ __('skpi.print.header_en') }}</p>
            <p class="doc-number">{{ __('skpi.print.number_prefix') }} {{ $report['skpi_number'] }}</p>
        </div>

        <!-- Bilingual Introduction from SkpiProgramSetting -->
        <div class="intro-grid">
            <div class="rich-html">{!! $report['introduction_id'] !!}</div>
            <div class="rich-html en-text">{!! $report['introduction_en'] !!}</div>
        </div>

        <!-- 01. Holder Identity -->
        <div class="section-block">
            <div class="section-heading">
                <p class="id-title">01. INFORMASI TENTANG IDENTITAS DIRI PEMEGANG SKPI.</p>
                <p class="en-title">Information Identifying The Holder of Diploma Supplement</p>
            </div>

            <div class="two-col-grid">
                <div>
                    <div class="field-box">
                        <p class="field-label-id">NAMA LENGKAP</p>
                        <p class="field-label-en">Full Name</p>
                        <div class="field-value">{{ $report['section_01']['full_name'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">TEMPAT DAN TANGGAL LAHIR</p>
                        <p class="field-label-en">Place and Date of Birth</p>
                        <div class="field-value">
                            {{ $report['section_01']['birth_place_date_id'] }}
                            <span class="value-en">{{ $report['section_01']['birth_place_date_en'] }}</span>
                        </div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">NOMOR INDUK MAHASISWA</p>
                        <p class="field-label-en">Student Identification Number</p>
                        <div class="field-value">{{ $report['section_01']['nim'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">NOMOR INDUK KEPENDUDUKAN</p>
                        <p class="field-label-en">National Identification Number</p>
                        <div class="field-value">{{ $report['section_01']['nik'] }}</div>
                    </div>
                </div>

                <div>
                    <div class="field-box">
                        <p class="field-label-id">TAHUN LULUS</p>
                        <p class="field-label-en">Year of Completion</p>
                        <div class="field-value">{{ $report['section_01']['graduation_year'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">NOMOR IJAZAH</p>
                        <p class="field-label-en">Diploma Number</p>
                        <div class="field-value">{{ $report['section_01']['diploma_number'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">GELAR</p>
                        <p class="field-label-en">Name of Qualification</p>
                        <div class="field-value">
                            {{ $report['section_01']['degree_title_id'] }}
                            <span class="value-en">{{ $report['section_01']['degree_title_en'] }}</span>
                        </div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">TAHUN MASUK</p>
                        <p class="field-label-en">Year of Admission</p>
                        <div class="field-value">{{ $report['section_01']['entry_year'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 02. Awarding Institution -->
        <div class="section-block">
            <div class="section-heading">
                <p class="id-title">02. INFORMASI TENTANG IDENTITAS DIRI PENYELENGGARA PROGRAM.</p>
                <p class="en-title">Information Identifying the Awarding Institution</p>
            </div>

            <div class="two-col-grid">
                <div>
                    <div class="field-box">
                        <p class="field-label-id">SK PENDIRIAN PERGURUAN TINGGI / PRODI</p>
                        <p class="field-label-en">Awarding Institution's License</p>
                        <div class="field-value">{{ $report['section_02']['establishment_decree'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">NAMA PERGURUAN TINGGI</p>
                        <p class="field-label-en">Name of Awarding Institution</p>
                        <div class="field-value">{{ $report['section_02']['institution_name'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">PROGRAM STUDI</p>
                        <p class="field-label-en">Study Program</p>
                        <div class="field-value">
                            {{ $report['section_02']['study_program_id'] }}
                            <span class="value-en">{{ $report['section_02']['study_program_en'] }}</span>
                        </div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">AKREDITASI</p>
                        <p class="field-label-en">Accreditation</p>
                        <div class="field-value">{{ $report['section_02']['accreditation'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">JENIS & JENJANG PENDIDIKAN</p>
                        <p class="field-label-en">Classification & Level of Study</p>
                        <div class="field-value">
                            {{ $report['section_02']['education_type_id'] }} ({{ $report['section_02']['education_level'] }})
                            <span class="value-en">{{ $report['section_02']['education_type_en'] }}</span>
                        </div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">JENJANG KUALIFIKASI SESUAI KKNI</p>
                        <p class="field-label-en">Level of Qualification in the National Qualification Framework</p>
                        <div class="field-value">{{ $report['section_02']['kkni_level'] }}</div>
                    </div>
                </div>

                <div>
                    <div class="field-box">
                        <p class="field-label-id">PERSYARATAN PENERIMAAN</p>
                        <p class="field-label-en">Entry Requirements</p>
                        <div class="field-value">
                            {{ $report['section_02']['admission_requirements_id'] }}
                            <span class="value-en">{{ $report['section_02']['admission_requirements_en'] }}</span>
                        </div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">BAHASA PENGANTAR KULIAH</p>
                        <p class="field-label-en">Language of Instruction</p>
                        <div class="field-value">
                            {{ $report['section_02']['instruction_language_id'] }}
                            <span class="value-en">{{ $report['section_02']['instruction_language_en'] }}</span>
                        </div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">LAMA STUDI REGULER</p>
                        <p class="field-label-en">Regular Length of Study</p>
                        <div class="field-value">{{ $report['section_02']['study_duration'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">JENIS DAN JENJANG PENDIDIKAN LANJUTAN</p>
                        <p class="field-label-en">Access to Further Study</p>
                        <div class="field-value">
                            {{ $report['section_02']['further_education_type_id'] }} ({{ $report['section_02']['further_education_level'] }})
                            <span class="value-en">{{ $report['section_02']['further_education_type_en'] }}</span>
                        </div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">STATUS PROFESI (BILA ADA)</p>
                        <p class="field-label-en">Professional Status (If Applicable)</p>
                        <div class="field-value">{{ $report['section_02']['professional_status'] }}</div>
                    </div>

                    <div class="field-box">
                        <p class="field-label-id">POIN KEMAHASISWAAN</p>
                        <p class="field-label-en">Student Activity Points</p>
                        <div class="field-value">{{ $report['section_02']['total_valid_activity_points'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 03. Qualification & Learning Outcomes -->
        <div class="section-block">
            <div class="section-heading">
                <p class="id-title">03. INFORMASI TENTANG KUALIFIKASI DAN HASIL YANG DICAPAI.</p>
                <p class="en-title">Information Identifying the Qualification and Outcomes Obtained</p>
            </div>

            <table class="outcomes-table">
                <thead>
                    <tr>
                        <th>Capaian Pembelajaran</th>
                        <th><em>Learning Outcomes</em></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <p class="outcomes-subheading">KEMAMPUAN BIDANG KERJA</p>
                            <div class="rich-html">{!! $report['section_03']['working_capability_id'] !!}</div>
                        </td>
                        <td>
                            <p class="outcomes-subheading"><em>WORKING CAPABILITY</em></p>
                            <div class="rich-html" style="font-style: italic;">{!! $report['section_03']['working_capability_en'] !!}</div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <p class="outcomes-subheading">PENGUASAAN PENGETAHUAN</p>
                            <div class="rich-html">{!! $report['section_03']['knowledge_competency_id'] !!}</div>
                        </td>
                        <td>
                            <p class="outcomes-subheading"><em>KNOWLEDGE COMPETENCIES</em></p>
                            <div class="rich-html" style="font-style: italic;">{!! $report['section_03']['knowledge_competency_en'] !!}</div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <p class="outcomes-subheading">SIKAP KHUSUS</p>
                            <div class="rich-html">{!! $report['section_03']['special_attitude_id'] !!}</div>
                        </td>
                        <td>
                            <p class="outcomes-subheading"><em>SPECIAL ATTITUDE</em></p>
                            <div class="rich-html" style="font-style: italic;">{!! $report['section_03']['special_attitude_en'] !!}</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 04. Additional Information (Valid StudentActivity with show_in_skpi = true) -->
        <div class="section-block">
            <table class="outcomes-table">
                <thead>
                    <tr>
                        <th>04. Informasi Tambahan</th>
                        <th><em>04. Additional Informations</em></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            @if (! empty($report['section_04']['activities']))
                                <ol class="activity-list">
                                    @foreach ($report['section_04']['activities'] as $activity)
                                        <li>
                                            {{ $activity['name_id'] }}
                                            @if (! empty($activity['organizer']))
                                                — {{ $activity['organizer'] }}
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                -
                            @endif
                        </td>
                        <td style="font-style: italic;">
                            @if (! empty($report['section_04']['activities']))
                                <ol class="activity-list">
                                    @foreach ($report['section_04']['activities'] as $activity)
                                        <li>
                                            {{ $activity['name_en'] }}
                                            @if (! empty($activity['organizer']))
                                                — {{ $activity['organizer'] }}
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 05. KKNI (Indonesian Qualification Framework) + Inline SVG Staircase Chart -->
        <div class="section-block">
            <div class="section-heading">
                <p class="id-title">05. KERANGKA KUALIFIKASI NASIONAL INDONESIA (KKNI).</p>
                <p class="en-title">Indonesian Qualification Framework</p>
            </div>

            <div class="kkni-chart-wrap">
                <svg viewBox="0 0 640 205" width="100%" height="190" role="img" aria-label="KKNI Level 1-9 Chart" xmlns="http://www.w3.org/2000/svg">
                    <rect x="0" y="0" width="640" height="205" fill="#FFFFFF" />
                    <!-- Axis Titles -->
                    <text x="145" y="16" font-size="9" font-weight="700" text-anchor="middle" fill="#18181B">PENDIDIKAN / GELAR AKADEMIK</text>
                    <text x="345" y="16" font-size="9" font-weight="700" text-anchor="middle" fill="#18181B">PROFESI</text>
                    <text x="455" y="16" font-size="9" font-weight="700" text-anchor="middle" fill="#18181B">OTODIDAK</text>
                    <text x="565" y="16" font-size="9" font-weight="700" text-anchor="middle" fill="#18181B">INDUSTRI</text>

                    <!-- Column Dividers -->
                    <line x1="290" y1="22" x2="290" y2="195" stroke="#D4D4D8" stroke-dasharray="3,2" />
                    <line x1="400" y1="22" x2="400" y2="195" stroke="#D4D4D8" stroke-dasharray="3,2" />
                    <line x1="510" y1="22" x2="510" y2="195" stroke="#D4D4D8" stroke-dasharray="3,2" />

                    <!-- KKNI Level 9 to Level 1 Staircase Bars -->
                    <g font-size="8.5" font-family="Arial, sans-serif">
                        <rect x="20" y="25" width="255" height="16" fill="{{ $report['section_05']['highlight_level'] === 9 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="36" fill="{{ $report['section_05']['highlight_level'] === 9 ? '#FFFFFF' : '#18181B' }}" font-weight="700">9 — S3 / Sp-2 / Doktor Terapan</text>

                        <rect x="20" y="43" width="230" height="16" fill="{{ $report['section_05']['highlight_level'] === 8 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="54" fill="{{ $report['section_05']['highlight_level'] === 8 ? '#FFFFFF' : '#18181B' }}" font-weight="700">8 — S2 / Sp-1 / Magister Terapan</text>

                        <rect x="20" y="61" width="205" height="16" fill="{{ $report['section_05']['highlight_level'] === 7 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="72" fill="{{ $report['section_05']['highlight_level'] === 7 ? '#FFFFFF' : '#18181B' }}" font-weight="700">7 — Profesi</text>

                        <rect x="20" y="79" width="180" height="16" fill="{{ $report['section_05']['highlight_level'] === 6 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="90" fill="{{ $report['section_05']['highlight_level'] === 6 ? '#FFFFFF' : '#18181B' }}" font-weight="700">6 — S1 / D4 (Sarjana)</text>

                        <rect x="20" y="97" width="155" height="16" fill="{{ $report['section_05']['highlight_level'] === 5 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="108" fill="{{ $report['section_05']['highlight_level'] === 5 ? '#FFFFFF' : '#18181B' }}" font-weight="700">5 — D3 (Ahli Madya)</text>

                        <rect x="20" y="115" width="130" height="16" fill="{{ $report['section_05']['highlight_level'] === 4 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="126" fill="{{ $report['section_05']['highlight_level'] === 4 ? '#FFFFFF' : '#18181B' }}" font-weight="700">4 — D2</text>

                        <rect x="20" y="133" width="105" height="16" fill="{{ $report['section_05']['highlight_level'] === 3 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="144" fill="{{ $report['section_05']['highlight_level'] === 3 ? '#FFFFFF' : '#18181B' }}" font-weight="700">3 — D1</text>

                        <rect x="20" y="151" width="82" height="16" fill="{{ $report['section_05']['highlight_level'] === 2 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="162" fill="{{ $report['section_05']['highlight_level'] === 2 ? '#FFFFFF' : '#18181B' }}" font-weight="700">2 — SMA/SMK</text>

                        <rect x="20" y="169" width="60" height="16" fill="{{ $report['section_05']['highlight_level'] === 1 ? '#0284C7' : '#E4E4E7' }}" stroke="#71717A" />
                        <text x="26" y="180" fill="{{ $report['section_05']['highlight_level'] === 1 ? '#FFFFFF' : '#18181B' }}" font-weight="700">1 — SD/SMP</text>

                        <!-- Right-side KKNI Category Boxes -->
                        <rect x="302" y="25" width="86" height="52" fill="#F4F4F5" stroke="#A1A1AA" />
                        <text x="345" y="54" text-anchor="middle" fill="#18181B" font-weight="600">Ahli (7–9)</text>

                        <rect x="302" y="79" width="86" height="70" fill="#F4F4F5" stroke="#A1A1AA" />
                        <text x="345" y="117" text-anchor="middle" fill="#18181B" font-weight="600">Teknisi / Analis</text>

                        <rect x="302" y="151" width="86" height="34" fill="#F4F4F5" stroke="#A1A1AA" />
                        <text x="345" y="171" text-anchor="middle" fill="#18181B" font-weight="600">Operator (1–3)</text>

                        <rect x="412" y="25" width="86" height="160" fill="#FAFAFA" stroke="#A1A1AA" />
                        <text x="455" y="102" text-anchor="middle" fill="#3F3F46" font-weight="600">Pengalaman</text>
                        <text x="455" y="115" text-anchor="middle" fill="#3F3F46">Belajar Mandiri</text>

                        <rect x="522" y="25" width="96" height="160" fill="#FAFAFA" stroke="#A1A1AA" />
                        <text x="570" y="102" text-anchor="middle" fill="#3F3F46" font-weight="600">Pelatihan Kerja</text>
                        <text x="570" y="115" text-anchor="middle" fill="#3F3F46">&amp; Sertifikasi</text>
                    </g>
                </svg>
            </div>

            <table class="outcomes-table">
                <tbody>
                    <tr>
                        <td>
                            <div class="rich-html">{!! $report['section_05']['kkni_info_id'] !!}</div>
                        </td>
                        <td style="font-style: italic;">
                            <div class="rich-html">{!! $report['section_05']['kkni_info_en'] !!}</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 06. Kampus Berdampak -->
        <div class="section-block">
            <div class="section-heading">
                <p class="id-title">06. KAMPUS BERDAMPAK</p>
                <p class="en-title">Kampus Berdampak</p>
            </div>

            <div class="field-box">
                <p class="field-label-id">Bentuk Kegiatan Kampus Berdampak yang pernah diikuti</p>
                <div class="field-value">
                    @if (! empty($report['section_06']['activities']))
                        <ol class="activity-list">
                            @foreach ($report['section_06']['activities'] as $kbActivity)
                                <li>
                                    <strong>{{ $kbActivity['name'] }}</strong>
                                    @if (! empty($kbActivity['institution']))
                                        — {{ $kbActivity['institution'] }}
                                    @endif
                                    @if (! empty($kbActivity['period']))
                                        ({{ $kbActivity['period'] }})
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @else
                        -
                    @endif
                </div>
            </div>
        </div>

        <!-- Signature Footer (Dean left, City/Date + Kaprodi right) -->
        <table class="signature-table">
            <tr>
                <td>
                    <div>&nbsp;</div>
                    <div>{{ $report['signatures']['dean']['title'] }}</div>
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $report['signatures']['dean']['name'] }}</div>
                    <div>{{ $report['signatures']['dean']['id_label'] }}</div>
                </td>
                <td>
                    <div>{{ $report['signatures']['city_date_label'] }}</div>
                    <div>{{ $report['signatures']['kaprodi']['title'] }}</div>
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $report['signatures']['kaprodi']['name'] }}</div>
                    <div>{{ $report['signatures']['kaprodi']['id_label'] }}</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
