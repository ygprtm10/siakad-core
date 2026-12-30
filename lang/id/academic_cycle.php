<?php

return [
    'nav_label' => 'Siklus Akademik',
    'title' => 'Monitoring Siklus Akademik',
    'system_user' => 'Sistem',

    'filters' => [
        'period' => 'Periode Akademik',
        'unit' => 'Unit Kerja',
        'education_level' => 'Jenjang',
        'all_levels' => '-- Semua Jenjang --',
    ],

    'actions' => [
        'summary' => 'Ringkasan',
        'print_report' => 'Cetak Laporan',
        'refresh_data' => 'Perbarui Data',
        'copy' => 'Salin',
        'print' => 'Cetak',
        'close' => 'Tutup',
    ],

    'empty' => [
        'title' => 'Data monitoring :period belum tersedia',
        'description' => 'Checkpoint siklus akademik untuk periode ini belum pernah dihitung. Jalankan Perbarui Data untuk menghitung data dari semua sumber.',
        'no_prodi_in_scope' => 'Tidak ada program studi pada cakupan filter yang dipilih.',
    ],

    'snapshot_meta' => [
        'updated_at' => 'Terakhir diperbarui :time oleh :user (:duration)',
        'scope_summary' => ':unit · :level · :count program studi',
    ],

    'refresh_steps' => [
        1 => 'Monitoring Persiapan KRS',
        2 => 'Monitoring Kurikulum OBE',
        3 => 'Monitoring Perkuliahan: kelas dan nilai',
        4 => 'Monitoring Perkuliahan: sesi dan presensi',
        5 => 'Monitoring Perkuliahan: Edlink',
        6 => 'Checkpoint siklus akademik',
        7 => 'Rekap pelaporan PDDikti',
        8 => 'Simpan data',
    ],

    'refresh_modal' => [
        'heading' => 'Perbarui Data Siklus Akademik',
        'description' => 'Periode :period · Dipicu oleh :initiator · Durasi :elapsed',
        'progress_label' => 'Progres perhitungan',
        'step_pending' => 'Menunggu',
        'step_running' => 'Memproses...',
        'step_done' => 'Selesai',
    ],

    'pddikti' => [
        'strip_heading' => 'Status Pelaporan PDDikti (:period)',
        'strip_message' => 'Periode :prev_period sudah ditutup PDDikti pada :date. Terlapor :pct% (:reported dari :total AKM), :behind program studi belum 100%. Koreksi hanya lewat pengajuan resmi.',
        'view_by_prodi' => 'Lihat per program studi',
        'modal_heading' => 'Rekap Pelaporan PDDikti per Program Studi (:period)',
        'reported_col' => 'Terlapor',
        'total_col' => 'Total AKM',
        'pct_col' => 'Persentase',
        'status_complete' => '100% Terlapor',
        'status_incomplete' => 'Belum 100%',
    ],

    'tabs' => [
        'agenda' => 'Agenda',
    ],

    'stages' => [
        'kurikulum' => 'Kurikulum',
        'persiapan_krs' => 'Persiapan KRS',
        'perkuliahan' => 'Perkuliahan',
        'penilaian' => 'Penilaian',
    ],

    'stage_states' => [
        'upcoming' => 'Belum Dimulai',
        'running' => 'Berjalan',
        'finished' => 'Selesai',
    ],

    'stepper' => [
        'agenda_overdue' => ':count tenggat lewat batas',
        'agenda_ok' => ':upcoming tenggat 14 hari ke depan',
        'ok' => 'Aman',
    ],

    'timeline' => [
        'heading' => 'Rencana semester :period',
        'today_label' => 'Hari ini :date',
        'today_pill' => 'Hari ini',
        'legend' => [
            'met' => 'Tenggat terpenuhi',
            'overdue' => 'Lewat batas, belum selesai',
            'upcoming' => 'Mendatang',
            'pddikti' => 'Batas lapor PDDikti periode sebelumnya',
        ],
    ],

    'agenda' => [
        'overdue_heading' => 'Sudah lewat batas, belum selesai (:count)',
        'upcoming_heading' => 'Jatuh tempo 14 hari ke depan (:count)',
        'no_overdue' => 'Tidak ada tenggat yang melewati batas dan belum selesai.',
        'no_upcoming' => 'Tidak ada tenggat bermasalah dalam 14 hari ke depan.',
    ],

    'deadlines' => [
        'curriculum_validation' => 'Validasi kurikulum aktif program studi',
        'krs_schedule_open' => 'Penetapan jadwal dan pembukaan KRS',
        'krs_fill_and_approval' => 'Pengisian KRS mahasiswa dan validasi dosen PA',
        'lecture_readiness' => 'Kelengkapan jadwal dan dosen pengajar kelas',
        'pddikti_prev_close' => 'Batas lapor PDDikti periode :period',
        'uts_readiness' => 'Kesiapan kartu ujian dan jadwal UTS',
        'uas_and_sessions' => 'Realisasi sesi perkuliahan dan presensi menjelang UAS',
        'grading_lock' => 'Pengisian dan penguncian nilai akhir kelas',
        'overdue_days' => 'sudah lewat :days hari',
        'due_today' => 'jatuh tempo hari ini',
        'remaining_days' => ':days hari lagi',
        'card_subtitle' => ':date · :behind dari :total program studi belum selesai',
    ],

    'deadline_modal' => [
        'heading' => 'Detail Tenggat Siklus Akademik',
        'issue_detail' => 'Checkpoint yang Belum Terpenuhi',
        'all_completed' => 'Seluruh program studi telah memenuhi tenggat ini.',
    ],

    'reminders' => [
        'wa_greeting' => 'Yth. Bapak/Ibu Ketua Program Studi,',
        'wa_intro' => 'Mohon perhatian terkait tenggat ":title" pada periode :period (batas waktu: :date).',
        'wa_list_heading' => 'Terdapat :behind dari :total program studi yang masih perlu tindak lanjut:',
        'wa_closing' => 'Mohon segera dilakukan pembaruan pada SIM Akademik. Terima kasih.',
    ],

    'summary_modal' => [
        'heading' => 'Ringkasan Agenda',
        'subtitle' => 'Periode :period · :unit',
        'kondisi_umum_heading' => 'Kondisi umum',
        'perlu_perhatian_heading' => 'Perlu perhatian (:count dari :total program studi)',
        'perlu_perhatian_fallback' => 'Perlu perhatian',
        'saran_utama_heading' => 'Saran utama',
        'no_attention_prodi' => 'Seluruh program studi pada cakupan ini berada pada kondisi baik.',
        'kondisi_umum_template' => 'Pada periode :period (:unit), siklus akademik saat ini berada pada tahap :stage. Dari :total program studi yang dipantau, sebanyak :attention program studi memerlukan perhatian dan terdapat :overdue tenggat yang melewati batas waktu.',
        'rec_overdue' => 'Segera tindak lanjuti tenggat ":title" yang masih tertunda pada :behind program studi.',
        'rec_upcoming' => 'Persiapkan pemenuhan tenggat mendatang ":title" sebelum :date.',
        'rec_coordinate_kaprodi' => 'Lakukan koordinasi bersama Kaprodi dan admin prodi pada :count program studi yang membutuhkan tindakan perbaikan.',
        'rec_all_good' => 'Pertahankan ritme pemantauan rutin agar seluruh checkpoint semester tetap terpenuhi tepat waktu.',
    ],

    'summary_print' => [
        'print_button' => 'Cetak / Simpan PDF',
    ],

    'columns' => [
        'study_program' => 'Program Studi',
        'status' => 'Status',
        'score' => 'Skor',
        'target_row' => 'Target',
        'mandatory_footnote' => '* Menandakan checkpoint wajib untuk kelulusan tahap.',
    ],

    'values' => [
        'yes' => 'Ya',
        'no' => 'Tidak',
    ],

    'obe_stages' => [
        'not_started' => 'Belum Mulai',
        'design' => 'Perancangan',
        'implementation' => 'Implementasi',
        'complete' => 'Lengkap',
    ],

    'checkpoints' => [
        'a1' => [
            'active_curriculum' => 'Kurikulum aktif',
            'validated_curriculum' => 'Kurikulum tervalidasi',
            'obe_design_score' => 'Skor desain OBE',
            'obe_assessment_score' => 'Skor asesmen OBE',
            'obe_stage' => 'Tahap OBE',
        ],
        'a2' => [
            'krs_schedule_complete' => 'Jadwal KRS lengkap',
            'krs_opened' => 'KRS dibuka',
            'classes_vs_prev_period' => 'Jumlah kelas vs periode lalu',
            'students_match_krs_rules' => 'Mahasiswa sesuai aturan KRS',
            'students_have_advisor' => 'Mahasiswa punya dosen PA',
            'akm_generated' => 'AKM terbentuk',
            'bills_ready' => 'Tagihan siap',
            'students_filled_krs' => 'Mahasiswa mengisi KRS',
            'krs_approved_by_advisor' => 'KRS disetujui dosen PA',
            'krs_validation_dated' => 'Izin KRS & validasi bertanggal',
        ],
        'a3' => [
            'lecture_schedule_complete' => 'Jadwal perkuliahan lengkap',
            'classes_have_lecturer' => 'Kelas punya pengajar',
            'sessions_completed' => 'Sesi terlaksana',
            'attendance_recorded' => 'Presensi tercatat',
            'attendance_on_time' => 'Presensi diisi tepat waktu',
            'edlink_sync' => 'Sinkronisasi Edlink',
            'exam_card_permission_dated' => 'Izin cetak kartu bertanggal',
            'classes_have_uts_uas' => 'Kelas punya pertemuan UTS & UAS',
            'card_open_before_first_exam' => 'Cetak kartu dibuka sebelum ujian pertama',
            'exam_matches_period_calendar' => 'Pertemuan ujian sesuai kalender Periode',
        ],
        'a4' => [
            'grading_schedule_dated' => 'Jadwal penilaian bertanggal',
            'grading_opened' => 'Pengisian nilai dibuka',
            'grade_composition_filled' => 'Komposisi nilai terisi',
            'student_grades_filled' => 'Nilai mahasiswa terisi',
            'class_grades_locked' => 'Nilai kelas dikunci',
            'grades_published_khs_open' => 'Nilai dipublikasikan / KHS dibuka',
        ],
    ],

    'notifications' => [
        'select_period' => 'Pilih periode akademik terlebih dahulu.',
        'no_snapshot_yet' => 'Data monitoring belum tersedia. Jalankan Perbarui Data terlebih dahulu.',
        'refreshed' => 'Data monitoring siklus akademik berhasil diperbarui.',
        'summary_copied' => 'Ringkasan Agenda berhasil disalin ke papan klip.',
        'reminder_copied' => 'Pesan pengingat Kaprodi berhasil disalin ke papan klip.',
    ],

    'report' => [
        'document_title' => 'Laporan Siklus Akademik',
        'kop_badge' => 'MONITORING SIKLUS AKADEMIK',
        'back_to_monitoring' => 'Kembali ke Monitoring',
        'print_button' => 'Cetak atau Simpan PDF',
        'include_appendix_checkbox' => 'Sertakan lampiran rincian checkpoint (A dan B)',
        'landscape_helper' => 'Pilih Simpan sebagai PDF pada jendela cetak untuk mengirim laporan. Ukuran kertas A4 lanskap.',
        'no_faculty' => 'Unit Lainnya',
        'no_issues' => 'Tidak ditemukan masalah checkpoint pada cakupan ini.',
        'legend_meaning' => 'Arti Status',

        'meta' => [
            'scope_label' => 'Cakupan',
            'data_state_label' => 'Keadaan Data',
            'position_date_label' => 'Posisi Tanggal',
            'printed_label' => 'Dicetak',
            'snapshot_state' => 'Snapshot per :time oleh :user',
            'no_snapshot_state' => 'Belum ada snapshot tersimpan',
        ],

        'kpis' => [
            'period' => 'Periode Akademik',
            'study_programs' => 'Program Studi',
            'current_stage' => 'Tahap Berjalan',
            'active_phase_sub' => 'Tahap aktif kalender',
            'prodi_need_action' => 'Program Studi Perlu Tindakan',
            'of_prodi' => 'dari :total program studi',
            'overdue_deadlines' => 'Tenggat Terlewat Belum Terpenuhi',
            'unmet_sub' => 'melewati batas waktu',
            'upcoming_14_days' => 'Tenggat 14 Hari ke Depan',
            'upcoming_sub' => 'perlu antisipasi',
        ],

        'exec_cards' => [
            'current_condition' => 'Kondisi Saat Ini',
            'main_recommendations' => 'Rekomendasi Utama',
        ],

        'sections' => [
            's1' => '1. Ringkasan Eksekutif',
            's2' => '2. Status Empat Tahap',
            's3' => '3. Tenggat Terlewat dan Belum Terpenuhi',
            's4' => '4. Status Program Studi per Tahap',
            's5' => '5. Masalah di Banyak Program Studi',
            's6' => '6. Lampiran Pendukung',
            'appendix_a' => 'Lampiran A. Rincian Checkpoint per Tahap',
            'a1' => 'A1. Kurikulum',
            'a2' => 'A2. Persiapan KRS',
            'a3' => 'A3. Perkuliahan',
            'a4' => 'A4. Penilaian',
            'appendix_b' => 'Lampiran B. Tenggat Semester dan Cara Membaca Laporan',
        ],

        's6_intro' => 'Lampiran A menyajikan nilai setiap checkpoint per program studi untuk empat tahap siklus akademik, sedangkan Lampiran B merangkum daftar tenggat semester dan panduan membaca status laporan.',

        's2_cols' => [
            'no' => 'No.',
            'stage' => 'Tahap',
            'start' => 'Mulai',
            'end' => 'Berakhir',
            'stage_status' => 'Status Tahap',
        ],

        's3_cols' => [
            'deadline' => 'Tenggat',
            'date' => 'Tanggal',
            'days_left' => 'Sisa Hari',
            'related_prodi' => 'Program Studi Terkait',
            'unmet' => 'Belum Terpenuhi',
            'affected_prodi' => 'Program Studi Terdampak',
        ],

        's5_cols' => [
            'no' => 'No.',
            'stage' => 'Tahap',
            'checkpoint' => 'Checkpoint',
            'mandatory' => 'Wajib',
            'target' => 'Target',
            'not_achieved' => 'Belum Tercapai',
            'needs_attention' => 'Perlu Perhatian',
        ],

        'legend' => [
            'passed' => 'Seluruh checkpoint wajib terpenuhi dan skor tahap mencapai minimal 80.',
            'needs_attention' => 'Terdapat maksimal 1 checkpoint wajib yang belum terpenuhi atau skor berada pada rentang 55–79.',
            'not_achieved' => 'Lebih dari 1 checkpoint wajib belum terpenuhi atau skor tahap di bawah 55.',
            'blocked' => 'Banyak checkpoint wajib gagal terpenuhi sehingga pelaksanaan tahap tertahan (skor < 35).',
            'not_yet_due' => 'Tahap belum memasuki jadwal pelaksanaan sesuai kalender akademik periode.',
            'no_data' => 'Belum terdapat data operasional yang cukup pada program studi untuk dievaluasi.',
        ],
    ],
];
