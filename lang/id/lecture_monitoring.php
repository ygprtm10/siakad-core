<?php

return [
    'nav_label' => 'Perkuliahan',
    'title' => 'Monitoring Perkuliahan',
    'disabled_tooltip' => 'Belum diaktifkan',

    'filters' => [
        'academic_period' => 'Periode Akademik',
        'work_unit' => 'Unit Kerja',
        'curriculum' => 'Kurikulum',
        'all_curricula' => '-- Semua Kurikulum --',
        'lecture_system' => 'Sistem Kuliah',
        'all_lecture_systems' => '-- Semua Sistem Kuliah --',
        'search' => 'Cari',
        'search_placeholder' => 'Nama dosen, NIP, nama MK, atau kode MK',
    ],

    'banner' => [
        'heading' => 'Monitoring Perkuliahan',
        'subtitle' => 'Periode :period · :unit · :status',
        'status_live' => 'Data langsung per :time',
        'status_empty_questionnaire' => 'Belum ada data, klik Perbarui Data',
        'summary_bar_label' => 'Ringkasan Institusi / Unit Aktif',
    ],

    'actions' => [
        'summary' => 'Ringkasan',
        'print_report' => 'Cetak Laporan',
        'refresh_data' => 'Perbarui Data',
        'detail' => 'Detail',
    ],

    'tabs' => [
        'perkuliahan' => 'Perkuliahan',
        'penilaian' => 'Penilaian',
        'pertemuankelas' => 'Pertemuan per Kelas',
        'keaktifandosen' => 'Keaktifan Dosen',
        'kuesionerdosen' => 'Kuesioner Dosen',
    ],

    'kpis' => [
        'perkuliahan' => [
            'sessions_held' => 'Sesi Terlaksana (%)',
            'attendance_recorded' => 'Presensi Tercatat (%)',
            'attention_programs' => 'Program Studi Perlu Perhatian',
        ],
        'penilaian' => [
            'classes_locked' => 'Kelas Dikunci (%)',
            'krs_graded' => 'KRS Sudah Dinilai (%)',
            'attention_programs' => 'Program Studi Perlu Perhatian',
        ],
        'pertemuankelas' => [
            'meeting_achievement' => 'Capaian Pertemuan (%)',
            'closed_by_lecturer' => 'Ditutup Dosen (%)',
            'student_attendance' => 'Kehadiran Mahasiswa (%)',
            'lagging_classes' => 'Kelas Tertinggal',
        ],
        'keaktifandosen' => [
            'teaching_lecturers' => 'Dosen Mengajar',
            'qualifying_score' => 'Skor Keaktifan Memenuhi (%)',
            'active_edlink' => 'Aktif di Edlink (%)',
        ],
        'kuesionerdosen' => [
            'evaluated_lecturers' => 'Dosen Dinilai',
            'avg_edom' => 'Rata-rata EDOM',
            'edom_grade_correlation' => 'Korelasi EDOM dan Nilai',
            'lecturers_to_review' => 'Dosen Perlu Ditinjau',
        ],
    ],

    'status_badges' => [
        'good' => 'Kondisi Baik',
        'monitor' => 'Perlu Pemantauan',
        'attention' => 'Perlu Perhatian',
        'edom_very_good' => 'Sangat Baik',
        'edom_good' => 'Baik',
        'edom_review' => 'Perlu Ditinjau',
    ],

    'columns' => [
        'unit_prodi' => 'UNIT KERJA / PROGRAM STUDI',
        'readiness_score' => 'SKOR KESIAPAN',
        'grading_score' => 'SKOR PENILAIAN',
        'actions' => 'AKSI',

        'groups' => [
            'class' => 'KELAS',
            'sessions' => 'SESI PERKULIAHAN',
            'attendance' => 'PRESENSI',
            'krs_grades' => 'NILAI KRS',
            'process_quality' => 'MUTU PROSES',
        ],

        'perkuliahan' => [
            'class_count' => 'JUMLAH',
            'scheduled' => 'TERJADWAL',
            'completed' => 'SELESAI',
            'manual_by_lecturer' => 'MANDIRI OLEH DOSEN',
            'completed_via_edlink' => 'SELESAI VIA EDLINK',
            'attendance_recorded' => 'TERCATAT (%)',
            'attendance_on_time' => 'TEPAT WAKTU (%)',
            'summary_unit' => 'UNIT',
            'summary_score' => 'SKOR',
            'summary_classes' => 'Jumlah Kelas',
            'summary_scheduled' => 'Terjadwal',
            'summary_completed' => 'Selesai',
            'summary_manual' => 'Mandiri',
            'summary_edlink' => 'Via Edlink',
            'summary_recorded' => 'Tercatat %',
            'summary_on_time' => 'Tepat Waktu %',
        ],

        'penilaian' => [
            'class_count' => 'JUMLAH KELAS',
            'locked_pct' => 'DIKUNCI (%)',
            'krs_count' => 'JUMLAH KRS',
            'graded_pct' => 'SUDAH DINILAI (%)',
            'ungraded_count' => 'BELUM DINILAI',
            'edited_after_lock_pct' => 'DISUNTING SETELAH DIKUNCI (%)',
            'edited_after_lock_tooltip' => 'Persentase kelas dikunci yang mengalami perubahan atau pembukaan kunci nilai setelah penguncian.',
            'on_time_pct' => 'KETEPATAN WAKTU',
            'on_time_tooltip' => 'Persentase kelas yang dikunci sebelum atau tepat pada batas akhir penilaian periode.',
            'summary_unit' => 'UNIT',
            'summary_score' => 'SKOR',
            'summary_classes' => 'Jumlah Kelas',
            'summary_locked' => 'Dikunci %',
            'summary_krs' => 'Jumlah KRS',
            'summary_graded' => 'Sudah Dinilai %',
            'summary_ungraded' => 'Belum Dinilai',
            'summary_edited' => 'Disunting %',
            'summary_on_time' => 'Ketepatan Waktu',
        ],

        'pertemuankelas' => [
            'course' => 'MATA KULIAH',
            'study_program' => 'PROGRAM STUDI',
            'lecturer' => 'PENGAJAR',
            'meetings' => 'PERTEMUAN',
            'achievement_pct' => 'CAPAIAN (%)',
            'closed_by_lecturer_pct' => 'DITUTUP DOSEN (%)',
            'on_time_pct' => 'TEPAT WAKTU (%)',
            'attendance_pct' => 'KEHADIRAN (%)',
            'course_meta' => ':code · :sks SKS · Kelas :class',
            'from_plan' => 'dari :plan rencana',
            'participants_count' => ':count peserta',
        ],

        'keaktifandosen' => [
            'lecturer_name' => 'NAMA DOSEN',
            'unit_prodi' => 'UNIT / PROGRAM STUDI',
            'class_count' => 'KELAS',
            'sessions_done_total' => 'SESI SELESAI / TOTAL',
            'manual_pct' => 'MANDIRI (%)',
            'attendance_pct' => 'PRESENSI (%)',
            'edlink' => 'EDLINK',
            'activity_score' => 'SKOR KEAKTIFAN',
        ],

        'kuesionerdosen' => [
            'lecturer_name' => 'NAMA DOSEN',
            'unit_prodi' => 'UNIT / PROGRAM STUDI',
            'class_count' => 'KELAS',
            'participation_pct' => 'PARTISIPASI (%)',
            'avg_edom' => 'RATA-RATA EDOM',
            'avg_grade' => 'RATA-RATA NILAI',
            'status' => 'STATUS',
        ],
    ],

    'table' => [
        'no_faculty' => 'Tanpa Fakultas',
        'empty_heading' => 'Tidak ada data perkuliahan pada filter yang dipilih',
        'empty_description' => 'Silakan sesuaikan filter periode akademik, unit kerja, atau kata kunci pencarian.',
        'questionnaire_empty_heading' => 'Tidak ada data, Silakan Perbarui Data',
        'questionnaire_empty_description' => 'Belum ada respons kuesioner EDOM dosen pada periode dan unit kerja yang dipilih.',
        'questionnaire_inferred_caption' => 'Kolom tabel Kuesioner Dosen menampilkan ringkasan data EDOM aktif; struktur kolom terisi akan diselaraskan penuh setelah data kuesioner terisi.',
    ],
];
