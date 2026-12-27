<?php

return [
    'parent_label' => 'Semester Pendek',
    'nav_label' => 'Konfigurasi Semester Pendek',
    'label' => 'Konfigurasi Semester Pendek',
    'plural_label' => 'Konfigurasi Semester Pendek',

    'list_title' => 'Konfigurasi Semester Pendek Tiap Prodi',
    'detail_title' => 'Setting',
    'detail_subheading' => 'Detail Setting Program Studi',
    'search_placeholder' => 'Cari Program Studi',
    'empty_table' => 'Belum ada data program studi.',

    'boolean' => [
        'yes' => 'Ya',
        'no' => 'Tidak',
    ],

    'course_scopes' => [
        'retake_only' => 'MK Mengulang',
        'all_courses' => 'Semua MK',
    ],

    'actions' => [
        'set_rules' => 'Set Aturan',
        'detail' => 'Detail',
        'edit' => 'Edit',
        'delete' => 'Hapus',
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'close' => 'Tutup',
        'apply' => 'Terapkan',
        'back_to_list' => 'Kembali ke daftar',
    ],

    'filters' => [
        'unit' => 'Unit/Program Studi',
        'lecture_system' => 'Sistem Kuliah',
        'is_open' => 'Buka SP',
        'course_scope' => 'Jenis Mata Kuliah Dibuka',
        'all' => '-- Semua --',
    ],

    'columns' => [
        'faculty' => 'Fakultas',
        'unit' => 'Unit/Program Studi',
        'is_open' => 'Buka SP',
        'course_scope' => 'Jenis Mata Kuliah Dibuka',
        'lecture_systems' => 'Diterapkan di Sistem Kuliah',
        'tariff' => 'Tarif',
        'actions' => 'Aksi',
    ],

    'fields' => [
        'unit' => 'Unit',
        'is_open' => 'Buka SP?',
        'open_short_semester' => 'Buka Semester Pendek',
        'course_scope' => 'Jenis MK Dibuka',
        'course_scope_full' => 'Jenis Mata Kuliah Dibuka',
        'lecture_systems' => 'Diterapkan di Sistem Kuliah',
        'lecture_systems_helper' => 'Semester pendek akan dibuka pada sistem kuliah berikut :',
    ],

    'tariff_table' => [
        'heading' => 'Tarif Semester Pendek',
        'col_no' => 'No',
        'col_lecture_system' => 'Sistem Kuliah',
        'col_tariff' => 'Tarif',
        'currency_prefix' => 'Rp',
        'placeholder' => '0',
        'empty' => 'Belum ada sistem kuliah yang dipilih untuk semester pendek.',
    ],

    'modals' => [
        'bulk_set_rules' => [
            'heading' => 'Pengaturan Program Studi',
            'subheading' => 'Pengaturan akan diterapkan pada :count program studi terpilih',
            'warning' => 'Harap cek kembali, aksi ini akan mengubah aturan semester pendek yang telah diterapkan sebelumnya.',
        ],
    ],

    'notifications' => [
        'bulk_updated' => 'Aturan semester pendek berhasil diterapkan pada :count program studi.',
        'updated' => 'Pengaturan semester pendek program studi berhasil disimpan.',
    ],

    'periods' => [
        'nav_label' => 'Periode Semester Pendek',
        'label' => 'Periode Semester Pendek',
        'plural_label' => 'Periode Semester Pendek',
        'list_title' => 'Periode Semester Pendek',
        'list_subheading' => 'Daftar Periode Semester Pendek',
        'detail_title' => 'Data Periode Semester Pendek',
        'detail_subheading' => 'Detail Periode Semester Pendek',
        'search_placeholder' => 'Cari Periode Semester Pendek',
        'empty_table' => 'Belum ada data periode semester pendek.',

        'actions' => [
            'add_period' => 'Tambah Periode',
            'set_active' => 'Set Aktif',
        ],

        'sections' => [
            'detail_period' => 'Detail Periode',
            'detail_rules' => 'Detail Aturan',
        ],

        'fields' => [
            'code' => 'Kode Periode',
            'academic_year' => 'Tahun Ajaran',
            'name' => 'Nama Periode',
            'short_name' => 'Nama Singkat',
            'is_active' => 'Aktif',
            'offering_start_date' => 'Tanggal Awal Penawaran',
            'offering_end_date' => 'Tanggal Akhir Penawaran',
            'lecture_start_date' => 'Tanggal Awal Kuliah',
            'lecture_end_date' => 'Tanggal Akhir Kuliah',
            'min_applicants' => 'Minimal Jumlah Pendaftar',
            'show_fee_estimation' => 'Tampilkan Estimasi Biaya Kepada Mahasiswa',
        ],

        'placeholders' => [
            'code' => 'Otomatis dari Tahun Ajaran',
        ],

        'columns' => [
            'code' => 'Kode Periode',
            'name' => 'Nama Periode',
            'offering_dates' => 'Tanggal Penawaran',
            'lecture_dates' => 'Tanggal Perkuliahan',
            'min_applicants' => 'Minimal Pendaftar',
            'is_active' => 'Aktif?',
        ],

        'modals' => [
            'activate' => [
                'heading' => 'Konfirmasi Aktivasi Periode',
                'description' => 'Mengaktifkan periode ini akan menonaktifkan periode lainnya, karena hanya satu periode yang bisa aktif dalam satu waktu.',
            ],
            'delete' => [
                'heading' => 'Hapus Periode Semester Pendek',
                'description' => 'Apakah Anda yakin ingin menghapus periode semester pendek ini? Tindakan ini tidak dapat dibatalkan.',
            ],
        ],

        'notifications' => [
            'created' => 'Periode semester pendek berhasil ditambahkan.',
            'updated' => 'Periode semester pendek berhasil diperbarui.',
            'deleted' => 'Periode semester pendek berhasil dihapus.',
            'activated' => 'Periode semester pendek berhasil diaktifkan.',
        ],

        'validation' => [
            'invalid_academic_year' => 'Tahun ajaran tidak valid untuk menghasilkan kode periode.',
            'duplicate_code' => 'Periode semester pendek dengan kode :code sudah terdaftar.',
            'cannot_delete_with_courses' => 'Periode tidak dapat dihapus karena sudah memiliki data mata kuliah semester pendek.',
        ],
    ],

    'courses' => [
        'nav_label' => 'Buka Mata Kuliah dan Kelas',
        'label' => 'Mata Kuliah Semester Pendek',
        'plural_label' => 'Buka Mata Kuliah dan Kelas',
        'list_title' => 'Pembukaan Mata Kuliah dan Kelas Semester Pendek',
        'detail_title' => 'Detail Mata Kuliah Semester Pendek',
        'add_registrants_title' => 'Tambah Pendaftar',
        'search_placeholder' => 'Cari Mata Kuliah',
        'empty_table' => 'Data kosong',
        'staged_empty' => 'Belum ada pendaftar yang ditambahkan.',
        'course_meta' => ':sks SKS · Kurikulum :year',

        'statuses' => [
            'waiting' => 'Menunggu',
            'quota_met' => 'Memenuhi Kuota',
            'class_opened' => 'Kelas Dibuat',
            'closed' => 'Ditutup',
        ],

        'registration_statuses' => [
            'interested' => 'Peminat',
            'registered' => 'Pendaftar',
            'participant' => 'Peserta',
        ],

        'kinds' => [
            'mandatory' => 'Wajib',
            'elective' => 'Pilihan',
        ],

        'actions' => [
            'add_registrants' => 'Tambah Pendaftar Semester Pendek',
            'add_registrants_short' => 'Tambah Pendaftar',
            'stage_registrant' => 'Tambahkan Pendaftar',
            'save_registrants' => 'Simpan Pendaftar',
            'import' => 'Import',
            'import_logs' => 'Log Import',
            'download_template' => 'download',
        ],

        'filters' => [
            'period' => 'Periode Semester Pendek',
            'unit' => 'Unit/Program Studi',
            'curriculum' => 'Kurikulum',
            'all_curricula' => '-- Semua Kurikulum --',
            'status' => 'Status',
            'choose_status' => '-- Pilih Status --',
        ],

        'columns' => [
            'course' => 'Mata Kuliah',
            'study_program' => 'Prodi Pengampu MK',
            'course_kind' => 'Jenis MK',
            'min_applicants' => 'Minimal Pendaftar',
            'interested' => 'Peminat',
            'registered' => 'Pendaftar',
            'participants' => 'Peserta',
            'classes_count' => 'Jumlah Kelas',
            'status' => 'Status',
        ],

        'tooltips' => [
            'interested' => 'Jumlah mahasiswa yang berminat mengajukan mata kuliah semester pendek.',
            'registered' => 'Jumlah mahasiswa yang sudah terdaftar sebagai pendaftar mata kuliah semester pendek.',
            'participants' => 'Jumlah mahasiswa yang sudah ditetapkan sebagai peserta kelas semester pendek.',
        ],

        'fields' => [
            'curriculum' => 'Kurikulum',
            'course' => 'Mata Kuliah',
            'student' => 'Mahasiswa',
        ],

        'placeholders' => [
            'choose_course' => '-- Pilih Mata Kuliah --',
            'search_student' => 'Cari NIM / Nama Mahasiswa',
        ],

        'sections' => [
            'add_registrant' => 'Tambahkan Pendaftar',
            'staged_registrants' => 'Pendaftar Ditambahkan (:count)',
            'summary' => 'Ringkasan Mata Kuliah Semester Pendek',
        ],

        'tabs' => [
            'registrations' => 'Daftar Pendaftar & Peserta',
            'classes' => 'Daftar Kelas Semester Pendek',
        ],

        'registrants_table' => [
            'no' => 'No.',
            'nim' => 'NIM',
            'full_name' => 'Nama Mahasiswa',
            'cohort' => 'Angkatan',
            'semester' => 'Smt.',
            'study_program' => 'Program Studi',
            'lecture_system' => 'Sistem Kuliah',
            'empty' => 'Belum ada pendaftar atau peserta pada mata kuliah ini.',
        ],

        'classes_table' => [
            'class_name' => 'Nama Kelas',
            'study_program' => 'Program Studi',
            'lecture_system' => 'Sistem Kuliah',
            'capacity' => 'Peserta / Kapasitas',
            'lecturers' => 'Dosen Pengampu',
            'empty' => 'Belum ada kelas semester pendek yang dibuka untuk mata kuliah ini',
        ],

        'modals' => [
            'import' => [
                'heading' => 'Import Pengajuan MK dan Pendaftar SP',
                'file_label' => 'File Upload',
                'file_helper' => 'Format file yang didukung: .xlsx atau .xls (maksimal 5 MB).',
                'info_title' => 'Panduan Template Import',
                'info_body' => 'Gunakan tombol download di bawah untuk mengunduh template Excel 3-sheet (Format Isian, Referensi Mata Kuliah, Daftar Periode Akademik). Isi data pada sheet Format Isian mulai baris ke-2.',
            ],
            'import_logs' => [
                'heading' => 'Log Import Pengajuan MK dan Pendaftar SP',
            ],
            'delete_offering' => [
                'heading' => 'Hapus Mata Kuliah Semester Pendek',
                'description' => 'Apakah Anda yakin ingin menghapus penawaran mata kuliah semester pendek beserta seluruh pendaftarnya?',
            ],
            'delete_registration' => [
                'heading' => 'Hapus Pendaftar Semester Pendek',
                'description' => 'Apakah Anda yakin ingin menghapus mahasiswa ini dari daftar pendaftar mata kuliah semester pendek?',
            ],
        ],

        'import_log' => [
            'columns' => [
                'started_at' => 'Waktu Request Mulai',
                'total' => 'Total',
                'success' => 'Berhasil',
                'failed' => 'Gagal',
                'notes' => 'Keterangan',
                'duration' => 'Durasi Waktu',
            ],
            'empty' => 'Tidak ada data',
            'seconds_unit' => 'detik',
            'notes_empty_file' => 'Tidak ada baris data yang diproses pada berkas Excel.',
            'notes_summary' => 'Impor selesai: :success berhasil, :failed gagal.',
        ],

        'import_errors' => [
            'missing_required' => 'Baris :row: ID PERIODE, KODE MK, dan NIM wajib diisi.',
            'period_not_found' => 'Baris :row: Periode Semester Pendek ":code" tidak ditemukan.',
            'course_not_found' => 'Baris :row: Mata Kuliah dengan kode ":code" tidak ditemukan.',
            'student_not_found' => 'Baris :row: Mahasiswa dengan NIM ":nim" tidak ditemukan.',
        ],

        'notifications' => [
            'registrants_saved' => 'Pendaftar berhasil disimpan (:added ditambahkan, :skipped sudah terdaftar).',
            'offering_deleted' => 'Mata kuliah semester pendek berhasil dihapus.',
            'registration_deleted' => 'Pendaftar berhasil dihapus dari mata kuliah semester pendek.',
            'import_result' => 'Proses import selesai: :success berhasil, :failed gagal.',
        ],

        'validation' => [
            'students_required' => 'Tambahkan minimal satu mahasiswa sebelum menyimpan.',
            'period_required' => 'Periode semester pendek belum tersedia. Buat periode terlebih dahulu.',
            'course_required' => 'Pilih mata kuliah yang valid.',
            'select_student_first' => 'Pilih mahasiswa terlebih dahulu sebelum menekan tombol tambahkan.',
            'duplicate_staged_student' => 'Mahasiswa tersebut sudah berada dalam daftar pendaftar yang ditambahkan.',
            'student_not_found' => 'Data mahasiswa tidak ditemukan.',
        ],
    ],
];
