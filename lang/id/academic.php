<?php

return [
    'fields' => [
        'study_program' => 'Program Studi',
        'academic_period' => 'Periode Akademik',
        'is_active' => 'Aktif',
    ],

    'course_types' => [
        'mandatory' => 'Wajib',
        'elective' => 'Pilihan',
        'final_project' => 'Tugas Akhir',
    ],

    'days' => [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ],

    'study_plan_statuses' => [
        'draft' => 'Draf',
        'submitted' => 'Diajukan (Menunggu PA)',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak (Perlu Revisi)',
    ],

    'attendance_statuses' => [
        'present' => 'Hadir',
        'excused' => 'Izin',
        'sick' => 'Sakit',
        'absent' => 'Alpa',
    ],

    'activity_statuses' => [
        'active' => 'Aktif',
        'leave' => 'Cuti',
        'inactive' => 'Non-Aktif',
    ],

    'repeat_policies' => [
        'best' => 'Nilai Terbaik',
        'latest' => 'Nilai Terakhir',
    ],

    'settings' => [
        'title' => 'Pengaturan Akademik',
        'navigation_label' => 'Kebijakan Akademik',
        'sections' => [
            'policies' => 'Kebijakan Inti Akademik & EDOM',
            'default_grade_weights' => 'Bobot Komponen Nilai Bawaan (Harus Berjumlah 100%)',
            'graduation' => 'Syarat Kelulusan',
        ],
        'fields' => [
            'require_evaluation_for_grade_report' => 'Wajib Isi EDOM Sebelum Melihat KHS',
            'require_evaluation_for_grade_report_helper' => 'Jika aktif, mahasiswa wajib menyelesaikan EDOM seluruh mata kuliah pada periode terkait agar KHS terbuka.',
            'min_attendance_percentage' => 'Minimal Kehadiran Syarat Ujian',
            'repeat_course_grade_policy' => 'Kebijakan Nilai Mata Kuliah Ulang',
            'default_first_semester_max_credits' => 'Batas Maksimal SKS Semester 1 Bawaan',
            'min_graduation_credits' => 'Minimal SKS Kelulusan',
            'min_graduation_gpa' => 'Minimal IPK Kelulusan',
        ],
    ],

    'curriculums' => [
        'relations' => [
            'courses' => 'Mata Kuliah Kurikulum',
        ],
        'fields' => [
            'semester_number' => 'Semester',
            'is_mandatory' => 'Wajib',
        ],
    ],

    'students' => [
        'fields' => [
            'advisor_lecturer' => 'Dosen Pembimbing Akademik (PA)',
        ],
    ],

    'courses' => [
        'label' => 'Mata Kuliah',
        'plural_label' => 'Mata Kuliah',
        'navigation_label' => 'Mata Kuliah',
        'sections' => [
            'details' => 'Detail Mata Kuliah',
        ],
        'relations' => [
            'prerequisites' => 'Prasyarat Mata Kuliah',
        ],
        'fields' => [
            'code' => 'Kode MK',
            'name' => 'Nama Mata Kuliah',
            'theory_credits' => 'SKS Teori',
            'practice_credits' => 'SKS Praktik',
            'total_credits' => 'SKS',
            'course_type' => 'Jenis MK',
            'prerequisite_course' => 'Mata Kuliah Prasyarat',
            'min_grade_point' => 'Bobot Nilai Minimal',
        ],
    ],

    'lecturers' => [
        'label' => 'Dosen',
        'plural_label' => 'Data Dosen',
        'navigation_label' => 'Dosen',
        'sections' => [
            'profile' => 'Profil Dosen',
        ],
        'fields' => [
            'homebase_program' => 'Prodi Homebase',
            'user_account' => 'Akun Pengguna Terkait',
            'nidn' => 'NIDN',
            'nuptk' => 'NUPTK',
            'front_title' => 'Gelar Depan',
            'back_title' => 'Gelar Belakang',
            'full_name' => 'Nama Lengkap',
            'national_id_number' => 'NIK',
            'email' => 'Email',
            'phone' => 'Nomor Telepon',
        ],
    ],

    'rooms' => [
        'label' => 'Ruang Kuliah',
        'plural_label' => 'Ruang Kuliah',
        'navigation_label' => 'Ruang Kuliah',
        'fields' => [
            'code' => 'Kode Ruang',
            'name' => 'Nama Ruang',
            'building' => 'Gedung',
            'capacity' => 'Kapasitas',
        ],
    ],

    'grade_scales' => [
        'label' => 'Skala Nilai',
        'plural_label' => 'Skala Nilai',
        'navigation_label' => 'Skala Nilai',
        'institutional_default' => 'Bawaan Institusi',
        'fields' => [
            'study_program' => 'Override Program Studi',
            'study_program_helper' => 'Kosongkan untuk menerapkan sebagai skala nilai bawaan institusi.',
            'grade_letter' => 'Huruf Mutu',
            'min_score' => 'Nilai Minimal',
            'max_score' => 'Nilai Maksimal',
            'grade_point' => 'Bobot Indeks',
            'is_passing' => 'Lulus',
        ],
    ],

    'credit_rules' => [
        'label' => 'Aturan Batas SKS',
        'plural_label' => 'Aturan Batas SKS (by IPS)',
        'navigation_label' => 'Aturan Batas SKS',
        'fields' => [
            'min_gpa' => 'IPS Minimal',
            'max_gpa' => 'IPS Maksimal',
            'max_credits' => 'Maksimal SKS Diambil',
        ],
    ],

    'course_classes' => [
        'label' => 'Kelas Kuliah',
        'plural_label' => 'Kelas Kuliah & Jadwal',
        'navigation_label' => 'Kelas & Jadwal',
        'sections' => [
            'class_info' => 'Informasi Kelas',
            'schedule' => 'Jadwal & Ruang',
            'grade_weights' => 'Bobot Komponen Nilai',
        ],
        'relations' => [
            'lecturers' => 'Dosen Pengampu',
        ],
        'fields' => [
            'name' => 'Nama Kelas',
            'capacity' => 'Kuota Kursi',
            'seats_left' => 'Sisa Kuota',
            'day_of_week' => 'Hari',
            'start_time' => 'Jam Mulai',
            'end_time' => 'Jam Selesai',
            'is_primary' => 'Dosen Utama',
            'credit_allocation' => 'Alokasi SKS Ajar',
            'planned_meetings' => 'Rencana Pertemuan',
            'actual_meetings' => 'Realisasi Pertemuan',
        ],
    ],

    'study_plans' => [
        'label' => 'KRS',
        'plural_label' => 'Kartu Rencana Studi (KRS)',
        'navigation_label' => 'Monitoring KRS',
        'sections' => [
            'summary' => 'Ringkasan KRS',
        ],
        'relations' => [
            'items' => 'Mata Kuliah Dipilih',
        ],
        'fields' => [
            'total_credits' => 'Total SKS Dipilih',
            'max_credits_allowed' => 'Batas Maksimal SKS',
            'status' => 'Status',
            'approved_by' => 'Disetujui Oleh',
            'approved_at' => 'Waktu Persetujuan',
            'rejection_note' => 'Catatan Revisi / Penolakan',
        ],
    ],

    'student_activities' => [
        'label' => 'AKM',
        'plural_label' => 'Aktivitas Kuliah Mahasiswa (AKM)',
        'navigation_label' => 'Aktivitas Mahasiswa (AKM)',
        'fields' => [
            'status' => 'Status',
            'semester_credits' => 'SKS Semester',
            'semester_gpa' => 'IPS',
            'total_credits' => 'Total SKS Lulus',
            'cumulative_gpa' => 'IPK',
        ],
    ],

    'evaluation_questions' => [
        'label' => 'Pertanyaan EDOM',
        'plural_label' => 'Kuesioner EDOM',
        'navigation_label' => 'Kuesioner EDOM',
        'fields' => [
            'code' => 'Kode Pertanyaan',
            'sort_order' => 'Urutan',
            'question_id_text' => 'Teks Pertanyaan (Bahasa Indonesia)',
            'question_en_text' => 'Teks Pertanyaan (Bahasa Inggris)',
        ],
    ],

    'attendance' => [
        'eligible' => 'Memenuhi Syarat',
        'ineligible' => 'Di Bawah Ambang',
        'fields' => [
            'meeting_number' => 'Pertemuan Ke',
            'meeting_date' => 'Tanggal Pertemuan',
            'topic' => 'Materi / Topik BAP',
            'notes' => 'Catatan Pertemuan',
            'meetings_count' => 'Jumlah Pertemuan',
            'student_attendance' => 'Presensi Mahasiswa',
            'status' => 'Status Kehadiran',
            'present_count' => 'Hadir / Total',
            'percentage' => 'Persentase Hadir',
            'exam_eligibility' => 'Kelayakan Ujian',
        ],
    ],

    'grades' => [
        'components' => [
            'attendance' => 'Presensi',
            'assignment' => 'Tugas',
            'midterm' => 'UTS',
            'final' => 'UAS',
        ],
        'fields' => [
            'numeric_score' => 'Nilai Angka',
            'grade_letter' => 'Huruf',
            'grade_point' => 'Bobot',
            'quality_points' => 'Mutu (SKS x Bobot)',
            'is_locked' => 'Terkunci',
        ],
    ],

    'edom' => [
        'status_submitted' => 'Sudah Diisi',
        'status_pending' => 'Belum Diisi',
        'fields' => [
            'status' => 'Status EDOM',
            'average_score' => 'Rata-rata Skor',
            'comment' => 'Saran / Masukan Konstruktif (Opsional)',
        ],
        'likert' => [
            1 => '1 - Sangat Tidak Setuju',
            2 => '2 - Tidak Setuju',
            3 => '3 - Cukup',
            4 => '4 - Setuju',
            5 => '5 - Sangat Setuju',
        ],
    ],

    'lecturer_portal' => [
        'advising' => [
            'navigation_label' => 'Perwalian (ACC KRS)',
            'title' => 'Perwalian Akademik — Persetujuan KRS',
        ],
        'classes' => [
            'navigation_label' => 'Kelas Mengajar',
            'title' => 'Daftar Kelas & Jadwal Mengajar',
        ],
        'attendance' => [
            'navigation_label' => 'Pertemuan (BAP) & Presensi',
            'title' => 'Berita Acara Perkuliahan (BAP) & Presensi',
        ],
        'grading' => [
            'navigation_label' => 'Input & Finalisasi Nilai',
            'title' => 'Input & Finalisasi Nilai Mahasiswa',
        ],
    ],

    'student_portal' => [
        'study_plan' => [
            'navigation_label' => 'Pengisian KRS',
            'title' => 'Kartu Rencana Studi (KRS)',
            'summary_section' => 'Ringkasan KRS & Status Bebas Keuangan',
            'financial_status' => 'Status Keuangan KRS',
        ],
        'schedule' => [
            'navigation_label' => 'Jadwal & Presensi',
            'title' => 'Jadwal Perkuliahan & Rekap Presensi',
        ],
        'edom' => [
            'navigation_label' => 'Evaluasi Dosen (EDOM)',
            'title' => 'Evaluasi Dosen Oleh Mahasiswa (EDOM)',
        ],
        'khs' => [
            'navigation_label' => 'Kartu Hasil Studi (KHS)',
            'title' => 'Kartu Hasil Studi (KHS)',
            'period_section' => 'Ringkasan KHS & Gerbang EDOM',
            'edom_gate_status' => 'Status Gerbang EDOM',
            'unlocked' => 'Terbuka',
            'locked_badge' => 'Terkunci (:completed/:total EDOM)',
            'locked_heading' => 'KHS Terkunci Sebelum EDOM Diselesaikan',
            'empty_heading' => 'Belum Ada Nilai',
            'empty_description' => 'Belum ada mata kuliah disetujui atau nilai yang dipublikasikan pada periode ini.',
        ],
        'transcript' => [
            'navigation_label' => 'Transkrip Nilai',
            'title' => 'Transkrip Nilai Kumulatif',
            'summary_section' => 'Ringkasan Capaian Akademik',
            'earned_credits' => 'Total SKS Lulus',
            'total_attempted_credits' => 'Total SKS Mata Kuliah',
        ],
    ],

    'actions' => [
        'add_class' => 'Tambah Kelas Kuliah',
        'remove_class' => 'Hapus',
        'submit_krs' => 'Ajukan KRS ke Dosen PA',
        'approve_krs' => 'Setujui KRS',
        'reject_krs' => 'Minta Revisi',
        'record_bap_attendance' => 'Catat BAP & Presensi',
        'update_attendance' => 'Ubah Presensi',
        'configure_grade_weights' => 'Atur Bobot Nilai',
        'input_grade' => 'Input Nilai',
        'finalize_grades' => 'Finalisasi / Kunci Nilai Kelas',
        'fill_edom' => 'Isi EDOM',
        'go_to_edom' => 'Isi EDOM Sekarang',
        'recalculate_akm' => 'Hitung Ulang AKM',
    ],

    'notifications' => [
        'class_added_to_krs' => 'Kelas kuliah berhasil ditambahkan ke KRS Anda.',
        'class_removed_from_krs' => 'Kelas kuliah berhasil dihapus dari KRS Anda.',
        'study_plan_submitted' => 'KRS berhasil diajukan ke Dosen Pembimbing Akademik.',
        'study_plan_approved' => 'KRS mahasiswa berhasil disetujui.',
        'study_plan_rejected' => 'KRS dikembalikan ke mahasiswa untuk revisi.',
        'meeting_recorded' => 'Berita Acara Perkuliahan (BAP) dan presensi berhasil dicatat.',
        'attendance_saved' => 'Data presensi mahasiswa berhasil diperbarui.',
        'grade_weights_updated' => 'Bobot komponen nilai kelas berhasil diperbarui.',
        'grade_saved' => 'Nilai mahasiswa berhasil dihitung dan disimpan.',
        'grades_finalized' => ':count nilai mahasiswa berhasil difinalisasi dan dikunci.',
        'edom_submitted' => 'Evaluasi Dosen (EDOM) berhasil dikirim.',
        'akm_recalculated' => 'Aktivitas Kuliah Mahasiswa (AKM) berhasil dihitung ulang.',
    ],

    'errors' => [
        'study_plan_window_closed' => 'Masa pengisian KRS untuk periode ini sedang ditutup.',
        'krs_financially_blocked' => 'KRS diblokir karena masih terdapat kewajiban keuangan yang belum lunas. :reason',
        'class_not_available_for_period' => 'Kelas kuliah yang dipilih tidak aktif untuk periode akademik ini.',
        'course_not_found' => 'Data mata kuliah terkait tidak ditemukan.',
        'duplicate_course_in_study_plan' => 'Mata kuliah :course sudah dipilih dalam KRS Anda.',
        'prerequisite_not_met' => 'Tidak dapat mengambil :course karena prasyarat :prerequisite membutuhkan bobot nilai minimal :min_grade_point.',
        'max_credits_exceeded' => 'Total SKS (:projected SKS) melebihi batas maksimal SKS Anda yaitu :max SKS.',
        'class_capacity_full' => 'Kelas :class sudah mencapai kuota kursi maksimal.',
        'schedule_conflict' => 'Terjadi bentrok jadwal antara :class dan :conflict_class (:schedule).',
        'invalid_study_plan_context' => 'KRS tidak memiliki data mahasiswa atau periode akademik yang valid.',
        'study_plan_empty' => 'Tidak dapat mengajukan KRS kosong. Silakan pilih minimal satu kelas kuliah.',
        'study_plan_not_editable' => 'KRS tidak dapat diubah pada status saat ini.',
        'study_plan_cannot_submit' => 'Hanya KRS berstatus Draf atau Ditolak yang dapat diajukan.',
        'study_plan_must_be_submitted' => 'Hanya KRS berstatus Diajukan yang dapat disetujui atau ditolak.',
        'rejection_note_required' => 'Harap isi catatan revisi sebagai alasan penolakan KRS.',
        'invalid_grade_weight_range' => 'Setiap bobot komponen nilai harus berada di antara 0% sampai 100%.',
        'grade_weights_must_sum_100' => 'Total bobot komponen nilai harus tepat 100% (saat ini :total%).',
        'grade_scale_not_found' => 'Tidak ditemukan skala nilai aktif yang cocok untuk nilai angka :score.',
        'grade_already_locked' => 'Nilai mahasiswa ini sudah difinalisasi dan dikunci.',
        'cannot_grade_unapproved_study_plan' => 'Nilai hanya dapat diinput untuk KRS yang sudah disetujui.',
        'invalid_meeting_number' => 'Nomor pertemuan harus berada di antara 1 sampai 32.',
        'duplicate_meeting_number' => 'Pertemuan ke-:number sudah pernah dicatat untuk kelas ini.',
        'khs_locked_pending_edom' => 'KHS terkunci. Harap selesaikan EDOM untuk :pending dari :total kelas pada periode ini.',
        'student_not_enrolled_in_class' => 'Anda tidak terdaftar pada KRS disetujui untuk kelas kuliah ini.',
        'no_active_edom_questions' => 'Belum ada pertanyaan EDOM aktif yang dikonfigurasi.',
        'edom_all_questions_required' => 'Harap isi seluruh pernyataan kuesioner EDOM sebelum mengirim.',
        'edom_invalid_likert_score' => 'Skor penilaian EDOM harus berupa bilangan bulat antara 1 sampai 5.',
    ],
];
